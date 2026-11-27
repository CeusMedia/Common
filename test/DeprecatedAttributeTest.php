<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest;

use CeusMedia\Common\CLI\ArgumentParser;
use CeusMedia\Common\Loader;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

/**
 *	Ensures that deprecated methods are marked by attribute #[\Deprecated], so PHP reports their usage.
 *	@package		Tests
 */
class DeprecatedAttributeTest extends BaseCase
{
	/**
	 *	@return		array<string,array{class-string,string}>
	 */
	public static function provideDeprecatedMethods(): array
	{
		return [
			'Loader::registerNew'				=> [Loader::class, 'registerNew'],
			'Loader::registerAutoloader'		=> [Loader::class, 'registerAutoloader'],
			'Loader::unregisterAutoloader'		=> [Loader::class, 'unregisterAutoloader'],
			'ArgumentParser::parseArguments'	=> [ArgumentParser::class, 'parseArguments'],
		];
	}

	#[DataProvider( 'provideDeprecatedMethods' )]
	public function testMethodIsMarkedDeprecated( string $class, string $method ): void
	{
		self::assertTrue( ( new ReflectionMethod( $class, $method ) )->isDeprecated() );
	}
}
