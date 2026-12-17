<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace tests\unit\Magento\FunctionalTestFramework\DataGenerator\Handlers\SecretStorage\Psr7;

use Magento\FunctionalTestingFramework\DataGenerator\Handlers\SecretStorage\Psr7\Request;
use Magento\FunctionalTestingFramework\DataGenerator\Handlers\SecretStorage\Psr7\Uri;
use tests\unit\Util\MagentoTestCase;

class RequestTest extends MagentoTestCase
{
    public function testConstructorDerivesHostHeaderFromUri(): void
    {
        $request = new Request('GET', new Uri('http://127.0.0.1:8200/v1/secret'));

        $this->assertSame('127.0.0.1:8200', $request->getHeaderLine('Host'));
    }

    public function testHeaderLookupsAreCaseInsensitive(): void
    {
        $request = (new Request('GET', new Uri('http://127.0.0.1')))
            ->withHeader('X-Vault-Token', 'test-token');

        $this->assertTrue($request->hasHeader('x-vault-token'));
        $this->assertSame('test-token', $request->getHeaderLine('X-VAULT-TOKEN'));
    }

    public function testWithAddedHeaderAppendsRatherThanReplaces(): void
    {
        $request = (new Request('GET', new Uri('http://127.0.0.1')))
            ->withHeader('Accept', 'application/json')
            ->withAddedHeader('Accept', 'text/plain');

        $this->assertSame(['application/json', 'text/plain'], $request->getHeader('Accept'));
    }

    public function testWithoutHeaderRemovesIt(): void
    {
        $request = (new Request('GET', new Uri('http://127.0.0.1')))
            ->withHeader('X-Vault-Token', 'test-token')
            ->withoutHeader('X-Vault-Token');

        $this->assertFalse($request->hasHeader('X-Vault-Token'));
    }

    public function testWithMethodsReturnNewInstanceWithoutMutatingOriginal(): void
    {
        $original = new Request('GET', new Uri('http://127.0.0.1'));
        $withHeader = $original->withHeader('X-Vault-Token', 'test-token');

        $this->assertNotSame($original, $withHeader);
        $this->assertFalse($original->hasHeader('X-Vault-Token'));
        $this->assertTrue($withHeader->hasHeader('X-Vault-Token'));
    }

    public function testGetRequestTargetDefaultsToPathAndQuery(): void
    {
        $request = new Request('GET', new Uri('http://127.0.0.1/v1/secret?foo=bar'));

        $this->assertSame('/v1/secret?foo=bar', $request->getRequestTarget());
    }

    public function testGetRequestTargetDefaultsToSlashForEmptyPath(): void
    {
        $request = new Request('GET', new Uri('http://127.0.0.1'));

        $this->assertSame('/', $request->getRequestTarget());
    }
}
