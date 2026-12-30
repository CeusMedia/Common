<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\Net\S3;

use CeusMedia\Common\Net\S3\Client;
use CeusMedia\Common\Net\S3\Connection;
use CeusMedia\Common\Net\S3\Item;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ClientTest extends TestCase
{
	public function testObjectOperationsUseTheConfiguredPrefix(): void
	{
		$connection = new FakeConnection( ['', 'file contents'] );
		$client = new Client( $connection, 'documents//' );

		$client->delete( 'remove.txt' );
		self::assertSame( 'file contents', $client->get( 'read.txt' ) );
		$client->put( 'write.txt', 'payload', 'text/plain' );

		self::assertSame( [
			['method' => 'DELETE', 'key' => 'documents/remove.txt', 'body' => NULL, 'headers' => [], 'query' => []],
			['method' => 'GET', 'key' => 'documents/read.txt', 'body' => NULL, 'headers' => [], 'query' => []],
			['method' => 'PUT', 'key' => 'documents/write.txt', 'body' => 'payload', 'headers' => ['Content-Type' => 'text/plain'], 'query' => []],
		], $connection->requests );
	}

	public function testExistsReturnsFalseOnlyForNotFound(): void
	{
		$connection = new FakeConnection( [new RuntimeException( 'Not found', 404 ), ''] );
		$client = new Client( $connection );

		self::assertFalse( $client->exists( 'missing.txt' ) );
		self::assertTrue( $client->exists( 'present.txt' ) );
	}

	public function testExistsPropagatesOtherRequestErrors(): void
	{
		$client = new Client( new FakeConnection( [new RuntimeException( 'Forbidden', 403 )] ) );

		$this->expectException( RuntimeException::class );
		$client->exists( 'private.txt' );
	}

	public function testListParsesItemsRelativeToThePrefix(): void
	{
		$xml = <<<'XML'
<ListBucketResult><IsTruncated>false</IsTruncated><Contents><Key>documents/file.txt</Key><Size>12</Size><LastModified>2026-12-01T10:00:00Z</LastModified><ETag>"abc123"</ETag></Contents><Contents><Key>documents/folder/</Key><Size>0</Size><LastModified>2026-12-01T10:00:00Z</LastModified><ETag>"folder"</ETag></Contents></ListBucketResult>
XML;
		$connection = new FakeConnection( [$xml] );
		$items = (new Client( $connection, 'documents' ))->list();

		self::assertSame( ['file.txt', 'folder/'], array_keys( $items ) );
		self::assertInstanceOf( Item::class, $items['file.txt'] );
		self::assertSame( Item::TYPE_FILE, $items['file.txt']->type );
		self::assertSame( 12, $items['file.txt']->size );
		self::assertSame( 'abc123', $items['file.txt']->etag );
		self::assertTrue( $items['folder/']->isFolder() );
		self::assertSame( 'documents/', $connection->requests[0]['query']['prefix'] );
	}

	public function testListRequestsAllTruncatedPages(): void
	{
		$firstPage = '<ListBucketResult><IsTruncated>true</IsTruncated><NextContinuationToken>next-token</NextContinuationToken></ListBucketResult>';
		$lastPage = '<ListBucketResult><IsTruncated>false</IsTruncated></ListBucketResult>';
		$connection = new FakeConnection( [$firstPage, $lastPage] );

		self::assertSame( [], (new Client( $connection ))->list() );
		self::assertCount( 2, $connection->requests );
		self::assertSame( 'next-token', $connection->requests[1]['query']['continuation-token'] );
	}

	public function testListRemovesAUnicodePrefix(): void
	{
		$xml = '<ListBucketResult><IsTruncated>false</IsTruncated><Contents><Key>fólder/é.txt</Key><Size>1</Size><LastModified>2026-12-01T10:00:00Z</LastModified><ETag>etag</ETag></Contents></ListBucketResult>';
		$items = (new Client( new FakeConnection( [$xml] ), 'fólder' ))->list();

		self::assertSame( ['é.txt'], array_keys( $items ) );
	}

	public function testListRejectsInvalidXml(): void
	{
		$client = new Client( new FakeConnection( ['<Invalid/>'] ) );

		$this->expectException( RuntimeException::class );
		$client->list();
	}

	public function testListRejectsTruncatedResponseWithoutNextToken(): void
	{
		$client = new Client( new FakeConnection( ['<ListBucketResult><IsTruncated>true</IsTruncated></ListBucketResult>'] ) );

		$this->expectException( RuntimeException::class );
		$client->list();
	}

	public function testIsNestedWith(): void
	{
		$create	= static fn( string $prefix, string $bucket = 'bucket', string $endpoint = 'https://s3.example.test' ) =>
			new Client( new Connection( $endpoint, $bucket, 'key', 'secret' ), $prefix );

		self::assertTrue( $create( 'a' )->isNestedWith( $create( '' ) ) );
		self::assertTrue( $create( '' )->isNestedWith( $create( 'a' ) ) );
		self::assertTrue( $create( 'a/b' )->isNestedWith( $create( 'a', endpoint: 'https://S3.example.test/' ) ) );
		self::assertFalse( $create( 'a' )->isNestedWith( $create( 'a' ) ) );
		self::assertFalse( $create( 'a' )->isNestedWith( $create( 'ab' ) ) );
		self::assertFalse( $create( 'a' )->isNestedWith( $create( '', 'other' ) ) );
		self::assertFalse( $create( 'a' )->isNestedWith( $create( '', endpoint: 'https://s3.example.org' ) ) );
	}
}
