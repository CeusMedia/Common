<?php
//  Router script for PHP's built-in web server, used by CURLTest.
$path	= parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
if( '/redirect-file' === $path ){
	header( 'Location: file://localhost'.__FILE__, TRUE, 302 );
	exit;
}
if( '/headers' === $path ){
	header( 'X-Test: first' );
	header( 'x-test: second', FALSE );
	header( 'X-Other: value: with colon' );
}
if( '/binary' === $path ){
	header( 'Content-Type: application/octet-stream' );
	echo implode( array_map( 'chr', range( 0, 255 ) ) )."\xC3\xE2\x82";
	exit;
}
if( '/not-found' === $path ){
	http_response_code( 404 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo 'not found';
	exit;
}
header( 'Content-Type: text/plain; charset=utf-8' );
echo 'hello';
