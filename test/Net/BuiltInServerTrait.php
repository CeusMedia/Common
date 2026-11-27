<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest\Net;

/**
 *	Starts PHP's built-in web server on a free local port, for tests of HTTP clients.
 *	It serves the files of a document root and/or runs a router script.
 *	The server runs once per test class. If it can not be started, $url stays empty and tests should be skipped.
 *	@package		Tests.Net
 */
trait BuiltInServerTrait
{
	/** @var resource|NULL */
	protected static $process		= NULL;

	/** @var string Base URL of server, like http://127.0.0.1:12345/, empty if not started */
	protected static string $url	= '';

	/**
	 *	@param		string|NULL		$routerScript		Router script handling all requests
	 *	@param		string|NULL		$documentRoot		Folder of files to serve, default: current folder
	 */
	protected static function startServer( ?string $routerScript = NULL, ?string $documentRoot = NULL ): void
	{
		if( !extension_loaded( 'curl' ) || !function_exists( 'proc_open' ) )
			return;
		$socket	= @stream_socket_server( 'tcp://127.0.0.1:0' );
		if( FALSE === $socket )
			return;
		$address	= (string) stream_socket_get_name( $socket, FALSE );
		fclose( $socket );
		$port		= (int) substr( $address, strrpos( $address, ':' ) + 1 );

		$command	= [PHP_BINARY, '-S', '127.0.0.1:'.$port];
		if( NULL !== $documentRoot )
			array_push( $command, '-t', $documentRoot );
		if( NULL !== $routerScript )
			$command[]	= $routerScript;
		$pipes		= [];
		$process	= proc_open( $command, [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes );
		if( !is_resource( $process ) )
			return;
		for( $i = 0; $i < 50; $i++ ){
			$connection	= @fsockopen( '127.0.0.1', $port, $errorCode, $errorMessage, 0.1 );
			if( FALSE !== $connection ){
				fclose( $connection );
				self::$process	= $process;
				self::$url		= 'http://127.0.0.1:'.$port.'/';
				return;
			}
			usleep( 100_000 );
		}
		proc_terminate( $process );
		proc_close( $process );
	}

	protected static function stopServer(): void
	{
		if( is_resource( self::$process ) ){
			proc_terminate( self::$process );
			proc_close( self::$process );
		}
		self::$process	= NULL;
		self::$url		= '';
	}
}
