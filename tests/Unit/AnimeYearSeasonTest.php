<?php

namespace Tests\Unit;

use App\GraphQL\Types\Anime\Year;
use App\Models\Anime;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AnimeYearSeasonTest extends TestCase
{
    private static function anime(array $attributes): Anime
    {
        return (new Anime)->setRawAttributes($attributes);
    }

    private static function aired(?int $month, ?int $year): array
    {
        return ['prop' => ['from' => ['day' => null, 'month' => $month, 'year' => $year]]];
    }

    public function test_premiered_wins(): void
    {
        $anime = self::anime(['premiered' => 'Fall 2019', 'summary_only' => true, 'aired' => self::aired(4, 2020)]);

        $this->assertSame([2019, 'fall'], [$anime->year, $anime->season]);
    }

    #[DataProvider('months')]
    public function test_summary_only_falls_back_to_the_start_date(int $month, string $season): void
    {
        $anime = self::anime(['summary_only' => true, 'aired' => self::aired($month, 2021)]);

        $this->assertSame([null, $season], [$anime->year, $anime->season]); // REST keeps jikan's year rule
        $this->assertSame(2021, (new Year)($anime));
    }

    public static function months(): array
    {
        return [[1, 'winter'], [3, 'winter'], [4, 'spring'], [6, 'spring'], [7, 'summer'], [9, 'summer'], [10, 'fall'], [12, 'fall']];
    }

    public function test_summary_only_with_a_year_but_no_month_has_no_season(): void
    {
        $anime = self::anime(['summary_only' => true, 'aired' => self::aired(null, 2021)]);

        $this->assertSame([null, null], [$anime->year, $anime->season]);
        $this->assertSame(2021, (new Year)($anime));
    }

    public function test_full_document_without_premiered_keeps_null_in_rest_but_not_in_graphql(): void
    {
        // a movie: MyAnimeList gives it no premiere season
        $anime = self::anime(['summary_only' => false, 'aired' => self::aired(4, 2016)]);

        $this->assertSame([null, null], [$anime->year, $anime->season]);
        $this->assertSame(2016, (new Year)($anime));
    }

    public function test_graphql_year_prefers_the_premiere(): void
    {
        $this->assertSame(2019, (new Year)(self::anime(['premiered' => 'Fall 2019', 'aired' => self::aired(4, 2020)])));
        $this->assertNull((new Year)(self::anime([])));
    }
}
