<?php /** @noinspection PhpComposerExtensionStubsInspection */

declare(strict_types=1);

/** @noinspection PhpUnused */
/** @noinspection PhpMultipleClassDeclarationsInspection */

/**
 *	cURL Wrapper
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
 *	@package		CeusMedia_Common_Net
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\Net;

use CurlHandle;
use InvalidArgumentException;
use RuntimeException;
use TypeError;
use Uri\Rfc3986\Uri;
use ValueError;

/**
 *	cURL Wrapper
 *	@category		Library
 *	@package		CeusMedia_Common_Net
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class CURL
{
	public const string INFO_CONTENT_TYPE				= 'content_type';
	public const string INFO_CONTENT_LENGTH_DOWNLOAD	= 'download_content_length';
	public const string INFO_CONTENT_LENGTH_UPLOAD		= 'upload_content_length';
	public const string INFO_ERRNO						= 'errno';
	public const string INFO_ERROR						= 'error';
	public const string INFO_HTTP_CODE					= 'http_code';
	public const string INFO_HTTP_URL					= 'url';
	public const string INFO_REDIRECT_COUNT			= 'redirect_count';
	public const string INFO_REDIRECT_TIME				= 'redirect_time';
	public const string INFO_SIZE_HEADER				= 'header_size';
	public const string INFO_SIZE_DOWNLOAD				= 'size_download';
	public const string INFO_SIZE_REQUEST				= 'request_size';
	public const string INFO_SIZE_UPLOAD				= 'size_upload';
	public const string INFO_SPEED_DOWNLOAD			= 'speed_download';
	public const string INFO_SPEED_UPLOAD				= 'speed_upload';
	public const string INFO_SSL_VERIFY_RESULT			= 'ssl_verify_result';
	public const string INFO_TIME_CONNECT				= 'connect_time';
	public const string INFO_TIME_NAMELOOKUP			= 'namelookup_time';
	public const string INFO_TIME_PRETRANSFER			= 'pretransfer_time';
	public const string INFO_TIME_STARTTRANSFER		= 'starttransfer_time';
	public const string INFO_TIME_TOTAL				= 'total_time';

	/**
	 *	Array of caseless header names.
	 *	@access private
	 *	@var array
	 */
	private array $caseless;

	/**
	 *	Current cURL session.
	 *	@access private
	 *	@var CurlHandle|NULL
	 */
	private ?CurlHandle $handle;

	/**
	 *	Array of parsed HTTP header.
	 *	@access private
	 *	@var array|NULL
	 */
	private ?array $header		= NULL;

	/**
	 *	Current setting of the cURL options.
	 *	@access private
	 *	@var array
	 */
	private array $options		= [];

	/**
	 *	...
	 *	@access private
	 *	@var array
	 */
	private array $info		= [];

	/**
	 *	Time out in Seconds.
	 *	@access private
	 *	@var int
	 */
	private static int $timeOut		= 0;

	/**
	 *	cURL class constructor.
	 *	Allowed protocols for requests and redirects are restricted to HTTP and HTTPS.
	 *	@access		public
	 *	@param		string|NULL		$url 		URL to be accessed.
	 *	@return		void
	 *	@link		https://www.php.net/curl_init
	 */
	public function __construct( ?string $url = NULL )
	{
		if( !extension_loaded( 'curl' ) )
			throw new RuntimeException( "Support for cURL is missing" );
		$this->handle	= curl_init();
		$this->caseless	= [];
		$this->header	= NULL;
		$this->options	= [];
		if( !empty( $url ) )
			$this->setUrl( $url );
//		$this->setOption( CURLOPT_FOLLOWLOCATION, !ini_get( 'safe_mode' ) && !ini_get( 'open_basedir' ) );
		$this->setOption( CURLOPT_HEADER, TRUE );
		$this->setOption( CURLOPT_RETURNTRANSFER, TRUE );
		$this->setOption( CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS );
		$this->setOption( CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS );
		if( self::$timeOut )
		{
			$this->setOption( CURLOPT_TIMEOUT, self::$timeOut );
			$this->setOption( CURLOPT_CONNECTTIMEOUT, self::$timeOut );
		}
	}

	/**
	 *	Clones the cURL session with its options, so options set on the clone do not affect the original.
	 *	Results of the last request (info and headers) are not cloned.
	 *	@access		public
	 *	@return		void
	 *	@link		https://www.php.net/curl_copy_handle
	 */
	public function __clone()
	{
		if( NULL !== $this->handle ){
			$handle	= curl_copy_handle( $this->handle );
			if( FALSE === $handle )
				throw new RuntimeException( 'Cloning cURL session failed' );
			$this->handle	= $handle;
		}
		$this->info		= [];
		$this->header	= NULL;
		$this->caseless	= [];
	}

	/**
	 *	Close cURL session and free resources.
	 *	@access		public
	 *	@return		void
	 *	@link		https://www.php.net/curl_close
	 */
	public function close(): void
	{
		$this->handle = NULL;
	}

	/**
	 *	Execute the cURL request and return the result.
	 *	@access		public
	 *	@param		bool		$breakOnError		Flag: throw an Exception if an error has occurred, default: no
	 *	@param		bool		$parseHeaders		Flag: parse response HTTP header, default: yes
	 *	@return		string
	 *	@link		https://www.php.net/curl_exec
	 *	@link		https://www.php.net/curl_getinfo
	 *	@link		https://www.php.net/curl_errno
	 *	@link		https://www.php.net/curl_error
	 *	@throws		RuntimeException	if protocol of URL is invalid
	 *	@throws		RuntimeException	if request failed, having breakOnError enabled
	 */
	public function exec( bool $breakOnError = FALSE, bool $parseHeaders = TRUE ): string
	{
		$url	= $this->getOption( CURLOPT_URL );
		if( empty( $url ) )
			throw new RuntimeException( 'No URL set.' );
		if( !preg_match( "@[a-z]+://[a-z\d]+.+@i", $url ) )
			throw new InvalidArgumentException( 'URL "'.$url.'" has no valid protocol' );

		$handle		= $this->getHandle();
		$result 	= (string) curl_exec( $handle );
		$this->info = curl_getinfo( $handle );
		$this->info['errno']	= curl_errno( $handle );
		$this->info['error']	= curl_error( $handle );

		if( $breakOnError && $this->info['errno'] )
			throw new RuntimeException( $this->info['error'], $this->info['errno'] );
		if( $this->getOption( CURLOPT_HEADER ) && $parseHeaders ){
//  Hack: remove "100 Continue"
#			$result	= preg_replace( "@^HTTP/1\.1 100 Continue\r\n\r\n@", "", $result );
			//  header size is given in bytes, so cut by bytes, also for binary content
			$header	= substr( $result, 0, $this->info['header_size'] );
			$result	= substr( $result, $this->info['header_size'] );
			//  parse Header Block
			$this->parseHeaderSection( $header );
		}
		return $result;
	}

	/**
	 *	Returns the parsed HTTP header.
	 *	@access		public
	 *	@param		string|NULL		$key		Key name of Header Information
	 *	@return	 	mixed
	 */
	public function getHeader( ?string $key = NULL ): mixed
	{
		if( empty( $key ) )
			return $this->header;

		$key = strtoupper( $key );
		if( isset( $this->caseless[$key] ) )
			return $this->header[$this->caseless[$key]] ?? NULL;
		return NULL;
	}

	public function getHeaders(): array
	{
		return $this->header ?? [];
	}

	/**
	 *	Returns the current setting of the request option.
	 *	@access		public
	 *	@param		int			$option		Key name of cURL Option
	 *	@return 	mixed
	 */
	public function getOption( int $option ): mixed
	{
		if( !isset( $this->options[$option] ) )
			return NULL;
		return $this->options[$option];
	}

	/**
	 *	Return the information of the last cURL request.
	 *	@access		public
	 *	@param		string|NULL		$key		Key name of Information
	 *	@return		mixed
	 */
	public function getInfo( ?string $key = NULL ): mixed
	{
		if( !$this->info )
			throw new RuntimeException( "No Request has been sent, yet." );
		if( empty( $key ) )
			return $this->info;
		return $this->info[$key] ?? NULL;
	}

	/**
	 *	Did the last cURL exec operation have an error?
	 *	@access		public
	 *	@return		string|NULL
	 */
	public function hasError(): ?string
	{
		if( isset( $this->info['error'] ) )
			return ( empty( $this->info['error'] ) ? NULL : $this->info['error'] );
		return NULL;
	}

	public static function isSupported(): bool
	{
		return defined( 'CURLOPT_POST' );
	}

	/**
	 *	Parse an HTTP header section.
	 *
	 *	As a side effect it stores the parsed header in the
	 *	header instance variable.  The header is stored as
	 *	an associative array and the case of the headers
	 *	as provided by the server is preserved and all
	 *	repeated headers (pragma, set-cookie, etc.) are grouped
	 *	with the first spelling for that header
	 *	that is seen.
	 *
	 *	All headers are stored as if they COULD be repeated, so
	 *	the headers are really stored as an array of arrays.
	 *
	 *	@access		protected
	 *	@param		string		$section		Section of HTTP headers
	 *	@return		void
	 *	@throws		RuntimeException	if splitting the header section fails
	 */
	protected function parseHeaderSection( string $section ): void
	{
		$this->header	= NULL;
		$this->caseless = [];
		$headers	= preg_split( "/(\r\n)+/", $section );
		if( FALSE === $headers )
			throw new RuntimeException( 'Splitting header section failed: '.preg_last_error_msg() );
		foreach( $headers as $header ){
			if( !( trim( $header ) && !str_starts_with( $header, 'HTTP' ) ) )
				continue;
			$pair	= preg_split( "/\s*:\s*/", $header, 2 );
			if( FALSE === $pair )
				throw new RuntimeException( 'Splitting header line failed: '.preg_last_error_msg() );
			//  skip lines without colon, since they are not valid header fields
			if( 2 !== count( $pair ) )
				continue;
			$caselessTag = strtoupper( $pair[0] );
			$this->caseless[$caselessTag] ??= $pair[0];
			$this->header[$this->caseless[$caselessTag]][] = $pair[1];
		}
	}

	/**
	 *	Set a cURL option.
	 *
	 *	@access		public
	 *	@param		int|string	$option		One of the valid CURLOPT defines.
	 *	@param		mixed		$value		the value of the cURL option.
	 *	@return		void
	 *	@throws		InvalidArgumentException	if option is unknown or value is invalid
	 *	@link		https://www.php.net/curl_setopt
	 *	@link		https://www.php.net/manual/en/function.curl-setopt.php
	 */
	public function setOption( int|string $option, mixed $value ): void
	{
		if( is_string( $option ) ){
			if( !str_starts_with( $option, 'CURLOPT_' ) || !defined( $option ) || !is_int( constant( $option ) ) )
				throw new InvalidArgumentException( 'Invalid CURL option constant "'.$option.'"' );
			$option	= constant( $option );
		}
		try{
			$result	= curl_setopt( $this->getHandle(), $option, $value );
		}
		catch( ValueError|TypeError $e ){
			throw new InvalidArgumentException( 'Invalid CURL option '.$option.': '.$e->getMessage(), 0, $e );
		}
		if( !$result )
			throw new InvalidArgumentException( 'CURL option '.$option.' could not be set' );
		$this->options[$option]	= $value;
	}

	/**
	 *	Returns cURL handle, if session has not been closed.
	 *	@access		protected
	 *	@return		CurlHandle
	 *	@throws		RuntimeException	if session has been closed
	 */
	protected function getHandle(): CurlHandle
	{
		if( NULL === $this->handle )
			throw new RuntimeException( 'cURL session has been closed' );
		return $this->handle;
	}

	public function setUrl( string $url ): self
	{
		$port	= Uri::parse( $url )?->getPort();
		if( NULL !== $port && 0 !== $port )
			$this->setOption( CURLOPT_PORT, $port );
		$this->setOption( CURLOPT_URL, $url );
		return $this;
	}

	/**
	 *	Set Time Out in Seconds.
	 *	@access		public
	 *	@static
	 *	@param		int			$seconds	Seconds until Time Out
	 *	@return		void
	 */
	public static function setTimeOut( int $seconds ): void
	{
		self::$timeOut	= $seconds;
	}
}
