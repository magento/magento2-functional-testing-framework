<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magento\FunctionalTestingFramework\DataGenerator\Handlers\SecretStorage\Psr7;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

/**
 * Minimal PSR-7 outgoing request value object.
 *
 * Avoids a dependency on a third-party PSR-7 implementation for the simple
 * requests built by the Vault HTTP client.
 */
class Request implements RequestInterface
{
    /**
     * @var string
     */
    private $protocolVersion = '1.1';

    /**
     * Header values keyed by their original case, e.g. ['Content-Type' => ['application/json']].
     *
     * @var array
     */
    private $headers = [];

    /**
     * Maps a lowercased header name to its original case, for case-insensitive lookups.
     *
     * @var array
     */
    private $headerNames = [];

    /**
     * @var StreamInterface
     */
    private $body;

    /**
     * @var string
     */
    private $requestTarget = '';

    /**
     * @var string
     */
    private $method;

    /**
     * @var UriInterface
     */
    private $uri;

    /**
     * Request constructor
     *
     * @param string               $method
     * @param UriInterface         $uri
     * @param StreamInterface|null $body
     */
    public function __construct(string $method, UriInterface $uri, ?StreamInterface $body = null)
    {
        $this->method = $method;
        $this->uri = $uri;
        $this->body = $body ?? new Stream();
        $this->updateHostFromUri();
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function getProtocolVersion(): string
    {
        return $this->protocolVersion;
    }

    /**
     * @inheritdoc
     *
     * @return RequestInterface
     */
    public function withProtocolVersion(string $version): RequestInterface
    {
        $clone = clone $this;
        $clone->protocolVersion = $version;
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return array
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * @inheritdoc
     *
     * @return boolean
     */
    public function hasHeader(string $name): bool
    {
        return isset($this->headerNames[strtolower($name)]);
    }

    /**
     * @inheritdoc
     *
     * @return array
     */
    public function getHeader(string $name): array
    {
        $original = $this->headerNames[strtolower($name)] ?? null;
        return $original === null ? [] : $this->headers[$original];
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function getHeaderLine(string $name): string
    {
        return implode(', ', $this->getHeader($name));
    }

    /**
     * @inheritdoc
     *
     * @return RequestInterface
     */
    public function withHeader(string $name, $value): RequestInterface
    {
        $clone = clone $this;
        $clone->removeHeader($name);
        $clone->setHeader($name, $value);
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return RequestInterface
     */
    public function withAddedHeader(string $name, $value): RequestInterface
    {
        $clone = clone $this;
        $clone->setHeader($name, array_merge($clone->getHeader($name), (array) $value));
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return RequestInterface
     */
    public function withoutHeader(string $name): RequestInterface
    {
        $clone = clone $this;
        $clone->removeHeader($name);
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return StreamInterface
     */
    public function getBody(): StreamInterface
    {
        return $this->body;
    }

    /**
     * @inheritdoc
     *
     * @return RequestInterface
     */
    public function withBody(StreamInterface $body): RequestInterface
    {
        $clone = clone $this;
        $clone->body = $body;
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function getRequestTarget(): string
    {
        if ($this->requestTarget !== '') {
            return $this->requestTarget;
        }
        $target = $this->uri->getPath();
        if ($target === '') {
            $target = '/';
        }
        if ($this->uri->getQuery() !== '') {
            $target .= '?' . $this->uri->getQuery();
        }
        return $target;
    }

    /**
     * @inheritdoc
     *
     * @return RequestInterface
     */
    public function withRequestTarget(string $requestTarget): RequestInterface
    {
        $clone = clone $this;
        $clone->requestTarget = $requestTarget;
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * @inheritdoc
     *
     * @return RequestInterface
     */
    public function withMethod(string $method): RequestInterface
    {
        $clone = clone $this;
        $clone->method = $method;
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return UriInterface
     */
    public function getUri(): UriInterface
    {
        return $this->uri;
    }

    /**
     * @inheritdoc
     *
     * @return RequestInterface
     */
    public function withUri(UriInterface $uri, bool $preserveHost = false): RequestInterface
    {
        $clone = clone $this;
        $clone->uri = $uri;
        if (!$preserveHost || !$clone->hasHeader('Host')) {
            $clone->updateHostFromUri();
        }
        return $clone;
    }

    /**
     * Set the Host header from the current URI, unless it has no host component.
     *
     * @return void
     */
    private function updateHostFromUri(): void
    {
        $host = $this->uri->getHost();
        if ($host === '') {
            return;
        }
        if ($this->uri->getPort() !== null) {
            $host .= ':' . $this->uri->getPort();
        }
        $this->removeHeader('Host');
        $this->setHeader('Host', $host);
    }

    /**
     * Store a header value under its original case, replacing any existing values.
     *
     * @param string          $name
     * @param string|string[] $value
     * @return void
     */
    private function setHeader(string $name, $value): void
    {
        $this->headerNames[strtolower($name)] = $name;
        $this->headers[$name] = array_values((array) $value);
    }

    /**
     * Remove a header regardless of the case it was originally set with.
     *
     * @param string $name
     * @return void
     */
    private function removeHeader(string $name): void
    {
        $lower = strtolower($name);
        if (isset($this->headerNames[$lower])) {
            unset($this->headers[$this->headerNames[$lower]], $this->headerNames[$lower]);
        }
    }
}
