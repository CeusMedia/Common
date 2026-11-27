<?php
declare( strict_types = 1 );
/**
 *	TestUnit of FS_File_Editor.
 *	@package		Tests.FS.File
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\FS\File;

use CeusMedia\Common\FS\File\Editor;
use CeusMedia\CommonTest\BaseCase;
use RuntimeException;

/**
 *	TestUnit of FS_File_Editor.
 *	@package		Tests.FS.File
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class EditorTest extends BaseCase
{
	/**	@var	Editor		$editor			Instance of File Editor */
	private $editor			= NULL;
	/**	@var	string		$fileName		File Name of Test File */
	private $fileName		= "editor.test";
	/**	@var	string		$fileContent	Content of Test File */
	private $fileContent	= "line1\nline2\n";
	/**	@var	string		$path			Path to work in */
	private $path;

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		$this->path		= dirname( __FILE__ )."/";
		$this->fileName	= $this->path.$this->fileName;
		file_put_contents( $this->fileName, $this->fileContent );
		$this->editor	= new Editor( $this->fileName );
	}

	/**
	 *	Cleanup after every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function tearDown(): void
	{
		@unlink( $this->fileName );
		@unlink( $this->path."renamed.txt" );
	}

	/**
	 *	Tests Method 'setGroup'.
	 *	@access		public
	 *	@return		void
	 */
	public function testDelete()
	{
		self::assertTrue( $this->editor->exists() );
		self::assertTrue( Editor::delete( $this->fileName ) );
		self::assertFalse( $this->editor->exists() );
	}

	/**
	 *	Tests Method 'setGroup'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetGroup()
	{
		$group	= posix_getgrgid( (int) filegroup( $this->fileName ) );
		self::assertIsArray( $group );

		$this->editor->setGroup( $group['name'] );
		clearstatcache();
		self::assertEquals( $group['name'], $this->editor->getGroup() );
	}

	/**
	 *	Tests Exception of Method 'setGroup'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetGroupException()
	{
		$this->expectException( RuntimeException::class );
		$this->editor->setGroup( 'not_existing_group_'.uniqid() );
	}

	/**
	 *	Tests Method 'setOwner'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetOwner()
	{
		$user	= posix_getpwuid( (int) fileowner( $this->fileName ) );
		self::assertIsArray( $user );

		$this->editor->setOwner( $user['name'] );
		clearstatcache();
		self::assertEquals( $user['name'], $this->editor->getOwner() );
	}

	/**
	 *	Tests Exception of Method 'setOwner'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetOwnerException()
	{
		$this->expectException( RuntimeException::class );
		$this->editor->setOwner( 'not_existing_user_'.uniqid() );
	}

	/**
	 *	Tests Method 'setPermissions'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetPermissions()
	{
		self::assertTrue( $this->editor->setPermissions( 0600 ) );
		clearstatcache();
		self::assertEquals( '0600', $this->editor->getPermissions()->getAsOctal() );

		self::assertTrue( $this->editor->setPermissions( 0644 ) );
		clearstatcache();
		self::assertEquals( '0644', $this->editor->getPermissions()->getAsOctal() );
	}

	/**
	 *	Tests Method 'remove'.
	 *	@access		public
	 *	@return		void
	 */
	public function testRemove()
	{
		self::assertTrue( $this->editor->exists() );
		self::assertTrue( $this->editor->remove() );
		self::assertFalse( $this->editor->exists() );
	}

	/**
	 *	Tests Method 'rename'.
	 *	@access		public
	 *	@return		void
	 */
	public function testRename()
	{
		$fileName	= $this->path."renamed.txt";

		self::assertTrue( $this->editor->exists() );
		self::assertFileDoesNotExist( $fileName );
		self::assertTrue( $this->editor->rename( $fileName ) );
		self::assertFileExists( $fileName );
		self::assertFileDoesNotExist( $this->fileName );
		self::assertEquals( $fileName, $this->editor->getFileName() );
		self::assertTrue( $this->editor->exists() );
}

	/**
	 *	Tests Exception of Method 'rename'.
	 *	@access		public
	 *	@return		void
	 */
	public function testRenameException2()
	{
		$this->expectException( 'RuntimeException' );
		$this->editor->rename( "not_existing_path/not_relevant.txt" );
	}

	/**
	 *	Tests Method 'writeArray'.
	 *	@access		public
	 *	@return		void
	 */
	public function testWriteArray()
	{
		$lines		= array( "line3", "line4" );

		$assertion	= TRUE;
		$creation	= (bool) $this->editor->writeArray( $lines );
		self::assertEquals( $assertion, $creation );

		$assertion	= $lines;
		$creation	= $this->editor->readArray();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'writeString'.
	 *	@access		public
	 *	@return		void
	 */
	public function testWriteString()
	{
		$string		= "test string 123";

		$assertion	= TRUE;
		$creation	= (bool) $this->editor->writeString( $string );
		self::assertEquals( $assertion, $creation );

		$assertion	= $string;
		$creation	= $this->editor->readString();
		self::assertEquals( $assertion, $creation );
	}
}
