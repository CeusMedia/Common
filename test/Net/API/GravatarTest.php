<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\Net\API;

use CeusMedia\Common\Net\API\Gravatar;
use CeusMedia\CommonTest\BaseCase;

/**
 *	TestUnit of Net\API\Gravatar (without network access).
 *	@package		Tests.Net.API
 */
class GravatarTest extends BaseCase
{
	public function testGetUrlUsesHashOfNormalizedEmail(): void
	{
		$gravatar	= new Gravatar();
		$hash		= md5( 'user@example.org' );
		self::assertStringContainsString( '/'.$hash.'?', $gravatar->getUrl( '  User@Example.ORG ' ) );
	}

	public function testGetUrlIsNotEscapedButRenderedImageIs(): void
	{
		$gravatar	= new Gravatar( 40, 'pg', 'identicon' );
		self::assertStringEndsWith( '?s=40&d=identicon&r=pg', $gravatar->getUrl( 'user@example.org' ) );
		$html		= $gravatar->renderImage( 'user@example.org' );
		self::assertStringContainsString( '?s=40&amp;d=identicon&amp;r=pg"', $html );
		self::assertStringNotContainsString( '&amp;amp;', $html );
	}
}
