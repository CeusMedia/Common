<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of FS_File_Block_Reader.
 *	@package		Tests.FS.File.Block
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\FS\File\Block;

use CeusMedia\Common\Exception\FileNotExisting;
use CeusMedia\Common\FS\File\Block\Reader;
use CeusMedia\CommonTest\BaseCase;
use CeusMedia\CommonTest\FS\TempFolderTrait;

/**
 *	TestUnit of FS_File_Block_Reader.
 *	@package		Tests.FS.File.Block
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class ReaderTest extends BaseCase
{
	use TempFolderTrait;

	/**	@var	string		$fileName		File Name of Test File */
	protected string $fileName;

	/**	@var	string		$content		Content of Test File */
	protected string $content	= "ignored line before first block\n[first]\nline 1\n\n  line 2  \n\n[second]\nline 3\n[1invalid]\n[empty]\n[first]\nline 4\n";

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		$this->fileName	= $this->createTempFolder().'blocks.txt';
		file_put_contents( $this->fileName, $this->content );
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
		$reader		= new Reader( $this->fileName );
		//  file is read on construction
		unlink( $this->fileName );
		self::assertSame( ['first', 'second', 'empty'], $reader->getBlockNames() );
	}

	/**
	 *	Tests Exception of Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__constructException()
	{
		$this->expectException( FileNotExisting::class );
		new Reader( $this->tempPath.'not_existing.txt' );
	}

	/**
	 *	Tests Method 'getBlockNames'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetBlockNames()
	{
		$reader		= new Reader( $this->fileName );
		self::assertSame( ['first', 'second', 'empty'], $reader->getBlockNames() );

		file_put_contents( $this->fileName, "no blocks\n" );
		$reader		= new Reader( $this->fileName );
		self::assertSame( [], $reader->getBlockNames() );
	}

	/**
	 *	Tests Method 'getBlock'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetBlock()
	{
		$fileName	= sys_get_temp_dir().'/'.uniqid( 'BlockReaderTest' ).'.txt';
		file_put_contents( $fileName, "[first]\nline 1\nline 2\n\n[second]\nline 3\n" );
		$reader		= new Reader( $fileName );
		unlink( $fileName );

		self::assertSame( "line 1\nline 2", $reader->getBlock( 'first' ) );
		self::assertSame( 'line 3', $reader->getBlock( 'second' ) );
		self::assertSame( '', $reader->getBlock( 'not_existing' ) );
	}

	/**
	 *	Tests Method 'hasBlock'.
	 *	@access		public
	 *	@return		void
	 */
	public function testHasBlock()
	{
		$reader		= new Reader( $this->fileName );
		self::assertTrue( $reader->hasBlock( 'first' ) );
		self::assertTrue( $reader->hasBlock( 'second' ) );
		self::assertTrue( $reader->hasBlock( 'empty' ) );
		self::assertFalse( $reader->hasBlock( '1invalid' ) );
		self::assertFalse( $reader->hasBlock( 'not_existing' ) );
		self::assertFalse( $reader->hasBlock( 'First' ) );
	}

	/**
	 *	Tests Method 'getBlocks'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetBlocks()
	{
		$reader		= new Reader( $this->fileName );
		$assertion	= [
			'first'		=> "line 1\nline 2\nline 4",
			'second'	=> "line 3\n[1invalid]",
			'empty'		=> '',
		];
		self::assertSame( $assertion, $reader->getBlocks() );
	}
}
