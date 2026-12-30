<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpUnhandledExceptionInspection */
/** @noinspection PhpDocMissingThrowsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of Net Reader.
 *	@package		Tests.net
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\Net;

use CeusMedia\Common\Net\CURL as NetCURL;
use CeusMedia\Common\Net\HTTP\Header\Field as HeaderField;
use CeusMedia\Common\Net\Reader as NetReader;
use CeusMedia\CommonTest\BaseCase;
use InvalidArgumentException;

/**
 *	TestUnit of Net Reader.
 *	@package		Tests.net
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *
 */
class ReaderTest extends BaseCase
{
	use BuiltInServerTrait;

	protected string $needle	= '@hello@';

	protected NetReader $reader;

	public static function setUpBeforeClass(): void
	{
		self::startServer( __DIR__.'/assets/curlServer.php' );
	}

	public static function tearDownAfterClass(): void
	{
		self::stopServer();
	}

	/**
	 *	Sets up Reader.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		if( !extension_loaded( 'curl' ) )
			$this->markTestSkipped( 'Missing cURL support' );
		//  URL of local server, or a placeholder for tests without request
		$this->reader	= new NetReader( '' !== self::$url ? self::$url : 'http://127.0.0.1/' );
	}

	/**
	 *	Skips test, if local server is not running.
	 *	@access		protected
	 *	@return		void
	 */
	protected function requireServer(): void
	{
		if( '' === self::$url )
			$this->markTestSkipped( 'Built-in web server could not be started' );
	}

	/**
	 *	Tests Exception of Method 'read'.
	 *	@access		public
	 *	@return		void
	 */
	public function testConstructException()
	{
		$this->expectException( "InvalidArgumentException" );
		$reader		= new NetReader( "" );
	}

	/**
	 *	Tests Method 'getInfo'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetInfo()
	{
		$this->requireServer();
		$response	= $this->reader->read();
		$assertion	= "200";
		$creation	= $this->reader->getInfo( NetCURL::INFO_HTTP_CODE );
		self::assertEquals( $assertion, $creation );

		$creation	= (bool) count( $this->reader->getInfo() );
		self::assertTrue( $creation );
	}

	/**
	 *	Tests Method 'getInfo'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetInfoException1()
	{
		$this->expectException( "RuntimeException" );
		$this->reader->getInfo();
	}

	/**
	 *	Tests Method 'getInfo'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetInfoException2()
	{
		$this->requireServer();
		$this->reader->read();
		$this->expectException( "InvalidArgumentException" );
		var_dump( $this->reader->getInfo( "invalid_key" ) );
	}

	/**
	 *	Tests Method 'getUrl'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetUrl()
	{
		$assertion	= '' !== self::$url ? self::$url : 'http://127.0.0.1/';
		$creation	= $this->reader->getUrl();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'read'.
	 *	@access		public
	 *	@return		void
	 */
	public function testRead()
	{
		$this->requireServer();
		$response	= $this->reader->read();

		$creation	= (bool) preg_match( $this->needle, $response );
		self::assertTrue( $creation );
	}

	/**
	 *	Tests Exception of Method 'read'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadException()
	{
		$this->expectException( "InvalidArgumentException" );
		$reader		= new NetReader( "invalidUrl" );
		$reader->read();
	}

	/**
	 *	Tests Method 'readUrl'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadUrl()
	{
		$this->requireServer();
		$response	= NetReader::readUrl( self::$url );

		$creation	= (bool) preg_match( $this->needle, $response );
		self::assertTrue( $creation );
	}

	public function testGetHeader(): void
	{
		$this->requireServer();
		$reader	= new NetReader( self::$url.'headers' );
		self::assertSame( 'hello', $reader->read() );
		self::assertSame( 'first, second', $reader->getHeader( 'X-Test' ) );
		self::assertSame( 'first, second', $reader->getHeader( 'x-TEST' ) );
		self::assertSame( 'value: with colon', $reader->getHeader( 'X-Other' ) );
		self::assertStringStartsWith( 'text/plain', $reader->getHeader( 'Content-Type' ) );
	}

	public function testGetHeaderWithoutKeyReturnsAllFields(): void
	{
		$this->requireServer();
		$reader	= new NetReader( self::$url.'headers' );
		$reader->read();
		$fields	= $reader->getHeader();
		self::assertContainsOnlyInstancesOf( HeaderField::class, $fields );
		self::assertSame( $reader->getHeaders(), $fields );
		self::assertContains( 'x-other', array_map( static fn( HeaderField $field ): string => strtolower( $field->getName() ), $fields ) );
	}

	public function testGetHeaderMissing_expectInvalidArgumentException(): void
	{
		$this->requireServer();
		$this->reader->read();
		$this->expectException( InvalidArgumentException::class );
		$this->reader->getHeader( 'X-Missing' );
	}

	/**
	 *	Tests Method 'setUserAgent'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetUserAgent()
	{
		$this->reader->setUserAgent( "UnitTest1" );

		$assertion	= "UnitTest1";
		$creation	= $this->reader->getUserAgent();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'setUrl'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetUrl()
	{
		$this->reader->setUrl( "test.com" );

		$assertion	= "test.com";
		$creation	= $this->reader->getUrl();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Exception of Method 'setUrl'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetUrlException()
	{
		$this->expectException( "InvalidArgumentException" );
		$this->reader->setUrl( "" );
	}

	/**
	 *	Tests defaults: TLS verification is enabled and timeouts are set.
	 *	@access		public
	 *	@return		void
	 */
	public function testCreateCurlDefaults()
	{
		$curl	= $this->createExposedReader()->exposeCreateCurl();

		self::assertSame( 2, $curl->getOption( CURLOPT_SSL_VERIFYHOST ) );
		self::assertTrue( $curl->getOption( CURLOPT_SSL_VERIFYPEER ) );
		self::assertSame( 30, $curl->getOption( CURLOPT_TIMEOUT ) );
		self::assertSame( 10, $curl->getOption( CURLOPT_CONNECTTIMEOUT ) );
		self::assertSame( CURLPROTO_HTTP | CURLPROTO_HTTPS, $curl->getOption( CURLOPT_PROTOCOLS ) );
	}

