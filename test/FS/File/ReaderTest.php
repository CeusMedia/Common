<?php
declare( strict_types = 1 );
/**
 *	TestUnit of File Reader.
 *	@package		Tests.FS.File
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\FS\File;

use CeusMedia\Common\Exception\FileNotExisting;
use CeusMedia\Common\FS\File\Permissions;
use CeusMedia\Common\FS\File\Reader;
use CeusMedia\CommonTest\BaseCase;
use RuntimeException;

/**
 *	TestUnit of File Reader.
 *	@package		Tests.FS.File
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class ReaderTest extends BaseCase
{
	/**	@var	string		$fileName		File Name of Test File */
	private string $fileName;
	/**	@var	string		$fileContent	Content of Test File */
	private string $fileContent	= "line1\nline2\n";

	private Reader $reader;

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		$this->fileName	= dirname( __FILE__ )."/reader.test";
		$this->reader	= new Reader( $this->fileName );
	}

/*	public function testGetMimeType(){
		die( $this->reader->getMimeType() );
	}
*/
	/**
	 *	Tests Method 'equals'.
	 *	@access		public
	 *	@return		void
	 */
	public function testEquals()
	{
		$assertion	= true;
		$creation	= $this->reader->equals( $this->fileName );
		self::assertEquals( $assertion, $creation );

		$assertion	= false;
		$creation	= $this->reader->equals( __FILE__ );
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'exists'.
	 *	@access		public
	 *	@return		void
	 */
	public function testExists()
	{
		$assertion	= true;
		$creation	= $this->reader->exists();
		self::assertEquals( $assertion, $creation );

		$reader		= new Reader( "no_existing", FALSE );
		$assertion	= false;
		$creation	= $reader->exists();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'getBasename'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetBasename()
	{
		$assertion	= basename( $this->fileName );
		$creation	= $this->reader->getBasename();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'getFilename'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetFilename()
	{
		$assertion	= $this->fileName;
		$creation	= $this->reader->getFilename();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'getExtension'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetExtension()
	{
		$assertion	= "test";
		$creation	= $this->reader->getExtension();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'getGroup'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetGroup()
	{
		$groupId	= filegroup( $this->fileName );
		$group		= posix_getgrgid( (int) $groupId );

		self::assertEquals( $groupId, $this->reader->getGroup( FALSE ) );
		$assertion	= is_array( $group ) ? $group['name'] : $groupId;
		self::assertEquals( $assertion, $this->reader->getGroup() );
	}

	/**
	 *	Tests Exception of Method 'getGroup'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetGroupException()
	{
		$this->expectException( FileNotExisting::class );
		$reader		= new Reader( "not_existing", FALSE );
		$reader->getGroup();
	}

	/**
	 *	Tests Method 'getOwner'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetOwner()
	{
		$userId		= fileowner( $this->fileName );
		$user		= posix_getpwuid( (int) $userId );

		self::assertEquals( $userId, $this->reader->getOwner( FALSE ) );
		$assertion	= is_array( $user ) ? $user['name'] : $userId;
		self::assertEquals( $assertion, $this->reader->getOwner() );
	}

	/**
	 *	Tests Exception of Method 'getOwner'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetOwnerException()
	{
		$this->expectException( FileNotExisting::class );
		$reader		= new Reader( "not_existing", FALSE );
		$reader->getOwner();
	}

	/**
	 *	Tests Method 'getPath'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetPath()
	{
		$assertion	= str_replace( "\\", "/", dirname( realpath( $this->fileName ) ) )."/";
		$creation	= $this->reader->getPath();
		self::assertEquals( $assertion, $creation );

		$reader		= new Reader( "test", FALSE );
		$assertion	= str_replace( "\\", "/", dirname( __FILE__ ) )."/";
		$creation	= $this->reader->getPath();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'getPermissions'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetPermissions()
	{
		$permissions	= $this->reader->getPermissions();
		self::assertInstanceOf( Permissions::class, $permissions );

		$assertion	= substr( sprintf( '%o', fileperms( $this->fileName ) ), -4 );
		self::assertEquals( $assertion, $permissions->getAsOctal() );
	}

	/**
	 *	Tests Exception of Method 'getPermissions'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetPermissionsException()
	{
		$this->expectException( FileNotExisting::class );
		$reader		= new Reader( "not_existing", FALSE );
		$reader->getPermissions();
	}

	/**
	 *	Tests Method 'getSize'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetSize()
	{
		$reader	= new Reader( __FILE__ );
		$size	= filesize( __FILE__ );

		$assertion	= $size;
		$creation	= $reader->getSize();
		self::assertEquals( $assertion, $creation );

		$assertion	= round( $size / 1024, 3 )." KB";
		$creation	= $reader->getSize( 3 );
		self::assertEquals( $assertion, $creation );

		$assertion	= round( $size / 1024, 1 )." KB";
		$creation	= $reader->getSize( 1 );
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'getDate'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetDate()
	{
		$assertion	= filemtime( $this->fileName );
		$creation	= $this->reader->getDate();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'isReadable'.
	 *	@access		public
	 *	@return		void
	 */
	public function testIsReadable()
	{
		$assertion	= true;
		$creation	= $this->reader->isReadable();
		self::assertEquals( $assertion, $creation );

		$reader		= new Reader( "not_existing", FALSE );
		$assertion	= false;
		$creation	= $reader->isReadable();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'load'.
	 *	@access		public
	 *	@return		void
	 */
	public function testLoad()
	{
		$assertion	= $this->fileContent;
		$creation	= Reader::load( $this->fileName );
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Exception of Method 'load'.
	 *	@access		public
	 *	@return		void
	 */
	public function testLoadException()
	{
		$this->expectException( FileNotExisting::class );
		Reader::load( "not_existing" );
	}

	/**
	 *	Tests Method 'loadArray'.
	 *	@access		public
	 *	@return		void
	 */
	public function testLoadArray()
	{
		$assertion	= explode( "\n", $this->fileContent );
		$creation	= Reader::loadArray( $this->fileName );
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Exception of Method 'loadArray'.
	 *	@access		public
	 *	@return		void
	 */
	public function testLoadArrayException()
	{
		$this->expectException( FileNotExisting::class );
		Reader::loadArray( "not_existing" );
	}

	/**
	 *	Tests Method 'readString'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadString()
	{
		$assertion	= $this->fileContent;
		$creation	= $this->reader->readString();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Exception of Method 'readString'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadStringException()
	{
		$this->expectException( FileNotExisting::class );
		$reader	= new Reader( "not_existing" );
		$reader->readString();
	}

	/**
	 *	Tests Method 'readArray'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadArray()
	{
		$assertion	= explode( "\n", $this->fileContent );
		$creation	= $this->reader->readArray();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Exception of Method 'readArray'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadArrayException()
	{
		$this->expectException( FileNotExisting::class );
		$reader	= new Reader( "not_existing" );
		$reader->readArray();
	}
}
