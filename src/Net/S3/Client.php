<?php /** @noinspection PhpComposerExtensionStubsInspection */
declare(strict_types=1);

/**
 *	S3 object client.
 *
 *	Copyright (c) 2026 Christian Würker (ceusmedia.de)
 *
 *	This program is free software: you can redistribute it and/or modify
 *	it under the terms of the GNU General Public License as published by
 *	the Free Software Foundation, either version 3 of the License, or
 *	(at your option) any later version.
 *
 *	This program is distributed in the hope that it will be useful,
 *	but WITHOUT ANY WARRANTY; without even the implied warranty of
 *	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 *	GNU General Public License for more details.
 *
 *	You should have received a copy of the GNU General Public License
 *	along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 *	@category		Library
 *	@package		CeusMedia_Common_Net_S3
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\Net\S3;

use RuntimeException;

/**
 *	Performs object operations against an S3 bucket through a signed connection.
 *	@category		Library
 *	@package		CeusMedia_Common_Net_S3
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Client
{
	private Connection $connection;
	private string $prefix			= '';

	/**
	 *	Creates a client scoped to a bucket and optional object-key prefix.
	 *
	 *	@param		Connection	$connection	Connection used to send signed S3 requests
	 *	@param		string		$prefix		Optional prefix applied to every object key
	 */
	public function __construct( Connection $connection, string $prefix = '' )
	{
		$this->connection	= $connection;
		$this->setPrefix( $prefix );
	}

	/**
	 *	Deletes an object beneath this client's prefix.
	 *
	 *	@param		string		$key		Object key relative to the configured prefix
	 *	@throws		RuntimeException	If the S3 request fails
	 */
	public function delete( string $key ): void
	{
		$this->connection->request( 'DELETE', $this->prefix.$key );
	}

	/**
	 *	Checks whether an object exists beneath this client's prefix.
	 *
	 *	A missing object is reported as `false`; errors other than HTTP 404 are rethrown.
	 *
	 *	@param		string		$key		Object key relative to the configured prefix
	 *	@return		bool		Whether the object exists
	 */
	public function exists( string $key ): bool
	{
		try{
			$this->connection->request( 'HEAD', $this->prefix.$key );
			return TRUE;
		}
		catch( RuntimeException $e ){
			if( 404 === $e->getCode() )
				return FALSE;
			throw $e;
		}
	}

	/**
	 *	Retrieves an object's contents as a string.
	 *
	 *	@param		string		$key		Object key relative to the configured prefix
	 *	@return		string		Object contents
	 *	@throws		RuntimeException	If the S3 request fails
	 */
	public function get( string $key ): string
	{
		return $this->connection->request( 'GET', $this->prefix.$key );
	}

	/**
	 *	Lists all objects beneath this client's prefix, including all response pages.
	 *
	 *	Returned item keys are relative to the configured prefix; directory-marker objects are
	 *	represented as folder items.
	 *
	 *	@return		array<int|string, Item>	Items keyed by their prefix-relative object key
	 *	@throws		RuntimeException	If the response is invalid or an S3 request fails
	 */
	public function list(): array
	{
		$objects			= [];
		$continuationToken	= NULL;
		$seenContinuationTokens	= [];
		do{
			$query		= [
				'list-type'	=> '2',
				'prefix'	=> $this->prefix
			];
			if( NULL !== $continuationToken )
				$query['continuation-token'] = $continuationToken;

			$result	= $this->connection->request( 'GET', '', NULL, [], $query );
			$xml		= @simplexml_load_string( $result, options: LIBXML_NONET );
			if( FALSE === $xml || 'ListBucketResult' !== $xml->getName() )
				throw new RuntimeException( 'Invalid S3 XML response.' );

			foreach( $xml->Contents as $content ){
				$fileName	= (string) $content->Key;
				if( '' !== $this->prefix )
					$fileName	= substr( $fileName, strlen( $this->prefix ) );
				if( '' === $fileName )
					continue;
				$objects[$fileName]	= new Item(
					str_ends_with( $fileName, '/' ) ? Item::TYPE_FOLDER : Item::TYPE_FILE,
					$fileName,
					(int) $content->Size,
					(string) $content->LastModified,
					trim( (string) $content->ETag, '"' )
				);
			}

			$isTruncated	= strtolower( trim( (string) $xml->IsTruncated ) );
			if( !isset( $xml->IsTruncated ) || !in_array( $isTruncated, ['true', 'false'], TRUE ) )
				throw new RuntimeException( 'Invalid S3 XML response.' );
			if( 'false' === $isTruncated )
				break;

			$nextToken	= (string) $xml->NextContinuationToken;
			if( '' === $nextToken || isset( $seenContinuationTokens[$nextToken] ) )
				throw new RuntimeException( 'Invalid S3 pagination response.' );

			$seenContinuationTokens[$nextToken] = TRUE;
			$continuationToken = $nextToken;
		}
		while( TRUE );
		return $objects;
	}

	/**
	 *	Checks whether one client's prefix is located within the other one's, in the same bucket and service.
	 *	Clients with identical prefix address the same objects and are not meant.
	 *
	 *	@param		Client		$client		Client to compare with
	 *	@return		bool		Whether one client addresses a part of the other one's objects
	 */
	public function isNestedWith( Client $client ): bool
	{
		if( $this->prefix === $client->prefix )
			return FALSE;
		if( $this->connection->getBucket() !== $client->connection->getBucket() )
			return FALSE;
		if( strtolower( $this->connection->getEndpoint() ) !== strtolower( $client->connection->getEndpoint() ) )
			return FALSE;
		return str_starts_with( $this->prefix, $client->prefix ) || str_starts_with( $client->prefix, $this->prefix );
	}

	/**
	 *	Stores an object's contents beneath this client's prefix.
	 *
	 *	@param		string		$key			Object key relative to the configured prefix
	 *	@param		string		$content		Object contents
	 *	@param		string		$contentType	MIME type sent with the upload
	 *	@throws		RuntimeException	If the S3 request fails
	 */
	public function put( string $key, string $content, string $contentType = 'application/octet-stream' ): void
	{
		$this->connection->request( 'PUT', $this->prefix.$key, $content, ['Content-Type' => $contentType] );
	}

	/**
	 *	Sets the key prefix applied to subsequent object operations.
	 *
	 *	A non-empty prefix is normalized to end with one slash; an empty prefix addresses the
	 *	entire bucket.
	 *
	 *	@param		string		$prefix		Prefix to apply to object keys
	 *	@return		static		This client
	 */
	public function setPrefix( string $prefix = '' ): static
	{
		if( '' !== $prefix )
			$prefix	= rtrim( $prefix, '/' ).'/';
		$this->prefix	= $prefix;
		return $this;
	}
}