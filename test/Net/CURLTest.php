<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpUnhandledExceptionInspection */
/** @noinspection PhpDocMissingThrowsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of Net_CURL.
 *	@package		Tests.Net
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\Net;

use CeusMedia\Common\Net\CURL as Net_CURL;
use CeusMedia\CommonTest\BaseCase;

/**
 *	TestUnit of Net_CURL.
 *	@package		Tests.Net
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class CURLTest extends BaseCase
{
	use BuiltInServerTrait;

	public static function setUpBeforeClass(): void
	{
		self::startServer( __DIR__.'/assets/curlServer.php' );
	}

	public static function tearDownAfterClass(): void
	{
		self::stopServer();
	}

	public function testCloneHasOwnOptionsAndSession(): void
	{
		$curl	= new Net_CURL( 'http://127.0.0.1/original' );
		$clone	= clone $curl;
		$clone->setOption( CURLOPT_URL, 'http://127.0.0.1/clone' );
		$clone->setOption( CURLOPT_POST, TRUE );
		self::assertSame( 'http://127.0.0.1/original', $curl->getOption( CURLOPT_URL ) );
		self::assertNull( $curl->getOption( CURLOPT_POST ) );
		self::assertSame( 'http://127.0.0.1/clone', $clone->getOption( CURLOPT_URL ) );
	}

	public function testExecKeepsBinaryBody(): void
	{
		if( NULL === self::$process )
			$this->markTestSkipped( 'Built-in web server could not be started' );
		$curl	= new Net_CURL( self::$url.'binary' );
		$body	= $curl->exec();
		$expected	= implode( array_map( 'chr', range( 0, 255 ) ) )."\xC3\xE2\x82";
		self::assertSame( bin2hex( $expected ), bin2hex( $body ) );
		self::assertSame( ['application/octet-stream'], $curl->getHeader( 'content-type' ) );
	}

	public function testCloneSendsOwnRequest(): void
	{
		if( NULL === self::$process )
			$this->markTestSkipped( 'Built-in web server could not be started' );
		$curl	= new Net_CURL( self::$url.'not-found' );
		$clone	= clone $curl;
		$clone->setOption( CURLOPT_URL, self::$url );
		self::assertSame( 'hello', $clone->exec() );
		self::assertSame( 'not found', $curl->exec() );
		self::assertSame( 404, $curl->getInfo( Net_CURL::INFO_HTTP_CODE ) );
	}

	/**
	 *	Tests that only HTTP and HTTPS are allowed, for requests and redirects.
	 *	@access		public
	 *	@return		void
	 */
	public function testConstructRestrictsProtocols()
	{
		$curl	= new Net_CURL();
		self::assertSame( CURLPROTO_HTTP | CURLPROTO_HTTPS, $curl->getOption( CURLOPT_PROTOCOLS ) );
		self::assertSame( CURLPROTO_HTTP | CURLPROTO_HTTPS, $curl->getOption( CURLOPT_REDIR_PROTOCOLS ) );
	}

	/**
	 *	Tests that method 'exec' does not read local files or use other protocols.
	 *	@access		public
	 *	@return		void
	 */
	public function testExecRejectsDisallowedProtocols()
	{
		$urls	= [
			'file://localhost'.__FILE__,
			'gopher://localhost/_test',
			'dict://localhost/test',
		];
		foreach( $urls as $url ){
			$curl	= new Net_CURL( $url );
			$result	= $curl->exec();
			self::assertSame( '', $result, $url );
			self::assertSame( CURLE_UNSUPPORTED_PROTOCOL, $curl->getInfo( Net_CURL::INFO_ERRNO ), $url );
		}

		$curl	= new Net_CURL( 'file://localhost'.__FILE__ );
		$this->expectException( 'RuntimeException' );
		$curl->exec( TRUE );
	}

	/**
	 *	Tests that method 'exec' does not follow redirects to other protocols.
	 *	@access		public
	 *	@return		void
	 */
	public function testExecRejectsRedirectToFile()
	{
		if( NULL === self::$process )
			$this->markTestSkipped( 'Built-in web server could not be started' );

		$curl	= new Net_CURL( self::$url );
		self::assertSame( 'hello', $curl->exec( TRUE ) );

		$curl	= new Net_CURL( self::$url.'redirect-file' );
		$curl->setOption( CURLOPT_FOLLOWLOCATION, TRUE );
		$result	= $curl->exec();
		self::assertStringNotContainsString( 'Router script', $result );
		self::assertSame( CURLE_UNSUPPORTED_PROTOCOL, $curl->getInfo( Net_CURL::INFO_ERRNO ) );
	}

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		if( !extension_loaded( 'curl' ) )
			$this->markTestSkipped( 'Missing cURL support' );
	}

	/**
	 *	Cleanup after every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function tearDown(): void
	{
	}

	/**
	 *	Tests Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__construct(): void
	{
		$curl	= new Net_CURL();
		self::assertNull( $curl->getOption( CURLOPT_URL ) );
		self::assertTrue( $curl->getOption( CURLOPT_HEADER ) );
		self::assertTrue( $curl->getOption( CURLOPT_RETURNTRANSFER ) );
		self::assertNull( $curl->getOption( CURLOPT_TIMEOUT ) );

		$curl	= new Net_CURL( 'http://127.0.0.1:8080/path' );
		self::assertSame( 'http://127.0.0.1:8080/path', $curl->getOption( CURLOPT_URL ) );
		self::assertSame( 8080, $curl->getOption( CURLOPT_PORT ) );
	}

	/**
	 *	Tests Method 'close'.
	 *	@access		public
	 *	@return		void
	 */
	public function testClose(): void
	{
		$curl	= new Net_CURL( 'http://127.0.0.1:1/' );
		$curl->close();
		$this->expectException( 'RuntimeException' );
		$curl->exec();
	}

	/**
	 *	Tests Method 'exec'.
	 *	@access		public
	 *	@return		void
	 */
	public function testExec(): void
	{
		if( NULL === self::$process )
			$this->markTestSkipped( 'Built-in web server could not be started' );

		$curl	= new Net_CURL( self::$url );
		self::assertSame( 'hello', $curl->exec() );
		self::assertSame( 200, $curl->getInfo( Net_CURL::INFO_HTTP_CODE ) );
		self::assertSame( 0, $curl->getInfo( Net_CURL::INFO_ERRNO ) );

		$curl	= new Net_CURL( self::$url.'not-found' );
		self::assertSame( 'not found', $curl->exec( TRUE ) );
		self::assertSame( 404, $curl->getInfo( Net_CURL::INFO_HTTP_CODE ) );

		$curl	= new Net_CURL( self::$url );
		$result	= $curl->exec( FALSE, FALSE );
		self::assertMatchesRegularExpression( '@^HTTP/1\.[01] 200 OK\r\n@', $result );
		self::assertStringEndsWith( "\r\n\r\nhello", $result );
		self::assertNull( $curl->getHeader() );

		$curl	= new Net_CURL( self::$url );
		$curl->setOption( CURLOPT_HEADER, FALSE );
		self::assertSame( 'hello', $curl->exec() );
		self::assertNull( $curl->getHeader() );
	}

	/**
	 *	Tests Exception of Method 'exec' if no URL is set.
	 *	@access		public
	 *	@return		void
	 */
	public function testExecException1(): void
	{
		$this->expectException( 'RuntimeException' );
		$this->expectExceptionMessage( 'No URL set.' );
		$curl	= new Net_CURL();
		$curl->exec();
	}

	/**
	 *	Tests Exception of Method 'exec' if URL has no protocol.
	 *	@access		public
	 *	@return		void
	 */
	public function testExecException2(): void
	{
		$this->expectException( 'InvalidArgumentException' );
		$curl	= new Net_CURL( 'localhost/path' );
		$curl->exec();
	}

	/**
	 *	Tests Exception of Method 'exec' if request failed and breakOnError is enabled.
	 *	@access		public
	 *	@return		void
	 */
	public function testExecException3(): void
	{
		$curl	= new Net_CURL( 'http://127.0.0.1:1/' );
		self::assertSame( '', $curl->exec() );
		self::assertSame( CURLE_COULDNT_CONNECT, $curl->getInfo( Net_CURL::INFO_ERRNO ) );

		$this->expectException( 'RuntimeException' );
		$this->expectExceptionCode( CURLE_COULDNT_CONNECT );
		$curl->exec( TRUE );
	}

	/**
	 *	Tests Method 'getHeader'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetHeader(): void
	{
		if( NULL === self::$process )
			$this->markTestSkipped( 'Built-in web server could not be started' );

		$curl	= new Net_CURL( self::$url.'headers' );
		self::assertNull( $curl->getHeader() );
		self::assertSame( 'hello', $curl->exec() );

		self::assertSame( ['first', 'second'], $curl->getHeader( 'X-Test' ) );
		self::assertSame( ['first', 'second'], $curl->getHeader( 'x-TEST' ) );
		self::assertSame( ['text/plain; charset=utf-8'], $curl->getHeader( 'content-type' ) );
		self::assertNull( $curl->getHeader( 'X-Not-Existing' ) );

		$headers	= $curl->getHeader();
		self::assertIsArray( $headers );
		self::assertArrayHasKey( 'X-Test', $headers );
		self::assertArrayNotHasKey( 'x-test', $headers );
		self::assertSame( $headers, $curl->getHeaders() );
	}

	/**
	 *	Tests Method 'getOption'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetOption(): void
	{
		$curl	= new Net_CURL();
		self::assertNull( $curl->getOption( CURLOPT_USERAGENT ) );
		$curl->setOption( CURLOPT_USERAGENT, 'UnitTest' );
		self::assertSame( 'UnitTest', $curl->getOption( CURLOPT_USERAGENT ) );
		$curl->setOption( CURLOPT_HEADER, FALSE );
		self::assertFalse( $curl->getOption( CURLOPT_HEADER ) );
	}

	/**
	 *	Tests Method 'getInfo'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetInfo(): void
	{
		if( NULL === self::$process )
			$this->markTestSkipped( 'Built-in web server could not be started' );

		$curl	= new Net_CURL( self::$url );
		$curl->exec();
		$info	= $curl->getInfo();
		self::assertIsArray( $info );
		self::assertSame( 200, $info[Net_CURL::INFO_HTTP_CODE] );
		self::assertSame( self::$url, $curl->getInfo( Net_CURL::INFO_HTTP_URL ) );
		self::assertSame( 'text/plain; charset=utf-8', $curl->getInfo( Net_CURL::INFO_CONTENT_TYPE ) );
		self::assertSame( '', $curl->getInfo( Net_CURL::INFO_ERROR ) );
		self::assertNull( $curl->getInfo( 'not_existing' ) );
	}

	/**
	 *	Tests Exception of Method 'getInfo' if no request has been sent.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetInfoException(): void
	{
		$this->expectException( 'RuntimeException' );
		$curl	= new Net_CURL( 'http://127.0.0.1:1/' );
		$curl->getInfo();
	}

	/**
	 *	Tests Method 'hasError'.
	 *	@access		public
	 *	@return		void
	 */
	public function testHasError(): void
	{
		$curl	= new Net_CURL( 'http://127.0.0.1:1/' );
		self::assertNull( $curl->hasError() );
		$curl->exec();
		self::assertIsString( $curl->hasError() );
		self::assertNotSame( '', $curl->hasError() );
		self::assertSame( $curl->getInfo( Net_CURL::INFO_ERROR ), $curl->hasError() );

		if( NULL === self::$process )
			return;
		$curl	= new Net_CURL( self::$url );
		$curl->exec();
		self::assertNull( $curl->hasError() );
	}

	/**
	 *	Tests protected Method 'parseHeaderSection' via 'exec'.
	 *	@access		public
	 *	@return		void
	 */
	public function testParseHeaderSection(): void
	{
		if( NULL === self::$process )
			$this->markTestSkipped( 'Built-in web server could not be started' );

		$curl	= new Net_CURL( self::$url.'headers' );
		$curl->exec();
		$headers	= $curl->getHeaders();
		self::assertSame( ['first', 'second'], $headers['X-Test'] );
		self::assertSame( ['value: with colon'], $headers['X-Other'] );
		foreach( array_keys( $headers ) as $name )
			self::assertStringStartsNotWith( 'HTTP', $name );
	}

	/**
	 *	Tests Method 'setOption'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetOption(): void
	{
		$curl	= new Net_CURL();
		$curl->setOption( CURLOPT_USERAGENT, 'UnitTest' );
		self::assertSame( 'UnitTest', $curl->getOption( CURLOPT_USERAGENT ) );

		$curl->setOption( 'CURLOPT_REFERER', 'http://127.0.0.1/' );
		self::assertSame( 'http://127.0.0.1/', $curl->getOption( CURLOPT_REFERER ) );
	}

	/**
	 *	Tests Exception of Method 'setOption' for an undefined option constant name.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetOptionException1(): void
	{
		$this->expectException( 'InvalidArgumentException' );
		$curl	= new Net_CURL();
		$curl->setOption( 'CURLOPT_NOT_EXISTING', 1 );
	}

	/**
	 *	Tests Exception of Method 'setOption' for a defined constant name which is not a cURL option.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetOptionException2(): void
	{
		$this->expectException( 'InvalidArgumentException' );
		$curl	= new Net_CURL();
		$curl->setOption( 'PHP_EOL', 1 );
	}

	public function testSetOptionWithUnknownIntegerOption_expectInvalidArgumentException(): void
	{
		$this->expectException( 'InvalidArgumentException' );
		( new Net_CURL() )->setOption( 999999, 1 );
	}

	/**
	 *	Tests Method 'setTimeOut'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetTimeOut(): void
	{
		try{
			Net_CURL::setTimeOut( 5 );
			$curl	= new Net_CURL();
			self::assertSame( 5, $curl->getOption( CURLOPT_TIMEOUT ) );
			self::assertSame( 5, $curl->getOption( CURLOPT_CONNECTTIMEOUT ) );
		}
		finally{
			Net_CURL::setTimeOut( 0 );
		}
		$curl	= new Net_CURL();
		self::assertNull( $curl->getOption( CURLOPT_TIMEOUT ) );
		self::assertNull( $curl->getOption( CURLOPT_CONNECTTIMEOUT ) );
	}
}
