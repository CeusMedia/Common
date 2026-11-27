<?php
declare( strict_types = 1 );
/**
 *	TestUnit of FS_File_YAML_Writer.
 *	@package		Test.FS.File.YAML
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *
 */

namespace CeusMedia\CommonTest\FS\File\YAML;

use CeusMedia\Common\FS\File\YAML\Reader;
use CeusMedia\Common\FS\File\YAML\Writer;
use CeusMedia\CommonTest\BaseCase;

/**
 *	TestUnit of FS_File_YAML_Writer.
 *	@package		Test.FS.File.YAML
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *
 */
class WriterTest extends BaseCase
{
	protected $data;

	/**	@var	string		$fileName		URL of Archive File Name */
	private $fileName;

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		$this->fileName	= dirname( __FILE__ )."/writer.yaml";
		$this->data		= array(
			'test1',
			'test2',
			'map'	=> array(
				'key1'	=> 'value1',
				'key2'	=> 2,
				'list'	=> array( 'a', 'b' ),
			),
		);
		@unlink( $this->fileName );
	}

	/**
	 *	Cleanup after every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function tearDown(): void
	{
		@unlink( $this->fileName );
	}

	/**
	 *	Tests Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function testConstruct()
	{
		$writer		= new Writer( $this->fileName );
		$writer->write( $this->data );

		$assertion	= TRUE;
		$creation	= file_exists( $this->fileName );
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'write'.
	 *	@access		public
	 *	@return		void
	 */
	public function testWrite()
	{
		$writer	= new Writer( $this->fileName );

		$creation	= $writer->write( $this->data );
		self::assertIsInt( $creation );
		self::assertEquals( filesize( $this->fileName ), $creation );

		$assertion	= $this->data;
		$creation	= Reader::load( $this->fileName );
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'save'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSave()
	{
		$creation	= Writer::save( $this->fileName, $this->data );
		self::assertIsInt( $creation );
		self::assertEquals( filesize( $this->fileName ), $creation );

		$assertion	= $this->data;
		$creation	= Reader::load( $this->fileName );
		self::assertEquals( $assertion, $creation );
	}
}
