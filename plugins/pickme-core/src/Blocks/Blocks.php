<?php
declare(strict_types=1);

namespace PickMe\Core\Blocks;

use PickMe\Core\Product\Types;
use PickMe\Core\Support\Settings;

use const PickMe\Core\DIR;
use const PickMe\Core\FILE;
use const PickMe\Core\VERSION;

defined( 'ABSPATH' ) || exit;

/** Blok artikel: kotak produk, tabel perbandingan, dan pengungkapan afiliasi. */
final class Blocks {
	public static function register(): void {
		add_action( 'init', self::register_blocks( ... ) );
		add_filter( 'block_categories_all', static fn ( array $list ): array => array( array( 'slug' => 'pickme', 'title' => 'PickMe' ), ...$list ) );
	}

	public static function register_blocks(): void {
		wp_register_script( 'pickme-blocks', plugins_url( 'assets/blocks.js', FILE ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-core-data', 'wp-data', 'wp-server-side-render', 'wp-html-entities' ), VERSION, true );
		wp_register_style( 'pickme-blocks', plugins_url( 'assets/blocks.css', FILE ), array(), VERSION );
		register_block_type( DIR . '/blocks/product', array( 'render_callback' => self::product( ... ) ) );
		register_block_type( DIR . '/blocks/compare', array( 'render_callback' => self::compare( ... ) ) );
		register_block_type( DIR . '/blocks/disclosure', array( 'render_callback' => self::disclosure( ... ) ) );
	}

	/** @return array<string, mixed>|null Produk yang boleh dilihat pembaca saat ini. */
	private static function visible( int $id ): ?array {
		if ( ! $id || Types::PRODUCT !== get_post_type( $id ) ) {
			return null;
		}
		return 'publish' === get_post_status( $id ) || current_user_can( 'edit_post', $id ) ? pickme_core_get_product( $id ) : null;
	}

	private static function note( string $text ): string {
		return current_user_can( 'edit_posts' ) ? '<p class="pickme-note">' . esc_html( $text ) . '</p>' : '';
	}

	/** @param array<string, mixed> $attrs */
	public static function product( array $attrs, string $content = '', ?\WP_Block $block = null ): string {
		$product = self::visible( (int) ( $attrs['productId'] ?? 0 ) );
		if ( ! $product ) {
			return self::note( 'Pilih produk yang sudah terbit untuk kotak ini.' );
		}
		$image   = $product['image_id'] ? wp_get_attachment_image( $product['image_id'], 'medium_large', false, array( 'alt' => $product['name'] ) ) : '';
		$verdict = '';
		foreach ( array( 'pick_if' => 'Pilih kalau', 'skip_if' => 'Lewati kalau' ) as $key => $label ) {
			if ( '' !== $product[ $key ] ) {
				$verdict .= '<p class="pickme-product__verdict"><strong>' . $label . '</strong> ' . esc_html( $product[ $key ] ) . '</p>';
			}
		}
		return sprintf(
			'<div %s>%s<div class="pickme-product__body"><h3 class="pickme-product__name"><a href="%s">%s</a></h3>%s%s%s%s</div></div>',
			get_block_wrapper_attributes( array( 'class' => 'pickme-product' ) ),
			$image ? '<div class="pickme-product__media">' . $image . '</div>' : '',
			esc_url( $product['url'] ),
			esc_html( $product['name'] ),
			'' !== $product['summary'] ? '<p class="pickme-product__summary">' . esc_html( $product['summary'] ) . '</p>' : '',
			$verdict,
			self::price( $product ),
			self::button( $product, 'kotak-produk', $block )
		);
	}

	/** @param array<string, mixed> $attrs */
	public static function compare( array $attrs, string $content = '', ?\WP_Block $block = null ): string {
		$ids      = array_slice( array_values( array_unique( array_map( intval( ... ), (array) ( $attrs['productIds'] ?? array() ) ) ) ), 0, 4 );
		$products = array_values( array_filter( array_map( self::visible( ... ), $ids ) ) );
		if ( count( $products ) < 2 ) {
			return self::note( 'Pilih 2 sampai 4 produk yang sudah terbit untuk dibandingkan.' );
		}

		$unknown = '<span class="pickme-compare__unverified">Belum diverifikasi</span>';
		$items   = static fn ( array $list ): string => $list ? '<ul><li>' . implode( '</li><li>', array_map( esc_html( ... ), $list ) ) . '</li></ul>' : $unknown;
		$text    = static fn ( string $v ): string => '' !== $v ? esc_html( $v ) : $unknown;

		$rows = array( 'Harga indikatif' => array_map( self::price( ... ), $products ) );
		foreach ( self::fact_labels( $products ) as $label ) {
			$rows[ $label ] = array_map( static fn ( array $p ): string => $text( self::fact( $p, $label ) ), $products );
		}
		$rows['Kelebihan']   = array_map( static fn ( array $p ): string => $items( $p['pros'] ), $products );
		$rows['Kekurangan']  = array_map( static fn ( array $p ): string => $items( $p['cons'] ), $products );
		$rows['Pilih kalau'] = array_map( static fn ( array $p ): string => $text( $p['pick_if'] ), $products );
		$rows['']            = array_map( static fn ( array $p ): string => self::button( $p, 'tabel-perbandingan', $block ), $products );

		$head  = '<td></td>';
		$cards = '';
		foreach ( $products as $i => $product ) {
			$name  = '<a href="' . esc_url( $product['url'] ) . '">' . esc_html( $product['name'] ) . '</a>';
			$head .= '<th scope="col">' . $name . '</th>';
			$list  = '';
			foreach ( $rows as $label => $values ) {
				$list .= '<div>' . ( '' !== $label ? '<dt class="pickme-compare__label">' . esc_html( $label ) . '</dt>' : '<dt class="screen-reader-text">Toko</dt>' ) . '<dd class="pickme-compare__value">' . $values[ $i ] . '</dd></div>';
			}
			$cards .= '<div class="pickme-compare__card"><h3>' . $name . '</h3><dl>' . $list . '</dl></div>';
		}
		$body = '';
		foreach ( $rows as $label => $values ) {
			$body .= '<tr><th scope="row" class="pickme-compare__label">' . ( '' !== $label ? esc_html( $label ) : '<span class="screen-reader-text">Toko</span>' ) . '</th><td>' . implode( '</td><td>', $values ) . '</td></tr>';
		}
		return sprintf(
			'<div %s><table class="pickme-compare__table"><thead><tr>%s</tr></thead><tbody>%s</tbody></table><div class="pickme-compare__cards">%s</div></div>',
			get_block_wrapper_attributes( array( 'class' => 'pickme-compare' ) ),
			$head,
			$body,
			$cards
		);
	}

	public static function disclosure(): string {
		return '<p ' . get_block_wrapper_attributes( array( 'class' => 'pickme-disclosure' ) ) . '>' . esc_html( (string) Settings::get( 'disclosure' ) ) . '</p>';
	}

	/**
	 * @param list<array<string, mixed>> $products
	 * @return list<string>
	 */
	private static function fact_labels( array $products ): array {
		$labels = array();
		foreach ( $products as $product ) {
			foreach ( $product['facts'] as $fact ) {
				$labels[ mb_strtolower( $fact['label'] ) ] ??= $fact['label'];
			}
		}
		return array_values( $labels );
	}

	/** @param array<string, mixed> $product */
	private static function fact( array $product, string $label ): string {
		foreach ( $product['facts'] as $fact ) {
			if ( mb_strtolower( $fact['label'] ) === mb_strtolower( $label ) ) {
				return $fact['value'];
			}
		}
		return '';
	}

	/** Harga hanya tampil bersama tanggal pemeriksaannya. @param array<string, mixed> $product */
	private static function price( array $product ): string {
		$offer = $product['offer'];
		if ( ! $offer || ! $offer['price'] || ! $offer['checked_at'] ) {
			return '<p class="pickme-product__checked">Harga belum dicek</p>';
		}
		return sprintf(
			'<p><span class="pickme-product__price">Rp%s</span> <span class="pickme-product__checked">dicek %s%s</span></p>',
			esc_html( number_format( $offer['price'], 0, ',', '.' ) ),
			esc_html( (string) mysql2date( 'j M Y', $offer['checked_at'] ) ),
			$offer['is_stale'] ? ', perlu dicek lagi' : ''
		);
	}

	/** Tautan asli dari dashboard affiliate, tanpa pengalihan. @param array<string, mixed> $product */
	private static function button( array $product, string $placement, ?\WP_Block $block ): string {
		$offer = $product['offer'];
		if ( ! $offer || '' === $offer['url'] ) {
			return '';
		}
		return sprintf(
			'<a class="pickme-product__button" href="%s" target="_blank" rel="sponsored nofollow noopener" data-pickme-offer="%d" data-pickme-post="%d" data-pickme-placement="%s">Cek harga di toko<span class="screen-reader-text"> untuk %s, membuka tab baru</span></a>',
			esc_url( $offer['url'], array( 'https' ) ),
			$offer['id'],
			(int) ( $block->context['postId'] ?? get_the_ID() ),
			esc_attr( $placement ),
			esc_html( $product['name'] )
		);
	}
}
