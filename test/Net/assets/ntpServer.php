<?php
//  Minimal NTP server for AtomTimeTest: prints its UDP port, then answers requests with the current time.
//  Argument 1: number of requests to answer, argument 2: offset in seconds added to the time sent.
$socket	= stream_socket_server( 'udp://127.0.0.1:0', $errorCode, $errorMessage, STREAM_SERVER_BIND );
if( FALSE === $socket )
	exit( 1 );
$address	= (string) stream_socket_get_name( $socket, FALSE );
echo substr( $address, strrpos( $address, ':' ) + 1 ).PHP_EOL;
flush();
$requests	= (int) ( $argv[1] ?? 1 );
$offset		= (int) ( $argv[2] ?? 0 );
for( $i = 0; $i < $requests; $i++ ){
	$request	= stream_socket_recvfrom( $socket, 48, 0, $peer );
	if( FALSE === $request || '' === $request )
		continue;
	$seconds	= time() + $offset + 2_208_988_800;
	//  words: header, root delay, root dispersion, reference id, reference, originate, receive and transmit timestamp
	$response	= pack( 'N12', 0x1C030000, 0, 0, 0, $seconds, 0, 0, 0, $seconds, 0, $seconds, 0 );
	stream_socket_sendto( $socket, $response, 0, $peer );
}
