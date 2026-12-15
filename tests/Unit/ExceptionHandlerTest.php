<?php

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Tests\Unit;

use App\Events\SourceHeartbeatEvent;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Jikan\Exception\BadResponseException;
use Jikan\Exception\ParserException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpClient\Exception\TimeoutException;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

/**
 * What the REST API answers (status and error type) for each kind of failure, and which failures get logged.
 */
final class ExceptionHandlerTest extends TestCase
{
    private function render(\Throwable $e): TestResponse
    {
        $response = $this->app->make(ExceptionHandler::class)->render(Request::create('/v4/anime/1'), $e);

        return TestResponse::fromBaseResponse($response);
    }

    public function test_upstream404_is_a_resource_does_not_exist_answer_and_is_not_reported()
    {
        $e = new BadResponseException('not found', 404);

        $this->render($e)->assertStatus(404)->assertJson(['status' => 404, 'type' => 'BadResponseException', 'message' => 'Resource does not exist']);
        $this->assertFalse($this->app->make(ExceptionHandler::class)->shouldReport($e));
    }

    public function test_upstream_rate_limit_is_passed_on_and_reported()
    {
        $e = new BadResponseException('slow down', 429);

        $this->render($e)->assertStatus(429)->assertJson(['type' => 'RateLimitException']);
        $this->assertTrue($this->app->make(ExceptionHandler::class)->shouldReport($e));
    }

    #[DataProvider('upstreamServerErrors')]
    public function test_upstream_server_errors_are_an_upstream_exception_and_mark_the_source_unhealthy(int $code)
    {
        Event::fake([SourceHeartbeatEvent::class]);

        $this->render(new BadResponseException('down', $code))->assertStatus(500)->assertJson(['type' => 'UpstreamException']);

        Event::assertDispatched(SourceHeartbeatEvent::class);
    }

    /** @return array<string, array{int}> */
    public static function upstreamServerErrors(): array
    {
        return ['403' => [403], '500' => [500], '502' => [502], '503' => [503], '504' => [504]];
    }

    public function test_other_upstream_statuses_keep_their_status()
    {
        $this->render(new BadResponseException('teapot', 418))->assertStatus(418)->assertJson(['status' => 418, 'type' => 'BadResponseException']);
    }

    #[DataProvider('invalidStatuses')]
    public function test_an_upstream_failure_without_a_real_http_status_is_a_bad_gateway(int $code)
    {
        $e = new BadResponseException('no status', $code);

        $this->render($e)->assertStatus(502)->assertJson(['status' => 502, 'type' => 'BadResponseException']);
        $this->assertTrue($this->app->make(ExceptionHandler::class)->shouldReport($e));
    }

    /** @return array<string, array{int}> */
    public static function invalidStatuses(): array
    {
        return ['zero' => [0], 'below 100' => [99], 'above 599' => [600]];
    }

    public function test_non404_failures_are_still_reported_even_with_a404_code()
    {
        $this->assertTrue($this->app->make(ExceptionHandler::class)->shouldReport(new \RuntimeException('boom', 404)));
    }

    public function test_timeout_marks_the_source_unhealthy()
    {
        Event::fake([SourceHeartbeatEvent::class]);

        $this->render(new TimeoutException('timed out'))->assertStatus(500)->assertJson(['type' => 'UpstreamException']);

        Event::assertDispatched(SourceHeartbeatEvent::class);
    }

    public function test_transport_failure_marks_the_source_unhealthy()
    {
        Event::fake([SourceHeartbeatEvent::class]);

        $this->render(new TransportException('refused'))->assertStatus(500)->assertJson(['type' => 'UpstreamException']);

        Event::assertDispatched(SourceHeartbeatEvent::class);
    }

    public function test_validation_failure_lists_the_messages_as_a_bad_request()
    {
        $validator = Validator::make(['limit' => 'x'], ['limit' => 'integer']);

        $this->render(new ValidationException($validator))
            ->assertStatus(400)
            ->assertJson(['type' => 'ValidationException'])
            ->assertJsonStructure(['messages' => ['limit']]);
    }

    public function test_bad_request_is_reported_with_its_message()
    {
        $this->render(new BadRequestException('bad input'))->assertStatus(400)->assertJson(['type' => 'BadRequestException', 'message' => 'bad input']);
    }

    public function test_not_found_is_an_http_exception()
    {
        $e = new NotFoundHttpException('nope');

        $this->render($e)->assertStatus(404)->assertJson(['type' => 'HttpException', 'message' => 'Not Found']);
        $this->assertFalse($this->app->make(ExceptionHandler::class)->shouldReport($e));
    }

    public function test_parser_failure_is_a_sanitised_parser_exception()
    {
        $this->render(new ParserException('markup changed'))->assertStatus(500)->assertJson(['type' => 'ParserException']);
    }

    public function test_anything_else_is_an_unhandled_exception()
    {
        $this->render(new \RuntimeException('boom'))->assertStatus(500)->assertJson(['type' => 'Exception', 'error' => 'boom']);
    }
}
