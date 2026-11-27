<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of FS_File_Block_Writer.
 *	@package		Tests.FS.File.Block
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\FS\File\Block;

use CeusMedia\Common\FS\File\Block\Reader;
use CeusMedia\Common\FS\File\Block\Writer;
use CeusMedia\CommonTest\BaseCase;
use CeusMedia\CommonTest\FS\TempFolderTrait;

/**
 *	TestUnit of FS_File_Block_Writer.
 *	@package		Tests.FS.File.Block
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class WriterTest extends BaseCase
{
	use TempFolderTrait;

	/**	@var	string		$fileName		File Name of Test File */
	protected string $fileName;

	/**
	 *	Tests Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__construct(): void
	{
		new Writer( $this->fileName );
		//  file is not created before writing
		self::assertFileDoesNotExist( $this->fileName );
	}

	/**
	 *	Tests Method 'writeBlocks'.
	 *	@access		public
	 *	@return		void
	 */
	public function testWriteBlocks(): void
	{
		$writer		= new Writer( $this->fileName );
		$blocks		= [
			'first'		=> "line 1\nline 2",
			'second'	=> 'line 3',
		];
		$assertion	= "[first]\nline 1\nline 2\n\n[second]\nline 3\n";
		$creation	= $writer->writeBlocks( $blocks );
		self::assertSame( strlen( $assertion ), $creation );
		self::assertSame( $assertion, file_get_contents( $this->fileName ) );

		//  written file can be read again
		$reader		= new Reader( $this->fileName );
		self::assertSame( $blocks, $reader->getBlocks() );

		//  existing file is overwritten
		$writer->writeBlocks( ['other' => 'content'] );
		self::assertSame( "[other]\ncontent\n", file_get_contents( $this->fileName ) );

		self::assertSame( 0, $writer->writeBlocks( [] ) );
		self::assertSame( '', file_get_contents( $this->fileName ) );
	}

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	protected function setUp(): void
	{
		$this->fileName	= $this->createTempFolder().'blocks.txt';
	}

	/**
	 *	Cleanup after every Test.
	 *	@access		public
	 *	@return		void
	 */
	protected function tearDown(): void
	{
		$this->removeTempFolder();
	}
}
