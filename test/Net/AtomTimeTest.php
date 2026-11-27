<?php

declare( strict_types = 1 );

namespace CeusMedia\CommonTest\Net;

use CeusMedia\Common\Exception\IO as IoException;
use CeusMedia\Common\Net\AtomTime;
use CeusMedia\CommonTest\BaseCase;
use DateTime;
use DateTimeZone;

/**
 *	TestUnit of Net\AtomTime, using a local NTP server.
 *	@package		Tests.Net
 */
class AtomTimeTest extends BaseCase
{
	/** @var resource|NULL */
	protected $process		= NULL;

	public function tearDown(): void
	{
		if( is_resource( $this->process ) ){
			proc_terminate( $this->process );
			proc_close( $this->process );
		}
		AtomTime::setServer( 'ptbtime1.ptb.de' );
	}

	public function testGet(): void
	{
		$this->startServer( 1, 3600 );
		$actual	= AtomTime::get( new DateTimeZone( 'Europe/Berlin' ) );
		self::assertSame( 'Europe/Berlin', $actual->getTimezone()->getName() );
		self::assertEqualsWithDelta( time() + 3600, $actual->getTimestamp(), 5 );
	}

	public function testGetTimestamp(): void
	{
		$this->startServer( 1, -120 );
		self::assertEqualsWithDelta( time() - 120, AtomTime::getTimestamp(), 5 );
	}

	public function testGetDate(): void
	{
		$this->startServer( 1 );
		$expected	= ( new DateTime( 'now', new DateTimeZone( 'UTC' ) ) )->format( 'Y-m-d' );
		self::assertSame( $expected, AtomTime::getDate( 'Y-m-d', new DateTimeZone( 'UTC' ) ) );
	}

	public function testGetWithoutResponse_expectIoException(): void
	{
		$this->startServer( 0 );
		AtomTime::setServer( '127.0.0.1', $this->port, 1 );
		$this->expectException( IoException::class );
		AtomTime::get();
	}

	protected int $port	= 0;

	/**
	 *	Starts local NTP server answering the given number of requests and sets it as server of AtomTime.
	 */
	protected function startServer( int $requests, int $offset = 0 ): void
	{
		$pipes		= [];
		$process	= proc_open( [PHP_BINARY, __DIR__.'/assets/ntpServer.php', (string) $requests, (string) $offset], [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes );
		if( !is_resource( $process ) )
			self::markTestSkipped( 'Local NTP server could not be started' );
		$this->process	= $process;
		$port	= (int) trim( (string) fgets( $pipes[1] ) );
		if( 0 === $port )
			self::markTestSkipped( 'Local NTP server could not be started' );
		$this->port	= $port;
		AtomTime::setServer( '127.0.0.1', $port );
	}
}
