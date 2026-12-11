<?php
namespace n2n\util\net;

use n2n\util\ex\ParseException;

/**
 * An IPv4 or IPv6 network in CIDR notation, e.g. <code>192.168.0.0/16</code> or <code>2001:db8::/32</code>.
 */
final class Cidr implements \Stringable {

	/**
	 * @param IpAddress $networkAddress address with all host bits set to 0
	 * @param int $prefixLength number of network bits
	 */
	private function __construct(private readonly IpAddress $networkAddress, private readonly int $prefixLength) {
	}

	/**
	 * Same as {@see self::parse()} but throws an unchecked exception. Use it for values which are expected to be
	 * valid (e.g. from code); use {@see self::parse()} for user or config input.
	 *
	 * @param string|Cidr $expression see {@see self::parse()}
	 * @param bool $lenient see {@see self::parse()}
	 */
	static function create(string|Cidr $expression, bool $lenient = false): Cidr {
		try {
			return self::parse($expression, $lenient);
		} catch (ParseException $e) {
			throw new \InvalidArgumentException($e->getMessage(), previous: $e);
		}
	}

	/**
	 * @param string|Cidr $expression e.g. <code>10.0.0.0/8</code> or <code>2001:db8::/32</code>. Host bits are
	 * 		cleared, so <code>192.168.1.5/24</code> becomes <code>192.168.1.0/24</code>.
	 * @param bool $lenient if true, a plain ip address (e.g. <code>10.0.0.1</code>) is also accepted and converted
	 * 		to a cidr that contains only this address (<code>/32</code> for IPv4, <code>/128</code> for IPv6).
	 * @throws ParseException if the expression is not a valid cidr (or ip address if lenient).
	 */
	static function parse(string|Cidr $expression, bool $lenient = false): Cidr {
		if ($expression instanceof Cidr) {
			return $expression;
		}

		$parts = explode('/', $expression, 2);
		if (count($parts) === 1 && !$lenient) {
			throw new ParseException('Invalid cidr, prefix length missing: ' . $expression);
		}

		try {
			$address = IpAddress::parse($parts[0]);
		} catch (ParseException $e) {
			throw new ParseException('Invalid cidr, invalid ip address: ' . $expression, previous: $e);
		}

		$maxPrefixLength = strlen($address->getBytes()) * 8;
		if (count($parts) === 1) {
			return new Cidr($address, $maxPrefixLength);
		}

		if (!ctype_digit($parts[1]) || (int) $parts[1] > $maxPrefixLength) {
			throw new ParseException('Invalid cidr, invalid prefix length: ' . $expression);
		}

		$prefixLength = (int) $parts[1];
		return new Cidr(IpAddress::fromBytes(self::applyMask($address->getBytes(), $prefixLength)), $prefixLength);
	}

	private static function applyMask(string $addressBytes, int $prefixLength): string {
		$result = '';
		$length = strlen($addressBytes);
		for ($i = 0; $i < $length; $i++) {
			$bits = max(0, min(8, $prefixLength - $i * 8));
			$mask = $bits === 0 ? 0 : (0xff << (8 - $bits)) & 0xff;
			$result .= chr(ord($addressBytes[$i]) & $mask);
		}
		return $result;
	}

	/**
	 * @param string|IpAddress $ipAddress a string is converted with {@see IpAddress::create()}. IPv4-mapped IPv6
	 * 		addresses (e.g. <code>::ffff:10.0.0.1</code>, as reported by some dual stack servers) are also matched
	 * 		against IPv4 cidrs.
	 * @return bool false if the address is not in this network or of another ip version.
	 * @throws \InvalidArgumentException if a string is passed which is not a valid ip address.
	 */
	function contains(string|IpAddress $ipAddress): bool {
		$ipAddress = IpAddress::create($ipAddress);

		if (!$this->networkAddress->isIpv6() && $ipAddress->isIpv4Mapped()) {
			$ipAddress = $ipAddress->toIpv4();
		}

		if ($ipAddress->isIpv6() !== $this->networkAddress->isIpv6()) {
			return false;
		}

		return self::applyMask($ipAddress->getBytes(), $this->prefixLength) === $this->networkAddress->getBytes();
	}

	function isIpv6(): bool {
		return $this->networkAddress->isIpv6();
	}

	/**
	 * @return IpAddress network address, e.g. <code>192.168.0.0</code>
	 */
	function getNetworkAddress(): IpAddress {
		return $this->networkAddress;
	}

	function getPrefixLength(): int {
		return $this->prefixLength;
	}

	function __toString(): string {
		return $this->networkAddress . '/' . $this->prefixLength;
	}
}
