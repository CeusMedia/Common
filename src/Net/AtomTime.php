<?php /** @noinspection PhpUnused */

declare(strict_types=1);

/** @noinspection PhpMultipleClassDeclarationsInspection */

/**
 *	Connects Server to request Atom Time.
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

use CeusMedia\Common\Exception\IO as IoException;
use DateTime;
use DateTimeZone;

/**
 *	Connects Server to request Atom Time.
 *	@category		Library
 *	@package		CeusMedia_Common_Net
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2007-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 *	@see			https://www.ntp-server.de/ntp-server-deutschland/
 *	@see			https://timetoolsltd.com/information/public-ntp-server/
 *	@see			https://github.com/bt51/ntp
 */
class AtomTime
{
	/**	@var		string				$hostName		Host name or IP of NTP server */
	protected static string $hostName	= 'ptbtime1.ptb.de';

	/**	@var		integer				$hostPort		UDP port of NTP server */
	protected static int $hostPort		= 123;

	/**	@var		integer				$timeout		Seconds to wait for response */
	protected static int $timeout		= 5;

	/**
	 *	@param		DateTimeZone|NULL		$dateTimeZone
	 *	@return		DateTime
	 *	@throws		IoException
	 */
	public static function get( ?DateTimeZone $dateTimeZone = NULL ): DateTime
	{
		$hostIp		= 'udp://' . gethostbyname( self::$hostName );
		$resource	= @fsockopen( $hostIp, self::$hostPort, $errNumber, $errMessage, self::$timeout );
		if( !$resource )
			throw new IoException( 'Connecting time server '.self::$hostName.' failed: '.$errMessage );
		stream_set_timeout( $resource, self::$timeout );

		//  NTP request: version 3, mode 3 (client)
		$sent		= @fwrite( $resource, chr( 0x1B ) . str_repeat( chr( 0x00 ), 47 ) );
		$response	= FALSE !== $sent ? @fread( $resource, 48 ) : FALSE;
		$timedOut	= stream_get_meta_data( $resource )['timed_out'];
		fclose( $resource );
		if( $timedOut )
			throw new IoException( 'No response from time server '.self::$hostName.' within '.self::$timeout.' seconds' );
		if( FALSE === $response || 48 > strlen( $response ) )
			throw new IoException( 'Invalid response from time server '.self::$hostName );
		$data = unpack( 'N12', $response );
		if( FALSE === $data )
			throw new IoException( 'Invalid response from time server '.self::$hostName );
		$time = sprintf( '%u', $data[9] ) - 2_208_988_800;
		$dateTime = DateTime::createFromFormat('U', (string) $time, new DateTimeZone('UTC'));
		if( FALSE === $dateTime )
			throw new IoException( 'Invalid time received from time server '.self::$hostName );
		if( $dateTimeZone !== NULL )
			$dateTime->setTimezone( $dateTimeZone );
		return $dateTime;
	}

	/**
	 *	Sets NTP server to request, default: ptbtime1.ptb.de, port 123.
	 *	@access		public
	 *	@static
	 *	@param		string		$hostName		Host name or IP of NTP server
	 *	@param		integer		$port			UDP port of NTP server
	 *	@param		integer		$timeout		Seconds to wait for response, at least 1
	 *	@return		void
	 */
	public static function setServer( string $hostName, int $port = 123, int $timeout = 5 ): void
	{
		self::$hostName	= $hostName;
		self::$hostPort	= $port;
		self::$timeout	= max( 1, $timeout );
	}

	/**
	 *	Returns timestamp.
	 *	@access		public
	 *	@static
	 *	@param		DateTimeZone|NULL		$dateTimeZone
	 *	@return		int
	 *	@throws		IoException
	 */
	public static function getTimestamp( ?DateTimeZone $dateTimeZone = NULL ): int
	{
		$dateTime	= self::get( $dateTimeZone );
		return (int) $dateTime->format( 'U' );
	}

	/**
	 *	Returns date as formatted string.
	 *	@access		public
	 *	@static
	 *	@param		string				$format			Date format
	 *	@param		DateTimeZone|NULL	$dateTimeZone
	 *	@return		string
	 *	@throws		IoException
	 */
	public static function getDate( string $format = "d.m.Y - H:i:s", ?DateTimeZone $dateTimeZone = NULL ): string
	{
		return date( $format, self::getTimestamp( $dateTimeZone )  );
	}
}
