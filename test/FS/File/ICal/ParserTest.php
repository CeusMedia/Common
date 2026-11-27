<?php
declare( strict_types = 1 );
/**
 *	TestUnit of FS_File_ICal_Parser.
 *	@package		Tests.FS.File.ICal
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\FS\File\ICal;

use CeusMedia\Common\FS\File\ICal\Builder;
use CeusMedia\Common\FS\File\ICal\Parser;
use CeusMedia\Common\XML\DOM\Node;
use CeusMedia\CommonTest\BaseCase;
use InvalidArgumentException;

/**
 *	TestUnit of FS_File_ICal_Parser.
 *	@package		Tests.FS.File.ICal
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class ParserTest extends BaseCase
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
		//  line breaks are stored statically, so reset to default
		new Parser();
		new Builder();
	}

	/**
	 *	Tests Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__construct()
	{
		$ical	= "BEGIN:VCALENDAR\nVERSION:2.0\nEND:VCALENDAR";

		$parser	= new Parser( "\n" );
		$tree	= $parser->parse( 'root', $ical );
		self::assertSame( 'version', $tree->getChildByIndex( 0 )->getChildByIndex( 0 )->getNodeName() );

		//  with default line break, unix line breaks are not split
		$parser	= new Parser();
		$tree	= $parser->parse( 'root', $ical );
		self::assertFalse( $tree->getChildByIndex( 0 )->hasChildren() );
	}

	/**
	 *	Tests Exception of Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__constructException()
	{
		$this->expectException( InvalidArgumentException::class );
		new Parser( '' );
	}

	/**
	 *	Tests Method 'parse'.
	 *	@access		public
	 *	@return		void
	 */
	public function testParse()
	{
		$ical	= implode( "\r\n", [
			'IGNORED:line outside of block',
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'BEGIN:VEVENT',
			'UID:test-1',
			'DTSTART;VALUE=DATE:20261102',
			'DESCRIPTION:first part',
			'  and second part',
			'END:VEVENT',
			'BEGIN:VTODO',
			'SUMMARY;LANGUAGE=de:Aufgabe',
			'END:VTODO',
			'END:VCALENDAR',
		] );
		$parser		= new Parser();
		$tree		= $parser->parse( 'ical', $ical );
		self::assertInstanceOf( Node::class, $tree );
		self::assertSame( 'ical', $tree->getNodeName() );
		self::assertCount( 1, $tree->getChildren() );

		$calendar	= $tree->getChildByIndex( 0 );
		self::assertSame( 'vcalendar', $calendar->getNodeName() );
		self::assertCount( 3, $calendar->getChildren() );
		self::assertSame( '2.0', $calendar->getChild( 'version' )->getContent() );

		$event		= $calendar->getChild( 'vevent' );
		self::assertNull( $event->getContent() );
		self::assertSame( 'test-1', $event->getChild( 'uid' )->getContent() );
		self::assertSame( '20261102', $event->getChild( 'dtstart' )->getContent() );
		self::assertSame( ['value' => 'DATE'], $event->getChild( 'dtstart' )->getAttributes() );
		self::assertSame( 'first part and second part', $event->getChild( 'description' )->getContent() );

		$todo		= $calendar->getChild( 'vtodo' );
		self::assertSame( 'Aufgabe', $todo->getChild( 'summary' )->getContent() );
		self::assertSame( 'de', $todo->getChild( 'summary' )->getAttribute( 'language' ) );

		self::assertCount( 0, $parser->parse( 'empty', '' )->getChildren() );
	}

	/**
	 *	Tests parsing parameters separated by semicolons, with quoted values.
	 *	@access		public
	 *	@return		void
	 */
	public function testParseLineParameters(): void
	{
		$method	= new \ReflectionMethod( Parser::class, 'parseLine' );
		$parsed	= $method->invoke( NULL, 'DTSTART;TZID=Europe/Berlin;VALUE=DATE-TIME:20261102T100000' );
		self::assertSame( 'DTSTART', $parsed['name'] );
		self::assertSame( ['TZID' => 'Europe/Berlin', 'VALUE' => 'DATE-TIME'], $parsed['param'] );
		self::assertSame( '20261102T100000', $parsed['value'] );

		$parsed	= $method->invoke( NULL, 'ATTENDEE;CN="Doe, John";DELEGATED-TO="mailto:a@b.c","mailto:d@e.f":mailto:x@y.z' );
		self::assertSame( 'ATTENDEE', $parsed['name'] );
		self::assertSame( ['CN' => 'Doe, John', 'DELEGATED-TO' => '"mailto:a@b.c","mailto:d@e.f"'], $parsed['param'] );
		self::assertSame( 'mailto:x@y.z', $parsed['value'] );
	}

	/**
	 *	Tests parsing parameters separated by commas, as written by older versions of the builder.
	 *	@access		public
	 *	@return		void
	 */
	public function testParseLineLegacyCommaSeparator(): void
	{
		$method	= new \ReflectionMethod( Parser::class, 'parseLine' );
		$parsed	= $method->invoke( NULL, 'DTSTART;TZID=Europe/Berlin,VALUE=DATE:20261102' );
		self::assertSame( ['TZID' => 'Europe/Berlin', 'VALUE' => 'DATE'], $parsed['param'] );
		self::assertSame( '20261102', $parsed['value'] );
	}

	/**
	 *	Tests that building and parsing keeps names, parameters and UTF-8 values.
	 *	@access		public
	 *	@return		void
	 */
	public function testParseBuiltCalendar(): void
	{
		$summary	= str_repeat( 'Größenänderung € ', 8 );
		$event		= new Node( 'vevent' );
		$start		= new Node( 'dtstart', '20261102T100000' );
		$start->setAttribute( 'tzid', 'Europe/Berlin' );
		$start->setAttribute( 'value', 'DATE-TIME' );
		$event->addChild( $start );
		$attendee	= new Node( 'attendee', 'mailto:x@y.z' );
		$attendee->setAttribute( 'cn', 'Doe, John' );
		$event->addChild( $attendee );
		$event->addChild( new Node( 'summary', $summary ) );
		$calendar	= new Node( 'vcalendar' );
		$calendar->addChild( $event );
		$tree		= new Node( 'root' );
		$tree->addChild( $calendar );

		$ical		= ( new Builder( "\r\n" ) )->build( $tree );
		self::assertStringContainsString( 'DTSTART;TZID=Europe/Berlin,VALUE=DATE-TIME:20261102T100000', $ical );
		self::assertStringContainsString( 'ATTENDEE;CN="Doe, John":mailto:x@y.z', $ical );

		$parsed		= ( new Parser( "\r\n" ) )->parse( 'root', $ical );
		$event		= $parsed->getChildren()[0]->getChildren()[0];
		self::assertSame( 'vevent', $event->getNodeName() );
		$children	= $event->getChildren();
		self::assertSame( 'Europe/Berlin', $children[0]->getAttribute( 'tzid' ) );
		self::assertSame( 'DATE-TIME', $children[0]->getAttribute( 'value' ) );
		self::assertSame( '20261102T100000', $children[0]->getContent() );
		self::assertSame( 'Doe, John', $children[1]->getAttribute( 'cn' ) );
		self::assertSame( 'mailto:x@y.z', $children[1]->getContent() );
		self::assertSame( $summary, $children[2]->getContent() );
	}
}
