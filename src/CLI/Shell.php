<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

/**
 *	Class for PHP Execution via Console (for Windows).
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
 *	@package		CeusMedia_Common_CLI
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\CLI;

use CeusMedia\Common\Env;
use InvalidArgumentException;

/**
 *	Class for PHP Execution via Console (for Windows).
 *	@category		Library
 *	@package		CeusMedia_Common_CLI
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Shell
{
	/**	@var	array	$skip	Commands to skip */
	protected array $skip	= [
		"class",
		"declare",
		"die",
		"echo",
		"exit",
		"for",
		"foreach",
		"function",
		"global",
		"if",
		"include",
		"include_once",
		"print",
		"require",
		"require_once",
		"return",
		"static",
		"switch",
		"while",
	];

	/**	@var	array	$okeq	Valid equation operators */
	protected array $okeq = [
		"===",
		"!==",
		"==",
		"!=",
		"<=",
		">="
	];

	/**
	 *	Constructor.
	 *	@access		public
	 *	@return 	void
	 */
	public function __construct()
	{
		if( Env::getServerVariable( 'HTTP_HOST' ) )
			die( "usage in console only." );
		ob_implicit_flush();
		ini_set( "html_errors", '0' );
		error_reporting( 7 );
		set_time_limit( 0 );
		if( !defined( 'STDIN' ) ){
			/** @var resource $stdin */
			$stdin	= fopen( "php://stdin","r" );
			/** @var resource $stdout */
			$stdout	= fopen( "php://stdout","w" );
			/** @var resource $stderr */
			$stderr	= fopen( "php://stderr","w" );
			define( 'STDIN',	$stdin );
			define( 'STDOUT',	$stdout );
			define( 'STDERR',	$stderr );
			register_shutdown_function( function(){
				/** @var resource $s */
				$s	= STDIN;
				fclose($s);
				/** @var resource $s */
				$s	= STDOUT;
				fclose($s);
				/** @var resource $s */
				$s	= STDERR;
				fclose($s);
				return TRUE;
			});
		}
		$this->run();
	}

	/**
	 *	Indicates whether a line is immediate executable like equations.
	 *	@access		protected
	 *	@param		string		$line		...
	 *	@return 	bool
	 */
	protected function isImmediate( string $line ): bool
	{
		$code = '';
		$sq = $dq = FALSE;
		for( $i = 0; $i < strlen( $line ); $i++ ){
			$c = $line[$i];
			if( $c == "'" )
				$sq = !$sq;
			else if( $c == '"')
				$dq = !$dq;
			else if( ( $sq ) ||( $dq ) ){
				if( $c == "\\" )
					$i++;
			}
			else
				$code .= $c;
		}
		$code = str_replace( $this->okeq, '', $code );
		if( strcspn( $code, ";{=" ) != strlen( $code ) )
			return FALSE;
		$kw = preg_split( "/[^a-z\d_]/i", $code ) ?: [];
		return array_all( $kw, fn( $i ) => !in_array( $i, $this->skip, TRUE ) );
	}

	/**
	 *	Reads input line from console.
	 *	@access		public
	 *	@param		integer		$length			...
	 *	@return 	string
	 *	@throws		InvalidArgumentException	if length is lower than 1
	 */
	public function readLine( int $length = 255): string
	{
		if( $length < 1 )
			throw new InvalidArgumentException( 'Length must be at least 1' );
		$line = fgets( STDIN, $length );
		return trim( (string) $line );
	}

	/**
	 *	Reads input lines from console and prints out the answer.
	 *	@access		protected
	 *	@return 	void
	 */
	protected function run(): void
	{
		fputs( STDOUT, ":> " );
		while( $line = $this->readLine() ){
			$line = preg_replace( "/\n*|\r*/", "", $line ) ?? '';
			$line = preg_replace( "/;$/", "", $line ) ?? '';
			if( strlen( $line ) ){
				if( $this->isImmediate( $line ) )
					$line = "return( ".$line." )";
				ob_start();
				$ret = eval( "unset(\$line); $line;" );
				if( ob_get_length() == 0){
					if( is_bool( $ret ) )
						echo( $ret ? "true" : "false" );
					else if( is_string( $ret ) )
						echo "'" . addcslashes( $ret, "\0..\37\177..\377" )  . "'";
					else if( !is_null( $ret ) )
						print_r( $ret );
				}
				unset($ret);
				$out = (string) ob_get_contents();
				ob_end_clean();
				if( ( strlen( $out ) > 0) && ( !str_ends_with($out, "\n") ) )
					$out .= "\n";
				fputs( STDOUT, "=> ".$out );
				unset( $out );
				fputs( STDOUT, ":> " );
			}
		}
	}
}
