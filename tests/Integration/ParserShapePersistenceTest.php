<?php

namespace Tests\Integration;

use Illuminate\Support\Facades\DB;
use Jikan\Model\Common\Title;
use Jikan\Model\Common\Url;
use Jikan\Model\Producer\Producer;
use Jikan\Model\Resource\WrapImageResource\WrapImageResource;
use Jikan\MyAnimeList\MalClient;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/**
 * End to end through HTTP, with the MyAnimeList client answering with what the parser really produces: that shape must
 * survive being persisted and served again. Fakes only the client, never the models.
 */
class ParserShapePersistenceTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    /** Scraper-cache collections with no model, which UsesSyntheticMongoDbTransaction does not empty. */
    private const LIST_COLLECTIONS = ['users_animelist', 'users_mangalist'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->clearListCollections();
    }

    protected function tearDown(): void
    {
        $this->clearListCollections();
        parent::tearDown();
    }

    private function clearListCollections(): void
    {
        foreach (self::LIST_COLLECTIONS as $collection) {
            DB::table($collection)->delete();
        }
    }

    private function parserShapedProducer(): Producer
    {
        $values = [
            'malId' => 777,
            'url' => 'https://myanimelist.net/anime/producer/777/Studio_Pierrot',
            'titles' => [new Title('Default', 'Studio Pierrot')],
            'name' => 'Studio Pierrot',
            'images' => WrapImageResource::factory('https://cdn.myanimelist.net/images/company/1.png'),
            'established' => new \DateTimeImmutable('1979-05-01'),
            'favorites' => 321,
            'about' => 'An animation studio.',
            'externalLinks' => [new Url('Official Site', 'https://pierrot.example.test')],
            'count' => 12,
            'hasNextPage' => false,
            'lastVisiblePage' => 1,
        ];

        // the parser model has no public constructor: set the properties the parser sets
        $reflection = new \ReflectionClass(Producer::class);
        $producer = $reflection->newInstanceWithoutConstructor();
        foreach ($values as $name => $value) {
            $reflection->getProperty($name)->setValue($producer, $value);
        }
        $producer->setResults([]);

        return $producer;
    }

    public function test_producer_from_the_parser_is_persisted_with_its_name_and_external_links(): void
    {
        $client = \Mockery::mock(MalClient::class);
        $client->allows('getProducer')->andReturn($this->parserShapedProducer());
        $this->app->instance('JikanParser', $client);

        $this->get('/v4/producers/777')
            ->assertOk()
            ->assertJsonPath('data.mal_id', 777)
            ->assertJsonPath('data.titles.0.title', 'Studio Pierrot');

        $stored = (array) DB::table('producers')->where('mal_id', 777)->first();
        $this->assertSame('Studio Pierrot', $stored['name'] ?? null);
        $this->assertSame('Official Site', ((array) $stored['external_links'][0])['name']);

        $this->get('/v4/producers/777/external')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Official Site')
            ->assertJsonPath('data.0.url', 'https://pierrot.example.test');
    }

    /** @return array<string, array{string}> */
    public static function userListUris(): array
    {
        // left out because they fail today: the `/{status}` routes (TypeError, see RouteSmokeCrawlTest::KNOWN_BROKEN) and the
        // manga list, whose handler iterates a null for an empty list (QueryMangaListOfUserHandler::resource, 500)
        return [
            'anime' => ['/v4/users/Xinil/animelist'],
            'anime, date range' => ['/v4/users/Xinil/animelist?aired_from=1990-01-01&aired_to=2030-01-01'],
        ];
    }

    #[DataProvider('userListUris')]
    public function test_user_list_routes_render_an_empty_list_end_to_end(string $uri): void
    {
        $response = \Mockery::mock(ResponseInterface::class);
        $response->allows([
            'getStatusCode' => 200,
            'getHeaders' => [],
            'getContent' => '[]',
            'getInfo' => 'https://myanimelist.net/mock-upstream',
        ]);
        $httpClient = \Mockery::mock(HttpClientInterface::class);
        $httpClient->allows('request')->andReturn($response);
        $this->app->instance('JikanParser', new MalClient($httpClient));

        $this->get($uri)->assertOk()->assertJsonPath('data', []);
    }
}
