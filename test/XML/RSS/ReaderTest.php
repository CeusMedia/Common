<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpUnhandledExceptionInspection */
/** @noinspection PhpDocMissingThrowsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of XML RSS Reader.
 *	@package		Tests.xml.rss
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

use CeusMedia\Common\XML\RSS\Reader;
use CeusMedia\CommonTest\BaseCase;
use CeusMedia\CommonTest\Net\BuiltInServerTrait;

/**
 *	TestUnit of XML RSS Reader.
 *	@package		Tests.xml.rss
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class ReaderTest extends BaseCase
{
	protected string $file;
	protected string $serial;
	protected Reader $reader;
	use BuiltInServerTrait;

	public static function setUpBeforeClass(): void
	{
		self::startServer( NULL, __DIR__.'/assets' );
	}

	public static function tearDownAfterClass(): void
	{
		self::stopServer();
	}

	protected function requireServer(): void
	{
		if( '' === self::$url )
			$this->markTestSkipped( 'Built-in web server could not be started (or cURL is missing)' );
	}

	/**
	 *	Tests Method 'readUrl'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadUrl()
	{
		$this->requireServer();
		$rss		= $this->reader->readUrl( self::$url.'reader.xml' );
		self::assertEquals( $this->reader->readFile( $this->file ), $rss );
		self::assertNotEmpty( $rss['itemList'] );
	}

	/**
	 *	Tests Method 'readFile'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadFile()
	{
		$assertion	= unserialize( file_get_contents( $this->serial ) );
		$creation	= $this->reader->readFile( $this->file );
#		file_put_contents( $this->serial, serialize( $creation ) );
		self::assertEquals( $assertion, $creation );
	}


	/**
	 *	Tests Method 'readXml'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadXml()
	{
		$xml		= file_get_contents( $this->file );

		$assertion	= unserialize( file_get_contents( $this->serial ) );
		$creation	= $this->reader->readXml( $xml );
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Sets up Leaf.
	 *	@access		public
	 *	@return		void
	 */
	protected function setUp(): void
	{
		$this->file		= dirname( __FILE__ )."/assets/reader.xml";
		$this->serial	= dirname( __FILE__ )."/assets/reader.serial";
		$this->reader	= new Reader();
	}
}
