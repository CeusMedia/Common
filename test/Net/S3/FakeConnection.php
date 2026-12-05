<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\Net\S3;

use CeusMedia\Common\Net\S3\Connection;
use RuntimeException;

class FakeConnection extends Connection
{
	/** @var list<array{method:string,key:string,body:?string,headers:array,query:array}> */
	public array $requests = [];

	/**
	 * @param list<string|RuntimeException> $responses
	 */
	public function __construct( private array $responses = [] )
	{
		parent::__construct( 'https://s3.example.test', 'bucket', 'access-key', 'secret-key' );
	}

	public function request(
		string $method,
		string $key,
		?string $body = NULL,
		array $headers = [],
		array $query = []
	): string
	{
		$this->requests[] = compact( 'method', 'key', 'body', 'headers', 'query' );
		$response = array_shift( $this->responses );
		if( $response instanceof RuntimeException )
			throw $response;
		return $response ?? '';
	}
}