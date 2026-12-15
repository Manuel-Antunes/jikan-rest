<?php

namespace Tests\Unit\GraphQL;

use App\GraphQL\Support\CommunityFields;
use App\GraphQL\Support\CommunityNodes;
use App\Models\Anime;
use App\Models\Manga;
use App\Models\Profile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The raw arrays the resolvers of Review, ListUpdate, Recommendation, NewsArticle and ForumTopic accept: whichever family
 * produced them, a work's own items (which carry the member and get the work as `entry`), a member's (which carry the work
 * and get the member as `user`) and the tops (which carry both).
 */
class CommunityFieldsTest extends TestCase
{
    private const ENTRY = ['mal_id' => 5, 'type' => 'manga', 'title' => 'Berserk', 'url' => 'https://myanimelist.net/manga/5/Berserk', 'images' => ['jpg' => ['image_url' => 'u']]];

    private const USER = ['username' => 'ann', 'url' => 'https://myanimelist.net/profile/ann', 'images' => ['jpg' => ['image_url' => 'a']]];

    public function test_a_review_of_a_work_has_the_member_and_the_entry_the_producer_added(): void
    {
        $review = ['mal_id' => 1, 'user' => self::USER, 'entry' => self::ENTRY, 'episodes_watched' => null, 'chapters_read' => 33, 'reactions' => ['overall' => 4, 'love_it' => 2, 'well_written' => 1]];
        $fields = new CommunityFields;

        $author = $fields->user($review);
        $this->assertInstanceOf(Profile::class, $author);
        $this->assertSame(['ann', 'https://myanimelist.net/profile/ann'], [$author->username, $author->url]);
        $this->assertTrue($author->knows('url') && $author->knows('images') && ! $author->knows('about'));
        $work = $fields->work($review);
        $this->assertInstanceOf(Manga::class, $work);
        $this->assertSame([5, 'Berserk'], [$work->mal_id, $work->title]);
        $this->assertSame(33, $fields->progress($review));
        $this->assertSame(['overall' => 4, 'nice' => 0, 'loveIt' => 2, 'funny' => 0, 'confusing' => 0, 'informative' => 0, 'wellWritten' => 1, 'creative' => 0], $fields->reactions($review));
    }

    public function test_a_review_of_the_top_cites_the_work_by_its_page_when_the_entry_has_no_type(): void
    {
        $review = ['entry' => ['mal_id' => 9, 'url' => 'https://myanimelist.net/anime/9/X', 'title' => 'X', 'images' => null], 'user' => self::USER, 'episodes_watched' => 12];
        $fields = new CommunityFields;

        $this->assertInstanceOf(Anime::class, $fields->work($review));
        $this->assertSame(12, $fields->progress($review));
        $this->assertNull($fields->reactions($review));
    }

    public function test_an_entry_of_no_work_is_no_work(): void
    {
        $this->assertNull((new CommunityFields)->work(['entry' => ['mal_id' => 1, 'url' => 'https://myanimelist.net/people/1/X']]));
        $this->assertNull((new CommunityFields)->work([]));
    }

    public function test_a_list_update_of_a_work_and_one_of_a_member(): void
    {
        $fields = new CommunityFields;
        $ofWork = ['user' => self::USER, 'entry' => self::ENTRY, 'score' => 8, 'status' => 'Reading', 'chapters_read' => 10, 'chapters_total' => 100, 'volumes_read' => 1, 'volumes_total' => 12, 'date' => '2026-01-02T03:04:05+00:00'];
        $ofMember = ['entry' => ['mal_id' => 1, 'url' => 'https://myanimelist.net/anime/1/x', 'title' => 'A', 'images' => null], 'status' => 'Watching', 'episodes_seen' => 3, 'episodes_total' => null, 'date' => '2026-01-02T03:04:05+00:00'];

        $this->assertSame([10, 100], [$fields->progress($ofWork), $fields->total($ofWork)]);
        $this->assertSame([3, null], [$fields->progress($ofMember), $fields->total($ofMember)]);
        $this->assertNull($fields->user($ofMember), 'the producer adds the member');
        $this->assertSame('ann', $fields->user($ofWork)->username);
    }

    public function test_a_recommendation_is_a_pair_of_works(): void
    {
        $recommendation = ['mal_id' => '1-2', 'entry' => [
            ['mal_id' => 1, 'url' => 'https://myanimelist.net/anime/1/a', 'title' => 'A', 'images' => null],
            ['mal_id' => 2, 'url' => 'https://myanimelist.net/manga/2/b', 'title' => 'B', 'images' => null],
        ]];

        $works = (new CommunityFields)->works($recommendation);

        $this->assertInstanceOf(Anime::class, $works[0]);
        $this->assertInstanceOf(Manga::class, $works[1]);
    }

    public function test_news_and_forum_authors_are_named_by_username_and_url(): void
    {
        $author = (new CommunityFields)->author(['author_username' => 'ann', 'author_url' => 'https://myanimelist.net/profile/ann']);

        $this->assertSame('ann', $author->username);
        $this->assertTrue($author->knows('url') && ! $author->knows('images'));
        $this->assertNull((new CommunityFields)->author(['author_username' => '']));
        $this->assertNull((new CommunityFields)->author([]));
    }

    #[DataProvider('dates')]
    public function test_dates_are_read_from_text_or_dates(mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, CommunityFields::carbon($value)?->toIso8601String());
    }

    public static function dates(): array
    {
        return [
            'iso' => ['2026-01-02T03:04:05+00:00', '2026-01-02T03:04:05+00:00'],
            'date' => [new \DateTimeImmutable('2026-01-02T03:04:05+00:00'), '2026-01-02T03:04:05+00:00'],
            'empty' => ['', null],
            'null' => [null, null],
            'garbage' => ['not a date', null],
        ];
    }

    public function test_the_episodes_of_the_watch_page_are_videos(): void
    {
        $this->assertSame(
            [['number' => 3, 'title' => null, 'label' => 'Episode 3', 'url' => 'u', 'images' => null]],
            (new CommunityFields)->episodes(['episodes' => [['mal_id' => 3, 'title' => 'Episode 3', 'url' => 'u', 'premium' => false]]]),
        );
    }

    public function test_the_type_of_an_entry_is_its_own_or_the_page_it_points_at(): void
    {
        $this->assertSame('anime', CommunityNodes::typeOf(['type' => 'Anime']));
        $this->assertSame('manga', CommunityNodes::typeOf(['type' => 'TV', 'url' => 'https://myanimelist.net/manga/1/x']));
        $this->assertNull(CommunityNodes::typeOf(['url' => 'https://example.test/anime/1']));
    }
}
