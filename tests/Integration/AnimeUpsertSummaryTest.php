<?php

namespace Tests\Integration;

use App\Models\Anime;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

class AnimeUpsertSummaryTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    private const ITEM = [
        'mal_id' => 5, 'url' => 'https://myanimelist.net/anime/5', 'title' => 'Cowboy Bebop', 'type' => 'TV', 'episodes' => 26,
        'score' => 8.75, 'members' => 1000, 'rank' => 41, 'start_date' => 'Apr 1998', 'end_date' => null,
        'images' => ['jpg' => ['image_url' => 'https://cdn.myanimelist.net/a.jpg']], 'synopsis' => 'In the year 2071...',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->searchIndexModelCleanupList = [Anime::class];
    }

    public function test_an_anime_that_is_not_stored_becomes_a_summary_only_document(): void
    {
        Anime::upsertSummary(self::ITEM);

        $anime = Anime::query()->where('mal_id', 5)->sole();
        $this->assertTrue($anime->summary_only);
        $this->assertSame('anime:5', $anime->request_hash);
        $this->assertSame([5, 'Cowboy Bebop', 8.75, 41, 1000], [$anime->mal_id, $anime->title, $anime->score, $anime->rank, $anime->members]);
        $this->assertSame(['day' => null, 'month' => 4, 'year' => 1998], $anime->aired['prop']['from']);
        $this->assertSame(['day' => null, 'month' => null, 'year' => null], $anime->aired['prop']['to']);
    }

    public function test_a_full_document_stays_full_and_only_its_numbers_are_refreshed(): void
    {
        Anime::factory()->createOne([
            'mal_id' => 5, 'title' => 'Stored', 'score' => 1.0, 'rank' => 99, 'members' => 1, 'synopsis' => 'The full synopsis',
            'background' => 'Some background', 'related' => ['Sequel' => []], 'opening_themes' => ['"Tank!"'],
            'aired' => ['from' => '1998-04-03T00:00:00+00:00', 'to' => null, 'prop' => ['from' => ['day' => 3, 'month' => 4, 'year' => 1998], 'to' => ['day' => null, 'month' => null, 'year' => null]], 'string' => 'Apr 3, 1998'],
            'request_hash' => 'anime:5', 'createdAt' => now(), 'modifiedAt' => now(),
        ]);

        Anime::upsertSummary(self::ITEM);

        $anime = Anime::query()->where('mal_id', 5)->sole();
        $this->assertNotTrue($anime->summary_only);
        $this->assertSame([8.75, 41, 1000], [$anime->score, $anime->rank, $anime->members]);
        $this->assertSame(['Stored', 'The full synopsis', 'Some background', ['"Tank!"']], [$anime->title, $anime->synopsis, $anime->background, $anime->opening_themes]);
        $this->assertSame(['Sequel' => []], $anime->related);
        $this->assertSame(3, $anime->aired['prop']['from']['day']);
        $this->assertSame(1, Anime::query()->where('mal_id', 5)->count());
    }

    public function test_a_summary_document_takes_every_field_of_the_list(): void
    {
        Anime::upsertSummary(['mal_id' => 5, 'title' => 'Old', 'score' => 1.0]);
        Anime::upsertSummary(self::ITEM);

        $anime = Anime::query()->where('mal_id', 5)->sole();
        $this->assertTrue($anime->summary_only);
        $this->assertSame(['Cowboy Bebop', 'In the year 2071...'], [$anime->title, $anime->synopsis]);
    }
}
