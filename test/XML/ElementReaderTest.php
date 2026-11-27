<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpUnhandledExceptionInspection */
/** @noinspection PhpDocMissingThrowsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of XML Element Reader.
 *	@package		Tests.xml
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\XML;

use CeusMedia\Common\XML\ElementReader;
use CeusMedia\CommonTest\BaseCase;
use CeusMedia\CommonTest\Net\BuiltInServerTrait;

/**
 *	TestUnit of XML Element Reader.
 *	@package		Tests.xml
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class ElementReaderTest extends BaseCase
{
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

	protected string $file;

	public function setUp(): void
	{
		$this->file		= dirname( __FILE__ ).'/assets/element_reader.xml';
	}

	/**
	 *	Tests Method 'readUrl'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadUrl()
	{
		$this->requireServer();
		$element	= ElementReader::readUrl( self::$url.'element_reader.xml' );
		self::assertEquals( 'Liftoff News', (string) $element->channel->title );
		self::assertEquals( 'http://liftoff.msfc.nasa.gov/', (string) $element->channel->link );
	}

	/**
	 *	Tests Method 'readFile'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadFile()
	{
		$element	= ElementReader::readFile( $this->file );

		$assertion	= 'Liftoff News';
		$creation	= (string) $element->channel->title;
		self::assertEquals( $assertion, $creation );

		$assertion	= 'http://liftoff.msfc.nasa.gov/';
		$creation	= (string) $element->channel->link;
		self::assertEquals( $assertion, $creation );
	}
}