	/**
	 *	Tests that TLS verification can be enabled and disabled explicitly.
	 *	CURLOPT_SSL_VERIFYHOST must be set as integer 2, not as boolean.
	 *	@access		public
	 *	@return		void
	 */
	public function testCreateCurlWithVerification()
	{
		$reader	= $this->createExposedReader();
		$reader->setVerifyHost( FALSE )->setVerifyPeer( FALSE );
		$curl	= $reader->exposeCreateCurl();
		self::assertSame( 0, $curl->getOption( CURLOPT_SSL_VERIFYHOST ) );
		self::assertFalse( $curl->getOption( CURLOPT_SSL_VERIFYPEER ) );

		$reader->setVerifyHost( TRUE )->setVerifyPeer( TRUE );
		$curl	= $reader->exposeCreateCurl();
		self::assertSame( 2, $curl->getOption( CURLOPT_SSL_VERIFYHOST ) );
		self::assertTrue( $curl->getOption( CURLOPT_SSL_VERIFYPEER ) );
	}

	/**
	 *	Tests that a global timeout set by Net\CURL::setTimeOut() still applies, if no timeout is set on the reader.
	 *	@access		public
	 *	@return		void
	 */
	public function testCreateCurlKeepsGlobalTimeout()
	{
		\CeusMedia\Common\Net\CURL::setTimeOut( 15 );
		try{
			$curl	= $this->createExposedReader()->exposeCreateCurl();
			self::assertSame( 15, $curl->getOption( CURLOPT_TIMEOUT ) );
			self::assertSame( 15, $curl->getOption( CURLOPT_CONNECTTIMEOUT ) );

			$curl	= $this->createExposedReader()->setTimeout( 5 )->exposeCreateCurl();
			self::assertSame( 5, $curl->getOption( CURLOPT_TIMEOUT ) );
			self::assertSame( 15, $curl->getOption( CURLOPT_CONNECTTIMEOUT ) );

			$curl	= $this->createExposedReader()->setTimeout( 0 )->exposeCreateCurl();
			self::assertSame( 0, $curl->getOption( CURLOPT_TIMEOUT ) );
		}
		finally{
			\CeusMedia\Common\Net\CURL::setTimeOut( 0 );
		}
	}

	/**
	 *	Tests Methods 'setTimeout' and 'setConnectTimeout' and overriding by given cURL options.
	 *	@access		public
	 *	@return		void
	 */
	public function testCreateCurlTimeouts()
	{
		$reader	= $this->createExposedReader();
		$reader->setTimeout( 5 )->setConnectTimeout( 2 );
		$curl	= $reader->exposeCreateCurl();
		self::assertSame( 5, $curl->getOption( CURLOPT_TIMEOUT ) );
		self::assertSame( 2, $curl->getOption( CURLOPT_CONNECTTIMEOUT ) );

		$reader->setTimeout( 0 )->setConnectTimeout( -1 );
		$curl	= $reader->exposeCreateCurl();
		self::assertSame( 0, $curl->getOption( CURLOPT_TIMEOUT ) );
		self::assertSame( 0, $curl->getOption( CURLOPT_CONNECTTIMEOUT ) );

		$curl	= $reader->exposeCreateCurl( ['CURLOPT_TIMEOUT' => 7] );
		self::assertSame( 7, $curl->getOption( CURLOPT_TIMEOUT ) );
	}

	/**
	 *	Tests default user agent.
	 *	@access		public
	 *	@return		void
	 */
	public function testDefaultUserAgent()
	{
		$property	= new \ReflectionProperty( NetReader::class, 'userAgent' );
		self::assertSame( 'CeusMedia-Common/1.2 Net\\Reader', $property->getDefaultValue() );
	}

	/**
	 *	Tests that local files cannot be read.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadFileUrlException()
	{
		$reader		= new NetReader( 'file://localhost'.__FILE__ );
		$this->expectException( "RuntimeException" );
		$reader->read();
	}

	protected function createExposedReader(): NetReader
	{
		return new class( 'https://localhost/' ) extends NetReader
		{
			public function exposeCreateCurl( array $curlOptions = [] ): NetCURL
			{
				return $this->createCurl( $curlOptions );
			}
		};
	}
}
