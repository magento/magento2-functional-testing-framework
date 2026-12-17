<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace tests\unit\Magento\FunctionalTestFramework\DataGenerator\Handlers\SecretStorage\Psr7;

use Magento\FunctionalTestingFramework\DataGenerator\Handlers\SecretStorage\Psr7\Uri;
use tests\unit\Util\MagentoTestCase;

class UriTest extends MagentoTestCase
{
    /**
     * @dataProvider uriProvider
     */
    public function testParsesAndReassemblesUri(string $uri, string $expectedToString): void
    {
        $this->assertSame($expectedToString, (string) new Uri($uri));
    }

    public function uriProvider(): array
    {
        return [
            'default HTTPS port is omitted' => [
                'https://vault.example.test:443/v1/secret',
                'https://vault.example.test/v1/secret'
            ],
            'non-default port is kept' => [
                'http://127.0.0.1:8200/v1/secret',
                'http://127.0.0.1:8200/v1/secret'
            ],
            'IPv6 host is re-bracketed' => [
                'http://[::1]:8200/v1/secret',
                'http://[::1]:8200/v1/secret'
            ],
            'query and fragment are preserved' => [
                'http://127.0.0.1:8200/v1/secret?foo=bar#frag',
                'http://127.0.0.1:8200/v1/secret?foo=bar#frag'
            ],
        ];
    }

    public function testRejectsInvalidHost(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Uri('http://127.0.0.1'))->withHost("evil\r\nHost: injected");
    }

    public function testRejectsInvalidScheme(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Uri('http://127.0.0.1'))->withScheme('1invalid');
    }

    public function testRejectsPortOutOfRange(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Uri('http://127.0.0.1'))->withPort(70000);
    }

    public function testWithMethodsReturnNewInstanceWithoutMutatingOriginal(): void
    {
        $original = new Uri('http://127.0.0.1:8200/v1/secret');
        $withPath = $original->withPath('/v1/other');

        $this->assertNotSame($original, $withPath);
        $this->assertSame('/v1/secret', $original->getPath());
        $this->assertSame('/v1/other', $withPath->getPath());
    }

    public function testEncodesPathWithoutDoubleEncodingExistingPercentSequences(): void
    {
        $uri = (new Uri())->withPath('/a b/%2F');

        $this->assertSame('/a%20b/%2F', $uri->getPath());
    }
}
