<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

/**
 *	Formats an XML String or recodes it to another Character Set.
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
 *	@package		CeusMedia_Common_XML_DOM
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\XML\DOM;

use DOMDocument;
use InvalidArgumentException;
use RuntimeException;

/**
 *	Formats untidy XML or recodes to another Character Set.
 *	@category		Library
 *	@package		CeusMedia_Common_XML_DOM
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 *	@todo			Unit Test
 */
class Formater
{
	/**
	 *	Formats an XML String with Line Breaks and Indention and returns it.
	 *	@access		public
	 *	@static
	 *	@param		string		$xml			XML String to format
	 *	@param		boolean		$leadingTabs	Flag: replace leading spaces by tabs
	 *	@return		string
	 *	@throws		InvalidArgumentException	if XML is not valid
	 *	@throws		RuntimeException			if rendering XML failed
	 */
	public static function format( string $xml, bool $leadingTabs = FALSE ): string
	{
		$validator	= new SyntaxValidator();
		if( !$validator->validate( $xml ) )
			throw new InvalidArgumentException( 'String is no valid XML' );

		$document	= new DOMDocument();
		$document->preserveWhiteSpace	= FALSE;
		$document->loadXml( $xml );
		$document->formatOutput = TRUE;
		$xml	= $document->saveXml();
		if( FALSE === $xml )
			throw new RuntimeException( 'Rendering XML failed' );

		if( $leadingTabs ){
			$lines	= explode( "\n", $xml );
			foreach( $lines as $nr => $line ){
				while( preg_match( "/^\t* {2}/", $line ) ){
					$line	= preg_replace( "/^(\t*) {2}/", "\\1\t", $line );
					if( NULL === $line )
						throw new RuntimeException( 'Converting indentation failed' );
				}
				$lines[$nr]	= $line;
			}
			$xml	= implode( "\n", $lines );
		}
		return $xml;
	}

	/**
	 *	Recodes an XML String to another Character Set.
	 *	@access		public
	 *	@static
	 *	@param		string		$xml		XML String to format
	 *	@param		string		$encodeTo	Character Set to encode to
	 *	@see		http://www.iana.org/assignments/character-sets
	 *	@return		string
	 *	@throws		InvalidArgumentException	if XML is not valid
	 *	@throws		RuntimeException			if recoding XML failed
	 */
	public static function recode( string $xml, string $encodeTo = "UTF-8" ): string
	{
		$validator	= new SyntaxValidator();
		if( !$validator->validate( $xml ) )
			throw new InvalidArgumentException( 'String is no valid XML' );

		$encodeTo	= strtoupper( $encodeTo );

		$document	= new DOMDocument();
		$document->loadXml( $xml );
		//  XML without encoding declaration is UTF-8
		$encoding	= strtoupper( $document->encoding ?: 'UTF-8' );
#		remark( "Encoding: ".$encoding );
		if( $encoding == $encodeTo )
			return $xml;

		$pattern		= '@<\?(.*) encoding=(\'|")'.$encoding.'(\'|")(.*)\?>@i';
		$replacement	= '<?\\1 encoding="'.$encodeTo.'"\\4?>';
		$xml	= iconv( $encoding, $encodeTo, $xml );
		if( FALSE === $xml )
			throw new RuntimeException( 'Recoding XML from "'.$encoding.'" to "'.$encodeTo.'" failed' );
		$xml	= preg_replace( $pattern, $replacement, $xml );
		if( NULL === $xml )
			throw new RuntimeException( 'Replacing encoding declaration failed' );
		return $xml;
	}
}
