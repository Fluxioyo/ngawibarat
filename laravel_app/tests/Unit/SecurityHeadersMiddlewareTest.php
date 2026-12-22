<?php

namespace Tests\Unit;

use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SecurityHeadersMiddlewareTest extends TestCase
{
    public function test_https_request_receives_hsts(): void
    {
        $request = Request::create(
            'https://example.test/',
            'GET',
            [],
            [],
            [],
            ['HTTPS' => 'on', 'SERVER_PORT' => '443'],
        );

        $response = (new SecurityHeadersMiddleware())->handle(
            $request,
            static fn (): Response => new Response('ok'),
        );

        $this->assertSame(
            'max-age=31536000',
            $response->headers->get('Strict-Transport-Security'),
        );
    }

    public function test_http_request_does_not_receive_hsts(): void
    {
        $request = Request::create(
            'http://example.test/',
            'GET',
        );

        $response = (new SecurityHeadersMiddleware())->handle(
            $request,
            static fn (): Response => new Response('ok'),
        );

        $this->assertFalse(
            $response->headers->has('Strict-Transport-Security'),
        );
    }
}
