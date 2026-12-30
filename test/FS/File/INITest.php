<?php
declare( strict_types = 1 );
/**
 *	TestUnit of FS_File_INI.
 *	@package		Tests.FS.File
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\FS\File;

use CeusMedia\Common\FS\File\INI;
use CeusMedia\CommonTest\BaseCase;
use CeusMedia\CommonTest\FS\TempFolderTrait;
use RuntimeException;

/**
 *	TestUnit of FS_File_INI.
 *	@package		Tests.FS.File
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class INITest extends BaseCase
{
	use TempFolderTrait;

	protected $path;

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		$this->path	= dirname( __FILE__ ).'/';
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
	 *	Tests Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__construct()
	{
		$file		= new INI( $this->path.'plain.ini' );
		self::assertEquals( 'value3', $file->get( 'key' ) );

		$file		= new INI( $this->path.'sections.ini', TRUE );
		self::assertEquals( 'value21', $file->get( 'key2.key11', 'section2' ) );

		//  not existing file is not read, but created on first change
		$tempPath	= $this->createTempFolder();
		try{
			$fileName	= $tempPath.'new.ini';
			$file		= new INI( $fileName, FALSE, 0600 );
			self::assertFileDoesNotExist( $fileName );
			self::assertFalse( $file->has( 'key' ) );
			self::assertNull( $file->get( 'key' ) );

			self::assertTrue( $file->set( 'key', 'value' ) );
			self::assertFileExists( $fileName );
			self::assertEquals( ['key' => 'value'], parse_ini_file( $fileName ) );
		}
		finally{
			$this->removeTempFolder();
		}
	}

	/**
	 *	Tests Method '__construct' with creation mode.
	 *	@access		public
	 *	@return		void
	 */
	public function test__constructWithMode()
	{
		$tempPath	= $this->createTempFolder();
		try{
			$fileName	= $tempPath.'new.ini';
			$file		= new INI( $fileName, FALSE, 0600 );
			$file->set( 'key', 'value' );
			self::assertEquals( '0600', substr( sprintf( '%o', fileperms( $fileName ) ), -4 ) );
		}
		finally{
			$this->removeTempFolder();
		}
	}

	/**
	 *	Tests Exception of Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__constructException()
	{
		$tempPath	= $this->createTempFolder();
		try{
			$fileName	= $tempPath.'invalid.ini';
			file_put_contents( $fileName, "[section\nkey = \"unclosed\n" );
			$this->expectException( RuntimeException::class );
			@new INI( $fileName, TRUE );
		}
		finally{
			$this->removeTempFolder();
		}
	}

	/**
	 *	Tests Method 'get'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGet1()
	{
		$fileName	= $this->path.'plain.ini';
		$file		= new INI( $fileName );

		$assertion	= 'value1';
		$creation	= $file->get( 'key1' );
		self::assertEquals( $assertion, $creation );

		$assertion	= 'value11';
		$creation	= $file->get( 'key1.key11' );
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'get'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGet2()
	{
		$fileName	= $this->path.'sections.ini';
		$file		= new INI( $fileName, TRUE );

		$assertion	= 'value1';
		$creation	= $file->get( 'key1', 'section1' );
		self::assertEquals( $assertion, $creation );

		$assertion	= 'value2';
		$creation	= $file->get( 'key2', 'section2' );
		self::assertEquals( $assertion, $creation );

		$assertion	= 'value11';
		$creation	= $file->get( 'key1.key11', 'section1' );
		self::assertEquals( $assertion, $creation );
	}


	/**
	 *	Tests Method 'has'.
	 *	@access		public
	 *	@return		void
	 */
	public function testHas1()
	{
		$fileName	= $this->path.'plain.ini';
		$file		= new INI( $fileName );

		$assertion	= TRUE;
		$creation	= $file->has( 'key1' );
		self::assertEquals( $assertion, $creation );

		$assertion	= TRUE;
		$creation	= $file->has( 'key1.key11' );
		self::assertEquals( $assertion, $creation );

		$assertion	= FALSE;
		$creation	= $file->has( 'not_existing' );
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'has'.
	 *	@access		public
	 *	@return		void
	 */
	public function testHas2()
	{
		$fileName	= $this->path.'sections.ini';
		$file		= new INI( $fileName, TRUE );

		$assertion	= TRUE;
		$creation	= $file->has( 'key1', 'section1' );
		self::assertEquals( $assertion, $creation );

		$assertion	= TRUE;
		$creation	= $file->has( 'key1.key11', 'section1' );
		self::assertEquals( $assertion, $creation );

		$assertion	= FALSE;
		$creation	= $file->has( 'not_existing', 'section1' );
		self::assertEquals( $assertion, $creation );

		$assertion	= FALSE;
		$creation	= $file->has( 'not_existing', 'not_existing' );
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'remove'.
	 *	@access		public
	 *	@return		void
	 */
	public function testRemove1()
	{
		$fileName	= $this->path.'plain.ini';
		copy( $fileName, $fileName.'.copy' );
		$file		= new INI( $fileName.'.copy' );

		$assertion	= TRUE;
		$data		= parse_ini_file( $fileName.'.copy' );
		$creation	= isset( $data['key1'] );
		self::assertEquals( $assertion, $creation );

		$assertion	= TRUE;
		$creation	= $file->remove( 'key1' );
		self::assertEquals( $assertion, $creation );

		$assertion	= FALSE;
		$data		= parse_ini_file( $fileName.'.copy' );
		$creation	= isset( $data['key1'] );
		self::assertEquals( $assertion, $creation );

		$assertion	= FALSE;
		$creation	= $file->remove( 'key1' );
		self::assertEquals( $assertion, $creation );

		unlink( $fileName.'.copy' );
	}

	/**
	 *	Tests Method 'remove'.
	 *	@access		public
	 *	@return		void
	 */
	public function testRemove2()
	{
		$fileName	= $this->path.'sections.ini';
		copy( $fileName, $fileName.'.copy' );
		$file		= new INI( $fileName.'.copy', TRUE );

		$assertion	= TRUE;
		$data		= parse_ini_file( $fileName.'.copy', TRUE );
		$creation	= isset( $data['section1']['key1'] );
		self::assertEquals( $assertion, $creation );

		$assertion	= TRUE;
		$creation	= $file->remove( 'key1', 'section1' );
		self::assertEquals( $assertion, $creation );

		$assertion	= FALSE;
		$data		= parse_ini_file( $fileName.'.copy', TRUE );
		$creation	= isset( $data['section1']['key1'] );
		self::assertEquals( $assertion, $creation );

		$assertion	= FALSE;
		$creation	= $file->remove( 'key1', 'section1' );
		self::assertEquals( $assertion, $creation );

		unlink( $fileName.'.copy' );
	}

	/**
	 *	Tests Method 'set'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSet1()
	{
		$fileName	= $this->path.'plain.ini';
		copy( $fileName, $fileName.'.copy' );
		$file		= new INI( $fileName.'.copy' );

		$assertion	= FALSE;
		$data		= parse_ini_file( $fileName.'.copy' );
		$creation	= isset( $data['key3'] );
		self::assertEquals( $assertion, $creation );

		$assertion	= TRUE;
		$creation	= $file->set( 'key3', 'value3' );
		self::assertEquals( $assertion, $creation );

		$assertion	= 'value3';
		$data		= parse_ini_file( $fileName.'.copy' );
		$creation	= $data['key3'];
		self::assertEquals( $assertion, $creation );

		unlink( $fileName.'.copy' );
	}
	/**
	 *	Tests Method 'set'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSet2()
	{
		$fileName	= $this->path.'sections.ini';
		copy( $fileName, $fileName.'.copy' );
		$file		= new INI( $fileName.'.copy', TRUE );

		$assertion	= FALSE;
		$data		= parse_ini_file( $fileName.'.copy', TRUE );
		$creation	= isset( $data['section1']['key3'] );
		self::assertEquals( $assertion, $creation );

		$assertion	= TRUE;
		$creation	= $file->set( 'key3', 'value3', 'section1' );
		self::assertEquals( $assertion, $creation );

		$assertion	= 'value3';
		$data		= parse_ini_file( $fileName.'.copy', TRUE );
		$creation	= $data['section1']['key3'];
		self::assertEquals( $assertion, $creation );

		unlink( $fileName.'.copy' );
	}

	/**
	 *	Tests Method 'remove' with missing key or section.
	 *	@access		public
	 *	@return		void
	 */
	public function testRemoveMissing(): void
	{
		$plain		= new INI( $this->path.'plain.ini' );
		self::assertFalse( $plain->remove( 'notExisting' ) );
		$sections	= new INI( $this->path.'sections.ini', TRUE );
		self::assertFalse( $sections->remove( 'key', 'notExisting' ) );
	}
}
