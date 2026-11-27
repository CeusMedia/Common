<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

/** @noinspection PhpComposerExtensionStubsInspection */

/**
 *	...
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
 *	@todo			Code Doc
 */

namespace CeusMedia\Common\UI\Image;

use GdImage;
use InvalidArgumentException;
use RuntimeException;

/**
 *	...
 *	@category		Library
 *	@package		CeusMedia_Common_UI_Image
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 *	@todo			Code Doc
 */
class Creator
{
	protected int $height				= -1;
	protected GdImage|null $resource	= NULL;
	protected ?int $type				= NULL;
	protected int $width				= -1;
    protected ?string $extension		= NULL;

	/**
	 *	Creates a new true color image filled with a background color.
	 *	@access		public
	 *	@param		int			$width				Width of image (at least 1)
	 *	@param		int			$height				Height of image (at least 1)
	 *	@param		int			$backgroundRed		Red channel of background color (0-255)
	 *	@param		int			$backgroundGreen	Green channel of background color (0-255)
	 *	@param		int			$backgroundBlue		Blue channel of background color (0-255)
	 *	@param		int			$alpha				Alpha channel of background color (0-127)
	 *	@return		void
	 *	@throws		InvalidArgumentException if a dimension or color value is out of range
	 *	@throws		RuntimeException if background color could not be allocated
	 */
	public function create( int $width, int $height, int $backgroundRed = 255, int $backgroundGreen = 255, int $backgroundBlue = 255, int $alpha = 0 ): void
	{
		if( $width < 1 || $height < 1 )
			throw new InvalidArgumentException( 'Width and height must be at least 1' );
		if( $backgroundRed < 0 || $backgroundRed > 255 || $backgroundGreen < 0 || $backgroundGreen > 255 || $backgroundBlue < 0 || $backgroundBlue > 255 )
			throw new InvalidArgumentException( 'Color channel values must be between 0 and 255' );
		if( $alpha < 0 || $alpha > 127 )
			throw new InvalidArgumentException( 'Alpha value must be between 0 and 127' );
		$this->resource	= imagecreatetruecolor( $width, $height );
		$this->width	= $width;
		$this->height	= $height;
		$backColor		= imagecolorallocatealpha( $this->resource, $backgroundRed, $backgroundGreen, $backgroundBlue, $alpha );
		if( FALSE === $backColor )
			throw new RuntimeException( 'Allocating background color failed' );
		imagefilledrectangle( $this->resource, 0, 0, $width - 1, $height - 1, $backColor );
	}

	public function getExtension(): ?string
	{
		return $this->extension;
	}

	public function getHeight(): int
	{
		return $this->height;
	}

	public function getResource(): ?GdImage
	{
		return $this->resource;
	}

	/**
	 *	Returns image resource or throws an exception if no image has been created or loaded, yet.
	 *	@access		public
	 *	@return		GdImage
	 *	@throws		RuntimeException	if no image resource is set
	 */
	public function requireResource(): GdImage
	{
		if( NULL === $this->resource )
			throw new RuntimeException( 'No image resource set (neither created nor loaded)' );
		return $this->resource;
	}

	public function getType(): ?int
	{
		return $this->type;
	}

	public function getWidth(): int
	{
		return $this->width;
	}

	public function loadImage( string $fileName ): void
	{
		if( !file_exists( $fileName ) )
			throw new InvalidArgumentException( 'Image File "'.$fileName.'" is not existing.' );
		$info		= pathinfo( $fileName );
		$extension	= strtolower( $info['extension'] ?? '' );
		switch( $extension ){
			case 'png':
				$resource	= imagecreatefrompng( $fileName );
				$this->type	= IMAGETYPE_PNG;
				break;
			case 'jpe':
			case 'jpeg':
			case 'jpg':
				$resource	= imagecreatefromjpeg( $fileName );
				$this->type	= IMAGETYPE_JPEG;
				break;
			case 'gif':
				$resource	= imagecreatefromgif( $fileName );
				$this->type	= IMAGETYPE_GIF;
				break;
			default:
				throw new InvalidArgumentException( 'Image Type "'.$extension.'" is not supported.' );
		}
		if( FALSE === $resource )
			throw new RuntimeException( 'Image File "'.$fileName.'" could not be loaded.' );
		$this->resource		= $resource;
		$this->extension	= $extension;
		$this->width		= imagesx( $resource );
		$this->height		= imagesy( $resource );
	}
}
