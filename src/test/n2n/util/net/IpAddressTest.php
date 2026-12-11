<?php
namespace n2n\util\net;

use PHPUnit\Framework\TestCase;
use n2n\util\ex\UnsupportedOperationException;
use n2n\util\ex\ParseException;

class IpAddressTest extends TestCase {

	function testIpv4() {
		$ipAddress = IpAddress::create('192.0.2.1');

		$this->assertFalse($ipAddress->isIpv6());
		$this->assertSame(inet_pton('192.0.2.1'), $ipAddress->getBytes());
		$this->assertSame('192.0.2.1', (string) $ipAddress);
	}

	function testIpv6IsCanonicalized() {
		$ipAddress = IpAddress::create('2001:0DB8:0000::0001');

		$this->assertTrue($ipAddress->isIpv6());
		$this->assertSame('2001:db8::1', (string) $ipAddress);
	}

	function testCreateReturnsSameInstance() {
		$ipAddress = IpAddress::create('10.0.0.1');

		$this->assertSame($ipAddress, IpAddress::create($ipAddress));
	}

	/**
	 * @dataProvider invalidExpressions
	 */
	function testInvalidExpression(string $expression) {
		$this->expectException(\InvalidArgumentException::class);
		IpAddress::create($expression);
	}

	/**
	 * @dataProvider invalidExpressions
	 */
	function testParseThrowsParseException(string $expression) {
		$this->expectException(ParseException::class);
		IpAddress::parse($expression);
	}

	function testCreateWrapsParseException() {
		try {
			IpAddress::create('not-an-ip');
			$this->fail('InvalidArgumentException expected.');
		} catch (\InvalidArgumentException $e) {
			$this->assertInstanceOf(ParseException::class, $e->getPrevious());
			$this->assertSame($e->getPrevious()->getMessage(), $e->getMessage());
		}
	}

	function testParse() {
		$ipAddress = IpAddress::parse('2001:db8::1');

		$this->assertSame('2001:db8::1', (string) $ipAddress);
		$this->assertSame($ipAddress, IpAddress::parse($ipAddress));
	}

	static function invalidExpressions(): array {
		return [
			'empty' => [''],
			'hostname' => ['localhost'],
			'ipv4 out of range' => ['10.0.0.256'],
			'ipv4 too short' => ['10.0.0'],
			'cidr' => ['10.0.0.0/8'],
			'bracketed ipv6' => ['[::1]'],
			'with port' => ['10.0.0.1:80'],
			'whitespace' => [' 10.0.0.1'],
		];
	}

	function testFromBytes() {
		$this->assertSame('10.0.0.1', (string) IpAddress::fromBytes(inet_pton('10.0.0.1')));
		$this->assertSame('::1', (string) IpAddress::fromBytes(inet_pton('::1')));
	}

	function testFromBytesRejectsInvalidLength() {
		$this->expectException(\InvalidArgumentException::class);
		IpAddress::fromBytes('abc');
	}

	function testIpv4Mapped() {
		$ipAddress = IpAddress::create('::ffff:192.0.2.1');

		$this->assertTrue($ipAddress->isIpv4Mapped());
		$this->assertSame('192.0.2.1', (string) $ipAddress->toIpv4());
	}

	function testToIpv4() {
		$ipv4 = IpAddress::create('192.0.2.1');

		$this->assertSame($ipv4, $ipv4->toIpv4());
	}

	function testToIpv4ThrowsIfNotIpv4Mapped() {
		$ipAddress = IpAddress::create('2001:db8::1');
		$this->assertFalse($ipAddress->isIpv4Mapped());

		$this->expectException(UnsupportedOperationException::class);
		$ipAddress->toIpv4();
	}

	function testEquals() {
		$this->assertTrue(IpAddress::create('2001:db8::1')->equals(IpAddress::create('2001:0db8::0001')));
		$this->assertFalse(IpAddress::create('10.0.0.1')->equals(IpAddress::create('10.0.0.2')));
		$this->assertFalse(IpAddress::create('10.0.0.1')->equals('10.0.0.1'));
	}
}
