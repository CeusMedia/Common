<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\Alg\JS;

use CeusMedia\Common\Alg\JS\Minifier;
use CeusMedia\Common\Alg\JS\MinifierException;
use CeusMedia\CommonTest\BaseCase;

/**
 *	TestUnit of Alg\JS\Minifier.
 *	@package		Tests.Alg.JS
 */
class MinifierTest extends BaseCase
{
	public function testMinify(): void
	{
		//  JSMin starts output with a line break
		self::assertSame( "\nvar a=1;var b=/[a-z]/;", Minifier::minify( "var  a = 1 ;  // x\nvar b=/[a-z]/;" ) );
	}

	public function testMinifyUnterminatedStringThrowsException(): void
	{
		//  reaches end of input within the string, which called ord( '' ) before (deprecated in PHP 8.5)
		$this->expectException( MinifierException::class );
		Minifier::minify( 'var a = "abc' );
	}
}
