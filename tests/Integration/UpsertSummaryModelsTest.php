<?php

namespace Tests\Integration;

use App\Models\Character;
use App\Models\Club;
use App\Models\Magazine;
use App\Models\Manga;
use App\Models\Person;
use App\Models\Producers;
use App\Models\Profile;
use Tests\Concerns\UsesScoutFlush;
use Tests\Concerns\UsesSyntheticMongoDbTransaction;
use Tests\IntegrationTestCase;

/** Hydratable::upsertSummary on every entity model (Anime's own cases are in AnimeUpsertSummaryTest). */
class UpsertSummaryModelsTest extends IntegrationTestCase
{
    use UsesScoutFlush;
    use UsesSyntheticMongoDbTransaction;

    private const IMAGES = ['jpg' => ['image_url' => 'https://cdn.myanimelist.net/a.jpg']];

    public function test_a_character_of_the_top_and_of_the_search_is_one_document_that_gathers_what_each_list_carries(): void
    {
        Character::upsertSummary(['mal_id' => 7, 'rank' => 1, 'title' => 'Lelouch', 'url' => 'https://myanimelist.net/character/7', 'images' => self::IMAGES, 'name_kanji' => 'ルルーシュ', 'favorites' => 100]);
        Character::upsertSummary(['mal_id' => 7, 'name' => 'Lelouch Lamperouge', 'url' => 'https://myanimelist.net/character/7', 'images' => self::IMAGES, 'alternative_names' => ['Zero']]);

        $character = Character::query()->where('mal_id', 7)->sole();
        $this->assertTrue($character->summary_only);
        $this->assertSame('character:7', $character->request_hash);
        $this->assertSame(['Lelouch Lamperouge', 'ルルーシュ', ['Zero'], 100, self::IMAGES], [$character->name, $character->name_kanji, $character->nicknames, $character->favorites, $character->images]);
        $this->assertArrayNotHasKey('summary_only', $character->toArray());
    }

    public function test_a_full_character_only_has_its_favorites_refreshed(): void
    {
        Character::factory()->createOne(['mal_id' => 7, 'name' => 'Stored', 'about' => 'The full page', 'member_favorites' => 1]);

        Character::upsertSummary(['mal_id' => 7, 'title' => 'From the top', 'favorites' => 99]);

        $character = Character::query()->where('mal_id', 7)->sole();
        $this->assertNotTrue($character->summary_only);
        $this->assertSame(['Stored', 'The full page', 99], [$character->name, $character->about, $character->member_favorites]);
        $this->assertSame(1, Character::query()->where('mal_id', 7)->count());
    }

    public function test_a_person_takes_the_top_and_the_search_names_and_the_birthday(): void
    {
        Person::upsertSummary(['mal_id' => 3, 'title' => 'Yamadera, Kouichi', 'url' => 'https://myanimelist.net/people/3', 'images' => self::IMAGES, 'birthday' => '1961-06-18T00:00:00+00:00', 'favorites' => 5000]);
        Person::upsertSummary(['mal_id' => 3, 'name' => 'Yamadera, Kouichi', 'alternative_names' => ['Koichi Yamadera']]);

        $person = Person::query()->where('mal_id', 3)->sole();
        $this->assertTrue($person->summary_only);
        $this->assertSame(['Yamadera, Kouichi', ['Koichi Yamadera'], 5000, '1961-06-18T00:00:00+00:00'], [$person->name, $person->alternate_names, $person->favorites, $person->birthday]);
    }

    public function test_a_producer_keeps_the_name_and_the_anime_count_of_the_list(): void
    {
        Producers::upsertSummary(['mal_id' => 11, 'name' => 'Madhouse', 'url' => 'https://myanimelist.net/anime/producer/11', 'count' => 400]);
        Producers::upsertSummary(['mal_id' => 11, 'name' => 'Madhouse', 'url' => 'https://myanimelist.net/anime/producer/11', 'count' => 410]);

        $producer = Producers::query()->where('mal_id', 11)->sole();
        $this->assertTrue($producer->summary_only);
        $this->assertSame(['producers:11', 'Madhouse', 410], [$producer->request_hash, $producer->name, $producer->count]);
    }

    public function test_a_club_takes_the_name_and_the_page_and_a_magazine_the_count(): void
    {
        Club::upsertSummary(['mal_id' => 4, 'name' => 'Anime Club', 'url' => 'https://myanimelist.net/clubs.php?cid=4']);
        Magazine::upsertSummary(['mal_id' => 83, 'name' => 'Shounen Jump', 'url' => 'https://myanimelist.net/manga/magazine/83', 'count' => 900]);

        $this->assertSame(['Anime Club', true], [Club::query()->where('mal_id', 4)->sole()->name, Club::query()->where('mal_id', 4)->sole()->summary_only]);
        $magazine = Magazine::query()->where('mal_id', 83)->sole();
        $this->assertSame(['Shounen Jump', 900, true], [$magazine->name, $magazine->count, $magazine->summary_only]);
    }

    public function test_a_user_is_stored_by_the_username_without_a_mal_id(): void
    {
        Profile::upsertSummary(['username' => 'Xinil', 'url' => 'https://myanimelist.net/profile/Xinil', 'images' => self::IMAGES, 'last_online' => '2026-12-01T00:00:00+00:00']);
        Profile::upsertSummary(['username' => 'Ryo', 'url' => 'https://myanimelist.net/profile/Ryo']);
        Profile::upsertSummary(['username' => 'Xinil', 'url' => 'https://myanimelist.net/profile/Xinil', 'last_online' => '2026-12-02T00:00:00+00:00']);

        $profile = Profile::query()->where('internal_username', 'Xinil')->sole();
        $this->assertSame(['Xinil', 'profile:Xinil', true, '2026-12-02T00:00:00+00:00'], [$profile->username, $profile->request_hash, $profile->summary_only, $profile->last_online]);
        $this->assertSame(2, Profile::query()->count());
        $this->assertSame('Xinil', Profile::stubFor('Xinil')->hydrationKey());
    }

    public function test_a_manga_of_a_list_gets_its_published_range(): void
    {
        Manga::upsertSummary(['mal_id' => 2, 'title' => 'Berserk', 'type' => 'Manga', 'chapters' => null, 'publishing' => true, 'start_date' => '1989-08-25T00:00:00+00:00', 'end_date' => null, 'score' => 9.4]);

        $manga = Manga::query()->where('mal_id', 2)->sole();
        $this->assertTrue($manga->summary_only);
        $this->assertSame(['day' => 25, 'month' => 8, 'year' => 1989], $manga->published['prop']['from']);
        $this->assertSame(['Berserk', true, 9.4], [$manga->title, $manga->publishing, $manga->score]);
        $this->assertSame(2, $manga->hydrationKey());
    }
}
