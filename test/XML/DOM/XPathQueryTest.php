<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpUnhandledExceptionInspection */
/** @noinspection PhpDocMissingThrowsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of XML DOM XPath.
 *	@package		Tests.xml.dom
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\XML\DOM;

use CeusMedia\CommonTest\BaseCase;
use CeusMedia\CommonTest\Net\BuiltInServerTrait;
use CeusMedia\Common\XML\DOM\XPathQuery;
use DOMDocument;
use DOMNode;
use DOMNodeList;

/**
 *	TestUnit of XML DOM XPath.
 *	@package		Tests.xml.dom
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class XPathQueryTest extends BaseCase
{
	use BuiltInServerTrait;

	public static function setUpBeforeClass(): void
	{
		self::startServer( NULL, __DIR__.'/assets' );
	}

	public static function tearDownAfterClass(): void
	{
		self::stopServer();
	}

	protected function requireServer(): void
	{
		if( '' === self::$url )
			$this->markTestSkipped( 'Built-in web server could not be started (or cURL is missing)' );
	}
	protected $xmlFile;
	protected $xPath;

	/**
	 *	Sets up XPath Query.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		$this->xmlFile	= dirname( __FILE__ ).'/assets/books.xml';
		$this->xPath	= new XPathQuery();
	}

	/**
	 *	Tests Method 'loadFile'.
	 *	@access		public
	 *	@return		void
	 */
	public function testLoadFile()
	{
		$this->xPath->loadFile( $this->xmlFile );

		$entries	= $this->xPath->query( "//book" );
		$assertion	= 4;
		$creation	= $entries->length;
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'loadFile'.
	 *	@access		public
	 *	@return		void
	 */
	public function testLoadFileException()
	{
		$this->expectException( 'RuntimeException' );
		$this->xPath->loadFile( "http://www.example.com/notexisting.xml" );
	}

	/**
	 *	Tests Method 'loadXml'.
	 *	@access		public
	 *	@return		void
	 */
	public function testLoadXml()
	{
		$xml	= file_get_contents( $this->xmlFile );
		$this->xPath->loadXml( $xml );

		$entries	= $this->xPath->query( "//book" );
		$assertion	= 4;
		$creation	= $entries->length;
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'loadXml'.
	 *	@access		public
	 *	@return		void
	 */
	public function testLoadXmlException()
	{
		$this->expectException( '\\InvalidArgumentException' );
		$this->xPath->loadXml( "not_valid" );
	}

	/**
	 *	Tests Method 'loadUrl'.
	 *	@access		public
	 *	@return		void
	 */
	public function testLoadUrl()
	{
		$this->requireServer();
		$this->xPath->loadUrl( self::$url.'books.xml' );
		$entries	= $this->xPath->query( "//book" );
		$this->xPath->loadFile( $this->xmlFile );
		self::assertEquals( $this->xPath->query( "//book" )->length, $entries->length );
		self::assertGreaterThan( 0, $entries->length );
	}

	/**
	 *	Tests Method 'loadUrl'.
	 *	@access		public
	 *	@return		void
	 */
	public function testLoadUrlException1()
	{
		if( !extension_loaded( 'curl' ) )
			$this->markTestSkipped( 'The cURL extension is not available.' );
		$this->expectException( '\\InvalidArgumentException' );
		$this->xPath->loadUrl( "notexisting.xml" );
	}

	/**
	 *	Tests Method 'loadUrl'.
	 *	@access		public
	 *	@return		void
	 */
	public function testLoadUrlException2()
	{
		$this->requireServer();
		$this->expectException( '\\CeusMedia\Common\\Exception\\IO' );
		$this->xPath->loadUrl( self::$url.'notexisting.xml' );
	}

	/**
	 *	Tests Method 'evaluate'.
	 *	@access		public
	 *	@return		void
	 */
	public function testEvaluate()
	{
		$this->xPath->loadFile( $this->xmlFile );

		$entries	= $this->xPath->evaluate( "//book" );
		$assertion	= 4;
		$creation	= $entries->length;
		self::assertEquals( $assertion, $creation );

		$entries	= $this->xPath->evaluate( "//book[@category='COOKING']/title/text()" );
		$assertion	= "Everyday Italian";
		$creation	= $entries->item( 0 )->nodeValue;
		self::assertEquals( $assertion, $creation );

		$entries	= $this->xPath->evaluate( "//book[@category='COOKING']/title" );
		$assertion	= "en";
		$creation	= $entries->item( 0 )->getAttribute( 'lang' );
		self::assertEquals( $assertion, $creation );

		$entries	= $this->xPath->evaluate( "count(//book[@category='WEB']/author)" );
		$assertion	= 6;
		$creation	= $entries;
		self::assertEquals( $assertion, $creation );

		$doc		= $this->xPath->getDocument();
		$book		= $doc->getElementsByTagName( "book" )->item( 2 );
		$entries	= $this->xPath->evaluate( "count(author)", $book );
		$assertion	= 5;
		$creation	= $entries;
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'evaluate'.
	 *	@access		public
	 *	@return		void
	 */
	public function testEvaluateException()
	{
		$this->expectException( '\\RuntimeException' );
		$this->xPath->evaluate( "//book" );
	}


	/**
	 *	Tests Method 'getDocument'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetDocument()
	{
		$this->xPath->loadFile( $this->xmlFile );

		$doc	= $this->xPath->getDocument();
		self::assertInstanceOf( DOMDocument::class, $doc );

		$bookList	= $doc->getElementsByTagName( "book" );
		self::assertInstanceOf( DOMNodeList::class, $bookList );

		$book		= $bookList->item( 0 );
		self::assertInstanceOf( DOMNode::class, $book );
	}

	/**
	 *	Tests Method 'getDocument'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetDocumentException()
	{
		$this->expectException( '\\RuntimeException' );
		$this->xPath->getDocument();
	}

	/**
	 *	Tests Method 'query'.
	 *	@access		public
	 *	@return		void
	 */
	public function testQuery()
	{
		$this->xPath->loadFile( $this->xmlFile );

		$entries	= $this->xPath->query( "//book" );
		$assertion	= 4;
		$creation	= $entries->length;
		self::assertEquals( $assertion, $creation );

		$entries	= $this->xPath->query( "//book[@category='COOKING']/title/text()" );
		$assertion	= "Everyday Italian";
		$creation	= $entries->item( 0 )->nodeValue;
		self::assertEquals( $assertion, $creation );

		$entries	= $this->xPath->query( "//book[@category='COOKING']/title" );
		$assertion	= "en";
		$creation	= $entries->item( 0 )->getAttribute( 'lang' );
		self::assertEquals( $assertion, $creation );

		$entries	= $this->xPath->query( "//book[@category='WEB']/author" );
		$assertion	= 6;
		$creation	= $entries->length;
		self::assertEquals( $assertion, $creation );

		$doc		= $this->xPath->getDocument();
		$book		= $doc->getElementsByTagName( "book" )->item( 2 );
		$entries	= $this->xPath->evaluate( "author[3]/text()", $book );
		$assertion	= "Kurt Cagle";
		$creation	= $entries->item( 0 )->nodeValue;
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'query'.
	 *	@access		public
	 *	@return		void
	 */
	public function testQueryException()
	{
		$this->expectException( '\\RuntimeException' );
		$this->xPath->query( "//book" );
	}
}
