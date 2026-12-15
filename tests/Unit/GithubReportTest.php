<?php

namespace Tests\Unit;

use App\Exceptions\GithubReport;
use Illuminate\Http\Request;
use Jikan\Exception\ParserException;
use Mockery;
use Predis\Connection\ConnectionException;
use Predis\Connection\NodeConnectionInterface;
use Tests\TestCase;

/**
 * The "report this on GitHub" link built from an exception and the request that caused it.
 */
final class GithubReportTest extends TestCase
{
    private function report(?\Throwable $e = null, string $uri = '/v4/anime/1?foo=bar', ?string $repo = null): GithubReport
    {
        return GithubReport::make($e ?? new \RuntimeException('boom', 42), Request::create($uri, 'POST'), $repo);
    }

    /** @return array<string, string> the query string of the issue url, decoded */
    private function issueQuery(GithubReport $report): array
    {
        parse_str((string) parse_url((string) $report, PHP_URL_QUERY), $query);

        return $query;
    }

    public function test_it_links_to_the_new_bug_issue_form_of_the_configured_repository(): void
    {
        config(['jikan.github_rest' => 'someone/jikan-fork']);

        $url = (string) $this->report();

        $this->assertStringStartsWith('https://github.com/someone/jikan-fork/issues/new?template=bug.yml&title=', $url);
    }

    public function test_an_explicit_repository_wins_over_the_configured_one(): void
    {
        config(['jikan.github_rest' => 'someone/jikan-fork']);

        $this->assertStringStartsWith('https://github.com/other/repo/issues/new?', (string) $this->report(repo: 'other/repo'));
    }

    public function test_the_title_has_a_bug_emoji_the_instance_type_and_the_short_exception_name(): void
    {
        $title = $this->issueQuery($this->report(new ParserException('x')))['title'];

        $this->assertSame('🐛 [UNKNOWN] Generated Issue: ParserException', $title);
    }

    public function test_the_current_behaviour_has_the_exception_class_code_message_and_where_it_was_thrown(): void
    {
        $e = new \RuntimeException('boom', 42);

        $behaviour = $this->issueQuery($this->report($e))['current_behavior'];

        $this->assertStringContainsString('```RuntimeException```', $behaviour);
        $this->assertStringContainsString('Status code: ```42```', $behaviour);
        $this->assertStringContainsString('Message: ```boom```', $behaviour);
        $this->assertStringContainsString("Trace: ```{$e->getFile()} on line {$e->getLine()}```", $behaviour);
    }

    public function test_the_repro_steps_have_the_method_and_the_uri_with_its_query_string(): void
    {
        $this->assertSame('Http Request: `POST /v4/anime/1?foo=bar`', $this->issueQuery($this->report())['repro_steps']);
    }

    public function test_the_environment_has_the_php_and_parser_versions(): void
    {
        $env = $this->issueQuery($this->report())['system_env'];

        $this->assertStringContainsString('PHP: ```'.PHP_VERSION.'```', $env);
        $this->assertMatchesRegularExpression('/Jikan Parser Version: ```\S+```/', $env);
        $this->assertStringNotContainsString('**', $env);
        $this->assertSame('The API should have returned a successful response with data.', $this->issueQuery($this->report())['expected_behavior']);
    }

    public function test_special_characters_of_the_message_are_encoded_so_they_cannot_break_out_of_the_link(): void
    {
        $url = (string) $this->report(new \RuntimeException('a&b=c #d'));

        $this->assertStringNotContainsString('a&b=c', $url);
        $this->assertStringContainsString('a%26b%3Dc+%23d', $url);
        $this->assertSame(1, substr_count($url, '&current_behavior='));
    }

    public function test_the_setters_replace_what_the_report_says(): void
    {
        $report = $this->report()
            ->setName('App\\Custom\\ThingException')
            ->setCode('418')
            ->setError('teapot')
            ->setRepo('me/mine')
            ->setTrace('here on line 1')
            ->setJikanVersion('9.9.9')
            ->setRedisRunning('Connected')
            ->setInstanceType('OFFICIAL');
        $query = $this->issueQuery($report);

        $this->assertSame('ThingException', $report->getClassName());
        $this->assertStringStartsWith('https://github.com/me/mine/issues/new?', (string) $report);
        $this->assertSame('🐛 [OFFICIAL] Generated Issue: ThingException', $query['title']);
        $this->assertStringContainsString('Status code: ```418```', $query['current_behavior']);
        $this->assertStringContainsString('Message: ```teapot```', $query['current_behavior']);
        $this->assertStringContainsString('Trace: ```here on line 1```', $query['current_behavior']);
        $this->assertStringContainsString('```9.9.9```', $query['system_env']);
        $this->assertStringContainsString('Is redis used: ```Connected```', $query['system_env']);
    }

    public function test_redis_is_not_mentioned_as_running_when_caching_is_off_or_the_cache_is_not_redis(): void
    {
        config(['jikan.caching' => false, 'cache.default' => 'redis']);
        $this->assertStringContainsString('Is redis used: ``````', $this->issueQuery($this->report())['system_env']);

        config(['jikan.caching' => true, 'cache.default' => 'array']);
        $this->assertStringContainsString('Is redis used: ``````', $this->issueQuery($this->report())['system_env']);
    }

    public function test_it_reports_redis_as_connected_when_it_answers_pong(): void
    {
        config(['jikan.caching' => true, 'cache.default' => 'Redis']);
        $this->app->instance('redis', Mockery::mock(['ping' => " PONG\n"]));

        $this->assertStringContainsString('Is redis used: ```Connected```', $this->issueQuery($this->report())['system_env']);
    }

    public function test_it_reports_redis_as_disconnected_when_it_answers_something_else(): void
    {
        config(['jikan.caching' => true, 'cache.default' => 'redis']);
        $this->app->instance('redis', Mockery::mock(['ping' => 'LOADING']));

        $this->assertStringContainsString('Is redis used: ```Disconnected```', $this->issueQuery($this->report())['system_env']);
    }

    public function test_an_unreachable_redis_does_not_make_the_report_fail(): void
    {
        config(['jikan.caching' => true, 'cache.default' => 'redis']);
        $redis = Mockery::mock();
        $redis->shouldReceive('ping')->andThrow(new ConnectionException(Mockery::mock(NodeConnectionInterface::class), 'refused'));
        $this->app->instance('redis', $redis);

        $this->assertStringContainsString('Is redis used: ``````', $this->issueQuery($this->report())['system_env']);
    }

    public function test_outside_the_test_environment_the_instance_type_comes_from_the_server_name(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $original = $_SERVER['SERVER_NAME'] ?? null;
        try {
            $_SERVER['SERVER_NAME'] = 'api.jikan.moe';
            $this->assertStringContainsString('[OFFICIAL]', $this->issueQuery($this->report())['title']);

            $_SERVER['SERVER_NAME'] = 'my.host.example';
            $this->assertStringContainsString('[HOSTED]', $this->issueQuery($this->report())['title']);

            unset($_SERVER['SERVER_NAME']);
            $this->assertStringContainsString('[HOSTED-RR]', $this->issueQuery($this->report())['title']);
        } finally {
            if ($original === null) {
                unset($_SERVER['SERVER_NAME']);
            } else {
                $_SERVER['SERVER_NAME'] = $original;
            }
        }
    }
}
