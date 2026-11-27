<?php /** @noinspection PhpUnused */

declare(strict_types=1);

/** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpComposerExtensionStubsInspection */

/**
 *	Histogram image generator.
 *
 *	Copyright (c) 2012-2026 Christian Würker (ceusmedia.de)
 *
 *	This program is free software: you can redistribute it and/or modify
 *	it under the terms of the GNU General Public License as published by
 *	the Free Software Foundation, either version 3 of the License, or
 *	(at your option) any later version.
 *
 *	This program is distributed in the hope that it will be useful,
 *	but WITHOUT ANY WARRANTY; without even the implied warranty of
 *	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *	GNU General Public License for more details.
 *
 *	You should have received a copy of the GNU General Public License
 *	along with this program.  If not, see <https://www.gnu.org/licenses/>.
 *
 *	@category		Library
 *	@package		CeusMedia_Common_UI_Image
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2012-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\UI\Image;

use CeusMedia\Common\UI\Image;
use Exception;
use InvalidArgumentException;
use RuntimeException;

/**
 *	Histogram image generator.
 *	@category		Library
 *	@package		CeusMedia_Common_UI_Image
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2012-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 *	@todo			Code Doc
 */
class Histogram
{
	public static function drawChannels( array $data ): Image
	{
		$image	= new Image();
		$image->create( 256, 100 );
		$drawer	= new Drawer( $image->requireResource() );
		$alpha	= $image->getColor( 255, 255, 255, 127 );
		$drawer->fill( $alpha );
		imagealphablending( $image->requireResource(), TRUE );
		$red	= $image->getColor( 255, 0, 0 );
		$green	= $image->getColor( 0, 255, 0 );
		$blue	= $image->getColor( 0, 0, 255 );
		$max	= 0;
		for( $i=0; $i<256; $i++ )
			$max	= max( $max, $data['r'][$i] + $data['g'][$i] + $data['b'][$i] );
		$max	*= 1.05;
		for( $i=0; $i<256; $i++ ){
			$x1	= $i;
			$b	= (int) floor( $data['b'][$i] / $max * 100 );
			$g	= (int) floor( $data['g'][$i] / $max * 100 );
			$r	= (int) floor( $data['r'][$i] / $max * 100 );
			if( $b !== 0 )
				$drawer->drawLine( $i, 0, $x1, $b, $blue );
			if( $g !== 0 )
				$drawer->drawLine( $i, $b, $x1, $b + $g, $green );
			if( $r !== 0 )
				$drawer->drawLine( $i, $g + $b, $x1, $r + $g + $b, $red );
		}
		$processor	= new Processing( $image );
		$processor->flip();
		return $image;
	}

	/**
	 *	@param		array		$data
	 *	@param		int			$colorR
	 *	@param		int			$colorG
	 *	@param		int			$colorB
	 *	@return		Image
	 *	@throws		InvalidArgumentException if data is empty
	 *	@throws		Exception
	 */
	public static function drawHistogram( array $data, int $colorR = 0, int $colorG = 0, int $colorB = 0 ): Image
	{
		if( [] === $data )
			throw new InvalidArgumentException( 'Histogram data must not be empty' );
		$max	= max( $data );
		if( !$max )
			throw new Exception( "Error: max 0" );
		$max	*= 1.05;
		for( $i=0; $i<256; $i++ )
			$data[$i]	= (int) round( $data[$i] / $max * 100 );
		$image	= new Image();
		$image->create( 256, 100 );
		$drawer	= new Drawer( $image->requireResource() );
		$alpha	= $image->getColor( $colorR, $colorG, $colorB, 127 );
		$drawer->fill( $alpha );
		$color	= $image->getColor( $colorR, $colorG, $colorB );
		imagealphablending( $image->requireResource(), FALSE );
		for($i=0; $i<256; $i++)
			if( $data[$i] )
				$drawer->drawLine( $i, 0, $i, $data[$i], $color );
		$processor	= new Processing( $image );
		$processor->flip();
		return $image;
	}

	/**
	 *	@param		Image		$image
	 *	@return		array
	 *	@throws		Exception
	 */
	public static function getData( Image $image ): array
	{
		$pixels		= $image->getWidth() * $image->getHeight();
		if( $pixels > 2 * 1000 * 1000 && NULL !== $image->getFileName() ){
			$tempFile	= tempnam( sys_get_temp_dir(), 'histogram' );
			if( FALSE === $tempFile )
				throw new RuntimeException( 'Temporary file could not be created.' );
			$thumb	= new ThumbnailCreator( $image->getFileName(), $tempFile, 100 );
			$thumb->thumbizeByLimit( 1000, 1000 );
			$image	= new Image( $tempFile );
			unlink( $tempFile );
		}
		$values		= array(
			'w'	=> array_fill( 0, 256, 0 ),
			'r'	=> array_fill( 0, 256, 0 ),
			'g'	=> array_fill( 0, 256, 0 ),
			'b'	=> array_fill( 0, 256, 0 ),
		);
		$resource	= $image->requireResource();
		$trueColor	= imageistruecolor( $resource );
		for( $x=0; $x<$image->getWidth(); $x++ ){
			for( $y=0; $y<$image->getHeight(); $y++ ){
				$rgb	= imagecolorat( $resource, $x, $y );
				if( !$trueColor ){
					//  palette images return color index, not RGB value
					$color	= imagecolorsforindex( $resource, (int) $rgb );
					$rgb	= ( $color['red'] << 16 ) | ( $color['green'] << 8 ) | $color['blue'];
				}
				$r		= ($rgb >> 16) & 0xFF;
				$g		= ($rgb >> 8) & 0xFF;
				$b		= $rgb & 0xFF;
				$w		= (int) round( ( $r + $g + $b ) / 3 );
				$values['w'][$w]++;
				$values['r'][$r]++;
				$values['g'][$g]++;
				$values['b'][$b]++;
			}
		}
		return $values;
	}
}
