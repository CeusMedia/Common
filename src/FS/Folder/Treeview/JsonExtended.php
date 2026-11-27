<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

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
 *	@package		CeusMedia_Common_FS_Folder_Treeview
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\FS\Folder\Treeview;

use CeusMedia\Common\UI\HTML\Tag;
use SplFileInfo;

/**
 *	...
 *	@category		Library
 *	@package		CeusMedia_Common_FS_Folder_Treeview
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 *	@todo			Code Doc
 */
class JsonExtended extends Json
{
	#[\Override]
	protected function buildFileItem( SplFileInfo $entry ): array
	{
		$label		= htmlspecialchars( $entry->getFilename(), ENT_QUOTES, 'UTF-8' );
		$extension	= $this->getFileExtension( $entry );
		$attributes	= [
			'href' 		=> $this->getFileUrl( $entry ),
			'target'	=> $this->fileTarget
		];
		$link		= Tag::create( "a", $label, $attributes );
		return [
			'text'		=> $link,
			'classes'	=> $this->classLeaf." ".$extension,
		];
	}

	#[\Override]
	protected function buildFolderItem( SplFileInfo $entry ): array
	{
		return [
			'text'			=> htmlspecialchars( $entry->getFilename(), ENT_QUOTES, 'UTF-8' ),#." (".$children.")",
			'id'			=> rawurlencode( $this->getPathName( $entry ) ),
			'hasChildren'	=> $this->hasChildren( $entry ),
			'classes'		=> $this->classNode,
		];
	}
}
