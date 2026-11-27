<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

/** @noinspection PhpComposerExtensionStubsInspection */

/**
 *	Image resource reader and writer.
 *
 *	Copyright (c) 2010-2026 Christian Würker (ceusmedia.de)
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
 *	@package		CeusMedia_Common_UI
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2010-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\UI;

use CeusMedia\Common\UI\Image\Error as ErrorImage;
use Exception;
use GdImage;
use InvalidArgumentException;
use RuntimeException;

/**
 *	Image resource reader and writer.
 *	@category		Library
 *	@package		CeusMedia_Common_UI
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2010-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 *	@todo			Code Doc
 */
/*
 Types:
 ------
 0 - UNKNOWN	IMAGETYPE_UNKNOWN
 1 - GIF		IMAGETYPE_GIF
 2 - JPEG		IMAGETYPE_JPEG
 3 - PNG		IMAGETYPE_PNG
 4 - SWF		IMAGETYPE_SWF
 5 - PSD		IMAGETYPE_PSD
 6 - BMP		IMAGETYPE_BMP
 7 - TIFF_II	IMAGETYPE_TIFF_II
 8 - TIFF_MM	IMAGETYPE_TIFF_MM
 9 - JPC		IMAGETYPE_JPC
 9 - JPEG2000	IMAGETYPE_JPEG2000
10 - JP2		IMAGETYPE_JP2
11 - JPX		IMAGETYPE_JPX
12 - JB2		IMAGETYPE_JB2
14 - IFF		IMAGETYPE_IFF
15 - WBMP		IMAGETYPE_WBMP
16 - XBM		IMAGETYPE_XBM
17 - ICO		IMAGETYPE_ICO
*/
class Image
{
	public int $colorTransparent	= 0;

	protected ?GdImage $resource	= NULL;

	public int $type				= IMAGETYPE_PNG {
		set {
			//  only these types can be saved and displayed
			if( !in_array( $value, [IMAGETYPE_GIF, IMAGETYPE_JPEG, IMAGETYPE_PNG], TRUE ) )
				throw new InvalidArgumentException( 'Invalid type' );
			$this->type	= $value;
			if( $this->fileName ){
				$baseName	= pathinfo( $this->fileName, PATHINFO_FILENAME );
				$pathName	= pathinfo( $this->fileName, PATHINFO_DIRNAME );
				$extension	= image_type_to_extension( $value );
				$this->fileName	= $pathName.'/'.$baseName.$extension;
			}
		}
	}

	protected int $width			= 0;

	protected int $height			= 0;

	public int $quality			= 100 {
		set => max( 0, min( 100, $value ) );
	}

	protected ?string $fileName		= NULL;

	/**
	 *	Constructor.
	 *	Reads an image from file, supporting several file types, if given.
	 *	@access		public
	 *	@param		string|NULL		$fileName		Name of image file
	 *	@return		void
	 *	@throws		RuntimeException if file is not existing
	 *	@throws		RuntimeException if file is not readable
	 *	@throws		RuntimeException if file is not an image
	 *	@throws		Exception if detected image type is not supported
	 *	@throws		Exception if image type is not supported for reading
	 */
	public function __construct( ?string $fileName = NULL, bool $tolerateAnimatedGif = FALSE )
	{
		if( !is_null( $fileName ) )
			$this->load( $fileName, $tolerateAnimatedGif );
	}

	/**
	 *	Creates a new image resource.
	 *	@access		public
	 *	@param		integer		$width		Width of image
	 *	@param		integer		$height		Height of image
	 *	@param		boolean		$trueColor	Flag: create an TrueColor Image (24-bit depth and without fixed palette)
	 *	@param		integer		$alpha		Alpha channel value (0-100)
	 *	@return		void
	 *	@throws		InvalidArgumentException if width or height is lower than 1
	 *	@todo		is alpha needed ?
	 */
	public function create( int $width, int $height, bool $trueColor = TRUE, int $alpha = 0 ): void
	{
		if( $width < 1 || $height < 1 )
			throw new InvalidArgumentException( 'Width and height must be at least 1' );
		$resource	= $trueColor ? imagecreatetruecolor( $width, $height ) : imagecreate( $width, $height );
		$this->type	= $trueColor ? IMAGETYPE_PNG : IMAGETYPE_GIF;
		$this->setResource( $resource, $alpha );
	}

