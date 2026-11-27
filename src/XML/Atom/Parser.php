<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

/**
 *	Parser for Atom Feeds.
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
 *	@package		CeusMedia_Common_XML_Atom
 *	@see			http://www.atomenabled.org/developers/syndication/atom-format-spec.php
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\XML\Atom;

use CeusMedia\Common\XML\Element as XmlElement;
use Exception;

/**
 *	Parser for Atom Feeds.
 *	@category		Library
 *	@package		CeusMedia_Common_XML_Atom
 *	@see			http://www.atomenabled.org/developers/syndication/atom-format-spec.php
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Parser
{
	/**	@var		array		$channelData		Array of collect Data about Atom Feed */
	public protected(set) array $channelData;

	/**	@var		array		$emptyChannelData	Template of empty Category Data Structure */
	protected array $emptyCategory	= [
		'label'		=> '',
		'scheme'	=> '',
		'term'		=> '',
	];

	/**	@var		array		$emptyChannelData	Template of empty Channel Data Structure */
	protected array $emptyChannelData	= [
		'author'		=> [],
		'category'		=> [],
		'contributor'	=> [],
		//  will be set to emptyGenerator by Parser
		'generator' 	=> [],
		'icon'			=> '',
		'id'			=> '',
		'link'			=> [],
		'logo'			=> '',
		'rights'		=> '',
		'source'		=> '',
		'subtitle'		=> '',
		'title'			=> '',
		'updated'		=> '',
	];

	/**	@var		array		$emptyChannelData	Template of empty Entry Data Structure */
	protected array $emptyEntry		= [
		'author'		=> [],
		'category'		=> [],
		//  will be set to emptyText by Constructor
		'content'		=> [],
		'contributor'	=> [],
		'id'			=> '',
		//  language of entry, by attribute xml:lang or inherited from feed
		'lang'			=> '',
		'link'			=> [],
		'published'		=> '',
		'rights'		=> '',
		//  will be set to emptyChannelData by Constructor
		'source'		=> [],
		//  will be set to emptyText by Constructor
		'summary'		=> [],
		//  will be set to emptyText by Constructor
		'title'			=> [],
		'updated'		=> '',
	];

	/**	@var		array		$emptyChannelData	Template of empty Generator Data Structure */
	protected array $emptyGenerator	= [
		'uri'		=> '',
		'version'	=> '',
		'name'		=> '',
	];

	/**	@var		array		$emptyChannelData	Template of empty Link Data Structure */
	protected array $emptyLink	= [
		'href'			=> '',
		'rel'			=> NULL,
		'type'			=> NULL,
		'hreflang'		=> NULL,
		'title'			=> NULL,
		'length'		=> NULL,
	];

	/**	@var		array		$emptyChannelData	Template of empty Person Data Structure */
	protected array $emptyPerson	= [
		'name'	=> '',
		'uri'	=> '',
		'email'	=> '',
	];

	/**	@var		array		$emptyChannelData	Template of empty Text Data Structure */
	protected array $emptyText		= [
		'base'		=> '',
		'content'	=> '',
		'lang'		=> '',
		'type'		=> "text",
	];

	/**	@var		array		$entries			Array of Entries in Atom Feed */
	public protected(set) array $entries;

	public protected(set) ?string $language	= NULL;

	/**
	 *	Constructor.
	 *	@access		public
	 *	@return		void
	 */
	public function __construct()
	{
		$this->emptyEntry['content']	= $this->emptyText;
		$this->emptyEntry['summary']	= $this->emptyText;
		$this->emptyEntry['title']		= $this->emptyText;
		$this->emptyChannelData['subtitle']	= $this->emptyText;
		$this->emptyChannelData['title']	= $this->emptyText;
		//  source of entry holds metadata of the original feed (RFC 4287, 4.2.11)
		$source	= $this->emptyChannelData;
		unset( $source['source'] );
		$this->emptyEntry['source']		= $source;
	}

	/**
	 *	Creates a Data Structure with Attributes with a Template for a Node.
	 *	@access		protected
	 *	@param		XmlElement	$node				Node to build Data Structure for
	 *	@param		array		$template			Template Data Structure (emptyCategory|emptyChannelData|emptyEntry|emptyGenerator|emptyLink|emptyPerson|emptyText)
	 *	@return		array
	 */
	protected function createAttributeNode( XmlElement $node, array $template = [] ): array
	{
		$text	= $template;
		foreach( $node->getAttributes() as $key => $value )
			$text[$key]	= $value;
		//  namespaced attributes xml:base and xml:lang of text constructs
		foreach( ['base', 'lang'] as $key )
			if( array_key_exists( $key, $template ) && $node->hasAttribute( $key, 'xml' ) )
				$text[$key]	= $node->getAttribute( $key, 'xml' );
		$text['content']	= (string) $node;
		return $text;
	}

	/**
	 *	Parses XML String and stores Channel Data and Entries.
	 *	@access		public
	 *	@param		string		$xml				XML String to parse
	 *	@param		bool		$validateRules		Validate Atom Feed against Atom Rules.
	 *	@return		void
	 *	@throws		Exception
	 */
	public function parse( string $xml, bool $validateRules = TRUE ): void
	{
		$this->language		= "en";
		$this->channelData	= $this->emptyChannelData;
		$this->entries		= [];

		$root		= new XmlElement( $xml );
		if( $validateRules ){
			$validator	= new Validator();
			if( !$validator->isValid( $root ) )
				throw new Exception( $validator->getFirstError() );
		}

		$this->language		= $this->getNodeLanguage( $root );
		$this->channelData	= $this->parseNodes( $root, $this->emptyChannelData );
	}

	/**
	 *	Parses Nodes and returns Array Structure.
	 *	@access		protected
	 *	@param		XmlElement		$nodes			XML_Element containing Child Nodes to parse
	 *	@param		array			$template		Template of new Structure (emptyCategory|emptyChannelData|emptyEntry|emptyGenerator|emptyLink|emptyPerson|emptyText)
	 *	@return		array
	 */
	protected function parseNodes( XmlElement $nodes, array $template = [] ): array
	{
		$target	= $template;
		foreach( $nodes as $nodeName => $node ){
//			$language	= $this->getNodeLanguage( $node );
			switch( $nodeName ){
				case 'author':
				case 'contributor':
					$target[$nodeName][]	= $this->parseNodes( $node, $this->emptyPerson );
					break;
				case 'entry':
					$entry					= $this->parseNodes( $node, $this->emptyEntry );
					$entry['lang']			= $this->getNodeLanguage( $node );
					$this->entries[]		= $entry;
					break;
				case 'source':
					$target[$nodeName]		= $this->parseNodes( $node, $this->emptyEntry['source'] );
					break;
				case 'category':
					$target[$nodeName][]	= $this->createAttributeNode( $node, $this->emptyCategory );
					break;
				case 'link':
					$target[$nodeName][]	= $this->createAttributeNode( $node, $this->emptyLink );
					break;
				case 'generator':
					$target[$nodeName]		= $this->createAttributeNode( $node, $this->emptyGenerator );
					break;
				case 'content':
				case 'title':
				case 'subtitle':
				case 'summary':
					$target[$nodeName]		= $this->createAttributeNode( $node, $this->emptyText );
					break;
				case 'icon':
				case 'logo':
				default:
					$target[$nodeName]		= (string) $node;
			}
		}
		return $target;
	}

	/**
	 *	Returns Language Attributes and returns evaluate Language.
	 *	@access		protected
	 *	@param		XmlElement		$node			XML_Element
	 *	@param		string			$attributeName	Name of Language Attribute
	 *	@return		string
	 */
	protected function getNodeLanguage( XmlElement $node, string $attributeName = "xml:lang" ): string
	{
		if( strpos( $attributeName, ":" ) ){
			$parts	= explode( ":", $attributeName );
			if( $node->hasAttribute( $parts[1], $parts[0] ) )
				return $node->getAttribute( $parts[1], $parts[0] );
		}
		else if( $node->hasAttribute( $attributeName ) )
			return $node->getAttribute( $attributeName );
		return $this->language ?? 'en';
	}
}
