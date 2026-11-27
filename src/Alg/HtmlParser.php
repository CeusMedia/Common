<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

/**
 *	Parser for HTML Documents.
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

use Dom\Element;
use Dom\HTMLDocument;
use Dom\XPath;
use DOMException;
use InvalidArgumentException;
use RuntimeException;

/**
 *	Parser for HTML Documents.
 *	Uses the HTML5 parser of PHP (Dom\HTMLDocument), which reads HTML like browsers do.
 *	@category		Library
 *	@package		CeusMedia_Common_Alg
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class HtmlParser
{
	/**	@var		string		Namespace prefix for HTML elements in XPath queries, e.g. //html:a */
	public const string XPATH_PREFIX	= 'html';

	/**	@var		string|NULL		$errors				Parse errors of last parsed HTML, one per line */
	public protected(set) ?string $errors			= NULL;

	/**	@var		HTMLDocument	$document			DOM Document from HTML */
	protected HTMLDocument $document;

	/**
	 *	Constructor.
	 *	@access		public
	 *	@return		void
	 */
	public function __construct()
	{
		$this->document	= HTMLDocument::createEmpty();
	}

	/**
	 *	Returns Map of Attributes of a DOM Element.
	 *	@access		public
	 *	@param		Element			$element			DOM Element
	 *	@return		array<string,string>
	 */
	public function getAttributesFromElement( Element $element ): array
	{
		$list	= [];
		foreach( $element->attributes as $attribute )
			$list[$attribute->name]	= $attribute->value;
		return $list;
	}

	/**
	 *	Returns Description of HTML Document or throws Exception.
	 *	@access		public
	 *	@param		bool			$throwException		Flag: throw Exception if not found, otherwise return empty String
	 *	@return		string
	 *	@throws		RuntimeException
	 */
	public function getDescription( bool $throwException = TRUE ): string
	{
		$tags	= $this->getMetaTags( TRUE );
		if( isset( $tags['description'] ) )
			return $tags['description'];
		if( isset( $tags['dc.description'] ) )
			return $tags['dc.description'];
		if( $throwException )
			throw new RuntimeException( 'No Description Meta Tag set.' );
		return "";
	}

	/**
	 *	Returns current DOM Document.
	 *	@access		public
	 *	@return		HTMLDocument
	 */
	public function getDocument(): HTMLDocument
	{
		return $this->document;
	}

	/**
	 *	Returns Favorite Icon URL or throws Exception.
	 *	@access		public
	 *	@param		bool			$throwException		Flag: throw Exception if not found, otherwise return empty String
	 *	@return		string
	 *	@throws		RuntimeException
	 */
	public function getFavoriteIcon( bool $throwException = TRUE ): string
	{
		//  values of attribute rel are compared case-insensitively
		foreach( ['apple-touch-icon', 'shortcut icon', 'icon'] as $value ){
			$tags	= $this->getTags( 'link', 'rel', $value );
			if( count( $tags ) )
				return $tags[0]->getAttribute( 'href' ) ?? '';
		}
		if( $throwException )
			throw new RuntimeException( 'No Favorite Icon Link Tag found.' );
		return "";
	}

	/**
	 *	Returns List of JavaScript Blocks.
	 *	@access		public
	 *	@return		array<string>
	 */
	public function getJavaScripts(): array
	{
		$list	= [];
		foreach( $this->getTagsBySelector( 'script:not([src])' ) as $tag )
			$list[]	= $tag->textContent ?? '';
		return $list;
	}

	/**
	 *	Returns List of JavaScript URLs.
	 *	@access		public
	 *	@return		array<string>
	 */
	public function getJavaScriptUrls(): array
	{
		$list	= [];
		foreach( $this->getTagsBySelector( 'script[src]' ) as $tag )
			$list[]	= $tag->getAttribute( 'src' ) ?? '';
		return $list;
	}

	/**
	 *	Returns List of Keywords or throws Exception.
	 *	@access		public
	 *	@param		bool			$throwException		Flag: throw Exception if not found, otherwise return empty String
	 *	@return		array<string>
	 *	@throws		RuntimeException
	 */
	public function getKeywords( bool $throwException = TRUE ): array
	{
		$list	= [];
		$tags	= $this->getMetaTags( TRUE );
		if( isset( $tags['keywords'] ) )
		{
			$words	= explode( ",", $tags['keywords'] );
			foreach( $words as $word )
				$list[]	= trim( $word );
			return $list;
		}
		if( $throwException )
			throw new RuntimeException( 'No Keywords Meta Tag set.' );
		return $list;
	}

	/**
	 *	Returns Language of HTML Document or throws Exception.
	 *	@access		public
	 *	@param		bool			$throwException		Flag: throw Exception if not found, otherwise return empty String
	 *	@return		string
	 *	@throws		RuntimeException
	 */
	public function getLanguage( bool $throwException = TRUE ): string
	{
		$tags	= $this->getMetaTags( TRUE );
		if( isset( $tags['content-language'] ) )
			return $tags['content-language'];
		if( $throwException )
			throw new RuntimeException( 'No Language Meta Tag set.' );
		return "";
	}

	/**
	 *	Returns Array of set Meta Tags.
	 *	@access		public
	 *	@param		bool			$lowerCaseKeys		Flag: convert names to lower case
	 *	@return		array<string,string>
	 */
	public function getMetaTags( bool $lowerCaseKeys = FALSE ): array
	{
		$list	= [];
		foreach( $this->document->getElementsByTagName( "meta" ) as $tag ){
			if( !$tag->hasAttribute( 'content' ) )
				continue;
			$content	= $tag->getAttribute( 'content' ) ?? '';
			$key		= $tag->hasAttribute( 'name' ) ? "name" : "http-equiv";
			$name		= $tag->getAttribute( $key ) ?? '';
			if( $lowerCaseKeys )
				$name	= strtolower( $name );
			$list[$name]	= trim( $content );
		}
		return $list;
	}

	/**
	 *	Returns List of Style Definition Blocks.
	 *	@access		public
	 *	@return		array<string>
	 */
	public function getStyles(): array
	{
		$list	= [];
		foreach( $this->getTagsBySelector( 'style' ) as $tag )
			$list[]	= $tag->textContent ?? '';
		return $list;
	}

	/**
	 *	Returns List of CSS Style Sheet URLs.
	 *	@access		public
	 *	@return		array<string>
	 */
	public function getStyleSheetUrls(): array
	{
		$list	= [];
		foreach( $this->getTagsBySelector( 'link[rel="stylesheet"][href]' ) as $tag )
			$list[]	= $tag->getAttribute( 'href' ) ?? '';
		return $list;
	}

	/**
	 *	Returns HTML Tag by its ID or throws Exception.
	 *	@access		public
	 *	@param		string			$id					ID of Tag to return
	 *	@param		bool			$throwException		Flag: throw Exception if not found, otherwise return NULL
	 *	@return		Element|NULL
	 *	@throws		RuntimeException
	 */
	public function getTagById( string $id, bool $throwException = TRUE ): ?Element
	{
		$tag	= $this->document->getElementById( $id );
		if( NULL !== $tag )
			return $tag;
		if( $throwException )
			throw new RuntimeException( 'No Tag with ID "'.$id.'" found.' );
		return NULL;
	}

	/**
	 *	Returns List of HTML Tags with Tag Name, existing Attribute Key or exact Attribute Value.
	 *	@access		public
	 *	@param		string|NULL		$tagName			Tag Name of Tags to return
	 *	@param		string|NULL		$attributeKey		Attribute Key
	 *	@param		string|NULL		$attributeValue		Attribute Value
	 *	@param		string			$attributeOperator	Attribute Operator (=|!=)
	 *	@return		array<Element>
	 *	@throws		InvalidArgumentException	if tag name, attribute key or operator is invalid
	 */
	public function getTags( ?string $tagName = NULL, ?string $attributeKey = NULL, ?string $attributeValue = NULL, string $attributeOperator = "=" ): array
	{
		$selector	= $tagName ?: '*';
		if( !preg_match( '/^(\*|[a-z][a-z0-9-]*)$/i', $selector ) )
			throw new InvalidArgumentException( 'Invalid tag name "'.$selector.'"' );
		if( $attributeKey ){
			if( !preg_match( '/^[a-z_:][a-z0-9_:.-]*$/i', $attributeKey ) )
				throw new InvalidArgumentException( 'Invalid attribute key "'.$attributeKey.'"' );
			if( !in_array( $attributeOperator, ['=', '!='], TRUE ) )
				throw new InvalidArgumentException( 'Invalid attribute operator "'.$attributeOperator.'"' );
			$selector	.= '['.$attributeKey.']';
			if( NULL !== $attributeValue && '' !== $attributeValue ){
				$value		= '"'.addcslashes( $attributeValue, '"\\' ).'"';
				$condition	= '['.$attributeKey.'='.$value.']';
				$selector	.= '=' === $attributeOperator ? $condition : ':not('.$condition.')';
			}
		}
		return $this->getTagsBySelector( $selector );
	}

	/**
	 *	Returns List of HTML Tags by Attribute.
	 *	@access		public
	 *	@param		string			$key				Attribute Key
	 *	@param		string|NULL		$value				Attribute Value
	 *	@param		string			$operator			Attribute Operator (=|!=)
	 *	@return		array<Element>
	 */
	public function getTagsByAttribute( string $key, ?string $value = NULL, string $operator = "=" ): array
	{
		return $this->getTags( "*", $key, $value, $operator );
	}

	/**
	 *	Returns List of HTML Tags matching a CSS Selector, e.g. "nav a[href]".
	 *	@access		public
	 *	@param		string			$selector			CSS Selector
	 *	@return		array<Element>
	 *	@throws		InvalidArgumentException	if selector is invalid
	 */
	public function getTagsBySelector( string $selector ): array
	{
		try{
			$list	= [];
			foreach( $this->document->querySelectorAll( $selector ) as $node )
				$list[]	= $node;
			return $list;
		}
		catch( DOMException $e ){
			throw new InvalidArgumentException( 'Invalid selector "'.$selector.'": '.$e->getMessage(), 0, $e );
		}
	}

	/**
	 *	Returns List of HTML Tags by Tag Name.
	 *	@access		public
	 *	@param		string			$tagName			Tag Name of Tags to return
	 *	@return		array<Element>
	 */
	public function getTagsByTagName( string $tagName ): array
	{
		$list	= [];
		foreach( $this->document->getElementsByTagName( $tagName ) as $node )
			$list[]	= $node;
		return $list;
	}

	/**
	 *	Returns List of Nodes found by an XPath Query.
	 *	HTML elements are in the HTML namespace and need the prefix "html:", e.g. "//html:a[@href]".
	 *	Queries selecting attributes (ending with /@name) return their values.
	 *	@access		public
	 *	@param		string			$query				XPath Query
	 *	@return		array
	 *	@throws		InvalidArgumentException	if query is invalid
	 */
	public function getTagsByXPath( string $query ): array
	{
		$xpath	= new XPath( $this->document );
		$xpath->registerNamespace( self::XPATH_PREFIX, 'http://www.w3.org/1999/xhtml' );
		try{
			//  invalid expressions raise a warning before the error
			$nodes	= @$xpath->query( $query );
		}
		catch( DOMException|\Error $e ){
			throw new InvalidArgumentException( 'Invalid XPath query "'.$query.'": '.$e->getMessage(), 0, $e );
		}
		$list	= [];
		$attributeQuery	= 1 === preg_match( "#/@[a-z_:][a-z0-9_:.-]*$#i", $query );
		foreach( $nodes as $node )
			$list[]	= $attributeQuery ? $node->textContent : $node;
		return $list;
	}

	/**
	 *	Returns Title of HTML Document or throws Exception.
	 *	@access		public
	 *	@param		bool			$throwException		Flag: throw Exception if not found, otherwise return empty String
	 *	@return		string
	 *	@throws		RuntimeException
	 */
	public function getTitle( bool $throwException = TRUE ): string
	{
		$title	= $this->document->querySelector( 'title' );
		if( NULL !== $title )
			return $title->textContent ?? '';
		$tags	= $this->getMetaTags( TRUE );
		if( isset( $tags['dc.title'] ) )
			return $tags['dc.title'];
		if( $throwException )
			throw new RuntimeException( 'Neither Title Tag not Title Meta Tag found.' );
		return "";
	}

	/**
	 *	Indicates whether an HTML Tag is existing by its ID.
	 *	@access		public
	 *	@param		string			$id					ID of Tag to return
	 *	@return		bool
	 */
	public function hasTagById( string $id ): bool
	{
		return NULL !== $this->document->getElementById( $id );
	}

	/**
	 *	Creates DOM Document by parsing an HTML String like browsers do (HTML5).
	 *	Without character set given by a meta tag, UTF-8 is assumed.
	 *	Parse errors are collected in $errors.
	 *	@access		public
	 *	@param		string			$string				HTML String
	 *	@return		self
	 */
	public function parseHtml( string $string ): self
	{
		$useErrors	= libxml_use_internal_errors( TRUE );
		libxml_clear_errors();
		$this->document	= HTMLDocument::createFromString( $string );
		$messages	= array_map( static fn( \LibXMLError $error ): string => trim( $error->message ), libxml_get_errors() );
		libxml_clear_errors();
		libxml_use_internal_errors( $useErrors );
		$this->errors	= [] !== $messages ? implode( PHP_EOL, $messages ) : NULL;
		return $this;
	}

	/**
	 *	Loads HTML File and prepares DOM Document.
	 *	@access		public
	 *	@param		string			$fileName			File Name of HTML Document
	 *	@return		self
	 *	@throws		RuntimeException	if file is not readable
	 */
	public function parseHtmlFile( string $fileName ): self
	{
		$html	= file_get_contents( $fileName );
		if( FALSE === $html )
			throw new RuntimeException( 'HTML file "'.$fileName.'" could not be read' );
		$this->parseHtml( $html );

		return $this;
	}
}
