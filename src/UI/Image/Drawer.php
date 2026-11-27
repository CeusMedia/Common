<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

/** @noinspection PhpComposerExtensionStubsInspection */

/**
 *	Basic Image Creation.
 *
 *	Copyright (c) 2007-2026 Christian Würker (ceusmedia.de)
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
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\UI\Image;

use GdFont;
use GdImage;
use InvalidArgumentException;

/**
 *	Basic Image Creation.
 *	@category		Library
 *	@package		CeusMedia_Common_UI_Image
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Drawer
{
	protected GdImage $image;

	protected int $type			= 0;

	/**
	 *	Constructor.
	 *	@access		public
	 *	@param		GdImage		$image      Image Resource, can be created with UI_Image_Creator
	 *	@return		void
	 */
	public function __construct( GdImage $image )
	{
		$this->setImage( $image );
	}

	public function drawBorder( int $color, int $width = 1 ): void
	{
		for( $i = 0; $i < $width; $i++ )
			$this->drawRectangle( $i, $i, imagesx( $this->image ) - $i - 1, imagesy( $this->image ) - $i - 1, $color );
	}

	public function drawLine( int $x0, int $y0, int $x1, int $y1, int $color ): bool
	{
		return imageline( $this->image, $x0, $y0, $x1, $y1, $color );
	}

	public function drawPixel( int $x, int $y, int $color ): bool
	{
		return imagesetpixel( $this->image, $x, $y, $color );
	}

	public function drawRectangle( int $x0, int $y0, int $x1, int $y1, int $color ): bool
	{
		return imagerectangle( $this->image, $x0, $y0, $x1, $y1, $color );
	}

	public function drawString( int $x, int $y, string $text, GdFont|int $size, int $color ): bool
	{
		return imagestring( $this->image, $size, $x, $y, $text, $color );
	}

	public function fill( int $color ): bool
	{
		return imagefilledrectangle( $this->image, 0, 0, imagesx( $this->image ) - 1, imagesy( $this->image ) - 1, $color );
	}

	public function fillRectangle( int $x0, int $y0, int $x1, int $y1, int $color ): bool
	{
		return imagefilledrectangle( $this->image, $x0, $y0, $x1, $y1, $color );
	}

	/**
	 *	Allocates a color for the image.
	 *	@access		public
	 *	@param		int			$red		Red channel value (0-255)
	 *	@param		int			$green		Green channel value (0-255)
	 *	@param		int			$blue		Blue channel value (0-255)
	 *	@param		int			$alpha		Alpha channel value (0-127)
	 *	@return		int|NULL	Color identifier or NULL if color could not be allocated
	 *	@throws		InvalidArgumentException if a channel value is out of range
	 */
	public function getColor( int $red, int $green, int $blue, int $alpha = 0 ): ?int
	{
		if( $red < 0 || $red > 255 || $green < 0 || $green > 255 || $blue < 0 || $blue > 255 )
			throw new InvalidArgumentException( 'Color channel values must be between 0 and 255' );
		if( $alpha < 0 || $alpha > 127 )
			throw new InvalidArgumentException( 'Alpha value must be between 0 and 127' );
		$color = imagecolorallocatealpha( $this->image, $red, $green, $blue, $alpha );
		//  0 is a valid color (first color of palette images)
		return FALSE === $color ? NULL : $color;
	}

	public function getImage(): GdImage
	{
		return $this->image;
	}

/*	public function isSet()
	{
		return isset( $this->image );
	}
*/
	/**
	 *	Sets Image Handler.
	 *	@access		public
	 *	@param		GdImage			$image      Image Handler
	 *	@return		self
	 */
	public function setImage( GdImage $image ): self
	{
		$this->image = $image;
		return $this;
	}

	public function show( int $quality = 100 ): void
	{
		Printer::showImage( $this->image, $this->type, $quality );
		die;
	}
}
