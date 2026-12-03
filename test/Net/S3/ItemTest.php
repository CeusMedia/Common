<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\Net\S3;

use CeusMedia\Common\Net\S3\Item;
use PHPUnit\Framework\TestCase;

class ItemTest extends TestCase
{
	public function testCreateFileSetsObjectMetadata(): void
	{
		$item = Item::createFile( 'file.txt', 12, '2026-12-01T10:00:00Z', 'etag' );

		self::assertSame( Item::TYPE_FILE, $item->type );
		self::assertSame( 'file.txt', $item->key );
		self::assertSame( 12, $item->size );
		self::assertSame( '2026-12-01T10:00:00Z', $item->lastModified );
		self::assertSame( 'etag', $item->etag );
		self::assertFalse( $item->isFolder() );
	}

	public function testCreateFolderIdentifiesFolderItems(): void
	{
		$item = Item::createFolder( 'folder/', 0, '2026-12-01T10:00:00Z', 'etag' );

		self::assertSame( Item::TYPE_FOLDER, $item->type );
		self::assertTrue( $item->isFolder() );
	}
}