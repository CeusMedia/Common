<?php /** @noinspection PhpComposerExtensionStubsInspection */

declare(strict_types=1);

/** @noinspection PhpMultipleClassDeclarationsInspection */

/**
 *	Base ZIP File implementation.
 *
 *	Copyright (c) 2015-2026 Christian Würker (ceusmedia.de)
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
 *	@package		CeusMedia_Common_FS_File_Arc
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2015-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\FS\File\Arc;

use CeusMedia\Common\Exception\MissingExtension as MissingExtensionException;
use RuntimeException;
use ZipArchive;

/**
 *	Base ZIP File implementation.
 *
 *	@category		Library
 *	@package		CeusMedia_Common_FS_File_Arc
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2015-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 *	@todo			ATTENTION!!! This is a hydrid of existing gzip class and ZIP injection.
 *	@todo			TEST!!!
 *	@todo			code doc
 */
class Zip
{
	public static array $errors	= [
		0	=> 'No error',
		1	=> 'Multi-disk zip archives not supported',
		2	=> 'Renaming temporary file failed',
		3	=> 'Closing zip archive failed',
		4	=> 'Seek error',
		5	=> 'Read error',
		6	=> 'Write error',
		7	=> 'CRC error',
		8	=> 'Containing zip archive was closed',
		9	=> 'No such file',
		10	=> 'File already exists',
		11	=> 'Can\'t open file',
		12	=> 'Failure to create temporary file',
		13	=> 'Zlib error',
		14	=> 'Malloc failure',
		15	=> 'Entry has been changed',
		16	=> 'Compression method not supported',
		17	=> 'Premature EOF',
		18	=> 'Invalid argument',
		19	=> 'Not a zip archive',
		20	=> 'Internal error',
		21	=> 'Zip archive inconsistent',
		22	=> 'Can\'t remove file',
		23	=> 'Entry has been deleted',
	];

	protected ZipArchive $archive;

	protected string $fileName;

	public function __construct( string $fileName )
	{
		$this->checkSupport();
		$this->archive	= new ZipArchive();
		$this->setFileName( $fileName );
	}

	public function addFile( string $fileName, ?string $localFileName = NULL ): bool
	{
		$this->checkFileOpened();
		return $this->archive->addFile( $fileName, $localFileName ?? '' );
	}

	protected function checkFileOpened( bool $throwException = TRUE ): bool
	{
		if( !$this->fileName ){
			if( $throwException )
				throw new RuntimeException( 'No archive file opened' );
			return FALSE;
		}
		return TRUE;
	}

	/**
	 *	@param		bool		$throwException
	 *	@return		bool
	 *	@throws		MissingExtensionException
	 */
	protected function checkSupport( bool $throwException = TRUE ): bool
	{
		$hasZipSupport	= self::hasSupport();
		if( $throwException && !$hasZipSupport )
			throw new MissingExtensionException( 'PHP extension for ZIP support is not loaded' );
		return $hasZipSupport;
	}

	public function getFileName(): string
	{
		return $this->fileName;
	}

	static public function hasSupport(): bool
	{
		return class_exists( 'ZipArchive' );
	}

	/**
	 *	Writes changes to archive file, or to another file (keeping the original archive file unchanged).
	 *	The archive stays open for further changes.
	 *	@access		public
	 *	@param		string|NULL		$fileName		File name to save archive as, default: current archive file
	 *	@return		boolean
	 */
	public function save( ?string $fileName = NULL ): bool
	{
		$this->checkFileOpened();
		$current	= $this->fileName;
		if( NULL === $fileName || $fileName === $current ){
			$result	= $this->archive->close();
			$this->open( $current );
			return $result;
		}
		//  save as: keep original archive file, write changes into a copy
		$original	= file_exists( $current ) ? (string) file_get_contents( $current ) : NULL;
		$result		= $this->archive->close();
		if( $result ){
			$result	= file_exists( $current ) ? copy( $current, $fileName ) : FALSE;
			if( NULL !== $original )
				file_put_contents( $current, $original );
			else
				@unlink( $current );
		}
		$this->open( $current );
		return $result;
	}

	public function setFileName( string $fileName ): self
	{
		$this->fileName	= $fileName;
		$this->open( $fileName );
		return $this;
	}

	/**
	 *	Opens (or creates) archive file.
	 *	@access		protected
	 *	@param		string		$fileName		Archive file name
	 *	@return		void
	 *	@throws		RuntimeException			if archive file could not be opened
	 */
	protected function open( string $fileName ): void
	{
		$result	= $this->archive->open( $fileName, ZipArchive::CREATE );
		if( TRUE !== $result )
			throw new RuntimeException( 'Opening archive "'.$fileName.'" failed: '.( static::$errors[(int) $result] ?? 'Error '.(int) $result ) );
	}

	public function index(): array
	{
		$this->checkFileOpened();
		$list	= [];
		for( $i = 0; $i < $this->archive->numFiles; $i++ ){
			$stat = $this->archive->statIndex( $i );
			$list[]	= $stat;
		}
		return $list;
	}
}
