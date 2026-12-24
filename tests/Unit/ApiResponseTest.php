<?php

declare(strict_types=1);

namespace Stardato\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Stardato\ApiResponse;

final class ApiResponseTest extends TestCase
{
    public function testHeadersReturnsNormalizedLowercaseHeadersIncludingSetCookie(): void
    {
        $response = new ApiResponse(200, [
            'Content-Type' => 'application/json',
            'Set-Cookie' => 'session=abc; HttpOnly; Path=/; SameSite=Lax',
            'X-Request-Id' => ' req-1 ',
        ], '{"ok":true}');

        $this->assertSame([
            'content-type' => 'application/json',
            'set-cookie' => 'session=abc; HttpOnly; Path=/; SameSite=Lax',
            'x-request-id' => 'req-1',
        ], $response->headers());
        $this->assertSame('application/json', $response->header('CONTENT-TYPE'));
        $this->assertSame('fallback', $response->header('x-missing', 'fallback'));
        $this->assertNull($response->header('x-missing'));
    }

    public function testMultipleSetCookiesArePreservedAsList(): void
    {
        $response = new ApiResponse(200, [
            'set-cookie' => [
                'session=abc; HttpOnly; Path=/',
                'theme=dark; Expires=Wed, 21 Oct 2026 07:28:00 GMT; Path=/',
            ],
        ]);

        $this->assertSame([
            'session=abc; HttpOnly; Path=/',
            'theme=dark; Expires=Wed, 21 Oct 2026 07:28:00 GMT; Path=/',
        ], $response->headers()['set-cookie']);
        $this->assertSame([
            'session=abc; HttpOnly; Path=/',
            'theme=dark; Expires=Wed, 21 Oct 2026 07:28:00 GMT; Path=/',
        ], $response->setCookies());
        // header() stays scalar-friendly: first value wins.
        $this->assertSame('session=abc; HttpOnly; Path=/', $response->header('set-cookie'));
    }

    public function testSetCookiesIsEmptyWhenBackendSentNone(): void
    {
        $response = new ApiResponse(204, ['content-type' => 'application/json']);

        $this->assertSame([], $response->setCookies());
        $this->assertSame(['content-type' => 'application/json'], $response->headers());
    }

    public function testSetCookiesDropsCrlfInjectionAttempts(): void
    {
        $response = new ApiResponse(200, [
            'set-cookie' => "session=abc\r\nX-Injected: evil",
        ]);

        $this->assertSame([], $response->setCookies());
    }

    public function testHeadersDoesNotModifyBody(): void
    {
        $response = new ApiResponse(200, ['set-cookie' => 'a=1'], '{"name":"Ada"}');

        $response->headers();
        $response->setCookies();

        $this->assertSame('{"name":"Ada"}', $response->body());
        $this->assertSame(['name' => 'Ada'], $response->data());
    }
}
