<?php
declare( strict_types = 1 );
/**
 *	TestUnit of FS_File_PdfToImage.
 *	@package		Tests.FS.File
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\FS\File;

use CeusMedia\Common\FS\File\PdfToImage;
use CeusMedia\CommonTest\BaseCase;
use Imagick;
use ImagickException;

/**
 *	TestUnit of FS_File_PdfToImage.
 *	@package		Tests.FS.File
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class PdfToImageTest extends BaseCase
{
	/**
	 *	Skips tests if Imagick is missing or can not read PDF files (missing Ghostscript or denied by policy).
	 */
	public function setUp(): void
	{
		if( !extension_loaded( 'imagick' ) )
			self::markTestSkipped( 'Extension "imagick" not loaded' );
		try{
			( new Imagick() )->readImage( __DIR__.'/test1.pdf' );
		}
		catch( ImagickException $e ){
			self::markTestSkipped( 'Imagick can not read PDF files, Ghostscript may be missing: '.$e->getMessage() );
		}
	}

	public function testConvert()
	{
		$sourceFile		= __DIR__.'/test1.pdf';
		$targetFile		= __DIR__.'/test1.pdf.png';

		PdfToImage::convert( $sourceFile, $targetFile, 800, 0 );
		self::assertFileExists( $targetFile );
		@unlink( $targetFile );
	}

	public function testWrite()
	{
		$sourceFile		= __DIR__.'/test1.pdf';
		$targetFile		= __DIR__.'/test1.pdf.png';

		$converter	= new PdfToImage();
		$converter->read( $sourceFile );
		$converter->setSize( 800, 0 );
		$converter->write( $targetFile );
		self::assertFileExists( $targetFile );
		@unlink( $targetFile );
	}
}