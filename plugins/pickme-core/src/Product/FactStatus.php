<?php
declare(strict_types=1);

namespace PickMe\Core\Product;

enum FactStatus: string {
	case Verified = 'verified';
	case Review   = 'review';
	case Missing  = 'missing';
	case Outdated = 'outdated';

	public function label(): string {
		return match ( $this ) {
			self::Verified => 'Terverifikasi',
			self::Review   => 'Perlu ditinjau',
			self::Missing  => 'Sumber tidak ada',
			self::Outdated => 'Kedaluwarsa',
		};
	}

	/** Data tanpa nilai atau sumber tidak boleh berstatus terverifikasi. */
	public static function resolve( string $wanted, string $value, string $source ): self {
		if ( '' === $value || '' === $source ) {
			return self::Missing;
		}
		return self::tryFrom( $wanted ) ?? self::Review;
	}
}
