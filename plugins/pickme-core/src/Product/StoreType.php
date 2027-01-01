<?php
declare(strict_types=1);

namespace PickMe\Core\Product;

enum StoreType: string {
	case Mall        = 'mall';
	case StarPlus    = 'star_plus';
	case Star        = 'star';
	case Supermarket = 'supermarket';
	case Regular     = 'regular';

	public function label(): string {
		return match ( $this ) {
			self::Mall        => 'Mall',
			self::StarPlus    => 'Star+',
			self::Star        => 'Star',
			self::Supermarket => 'Supermarket',
			self::Regular     => 'Toko biasa',
		};
	}

	/** Komisi hanya berlaku untuk produk dari empat jenis toko pertama. */
	public function earns_commission(): bool {
		return self::Regular !== $this;
	}

	public static function guess( string $text ): ?self {
		$key = str_replace( array( ' seller', '-', ' ' ), array( '', '_', '_' ), strtolower( trim( $text ) ) );
		return self::tryFrom( $key ) ?? match ( $key ) {
			'star+'                        => self::StarPlus,
			'toko_biasa', 'biasa'          => self::Regular,
			default                        => null,
		};
	}
}
