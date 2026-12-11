<?php
namespace n2n\util\net;

use PHPUnit\Framework\TestCase;
use n2n\util\ex\ParseException;

class CidrTest extends TestCase {

	function testIpv4() {
		$cidr = Cidr::create('192.168.0.0/16');

		$this->assertSame('192.168.0.0', (string) $cidr->getNetworkAddress());
		$this->assertSame(16, $cidr->getPrefixLength());
		$this->assertFalse($cidr->isIpv6());
		$this->assertSame('192.168.0.0/16', (string) $cidr);
	}

	function testIpv6() {
		$cidr = Cidr::create('2001:DB8::/32');

		$this->assertTrue($cidr->isIpv6());
		$this->assertSame('2001:db8::/32', (string) $cidr);
	}

	function testHostBitsAreCleared() {
		$this->assertSame('192.168.1.0/24', (string) Cidr::create('192.168.1.5/24'));
		$this->assertSame('10.0.0.0/9', (string) Cidr::create('10.127.255.255/9'));
		$this->assertSame('2001:db8::/32', (string) Cidr::create('2001:db8:ffff::1/32'));
	}

	function testCreateReturnsSameInstance() {
		$cidr = Cidr::create('10.0.0.0/8');

		$this->assertSame($cidr, Cidr::create($cidr));
	}

	function testPlainIpRejectedIfNotLenient() {
		$this->expectException(\InvalidArgumentException::class);
		Cidr::create('10.0.0.1');
	}

	function testPlainIpAcceptedIfLenient() {
		$this->assertSame('10.0.0.1/32', (string) Cidr::create('10.0.0.1', true));
		$this->assertSame('::1/128', (string) Cidr::create('::1', true));
	}

	/**
	 * @dataProvider invalidExpressions
	 */
	function testInvalidExpression(string $expression) {
		$this->expectException(\InvalidArgumentException::class);
		Cidr::create($expression, true);
	}

	/**
	 * @dataProvider invalidExpressions
	 */
	function testParseThrowsParseException(string $expression) {
		$this->expectException(ParseException::class);
		Cidr::parse($expression, true);
	}

	function testParsePlainIpRejectedIfNotLenient() {
		$this->expectException(ParseException::class);
		Cidr::parse('10.0.0.1');
	}

	function testCreateWrapsParseException() {
		try {
			Cidr::create('10.0.0.0/33');
			$this->fail('InvalidArgumentException expected.');
		} catch (\InvalidArgumentException $e) {
			$this->assertInstanceOf(ParseException::class, $e->getPrevious());
			$this->assertSame($e->getPrevious()->getMessage(), $e->getMessage());
		}
	}

	function testParse() {
		$cidr = Cidr::parse('10.0.0.1', true);

		$this->assertSame('10.0.0.1/32', (string) $cidr);
		$this->assertSame($cidr, Cidr::parse($cidr));
	}

	static function invalidExpressions(): array {
		return [
			'empty' => [''],
			'hostname' => ['localhost/8'],
			'ipv4 prefix too long' => ['10.0.0.0/33'],
			'ipv6 prefix too long' => ['::/129'],
			'negative prefix' => ['10.0.0.0/-1'],
			'non numeric prefix' => ['10.0.0.0/abc'],
			'empty prefix' => ['10.0.0.0/'],
			'invalid ipv4' => ['10.0.0.256/8'],
			'second slash' => ['10.0.0.0/8/8'],
			'whitespace' => [' 10.0.0.0/8'],
		];
	}

	/**
	 * @dataProvider containsCases
	 */
	function testContains(string $cidr, string $ip, bool $expected) {
		$this->assertSame($expected, Cidr::create($cidr, true)->contains($ip));
	}

	static function containsCases(): array {
		return [
			'inside /8' => ['10.0.0.0/8', '10.255.1.2', true],
			'outside /8' => ['10.0.0.0/8', '11.0.0.1', false],
			'inside /9 boundary' => ['10.0.0.0/9', '10.127.255.255', true],
			'outside /9 boundary' => ['10.0.0.0/9', '10.128.0.0', false],
			'all ipv4' => ['0.0.0.0/0', '203.0.113.9', true],
			'single ip match' => ['192.0.2.1', '192.0.2.1', true],
			'single ip no match' => ['192.0.2.1', '192.0.2.2', false],
			'ipv6 inside' => ['2001:db8::/32', '2001:db8:1::5', true],
			'ipv6 outside' => ['2001:db8::/32', '2001:db9::1', false],
			'ipv6 loopback' => ['::1', '::1', true],
			'ipv4 cidr, ipv6 address' => ['10.0.0.0/8', '2001:db8::1', false],
			'ipv6 cidr, ipv4 address' => ['::/0', '10.0.0.1', false],
			'ipv4-mapped ipv6 address' => ['10.0.0.0/8', '::ffff:10.1.2.3', true],
			'ipv4-mapped ipv6 address outside' => ['10.0.0.0/8', '::ffff:11.1.2.3', false],
			'ipv4-mapped ipv6 address, ipv6 cidr' => ['::ffff:0:0/96', '::ffff:10.1.2.3', true],
		];
	}

	function testContainsIpAddressObject() {
		$this->assertTrue(Cidr::create('10.0.0.0/8')->contains(IpAddress::create('10.1.2.3')));
	}

	/**
	 * @dataProvider invalidAddresses
	 */
	function testContainsRejectsInvalidAddress(string $address) {
		$this->expectException(\InvalidArgumentException::class);
		Cidr::create('10.0.0.0/8')->contains($address);
	}

	static function invalidAddresses(): array {
		return ['garbage' => ['not-an-ip'], 'empty' => [''], 'cidr' => ['10.0.0.0/8']];
	}
}
