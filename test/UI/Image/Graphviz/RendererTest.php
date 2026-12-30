<?php
/** @noinspection PhpMultipleClassDeclarationsInspection */

declare( strict_types = 1 );

namespace CeusMedia\CommonTest\UI\Image\Graphviz;

use CeusMedia\Common\UI\Image\Graphviz\Renderer;
use CeusMedia\CommonTest\BaseCase;
use OutOfBoundsException;
use ReflectionClass;

/**
 *	TestUnit of UI\Image\Graphviz\Renderer.
 *	@package		Tests.UI.Image.Graphviz
 */
class RendererTest extends BaseCase
{
	public function testSaveAsImageInvalidTypeException(): void
	{
		//  Graphviz does not need to be installed, since the type is checked before using it
		$reflection	= new ReflectionClass( Renderer::class );
		$renderer	= $reflection->newInstanceWithoutConstructor();
		$reflection->getProperty( 'gvInstalled' )->setValue( $renderer, TRUE );
		$this->expectException( OutOfBoundsException::class );
		$renderer->saveAsImage( 'unused.png', 'png; id' );
	}
}
