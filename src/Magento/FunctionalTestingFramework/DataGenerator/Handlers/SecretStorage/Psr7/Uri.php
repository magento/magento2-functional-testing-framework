<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Magento\FunctionalTestingFramework\DataGenerator\Handlers\SecretStorage\Psr7;

use Psr\Http\Message\UriInterface;

/**
 * Minimal RFC 3986 URI value object.
 *
 * Avoids a dependency on a third-party PSR-7 implementation for the single,
 * trusted base URI used to configure the Vault HTTP client.
 */
class Uri implements UriInterface
{
    private const DEFAULT_PORTS = ['http' => 80, 'https' => 443];

    /**
     * Characters allowed unencoded in a URI sub-component, per RFC 3986 Appendix A.
     */
    private const UNRESERVED_SUB_DELIMS = "a-zA-Z0-9_\-.~!$&'()*+,;=:@/%";

    /**
     * @var string
     */
    private $scheme = '';

    /**
     * @var string
     */
    private $userInfo = '';

    /**
     * @var string
     */
    private $host = '';

    /**
     * @var integer|null
     */
    private $port = null;

    /**
     * @var string
     */
    private $path = '';

    /**
     * @var string
     */
    private $query = '';

    /**
     * @var string
     */
    private $fragment = '';

    /**
     * Uri constructor
     *
     * @param string $uri
     * @throws \InvalidArgumentException If the given URI cannot be parsed.
     */
    public function __construct(string $uri = '')
    {
        if ($uri === '') {
            return;
        }

        $parts = parse_url($uri);
        if ($parts === false) {
            throw new \InvalidArgumentException("Unable to parse URI: $uri");
        }

        $this->applyParts($parts);
    }

    /**
     * Populate this instance's components from a parse_url() result.
     *
     * @param array $parts
     * @return void
     */
    private function applyParts(array $parts): void
    {
        $this->scheme = strtolower($parts['scheme'] ?? '');
        $this->host = strtolower(trim($parts['host'] ?? '', '[]'));
        $this->port = $this->filterPort($parts['port'] ?? null);
        $this->path = $this->encode($parts['path'] ?? '');
        $this->query = $this->encode($parts['query'] ?? '');
        $this->fragment = $this->encode($parts['fragment'] ?? '');
        if (isset($parts['user'])) {
            $this->userInfo = $parts['user'] . (isset($parts['pass']) ? ':' . $parts['pass'] : '');
        }
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function getScheme(): string
    {
        return $this->scheme;
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function getAuthority(): string
    {
        if ($this->host === '') {
            return '';
        }
        $authority = $this->formatHost();
        if ($this->userInfo !== '') {
            $authority = $this->userInfo . '@' . $authority;
        }
        if ($this->port !== null) {
            $authority .= ':' . $this->port;
        }
        return $authority;
    }

    /**
     * Wrap an IPv6 literal host in brackets, per RFC 3986 Section 3.2.2.
     *
     * @return string
     */
    private function formatHost(): string
    {
        return str_contains($this->host, ':') ? '[' . $this->host . ']' : $this->host;
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function getUserInfo(): string
    {
        return $this->userInfo;
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function getHost(): string
    {
        return $this->host;
    }

    /**
     * @inheritdoc
     *
     * @return integer|null
     */
    public function getPort(): ?int
    {
        return $this->port;
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function getQuery(): string
    {
        return $this->query;
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function getFragment(): string
    {
        return $this->fragment;
    }

    /**
     * @inheritdoc
     *
     * @return UriInterface
     */
    public function withScheme(string $scheme): UriInterface
    {
        $scheme = strtolower($scheme);
        if ($scheme !== '' && !preg_match('/^[a-z][a-z0-9+.\-]*$/', $scheme)) {
            throw new \InvalidArgumentException("Invalid scheme: $scheme");
        }
        $clone = clone $this;
        $clone->scheme = $scheme;
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return UriInterface
     */
    public function withUserInfo(string $user, ?string $password = null): UriInterface
    {
        $clone = clone $this;
        $clone->userInfo = $user === '' ? '' : $user . ($password !== null ? ':' . $password : '');
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return UriInterface
     */
    public function withHost(string $host): UriInterface
    {
        $host = strtolower(trim($host, '[]'));
        // Reject anything that is not a plain hostname, IPv4 address or
        // IPv6 address, to avoid the "host confusion" class of bug that
        // previously affected third-party PSR-7 implementations.
        if ($host !== '' && !preg_match('/^([0-9a-f:]+|[a-z0-9.\-]+)$/', $host)) {
            throw new \InvalidArgumentException("Invalid host: $host");
        }
        $clone = clone $this;
        $clone->host = $host;
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return UriInterface
     */
    public function withPort(?int $port): UriInterface
    {
        $clone = clone $this;
        $clone->port = $this->filterPort($port);
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return UriInterface
     */
    public function withPath(string $path): UriInterface
    {
        $clone = clone $this;
        $clone->path = $this->encode($path);
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return UriInterface
     */
    public function withQuery(string $query): UriInterface
    {
        $clone = clone $this;
        $clone->query = $this->encode($query);
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return UriInterface
     */
    public function withFragment(string $fragment): UriInterface
    {
        $clone = clone $this;
        $clone->fragment = $this->encode($fragment);
        return $clone;
    }

    /**
     * @inheritdoc
     *
     * @return string
     */
    public function __toString(): string
    {
        $uri = '';
        if ($this->scheme !== '') {
            $uri .= $this->scheme . ':';
        }
        $authority = $this->getAuthority();
        if ($authority !== '' || $this->scheme !== '') {
            $uri .= '//' . $authority;
        }
        $uri .= $this->path;
        if ($this->query !== '') {
            $uri .= '?' . $this->query;
        }
        if ($this->fragment !== '') {
            $uri .= '#' . $this->fragment;
        }
        return $uri;
    }

    /**
     * Validate and normalize a port number, returning null for the scheme's default port.
     *
     * @param integer|null $port
     * @return integer|null
     * @throws \InvalidArgumentException For ports outside the valid TCP/UDP range.
     */
    private function filterPort(?int $port): ?int
    {
        if ($port === null) {
            return null;
        }
        if ($port < 1 || $port > 65535) {
            throw new \InvalidArgumentException("Invalid port: $port");
        }
        if ($this->scheme !== '' && (self::DEFAULT_PORTS[$this->scheme] ?? null) === $port) {
            return null;
        }
        return $port;
    }

    /**
     * Percent-encode a path/query/fragment component without double-encoding.
     *
     * @param string $value
     * @return string
     */
    private function encode(string $value): string
    {
        return preg_replace_callback(
            '#(?:[^' . self::UNRESERVED_SUB_DELIMS . '?]+|%(?![A-Fa-f0-9]{2}))#',
            static fn (array $match): string => rawurlencode($match[0]),
            $value
        );
    }
}
