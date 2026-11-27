<?php
declare( strict_types = 1 );

/**
 *	TestUnit of XML_DOM_PEAR_PackageReader.
 *	@package		Tests....
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@since			25.10.2008
 *
 */

namespace CeusMedia\CommonTest\XML\DOM\PEAR;

use CeusMedia\CommonTest\BaseCase;
use CeusMedia\Common\XML\DOM\PEAR\PackageReader;
use CeusMedia\CommonTest\FS\TempFolderTrait;

/**
 *	TestUnit of XML_DOM_PEAR_PackageReader.
 *	@package		Tests....
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@since			25.10.2008
 *
 */
class PackageReaderTest extends BaseCase
{
	use TempFolderTrait;

	protected $path;
	protected $reader;

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		$this->path	= dirname( __FILE__)."/";
		$this->reader	= new PackageReader();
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
	 *	Tests Method 'getPackageDataFromXmlFile'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetPackageDataFromXmlFile()
	{
		$assertion	= unserialize( file_get_contents( $this->path."package.serial" ) );
		$creation	= $this->reader->getPackageDataFromXmlFile( $this->path."package.xml" );
		self::assertEquals( $assertion, $creation );
	}

	public function testGetPackageDataFromXmlFileWithoutRelease(): void
	{
		$path	= $this->createTempFolder();
		try{
			file_put_contents( $path.'package.xml', '<package><name>Test</name><summary>S</summary></package>' );
			$package	= $this->reader->getPackageDataFromXmlFile( $path.'package.xml' );
		}
		finally{
			$this->removeTempFolder();
		}
		self::assertSame( 'Test', $package['name'] );
		self::assertSame( [], $package['releases'] );
		self::assertSame( [], $package['changes'] );
		self::assertArrayNotHasKey( 'release', $package );
	}
}
