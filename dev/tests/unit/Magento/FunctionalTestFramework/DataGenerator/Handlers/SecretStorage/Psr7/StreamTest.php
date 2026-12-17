<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace tests\unit\Magento\FunctionalTestFramework\DataGenerator\Handlers\SecretStorage\Psr7;

use Magento\FunctionalTestingFramework\DataGenerator\Handlers\SecretStorage\Psr7\Stream;
use tests\unit\Util\MagentoTestCase;

class StreamTest extends MagentoTestCase
{
    public function testToStringReturnsInitialContentWithoutConsumingIt(): void
    {
        $stream = new Stream('test-secret');

        $this->assertSame('test-secret', (string) $stream);
        $this->assertSame('test-secret', (string) $stream);
    }

    public function testWriteAndReadRoundTrip(): void
    {
        $stream = new Stream();
        $stream->write('test-secret');
        $stream->rewind();

        $this->assertSame('test', $stream->read(4));
        $this->assertSame('-secret', $stream->getContents());
    }

    public function testGetSizeReflectsWrittenContent(): void
    {
        $stream = new Stream('test-secret');

        $this->assertSame(strlen('test-secret'), $stream->getSize());
    }

    public function testEofAndDetach(): void
    {
        $stream = new Stream('test-secret');
        $stream->rewind();

        $this->assertFalse($stream->eof());
        $this->assertNotNull($stream->detach());
        $this->assertTrue($stream->eof());
        $this->assertNull($stream->getSize());
    }

    public function testOperationsOnDetachedStreamThrow(): void
    {
        $stream = new Stream();
        $stream->detach();

        $this->expectException(\RuntimeException::class);
        $stream->read(1);
    }

    public function testGetMetadataReturnsStreamMetaData(): void
    {
        $stream = new Stream('test-secret');

        $this->assertIsArray($stream->getMetadata());
        $this->assertSame('php://temp', $stream->getMetadata('uri'));
    }
}
