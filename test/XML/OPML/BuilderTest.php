<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpUnhandledExceptionInspection */
/** @noinspection PhpDocMissingThrowsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of XML_OPML_Builder.
 *	@package		Tests.xml.opml
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\XML\OPML;

use CeusMedia\CommonTest\BaseCase;
use CeusMedia\Common\XML\OPML\Builder as OpmlBuilder;
use CeusMedia\Common\XML\OPML\Outline as OpmlOutline;
use DOMException;
use InvalidArgumentException;

/**
 *	TestUnit of XML_RSS_Builder.
 *	@package		Tests.xml.opml
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class BuilderTest extends BaseCase
{
	protected $builder;

	protected $path;

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		$this->path		= dirname( __FILE__ )."/";
		$this->builder	= new OpmlBuilder();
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
	public function testConstruct()
	{
		$builder	= new OpmlBuilder();
		self::assertEquals( 'opml', $builder->getNodeName() );
		self::assertEquals( '1.0', $builder->getAttribute( 'version' ) );
		self::assertCount( 2, $builder->getChildren() );
		self::assertEquals( 'head', $builder->getChildByIndex( 0 )->getNodeName() );
		self::assertEquals( 'body', $builder->getChildByIndex( 1 )->getNodeName() );

		$builder	= new OpmlBuilder( '2.0' );
		self::assertEquals( '2.0', $builder->getAttribute( 'version' ) );
		self::assertStringContainsString( '<opml version="2.0">', $builder->build() );
	}

	/**
	 *	Tests Method 'addItem'.
	 *	@access		public
	 *	@return		void
	 */
	public function testAddOutline()
	{
		$outline1	= ( new OpmlOutline() )->setAttribute( 'text', 'A' );
		$outline2	= ( new OpmlOutline() )->setAttribute( 'text', 'B' );
		$this->builder->addOutline( $outline1 );
		$this->builder->addOutline( $outline2 );

		$body		= $this->builder->getChildByIndex( 1 );
		self::assertCount( 2, $body->getChildren() );
		self::assertSame( $outline1, $body->getChildByIndex( 0 ) );
		self::assertSame( $outline2, $body->getChildByIndex( 1 ) );

		$xml		= $this->builder->build();
		self::assertStringContainsString( "<body>\n    <outline text=\"A\"/>\n    <outline text=\"B\"/>\n  </body>", $xml );
	}

	/**
	 *	Tests Method 'build'.
	 *	@access		public
	 *	@return		void
	 */
	public function testBuild()
	{
		$this->builder->addOutline( ( new OpmlOutline() )
			->setAttribute( 'title', 'Test 1' )
			->addOutline( ( new OpmlOutline() )->setAttribute( 'title', 'Test 1-1' ) ) );
		$actual		= $this->builder->build();
		$expected	= file_get_contents( $this->path."buildResult.xml" );
		self::assertEquals( $expected, $actual );
	}

	/**
	 *	Tests Exception of Method 'build'.
	 *	@access		public
	 *	@return		void
	 */
	public function testBuildException()
	{
		$this->builder->addOutline( ( new OpmlOutline() )->setAttribute( 'invalid name', 'A' ) );
		$this->expectException( DOMException::class );
		$this->builder->build();
	}

	/**
	 *	Tests Method 'build' with encoding.
	 *	@access		public
	 *	@return		void
	 */
	public function testBuildWithEncoding()
	{
		$xml	= $this->builder->build( 'iso-8859-1' );
		self::assertStringStartsWith( '<?xml version="1.0" encoding="iso-8859-1"?>', $xml );
	}

	/**
	 *	Tests Method 'setHeader'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetHeader()
	{
		$this->builder->setHeader( 'title', 'My Feeds & more' );
		$this->builder->setHeader( 'ownerName', 'Tester' );

		$head		= $this->builder->getChildByIndex( 0 );
		self::assertCount( 2, $head->getChildren() );
		self::assertEquals( 'title', $head->getChildByIndex( 0 )->getNodeName() );
		self::assertEquals( 'My Feeds & more', $head->getChildByIndex( 0 )->getContent() );

		$expected	= '<?xml version="1.0" encoding="utf-8"?>
<opml version="1.0">
  <head>
    <title>My Feeds &amp; more</title>
    <ownerName>Tester</ownerName>
  </head>
  <body/>
</opml>
';
		self::assertEquals( $expected, $this->builder->build() );
	}

	/**
	 *	Tests Exception of Method 'setHeader'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetHeaderException()
	{
		$this->expectException( InvalidArgumentException::class );
		$this->builder->setHeader( 'unsupported', 'value' );
	}
}
/*
class TestBuilderInstance extends OpmlBuilder
{
	public function getProtectedVar( $varName )
	{
		if( !in_array( $varName, array_keys( get_object_vars( $this ) ) ) )
			throw new \Exception( 'Var "'.$varName.'" is not declared.' );
		return $this->$varName;
	}
}
*/