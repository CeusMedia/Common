<?php
/** @noinspection PhpMultipleClassDeclarationsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of Net\HTTP\Reader, using PHP's built-in web server.
 *	@package		Tests.Net.HTTP
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\Net\HTTP;

use CeusMedia\Common\Net\HTTP\Reader;
use CeusMedia\CommonTest\BaseCase;
use CeusMedia\CommonTest\Net\BuiltInServerTrait;
use InvalidArgumentException;
use ReflectionProperty;
use RuntimeException;

/**
 *	TestUnit of Net\HTTP\Reader, using PHP's built-in web server.
 *	@package		Tests.Net.HTTP
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class ReaderTest extends BaseCase
{
	use BuiltInServerTrait;

	public static function setUpBeforeClass(): void
	{
		self::startServer( __DIR__.'/assets/readerServer.php' );
	}

	public static function tearDownAfterClass(): void
	{
		self::stopServer();
	}

	public function setUp(): void
	{
		if( NULL === self::$process )
			$this->markTestSkipped( 'Built-in web server could not be started (or cURL is missing)' );
	}

	public function testGet(): void
	{
		$reader		= new Reader();
		$response	= $reader->get( self::$url, ['X-Request' => 'abc'] );
		self::assertSame( 'hello', $response->getBody() );
		self::assertSame( 'abc', $reader->getResponseHeader( 'X-Test' ) );
		self::assertSame( 'abc', $reader->getResponseHeader( 'x-test' ) );
		self::assertNull( $reader->getResponseHeader( 'X-Missing' ) );
	}

	public function testPost(): void
	{
		$reader		= new Reader();
		$response	= $reader->post( self::$url, ['key' => 'value'] );
		self::assertSame( 'posted:value', $response->getBody() );
		self::assertSame( 200, $reader->getCurlInfo( 'http_code' ) );
	}

	public function testGetReturnsStatusAndHeaders(): void
	{
		$reader		= new Reader();
		$response	= $reader->get( self::$url.'not-found' );
		self::assertStringStartsWith( '404', $response->getStatus() );
		self::assertSame( 'not found', $response->getBody() );
		self::assertStringStartsWith( 'text/plain', (string) $response->getHeader( 'Content-Type', TRUE )->getValue() );
		self::assertStringStartsWith( 'text/plain', (string) $reader->getResponseHeader( 'Content-Type' ) );
	}

	public function testGetKeepsBinaryBody(): void
	{
		$expected	= implode( array_map( 'chr', range( 0, 255 ) ) )."\xC3\r\n\r\nHTTP/1.1 200 OK\r\n\xE2\x82";
		$response	= ( new Reader() )->get( self::$url.'binary' );
		self::assertSame( bin2hex( $expected ), bin2hex( (string) $response->getBody() ) );
	}

	public function testRequestOptionsDoNotStick(): void
	{
		$reader		= new Reader();
		$reader->post( self::$url, ['key' => 'value'], ['X-Request' => 'abc'] );
		$response	= $reader->get( self::$url );
		self::assertSame( 'hello', $response->getBody() );
		self::assertSame( 'GET', $reader->getResponseHeader( 'X-Method' ) );
		self::assertSame( 'none', $reader->getResponseHeader( 'X-Test' ) );
	}

	public function testPostKeepsLeadingAtSign(): void
	{
		$response	= ( new Reader() )->post( self::$url, ['key' => '@value'] );
		self::assertSame( 'posted:@value', $response->getBody() );
	}

	public function testPostSetsResponseHeaders(): void
	{
		$reader		= new Reader();
		$reader->post( self::$url, ['key' => 'value'], ['X-Request' => 'abc'] );
		self::assertSame( 'POST', $reader->getResponseHeader( 'X-Method' ) );
		self::assertSame( 'abc', $reader->getResponseHeader( 'X-Test' ) );
	}

	/**
	 *	Tests that setVerify() sets CURLOPT_SSL_VERIFYHOST as 2 or 0 (1 is rejected by cURL with a notice)
	 *	and CURLOPT_SSL_VERIFYPEER as boolean, also for integer flags.
	 */
	public function testSetVerify(): void
	{
		$reader	= new Reader();
		$curl	= ( new ReflectionProperty( Reader::class, 'curl' ) )->getValue( $reader );

		$reader->setVerify( TRUE, TRUE );
		self::assertSame( 2, $curl->getOption( CURLOPT_SSL_VERIFYHOST ) );
		self::assertTrue( $curl->getOption( CURLOPT_SSL_VERIFYPEER ) );

		$reader->setVerify( FALSE, 0 );
		self::assertSame( 0, $curl->getOption( CURLOPT_SSL_VERIFYHOST ) );
		self::assertFalse( $curl->getOption( CURLOPT_SSL_VERIFYPEER ) );

		$reader->setVerify( TRUE, 1 );
		self::assertSame( 2, $curl->getOption( CURLOPT_SSL_VERIFYHOST ) );
		self::assertTrue( $curl->getOption( CURLOPT_SSL_VERIFYPEER ) );

		$reader->setVerify();
		self::assertSame( 0, $curl->getOption( CURLOPT_SSL_VERIFYHOST ) );
		self::assertFalse( $curl->getOption( CURLOPT_SSL_VERIFYPEER ) );
	}

	public function testGetCurlInfo(): void
	{
		$reader		= new Reader();
		$reader->get( self::$url );
		self::assertSame( 200, $reader->getCurlInfo( 'http_code' ) );
		self::assertStringStartsWith( 'text/plain', $reader->getCurlInfo( 'content_type' ) );
		self::assertSame( self::$url, $reader->getCurlInfo( 'url' ) );

		$info	= $reader->getCurlInfo();
		self::assertIsArray( $info );
		self::assertSame( 200, $info['http_code'] );
		self::assertSame( $info, $reader->getCurlInfo( '' ) );
	}

	public function testGetCurlInfoWithoutRequestException(): void
	{
		$this->expectException( RuntimeException::class );
		( new Reader() )->getCurlInfo( 'http_code' );
	}

	public function testGetCurlInfoInvalidKeyException(): void
	{
		$reader		= new Reader();
		$reader->get( self::$url );
		$this->expectException( InvalidArgumentException::class );
		$reader->getCurlInfo( 'not_existing' );
	}
}
