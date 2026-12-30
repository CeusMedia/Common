<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\FS\File\CSS;

use CeusMedia\Common\FS\File\CSS\Relocator;
use CeusMedia\CommonTest\BaseCase;

/**
 *	TestUnit of FS\File\CSS\Relocator.
 *	@package		Tests.FS.File.CSS
 */
class RelocatorTest extends BaseCase
{
	public function testPrepend(): void
	{
		$css		= "a { background: url( img/a.png ) } @import 'b.css'; b { background: url(\"/abs.png\") } c { background: url(data:image/png;base64,xx) }";
		$expected	= "a { background: url(/theme/img/a.png) } @import '/theme/b.css'; b { background: url(\"/abs.png\") } c { background: url(data:image/png;base64,xx) }";
		self::assertSame( $expected, Relocator::prepend( $css, '/theme/' ) );
	}

	public function testPrependRemovesDots(): void
	{
		self::assertSame( 'a { background: url(/img/a.png) }', Relocator::prepend( 'a { background: url(../img/a.png) }', '/theme/' ) );
		self::assertSame( 'a { background: url(https://cdn.example.org/img/a.png) }', Relocator::prepend( 'a { background: url(../img/a.png) }', 'https://cdn.example.org/theme/' ) );
	}

	public function testRewrite(): void
	{
		$docRoot	= sys_get_temp_dir().'/RelocatorTest';
		$css		= "a { background: url('../img/a.png') } @import \"sub/b.css\";";
		$expected	= "a { background: url('/img/a.png') } @import \"/css/sub/b.css\";";
		self::assertSame( $expected, Relocator::rewrite( $css, $docRoot.'/css', $docRoot ) );
	}

	public function testRemoveDots(): void
	{
		self::assertSame( '/a/c/d.png', Relocator::removeDots( '/a/./b/../c/d.png' ) );
	}

	public function testRewriteRelative(): void
	{
		self::assertSame( '/img/hello.gif', Relocator::rewriteRelative( '../img/hello.gif', '/home/user/www/css', '/home/user/www' ) );
		self::assertSame( '/static/theme/hello.gif', Relocator::rewriteRelative( 'hello.gif', '/var/staticFiles/theme', '/home/user/www', ['/home/user/www/static' => '/var/staticFiles'] ) );
	}

	public function testSubclassCanOverrideMethodsUsedByCallbacks(): void
	{
		self::assertSame( 'a { background: url(/THEME/IMG/A.PNG) }', UppercaseRelocator::prepend( 'a { background: url(img/a.png) }', '/theme/' ) );
	}

	public function testPrependKeepsFragmentsAndEmptyUrls(): void
	{
		$css	= "a { filter: url(#blur); background: url('') } b { background: url(img/a.png) }";
		self::assertSame( "a { filter: url(#blur); background: url('') } b { background: url(sub/img/a.png) }", Relocator::prepend( $css, 'sub/' ) );
	}
}

class UppercaseRelocator extends Relocator
{
	#[\Override]
	public static function removeDots( string $uri ): string
	{
		return strtoupper( parent::removeDots( $uri ) );
	}
}
