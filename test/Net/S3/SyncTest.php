<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\Net\S3;

use CeusMedia\Common\FS\File;
use CeusMedia\Common\FS\Folder;
use CeusMedia\Common\Net\S3\Client;
use CeusMedia\Common\Net\S3\Sync;
use CeusMedia\Common\Net\S3\Sync\Difference;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class SyncTest extends TestCase
{
	private string $root;

	protected function setUp(): void
	{
		$this->root = sys_get_temp_dir().'/CeusMediaCommonS3Test'.getmypid().bin2hex( random_bytes( 4 ) );
		mkdir( $this->root.'/source', 0777, TRUE );
		mkdir( $this->root.'/target', 0777, TRUE );
	}

	protected function tearDown(): void
	{
		$this->removeDirectory( $this->root );
	}

	public function testSyncReconcilesFolderPathsAndFiles(): void
	{
		file_put_contents( $this->root.'/source/new.txt', 'new content' );
		file_put_contents( $this->root.'/source/123', 'numeric key' );
		file_put_contents( $this->root.'/source/changed.txt', 'new version' );
		file_put_contents( $this->root.'/target/changed.txt', 'old version' );
		file_put_contents( $this->root.'/target/deleted.txt', 'remove me' );
		touch( $this->root.'/source/changed.txt', 200 );
		touch( $this->root.'/target/changed.txt', 100 );

		$difference = (new Sync())
			->setSource( $this->root.'/source' )
			->setTarget( $this->root.'/target' )
			->sync();

		self::assertSame( ['123', 'new.txt'], $difference->add );
		self::assertSame( ['deleted.txt'], $difference->remove );
		self::assertSame( ['changed.txt'], $difference->update );
		self::assertSame( 'new content', file_get_contents( $this->root.'/target/new.txt' ) );
		self::assertSame( 'numeric key', file_get_contents( $this->root.'/target/123' ) );
		self::assertSame( 'new version', file_get_contents( $this->root.'/target/changed.txt' ) );
		self::assertFileDoesNotExist( $this->root.'/target/deleted.txt' );
	}

	public function testUpdateToS3PreservesTheLocalMimeType(): void
	{
		$filePath = $this->root.'/source/changed.txt';
		file_put_contents( $filePath, 'updated content' );
		$connection = new FakeConnection();
		$sync = (new Sync())
			->setSource( new Folder( $this->root.'/source' ) )
			->setTarget( new Client( $connection ) );

		$sync->realizeDifference( new Difference( [], [], ['changed.txt'] ) );

		self::assertSame( 'PUT', $connection->requests[0]['method'] );
		self::assertSame( (new File( $filePath ))->getMimeType(), $connection->requests[0]['headers']['Content-Type'] );
	}

	public function testLocalTargetRejectsTraversalKeys(): void
	{
		$sync = (new Sync())
			->setSource( new Client( new FakeConnection( ['unsafe content'] ) ) )
			->setTarget( new Folder( $this->root.'/target' ) );

		$this->expectException( InvalidArgumentException::class );
		$sync->realizeDifference( new Difference( ['../outside.txt'], [], [] ) );
	}

	public function testLocalTargetRejectsKeysThroughSymbolicLinks(): void
	{
		mkdir( $this->root.'/outside' );
		symlink( $this->root.'/outside', $this->root.'/target/linked' );
		$sync = (new Sync())
			->setSource( new Client( new FakeConnection( ['unsafe content'] ) ) )
			->setTarget( new Folder( $this->root.'/target' ) );

		$this->expectException( InvalidArgumentException::class );
		$sync->realizeDifference( new Difference( ['linked/escape.txt'], [], [] ) );
	}

	public function testS3ListingRejectsInvalidModificationTimestamps(): void
	{
		$invalidTimestamp = '<ListBucketResult><IsTruncated>false</IsTruncated><Contents><Key>file.txt</Key><Size>1</Size><LastModified>not-a-date</LastModified><ETag>etag</ETag></Contents></ListBucketResult>';
		$emptyListing = '<ListBucketResult><IsTruncated>false</IsTruncated></ListBucketResult>';
		$sync = (new Sync())
			->setSource( new Client( new FakeConnection( [$invalidTimestamp] ) ) )
			->setTarget( new Client( new FakeConnection( [$emptyListing] ) ) );

		$this->expectException( RuntimeException::class );
		$sync->getDifference();
	}

	public function testSyncToS3KeepsObjectsOfLocalSubfolders(): void
	{
		mkdir( $this->root.'/source/sub/deep', 0777, TRUE );
		file_put_contents( $this->root.'/source/sub/kept.txt', 'kept' );
		file_put_contents( $this->root.'/source/sub/deep/new.txt', 'new' );
		$connection	= new FakeConnection( [$this->createListing( ['sub/kept.txt', 'sub/gone.txt'] )] );

		$difference	= (new Sync())
			->setSource( $this->root.'/source' )
			->setTarget( new Client( $connection ) )
			->sync();

		self::assertSame( ['sub/deep/new.txt'], $difference->add );
		self::assertSame( ['sub/gone.txt'], $difference->remove );
		self::assertSame( [], $difference->update );
		$requests	= array_map( static fn( array $request ) => $request['method'].' '.$request['key'], $connection->requests );
		self::assertSame( ['GET ', 'PUT sub/deep/new.txt', 'DELETE sub/gone.txt'], $requests );
	}

	public function testSyncFromS3CreatesLocalSubfolders(): void
	{
		$listing	= $this->createListing( ['sub/deep/a.txt', 'sub/deep/b.txt'] );
		$sync		= (new Sync())
			->setSource( new Client( new FakeConnection( [$listing, 'content a', 'content b', $listing] ) ) )
			->setTarget( $this->root.'/target' );

		$sync->sync();
		self::assertSame( 'content a', file_get_contents( $this->root.'/target/sub/deep/a.txt' ) );
		self::assertSame( 'content b', file_get_contents( $this->root.'/target/sub/deep/b.txt' ) );

		touch( $this->root.'/target/sub/deep/a.txt', 2000000000 );
		touch( $this->root.'/target/sub/deep/b.txt', 2000000000 );
		self::assertFalse( $sync->getDifference()->has() );
	}

	public function testLinkedFolderInSourceIsRefusedBeforeChangingTarget(): void
	{
		mkdir( $this->root.'/outside' );
		symlink( $this->root.'/outside', $this->root.'/source/linked' );
		$connection	= new FakeConnection( [$this->createListing( ['linked/a.txt'] )] );
		$sync		= (new Sync())->setSource( $this->root.'/source' )->setTarget( new Client( $connection ) );

		try{
			$sync->sync();
			self::fail( 'No exception has been thrown' );
		}
		catch( RuntimeException $e ){
			self::assertStringContainsString( 'Linked folders', $e->getMessage() );
		}
		self::assertSame( [], $connection->requests );
	}

	public function testLinkedFolderInTargetIsNotTouched(): void
	{
		mkdir( $this->root.'/outside' );
		file_put_contents( $this->root.'/outside/a.txt', 'untouched' );
		symlink( $this->root.'/outside', $this->root.'/target/linked' );

		$difference	= (new Sync())->setSource( $this->root.'/source' )->setTarget( $this->root.'/target' )->sync();

		self::assertFalse( $difference->has() );
		self::assertFileExists( $this->root.'/outside/a.txt' );
	}

	public function testNestedFoldersAreRefused(): void
	{
		mkdir( $this->root.'/source/sub' );
		foreach( [['/source', '/source/sub'], ['/source/sub', '/source']] as [$source, $target] ){
			try{
				(new Sync())->setSource( $this->root.$source )->setTarget( $this->root.$target )->sync();
				self::fail( 'No exception has been thrown' );
			}
			catch( InvalidArgumentException $e ){
				self::assertStringContainsString( 'within each other', $e->getMessage() );
			}
		}
	}

	public function testNestedPrefixesAreRefusedBeforeAnyRequest(): void
	{
		foreach( [['a', ''], ['', 'a'], ['a/b', 'a']] as [$source, $target] ){
			$connection	= new FakeConnection();
			try{
				(new Sync())->setSource( new Client( $connection, $source ) )->setTarget( new Client( $connection, $target ) )->sync();
				self::fail( 'No exception has been thrown' );
			}
			catch( InvalidArgumentException $e ){
				self::assertStringContainsString( 'within each other', $e->getMessage() );
			}
			self::assertSame( [], $connection->requests );
		}
	}

	private function createListing( array $keys ): string
	{
		$contents	= '';
		foreach( $keys as $key )
			$contents	.= '<Contents><Key>'.$key.'</Key><Size>1</Size><LastModified>2030-01-01T00:00:00Z</LastModified><ETag>etag</ETag></Contents>';
		return '<ListBucketResult><IsTruncated>false</IsTruncated>'.$contents.'</ListBucketResult>';
	}

	private function removeDirectory( string $path ): void
	{
		if( !is_dir( $path ) )
			return;
		foreach( array_diff( scandir( $path ) ?: [], ['.', '..'] ) as $entry ){
			$entryPath = $path.'/'.$entry;
			if( is_dir( $entryPath ) && !is_link( $entryPath ) )
				$this->removeDirectory( $entryPath );
			else
				unlink( $entryPath );
		}
		rmdir( $path );
	}
}