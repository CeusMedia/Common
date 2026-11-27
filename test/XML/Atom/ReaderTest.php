<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpUnhandledExceptionInspection */
/** @noinspection PhpDocMissingThrowsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of XML_Atom_Reader.
 *	@package		Tests.
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\XML\Atom;

use CeusMedia\CommonTest\BaseCase;
use CeusMedia\Common\XML\Atom\Reader;

/**
 *	TestUnit of XML_Atom_Reader.
 *	@package		Tests.
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class ReaderTest extends BaseCase
{
	/**	@var		string		$fileName		Atom feed fixture */
	protected string $fileName;

	/**	@var		Reader		$reader			Reader having read the fixture */
	protected Reader $reader;

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		$this->fileName	= __DIR__.'/reader.atom';
		$this->reader	= new Reader();
		$this->reader->readFile( $this->fileName );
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
	public function test__construct(): void
	{
		$reader	= new Reader();
		self::assertInstanceOf( Reader::class, $reader );
		$reader->readXml( (string) file_get_contents( $this->fileName ) );
		self::assertEquals( 'Example Feed', $reader->getChannelTitle() );
	}

	/**
	 *	Tests Method 'readXml'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadXml(): void
	{
		$reader	= new Reader();
		$reader->readXml( (string) file_get_contents( $this->fileName ) );
		self::assertEquals( 'urn:uuid:60a76c80-d399-11d9-b93c-0003939e0af6', $reader->getChannelId() );
		self::assertCount( 2, $reader->getEntries() );

		$reader->readXml( '<feed xmlns="http://www.w3.org/2005/Atom"><title>Other</title><id>urn:other</id><updated>2024-01-01T00:00:00Z</updated><author><name>A</name></author></feed>' );
		self::assertEquals( 'urn:other', $reader->getChannelId() );
		self::assertEquals( 'Other', $reader->getChannelTitle() );
		self::assertEquals( [], $reader->getEntries() );
		self::assertEquals( 'en', $reader->getLanguage() );
	}

	/**
	 *	Tests Exception of Method 'readXml' for a feed breaking Atom rules.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadXmlException(): void
	{
		$this->expectException( 'Exception' );
		$this->expectExceptionMessage( 'Feed element MUST contain exactly one id element.' );
		$reader	= new Reader();
		$reader->readXml( '<feed xmlns="http://www.w3.org/2005/Atom"><title>T</title><updated>2024-01-01T00:00:00Z</updated><author><name>A</name></author></feed>' );
	}

	/**
	 *	Tests Method 'readUrl'.
	 *	Uses PHP's built-in web server on localhost to serve the fixture.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadUrl(): void
	{
		if( !extension_loaded( 'curl' ) || !function_exists( 'proc_open' ) )
			$this->markTestSkipped( 'Missing cURL support or proc_open' );
		$socket	= @stream_socket_server( 'tcp://127.0.0.1:0' );
		if( FALSE === $socket )
			$this->markTestSkipped( 'No free local port available' );
		$address	= (string) stream_socket_get_name( $socket, FALSE );
		fclose( $socket );
		$port		= (int) substr( $address, strrpos( $address, ':' ) + 1 );

		$command	= [PHP_BINARY, '-S', '127.0.0.1:'.$port, '-t', __DIR__];
		$pipes		= [];
		$process	= proc_open( $command, [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes );
		if( !is_resource( $process ) )
			$this->markTestSkipped( 'Built-in web server could not be started' );
		try{
			$started	= FALSE;
			for( $i = 0; $i < 50 && !$started; $i++ ){
				$connection	= @fsockopen( '127.0.0.1', $port, $errorCode, $errorMessage, 0.1 );
				if( FALSE !== $connection ){
					fclose( $connection );
					$started	= TRUE;
				}
				else
					usleep( 100_000 );
			}
			if( !$started )
				$this->markTestSkipped( 'Built-in web server could not be started' );

			$reader	= new Reader();
			$reader->readUrl( 'http://127.0.0.1:'.$port.'/reader.atom' );
			self::assertEquals( 'Example Feed', $reader->getChannelTitle() );
			self::assertCount( 2, $reader->getEntries() );
		}
		finally{
			proc_terminate( $process );
			proc_close( $process );
		}
	}

	/**
	 *	Tests Method 'readFile'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadFile(): void
	{
		$reader	= new Reader();
		$reader->readFile( $this->fileName );
		self::assertEquals( 'Example Feed', $reader->getChannelTitle() );
		self::assertEquals( 'de', $reader->getLanguage() );
		self::assertCount( 2, $reader->getEntries() );
	}

	/**
	 *	Tests Exception of Method 'readFile'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReadFileException(): void
	{
		$this->expectException( 'RuntimeException' );
		$reader	= new Reader();
		$reader->readFile( __DIR__.'/not_existing.atom' );
	}

	/**
	 *	Tests Method 'getChannelAuthors'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelAuthors(): void
	{
		$expected	= [[
			'name'	=> 'Jane Doe',
			'uri'	=> 'https://example.org/jane',
			'email'	=> 'jane@example.org',
		]];
		self::assertEquals( $expected, $this->reader->getChannelAuthors() );
	}

	/**
	 *	Tests Method 'getChannelCategories'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelCategories(): void
	{
		$categories	= $this->reader->getChannelCategories();
		self::assertCount( 2, $categories );
		self::assertEquals( 'tech', $categories[0]['term'] );
		self::assertEquals( 'https://example.org/categories', $categories[0]['scheme'] );
		self::assertEquals( 'Technology', $categories[0]['label'] );
		self::assertEquals( 'news', $categories[1]['term'] );
		self::assertEquals( '', $categories[1]['scheme'] );
		self::assertEquals( '', $categories[1]['label'] );
	}

	/**
	 *	Tests Method 'getChannelContributors'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelContributors(): void
	{
		$expected	= [[
			'name'	=> 'John Roe',
			'uri'	=> '',
			'email'	=> '',
		]];
		self::assertEquals( $expected, $this->reader->getChannelContributors() );
	}

	/**
	 *	Tests Method 'getChannelGenerator'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelGenerator(): void
	{
		$generator	= $this->reader->getChannelGenerator();
		self::assertEquals( 'Example Generator', $generator['content'] );
		self::assertEquals( 'https://example.org/generator', $generator['uri'] );
		self::assertEquals( '1.0', $generator['version'] );
	}

	/**
	 *	Tests Method 'getChannelIcon'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelIcon(): void
	{
		self::assertEquals( 'https://example.org/icon.png', $this->reader->getChannelIcon() );
	}

	/**
	 *	Tests Method 'getChannelId'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelId(): void
	{
		self::assertEquals( 'urn:uuid:60a76c80-d399-11d9-b93c-0003939e0af6', $this->reader->getChannelId() );
	}

	/**
	 *	Tests Method 'getChannelLinks'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelLinks(): void
	{
		$links	= $this->reader->getChannelLinks();
		self::assertCount( 2, $links );
		self::assertEquals( 'https://example.org/feed.atom', $links[0]['href'] );
		self::assertEquals( 'self', $links[0]['rel'] );
		self::assertEquals( 'application/atom+xml', $links[0]['type'] );
		self::assertNull( $links[0]['hreflang'] );
		self::assertEquals( 'https://example.org/', $links[1]['href'] );
		self::assertEquals( 'alternate', $links[1]['rel'] );
		self::assertEquals( 'text/html', $links[1]['type'] );
	}

	/**
	 *	Tests Method 'getChannelLogo'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelLogo(): void
	{
		self::assertEquals( 'https://example.org/logo.png', $this->reader->getChannelLogo() );
	}

	/**
	 *	Tests Method 'getChannelRights'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelRights(): void
	{
		self::assertEquals( 'Copyright 2024 Example', $this->reader->getChannelRights() );
	}

	/**
	 *	Tests Method 'getChannelSubtitle'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelSubtitle(): void
	{
		self::assertEquals( 'A <em>test</em> feed', $this->reader->getChannelSubtitle() );
		self::assertEquals( 'A <em>test</em> feed', $this->reader->getChannelSubtitle( 'content' ) );
		self::assertEquals( 'html', $this->reader->getChannelSubtitle( 'type' ) );

		$this->expectException( 'Exception' );
		$this->reader->getChannelSubtitle( 'not_existing' );
	}

	/**
	 *	Tests Method 'getChannelSubtitle' on a feed without subtitle.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelSubtitleNotSet(): void
	{
		$reader	= new Reader();
		$reader->readXml( '<feed xmlns="http://www.w3.org/2005/Atom"><title>T</title><id>urn:x</id><updated>2024-01-01T00:00:00Z</updated><author><name>A</name></author></feed>' );
		self::assertEmpty( $reader->getChannelSubtitle() );
	}

	/**
	 *	Tests Method 'getChannelTitle'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelTitle(): void
	{
		self::assertEquals( 'Example Feed', $this->reader->getChannelTitle() );
		self::assertEquals( 'Example Feed', $this->reader->getChannelTitle( 'content' ) );
		self::assertEquals( 'text', $this->reader->getChannelTitle( 'type' ) );

		$this->expectException( 'Exception' );
		$this->reader->getChannelTitle( 'not_existing' );
	}

	/**
	 *	Tests Method 'getChannelUpdated'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelUpdated(): void
	{
		self::assertEquals( '2024-01-02T03:04:05Z', $this->reader->getChannelUpdated() );
	}

	/**
	 *	Tests Method 'getChannelData'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetChannelData(): void
	{
		$data	= $this->reader->getChannelData();
		self::assertEquals( $this->reader->getChannelId(), $data['id'] );
		self::assertEquals( $this->reader->getChannelAuthors(), $data['author'] );
		self::assertEquals( $this->reader->getChannelLinks(), $data['link'] );
		self::assertEquals( 'Example Feed', $data['title']['content'] );
		self::assertEquals( '2024-01-02T03:04:05Z', $data['updated'] );
		foreach( ['author', 'category', 'contributor', 'generator', 'icon', 'id', 'link', 'logo', 'rights', 'subtitle', 'title', 'updated'] as $key )
			self::assertArrayHasKey( $key, $data );
	}

	/**
	 *	Tests Method 'getEntries'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntries(): void
	{
		$entries	= $this->reader->getEntries();
		self::assertCount( 2, $entries );
		self::assertEquals( 'urn:uuid:1225c695-cfb8-4ebb-aaaa-80da344efa6a', $entries[0]['id'] );
		self::assertEquals( 'urn:uuid:1225c695-cfb8-4ebb-aaaa-80da344efa6b', $entries[1]['id'] );
		self::assertEquals( $this->reader->getEntry( 1 ), $entries[1] );
	}

	/**
	 *	Tests Method 'getEntries' with language filter.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntriesByLanguage(): void
	{
		$reader	= new Reader();
		$reader->readXml( '<feed xmlns="http://www.w3.org/2005/Atom" xml:lang="de"><title>T</title><id>urn:x</id><updated>2024-01-01T00:00:00Z</updated><author><name>A</name></author>'
			.'<entry><id>urn:1</id><title>Eins</title><updated>2024-01-01T00:00:00Z</updated><link rel="alternate" href="https://example.org/"/></entry>'
			.'<entry xml:lang="en-US"><id>urn:2</id><title>Two</title><updated>2024-01-01T00:00:00Z</updated><link rel="alternate" href="https://example.org/"/></entry>'
			.'<entry xml:lang="en"><id>urn:3</id><title>Three</title><updated>2024-01-01T00:00:00Z</updated><link rel="alternate" href="https://example.org/"/></entry>'
			.'</feed>' );

		self::assertCount( 3, $reader->getEntries() );
		self::assertSame( ['urn:1'], array_column( $reader->getEntries( 'de' ), 'id' ) );
		self::assertSame( ['urn:2', 'urn:3'], array_column( $reader->getEntries( 'en' ), 'id' ) );
		self::assertSame( ['urn:2'], array_column( $reader->getEntries( 'EN-us' ), 'id' ) );
		self::assertSame( [], $reader->getEntries( 'fr' ) );
		self::assertSame( 'en-US', $reader->getEntry( 1 )['lang'] );
	}

	/**
	 *	Tests Method 'getEntry'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntry(): void
	{
		$entry	= $this->reader->getEntry( 0 );
		self::assertEquals( 'urn:uuid:1225c695-cfb8-4ebb-aaaa-80da344efa6a', $entry['id'] );
		self::assertEquals( 'First Entry', $entry['title']['content'] );
		self::assertEquals( '2024-01-01T10:00:00Z', $entry['published'] );

		$this->expectException( 'InvalidArgumentException' );
		$this->reader->getEntry( 2 );
	}

	/**
	 *	Tests Method 'getEntryAuthors'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntryAuthors(): void
	{
		$expected	= [['name' => 'Jane Doe', 'uri' => '', 'email' => '']];
		self::assertEquals( $expected, $this->reader->getEntryAuthors( 0 ) );
		self::assertEquals( [], $this->reader->getEntryAuthors( 1 ) );

		$this->expectException( 'InvalidArgumentException' );
		$this->reader->getEntryAuthors( 5 );
	}

	/**
	 *	Tests Method 'getEntryCategories'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntryCategories(): void
	{
		$categories	= $this->reader->getEntryCategories( 0 );
		self::assertCount( 1, $categories );
		self::assertEquals( 'tech', $categories[0]['term'] );
		self::assertEquals( [], $this->reader->getEntryCategories( 1 ) );
	}

	/**
	 *	Tests Method 'getEntryContent'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntryContent(): void
	{
		self::assertEquals( 'Content of first entry', $this->reader->getEntryContent( 0 ) );
		self::assertEquals( 'xhtml', $this->reader->getEntryContent( 0, 'type' ) );
		self::assertEquals( '', $this->reader->getEntryContent( 1 ) );
	}

	/**
	 *	Tests Method 'getEntryContributors'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntryContributors(): void
	{
		$expected	= [['name' => 'John Roe', 'uri' => '', 'email' => 'john@example.org']];
		self::assertEquals( $expected, $this->reader->getEntryContributors( 0 ) );
		self::assertEquals( [], $this->reader->getEntryContributors( 1 ) );
	}

	/**
	 *	Tests Method 'getEntryId'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntryId(): void
	{
		self::assertEquals( 'urn:uuid:1225c695-cfb8-4ebb-aaaa-80da344efa6a', $this->reader->getEntryId( 0 ) );
		self::assertEquals( 'urn:uuid:1225c695-cfb8-4ebb-aaaa-80da344efa6b', $this->reader->getEntryId( 1 ) );
	}

	/**
	 *	Tests Method 'getEntryLinks'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntryLinks(): void
	{
		$links	= $this->reader->getEntryLinks( 0 );
		self::assertCount( 2, $links );
		self::assertEquals( 'https://example.org/entries/1', $links[0]['href'] );
		self::assertEquals( 'alternate', $links[0]['rel'] );
		self::assertEquals( 'enclosure', $links[1]['rel'] );
		self::assertEquals( 'audio/mpeg', $links[1]['type'] );
		self::assertEquals( '1337', $links[1]['length'] );

		$links	= $this->reader->getEntryLinks( 1 );
		self::assertCount( 1, $links );
		self::assertEquals( 'https://example.org/entries/2', $links[0]['href'] );
		self::assertNull( $links[0]['rel'] );
	}

	/**
	 *	Tests Method 'getEntryPublished'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntryPublished(): void
	{
		self::assertEquals( '2024-01-01T10:00:00Z', $this->reader->getEntryPublished( 0 ) );
		self::assertEquals( '', $this->reader->getEntryPublished( 1 ) );
	}

	/**
	 *	Tests Method 'getEntryRights'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntryRights(): void
	{
		self::assertEquals( 'CC BY 4.0', $this->reader->getEntryRights( 0 ) );
		self::assertEquals( '', $this->reader->getEntryRights( 1 ) );
	}

	/**
	 *	Tests Method 'getEntrySource'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntrySource(): void
	{
		$source	= $this->reader->getEntrySource( 0 );
		self::assertEquals( 'https://example.org/source', $source['id'] );
		self::assertEquals( 'Source Feed', $source['title']['content'] );
		self::assertEquals( '2023-12-31T00:00:00Z', $source['updated'] );

		$source	= $this->reader->getEntrySource( 1 );
		self::assertEquals( '', $source['id'] );
		self::assertEquals( '', $source['title']['content'] );
	}

	/**
	 *	Tests Method 'getEntrySummary'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntrySummary(): void
	{
		self::assertEquals( 'Summary of first entry', $this->reader->getEntrySummary( 0 ) );
		self::assertEquals( 'text', $this->reader->getEntrySummary( 0, 'type' ) );
		self::assertEquals( 'Summary of second entry', $this->reader->getEntrySummary( 1 ) );

		$this->expectException( 'Exception' );
		$this->reader->getEntrySummary( 0, 'not_existing' );
	}

	/**
	 *	Tests Method 'getEntryTitle'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntryTitle(): void
	{
		self::assertEquals( 'First Entry', $this->reader->getEntryTitle( 0 ) );
		self::assertEquals( 'text', $this->reader->getEntryTitle( 0, 'type' ) );
		self::assertEquals( 'Second Entry', $this->reader->getEntryTitle( 1 ) );
		self::assertEquals( 'html', $this->reader->getEntryTitle( 1, 'type' ) );

		$this->expectException( 'InvalidArgumentException' );
		$this->reader->getEntryTitle( 2 );
	}

	/**
	 *	Tests that method 'getEntryTitle' returns the language of a title having attribute xml:lang.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntryTitleLanguage(): void
	{
		self::assertEquals( 'en', $this->reader->getEntryTitle( 1, 'lang' ) );
	}

	/**
	 *	Tests Method 'getEntryUpdated'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetEntryUpdated(): void
	{
		self::assertEquals( '2024-01-01T12:00:00Z', $this->reader->getEntryUpdated( 0 ) );
		self::assertEquals( '2024-01-02T03:04:05Z', $this->reader->getEntryUpdated( 1 ) );
	}

	/**
	 *	Tests Method 'getLanguage'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetLanguage(): void
	{
		self::assertEquals( 'de', $this->reader->getLanguage() );

		$reader	= new Reader();
		$reader->readXml( '<feed xmlns="http://www.w3.org/2005/Atom"><title>T</title><id>urn:x</id><updated>2024-01-01T00:00:00Z</updated><author><name>A</name></author></feed>' );
		self::assertEquals( 'en', $reader->getLanguage() );
	}

	/**
	 *	Tests Exception of Method 'getLanguage' if no feed has been read.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetLanguageException(): void
	{
		$this->expectException( 'RuntimeException' );
		$reader	= new Reader();
		$reader->getLanguage();
	}
}
