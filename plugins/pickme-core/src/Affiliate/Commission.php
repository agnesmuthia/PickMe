<?php
declare(strict_types=1);

namespace PickMe\Core\Affiliate;

/** Perkiraan komisi per pesanan. Batas hanya berlaku untuk komisi dasar, bukan Komisi XTRA. */
final readonly class Commission {
	private function __construct(
		public int $base,
		public int $xtra,
		public int $total,
		public bool $capped,
	) {}

	public static function estimate( int $price, float $base_rate, float $xtra_rate = 0.0, ?int $cap = null ): self {
		$raw  = (int) floor( round( $price * $base_rate / 100, 4 ) );
		$base = null === $cap ? $raw : min( $raw, $cap );
		$xtra = (int) floor( round( $price * $xtra_rate / 100, 4 ) );
		return new self( $base, $xtra, $base + $xtra, $base < $raw );
	}

	public function for_orders( int $orders ): int {
		return $this->total * max( 0, $orders );
	}
}
