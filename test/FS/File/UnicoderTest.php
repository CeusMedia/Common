<?php
declare( strict_types = 1 );
/**
 *	TestUnit of FS_File_Unicoder.
 *	@package		Tests.FS.File
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\FS\File;

use CeusMedia\Common\FS\File\Unicoder;
use CeusMedia\CommonTest\BaseCase;
use CeusMedia\CommonTest\FS\TempFolderTrait;
use Exception;

/**
 *	TestUnit of FS_File_Unicoder.
 *	@package		Tests.FS.File
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class UnicoderTest extends BaseCase
{
	use TempFolderTrait;

	/**	@var	string		$fileLatin1		File with ISO-8859-1 encoded content */
	protected string $fileLatin1;

	/**	@var	string		$fileUtf8		File with UTF-8 encoded content */
	protected string $fileUtf8;

	/**	@var	string		$textUtf8		UTF-8 encoded text */
	protected string $textUtf8		= "Gr\u{00FC}\u{00DF}e aus K\u{00F6}ln";

	/**	@var	string		$textLatin1		ISO-8859-1 encoded text */
	protected string $textLatin1	= "Gr\xFC\xDFe aus K\xF6ln";

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		$path				= $this->createTempFolder();
		$this->fileLatin1	= $path.'latin1.txt';
		$this->fileUtf8		= $path.'utf8.txt';
		file_put_contents( $this->fileLatin1, $this->textLatin1 );
		file_put_contents( $this->fileUtf8, $this->textUtf8 );
	}

	/**
	 *	Cleanup after every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function tearDown(): void
	{
		$this->removeTempFolder();
	}

	/**
	 *	Tests Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__construct()
	{
		new Unicoder( $this->fileLatin1 );
		self::assertSame( $this->textUtf8, file_get_contents( $this->fileLatin1 ) );

		new Unicoder( $this->fileUtf8 );
		self::assertSame( $this->textUtf8, file_get_contents( $this->fileUtf8 ) );
	}

	/**
	 *	Tests Exception of Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__constructException()
	{
		$this->expectException( Exception::class );
		new Unicoder( $this->tempPath.'not_existing.txt' );
	}

	/**
	 *	Tests Method 'isUnicode'.
	 *	@access		public
	 *	@return		void
	 */
	public function testIsUnicode()
	{
		self::assertTrue( Unicoder::isUnicode( $this->fileUtf8 ) );
		self::assertFalse( Unicoder::isUnicode( $this->fileLatin1 ) );

		$fileAscii	= $this->tempPath.'ascii.txt';
		file_put_contents( $fileAscii, 'plain ascii' );
		self::assertTrue( Unicoder::isUnicode( $fileAscii ) );
	}

	/**
	 *	Tests Exception of Method 'isUnicode'.
	 *	@access		public
	 *	@return		void
	 */
	public function testIsUnicodeException()
	{
		$this->expectException( Exception::class );
		Unicoder::isUnicode( $this->tempPath.'not_existing.txt' );
	}

	/**
	 *	Tests Method 'convertToUnicode'.
	 *	@access		public
	 *	@return		void
	 */
	public function testConvertToUnicode()
	{
		self::assertTrue( Unicoder::convertToUnicode( $this->fileLatin1 ) );
		self::assertSame( $this->textUtf8, file_get_contents( $this->fileLatin1 ) );
		self::assertTrue( Unicoder::isUnicode( $this->fileLatin1 ) );

		//  already unicode, nothing to do
		self::assertFalse( Unicoder::convertToUnicode( $this->fileUtf8 ) );
		self::assertSame( $this->textUtf8, file_get_contents( $this->fileUtf8 ) );
	}

	/**
	 *	Tests Method 'convertToUnicode' with force flag.
	 *	@access		public
	 *	@return		void
	 */
	public function testConvertToUnicodeForced()
	{
		//  forced conversion encodes again
		self::assertTrue( Unicoder::convertToUnicode( $this->fileUtf8, TRUE ) );
		$assertion	= mb_convert_encoding( $this->textUtf8, 'UTF-8', 'ISO-8859-1' );
		self::assertSame( $assertion, file_get_contents( $this->fileUtf8 ) );
	}
}
