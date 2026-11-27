<?php

declare(strict_types=1);

/**
 *	Filters HTML Content by stripping out unwanted Content Types like Scripts or Styles.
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
 *	@package		CeusMedia_Common_Alg_Text
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\Alg\Text;

use RuntimeException;

/**
 *	Filters HTML Content by stripping out unwanted Content Types like Scripts or Styles.
 *	@category		Library
 *	@package		CeusMedia_Common_Alg_Text
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Filter
{
	/**
	 *	Strips all Comments from String.
	 *	@access		public
	 *	@static
	 *	@param		string		$string			String to cleanse
	 *	@return		string
	 *	@throws		RuntimeException	if regular expression replacement failed
	 */
	public static function stripComments( string $string ): string
	{
		$string	= preg_replace( "@<![\s\S]*?--[ \t\n\r]*>@", "", $string )
			?? throw new RuntimeException( 'Filtering failed: '.preg_last_error_msg() );
		return preg_replace( "@/\*.+\*/@siU", "", $string )
			?? throw new RuntimeException( 'Filtering failed: '.preg_last_error_msg() );
	}

	/**
	 *	Strips all JavaScript Event Attributes from HTML String.
	 *	@access		public
	 *	@static
	 *	@param		string		$string			String to cleanse
	 *	@return		string
	 *	@throws		RuntimeException	if regular expression replacement failed
	 */
	public static function stripEventAttributes( string $string ): string
	{
		$string	= preg_replace( '@(<[^>]+)\s+on[a-z]{4,}\s*=".+"@iU', "\\1", $string )
			?? throw new RuntimeException( 'Filtering failed: '.preg_last_error_msg() );
		return preg_replace( "@(<[^>]+)\s+on[a-z]{4,}\s*='.+'@iU", "\\1", $string )
			?? throw new RuntimeException( 'Filtering failed: '.preg_last_error_msg() );
	}

	/**
	 *	Strips all JavaScripts from HTML String.
	 *	@access		public
	 *	@static
	 *	@param		string		$string			String to cleanse
	 *	@return		string
	 *	@throws		RuntimeException	if regular expression replacement failed
	 */
	public static function stripScripts( string $string ): string
	{
		return preg_replace( "@<\s*s\s*c\s*r\s*i\s*p\s*t[^>]*>.*<\s*/\s*s\s*c\s*r\s*i\s*p\s*t\s*>@siU", "", $string )
			?? throw new RuntimeException( 'Filtering failed: '.preg_last_error_msg() );
	}

	/**
	 *	Strips all Styles and Stylesheet Links from HTML String.
	 *	@access		public
	 *	@static
	 *	@param		string		$string			String to cleanse
	 *	@return		string
	 *	@throws		RuntimeException	if regular expression replacement failed
	 */
	public static function stripStyles( string $string ): string
	{
		$string	= preg_replace( "@<style[^>]*?>.*?</style>@siU", "", $string )
			?? throw new RuntimeException( 'Filtering failed: '.preg_last_error_msg() );
		return preg_replace( "@<link .*(('|\")\s*stylesheet\s*('|\")|\.css).+(/>|</link>)@siU", "", $string )
			?? throw new RuntimeException( 'Filtering failed: '.preg_last_error_msg() );
	}

	/**
	 *	Strips all Tags (<...>) from String.
	 *	@access		public
	 *	@static
	 *	@param		string		$string			String to cleanse
	 *	@return		string
	 *	@throws		RuntimeException	if regular expression replacement failed
	 */
	public static function stripTags( string $string ): string
	{
		return preg_replace( "@<[\/\!]*?[^<>]*?>@si", "", $string )
			?? throw new RuntimeException( 'Filtering failed: '.preg_last_error_msg() );
	}
}
