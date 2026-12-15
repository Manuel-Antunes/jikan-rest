<?php

namespace Tests\Unit;

use App\Http\HttpHelper;
use App\Models\JikanApiModel;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Small pure helpers: HttpHelper (request fingerprints, cache expiry, empty objects) and the two Collection macros.
 */
final class HttpHelperAndMacrosTest extends TestCase
{
    public function test_the_request_type_is_the_resource_of_a_versioned_path_or_the_first_segment_otherwise(): void
    {
        $this->assertSame('anime', HttpHelper::requestType(Request::create('/v4/anime/1')));
        $this->assertSame('manga', HttpHelper::requestType(Request::create('/v3/manga')));
        $this->assertSame('graphql', HttpHelper::requestType(Request::create('/graphql/extra')));
    }

    public function test_the_api_version_is_the_number_of_the_first_segment(): void
    {
        $this->assertSame(4, HttpHelper::requestAPIVersion(Request::create('/v4/anime')));
        $this->assertSame(3, HttpHelper::requestAPIVersion(Request::create('/v3/anime')));
    }

    public function test_the_fingerprint_is_stable_per_uri_and_differs_by_query_string(): void
    {
        $a = HttpHelper::resolveRequestFingerprint(Request::create('/v4/anime?page=1'));

        $this->assertSame($a, HttpHelper::resolveRequestFingerprint(Request::create('/v4/anime?page=1')));
        $this->assertNotSame($a, HttpHelper::resolveRequestFingerprint(Request::create('/v4/anime?page=2')));
        $this->assertStringStartsWith('request:anime:', $a);
    }

    public function test_the_cache_expiry_is_the_configured_one_for_the_type_or_the_default(): void
    {
        config(['jikan.cache_expire_by_type' => ['anime' => 111], 'jikan.default_cache_expire' => 222]);

        $this->assertSame(111, HttpHelper::requestCacheExpiry('Anime'), 'the type is case insensitive');
        $this->assertSame(222, HttpHelper::requestCacheExpiry('manga'));
    }

    public function test_only_anime_and_manga_get_their_related_entries_restructured(): void
    {
        $data = ['title' => 'x', 'related' => ['Adaptation' => [['mal_id' => 1]], 'Sequel' => [['mal_id' => 2]]]];

        $this->assertSame($data, HttpHelper::serializeEmptyObjects('people', $data));
        $this->assertSame(
            [['relation' => 'Adaptation', 'entry' => [['mal_id' => 1]]], ['relation' => 'Sequel', 'entry' => [['mal_id' => 2]]]],
            HttpHelper::serializeEmptyObjects('anime', $data)['related'],
        );
    }

    public function test_no_related_entries_serialize_as_an_empty_json_list_as_the_v4_contract_documents_it(): void
    {
        // `relations` is an array of {relation, entry[]} in the OpenAPI schema (AnimeRelationsResource) and upstream
        // jikan-rest answers `[]` for it, not `{}`
        $data = HttpHelper::serializeEmptyObjects('manga', ['related' => []]);

        $this->assertSame('{"related":[]}', json_encode($data));
        $this->assertSame(['title' => 'x'], HttpHelper::serializeEmptyObjects('anime', ['title' => 'x']));
    }

    public function test_the_route_name_is_the_controller_action_without_its_namespace(): void
    {
        $request = Request::create('/v4/anime/1');
        $this->assertSame('App\Undefined', HttpHelper::getRouteName($request), 'no route');

        $request->setRouteResolver(fn () => new Route('GET', '/v4/anime/1', ['uses' => 'App\Http\Controllers\V4DB\AnimeController@main', 'controller' => 'App\Http\Controllers\V4DB\AnimeController@main']));
        $this->assertSame('AnimeController@main', HttpHelper::getRouteName($request));

        $request->setRouteResolver(fn () => new Route('GET', '/v4/anime/1', fn () => 'closure'));
        $this->assertSame('App\Undefined', HttpHelper::getRouteName($request), 'a closure has no name');
    }

    public function test_to_the_error_flag_of_a_response_is_only_true_for_an_error_body(): void
    {
        $this->assertTrue(HttpHelper::hasError(response()->json(['error' => 'x'])));
        $this->assertFalse(HttpHelper::hasError(response()->json(['data' => 1])));
    }

    public function test_to_two_dimensional_array_with_dotted_keys_flattens_nested_arrays(): void
    {
        $flat = collect(['a' => 1, 'b' => ['c' => 2, 'd' => ['e' => 3]], 'f' => [4, 5]])->to2dArrayWithDottedKeys('x.');

        $this->assertSame(['x.a' => 1, 'x.b.c' => 2, 'x.b.d.e' => 3, 'x.f.0' => 4, 'x.f.1' => 5], $flat);
        $this->assertSame(['a' => 1], collect(['a' => 1])->to2dArrayWithDottedKeys());
    }

    public function test_offset_get_first_reads_an_offset_of_the_first_item_whatever_its_shape(): void
    {
        $model = new class extends JikanApiModel
        {
            protected $table = 'nothing';
        };
        $model->setAttribute('title', 'from model');

        $this->assertSame('arr', collect([['k' => 'arr'], ['k' => 'second']])->offsetGetFirst('k'));
        $this->assertSame('inner', collect([collect(['k' => 'inner'])])->offsetGetFirst('k'));
        $this->assertSame('from model', collect([$model])->offsetGetFirst('title'));
        $this->assertSame('dflt', collect([['other' => 1]])->offsetGetFirst('k', 'dflt'));
        $this->assertSame('dflt', collect(['scalar'])->offsetGetFirst('k', 'dflt'));
        $this->assertSame('dflt', (new Collection)->offsetGetFirst('k', 'dflt'));
    }
}
