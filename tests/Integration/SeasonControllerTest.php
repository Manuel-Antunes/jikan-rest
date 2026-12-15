<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Integration;

use App\CarbonDateRange;
use App\Models\Anime;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

class SeasonControllerTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    public static function continuingUrlProvider(): array
    {
        return [
            'with_true' => ['/v4/seasons/2024/winter?continuing=true'],
            'without_value' => ['/v4/seasons/2024/winter?continuing'],
        ];
    }

    public function test_should_filter_out_anime_with_garbled_aired_string()
    {
        Carbon::setTestNow(Carbon::parse('2024-01-11'));
        // the wrong item
        $f = Anime::factory(1);
        $startDate = '2024-01-01';
        $carbonStartDate = Carbon::parse($startDate);
        $state = $f->serializeStateDefinition([
            'aired' => new CarbonDateRange($carbonStartDate, null),
        ]);
        $state['aired']['string'] = '2024 to ?';
        $state['premiered'] = null;
        $state['status'] = 'Not yet aired';
        $state['airing'] = false;
        $f->create($state);

        // the correct item
        $f = Anime::factory(1);
        $state = $f->serializeStateDefinition([
            'aired' => new CarbonDateRange(Carbon::parse('2024-01-10'), Carbon::parse('2024-02-15')),
        ]);
        $state['premiered'] = 'Winter 2024';
        $state['status'] = 'Currently Airing';
        $state['airing'] = true;
        $f->create($state);

        $content = $this->getJsonResponse([], '/v4/seasons/2024/winter');

        Carbon::setTestNow();

        $this->assertStatus(200);
        $this->assertIsArray($content['data']);
        $this->assertCount(1, $content['data']);
    }

    public function test_should_not_filter_out_future_airing_dates()
    {
        Carbon::setTestNow(Carbon::parse('2024-01-11'));
        // an item in the future airing
        $f = Anime::factory(1);
        $startDate = '2024-02-24';
        $carbonStartDate = Carbon::parse($startDate);
        $state = $f->serializeStateDefinition([
            'aired' => new CarbonDateRange($carbonStartDate, null),
        ]);
        $state['aired']['string'] = 'Feb 24, 2024 to ?';
        $state['premiered'] = null;
        $state['status'] = 'Not yet aired';
        $state['airing'] = false;
        $f->create($state);

        // the "garbled" wrong item
        $f = Anime::factory(1);
        $startDate = '2024-01-01';
        $carbonStartDate = Carbon::parse($startDate);
        $state = $f->serializeStateDefinition([
            'aired' => new CarbonDateRange($carbonStartDate, null),
        ]);
        $state['aired']['string'] = '2024 to ?';
        $state['premiered'] = null;
        $state['status'] = 'Not yet aired';
        $state['airing'] = false;
        $f->create($state);

        // the absolutely correct item
        $f = Anime::factory(1);
        $state = $f->serializeStateDefinition([
            'aired' => new CarbonDateRange(Carbon::parse('2024-01-10'), Carbon::parse('2024-02-15')),
        ]);
        $state['premiered'] = 'Winter 2024';
        $state['status'] = 'Currently Airing';
        $state['airing'] = true;
        $f->create($state);

        $content = $this->getJsonResponse([], '/v4/seasons/2024/winter');
        $this->assertStatus(200);
        $this->assertIsArray($content['data']);
        $this->assertCount(2, $content['data']);
    }

    #[DataProvider('continuingUrlProvider')]
    public function test_should_not_filter_out_continuing_items_from_previous_seasons(string $requestUrl)
    {
        Carbon::setTestNow(Carbon::parse('2024-01-11'));
        // an item in the future airing
        $f = Anime::factory(1);
        $startDate = '2024-02-24';
        $carbonStartDate = Carbon::parse($startDate);
        $state = $f->serializeStateDefinition([
            'aired' => new CarbonDateRange($carbonStartDate, null),
        ]);
        $state['aired']['string'] = 'Feb 24, 2024 to ?';
        $state['premiered'] = null;
        $state['status'] = 'Not yet aired';
        $state['airing'] = false;
        $f->create($state);

        // the absolutely correct item
        $f = Anime::factory(1);
        $state = $f->serializeStateDefinition([
            'aired' => new CarbonDateRange(Carbon::parse('2024-01-10'), Carbon::parse('2024-02-15')),
        ]);
        $state['premiered'] = 'Winter 2024';
        $state['status'] = 'Currently Airing';
        $state['airing'] = true;
        $f->create($state);

        // the continuing item (long-running: the query only includes continuing
        // items from previous seasons which have more than 13 episodes)
        $f = Anime::factory(1);
        $state = $f->serializeStateDefinition([
            'aired' => new CarbonDateRange(Carbon::parse('2023-10-10'), null),
        ]);
        $state['premiered'] = 'Fall 2023';
        $state['status'] = 'Currently Airing';
        $state['airing'] = true;
        $state['episodes'] = 24;
        $f->create($state);

        $content = $this->getJsonResponse([], $requestUrl);
        $this->assertStatus(200);
        $this->assertIsArray($content['data']);
        $this->assertCount(3, $content['data']);
    }

    public function test_should_not_include_continuing_items_by_default()
    {
        Carbon::setTestNow(Carbon::parse('2024-01-11'));
        // an item in the future airing
        $f = Anime::factory(1);
        $startDate = '2024-02-24';
        $carbonStartDate = Carbon::parse($startDate);
        $state = $f->serializeStateDefinition([
            'aired' => new CarbonDateRange($carbonStartDate, null),
        ]);
        $state['aired']['string'] = 'Feb 24, 2024 to ?';
        $state['premiered'] = null;
        $state['status'] = 'Not yet aired';
        $state['airing'] = false;
        $f->create($state);

        // the absolutely correct item
        $f = Anime::factory(1);
        $state = $f->serializeStateDefinition([
            'aired' => new CarbonDateRange(Carbon::parse('2024-01-10'), Carbon::parse('2024-02-15')),
        ]);
        $state['premiered'] = 'Winter 2024';
        $state['status'] = 'Currently Airing';
        $state['airing'] = true;
        $f->create($state);

        // the continuing item
        $f = Anime::factory(1);
        $state = $f->serializeStateDefinition([
            'aired' => new CarbonDateRange(Carbon::parse('2023-10-10'), null),
        ]);
        $state['premiered'] = 'Fall 2023';
        $state['status'] = 'Currently Airing';
        $state['airing'] = true;
        $f->create($state);

        $content = $this->getJsonResponse([], '/v4/seasons/2024/winter');
        $this->assertStatus(200);
        $this->assertIsArray($content['data']);
        $this->assertCount(2, $content['data']);
    }

    public function test_should_not_include_newly_started_season_of_anime_in_previous_seasons()
    {
        Carbon::setTestNow(Carbon::parse('2024-10-26'));
        $f = Anime::factory(1);
        $startDate = '2024-10-02';
        $carbonStartDate = Carbon::parse($startDate);
        $state = $f->serializeStateDefinition([
            'aired' => new CarbonDateRange($carbonStartDate, null),
        ]);
        $state['aired']['string'] = 'Oct 2, 2024 to ?';
        $state['airing'] = true;
        $state['status'] = 'Currently Airing';
        $state['premiered'] = 'Fall 2024';
        $state['mal_id'] = 54857;
        $state['title'] = 'Re:Zero kara Hajimeru Isekai Seikatsu 3rd Season';
        $state['episodes'] = 16;
        $state['type'] = 'TV';
        $state['duration'] = '23 min per ep';
        $state['score'] = 8.9;
        $f->create($state);

        $content = $this->getJsonResponse([], '/v4/seasons/now?filter=tv&continuing&page=1');
        $this->assertStatus(200);
        $this->assertCount(1, $content['data']);

        $content = $this->getJsonResponse([], '/v4/seasons/2024/summer?filter=tv&continuing&page=1');
        $this->assertStatus(200);
        $this->assertCount(0, $content['data']);

        $content = $this->getJsonResponse([], '/v4/seasons/2024/spring?filter=tv&continuing&page=1');
        $this->assertStatus(200);
        $this->assertCount(0, $content['data']);
        Carbon::setTestNow();
    }
}
