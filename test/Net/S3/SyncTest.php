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