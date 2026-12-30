<?php
/** @noinspection PhpMultipleClassDeclarationsInspection */

declare( strict_types = 1 );

namespace CeusMedia\CommonTest\FS\Folder;

use CeusMedia\Common\FS\Folder\SyntaxChecker;
use CeusMedia\CommonTest\BaseCase;
use CeusMedia\CommonTest\FS\TempFolderTrait;

/**
 *	TestUnit of FS\Folder\SyntaxChecker.
 *	@package		Tests.FS.Folder
 */
class SyntaxCheckerTest extends BaseCase
{
	use TempFolderTrait;

	public function setUp(): void
	{
		$this->createTempFolder();
	}

	public function tearDown(): void
	{
		$this->removeTempFolder();
	}

	public function testCheckFolder(): void
	{
		file_put_contents( $this->tempPath.'valid.php', '<?php echo 1;' );
		file_put_contents( $this->tempPath.'invalid.php', '<?php echo (;' );
		file_put_contents( $this->tempPath.'note.txt', 'text' );

		$this->expectOutputString( '' );
		$result	= ( new SyntaxChecker() )->checkFolder( $this->tempPath );
		self::assertSame( 2, $result['numberFiles'] );
		self::assertSame( 1, $result['numberErrors'] );
		self::assertSame( [$this->tempPath.'invalid.php'], array_keys( $result['listErrors'] ) );
	}
}
