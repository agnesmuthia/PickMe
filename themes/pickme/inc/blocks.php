<?php
/**
 * Blok tampilan tema. Memakai pendaftaran blok lewat PHP (WordPress 7.0+),
 * jadi blok muncul di Site Editor tanpa JavaScript dan tanpa proses build.
 */

declare(strict_types=1);

namespace PickMe\Theme;

defined( 'ABSPATH' ) || exit;

add_filter(
	'block_categories_all',
	static fn ( array $categories ): array => array( array( 'slug' => 'pickme-theme', 'title' => 'Tampilan PickMe' ), ...$categories )
);

add_action(
	'init',
	static function (): void {
		$text  = static fn ( string $default, string $label ): array => array( 'type' => 'string', 'default' => $default, 'label' => $label );

		$blocks = array(
			'hero'             => array(
				'Hero beranda',
				array(
					'judul'  => $text( 'Temukan Produk yang Tepat Sebelum Membeli.', 'Judul' ),
					'teks'   => $text( 'Panduan cerdas, perbandingan objektif, dan rekomendasi produk untuk membantu keputusan belanjamu.', 'Teks' ),
					'label1' => $text( 'air fryer', 'Contoh pencarian 1' ),
					'label2' => $text( 'laptop kuliah', 'Contoh pencarian 2' ),
					'label3' => $text( 'lampu meja', 'Contoh pencarian 3' ),
					'foto'   => array( 'type' => 'integer', 'default' => 0, 'label' => 'ID foto pengganti dari Media (0 memakai foto bawaan)' ),
				),
			),
			'finder'           => array( 'Cari yang cocok', array( 'judul' => $text( 'Cari yang cocok untukmu', 'Judul' ) ) ),
			'doors'            => array( 'Tiga pintu masuk', array( 'judul' => $text( 'Belum tahu mulai dari mana?', 'Judul' ) ) ),
			'promise'          => array( 'Janji kejujuran', array( 'judul' => $text( 'Kenapa pilihan di sini bisa kamu cek sendiri', 'Judul' ) ) ),
			'categories'       => array( 'Daftar kategori', array( 'judul' => $text( 'Mulai dari kategori', 'Judul' ) ) ),
			'editor-picks'     => array( 'Pilihan editor', array( 'judul' => $text( 'Pilihan editor', 'Judul' ) ) ),
			'products'         => array(
				'Deretan produk',
				array(
					'judul'  => $text( 'Produk populer', 'Judul' ),
					'sumber' => array( 'type' => 'string', 'enum' => array( 'populer', 'terbaru', 'kategori' ), 'default' => 'populer', 'label' => 'Sumber' ),
					'jumlah' => array( 'type' => 'integer', 'default' => 4, 'label' => 'Jumlah' ),
				),
			),
			'articles'         => array(
				'Deretan artikel',
				array(
					'judul'  => $text( 'Rekomendasi terbaru', 'Judul' ),
					'format' => array( 'type' => 'string', 'enum' => array( 'semua', 'rekomendasi', 'perbandingan', 'panduan', 'anggaran', 'solusi' ), 'default' => 'rekomendasi', 'label' => 'Format artikel' ),
					'gaya'   => array( 'type' => 'string', 'enum' => array( 'kartu', 'daftar', 'anggaran', 'populer' ), 'default' => 'kartu', 'label' => 'Gaya' ),
					'jumlah' => array( 'type' => 'integer', 'default' => 3, 'label' => 'Jumlah' ),
				),
			),
			'compare-teaser'   => array( 'Ajakan membandingkan', array( 'judul' => $text( 'Masih bingung di antara dua pilihan?', 'Judul' ) ) ),
			'newsletter'       => array( 'Newsletter', array( 'judul' => $text( 'Satu panduan belanja, langsung ke emailmu', 'Judul' ), 'action' => $text( '', 'Alamat form dari layanan email' ), 'kolom' => $text( 'email', 'Nama kolom email' ) ) ),
			'product-single'   => array( 'Isi halaman produk', array() ),
			'compare-page'     => array( 'Isi halaman perbandingan', array() ),
			'category-intro'   => array( 'Pembuka halaman kategori', array() ),
			'article-side'     => array( 'Daftar isi artikel', array() ),
			'disclosure'       => array( 'Keterangan affiliate', array() ),
			'card'             => array( 'Kartu artikel atau produk', array() ),
			'related'          => array( 'Artikel terkait', array( 'judul' => $text( 'Baca juga', 'Judul' ) ) ),
			'footer'           => array( 'Isi footer', array() ),
		);

		foreach ( $blocks as $name => [ $title, $attributes ] ) {
			register_block_type(
				'pickme-theme/' . $name,
				array(
					'api_version'     => 3,
					'title'           => $title,
					'category'        => 'pickme-theme',
					'attributes'      => $attributes,
					'uses_context'    => array( 'postId', 'postType' ),
					'supports'        => array( 'autoRegister' => true, 'html' => false ),
					'render_callback' => static fn ( array $attributes, string $content, \WP_Block $block ): string => render( $name, $attributes, $block ),
				)
			);
		}
	}
);

/** Menjalankan blocks/<nama>.php. Variabel $a berisi atribut, $block berisi konteks. */
function render( string $name, array $a, \WP_Block $block ): string {
	ob_start();
	require get_theme_file_path( 'blocks/' . $name . '.php' );
	return trim( (string) ob_get_clean() );
}
