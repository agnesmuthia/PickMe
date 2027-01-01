<?php
/**
 * Potongan HTML kecil yang dipakai berulang. Semua keluaran sudah di-escape di sini.
 */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

function asset( string $path ): string {
	return esc_url( get_theme_file_uri( 'assets/' . $path ) );
}

function icon( string $name, int $size = 22 ): string {
	$paths = array(
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'out'      => '<path d="M8 16 17 7M9 7h8v8"/>',
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'plus'     => '<path d="M12 5v14M5 12h14"/>',
		'minus'    => '<path d="M5 12h14"/>',
		'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
		'phone'    => '<rect x="7" y="3" width="10" height="18" rx="2.5"/><path d="M11 18h2"/>',
		'laptop'   => '<rect x="5" y="5" width="14" height="10" rx="1.5"/><path d="M3 19h18"/>',
		'audio'    => '<path d="M4 15v-3a8 8 0 0 1 16 0v3"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/>',
		'fan'      => '<circle cx="12" cy="10" r="6.5"/><circle cx="12" cy="10" r="1.5"/><path d="M12 16.5V21M8 21h8"/>',
		'kitchen'  => '<path d="M4 11h16v5a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4Z"/><path d="M6 11a6 6 0 0 1 12 0M12 5V3"/>',
		'beauty'   => '<path d="M9 9h6v12H9ZM10.5 9V6h3v3M13.5 4H10"/>',
		'bag'      => '<path d="M5 9h14l1 12H4Z"/><path d="M8.5 9V7a3.5 3.5 0 0 1 7 0v2"/>',
		'shoe'     => '<path d="M3 17V9c2 2 5 2 6-1l6 5c2 1.5 6 1 6 4Z"/><path d="M3 20h18"/>',
		'sofa'     => '<path d="M6 11V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v5"/><path d="M4 11h3v4h10v-4h3v7H4ZM6 18v2M18 18v2"/>',
		'stroller' => '<circle cx="8" cy="19" r="2"/><circle cx="17" cy="19" r="2"/><path d="M5 11h15a6 6 0 0 1-6 5h-3a6 6 0 0 1-6-5ZM12 11V4a8 8 0 0 1 8 7M5 11 3 7"/>',
		'car'      => '<path d="M4 16v-4l2-5h12l2 5v4ZM4 12h16"/><path d="M6 16v2.5M18 16v2.5"/>',
		'fitness'  => '<path d="M3 12h18M6 7v10M18 7v10"/>',
		'tag'      => '<path d="M4 4h8l8 8-8 8-8-8Z"/><path d="M8.5 8.5h.01"/>',
	);
	return sprintf( '<svg class="pm-icon" aria-hidden="true" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">%2$s</svg>', $size, $paths[ $name ] ?? $paths['tag'] );
}

/** Tanda pilihan dari logo: lingkaran berisi titik berarti dipilih. */
function dot( bool $on = true ): string {
	return '<span class="pm-dot' . ( $on ? ' is-on' : '' ) . '" aria-hidden="true"></span>';
}

/** Ikon kategori ditebak dari slug. Kategori tanpa padanan memakai ikon label. */
function category_icon( \WP_Term $term ): string {
	$map = array(
		'electronic' => 'phone', 'mobile' => 'phone', 'computer' => 'laptop', 'laptop' => 'laptop', 'audio' => 'audio', 'gaming' => 'audio',
		'appliance' => 'fan', 'kitchen' => 'kitchen', 'dining' => 'kitchen', 'beauty' => 'beauty', 'fashion' => 'bag', 'shoe' => 'shoe',
		'furniture' => 'sofa', 'baby' => 'stroller', 'kids' => 'stroller', 'automotive' => 'car', 'motorcycle' => 'car', 'fitness' => 'fitness', 'health' => 'fitness',
	);
	foreach ( $map as $needle => $name ) {
		if ( str_contains( $term->slug, $needle ) ) {
			return icon( $name, 24 );
		}
	}
	return icon( 'tag', 24 );
}

function tone( int $i ): string {
	return array( 'blue', 'teal', 'orange' )[ $i % 3 ];
}

/** Gambar unggulan, atau simbol PickMe bila belum ada foto. */
function thumb( int $post_id, string $size = 'medium_large', string $alt = '', bool $eager = false ): string {
	if ( has_post_thumbnail( $post_id ) ) {
		$attr = array( 'class' => 'pm-thumb__img' );
		if ( '' !== $alt ) {
			$attr['alt'] = $alt;
		}
		if ( $eager ) {
			$attr += array( 'loading' => 'eager', 'fetchpriority' => 'high' );
		}
		return get_the_post_thumbnail( $post_id, $size, $attr );
	}
	return '<img class="pm-thumb__empty" src="' . asset( 'img/logo-simbol-terang.svg' ) . '" width="66" height="98" alt="" loading="lazy">';
}

function rupiah( int $amount ): string {
	return 'Rp' . number_format( $amount, 0, ',', '.' );
}

function date_id( string $ymd ): string {
	$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', substr( $ymd, 0, 10 ), wp_timezone() );
	return $date ? wp_date( 'j M Y', $date->getTimestamp() ) : '';
}

/** Harga selalu tampil bersama tanggal pemeriksaannya. */
function price( ?Offer $offer ): string {
	$date = $offer ? date_id( $offer->checked_at ) : '';
	if ( ! $offer || null === $offer->price || '' === $date ) {
		return '<p class="pm-price"><span class="pm-price__note">Harga belum dicek</span></p>';
	}
	return sprintf(
		'<p class="pm-price"><span class="pm-price__value">%s</span> <span class="pm-price__note">dicek %s%s</span></p>',
		esc_html( rupiah( $offer->price ) ),
		esc_html( $date ),
		$offer->is_stale ? ', perlu dicek lagi' : ''
	);
}

