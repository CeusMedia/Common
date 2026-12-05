<?php
declare(strict_types=1);

/**
 *	Description of S3 synchronization operations.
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
 *	@package		CeusMedia_Common_Net_S3_Sync
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\Net\S3\Sync;

/**
 *	Describes object keys that need to be added, removed, or updated during synchronization.
 *	@category		Library
 *	@package		CeusMedia_Common_Net_S3_Sync
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Difference
{
	/**	@var		list<string>	$add		Object keys present only in the source */
	public array $add		= [];
	/**	@var		list<string>	$remove		Object keys present only in the target */
	public array $remove	= [];
	/**	@var		list<string>	$update		Object keys that are newer in the source */
	public array $update	= [];

	/**
	 *	Creates a synchronization difference from three groups of object keys.
	 *
	 *	@param		list<string>	$add		Keys to copy from source to target
	 *	@param		list<string>	$remove		Keys to delete from the target
	 *	@param		list<string>	$update		Keys to overwrite with the newer source version
	 */
	public function __construct( array $add, array $remove, array $update )
	{
		$this->add		= $add;
		$this->remove	= $remove;
		$this->update	= $update;
	}

	/**
	 *	Checks whether at least one operation is required.
	 *
	 *	@return		bool		Whether any of the add, remove, or update lists is non-empty
	 */
	public function has(): bool
	{
		return [] !== $this->add || [] !== $this->remove || [] !== $this->update;
	}
}