<?php /** @noinspection PhpComposerExtensionStubsInspection */
declare(strict_types=1);

/**
 *	Metadata value object for S3 objects and directory markers.
 *
 *	Copyright (c) 2026 Christian Würker (ceusmedia.de)
 *
 *	This program is free software: you can redistribute it and/or modify
 *	it under the terms of the GNU General Public License as published by
 *	the Free Software Foundation, either version 3 of the License, or
 *	(at your option) any later version.
 *
 *	This program is distributed in the hope that it will be useful,
 *	but WITHOUT ANY WARRANTY; without even the implied warranty of
 *	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 *	GNU General Public License for more details.
 *
 *	You should have received a copy of the GNU General Public License
 *	along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 *	@category		Library
 *	@package		CeusMedia_Common_Net_S3
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\Net\S3;

/**
 *	Holds the metadata returned by S3 for one object or directory-marker item.
 *	@category		Library
 *	@package		CeusMedia_Common_Net_S3
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Item
{
	/** Identifies a regular S3 object */
	public const TYPE_FILE		= 'file';
	/** Identifies a directory-marker object */
	public const TYPE_FOLDER	= 'folder';

	/**	@var		string		$type			Item kind, normally `TYPE_FILE` or `TYPE_FOLDER` */
	public string $type			= self::TYPE_FILE;
	/**	@var		string		$key			Object key, relative to the client prefix when created by `Client::list()` */
	public string $key			= '';
	/**	@var		int			$size			Object size in bytes */
	public int $size			= 0;
	/**	@var		string		$lastModified	Last-modified timestamp as returned by S3 */
	public string $lastModified	= '';
	/**	@var		string		$etag			ETag without surrounding quotation marks */
	public string $etag			= '';

	/**
	 *	Creates an item from object metadata.
	 *
	 *	@param		string		$type			Item kind, conventionally `TYPE_FILE` or `TYPE_FOLDER`
	 *	@param		string		$key			Object key
	 *	@param		int			$size			Object size in bytes
	 *	@param		string		$lastModified	Timestamp of the latest modification
	 *	@param		string		$etag			Entity tag without surrounding quotes
	 */
	public function __construct( string $type, string $key, int $size, string $lastModified, string $etag )
	{
		$this->type			= $type;
		$this->key			= $key;
		$this->size			= $size;
		$this->lastModified	= $lastModified;
		$this->etag			= $etag;
	}

	/**
	 *	Creates metadata for a regular object.
	 *
	 *	@param		string		$key			Object key
	 *	@param		int			$size			Object size in bytes
	 *	@param		string		$lastModified	Timestamp of the latest modification
	 *	@param		string		$etag			Entity tag without surrounding quotes
	 *	@return		Item		File item
	 */
	public static function createFile( string $key, int $size, string $lastModified, string $etag ): Item
	{
		return new Item( self::TYPE_FILE, $key, $size, $lastModified, $etag );
	}

	/**
	 *	Creates metadata for a directory-marker object.
	 *
	 *	@param		string		$key			Folder key, conventionally ending in `/`
	 *	@param		int			$size			Object size in bytes
	 *	@param		string		$lastModified	Timestamp of the latest modification
	 *	@param		string		$etag			Entity tag without surrounding quotes
	 *	@return		Item		Folder item
	 */
	public static function createFolder( string $key, int $size, string $lastModified, string $etag ): Item
	{
		return new Item( self::TYPE_FOLDER, $key, $size, $lastModified, $etag );
	}

	/**
	 *	Checks whether this item represents a directory marker.
	 *
	 *	@return		bool		Whether the item type is `TYPE_FOLDER`
	 */
	public function isFolder(): bool
	{
		return self::TYPE_FOLDER === $this->type;
	}
}