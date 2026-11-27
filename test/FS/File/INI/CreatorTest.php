<?php
declare( strict_types = 1 );
/**
 *	TestUnit of FS_File_INI_Creator.
 *	@package		Tests.FS.File.INI
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\FS\File\INI;

use CeusMedia\Common\FS\File\INI\Creator;
use CeusMedia\CommonTest\BaseCase;
use CeusMedia\CommonTest\FS\TempFolderTrait;
use InvalidArgumentException;

/**
 *	TestUnit of FS_File_INI_Creator.
 *	@package		Tests.FS.File.INI
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class CreatorTest extends BaseCase
{
	use TempFolderTrait;

	/**	@var	string		$fileName		File Name of Test File */
	protected string $fileName;

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		$this->fileName	= $this->createTempFolder().'creator.ini';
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
		$creator	= new Creator();
		$creator->addProperty( 'key', 'value' );
		$creator->write( $this->fileName );
		self::assertEquals( "key\t\t\t\t=value\n", file_get_contents( $this->fileName ) );

		$creator	= new Creator( TRUE );
		$creator->addSection( 'section' );
		$creator->addProperty( 'key', 'value' );
		$creator->write( $this->fileName );
		self::assertEquals( "[section]\nkey\t\t\t\t=value\n", file_get_contents( $this->fileName ) );
	}

	/**
	 *	Tests Method 'addProperty'.
	 *	@access		public
	 *	@return		void
	 */
	public function testAddProperty()
	{
		$creator	= new Creator();
		$creator->addProperty( 'key1', 'value1' );
		$creator->addProperty( 'key2', 'value2', 'comment2' );
		$creator->addProperty( 'key1', 'value3' );
		$creator->write( $this->fileName );

		$assertion	= ['key1' => 'value3', 'key2' => 'value2'];
		self::assertEquals( $assertion, parse_ini_file( $this->fileName ) );

		$lines		= file( $this->fileName, FILE_IGNORE_NEW_LINES );
		self::assertEquals( "key2\t\t\t\t=value2\t\t\t\t; comment2", $lines[1] );
	}

	/**
	 *	Tests Exception of Method 'addProperty'.
	 *	@access		public
	 *	@return		void
	 */
	public function testAddPropertyException()
	{
		$creator	= new Creator( TRUE );
		$this->expectException( InvalidArgumentException::class );
		$creator->addProperty( 'key', 'value' );
	}

	/**
	 *	Tests Method 'addPropertyToSection'.
	 *	@access		public
	 *	@return		void
	 */
	public function testAddPropertyToSection()
	{
		$creator	= new Creator( TRUE );
		$creator->addPropertyToSection( 'key1', 'value1', 'section1' );
		$creator->addPropertyToSection( 'key2', 'value2', 'section2', 'comment' );
		$creator->addPropertyToSection( 'key3', 'value3', 'section1' );
		$creator->write( $this->fileName );

		$assertion	= [
			'section1'	=> ['key1' => 'value1', 'key3' => 'value3'],
			'section2'	=> ['key2' => 'value2'],
		];
		self::assertEquals( $assertion, parse_ini_file( $this->fileName, TRUE ) );
	}

	/**
	 *	Tests Method 'addSection'.
	 *	@access		public
	 *	@return		void
	 */
	public function testAddSection()
	{
		$creator	= new Creator( TRUE );
		$creator->addSection( 'section1' );
		$creator->addProperty( 'key1', 'value1' );
		$creator->addSection( 'section2' );
		$creator->addProperty( 'key2', 'value2' );
		$creator->addSection( 'empty' );
		//  re-adding an existing section keeps its properties
		$creator->addSection( 'section1' );
		$creator->addProperty( 'key3', 'value3' );
		$creator->write( $this->fileName );

		$assertion	= [
			'section1'	=> ['key1' => 'value1', 'key3' => 'value3'],
			'section2'	=> ['key2' => 'value2'],
			'empty'		=> [],
		];
		self::assertEquals( $assertion, parse_ini_file( $this->fileName, TRUE ) );
	}

	/**
	 *	Tests Method 'write'.
	 *	@access		public
	 *	@return		void
	 */
	public function testWrite()
	{
		$creator	= new Creator();
		$creator->addProperty( 'short', 'value', 'comment' );
		$creator->addProperty( 'a_very_long_key_name_over_32', 'a_very_long_value_over_32_chars!' );
		$assertion	= "short\t\t\t\t=value\t\t\t\t; comment\na_very_long_key_name_over_32\t=a_very_long_value_over_32_chars!\n";
		$creation	= $creator->write( $this->fileName );
		self::assertEquals( strlen( $assertion ), $creation );
		self::assertEquals( $assertion, file_get_contents( $this->fileName ) );

		$creator	= new Creator( TRUE );
		$creator->addSection( 'section1' );
		$creator->addProperty( 'key1', 'value1', 'comment1' );
		$creator->addSection( 'section2' );
		$creator->addProperty( 'key2', 'value2' );
		$assertion	= "[section1]\nkey1\t\t\t\t=value1\t\t\t\t; comment1\n\n[section2]\nkey2\t\t\t\t=value2\n";
		$creation	= $creator->write( $this->fileName );
		self::assertEquals( strlen( $assertion ), $creation );
		self::assertEquals( $assertion, file_get_contents( $this->fileName ) );
	}
}
