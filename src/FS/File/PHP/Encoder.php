<?php

declare(strict_types=1);

/**
 *	Class for encoding PHP File.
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
 *	@package		CeusMedia_Common_FS_File_PHP
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\FS\File\PHP;

use CeusMedia\Common\FS\File\Reader as FileReader;
use CeusMedia\Common\FS\File\Writer as FileWriter;
use RuntimeException;

/**
 *	Class for encoding PHP File.
 *	@category		Library
 *	@package		CeusMedia_Common_FS_File_PHP
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Encoder
{
	/**	@var		string		$incodePrefix		Prefix of inner Code Wrapper */
	protected string $incodePrefix		= "";

	/**	@var		string		$incodeSuffix		Suffix of inner Code Wrapper */
	protected string $incodeSuffix		= "";

	/**	@var		string		$outcodePrefix		Prefix of outer Code Wrapper */
	protected string $outcodePrefix	= "";

	/**	@var		string		$outcodeSuffix		Suffix of outer Code Wrapper */
	protected string $outcodeSuffix	= "";

	/**	@var		string		$filePrefix			Prefix of compressed PHP File */
	public string $filePrefix			= "code.";

	/**	@var		string		$fileSuffix			Suffix of compressed PHP File */
	public string $fileSuffix			= "";

	/**
	 *	Constructor.
	 *	@access		public
	 * 	@return		void
	 */
	public function __construct()
	{
		$this->incodePrefix		= "?".">";
		$this->incodeSuffix		= "<"."?";
		$this->outcodePrefix	= "<"."? print( '<xmp>'.gzinflate(base64_decode('";
		$this->outcodePrefix	= "<"."? eval( gzinflate(base64_decode('";
		$this->outcodeSuffix	= "')));?".">";
	}

	/**
	 *	Returns decoded and stripped PHP Content.
	 *	@access		public
	 *	@param		string		$php		Encoded PHP Content
	 * 	@return		string
	 */
	public function decode( string $php ): string
	{
		$code	= substr( $php, strlen( $this->outcodePrefix) , -strlen( $this->outcodeSuffix ) );
		$php 	= $this->decodeHash( $code );
		return $php;
	}

	/**
	 *	Decodes an encoded PHP File.
	 *	@access		public
	 *	@param		string		$fileName		...
	 *	@param		boolean		$overwrite		...
	 * 	@return		boolean
	 */
	public function decodeFile( string $fileName, bool $overwrite = FALSE ): bool
	{
		if( !file_exists( $fileName ) )
			return FALSE;
		if( !$this->isEncoded( $fileName ) )
			return FALSE;
		$code		= FileReader::load( $fileName );
		$php		= $this->decode( $code );
		$dirname	= dirname( $fileName );
		$basename	= basename( $fileName );
		if( '' !== $this->filePrefix && str_starts_with( $basename, $this->filePrefix ) )
			$basename	= substr( $basename, strlen( $this->filePrefix ) );
		if( '' !== $this->fileSuffix && str_ends_with( $basename, $this->fileSuffix ) )
			$basename	= substr( $basename, 0, -strlen( $this->fileSuffix ) );
		$target		= $dirname."/".$basename;
		if( $fileName == $target && !$overwrite )
			throw new RuntimeException( 'File cannot be overwritten, use Parameter "overwrite".' );
		return (bool) FileWriter::save( $target, $php );
	}

	/**
	 *	Returns Hash decoded PHP Content.
	 *	@access		protected
	 *	@param		string		$code		Encoded PHP Content
	 * 	@return		string
	 *	@throws		RuntimeException	if decoding failed
	 */
	protected function decodeHash( string $code ): string
	{
		$php	= gzinflate( (string) base64_decode( $code ) );
		if( FALSE === $php )
			throw new RuntimeException( 'Decoding of PHP code failed' );
		$php	= substr( $php, strlen( $this->incodePrefix) , -strlen( $this->incodeSuffix ) );
		return $php;
	}

	/**
	 *	Returns encoded and wrapped PHP Content.
	 *	@access		public
	 *	@param		string		$php		Encoded PHP Content
	 * 	@return		string
	 */
	public function encode( string $php ): string
	{
		$code	= $this->encodeHash( $php );
		$php	= $this->outcodePrefix.$code.$this->outcodeSuffix;
		return $php;
	}

	/**
	 *	Encodes a PHP File.
	 *	@access		public
	 *	@param		string		$fileName		...
	 *	@param		boolean		$overwrite		...
	 * 	@return		bool
	 */
	public function encodeFile( string $fileName, bool $overwrite = FALSE ): bool
	{
		if( !file_exists( $fileName ) )
			return FALSE;
		if( $this->isEncoded( $fileName ) )
			return TRUE;
		$php		= FileReader::load( $fileName );
		$code		= $this->encode( $php );
		$dirname	= dirname( $fileName );
		$basename	= basename( $fileName );
		$target		= $dirname."/".$this->filePrefix.$basename.$this->fileSuffix;
		if( $fileName == $target && !$overwrite )
			throw new RuntimeException( 'File cannot be overwritten, use Parameter "overwrite".' );
//		copy( $fileName, "#".$fileName );
		return (bool) FileWriter::save( $target, $code );
	}

	/**
	 *	Returns encoded PHP Content.
	 *	@access		protected
	 *	@param		string		$php		Encoded PHP Content
	 * 	@return		string
	 *	@throws		RuntimeException	if encoding failed
	 */
	protected function encodeHash( string $php ): string
	{
		$code	= gzdeflate( $this->incodePrefix.$php.$this->incodeSuffix );
		if( FALSE === $code )
			throw new RuntimeException( 'Encoding of PHP code failed' );
		return base64_encode( $code );
	}

	/**
	 *	Indicated whether a PHP File ist encoded.
	 *	@access		public
	 *	@param		string		$fileName		File Name of PHP File to be checked
	 * 	@return		bool
	 *	@throws		RuntimeException	if no outcode prefix is set
	 */
	public function isEncoded( string $fileName ): bool
	{
		$prefixLength	= strlen( $this->outcodePrefix );
		if( 0 === $prefixLength )
			throw new RuntimeException( 'No outcode prefix set' );
		if( !file_exists( $fileName ) )
			return FALSE;
		$fp	= fopen( $fileName, "r" );
		if( FALSE === $fp )
			return FALSE;
		$code	= fread( $fp, $prefixLength );
		fclose( $fp );
		return $code === $this->outcodePrefix;
	}
}
