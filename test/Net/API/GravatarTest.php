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
}
