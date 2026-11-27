<?php
/** @noinspection PhpIllegalPsrClassPathInspection */
/** @noinspection PhpMultipleClassDeclarationsInspection */
/** @noinspection PhpUnhandledExceptionInspection */
/** @noinspection PhpDocMissingThrowsInspection */

declare( strict_types = 1 );

/**
 *	TestUnit of Alg_Parcel_Packer.
 *	@package		Tests.alg.parcel
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */

namespace CeusMedia\CommonTest\Alg\Parcel;

use CeusMedia\Common\Alg\Parcel\Packer as ParcelPacker;
use CeusMedia\Common\Alg\Parcel\Packet;
use CeusMedia\CommonTest\BaseCase;
use InvalidArgumentException;
use OutOfRangeException;

/**
 *	TestUnit of Alg_Parcel_Packer.
 *	@package		Tests.alg.parcel
 *	@author			Christian Würker <christian.wuerker@ceusmedia.de>
 */
class PackerTest extends BaseCase
{
	protected $packer;

	protected $articles;
	protected $packets;
	protected $volumes;

	/**
	 *	Setup for every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function setUp(): void
	{
		$this->articles	= array(
			'a',
			'b',
			'c'
		);
		$this->packets	= array(
			'S'	=> 2,
			'M'	=> 5,
			'L'	=> 8
		);
		$this->volumes	= array(
			'S'	=> array(
				'a'	=> 0.4,
				'b'	=> 0.8,
				'c'	=> 2
			),
			'M'	=> array(
				'a'	=> 0.2,
				'b'	=> 0.4,
				'c'	=> 1.0
			),
			'L'	=> array(
				'a'	=> 0.1,
				'b'	=> 0.2,
				'c'	=> 0.5
			)
		);
		$this->packer	= new ParcelPacker( $this->packets, $this->articles, $this->volumes );
	}

	/**
	 *	Cleanup after every Test.
	 *	@access		public
	 *	@return		void
	 */
	public function tearDown(): void
	{
	}

	/**
	 *	Tests Method '__construct'.
	 *	@access		public
	 *	@return		void
	 */
	public function testConstruct()
	{
		$packer		= new ParcelPacker();
		self::assertEquals( [], $packer->calculatePackage( [] ) );
		self::assertEquals( 0, $packer->calculatePrice( [] ) );

		//  packet definitions are sorted by price, so order of definition does not matter
		$packets	= array_reverse( $this->packets, TRUE );
		$packer		= new ParcelPacker( $packets, $this->articles, $this->volumes );
		$articles	= ['a' => 2, 'b' => 2, 'c' => 1];
		$assertion	= $this->getPacketNames( $this->packer->calculatePackage( $articles ) );
		$creation	= $this->getPacketNames( $packer->calculatePackage( $articles ) );
		self::assertEquals( $assertion, $creation );
		self::assertEquals( 10, $packer->calculatePrice( $articles ) );
	}

	/**
	 *	Tests Method 'calculatePackage'.
	 *	@access		public
	 *	@return		void
	 */
	public function testCalculatePackage()
	{
		$packets	= $this->packer->calculatePackage( ['a' => 1] );
		self::assertCount( 1, $packets );
		self::assertInstanceOf( Packet::class, $packets[0] );
		self::assertEquals( 'S', $packets[0]->getName() );
		self::assertEquals( ['a' => 1], $packets[0]->getArticles() );
		self::assertEqualsWithDelta( 0.4, $packets[0]->getVolume(), 0.0001 );

		//  articles without quantity are ignored
		$packets	= $this->packer->calculatePackage( ['a' => 0, 'b' => 1] );
		self::assertCount( 1, $packets );
		self::assertEquals( 'S', $packets[0]->getName() );
		self::assertEquals( ['b' => 1], $packets[0]->getArticles() );

		//  packet is resized to fit all articles
		$packets	= $this->packer->calculatePackage( ['a' => 1, 'b' => 1, 'c' => 1] );
		self::assertCount( 1, $packets );
		self::assertEquals( 'L', $packets[0]->getName() );
		self::assertEquals( ['a' => 1, 'b' => 1, 'c' => 1], $packets[0]->getArticles() );
		self::assertEqualsWithDelta( 0.8, $packets[0]->getVolume(), 0.0001 );

		//  second packet is added if largest packet is full
		$packets	= $this->packer->calculatePackage( ['a' => 2, 'b' => 2, 'c' => 1] );
		self::assertEquals( ['L', 'S'], $this->getPacketNames( $packets ) );
		self::assertEquals( ['a' => 1, 'b' => 2, 'c' => 1], $packets[0]->getArticles() );
		self::assertEqualsWithDelta( 1.0, $packets[0]->getVolume(), 0.0001 );
		self::assertEquals( ['a' => 1], $packets[1]->getArticles() );

		$packets	= $this->packer->calculatePackage( ['c' => 3] );
		self::assertEquals( ['L', 'M'], $this->getPacketNames( $packets ) );
		self::assertEquals( ['c' => 2], $packets[0]->getArticles() );
		self::assertEquals( ['c' => 1], $packets[1]->getArticles() );

		self::assertEquals( [], $this->packer->calculatePackage( [] ) );
	}

