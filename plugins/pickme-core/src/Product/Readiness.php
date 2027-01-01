<?php
declare(strict_types=1);

namespace PickMe\Core\Product;

defined( 'ABSPATH' ) || exit;

/** Memeriksa apa saja yang masih kurang dari sebuah produk. */
final class Readiness {
	/** @return array<string, bool> Nama bagian ke statusnya. */
	public static function check( int $id ): array {
		$offer = Offers::for_product( $id )[0] ?? null;
		$has   = static fn ( string $taxonomy ): bool => is_array( get_the_terms( $id, $taxonomy ) );
		return array(
			'Tautan toko'                 => '' !== ( $offer['url'] ?? '' ),
			'Harga yang baru dicek'       => null !== ( $offer['price'] ?? null ) && ! Offers::is_stale( $offer['price_checked'] ),
			'Foto produk'                 => has_post_thumbnail( $id ),
			'Kategori'                    => $has( Types::CATEGORY ),
			'Ringkasan'                   => '' !== Details::text( $id, 'summary' ),
			'Pilih kalau dan lewati kalau' => '' !== Details::text( $id, 'pick_if' ) && '' !== Details::text( $id, 'skip_if' ),
			'Kelebihan dan kekurangan'    => array() !== Details::list( $id, 'pros' ) && array() !== Details::list( $id, 'cons' ),
			'Kebutuhan pembaca'           => $has( Types::NEED ),
		);
	}
}
