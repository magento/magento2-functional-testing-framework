<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magento\FunctionalTestingFramework\DataGenerator\Handlers\SecretStorage\Psr7;

use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

/**
 * Minimal PSR-17 factory, creating this namespace's own PSR-7 objects.
 *
 * Avoids a dependency on a third-party PSR-7/17 implementation purely to
 * build the small, fixed-shape requests sent to Vault.
 */
class HttpFactory implements RequestFactoryInterface, StreamFactoryInterface
{
    /**
     * @inheritdoc
     *
     * @return RequestInterface
     */
    public function createRequest(string $method, $uri): RequestInterface
    {
        return new Request($method, $uri instanceof UriInterface ? $uri : new Uri($uri));
    }

    /**
     * @inheritdoc
     *
     * @return StreamInterface
     */
    public function createStream(string $content = ''): StreamInterface
    {
        return new Stream($content);
    }

    /**
     * @inheritdoc
     *
     * @return StreamInterface
     */
    public function createStreamFromFile(string $filename, string $mode = 'r'): StreamInterface
    {
        $resource = fopen($filename, $mode);
        if ($resource === false) {
            throw new \RuntimeException("Unable to open file: $filename");
        }
        return $this->createStreamFromResource($resource);
    }

    /**
     * @inheritdoc
     *
     * @return StreamInterface
     */
    public function createStreamFromResource($resource): StreamInterface
    {
        $stream = new Stream();
        $stream->write(stream_get_contents($resource));
        fclose($resource);
        $stream->rewind();
        return $stream;
    }
}
