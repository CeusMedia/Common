<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

/**
 *	Stack Implementation based on an Array. LIFO - last in first out.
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
 *	@package		CeusMedia_Common_ADT_List
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\ADT\Collection;

use CeusMedia\Common\Renderable;
use Countable;
use RuntimeException;

/**
 *	Stack Implementation based on an Array. LIFO - last in first out.
 *	@category		Library
 *	@package		CeusMedia_Common_ADT_List
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Stack implements Countable, Renderable, \Stringable
{
	public string $delimiter	= '|';

	/**	@var		array		$stack			Array to hold Stack Items */
	protected array $stack		= [];

	/**
	 *	Constructor.
	 *	@access		public
	 *	@param		array		$initialArray	Array with initial Stack Items
	 *	@return		void
	 */
	public function __construct( array $initialArray = [] )
	{
		$this->stack = $initialArray;
	}

	/**
	 *	Returns the Stack as a String.
	 *	@access		public
	 *	@return		string
	 */
	#[\Override]
	public function __toString(): string
	{
		return $this->render();
	}

	/**
	 *	Returns bottom Item, which has been added first, without removing it.
	 *	@access		public
	 *	@return		mixed
	 *	@throws		RuntimeException	if stack is empty
	 */
	public function bottom(): mixed
	{
		if( !count( $this->stack ) )
			throw new RuntimeException( 'Stack is empty.' );
		return array_first( $this->stack );
	}

	/**
	 *	Returns number of Items in the Stack.
	 *	@access		public
	 *	@return		int
	 */
	#[\Override]
	public function count(): int
	{
		return count( $this->stack );
	}

	/**
	 *	Indicates whether an Item is in Stack or not.
	 *	@access		public
	 *	@param		mixed		$item		Item to find in the Stack
	 *	@return		bool
	 */
	public function has( mixed $item ): bool
	{
		return in_array( $item, $this->stack, TRUE );
	}

	/**
	 *	Indicates whether the Stack is empty.
	 *	@access		public
	 *	@return		bool
	 */
	public function isEmpty(): bool
	{
		return 0 === $this->count();
	}

	/**
	 *	Removes top Item of the Stack and returns it.
	 *	@access		public
	 *	@return		mixed
	 *	@throws		RuntimeException	if stack is empty
	 */
	public function pop(): mixed
	{
		if( $this->isEmpty() )
			throw new RuntimeException( 'Stack is already empty.' );
		return array_pop( $this->stack );
	}

	/**
	 *	Push a new Item onto the Stack.
	 *	@access		public
	 *	@param		mixed		$item		Item to add to the Stack
	 *	@return		int
	 */
	public function push( mixed $item ): int
	{
		return array_push( $this->stack, $item );
	}

	/**
	 *	Returns the stack as a string.
	 *	@access		public
	 *	@return		string
	 */
	#[\Override]
	public function render(): string
	{
		return '('.implode( $this->delimiter, $this->stack ).')';
	}

	/**
	 *	Returns the Stack as an Array.
	 *	@access		public
	 *	@return		array
	 */
	public function toArray(): array
	{
		return $this->stack;
	}

	/**
	 *	Returns top Item, which has been added last, without removing it.
	 *	@access		public
	 *	@return		mixed
	 *	@throws		RuntimeException	if stack is empty
	 */
	public function top(): mixed
	{
		if( !count( $this->stack ) )
			throw new RuntimeException( 'Stack is empty.' );
		return array_last( $this->stack );
	}
}