	/**
	 *	Regression test: resizing a packet must not loop forever if the next larger packet
	 *	still cannot hold the article.
	 *	@access		public
	 *	@return		void
	 */
	public function testCalculatePackageResizesOverMultiplePacketSizes()
	{
		$packets	= ['small' => 1, 'medium' => 2, 'large' => 3];
		$volumes	= [
			'small'		=> ['a' => 0.6],
			'medium'	=> ['a' => 0.55],
			'large'		=> ['a' => 0.3],
		];
		$packer		= new ParcelPacker( $packets, ['a'], $volumes );

		//  safety net: abort instead of hanging the test run if the endless loop returns
		set_time_limit( 10 );
		try{
			$result	= $packer->calculatePackage( ['a' => 2] );
		}
		finally{
			set_time_limit( 0 );
		}
		self::assertCount( 1, $result );
		self::assertEquals( 'large', $result[0]->getName() );
		self::assertEquals( ['a' => 2], $result[0]->getArticles() );
		self::assertEqualsWithDelta( 0.6, $result[0]->getVolume(), 0.0001 );
		self::assertEquals( 3, $packer->calculatePriceFromPackage( $result ) );
	}

	/**
	 *	Tests Exception of Method 'calculatePackage' for article without defined volume.
	 *	@access		public
	 *	@return		void
	 */
	public function testCalculatePackageExceptionUnknownArticle()
	{
		$this->expectException( InvalidArgumentException::class );
		$this->packer->calculatePackage( ['x' => 1] );
	}

	/**
	 *	Tests Exception of Method 'calculatePackage' for article fitting into no packet.
	 *	@access		public
	 *	@return		void
	 */
	public function testCalculatePackageExceptionArticleTooLarge()
	{
		$packer		= new ParcelPacker( ['S' => 1, 'M' => 2], ['a'], ['S' => ['a' => 2.0], 'M' => ['a' => 1.5]] );
		$this->expectException( OutOfRangeException::class );
		$packer->calculatePackage( ['a' => 1] );
	}

	/**
	 *	Tests Method 'calculatePrice'.
	 *	@access		public
	 *	@return		void
	 */
	public function testCalculatePrice()
	{
		$articles	= array(
			'a'	=> 1,
			'b'	=> 1,
			'c'	=> 1,
		);
		$assertion	= 8;
		$creation	= $this->packer->calculatePrice( $articles );
		self::assertEquals( $assertion, $creation );

		$articles	= array(
			'a'	=> 2,
			'b'	=> 2,
			'c'	=> 1,
		);
		$assertion	= 10;
		$creation	= $this->packer->calculatePrice( $articles );
		self::assertEquals( $assertion, $creation );
	}

	/**
	 *	Tests Method 'calculatePriceFromPackage'.
	 *	@access		public
	 *	@return		void
	 */
	public function testCalculatePriceFromPackage()
	{
		$packets	= [new Packet( 'S' ), new Packet( 'L' ), new Packet( 'L' )];
		self::assertEquals( 18, $this->packer->calculatePriceFromPackage( $packets ) );
		self::assertEquals( 0, $this->packer->calculatePriceFromPackage( [] ) );
	}

	/**
	 *	Tests Method 'getPacket'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetPacket()
	{
		$packets	= $this->packer->calculatePackage( ['a' => 2, 'b' => 2, 'c' => 1] );
		self::assertSame( $packets[0], $this->packer->getPacket( 0 ) );
		self::assertSame( $packets[1], $this->packer->getPacket( 1 ) );
	}

	/**
	 *	Tests Exception of Method 'getPacket'.
	 *	@access		public
	 *	@return		void
	 */
	public function testGetPacketException()
	{
		$this->packer->calculatePackage( ['a' => 1] );
		$this->expectException( OutOfRangeException::class );
		$this->packer->getPacket( 1 );
	}

	/**
	 *	Tests Exception of Method 'replacePacket'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReplacePacketException()
	{
		$this->expectException( OutOfRangeException::class );
		$this->packer->replacePacket( 0, new Packet( 'S' ) );
	}

	/**
	 *	Tests Method 'replacePacket'.
	 *	@access		public
	 *	@return		void
	 */
	public function testReplacePacket()
	{
		$this->packer->calculatePackage( ['a' => 1] );
		$packet		= new Packet( 'M' );
		$packet->addArticle( 'a', 0.2 );

		$creation	= $this->packer->replacePacket( 0, $packet );
		self::assertSame( $this->packer, $creation );
		self::assertSame( $packet, $this->packer->getPacket( 0 ) );
	}

	/**
	 *	Returns names of packets in packet list.
	 *	@param		Packet[]	$packets
	 *	@return		string[]
	 */
	protected function getPacketNames( array $packets ): array
	{
		return array_map( static function( Packet $packet ): string {
			return $packet->getName();
		}, $packets );
	}
}
