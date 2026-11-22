<?php

namespace Yarm\Yarm\Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Mockery;
use Tests\TestCase;
use Yarm\Yarm\Http\Controllers\Api\AuthController;

class ApiTokenErrorResponseTest extends TestCase
{
    public function test_token_failure_is_reported_without_exposing_internal_details(): void
    {
        $exception = new \RuntimeException('SQLSTATE[42S02]: secret_database.personal_access_tokens does not exist');
        $handler = Mockery::mock(ExceptionHandler::class);
        $handler->shouldReceive('report')->once()->with($exception);
        $this->app->instance(ExceptionHandler::class, $handler);
        Auth::shouldReceive('attempt')->once()->andReturn(true);

        // Fail the database read without connecting to or modifying a database.
        $connection = Mockery::mock(Connection::class)->makePartial();
        $connection->setQueryGrammar(new \Illuminate\Database\Query\Grammars\Grammar($connection));
        $connection->setPostProcessor(new \Illuminate\Database\Query\Processors\Processor);
        $connection->shouldReceive('select')->andThrow($exception);
        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andReturn($connection);
        $originalResolver = User::getConnectionResolver();

        try {
            User::setConnectionResolver($resolver);
            $request = Request::create('/api/createToken', 'POST', [], [], [], [
                'PHP_AUTH_USER' => 'user@example.test',
                'PHP_AUTH_PW' => 'test-password',
            ]);
            $response = (new AuthController)->createToken($request);

            $this->assertSame(500, $response->getStatusCode());
            $this->assertSame([
                'status' => 500,
                'message' => 'Unable to create API token.',
            ], $response->getData(true));
            $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
            $this->assertStringNotContainsString('secret_database', $response->getContent());
        } finally {
            User::setConnectionResolver($originalResolver);
        }
    }
}
