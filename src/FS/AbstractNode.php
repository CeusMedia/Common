<?php /** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

/**
 *	...
 *	@category		Library
 *	@package		CeusMedia_Common_FS
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2018-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */

namespace CeusMedia\Common\FS;

/**
 *	...
 *	@category		Library
 *	@package		CeusMedia_Common_FS
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 *	@copyright		2018-2026 Christian Würker
 *	@license		https://www.gnu.org/licenses/gpl-3.0.txt GPL 3
 *	@link			https://github.com/CeusMedia/Common
 */
abstract class AbstractNode
{
	public string $pathName {
		set {
			$value	= trim( $value );
			if( $value !== '/' )
				$value	= rtrim( $value, '/' );
			$this->pathName	= $value;
		}
	}

	/**
	 *	Static constructor.
	 *	@param		string		$pathName
	 *	@return		static
	 */
	public static function new( string $pathName ): static
	{
		$className	= static::class;
		return new $className( $pathName );
	}

	public function __construct( string $pathName )
	{
		$this->setPathName( $pathName );
	}

	public function getName(): string
	{
		return pathinfo( $this->pathName, PATHINFO_BASENAME );
	}

	public function getPathName(): string
	{
		return $this->pathName;
	}

	public function setPathName( string $pathName ): self
	{
		$this->pathName	= $pathName;
		return $this;
	}
}
