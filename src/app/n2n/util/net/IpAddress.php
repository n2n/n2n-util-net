<?php
namespace n2n\util\net;

use n2n\util\ex\UnsupportedOperationException;
use n2n\util\ex\ParseException;

/**
 * A validated IPv4 or IPv6 address.
 */
final class IpAddress implements \Stringable {

	private const IPV4_MAPPED_PREFIX = "\0\0\0\0\0\0\0\0\0\0\xff\xff";

	/**
	 * @param string $bytes packed address ({@see inet_pton()}), 4 bytes for IPv4, 16 bytes for IPv6
	 */
	private function __construct(private readonly string $bytes) {
	}

	/**
	 * Same as {@see self::parse()} but throws an unchecked exception. Use it for values which are expected to be
	 * valid (e.g. from code); use {@see self::parse()} for user or config input.
	 *
	 * @param string|IpAddress $expression e.g. <code>192.0.2.1</code> or <code>2001:db8::1</code>
	 * @throws \InvalidArgumentException if the expression is not a valid ip address.
	 */
	static function create(string|IpAddress $expression): IpAddress {
		try {
			return self::parse($expression);
		} catch (ParseException $e) {
			throw new \InvalidArgumentException($e->getMessage(), previous: $e);
		}
	}

	/**
	 * @param string|IpAddress $expression e.g. <code>192.0.2.1</code> or <code>2001:db8::1</code>
	 * @throws ParseException if the expression is not a valid ip address.
	 */
	static function parse(string|IpAddress $expression): IpAddress {
		if ($expression instanceof IpAddress) {
			return $expression;
		}

		if (filter_var($expression, FILTER_VALIDATE_IP) === false
				|| false === ($bytes = inet_pton($expression))) {
			throw new ParseException('Invalid ip address: ' . $expression);
		}

		return new IpAddress($bytes);
	}

	/**
	 * @param string $bytes packed address, 4 or 16 bytes
	 * @throws \InvalidArgumentException if the length is neither 4 nor 16 bytes.
	 */
	static function fromBytes(string $bytes): IpAddress {
		if (strlen($bytes) !== 4 && strlen($bytes) !== 16) {
			throw new \InvalidArgumentException('Invalid ip address: packed address must be 4 or 16 bytes long.');
		}

		return new IpAddress($bytes);
	}

	/**
	 * @return string packed address ({@see inet_pton()}), 4 bytes for IPv4, 16 bytes for IPv6
	 */
	function getBytes(): string {
		return $this->bytes;
	}

	function isIpv6(): bool {
		return strlen($this->bytes) === 16;
	}

	/**
	 * @return bool true for IPv4-mapped IPv6 addresses like <code>::ffff:192.0.2.1</code>, as reported e.g. by
	 * 		dual stack servers for IPv4 clients.
	 */
	function isIpv4Mapped(): bool {
		return $this->isIpv6() && str_starts_with($this->bytes, self::IPV4_MAPPED_PREFIX);
	}

	/**
	 * @return IpAddress the IPv4 address of an IPv4-mapped IPv6 address, or this address if it is IPv4 already.
	 * @throws UnsupportedOperationException if this is an IPv6 address which is not IPv4-mapped. Check with
	 * 		{@see self::isIpv6()} and {@see self::isIpv4Mapped()} first.
	 */
	function toIpv4(): IpAddress {
		if (!$this->isIpv6()) {
			return $this;
		}

		if (!$this->isIpv4Mapped()) {
			throw new UnsupportedOperationException('IPv6 address ' . $this . ' is not IPv4-mapped.');
		}

		return new IpAddress(substr($this->bytes, strlen(self::IPV4_MAPPED_PREFIX)));
	}

	function equals(mixed $other): bool {
		return $other instanceof IpAddress && $other->bytes === $this->bytes;
	}

	/**
	 * @return string canonical notation, e.g. <code>2001:db8::1</code>
	 */
	function __toString(): string {
		return inet_ntop($this->bytes);
	}
}
