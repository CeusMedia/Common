<?php
declare( strict_types = 1 );

namespace CeusMedia\CommonTest;

use CeusMedia\Common\ADT\URL;
use CeusMedia\Common\Alg\Crypt\PasswordStrength;
use CeusMedia\Common\Net\API\DDNSS;
use CeusMedia\Common\Net\API\Dyn;
use CeusMedia\Common\Net\API\Google\Request as GoogleRequest;
use CeusMedia\Common\Net\API\Gravatar;
use CeusMedia\Common\Net\FTP\Client as FtpClient;
use CeusMedia\Common\Net\FTP\Connection as FtpConnection;
use CeusMedia\Common\Net\HTTP\CrossDomainProxy;
use CeusMedia\Common\Net\HTTP\Reader as HttpReader;
use CeusMedia\Common\Net\Reader;
use CeusMedia\Common\Net\SVN\Client as SvnClient;
use CeusMedia\Common\Net\XMPP\MessageSender;
use CeusMedia\Common\Net\XMPP\XMPPHP\XMPP;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use RuntimeException;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 *	Ensures that passwords, keys and credentials are marked as sensitive parameters,
 *	so they are hidden in stack traces and logs.
 *	@package		Tests
 */
class SensitiveParameterTest extends BaseCase
{
	/**
	 *	@return		array<string,array{class-string,string,string}>
	 */
	public static function provideSensitiveParameters(): array
	{
		$list	= [
			[PasswordStrength::class, 'getScore', 'password'],
			[PasswordStrength::class, 'getStrength', 'password'],
			[Reader::class, 'setBasicAuth', 'password'],
			[Reader::class, 'setProxy', 'auth'],
			[HttpReader::class, 'setBasicAuth', 'password'],
			[HttpReader::class, 'setProxy', 'auth'],
			[MessageSender::class, 'connect', 'password'],
			[XMPP::class, '__construct', 'password'],
			[CrossDomainProxy::class, '__construct', 'password'],
			[CrossDomainProxy::class, 'requestUrl', 'password'],
			[DDNSS::class, 'update', 'key'],
			[Dyn::class, 'update', 'password'],
			[Gravatar::class, 'callXmlRpc', 'arguments'],
			[Gravatar::class, 'exists', 'password'],
			[Gravatar::class, 'listAddresses', 'password'],
			[Gravatar::class, 'listImages', 'password'],
			[Gravatar::class, 'removeImage', 'password'],
			[Gravatar::class, 'saveImage', 'password'],
			[Gravatar::class, 'saveImageFromUrl', 'password'],
			[Gravatar::class, 'setAddressImage', 'password'],
			[Gravatar::class, 'unsetAddressImage', 'password'],
			[GoogleRequest::class, '__construct', 'apiKey'],
			[SvnClient::class, 'authenticate', 'password'],
			[FtpConnection::class, 'login', 'password'],
			[FtpClient::class, '__construct', 'password'],
			[URL::class, 'setAuth', 'password'],
			[URL::class, 'setHost', 'password'],
			[URL::class, 'setPassword', 'password'],
		];
		$cases	= [];
		foreach( $list as [$class, $method, $parameter] )
			$cases[$class.'::'.$method.'($'.$parameter.')']	= [$class, $method, $parameter];
		return $cases;
	}

	#[DataProvider( 'provideSensitiveParameters' )]
	public function testParameterIsMarkedSensitive( string $class, string $method, string $parameter ): void
	{
		$found	= FALSE;
		foreach( ( new ReflectionMethod( $class, $method ) )->getParameters() as $reflection ){
			if( $reflection->getName() !== $parameter )
				continue;
			$found	= TRUE;
			self::assertNotEmpty( $reflection->getAttributes( SensitiveParameter::class ) );
		}
		self::assertTrue( $found, 'Parameter $'.$parameter.' not found' );
	}

	public function testPasswordIsHiddenInStackTrace(): void
	{
		$connection	= ( new ReflectionClass( FtpConnection::class ) )->newInstanceWithoutConstructor();
		try{
			$connection->login( 'user', 'secret-password' );
			self::fail( 'Exception expected' );
		}
		catch( RuntimeException $e ){
			$frame	= array_values( array_filter( $e->getTrace(), static fn( array $frame ): bool => 'login' === $frame['function'] ) )[0] ?? NULL;
			if( NULL === $frame || !array_key_exists( 'args', $frame ) )
				self::markTestSkipped( 'Arguments are not included in stack traces (zend.exception_ignore_args)' );
			self::assertInstanceOf( SensitiveParameterValue::class, $frame['args'][1] );
			self::assertStringNotContainsString( 'secret-password', print_r( $e->getTrace(), TRUE ) );
		}
	}
}
