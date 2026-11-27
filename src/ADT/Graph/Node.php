<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

/**
 *	Node in a graph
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
 *	@package		CeusMedia_Common_ADT_Graph
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\ADT\Graph;

/**
 *	Node in a graph
 *	@category		Library
 *	@package		CeusMedia_Common_ADT_Graph
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Node implements \Stringable
{
	/**	@var	string		$nodeName 		Name of this Node */
	protected string $nodeName;

	/**	@var	mixed		$nodeValue		Value of this Node */
	protected mixed $nodeValue	= NULL;

	/**
	 *	Constructor.
	 *	@access		public
	 *	@param		string		$nodeName		Name of this Node
	 *	@param		mixed		$nodeValue		Value of this Node
	 *	@return		void
	 */
	public function __construct( string $nodeName, mixed $nodeValue = '' )
	{
		$this->setNodeName( $nodeName );
		$this->setNodeValue( $nodeValue );
	}

	#[\Override]
	public function __toString(): string
	{
		return "(".$this->nodeName.":".$this->nodeValue.")";
	}

	/**
	 *	Returns the Name of this Node.
	 *	@access		public
	 *	@return		string
	 */
	public function getNodeName(): string
	{
		return $this->nodeName;
	}

	/**
	 *	Returns the Value of this Node.
	 *	@access		public
	 *	@return		mixed
	 */
	public function getNodeValue(): mixed
	{
		return $this->nodeValue;
	}

	/**
	 *	Setting the Name of this Node.
	 *	@access		public
	 *	@param		string		$nodeName		Name of this Node
	 *	@return		self
	 */
	public function setNodeName( string $nodeName ): self
	{
		$this->nodeName = $nodeName;
		return $this;
	}

	/**
	 *	Setting the Value of this Node.
	 *	@access		public
	 *	@param		mixed		$nodeValue		Value of this Node
	 *	@return		self
	 */
	public function setNodeValue( mixed $nodeValue ): self
	{
		$this->nodeValue = $nodeValue;
		return $this;
	}
}
