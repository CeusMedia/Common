<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\Net\XMPP;

use CeusMedia\Common\Net\XMPP\XMPPHP\XMLObj;
use CeusMedia\Common\Net\XMPP\XMPPHP\XMLStream;
use CeusMedia\Common\Net\XMPP\XMPPHP\XMPP;
use CeusMedia\CommonTest\BaseCase;
use ReflectionProperty;

/**
 *	TestUnit of Net\XMPP\XMPPHP\XMLStream, dispatching parsed stanzas to handlers without a server.
 *	@package		Tests.Net.XMPP
 */
class XMLStreamTest extends BaseCase
{
	protected const string STREAM_OPEN	= '<stream:stream xmlns="jabber:client" xmlns:stream="http://etherx.jabber.org/streams">';

	protected XMLStream $stream;

	protected HandlerRecorder $recorder;

	public function setUp(): void
	{
		$this->stream	= new XMLStream();
		$this->recorder	= new HandlerRecorder();
	}

	public function testXPathHandlerWithNamespace(): void
	{
		$this->stream->addXPathHandler( '{jabber:client}message', 'handle', $this->recorder );
		$this->feed( '<message id="m1"><body>hello</body></message>' );
		self::assertCount( 1, $this->recorder->calls );
		self::assertSame( 'message', $this->recorder->calls[0]->name );
		self::assertSame( 'hello', $this->recorder->calls[0]->sub( 'body' )?->data );
	}

	public function testXPathHandlerWithPathIntoChildren(): void
	{
		$this->stream->addXPathHandler( 'iq/{jabber:iq:roster}query', 'handle', $this->recorder );
		$this->feed( '<iq type="result"><query xmlns="jabber:iq:roster"/></iq><iq type="result"><vCard xmlns="vcard-temp"/></iq>' );
		self::assertCount( 1, $this->recorder->calls );
		self::assertSame( 'iq', $this->recorder->calls[0]->name );
	}

	public function testXPathHandlerWithWildcard(): void
	{
		$this->stream->addXPathHandler( 'iq/*', 'handle', $this->recorder );
		$this->feed( '<iq type="get"><ping xmlns="urn:xmpp:ping"/></iq><iq type="result"/>' );
		self::assertCount( 1, $this->recorder->calls );
	}

	public function testXPathHandlerNotMatching(): void
	{
		$this->stream->addXPathHandler( '{jabber:client}presence', 'handle', $this->recorder );
		$this->feed( '<message><body>hello</body></message>' );
		self::assertCount( 0, $this->recorder->calls );
	}

	public function testHandler(): void
	{
		$this->stream->addHandler( 'message', 'jabber:client', 'handle', $this->recorder );
		$this->feed( '<message><body>hello</body></message><presence/>' );
		self::assertCount( 1, $this->recorder->calls );
		self::assertSame( 'message', $this->recorder->calls[0]->name );
	}

	public function testIdHandlerIsCalledOnce(): void
	{
		$this->stream->addIdHandler( 7, 'handle', $this->recorder );
		$this->feed( '<iq id="7" type="result"/><iq id="7" type="result"/><iq id="8" type="result"/>' );
		self::assertCount( 1, $this->recorder->calls );
		self::assertSame( '7', $this->recorder->calls[0]->attrs['id'] );
	}

	public function testEventHandler(): void
	{
		$this->stream->addEventHandler( 'custom', 'handleEvent', $this->recorder );
		$this->stream->event( 'custom', ['a' => 1] );
		$this->stream->event( 'other' );
		self::assertSame( [['a' => 1]], $this->recorder->events );
	}

	public function testXmppDispatchesIncomingMessagesAndPresences(): void
	{
		$this->stream	= new XMPP( 'localhost', 5222, 'user', 'secret', 'test' );
		$this->stream->addEventHandler( 'message', 'handleEvent', $this->recorder );
		$this->stream->addEventHandler( 'presence', 'handleEvent', $this->recorder );
		$this->feed( '<message from="a@b.c/r" type="chat"><body>hello</body></message><presence from="a@b.c/r"><show>away</show></presence>' );
		self::assertCount( 2, $this->recorder->events );
		self::assertSame( 'hello', $this->recorder->events[0]['body'] ?? NULL );
		self::assertSame( 'a@b.c/r', $this->recorder->events[0]['from'] ?? NULL );
		self::assertSame( 'away', $this->recorder->events[1]['show'] ?? NULL );
	}

	protected function feed( string $stanzas ): void
	{
		$parser	= ( new ReflectionProperty( XMLStream::class, 'parser' ) )->getValue( $this->stream );
		xml_parse( $parser, self::STREAM_OPEN.$stanzas, FALSE );
	}
}

class HandlerRecorder
{
	/** @var XMLObj[] */
	public array $calls		= [];

	/** @var array<array|NULL> */
	public array $events	= [];

	public function handle( XMLObj $xml ): void
	{
		$this->calls[]	= $xml;
	}

	public function handleEvent( ?array $payload ): void
	{
		$this->events[]	= $payload;
	}
}
