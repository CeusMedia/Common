<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpUnhandledExceptionInspection */
/** @noinspection PhpDocMissingThrowsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of UI_Image_Creator.
 *	@package		Tests.ui.image
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\UI\Image;

use CeusMedia\Common\FS\File\Reader as FileReader;
use CeusMedia\Common\UI\Image\Creator;
use CeusMedia\CommonTest\BaseCase;

/**
 *	TestUnit of Inverter.
 *	@package		Tests.ui.image
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class CreatorTest extends BaseCase
{
	use ImageAssertions;

	/** @var Creator  */
	protected $creator;
	protected $path;

	public function setUp(): void
	{
		if( !extension_loaded( 'gd' ) )
			$this->markTestSkipped( 'Missing gd support' );
		$this->path		= dirname( __FILE__ )."/assets/";
		$this->creator	= new Creator();
		$this->creator->loadImage( $this->path."aptana_256.png" );
		$this->tearDown();
	}

	public function tearDown(): void
	{
		@unlink( $this->path."targetCreator.jpg" );
		@unlink( $this->path."targetCreator.gif" );
		@unlink( $this->path."targetCreator.png" );
		@unlink( $this->path."targetCreator1.png" );
	}

	public function testCreate()
	{
		$creator	= new Creator();
		$creator->create( 100, 200 );
		imagepng( $creator->getResource(), $this->path."targetCreator1.png" );

		$image	= imagecreatefrompng( $this->path."targetCreator1.png" );
		self::assertEquals( 100, imagesx( $image ) );
		self::assertEquals( 200, imagesy( $image ) );
	}

	public function testLoadImagePng()
	{
		$image	= new Creator();
		$image->loadImage( $this->path."sourceCreator.png" );
		imagepng( $image->getResource(), $this->path."targetCreator.png" );

		self::assertImageEquals( $this->path."sourceCreator.png", $this->path."targetCreator.png" );
	}

	public function testLoadImageJpeg()
	{
		$image	= new Creator();
		$image->loadImage( $this->path."sourceCreator.jpg" );

		self::assertInstanceOf( \GdImage::class, $image->getResource() );
		self::assertImageEquals( $this->path."sourceCreator.jpg", $image->getResource() );
	}

	public function testLoadImageGif()
	{
		$creator	= new Creator();
		$creator->loadImage( $this->path."sourceCreator.gif" );
		imagegif( $creator->getResource(), $this->path."targetCreator.gif" );

		self::assertImageEquals( $this->path."sourceCreator.gif", $this->path."targetCreator.gif" );
	}

	public function testLoadImageException1()
	{
		$this->expectException( 'InvalidArgumentException' );
		$creator	= new Creator();
		$creator->loadImage( $this->path."not_existing.gif" );
	}

	public function testLoadImageException2()
	{
		$this->expectException( 'InvalidArgumentException' );
		$creator	= new Creator();
		$creator->loadImage( $this->path."CreatorTest.php" );
	}

	public function testGetWidth()
	{
		$assertion	= 256;
		$creation	= $this->creator->getWidth();
		self::assertEquals( $assertion, $creation );
	}

	public function testGetHeight()
	{
		$assertion	= 256;
		$creation	= $this->creator->getHeight();
		self::assertEquals( $assertion, $creation );
	}

	public function testGetType()
	{
		$assertion	= IMAGETYPE_PNG;
		$creation	= $this->creator->getType();
		self::assertEquals( $assertion, $creation );
	}

	public function test_get_returnsResource()
	{
		$gdObject	= $this->creator->getResource();
		self::assertIsObject( $gdObject );
	}

	public function testCreateWithInvalidSizeThrowsException(): void
	{
		$this->expectException( \InvalidArgumentException::class );
		( new Creator() )->create( 0, 10 );
	}

	public function testCreateWithInvalidColorThrowsException(): void
	{
		$this->expectException( \InvalidArgumentException::class );
		( new Creator() )->create( 10, 10, 256 );
	}

	public function testCreateWithInvalidAlphaThrowsException(): void
	{
		$this->expectException( \InvalidArgumentException::class );
		( new Creator() )->create( 10, 10, 255, 255, 255, 128 );
	}

	public function testLoadImageWithBrokenFileThrowsException(): void
	{
		$file	= tempnam( sys_get_temp_dir(), 'creator' ).'.png';
		file_put_contents( $file, 'no image' );
		try{
			$this->expectException( \RuntimeException::class );
			@( new Creator() )->loadImage( $file );
		}
		finally{
			unlink( $file );
		}
	}
}
