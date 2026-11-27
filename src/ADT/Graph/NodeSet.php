<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

/**
 *	NodeSet to store and manipulate nodes in a graph.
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

use Countable;
use Exception;

/**
 *	NodeSet to store and manipulate nodes in a graph.
 *	@category		Library
 *	@package		CeusMedia_Common_ADT_Graph
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class NodeSet implements Countable
{
	/**	@var		array			$nodes			array of all Nodes */
 	protected array $nodes = [];

	/**
	 *	Adds a new Node and returns reference of this Node.
	 *	@access		public
	 *	@param		string			$nodeName		Name of the new Node
	 *	@param		mixed			$nodeValue		Value of the new Node
	 *	@return 	Node
	 */
	public function addNode( string $nodeName, mixed $nodeValue = '' ): Node
	{
		//  node names are unique, so an existing node is returned
		$existing	= $this->getNode( $nodeName );
		if( NULL !== $existing )
			return $existing;
		$newNode		= new Node( $nodeName, $nodeValue );
		$this->nodes[]	= $newNode;
		return $newNode;
	}

	/**
	 *	Returns the amount of nodes in this NodeSet.
	 *	@access		public
	 *	@return 	int
	 */
	#[\Override]
	public function count(): int
	{
		return count( $this->getNodes() );
	}

	/**
	 *	Returns first Node of this NodeSet.
	 *	@access		public
	 *	@return		Node|NULL
	 */
	public function getFirstNode(): ?Node
	{
		if( 0 !== $this->count() )
			return $this->nodes[0];
		return NULL;
	}

	/**
	 *	Returns last Node of this NodeSet.
	 *	@access		public
	 *	@return 	Node|NULL
	 */
	public function getLastNode(): ?Node
	{
		if( 0 !== $this->count() )
			return $this->nodes[$this->count() - 1];
		return NULL;
	}

	/**
	 *	Returns a Node of this NodeSet.
	 *	@access		public
	 *	@param		string				$nodeName		Name of the new Node
	 *	@return		Node|NULL
	 */
	public function getNode( string $nodeName ): ?Node
	{
		for( $i=0; $i<$this->count(); $i++ )
			if( $this->nodes[$i]->getNodeName() == $nodeName )
				return $this->nodes[$i];
		return NULL;
	}

	/**
	 *	Returns index of a node in this NodeSet.
	 *	@access		private
	 *	@param		Node		$node			Node to get index for
	 *	@return 	int
	 */
	private function getNodeIndex( Node $node ): int
	{
		for( $i=0; $i<$this->count(); $i++ )
			if( $this->nodes[$i] === $node )
				return $i;
		return -1;
	}

	/**
	 *	Returns an array of all nodes in this NodeSet.
	 *	@access		public
	 *	@return 	array
	 */
	public function getNodes(): array
	{
		return $this->nodes;
	}

	/**
	 *	Indicates whether a Node is existing in this NodeSet.
	 *	@access		public
	 *	@param		Node		$node			Node to be searched for
	 *	@return		bool
	 */
	public function isNode( Node $node ): bool
	{
		return in_array( $node, $this->nodes, TRUE );
	}

	/**
	 *	Removing a node.
	 *	@access		public
	 *	@param		Node		$node			Node to be removed
	 *	@return		self
	 *	@throws		Exception
	 */
	public function removeNode( Node $node ): self
	{
		if( !$this->isNode( $node ) )
			throw new Exception( 'Node is not existing.' );
		$index = $this->getNodeIndex( $node );
		unset( $this->nodes[$index] );
		$this->nodes	= array_values( $this->nodes );
		return $this;
	}
}
