<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

/**
 *	Randomizer supporting different sign types.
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
 *	@package		CeusMedia_Common_Alg
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\Alg;

use CeusMedia\Common\Alg\Crypt\PasswordStrength;
use InvalidArgumentException;
use Random\Randomizer as NativeRandomizer;
use RuntimeException;
use UnderflowException;

/**
 *	Randomizer supporting different sign types.
 *	@category		Library
 *	@package		CeusMedia_Common_Alg
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Randomizer
{
	/**	@var		string		$digits			String with Digits */
	public string $digits		= '0123456789';

	/**	@var		string		$larges		String with large Letters */
	public string $larges		= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

	/**	@var		string		$smalls			String with small Letters */
	public string $smalls		= 'abcdefghijklmnopqrstuvwxyz';

	/**	@var		string		$signs			String with Signs */
	public string $signs		= '.:_-+*=/\!§$%&(){}[]#@?~';

	/**	@var		integer		$strength		Strength randomized String should have at least (-100 <= x <= 100) */
	public int $strength		= 0 {
		set {
			if( $value < -100 || $value > 100 )
				throw new InvalidArgumentException( 'Strength must be between -100 and 100.' );
			$this->strength	= $value;
		}
	}

	/**	@var		integer		$maxTurns		Number of Turns to try to create a strong String */
	public int $maxTurns		= 10 {
		set {
			if( $value < 1 )
				throw new InvalidArgumentException( 'Number of turns must be at least 1.' );
			$this->maxTurns	= $value;
		}
	}

	/**	@var		boolean		$unique			Flag: every Sign may only appear once in randomized String */
	public bool $unique			= TRUE;

	/**	@var		boolean		$useDigits		Flag: use Digits */
	public bool $useDigits		= TRUE;

	/**	@var		boolean		$useSmalls		Flag: use small Letters */
	public bool $useSmalls		= TRUE;

	/**	@var		boolean		$useLarges		Flag: use large Letters */
	public bool $useLarges		= TRUE;

	/**	@var		boolean		$useSigns		Flag: use Signs */
	public bool $useSigns		= TRUE;

	/**
	 *	Defines characters to be used for string generation.
	 *	@access		public
	 *	@param		boolean		$useDigits		Flag: use Digits
	 *	@param		boolean		$useSmalls		Flag: use small Letters
	 *	@param		boolean		$useLarges		Flag: use large Letters
	 *	@param		boolean		$useSigns		Flag: use Signs
	 *	@param		integer		$strength		Strength randomized String should have at least (-100 <= x <= 100)
	 *	@return		void
	 */
	public function configure( bool $useDigits, bool $useSmalls, bool $useLarges, bool $useSigns, int $strength ): void

	{
		if( !( $useDigits || $useSmalls || $useLarges || $useSigns ) )
			throw new InvalidArgumentException( 'At least one type of characters must be enabled' );
		$this->useDigits	= $useDigits;
		$this->useSmalls	= $useSmalls;
		$this->useLarges	= $useLarges;
		$this->useSigns		= $useSigns;
		$this->strength		= $strength;
	}

	/**
	 *	Creates and returns Sign Pool as String.
	 *	@access		protected
	 *	@return		string
	 */
	protected function createPool(): string
	{
		$pool	= '';
		$sets	= [
			'useDigits'	=> 'digits',
			'useSmalls'	=> 'smalls',
			'useLarges'	=> 'larges',
			'useSigns'	=> 'signs',
		];

		foreach( $sets as $key => $value )
			if( $this->$key )
				$pool	.= $this->$value;
		return $pool;
	}

	/**
	 *	Creates and returns randomized String.
	 *	@access		protected
	 *	@param		int			$length			Length of String to create
	 *	@param		string		$pool			Sign Pool String
	 *	@return		string
	 */
	protected function createString( int $length, string $pool ): string
	{
		//  cryptographically secure engine (Random\Engine\Secure)
		$randomizer	= new NativeRandomizer();
		$input		= $this->splitPool( $pool );

		//  every sign only once or pool is large enough: take signs of shuffled pool
		if( $this->unique || $length <= count( $input ) ){
			if( $this->unique )
				$input	= array_values( array_unique( $input ) );
			if( $length > count( $input ) )
				throw new UnderflowException( 'Length must be lower than Number of usable Signs in "unique" Mode.' );
			return implode( '', array_slice( $randomizer->shuffleArray( $input ), 0, $length ) );
		}
		//  otherwise: pick signs independently
		$random	= [];
		for( $i=0; $i<$length; $i++ )
			$random[]	= $input[$randomizer->getInt( 0, count( $input ) - 1 )];
		return implode( '', $random );
	}

	/**
	 *	Splits sign pool into list of (multibyte) characters.
	 *	@access		protected
	 *	@param		string		$pool			Sign Pool String
	 *	@return		list<string>
	 */
	protected function splitPool( string $pool ): array
	{
		return preg_split( '//u', $pool, -1, PREG_SPLIT_NO_EMPTY ) ?: [];
	}

	/**
	 *	Builds and returns randomized string.
	 *	@access		public
	 *	@param		int			$length			Length of String to build
	 *	@param		int			$strength		Strength to have at least (-100 <= x <= 100), default: configured strength
	 *	@return		string
	 */
	public function get( int $length, int $strength = 0 ): string
	{
		$strength	= 0 !== $strength ? $strength : $this->strength;
		//  Length is 0
		if( $length < 1 )
			throw new InvalidArgumentException( 'Length must greater than 0.' );
		//  Strength is too high
		if( $strength && $strength > 100 )
			throw new InvalidArgumentException( 'Strength must be at most 100.' );
		//  Strength is too low
		if( $strength && $strength < -100 )
			throw new InvalidArgumentException( 'Strength must be at least -100.' );

		//  absolute Length
		$length	= abs( $length );
		//  create Sign Pool
		$pool	= $this->createPool();
		//  Pool is empty
		if( !strlen( $pool ) )
			throw new RuntimeException( 'No usable signs defined.' );
		//  Pool is smaller than Length
		if( $this->unique && $length >= count( $this->splitPool( $pool ) ) )
			throw new UnderflowException( 'Length must be lower than Number of usable Signs in "unique" Mode.' );

		//  randomize String
		$random	= $this->createString( $length, $pool );
		//  no Strength needed
		if( !$strength )
			return $random;

		$turn	= 0;
		do{
			//  calculate Strength of random String
			$currentStrength	= PasswordStrength::getStrength( $random );
			//  random String is strong enough
			if( $currentStrength >= $strength )
				return $random;
			//  randomize again
			$random	= $this->createString( $length, $pool );
			//  count turn
			$turn++;
		}
		//  break if too much turns
		while( $turn < $this->maxTurns );
		throw new RuntimeException( 'Strength Score '.$strength.' not reached after '.$turn.' Turns.' );
	}
}
