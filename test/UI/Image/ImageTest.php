<?php
/** @noinspection PhpMultipleClassDeclarationsInspection */

declare( strict_types = 1 );

namespace CeusMedia\CommonTest\UI\Image;

use CeusMedia\Common\UI\Image;
use CeusMedia\CommonTest\BaseCase;
use InvalidArgumentException;

/**
 *	TestUnit of UI\Image.
 *	@package		Tests.UI.Image
 */
class ImageTest extends BaseCase
{
	public function setUp(): void
	{
		if( !extension_loaded( 'gd' ) )
			$this->markTestSkipped( 'Missing gd support' );
	}

	public function testCreateAndGetColor(): void
	{
		$image	= new Image();
		$image->create( 4, 3 );
		self::assertSame( 4, $image->getWidth() );
		self::assertSame( 3, $image->getHeight() );
		self::assertIsInt( $image->getColor( 255, 0, 0, 127 ) );
	}

	public function testCreateWithInvalidSizeThrowsException(): void
	{
		$this->expectException( InvalidArgumentException::class );
		( new Image() )->create( 10, 0 );
	}

	public function testGetColorWithInvalidChannelThrowsException(): void
	{
		$image	= new Image();
		$image->create( 4, 3 );
		$this->expectException( InvalidArgumentException::class );
		$image->getColor( 0, -1, 0 );
	}

	public function testSetTransparentColorWithInvalidAlphaThrowsException(): void
	{
		$image	= new Image();
		$image->create( 4, 3 );
		$this->expectException( InvalidArgumentException::class );
		$image->setTransparentColor( 0, 0, 0, 128 );
	}
}
