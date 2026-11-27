<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpUnhandledExceptionInspection */
/** @noinspection PhpDocMissingThrowsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of CLI_ArgumentParser.
 *	@package		Tests.CLI
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\CLI;

use CeusMedia\Common\CLI\ArgumentParser;
use CeusMedia\CommonTest\BaseCase;
use PhpParser\Node\Arg;

/**
 *	TestUnit of CLI_ArgumentParser.
 *	@package		Tests.CLI
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class ArgumentParserTest extends BaseCase
{
	public function testParse1(): void
	{
		list( $arguments, $parameters ) = ArgumentParser::parse( 'a bc def opt1=val1 opt2=val2' );
		self::assertEquals( ['a', 'bc', 'def'], $arguments );
		self::assertEquals( ['opt1' => 'val1', 'opt2' => 'val2'], $parameters );
	}

	public function testParse2(): void
	{
		ArgumentParser::$delimiterAssign	= ':';
		list( $arguments, $parameters ) = ArgumentParser::parse( 'a bc def opt1:val1 opt2:val2' );
		ArgumentParser::$delimiterAssign	= '=';
		self::assertEquals( ['a', 'bc', 'def'], $arguments );
		self::assertEquals( ['opt1' => 'val1', 'opt2' => 'val2'], $parameters );
	}

	public function testParseFromCurrentCall(): void
	{
		global $argv;
		$argv = ['a', 'bc', 'def', 'opt1=val1', 'opt2=val2'];
		list( $arguments, $parameters ) = ArgumentParser::parseFromCurrentCall();
		self::assertEquals( ['bc', 'def'], $arguments );
		self::assertEquals( ['opt1' => 'val1', 'opt2' => 'val2'], $parameters );
	}

	public function testParse_withShortcut1(): void
	{
		ArgumentParser::$delimiterAssign	= ':';
		list( $arguments, $parameters ) = ArgumentParser::parse( 'a bc def o:val1 opt2:val2', ['o' => 'opt1'] );
		ArgumentParser::$delimiterAssign	= '=';
		self::assertEquals( ['a', 'bc', 'def'], $arguments );
		self::assertEquals( ['opt1' => 'val1', 'opt2' => 'val2'], $parameters );
	}

	public function testParseArguments1(): void
	{
		$parser	= new ArgumentParser();
		global $argv;
		$argv = ['a', 'bc', 'def', 'opt1=val1', 'opt2=val2'];
		self::assertSame( ['Method CeusMedia\\Common\\CLI\\ArgumentParser::parseArguments() is deprecated, use ::parse() or ::parseFromCurrentCall() instead'], self::catchDeprecations( static fn() => $parser->parseArguments() ) );
		self::assertEquals( ['bc', 'def'], $parser->get( 'commands' ) );
		self::assertEquals( ['opt1' => 'val1', 'opt2' => 'val2'], $parser->get( 'parameters' ) );
	}

	public function testParseArguments_withShortcut1(): void
	{
		$parser	= new ArgumentParser();
		$parser->addShortCut( 'o', 'opt1');
		global $argv;
		$argv = ['a', 'bc', 'def', 'o=val1', 'opt2=val2'];
		self::assertSame( ['Method CeusMedia\\Common\\CLI\\ArgumentParser::parseArguments() is deprecated, use ::parse() or ::parseFromCurrentCall() instead'], self::catchDeprecations( static fn() => $parser->parseArguments() ) );
		self::assertEquals( ['bc', 'def'], $parser->get( 'commands' ) );
		self::assertEquals( ['opt1' => 'val1', 'opt2' => 'val2'], $parser->get( 'parameters' ) );
	}

	/**
	 *	Calls a function and returns the messages of deprecations triggered by it.
	 *	@param		callable		$function
	 *	@return		string[]
	 */
	public static function catchDeprecations( callable $function ): array
	{
		$messages	= [];
		set_error_handler( static function( int $level, string $message ) use ( &$messages ): bool {
			$messages[]	= $message;
			return TRUE;
		}, E_DEPRECATED | E_USER_DEPRECATED );
		try{
			$function();
		}
		finally{
			restore_error_handler();
		}
		return $messages;
	}
}
