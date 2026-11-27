<?php
//  Router script for PHP's built-in web server, used by ReaderTest.
$path	= parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
if( '/binary' === $path ){
	//  all byte values and an incomplete UTF-8 sequence, to detect multibyte handling of binary content
	header( 'Content-Type: application/octet-stream' );
	echo implode( array_map( 'chr', range( 0, 255 ) ) )."\xC3\r\n\r\nHTTP/1.1 200 OK\r\n\xE2\x82";
	exit;
}
if( '/not-found' === $path ){
	http_response_code( 404 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo 'not found';
	exit;
}
header( 'Content-Type: text/plain; charset=utf-8' );
header( 'X-Test: '.( $_SERVER['HTTP_X_REQUEST'] ?? 'none' ) );
header( 'X-Method: '.$_SERVER['REQUEST_METHOD'] );
if( 'POST' === $_SERVER['REQUEST_METHOD'] )
	echo 'posted:'.( $_POST['key'] ?? '' );
else
	echo 'hello';
