<?php
declare( strict_types = 1 );
/**
 *	TestUnit of FS_File_ICal_Builder.
 *	@package		Tests.FS.File,ICal
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\FS\File\ICal;

use CeusMedia\Common\FS\File\ICal\Builder;
use CeusMedia\Common\XML\DOM\Node;
use CeusMedia\CommonTest\BaseCase;

/**
 *	TestUnit of FS_File_ICal_Builder.
 *	@package		Tests.FS.File.ICal
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class BuilderTest extends BaseCase
{
	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
	}

	/**
	 *	Cleanup after every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function tearDown(): void
	{
		//  line break is stored statically, so reset to default
		new Builder();
	}

	/**
	 *	Tests Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__construct()
	{
		$tree		= $this->getTree();

		$builder	= new Builder();
		self::assertStringContainsString( "BEGIN:VCALENDAR\r\nVERSION:2.0\r\n", $builder->build( $tree ) );

		$builder	= new Builder( "\n" );
		self::assertStringContainsString( "BEGIN:VCALENDAR\nVERSION:2.0\n", $builder->build( $tree ) );
		self::assertStringNotContainsString( "\r", $builder->build( $tree ) );
	}

	/**
	 *	Tests Method 'build'.
	 *	@access		public
	 *	@return		void
	 */
	public function testBuild()
	{
		$builder	= new Builder( "\n" );
		$assertion	= implode( "\n", [
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'BEGIN:VEVENT',
			'UID:test-1',
			'DTSTART;VALUE=DATE:20261102',
			'SUMMARY;LANGUAGE=de:Test',
			'END:VEVENT',
			'END:VCALENDAR',
		] );
		self::assertSame( $assertion, $builder->build( $this->getTree() ) );

		self::assertSame( '', $builder->build( new Node( 'root' ) ) );
	}

	/**
	 *	Returns XML tree of a calendar with one event.
	 *	@access		protected
	 *	@return		Node
	 */
	protected function getTree(): Node
	{
		$event		= new Node( 'vevent' );
		$event->addChild( new Node( 'uid', 'test-1' ) );
		$event->addChild( new Node( 'dtstart', '20261102', ['value' => 'DATE'] ) );
		$event->addChild( new Node( 'summary', 'Test', ['language' => 'de'] ) );
		$calendar	= new Node( 'vcalendar' );
		$calendar->addChild( new Node( 'version', '2.0' ) );
		$calendar->addChild( $event );
		$tree		= new Node( 'root' );
		$tree->addChild( $calendar );
		return $tree;
	}

	/**
	 *	Tests that folding of long lines keeps the whole content.
	 *	@access		public
	 *	@return		void
	 */
	public function testBuildLineFoldingKeepsContent(): void
	{
		$content	= str_repeat( 'abcdefghij', 20 );
		new Builder( "\r\n" );
		$method		= new \ReflectionMethod( Builder::class, 'buildLine' );
		$line		= $method->invoke( NULL, 'description', [], $content );
		self::assertSame( 'DESCRIPTION:'.$content, str_replace( "\r\n ", '', $line ) );
	}

	/**
	 *	Tests that folded lines have at most 75 octets, including parameters and the first line.
	 *	@access		public
	 *	@return		void
	 */
	public function testBuildLineFoldingLength(): void
	{
		$content	= str_repeat( 'abcdefghij', 20 );
		$param		= ['tzid' => str_repeat( 'x', 90 ), 'value' => 'DATE'];
		new Builder( "\r\n" );
		$method		= new \ReflectionMethod( Builder::class, 'buildLine' );
		$line		= $method->invoke( NULL, 'dtstart', $param, $content );
		foreach( explode( "\r\n", $line ) as $nr => $part ){
			self::assertLessThanOrEqual( 75, strlen( $part ) );
			if( $nr > 0 )
				self::assertSame( ' ', $part[0] );
		}
		$expected	= 'DTSTART;TZID='.str_repeat( 'x', 90 ).',VALUE=DATE:'.$content;
		self::assertSame( $expected, str_replace( "\r\n ", '', $line ) );
	}

	/**
	 *	Tests that folding does not split UTF-8 multibyte characters.
	 *	@access		public
	 *	@return		void
	 */
	public function testBuildLineFoldingKeepsMultibyteCharacters(): void
	{
		$content	= str_repeat( 'äöü€', 30 );
		new Builder( "\r\n" );
		$method		= new \ReflectionMethod( Builder::class, 'buildLine' );
		$line		= $method->invoke( NULL, 'summary', [], $content );
		foreach( explode( "\r\n", $line ) as $part ){
			self::assertLessThanOrEqual( 75, strlen( $part ) );
			self::assertTrue( mb_check_encoding( $part, 'UTF-8' ) );
		}
		self::assertSame( 'SUMMARY:'.$content, str_replace( "\r\n ", '', $line ) );
	}

	/**
	 *	Tests that short lines are not folded.
	 *	@access		public
	 *	@return		void
	 */
	public function testBuildLineShort(): void
	{
		new Builder( "\r\n" );
		$method		= new \ReflectionMethod( Builder::class, 'buildLine' );
		self::assertSame( 'SUMMARY:Test', $method->invoke( NULL, 'summary', [], 'Test' ) );
		self::assertSame( 'DTSTART;VALUE=DATE:20261102', $method->invoke( NULL, 'dtstart', ['value' => 'DATE'], '20261102' ) );
	}
}
