<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpUnhandledExceptionInspection */
/** @noinspection PhpDocMissingThrowsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of ADT\URL.
 *	@package		Tests.ADT
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\ADT;

use CeusMedia\Common\ADT\URL;
use CeusMedia\CommonTest\BaseCase;

/**
 *	TestUnit of ADT\URL.
 *	@package		Tests.ADT
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class URLTest extends BaseCase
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
	}

	protected function create( $url, $baseUrl = NULL )
	{
		return new URL( $url, $baseUrl );
	}

	/**
	 *	Tests Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__construct(): void
	{
		$url	= new URL( 'https://domain.tld/path?a=1#top' );
		self::assertEquals( 'https://domain.tld/path?a=1#top', $url->get() );

		$url	= new URL( 'sub/page.html', 'https://user:pass@domain.tld:8080/' );
		self::assertEquals( 'https://user:pass@domain.tld:8080/sub/page.html', $url->get() );

		$url	= new URL( '/base/sub/page.html', new URL( 'https://domain.tld/base/' ) );
		self::assertEquals( 'https://domain.tld/sub/page.html', $url->get() );
	}

	/**
	 *	Tests Exception of Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__constructException(): void
	{
		$this->expectException( 'InvalidArgumentException' );
		new URL( ' ' );
	}

	/**
	 *	Tests Method '__toString'.
	 *	@access		public
	 *	@return		void
	 */
	public function test__toString(): void
	{
		$url	= new URL( 'https://domain.tld/path?a=1#top' );
		self::assertEquals( 'https://domain.tld/path?a=1#top', (string) $url );
		self::assertEquals( $url->get(), (string) $url );
		self::assertEquals( $url->render(), (string) $url );
	}

	/**
	 *	Tests Method 'create'.
	 *	@access		public
	 *	@return		void
	 */
	public function testCreate(): void
	{
		$url	= URL::create( 'https://domain.tld/path' );
		self::assertInstanceOf( URL::class, $url );
		self::assertEquals( 'https://domain.tld/path', $url->get() );

		$url	= URL::create( 'page.html', 'https://domain.tld/' );
		self::assertEquals( 'https://domain.tld/page.html', $url->get() );

		$this->expectException( 'InvalidArgumentException' );
		URL::create();
	}

	/**
	 *	Tests Method 'get'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGet(): void
	{
		$url	= $this->create( 'https://domain.tld/path/to/page?a=1#top' );
		self::assertEquals( 'https://domain.tld/path/to/page?a=1#top', $url->get() );
		self::assertEquals( $url->getAbsolute(), $url->get( TRUE ) );
		self::assertEquals( 'path/to/page?a=1#top', $url->get( FALSE ) );
		self::assertEquals( $url->getRelative(), $url->get( FALSE ) );
	}

	/**
	 *	Tests Method 'getAbsolute'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetAbsolute(): void
	{
		$url	= $this->create( 'https://user:pass@domain.tld:8080/path?a=1#top' );
		self::assertEquals( 'https://user:pass@domain.tld:8080/path?a=1#top', $url->getAbsolute() );

		$url	= $this->create( 'https://user@domain.tld' );
		self::assertEquals( 'https://user@domain.tld/', $url->getAbsolute() );

		$url	= $this->create( 'path', 'http://domain.tld/' );
		self::assertEquals( 'http://domain.tld/path', $url->getAbsolute() );
	}

	/**
	 *	Tests Exception of Method 'getAbsolute'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetAbsoluteException(): void
	{
		$this->expectException( 'RuntimeException' );
		$this->create( '/path/without/host' )->getAbsolute();
	}

	/**
	 *	Tests Method 'getRelative'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetRelative(): void
	{
		self::assertEquals( 'path/to/page?a=1#top', $this->create( 'https://domain.tld/path/to/page?a=1#top' )->getRelative() );
		self::assertEquals( 'path/to/page', $this->create( '/path/to/page' )->getRelative() );
		self::assertEquals( '', $this->create( 'https://domain.tld' )->getRelative() );
		self::assertEquals( 'page', $this->create( '/base/page', 'https://domain.tld/base/' )->getRelative() );
	}

	/**
	 *	Tests Method 'getAbsoluteTo'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetAbsoluteTo(): void
	{
		$url		= $this->create( 'https://domain.tld/path?a=1#top' );
		$expected	= 'http://user:pass@other.net:8080/path?a=1#top';
		self::assertEquals( $expected, $url->getAbsoluteTo( 'http://user:pass@other.net:8080/x/y?z=2#w' ) );
		self::assertEquals( $expected, $url->getAbsoluteTo( new URL( 'http://user:pass@other.net:8080/x/y?z=2#w' ) ) );

		$url		= $this->create( '/page' );
		self::assertEquals( 'https://other.net/page', $url->getAbsoluteTo( 'https://other.net/x/?z=2#w' ) );
	}

	/**
	 *	Tests Exception of Method 'getAbsoluteTo'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetAbsoluteToException(): void
	{
		$this->expectException( 'InvalidArgumentException' );
		$this->create( '/page' )->getAbsoluteTo( '' );
	}

	/**
	 *	Tests Method 'getRelativeTo'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetRelativeTo()
	{
		$url1	= new URL( 'http://abc.de/path/' );
		$url2	= new URL( 'http://abc.de/path/nested/abc' );

		$expected	= 'nested/abc';
		self::assertEquals( $expected, $url2->getRelativeTo( $url1 ) );

		$url2	= new URL( 'http://abc.de/abc' );
		$expected	= '../abc';
		self::assertEquals( $expected, $url2->getRelativeTo( $url1 ) );

		$url1	= new URL( 'http://abc.de/a/b/c/' );
		$url2	= new URL( 'http://abc.de/d/e/f/g?p=1' );
		$expected	= '../../../d/e/f/g?p=1';
		self::assertEquals( $expected, $url2->getRelativeTo( $url1 ) );
	}

	/**
	 *	Tests Method 'getFragment'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetFragment(): void
	{
		self::assertEquals( 'top', $this->create( 'https://domain.tld/path?a=1#top' )->getFragment() );
		self::assertEquals( '', $this->create( 'https://domain.tld/path' )->getFragment() );
	}

	/**
	 *	Tests Method 'getHost'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetHost(): void
	{
		self::assertEquals( 'domain.tld', $this->create( 'https://domain.tld/path' )->getHost() );
		self::assertEquals( 'domain.tld', $this->create( 'path', 'https://domain.tld/' )->getHost() );
		self::assertEquals( '', $this->create( '/path' )->getHost() );
	}

	/**
	 *	Tests Method 'getPassword'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetPassword(): void
	{
		self::assertEquals( 'pass', $this->create( 'https://user:pass@domain.tld/' )->getPassword() );
		self::assertEquals( 'pass', $this->create( 'path', 'https://user:pass@domain.tld/' )->getPassword() );
		self::assertEquals( '', $this->create( 'https://user@domain.tld/' )->getPassword() );
	}

	/**
	 *	Tests Method 'getPath'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetPath()
	{
		$assertion	= '/';
		$creation	= $this->create( '/' )->getPath();
		self::assertEquals( $assertion, $creation );

		$assertion	= '/a';
		$creation	= $this->create( 'a' )->getPath();
		self::assertEquals( $assertion, $creation );

		$assertion	= '/path';
		$creation	= $this->create( 'https://domain.tld/path' )->getPath();
		self::assertEquals( $assertion, $creation );

		$assertion	= '/path/to/somewhere/';
		$creation	= $this->create( 'https://domain.tld/path/to/somewhere/' )->getPath();
		self::assertEquals( $assertion, $creation );

		$assertion	= '/path/to/somewhere';
		$creation	= $this->create( 'https://domain.tld/path/to/somewhere?width=queryPart#havingFragment' )->getPath();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'getPort'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetPort(): void
	{
		self::assertSame( 8080, $this->create( 'https://domain.tld:8080/path' )->getPort() );
		self::assertSame( 8080, $this->create( 'path', 'https://domain.tld:8080/' )->getPort() );
		self::assertNull( $this->create( 'https://domain.tld/path' )->getPort() );
	}

	/**
	 *	Tests Method 'getQuery'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetQuery(): void
	{
		self::assertEquals( 'a=1&b=2', $this->create( 'https://domain.tld/path?a=1&b=2#top' )->getQuery() );
		self::assertEquals( '', $this->create( 'https://domain.tld/path' )->getQuery() );
	}

	/**
	 *	Tests Method 'getScheme'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetScheme(): void
	{
		self::assertEquals( 'https', $this->create( 'https://domain.tld/path' )->getScheme() );
		self::assertEquals( 'ftp', $this->create( 'path', 'ftp://domain.tld/' )->getScheme() );
		self::assertEquals( '', $this->create( '/path' )->getScheme() );
	}

	/**
	 *	Tests Method 'getUsername'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetUsername(): void
	{
		self::assertEquals( 'user', $this->create( 'https://user:pass@domain.tld/' )->getUsername() );
		self::assertEquals( 'user', $this->create( 'path', 'https://user@domain.tld/' )->getUsername() );
		self::assertEquals( '', $this->create( 'https://domain.tld/' )->getUsername() );
	}

	/**
	 *	Tests Method 'isAbsolute'.
	 *	@access		public
	 *	@return		void
	 */
	public function testIsAbsolute(): void
	{
		self::assertTrue( $this->create( 'https://domain.tld/path' )->isAbsolute() );
		self::assertTrue( $this->create( 'https://domain.tld' )->isAbsolute() );
		self::assertTrue( $this->create( 'path', 'https://domain.tld/' )->isAbsolute() );
		self::assertFalse( $this->create( '/path' )->isAbsolute() );
		self::assertFalse( $this->create( 'path' )->isAbsolute() );
	}

	/**
	 *	Tests Method 'isRelative'.
	 *	@access		public
	 *	@return		void
	 */
	public function testIsRelative(): void
	{
		self::assertTrue( $this->create( '/path' )->isRelative() );
		self::assertTrue( $this->create( 'path/to/page?a=1' )->isRelative() );
		self::assertFalse( $this->create( 'https://domain.tld/path' )->isRelative() );
		self::assertFalse( $this->create( 'path', 'https://domain.tld/' )->isRelative() );
	}

	/**
	 *	Tests Method 'set'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSet()
	{
		$object		= new URL( 'https://username:password@domain.tld:123/path?with=query#havingFragment' );
		foreach( array(
			'https'				=> $object->getScheme(),
			'domain.tld'		=> $object->getHost(),
			'123'				=> $object->getPort(),
			'username'			=> $object->getUsername(),
			'password'			=> $object->getPassword(),
			'with=query'		=> $object->getQuery(),
			'havingFragment'	=> $object->getFragment(),
		) as $key => $value )
			self::assertEquals( $key, $value );
	}

	/**
	 *	Tests Exception of Method 'set'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetException1(): void
	{
		$this->expectException( 'InvalidArgumentException' );
		$this->create( '/' )->set( ' ' );
	}

	/**
	 *	Tests Exception of Method 'set'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetException2(): void
	{
		$this->expectException( 'InvalidArgumentException' );
		$this->create( '/' )->set( 'http:///path' );
	}

	/**
	 *	Tests Method 'setAuth'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetAuth(): void
	{
		$url	= $this->create( 'https://domain.tld/path' );
		self::assertSame( $url, $url->setAuth( 'user', 'pass' ) );
		self::assertEquals( 'user', $url->getUsername() );
		self::assertEquals( 'pass', $url->getPassword() );
		self::assertEquals( 'https://user:pass@domain.tld/path', $url->get() );

		$url->setAuth( 'user', '' );
		self::assertEquals( 'https://user@domain.tld/path', $url->get() );
	}

	/**
	 *	Tests Method 'setDefault'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetDefault(): void
	{
		$url	= $this->create( '/' );
		self::assertSame( $url, $url->setDefault( new URL( 'https://user:pass@domain.tld:8080/base/' ) ) );
		$url->set( '/base/page' );
		self::assertEquals( 'https://user:pass@domain.tld:8080/page', $url->get() );

		$url->setPath( 'other', TRUE );
		self::assertEquals( '/base/other', $url->getPath() );
	}

	/**
	 *	Tests Method 'setFragment'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetFragment(): void
	{
		$url	= $this->create( 'https://domain.tld/path#old' );
		self::assertSame( $url, $url->setFragment( 'new' ) );
		self::assertEquals( 'new', $url->getFragment() );
		self::assertEquals( 'https://domain.tld/path#new', $url->get() );

		$url->setFragment( '' );
		self::assertEquals( 'https://domain.tld/path', $url->get() );
	}

	/**
	 *	Tests Method 'setHost'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetHost()
	{
		$object		= $this->create( '/' );
		$assertion	= 'myhost.net';
		$creation	= $object->setHost( $assertion )->getHost();
		self::assertEquals( $assertion, $creation );

		$assertion	= '';
		$creation	= $object->setHost( $assertion )->getHost();
		self::assertEquals( $assertion, $creation );

		$object		= $this->create( 'https://domain.tld/path' );
		$object->setHost( 'other.net', 8080, 'user', 'pass' );
		self::assertEquals( 'https://user:pass@other.net:8080/path', $object->get() );

		$object->setHost( 'third.net', NULL, 'admin' );
		self::assertSame( 8080, $object->getPort() );
		self::assertEquals( 'admin', $object->getUsername() );
		self::assertSame( '', $object->getPassword() );
		self::assertEquals( 'https://admin@third.net:8080/path', $object->get() );
	}

	/**
	 *	Tests Method 'setPassword'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetPassword()
	{
		$object		= $this->create( '/' );
		$assertion	= 'test123';
		$creation	= $object->setPassword( $assertion )->getPassword();
		self::assertEquals( $assertion, $creation );

		$assertion	= '';
		$creation	= $object->setPassword( $assertion )->getPassword();
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'setPath'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetPath(): void
	{
		$url	= $this->create( 'https://domain.tld/old?a=1' );
		self::assertSame( $url, $url->setPath( 'new/path' ) );
		self::assertEquals( '/new/path', $url->getPath() );
		self::assertEquals( 'https://domain.tld/new/path?a=1', $url->get() );

		$url->setPath( '/a/../b' );
		self::assertEquals( '/b', $url->getPath() );

		$url->setPath( 'page', TRUE );
		self::assertEquals( '/page', $url->getPath() );

		$url	= $this->create( '/', 'https://domain.tld/base/' );
		$url->setPath( 'page', TRUE );
		self::assertEquals( '/base/page', $url->getPath() );
	}

	/**
	 *	Tests that method 'setPath' resolves parent directory segments within a path.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetPathResolvesNestedParentSegment(): void
	{
		$url	= $this->create( 'https://domain.tld/' );
		self::assertEquals( '/a/c', $url->setPath( '/a/b/../c' )->getPath() );
		self::assertEquals( '/a/d', $url->setPath( '/a/b/c/../../d' )->getPath() );
	}

	/**
	 *	Tests Exception of Method 'setPath'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetPathException(): void
	{
		$this->expectException( 'RangeException' );
		$this->create( 'https://domain.tld/' )->setPath( '../outside' );
	}

	/**
	 *	Tests Method 'setQuery'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetQuery(): void
	{
		$url	= $this->create( 'https://domain.tld/path?old=1' );
		self::assertSame( $url, $url->setQuery( 'a=1&b=2' ) );
		self::assertEquals( 'a=1&b=2', $url->getQuery() );

		$url->setQuery( ['a' => 1, 'b' => 'x y'] );
		self::assertEquals( 'a=1&b=x+y', $url->getQuery() );
		self::assertEquals( 'https://domain.tld/path?a=1&b=x+y', $url->get() );

		$url->setQuery( '' );
		self::assertEquals( 'https://domain.tld/path', $url->get() );
	}

	/**
	 *	Tests Method 'setScheme'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetScheme(): void
	{
		$url	= $this->create( 'https://domain.tld/path' );
		self::assertSame( $url, $url->setScheme( 'ftp' ) );
		self::assertEquals( 'ftp', $url->getScheme() );
		self::assertEquals( 'ftp://domain.tld/path', $url->get() );

		$url->setScheme( '' );
		$this->expectException( 'RuntimeException' );
		$url->get();
	}

	/**
	 *	Tests Method 'setUsername'.
	 *	@access		public
	 *	@return		void
	 */
	public function testSetUsername()
	{
		$object		= $this->create( '/' );
		$assertion	= 'frank_the-Tank';
		$creation	= $object->setUsername( $assertion )->getUsername();
		self::assertEquals( $assertion, $creation );

		$assertion	= '';
		$creation	= $object->setUsername( $assertion )->getUsername();
		self::assertEquals( $assertion, $creation );
	}

	public function testGetAbsoluteToKeepsReferenceUrl(): void
	{
		$reference	= new URL( 'https://example.org/base/index.html?x=1' );
		$url		= new URL( 'https://other.net/some/page.html?y=2' );
		$url->getAbsoluteTo( $reference );
		self::assertSame( 'https://example.org/base/index.html?x=1', $reference->get() );
	}
}
