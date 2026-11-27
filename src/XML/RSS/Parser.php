<?php /** @noinspection PhpComposerExtensionStubsInspection */

declare(strict_types=1);

/** @noinspection PhpMultipleClassDeclarationsInspection */

/**
 *	Parser for RSS 2 Feed using XPath.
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
 *	@package		CeusMedia_Common_XML_RSS
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 *	@see			http://blogs.law.harvard.edu/tech/rss
 */

namespace CeusMedia\Common\XML\RSS;

use CeusMedia\Common\XML\DOM\XPathQuery;
use DOMElement;
use DOMNode;
use DOMNodeList;
use RuntimeException;

/**
 *	Parser for RSS 2 Feed using XPath.
 *	@category		Library
 *	@package		CeusMedia_Common_XML_RSS
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 *	@see			http://blogs.law.harvard.edu/tech/rss
 *	@todo			Code Doc
 */
class Parser
{
	/** @var string[]  */
	public static array $channelKeys	= [
		"title",
		"language",
		"link",
		"description",
		"copyright",
		"managingEditor",
		"webMaster",
		"pubDate",
		"lastBuildDate",
		"category",
		"generator",
		"docs",
//		"cloud",
		"ttl",
		"image/title",
		"image/url",
		"image/link",
		"image/width",
		"image/height",
		"image/description",
//		"rating",
		"textInput/title",
		"textInput/description",
		"textInput/name",
		"textInput/link",
		"skipHours/hour",
		"skipDays/day",
	];

	/** @var string[]  */
	public static array $itemKeys	= [
		"title",
		"link",
		"description",
		"author",
		"category",
		"comments",
		"enclosure",
		"guid",
		"pubDate",
		"source",
	];

	public static function parse( string $xml ): array
	{
		$channelData	= [];
		$itemList		= [];
		$xPath			= new XPathQuery();
		$xPath->loadXml( $xml );

		$document	= $xPath->getDocument();
		$encoding	= $document->encoding;
		$root		= $document->documentElement;
		if( NULL === $root )
			throw new RuntimeException( 'XML document has no root element' );
		$version	= $root->getAttribute( 'version' );

		foreach( self::$channelKeys as $channelKey ){
			$nodes	= $xPath->query( "//rss/channel/".$channelKey."/text()" ) ?: new DOMNodeList();
			$parts	= explode( "/", $channelKey );
			if( isset( $parts[1] ) )
				$channelKey	= $parts[0].ucfirst( $parts[1] );
			$value	= $nodes->length ? $nodes->item( 0 )?->nodeValue : NULL;
			$channelData[$channelKey]	= $value;
		}

		$nodeList	= $xPath->query( "//rss/channel/item" ) ?: new DOMNodeList();
		foreach( $nodeList as $item ){
			if( !$item instanceof DOMNode )
				continue;
			$array	= [];
			foreach( self::$itemKeys as $itemKey ){
				$nodes	= $xPath->query( $itemKey."/text()", $item ) ?: new DOMNodeList();
				$value	= $nodes->length ? $nodes->item( 0 )?->nodeValue : NULL;
				if( $itemKey == "source" || $itemKey == "guid" )
				{
					$nodes	= $xPath->query( $itemKey, $item ) ?: new DOMNodeList();
					$node	= $nodes->item( 0 );
					if( $node instanceof DOMElement ){
						foreach( $node->attributes as $attributeName => $attribute )
							if( $attributeName == "url" )
								$value	= $attribute->nodeValue;
					}
				}
				$array[$itemKey]	= $value;
			}
			$itemList[]	= $array;
		}

		return [
			'encoding'		=> $encoding,
			'version'		=> $version,
			'channelData'	=> $channelData,
			'itemList'		=> $itemList
		];
	}
}