	/**
	 *	Print binary content to standard output.
	 *	@access		public
	 *	@param		boolean		$sendContentType		Flag: send HTTP header for image type beforehand, default: yes
	 *	@return		void
	 */
	public function display( bool $sendContentType = TRUE ): void
	{
		if( $sendContentType )
			header( 'Content-type: '.$this->getMimeType() );
		switch( $this->getType() )
		{
			case IMAGETYPE_GIF:
				imagegif( $this->requireResource() );
				break;
			case IMAGETYPE_JPEG:
				imagejpeg( $this->requireResource(), NULL, $this->quality );
				break;
			case IMAGETYPE_PNG:
				imagepng( $this->requireResource() );
				break;
			default:
				header_remove( 'Content-type' );
				new ErrorImage( 'invalid type' );
		}
	}

	/**
	 *	Allocates a color for the image resource.
	 *	@access		public
	 *	@param		integer		$red		Red channel value (0-255)
	 *	@param		integer		$green		Green channel value (0-255)
	 *	@param		integer		$blue		Blue channel value (0-255)
	 *	@param		integer		$alpha		Alpha channel value (0-127)
	 *	@return		integer		Color identifier
	 *	@throws		InvalidArgumentException if a channel value is out of range
	 *	@throws		RuntimeException if color could not be allocated
	 */
	public function getColor( int $red, int $green, int $blue, int $alpha = 0 ): int
	{
		if( $red < 0 || $red > 255 || $green < 0 || $green > 255 || $blue < 0 || $blue > 255 )
			throw new InvalidArgumentException( 'Color channel values must be between 0 and 255' );
		if( $alpha < 0 || $alpha > 127 )
			throw new InvalidArgumentException( 'Alpha value must be between 0 and 127' );
		$color	= imagecolorallocatealpha( $this->requireResource(), $red, $green, $blue, $alpha );
		if( FALSE === $color )
			throw new RuntimeException( 'Allocating color failed' );
		return $color;
	}

	/**
	 *	...
	 *	@access		public
	 *	@return		string|NULL
	 */
	public function getFileName(): ?string
	{
		return $this->fileName;
	}

	/**
	 *	Returns height.
	 *	@access		public
	 *	@return		integer
	 */
	public function getHeight(): int
	{
		return $this->height;
	}

	/**
	 *	Returns MIME type of image.
	 *	@access		public
	 *	@return		string
	 */
	public function getMimeType(): string
	{
		return image_type_to_mime_type( $this->type );
	}

	/**
	 *	Returns quality.
	 *	@access		public
	 *	@return		integer
	 */
	public function getQuality(): int
	{
		return $this->quality;
	}

	/**
	 *	Returns inner image resource.
	 *	@access		public
	 *	@return		?GdImage
	 */
	public function getResource(): ?GdImage
	{
		return $this->resource;
	}

	/**
	 *	Returns inner image resource or throws an exception if no image has been created or loaded, yet.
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

	/**
	 *	Returns image type.
	 *	@access		public
	 *	@return		integer
	 */
	public function getType(): int
	{
		return $this->type;
	}

	/**
	 *	Returns width.
	 *	@access		public
	 *	@return		integer
	 */
	public function getWidth(): int
	{
		return $this->width;
	}

	/**
	 *	Indicates whether an Image File is an animated GIF.
	 *	@access		public
	 *	@static
	 *	@param		string		$filePath	Path Name of Image File
	 *	@return		boolean		TRUE if Image File is an animated GIF
	 */
	public static function isAnimated( string $filePath ): bool
	{
		$content	= file_get_contents( $filePath );
		if( FALSE === $content )
			throw new RuntimeException( 'Image "'.$filePath.'" is not readable' );
		$pos1		= 0;
		$count		= 0;
		while( $count < 2 ){ # There is no point in continuing after we find a 2nd frame
			$pos1	= strpos( $content, "\x00\x21\xF9\x04", $pos1 );
			if( $pos1 === FALSE )
				break;
			$pos2	= strpos( $content, "\x00\x2C", $pos1 );
			if( $pos2 === FALSE )
				break;
			else if( $pos1 + 8 == $pos2 )
				$count++;
			$pos1 = $pos2;
		}
		return $count > 1;
	}

