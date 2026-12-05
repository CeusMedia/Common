<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\Net\S3;

use CeusMedia\Common\Net\S3\Connection;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ConnectionTest extends TestCase
{
	public function testConstructorNormalizesEndpointAndExposesConnectionSettings(): void
	{
		$connection = new Connection( 'https://s3.example.test/', 'bucket', 'access', 'secret', 'eu-west-1' );

		self::assertSame( 'https://s3.example.test', $connection->getEndpoint() );
		self::assertSame( 'bucket', $connection->getBucket() );
		self::assertSame( 'eu-west-1', $connection->getRegion() );
	}

	public function testConstructorRejectsNonHttpsEndpoint(): void
	{
		$this->expectException( InvalidArgumentException::class );
		new Connection( 'http://s3.example.test', 'bucket', 'access', 'secret' );
	}

	public function testRequestRejectsEmptyHttpMethod(): void
	{
		$connection = new Connection( 'https://s3.example.test', 'bucket', 'access', 'secret' );

		$this->expectException( InvalidArgumentException::class );
		$connection->request( '', '' );
	}

	public function testCanonicalQueryEncodesAndSortsParameters(): void
	{
		$connection = new class( 'https://s3.example.test', 'bucket', 'access', 'secret' ) extends Connection {
			public function exposeCanonicalQuery( array $query ): string
			{
				return $this->canonicalQuery( $query );
			}
		};

		self::assertSame( 'a=%26&z=space%20here', $connection->exposeCanonicalQuery( ['z' => 'space here', 'a' => '&'] ) );
	}
}