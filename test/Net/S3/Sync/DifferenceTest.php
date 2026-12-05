<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\Net\S3\Sync;

use CeusMedia\Common\Net\S3\Sync\Difference;
use PHPUnit\Framework\TestCase;

class DifferenceTest extends TestCase
{
	public function testHasReturnsFalseWhenThereAreNoChanges(): void
	{
		self::assertFalse( (new Difference( [], [], [] ))->has() );
	}

	public function testHasReturnsTrueWhenAnyChangeExists(): void
	{
		self::assertTrue( (new Difference( ['add.txt'], [], [] ))->has() );
		self::assertTrue( (new Difference( [], ['remove.txt'], [] ))->has() );
		self::assertTrue( (new Difference( [], [], ['update.txt'] ))->has() );
	}
}