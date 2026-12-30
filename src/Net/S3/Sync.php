<?php /** @noinspection PhpComposerExtensionStubsInspection */
declare(strict_types=1);

/**
 *	Synchronizes local folders and S3 object prefixes.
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

use CeusMedia\Common\Exception\IO as IOException;
use CeusMedia\Common\FS\File;
use CeusMedia\Common\FS\File\Writer as FileWriter;
use CeusMedia\Common\FS\Folder;
use CeusMedia\Common\Net\S3\Sync\Difference;
use FilesystemIterator;
use InvalidArgumentException;
use RuntimeException;
use SplFileInfo;

/**
 *	Compares two local folders or S3 prefixes and applies the resulting changes to the target.
 *	Both endpoints must be set with `setSource()` and `setTarget()` before synchronization.
 *	Local folders are read recursively. The target becomes a mirror of the source, so files missing in the source are removed.
 *	@category		Library
 *	@package		CeusMedia_Common_Net_S3
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Sync
{
	/**	@var		Client|Folder	$source	Source endpoint configured for synchronization */
	protected Client|Folder $source;
	/**	@var		Client|Folder	$target	Target endpoint configured for synchronization */
	protected Client|Folder $target;

	/**
	 *	Compares source and target contents using modification timestamps.
	 *
	 *	@return		Difference			Object keys to add, remove, or update
	 *	@throws		RuntimeException	If an S3 listing cannot be read or parsed
	 *	@throws		IOException			If a local folder cannot be read
	 *	@throws		RuntimeException	If the local source contains a linked folder or broken link
	 *	@throws		InvalidArgumentException	If one local folder or S3 prefix is located within the other
	 */
	public function getDifference(): Difference
	{
		$this->assertSeparateEndpoints();

		if( $this->source instanceof Client )
			$sourceList	= static::getItemsFromS3( $this->source );
		else
			$sourceList	= static::getItemsFromFolder( $this->source, TRUE );

		if( $this->target instanceof Client )
			$targetList	= static::getItemsFromS3( $this->target );
		else
			$targetList	= static::getItemsFromFolder( $this->target );

		$sourceKeys = array_map( 'strval', array_keys( $sourceList ) );
		$targetKeys = array_map( 'strval', array_keys( $targetList ) );
		$new	= array_values( array_diff( $sourceKeys, $targetKeys ) );
		$old	= array_values( array_diff( $targetKeys, $sourceKeys ) );
		$update	= [];
		foreach( $sourceList as $sourceFile => $sourceTimestamp ){
			$sourceKey = (string) $sourceFile;
			if( in_array( $sourceKey, $new, TRUE ) )
				continue;
			$targetTimestamp	= $targetList[$sourceFile];
			if( $sourceTimestamp > $targetTimestamp )
				$update[]	= $sourceKey;
		}
		return new Difference( $new, $old, $update );
	}

	/**
	 *	Applies the add, update, and remove operations described by a difference.
	 *
	 *	@param		Difference		$difference	Operations to perform on the target
	 *	@return		Difference					The supplied difference after its operations have been applied
	 *	@throws		RuntimeException			If an S3 request fails
	 *	@throws		IOException					If a local file cannot be read or written
	 *	@throws		InvalidArgumentException	If a local object key is not a safe relative path
	 */
	public function realizeDifference( Difference $difference ): Difference
	{
		foreach( $difference->add as $fileName ){
			if( $this->source instanceof Folder )
				$this->assertSafeLocalKey( $this->source, $fileName );
			if( $this->target instanceof Folder )
				$this->assertSafeLocalKey( $this->target, $fileName );
			$contentType	= 'application/octet-stream';
			if( $this->source instanceof Client )
				$content	= $this->source->get( $fileName );
			else{
				$file			= $this->source->getFile( $fileName );
				$content		= $file->getContent();
				$contentType	= $file->getMimeType();
			}

			if( $this->target instanceof Client )
				$this->target->put( $fileName, $content, $contentType );
			else{
				$parentPath	= dirname( $fileName );
				if( '.' !== $parentPath )
					$this->target->getFolder( $parentPath )->create( 0777, FALSE );
				$this->target->createFile( $fileName, $content );
			}
		}

		foreach( $difference->update as $fileName ){
			if( $this->source instanceof Folder )
				$this->assertSafeLocalKey( $this->source, $fileName );
			if( $this->target instanceof Folder )
				$this->assertSafeLocalKey( $this->target, $fileName );
			$contentType = 'application/octet-stream';
			if( $this->source instanceof Client )
				$content	= $this->source->get( $fileName );
			else{
				$file = $this->source->getFile( $fileName );
				$content = $file->getContent();
				$contentType = $file->getMimeType();
			}

			if( $this->target instanceof Client )
				$this->target->put( $fileName, $content, $contentType );
			else
				$this->target->getFile( $fileName )->setContent( $content );
		}
		foreach( $difference->remove as $fileName ){
			$target	= $this->target;
			if( $target instanceof Client )
				$target->delete( $fileName );
			else{
				$this->assertSafeLocalKey( $target, $fileName );
				FileWriter::delete( $target->getFile( $fileName )->getPathName() );
			}
		}
		return $difference;
	}

	/**
	 *	Sets the source S3 client or local folder used for comparisons and copies.
	 *
	 *	@param		Client|Folder|string	$source	An S3 client, folder, or local folder path
	 *	@return		static		This synchronizer
	 */
	public function setSource( Client|Folder|string $source ): static
	{
		$this->source	= is_string( $source ) ? new Folder( $source ) : $source;
		return $this;
	}

	/**
	 *	Sets the target S3 client or local folder that receives synchronization changes.
	 *
	 *	@param		Client|Folder|string	$target	An S3 client, folder, or local folder path
	 *	@return		static		This synchronizer
	 */
	public function setTarget( Client|Folder|string $target ): static
	{
		$this->target	= is_string( $target ) ? new Folder( $target ) : $target;
		return $this;
	}

	/**
	 *	Computes and immediately applies all changes needed to synchronize the target.
	 *
	 *	@return		Difference					The operations that were applied
	 *	@throws		RuntimeException			If an S3 request fails
	 *	@throws		IOException					If a local file cannot be read or written
	 *	@throws		InvalidArgumentException	If a local object key is not a safe relative path
	 */
	public function sync(): Difference
	{
		return $this->realizeDifference( $this->getDifference() );
	}


	//  --  PROTECTED  --  //


	/**
	 *	Builds a path-to-modification-time map for all files in a local folder and its subfolders.
	 *	Linked folders are not followed. In strict mode, linked folders and broken links are refused, since
	 *	leaving them out of the source would remove their files from the target.
	 *
	 *	@param		Folder|string	$folder	Folder instance or local folder path to scan
	 *	@param		bool			$strict	Flag: refuse linked folders and broken links instead of skipping them
	 *	@return		array<int|string, int|null>	Modification times keyed by path relative to the folder
	 *	@throws		RuntimeException	If a linked folder or broken link is found in strict mode
	 *	@throws		IOException			If the folder is not existing
	 */
	protected static function getItemsFromFolder( Folder|string $folder, bool $strict = FALSE ): array
	{
		$items		= [];
		$resource	= is_string( $folder ) ? new Folder( $folder ) : $folder;
		$resource->exists( TRUE );

		foreach( new FilesystemIterator( $resource->getPathName(), FilesystemIterator::SKIP_DOTS ) as $entry ){
			/**	@var		SplFileInfo	$entry */
			$name	= $entry->getFilename();
			if( $entry->isFile() )
				$items[$name]	= ( new File( $entry->getPathname() ) )->getTime();
			else if( $entry->isLink() ){
				if( $strict )
					throw new RuntimeException( 'Linked folders and broken links cannot be synchronized: '.$entry->getPathname() );
			}
			else if( $entry->isDir() ){
				foreach( static::getItemsFromFolder( $entry->getPathname(), $strict ) as $key => $time )
					$items[$name.'/'.$key]	= $time;
			}
		}
		ksort( $items );
		return $items;
	}

	/**
	 *	Builds an object-key-to-modification-time map for an S3 prefix.
	 *
	 *	@param		Client		$client		S3 client to list
	 *	@return		array<int|string, int>	Modification times keyed by object key
	 *	@throws		RuntimeException		If an object's last-modified value is invalid
	 */
	protected static function getItemsFromS3( Client $client ): array
	{
		$items		= [];
		foreach( $client->list() as $item ){
			if( $item->isFolder() )
				continue;
			$lastModified = strtotime( $item->lastModified );
			if( FALSE === $lastModified )
				throw new \RuntimeException( 'Invalid S3 object modification timestamp.' );
			$items[$item->key]	= $lastModified;
		}
		return $items;
	}

	/**
	 *	Ensures that no local folder or S3 prefix is located within the other one.
	 *	Otherwise, copies would be nested deeper each time or the source would be removed as part of the target.
	 *
	 *	@throws		InvalidArgumentException	If one local folder or S3 prefix is located within the other
	 */
	private function assertSeparateEndpoints(): void
	{
		if( $this->source instanceof Client && $this->target instanceof Client && $this->source->isNestedWith( $this->target ) )
			throw new InvalidArgumentException( 'Source and target prefix must not be located within each other.' );
		if( !$this->source instanceof Folder || !$this->target instanceof Folder )
			return;
		$source	= realpath( $this->source->getPathName() );
		$target	= realpath( $this->target->getPathName() );
		if( FALSE === $source || FALSE === $target || $source === $target )
			return;
		$source	= rtrim( $source, DIRECTORY_SEPARATOR ).DIRECTORY_SEPARATOR;
		$target	= rtrim( $target, DIRECTORY_SEPARATOR ).DIRECTORY_SEPARATOR;
		if( str_starts_with( $source, $target ) || str_starts_with( $target, $source ) )
			throw new InvalidArgumentException( 'Source and target folder must not be located within each other.' );
	}

	/**
	 *	Ensures a key cannot escape a local folder or traverse through a symbolic link.
	 *
	 *	@param		Folder		$folder		Local root used for reading or writing
	 *	@param		string		$key		Relative object key to validate
	 *	@throws		InvalidArgumentException	If the key or its resolved parent leaves the folder
	 */
	private function assertSafeLocalKey( Folder $folder, string $key ): void
	{
		$segments = explode( '/', $key );
		if(
			'' === $key
			|| str_starts_with( $key, '/' )
			|| str_contains( $key, "\\" )
			|| str_contains( $key, "\0" )
			|| in_array( '', $segments, TRUE )
			|| in_array( '.', $segments, TRUE )
			|| in_array( '..', $segments, TRUE )
		)
			throw new InvalidArgumentException( 'Local synchronization keys must be safe relative paths.' );

		$rootPath = realpath( $folder->getPathName() );
		if( FALSE === $rootPath )
			throw new InvalidArgumentException( 'Local synchronization folder must exist.' );

		$filePath = $folder->getPathName().'/'.$key;
		if( is_link( $filePath ) )
			throw new InvalidArgumentException( 'Local synchronization keys cannot target symbolic links.' );

		$parentPath = dirname( $filePath );
		while( !is_dir( $parentPath ) ){
			$nextPath = dirname( $parentPath );
			if( $nextPath === $parentPath )
				throw new InvalidArgumentException( 'Local synchronization key is outside its root folder.' );
			$parentPath = $nextPath;
		}

		$realParentPath = realpath( $parentPath );
		$rootPrefix = rtrim( $rootPath, DIRECTORY_SEPARATOR ).DIRECTORY_SEPARATOR;
		if(
			FALSE === $realParentPath
			|| ( $realParentPath !== $rootPath && !str_starts_with( $realParentPath, $rootPrefix ) )
		)
			throw new InvalidArgumentException( 'Local synchronization key resolves outside its root folder.' );
	}
}