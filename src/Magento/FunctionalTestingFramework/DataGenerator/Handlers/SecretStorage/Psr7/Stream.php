<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magento\FunctionalTestingFramework\DataGenerator\Handlers\SecretStorage\Psr7;

use Psr\Http\Message\StreamInterface;

/**
 * Minimal in-memory PSR-7 stream, backed by a native PHP stream resource.
 *
 * Avoids a dependency on a third-party PSR-7 implementation for the small,
 * fixed-size request/response bodies used by the Vault HTTP client.
 */
class Stream implements StreamInterface
{
    /**
     * @var resource|null
     */
    private $resource;

    /**
     * Stream constructor
     *
     * @param string $content Initial contents of the stream.
     */
    public function __construct(string $content = '')
    {
        $this->resource = fopen('php://temp', 'r+');
        if ($content !== '') {
            fwrite($this->resource, $content);
            fseek($this->resource, 0);
        }
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function __toString(): string
    {
        try {
            $this->seek(0);
            return $this->getContents();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * @inheritdoc
     *
     * @return void
     */
    public function close(): void
    {
        if ($this->resource !== null) {
            fclose($this->resource);
            $this->resource = null;
        }
    }

    /**
     * @inheritdoc
     *
     * @return resource|null
     */
    public function detach()
    {
        $resource = $this->resource;
        $this->resource = null;
        return $resource;
    }

    /**
     * @inheritdoc
     *
     * @return integer|null
     */
    public function getSize(): ?int
    {
        if ($this->resource === null) {
            return null;
        }
        $stats = fstat($this->resource);
        return $stats['size'] ?? null;
    }

    /**
     * @inheritdoc
     *
     * @return integer
     */
    public function tell(): int
    {
        $this->assertAttached();
        $position = ftell($this->resource);
        if ($position === false) {
            throw new \RuntimeException('Unable to determine stream position');
        }
        return $position;
    }

    /**
     * @inheritdoc
     *
     * @return boolean
     */
    public function eof(): bool
    {
        return $this->resource === null || feof($this->resource);
    }

    /**
     * @inheritdoc
     *
     * @return boolean
     */
    public function isSeekable(): bool
    {
        return true;
    }

    /**
     * @inheritdoc
     *
     * @return void
     */
    public function seek(int $offset, int $whence = SEEK_SET): void
    {
        $this->assertAttached();
        if (fseek($this->resource, $offset, $whence) === -1) {
            throw new \RuntimeException('Unable to seek to stream position ' . $offset);
        }
    }

    /**
     * @inheritdoc
     *
     * @return void
     */
    public function rewind(): void
    {
        $this->seek(0);
    }

    /**
     * @inheritdoc
     *
     * @return boolean
     */
    public function isWritable(): bool
    {
        return true;
    }

    /**
     * @inheritdoc
     *
     * @return integer
     */
    public function write(string $string): int
    {
        $this->assertAttached();
        $written = fwrite($this->resource, $string);
        if ($written === false) {
            throw new \RuntimeException('Unable to write to stream');
        }
        return $written;
    }

    /**
     * @inheritdoc
     *
     * @return boolean
     */
    public function isReadable(): bool
    {
        return true;
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function read(int $length): string
    {
        $this->assertAttached();
        $data = fread($this->resource, $length);
        if ($data === false) {
            throw new \RuntimeException('Unable to read from stream');
        }
        return $data;
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function getContents(): string
    {
        $this->assertAttached();
        $contents = stream_get_contents($this->resource);
        if ($contents === false) {
            throw new \RuntimeException('Unable to read remaining contents of stream');
        }
        return $contents;
    }

    /**
     * @inheritdoc
     *
     * @return mixed
     */
    public function getMetadata(?string $key = null)
    {
        if ($this->resource === null) {
            return $key === null ? [] : null;
        }
        $metadata = stream_get_meta_data($this->resource);
        if ($key === null) {
            return $metadata;
        }
        return $metadata[$key] ?? null;
    }

    /**
     * Ensure the underlying resource is still attached before use.
     *
     * @return void
     * @throws \RuntimeException
     */
    private function assertAttached(): void
    {
        if ($this->resource === null) {
            throw new \RuntimeException('Stream is detached');
        }
    }
}
