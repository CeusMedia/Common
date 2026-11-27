<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\CLI;

use CeusMedia\Common\CLI\Application;
use CeusMedia\Common\CLI\ArgumentParser;
use CeusMedia\CommonTest\BaseCase;

/**
 *	TestUnit of CLI\Application.
 *	@package		Tests.CLI
 */
class ApplicationTest extends BaseCase
{
	protected array $argv	= [];

	public function setUp(): void
	{
		global $argv;
		$this->argv	= $argv ?? [];
	}

	public function tearDown(): void
	{
		global $argv;
		$argv	= $this->argv;
	}

	public function testConstructParsesCallWithoutDeprecation(): void
	{
		global $argv;
		$argv	= ['script.php', 'build', 'all', 'o=val1', 'opt2=val2'];
		$application	= NULL;
		$deprecations	= ArgumentParserTest::catchDeprecations( static function() use ( &$application ): void {
			$application	= new ApplicationTestInstance( ['o' => 'opt1'] );
		} );
		self::assertSame( [], $deprecations );
		self::assertInstanceOf( ApplicationTestInstance::class, $application );
		$arguments	= $application->getArguments();
		self::assertSame( 'script.php', $arguments->get( 'script' ) );
		self::assertSame( ['build', 'all'], $arguments->get( 'commands' ) );
		self::assertSame( ['opt1' => 'val1', 'opt2' => 'val2'], $arguments->get( 'parameters' ) );
		self::assertSame( getcwd(), $arguments->get( 'path' ) );
	}
}

class ApplicationTestInstance extends Application
{
	public function getArguments(): ArgumentParser
	{
		return $this->arguments;
	}

	#[\Override]
	protected function main(): void
	{
	}
}