/**
 * Tombol ke toko. Tautan asli dipakai apa adanya, sesuai aturan affiliate.
 * Nama toko atau marketplace sengaja tidak ditulis di tombol.
 */
function shop_button( Product $product, string $placement, string $label = 'Cek harga di toko', bool $arrow = true ): string {
	if ( ! $product->offer || '' === esc_url( $product->offer->url, array( 'http', 'https' ) ) ) {
		return '<p class="pm-noshop">Tautan toko belum tersedia.</p>';
	}
	return sprintf(
		'<a class="pm-btn pm-btn--shop" href="%s" target="_blank" rel="sponsored nofollow noopener" data-pickme-offer="%d" data-pickme-post="%d" data-pickme-placement="%s">%s %s<span class="screen-reader-text"> untuk %s, membuka tab baru</span></a>',
		esc_url( $product->offer->url, array( 'http', 'https' ) ),
		$product->offer->id,
		is_singular() ? get_queried_object_id() : 0,
		esc_attr( $placement ),
		esc_html( $label ),
		$arrow ? icon( 'out', 18 ) : '',
		esc_html( $product->name )
	);
}

function verdict( Product $product, bool $skip = true ): string {
	$out = '';
	if ( '' !== $product->pick_if ) {
		$out .= '<p class="pm-verdict">' . dot() . '<span><strong>Pilih kalau</strong> ' . esc_html( $product->pick_if ) . '</span></p>';
	}
	if ( $skip && '' !== $product->skip_if ) {
		$out .= '<p class="pm-verdict pm-verdict--skip">' . dot( false ) . '<span><strong>Lewati kalau</strong> ' . esc_html( $product->skip_if ) . '</span></p>';
	}
	return $out;
}

function sample_badge( Product $product ): string {
	return $product->is_sample ? '<span class="pm-badge pm-badge--sample">Data contoh</span>' : '';
}

function product_card( Product $product, int $i = 0, string $heading = 'h3', string $placement = 'kartu-produk', bool $skip = false ): string {
	$term = first_category( $product->id );
	$shop = $product->offer && '' !== esc_url( $product->offer->url, array( 'http', 'https' ) );
	return sprintf(
		'<article class="pm-card pm-card--product"><div class="pm-thumb">%1$s%2$s</div><div class="pm-card__body">%3$s<%4$s class="pm-card__title"><a href="%5$s">%6$s</a></%4$s>%7$s%8$s<div class="pm-card__actions"><a class="pm-btn pm-btn--soft" href="%5$s">Lihat detail<span class="screen-reader-text"> %6$s</span></a>%9$s</div></div></article>',
		thumb( $product->id ),
		sample_badge( $product ),
		$term ? '<p class="pm-card__meta">' . esc_html( $term->name ) . '</p>' : '',
		$heading,
		esc_url( $product->permalink ),
		esc_html( $product->name ),
		verdict( $product, $skip ),
		price( $product->offer ),
		$shop ? shop_button( $product, $placement, 'Cek harga', false ) : ''
	);
}

function article_card( int $post_id, int $i = 0, string $heading = 'h3' ): string {
	$term = first_category( $post_id );
	return sprintf(
		'<article class="pm-card pm-card--article"><div class="pm-thumb pm-thumb--wide pm-tone-%1$s">%2$s</div><div class="pm-card__body">%3$s<%4$s class="pm-card__title"><a href="%5$s">%6$s</a></%4$s><p class="pm-card__text">%7$s</p></div></article>',
		tone( $i ),
		thumb( $post_id ),
		$term ? '<p class="pm-card__meta">' . esc_html( $term->name ) . '</p>' : '',
		$heading,
		esc_url( (string) get_permalink( $post_id ) ),
		esc_html( get_the_title( $post_id ) ),
		esc_html( wp_trim_words( get_the_excerpt( $post_id ), 18 ) )
	);
}

function section_head( string $title, string $text = '', string $link = '', string $url = '' ): string {
	return '<div class="pm-head"><div><h2 class="pm-h2">' . esc_html( $title ) . '</h2>'
		. ( '' !== $text ? '<p class="pm-lead">' . esc_html( $text ) . '</p>' : '' ) . '</div>'
		. ( '' !== $link && '' !== $url ? '<a class="pm-more" href="' . esc_url( $url ) . '">' . esc_html( $link ) . ' ' . icon( 'arrow', 18 ) . '</a>' : '' ) . '</div>';
}

/** Petunjuk untuk pengelola. Pengunjung tidak melihat bagian yang datanya belum ada. */
function editor_hint( string $title, string $text ): string {
	return current_user_can( 'edit_posts' )
		? '<section class="pm-sec"><div class="pm-hint"><strong>' . esc_html( $title ) . '</strong><p>' . esc_html( $text ) . ' Kotak ini hanya terlihat olehmu.</p></div></section>'
		: '';
}

function page_url( string $slug ): string {
	$page = get_page_by_path( $slug );
	return $page && 'publish' === $page->post_status ? (string) get_permalink( $page ) : home_url( user_trailingslashit( '/' . $slug ) );
}

function format_url( string $slug ): string {
	$link = taxonomy_exists( FORMAT ) ? get_term_link( $slug, FORMAT ) : '';
	return is_string( $link ) ? $link : '';
}

/** @param list<Product> $products */
function compare_url( array $products = array() ): string {
	$url = page_url( 'perbandingan' );
	return $products ? add_query_arg( 'produk', implode( ',', array_map( static fn ( Product $p ): string => rawurlencode( $p->slug ), $products ) ), $url ) : $url;
}
