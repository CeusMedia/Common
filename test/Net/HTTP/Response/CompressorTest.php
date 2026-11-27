<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\Net\HTTP\Response;

use CeusMedia\Common\Net\HTTP\Response;
use CeusMedia\Common\Net\HTTP\Response\Compressor;
use CeusMedia\CommonTest\BaseCase;

/**
 *	TestUnit of Net\HTTP\Response\Compressor.
 *	@package		Tests.Net.HTTP.Response
 */
class CompressorTest extends BaseCase
{
	public function testCompressResponseKeepsOriginal(): void
	{
		if( !function_exists( 'gzencode' ) )
			$this->markTestSkipped( 'Extension zlib is missing' );
		$body		= str_repeat( 'abc', 100 );
		$response	= new Response();
		$response->setBody( $body );

		$compressed	= Compressor::compressResponse( $response, 'gzip' );

		self::assertNotSame( $response, $compressed );
		self::assertSame( $body, gzdecode( (string) $compressed->getBody() ) );
		self::assertTrue( $compressed->headers->hasField( 'Content-Encoding' ) );
		self::assertSame( $body, $response->getBody() );
		self::assertFalse( $response->headers->hasField( 'Content-Encoding' ) );
		self::assertSame( '300', (string) $response->headers->getFieldsByName( 'Content-Length', TRUE )?->getValue() );
	}
}
