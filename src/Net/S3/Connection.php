<?php /** @noinspection PhpComposerExtensionStubsInspection */
declare(strict_types=1);

/**
 *	Signed connection to an S3-compatible service.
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

use InvalidArgumentException;
use RuntimeException;

/**
 *	Sends authenticated HTTP requests to an S3-compatible bucket using AWS Signature Version 4.
 *	@category		Library
 *	@package		CeusMedia_Common_Net_S3
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
class Connection
{
	private string $endpoint;
	private string $bucket;
	private string $region;
	private string $accessKey;
	private string $secretKey;

	/**
	 *	Creates a bucket connection and validates the S3 service endpoint.
	 *
	 *	@param		string		$endpoint	HTTPS base URL of the S3 service
	 *	@param		string		$bucket		Bucket name
	 *	@param		string		$accessKey	Access key used for request signing
	 *	@param		string		$secretKey	Secret key used for request signing
	 *	@param		string		$region		Signing region, defaulting to `us-east-1`
	 *	@throws		InvalidArgumentException	If the endpoint is not a valid HTTPS URL
	 */
	public function __construct(
		string $endpoint,
		string $bucket,
		string $accessKey,
		string $secretKey,
		string $region = 'us-east-1'
	)
	{
		$this->checkEndpoint( $endpoint );

		$this->endpoint		= rtrim( $endpoint, '/' );
		$this->bucket		= $bucket;
		$this->accessKey	= $accessKey;
		$this->secretKey	= $secretKey;
		$this->region		= $region;
	}

	/**
	 *	Returns the configured bucket name.
	 *
	 *	@return		string		Bucket name
	 */
	public function getBucket(): string
	{
		return $this->bucket;
	}

	/**
	 *	Returns the normalized S3 service endpoint.
	 *
	 *	@return		string		Endpoint without trailing slashes
	 */
	public function getEndpoint(): string
	{
		return $this->endpoint;
	}

	/**
	 *	Returns the configured request-signing region.
	 *
	 *	@return		string		AWS region name
	 */
	public function getRegion(): string
	{
		return $this->region;
	}

	/**
	 *	Signs and sends an HTTP request to an object or to the bucket itself.
	 *
	 *	Object-key path segments are URL-encoded separately, while query parameters and supplied
	 *	headers are canonicalized as part of the signature.
	 *
	 *	@param		string		$method		HTTP method to send
	 *	@param		string		$key		Object key, or an empty string for a bucket-level request
	 *	@param		string|null	$body		Optional request body
	 *	@param		array<string, string>	$headers	Additional headers to include and sign
	 *	@param		array<string, string>	$query	Query parameters to include in the canonical request
	 *	@return		string		Response body
	 *	@throws		RuntimeException	If URL construction, transport, or the HTTP response fails
	 */
	public function request( string $method, string $key, ?string $body = NULL, array $headers = [], array $query = []): string
	{
		if( '' === $method )
			throw new InvalidArgumentException( 'HTTP method cannot be empty.' );

		$url	= $this->endpoint.'/'.rawurlencode( $this->bucket );
		if( '' !== $key){
			$parts	= explode( '/', $key );
			$url	.= '/'.implode( '/', array_map( 'rawurlencode', $parts ) );
		}

		$host	= parse_url( $this->endpoint, PHP_URL_HOST );
		if( !is_string( $host ) )
			throw new RuntimeException( 'Invalid S3 request URL.' );

		$port	= parse_url( $this->endpoint, PHP_URL_PORT );

		if( is_int( $port ) )
			$host	.= ':'.$port;

		$payloadHash	= hash( 'sha256', $body ?? '' );
		$date			= gmdate( 'Ymd\THis\Z' );
		$shortDate		= gmdate( 'Ymd' );
		$headers		= array_change_key_case( $headers );

		$headers['host'] = $host;
		$headers['x-amz-date'] = $date;
		$headers['x-amz-content-sha256'] = $payloadHash;

		ksort( $headers );

		$canonicalHeaders = '';
		foreach( $headers as $name => $value )
			$canonicalHeaders .= $name.':'.trim( $value )."\n";

		$signedHeaders		= implode( ';', array_keys( $headers ) );
		$canonicalQuery		= $this->canonicalQuery( $query );
		$canonicalUri		= parse_url( $url, PHP_URL_PATH );
		if( !is_string( $canonicalUri ) )
			throw new RuntimeException( 'Invalid S3 request URL.' );

		$canonicalRequest	= implode( "\n", [
			$method,
			$canonicalUri,
			$canonicalQuery,
			$canonicalHeaders,
			$signedHeaders,
			$payloadHash
		] );

		$scope			= implode( '/', [$shortDate, $this->region, 's3', 'aws4_request'] );
		$stringToSign	= implode( "\n", [
			'AWS4-HMAC-SHA256',
			$date,
			$scope,
			hash('sha256', $canonicalRequest)
		] );

		$signature = $this->sign( $shortDate, $stringToSign );
		$headers['authorization'] =
			'AWS4-HMAC-SHA256 ' . join( ', ', [
				'Credential='.$this->accessKey.'/'.$scope,
				'SignedHeaders='.$signedHeaders,
				'Signature='.$signature
			] );

		if( '' !== $canonicalQuery )
			$url .= '?'.$canonicalQuery;

		$curl			= curl_init( $url );
		if( FALSE === $curl )
			throw new RuntimeException( 'S3 connection could not be initialized.' );

		$curlHeaders	= [];
		foreach( $headers as $name => $value )
			$curlHeaders[] = $name.': '.$value;

		curl_setopt_array( $curl, [
			CURLOPT_CUSTOMREQUEST	=> $method,
			CURLOPT_HTTPHEADER		=> $curlHeaders,
			CURLOPT_RETURNTRANSFER	=> TRUE,
			CURLOPT_HEADER			=> FALSE,
			CURLOPT_POSTFIELDS		=> $body ?? '',
			CURLOPT_CONNECTTIMEOUT	=> 10,
			CURLOPT_TIMEOUT			=> 60,
		] );

		$response	= curl_exec( $curl );
		$status		= (int) curl_getinfo( $curl, CURLINFO_HTTP_CODE );
		$error		= curl_error( $curl );

		if( !is_string( $response ) )
			throw new RuntimeException( 'S3 connection failed: '.$error );

		if( $status < 200 || $status >= 300 )
			throw new RuntimeException(
				"S3 request failed with HTTP status $status.",
				$status
			);

		return $response;
	}


	//  --  PROTECTED  --  //


	/**
	 *	Ensures that an endpoint is a valid HTTPS URL without embedded credentials or query data.
	 *
	 *	@param		string		$endpoint	Endpoint URL to validate
	 *	@throws		InvalidArgumentException	If the endpoint is not allowed
	 */
	protected function checkEndpoint( string $endpoint ): void
	{
		$endpointParts	= parse_url( $endpoint );
		if(
			FALSE === $endpointParts
			|| 'https' !== strtolower( $endpointParts['scheme'] ?? '' )
			|| !isset( $endpointParts['host'] )
			|| '' === $endpointParts['host']
			|| array_key_exists( 'user', $endpointParts )
			|| array_key_exists( 'pass', $endpointParts )
			|| array_key_exists( 'query', $endpointParts )
			|| array_key_exists( 'fragment', $endpointParts )
			|| FALSE === filter_var( $endpoint, FILTER_VALIDATE_URL )
		)
			throw new InvalidArgumentException( 'S3 endpoint must be a valid HTTPS URL without credentials, query, or fragment.' );
	}

	/**
	 *	Encodes and sorts query parameters for AWS Signature Version 4.
	 *
	 *	@param		array<string, string>	$query	Query parameters
	 *	@return		string		Canonical query string without a leading question mark
	 */
	protected function canonicalQuery( array $query ): string
	{
		$encoded	= [];
		$parts		= [];
		foreach( $query as $key => $value )
			$encoded[rawurlencode( $key )] = rawurlencode( $value );

		ksort( $encoded );
		foreach( $encoded as $key => $value )
			$parts[]	= $key.'='.$value;
		return implode( '&', $parts );
	}

	/**
	 *	Derives the AWS signing key and calculates the request signature.
	 *
	 *	@param		string		$date		Request date in `Ymd` format
	 *	@param		string		$stringToSign	Canonical string to sign
	 *	@return		string		Lowercase hexadecimal signature
	 */
	protected function sign( string $date, string $stringToSign ): string
	{
		$kDate		= $this->hashBinary( $date, 'AWS4'.$this->secretKey );
		$kRegion	= $this->hashBinary( $this->region, $kDate );
		$kService	= $this->hashBinary( 's3', $kRegion );
		$kSigning	= $this->hashBinary( 'aws4_request', $kService );
		return hash_hmac( 'sha256', $stringToSign, $kSigning );
	}

	/**
	 *	Calculates a binary HMAC-SHA256 value for the signing-key derivation chain.
	 *
	 *	@param		string		$data		Data to hash
	 *	@param		string		$key		Binary or textual HMAC key
	 *	@return		string		Binary SHA-256 HMAC value
	 */
	protected function hashBinary( string $data, string $key ): string
	{
		return hash_hmac( 'sha256', $data, $key, TRUE );
	}
}