	/**
	 *	Reads an image from file, supporting several file types.
	 *	@access		public
	 *	@param		string		$fileName		Name of image file
	 *	@return		void
	 *	@throws		RuntimeException if file is not existing
	 *	@throws		RuntimeException if file is not readable
	 *	@throws		RuntimeException if file is not an image
	 *	@throws		Exception if detected image type is not supported
	 *	@throws		Exception if image type is not supported for reading
	 */
	public function load( string $fileName, bool $tolerateAnimatedGif = FALSE ): void
	{
		if( !file_exists( $fileName ) )
			throw new RuntimeException( 'Image "'.$fileName.'" is not existing' );
		if( !is_readable( $fileName ) )
			throw new RuntimeException( 'Image "'.$fileName.'" is not readable' );
		$info = getimagesize( $fileName );
		if( !$info )
			throw new Exception( 'Image "'.$fileName.'" is not of a supported type' );
		if( !$tolerateAnimatedGif && self::isAnimated( $fileName ) )
			throw new RuntimeException( 'Animated GIFs are not supported' );
		$this->type		= $info[2];
		$resource		= match( $this->type ){
			IMAGETYPE_GIF	=> imagecreatefromgif( $fileName ),
			IMAGETYPE_JPEG	=> imagecreatefromjpeg( $fileName ),
			IMAGETYPE_PNG	=> imagecreatefrompng( $fileName ),
			default			=> throw new Exception( 'Image type "'.$info['mime'].'" is no supported, detected '.$info[2] ),
		};
		if( FALSE === $resource )
			throw new RuntimeException( 'Image "'.$fileName.'" could not be loaded' );
		$this->fileName	= $fileName;
		$this->setResource( $resource );
	}

	/**
	 *	Returns binary content.
	 *	@access		public
	 *	@return		string
	 */
	public function render(): string
	{
		ob_start();
		$this->display( FALSE );
		return (string) ob_get_clean();
	}

	/**
	 *	Writes an image to file.
	 *	@access		public
	 *	@param		string|NULL		$fileName		Name of new image file
	 *	@param		integer|NULL	$type			Type of image (IMAGETYPE_GIF|IMAGETYPE_JPEG|IMAGETYPE_PNG)
	 *	@return		boolean
	 *	@throws		RuntimeException if neither file has been loaded before nor a file name is given
	 *	@throws		Exception if image type is not supported for writing
	 */
	public function save( ?string $fileName = NULL, ?int $type = NULL ): bool
	{
		if( !$type )
			$type	= $this->type;
		if( !$fileName )
			$fileName	= $this->fileName;
		if( !$fileName )
			throw new RuntimeException( 'No image file name set' );
		switch( $type ){
			case IMAGETYPE_GIF:
				imagegif( $this->requireResource(), $fileName );
				break;
			case IMAGETYPE_JPEG:
				imagejpeg( $this->requireResource(), $fileName, $this->quality );
				break;
			case IMAGETYPE_PNG:
				imagepng( $this->requireResource(), $fileName );
				break;
			default:
				throw new Exception( 'Image type "'.$type.'" is no supported' );
		}
		//  if saved to same file
		if( $fileName === $this->fileName )
			//  reload image
			$this->load( $this->fileName );
		return TRUE;
	}

	public function setQuality( int $quality ): self
	{
		$this->quality = $quality;
		return $this;
	}

	/**
	 *	Binds image resource to this image object.
	 *	@access		public
	 *	@param		GdImage			$resource		Image resource
	 *	@param		integer			$alpha			Alpha channel value (0-100)
	 *	@return		self
	 */
	public function setResource( GdImage $resource, int $alpha = 0 ): self
	{

		$this->resource	= $resource;
		$this->width	= imagesx( $resource );
		$this->height	= imagesy( $resource );

		if( function_exists( 'imageantialias' ) )
			imageantialias( $this->resource, TRUE );

		//  disable alpha blending in favour to
		imagealphablending( $this->resource, FALSE );
		//  copying the complete alpha channel
		imagesavealpha( $this->resource, TRUE );
		return $this;
	}

	/**
	 *	Sets transparent color of image.
	 *	@access		public
	 *	@param		integer		$red		Red channel value (0-255)
	 *	@param		integer		$green		Green channel value (0-255)
	 *	@param		integer		$blue		Blue channel value (0-255)
	 *	@param		integer		$alpha		Alpha channel value (0-127)
	 *	@return		void
	 *	@throws		InvalidArgumentException if a channel value is out of range
	 *	@throws		RuntimeException if color could not be allocated
	 */
	public function setTransparentColor( int $red, int $green, int $blue, int $alpha = 0 ): void
	{
		imagecolortransparent( $this->requireResource(), $this->getColor( $red, $green, $blue, $alpha ) );
	}

	public function setType( int $type ): self
	{
		$this->type	= $type;
		return $this;
	}
}
