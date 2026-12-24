<?php

declare(strict_types=1);

namespace Stardato\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Stardato\Response;

final class ResponseTest extends TestCase
{
    public function testWithHeadersMergesWithoutMutatingOriginal(): void
    {
        $response = new Response('body', 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        $copy = $response->withHeaders(['Set-Cookie' => 'a=1; HttpOnly']);

        $this->assertSame(['Content-Type' => 'text/html; charset=UTF-8'], $response->headers());
        $this->assertSame('a=1; HttpOnly', $copy->headers()['Set-Cookie']);
        $this->assertSame('body', $copy->content());
        $this->assertSame(200, $copy->status());
    }

    public function testMultiValueHeadersAreKeptAsListAndSent(): void
    {
        $response = new Response('ok', 200, [
            'Set-Cookie' => ['a=1; Path=/', 'b=2; HttpOnly; Path=/'],
        ]);

        $this->assertSame(['a=1; Path=/', 'b=2; HttpOnly; Path=/'], $response->headers()['Set-Cookie']);

        // send() must emit one header line per value (CLI: header() is a
        // no-op, this exercises the list branch without warnings).
        ob_start();
        try {
            $response->send();
            $output = (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        $this->assertSame('ok', $output);
    }
}
