<?php
declare(strict_types=1);

namespace PickMe\Core\Seo;

use PickMe\Core\Article\Analyzer;
use PickMe\Core\Article\Text;
use PickMe\Core\Product\Details;
use PickMe\Core\Product\Offers;
use PickMe\Core\Product\PostLinks;
use PickMe\Core\Product\Types;
use PickMe\Core\Support\Settings;
use PickMe\Core\Support\Site;

defined( 'ABSPATH' ) || exit;

/** Pemeriksaan harian atas situs, artikel, dan produk. Hanya melaporkan hal yang benar-benar diperiksa. */
final class Monitor {
	public const string CRON      = 'pickme_core_monitor_daily';
	public const string OPTION    = 'pickme_core_monitor';
	private const int MAX_CONTENT = 300;
	private const int OLD_DAYS    = 180;

	/** Kunci ke berat, judul, dan cara memperbaiki. Urutannya menjadi prioritas di dalam berat yang sama. */
	public const array TYPES = array(
		'hidden_site'     => array( 'high', 'Situs disembunyikan dari Google', 'Buka Settings, Reading, lalu hapus centang "Discourage search engines".' ),
		'sample_live'     => array( 'high', 'Data contoh masih ada di situs yang sudah tayang', 'Buka Ringkasan PickMe, lalu klik Hapus data contoh.' ),
		'no_https'        => array( 'high', 'Situs belum memakai https', 'Aktifkan SSL di panel hosting, lalu ubah alamat situs di Settings, General.' ),
		'broken_link'     => array( 'high', 'Tautan rusak', 'Ganti dengan alamat yang benar, atau hapus tautannya.' ),
		'disclosure'      => array( 'high', 'Artikel tanpa pengungkapan afiliasi', 'Tambahkan blok Pengungkapan afiliasi di awal artikel.' ),
		'product_link'    => array( 'high', 'Produk tanpa tautan toko', 'Salin tautan dari dashboard affiliate. Tanpa itu tidak ada komisi.' ),
		'description'     => array( 'high', 'Artikel tanpa meta description', 'Isi Meta description di panel PickMe SEO.' ),
		'permalink'       => array( 'high', 'Alamat artikel masih berupa angka', 'Buka Settings, Permalinks, pilih Post name, lalu simpan.' ),
		'title'           => array( 'mid', 'Judul artikel lemah', 'Buat judul yang jelas, sekitar 30 sampai 65 huruf.' ),
		'keyword'         => array( 'mid', 'Artikel tanpa kata kunci utama', 'Isi Kata kunci utama di panel PickMe SEO.' ),
		'score'           => array( 'mid', 'Artikel dengan skor di bawah 60', 'Buka artikelnya dan ikuti saran di panel PickMe SEO.' ),
		'stale_price'     => array( 'mid', 'Harga perlu dicek ulang', 'Buka Tautan dan harga, lalu perbarui sekaligus.' ),
		'image_alt'       => array( 'mid', 'Gambar tanpa teks alternatif', 'Klik gambarnya di editor, lalu isi Alternative text.' ),
		'no_article'      => array( 'mid', 'Produk belum ada di artikel', 'Buat artikel yang membahasnya, supaya ada jalan dari Google ke produk.' ),
		'internal_link'   => array( 'mid', 'Artikel tanpa tautan ke halaman PickMe lain', 'Pakai saran tautan di panel PickMe SEO.' ),
		'product_photo'   => array( 'mid', 'Produk tanpa foto', 'Tambahkan Featured image di halaman produk.' ),
		'about'           => array( 'mid', 'Halaman penting belum ada', 'Buat halamannya, supaya pembaca tahu siapa di balik situs ini.' ),
		'format'          => array( 'low', 'Artikel tanpa kategori atau format', 'Pilih di panel kanan editor, supaya muncul di menu yang tepat.' ),
		'featured_image'  => array( 'low', 'Artikel tanpa gambar utama', 'Tambahkan Featured image.' ),
		'old_article'     => array( 'low', 'Artikel sudah lama tidak diperbarui', 'Periksa harga, tautan, dan informasinya.' ),
		'facts'           => array( 'low', 'Spesifikasi produk tanpa sumber', 'Isi tautan sumber, atau kosongkan nilainya.' ),
		'category_text'   => array( 'low', 'Kategori berisi tanpa deskripsi', 'Tulis dua atau tiga kalimat di Description pada menu Kategori.' ),
		'seo_plugin'      => array( 'low', 'Rank Math belum terpasang', 'Pasang Rank Math SEO (gratis) untuk peta situs lengkap, pengalihan alamat, dan catatan halaman 404.' ),
	);

	public static function register(): void {
		add_action( self::CRON, self::daily( ... ) );
		add_action( 'init', self::schedule( ... ), 20 );
	}

	public static function is_on(): bool {
		return (bool) Settings::get( 'monitor' );
	}

	/** Jadwal mengikuti tombol nyala dan mati. */
	public static function schedule(): void {
		$next = wp_next_scheduled( self::CRON );
		if ( self::is_on() && ! $next ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'daily', self::CRON );
		} elseif ( ! self::is_on() && $next ) {
			wp_clear_scheduled_hook( self::CRON );
		}
	}

	private static function daily(): void {
		if ( self::is_on() ) {
			self::run();
		}
	}

	/** @return array<string, mixed>|null Hasil terakhir, atau null bila belum pernah diperiksa. */
	public static function last(): ?array {
		$saved = get_option( self::OPTION );
		return is_array( $saved ) && isset( $saved['at'] ) ? $saved : null;
	}

	/** @return array<string, int> Jumlah temuan per berat. */
	public static function totals( array $result ): array {
		$totals = array( 'high' => 0, 'mid' => 0, 'low' => 0 );
		foreach ( $result['issues'] as $type => $items ) {
			if ( isset( self::TYPES[ $type ] ) ) {
				$totals[ self::TYPES[ $type ][0] ] += count( $items );
			}
		}
		return $totals;
	}

	/** @return array<string, mixed> */
	public static function run(): array {
		$issues = array();
		$add    = static function ( string $type, string $key, string $title, string $url, string $detail = '' ) use ( &$issues ): void {
			$issues[ $type ][ $key ] = array( 'title' => html_entity_decode( $title, ENT_QUOTES ) ?: 'Tanpa judul', 'url' => $url, 'detail' => $detail );
		};

		$articles = self::content( 'post' );
		$products = self::content( Types::PRODUCT );
		$links    = self::articles( $articles, $add );
		self::products( $products, $add );
		self::site( $add );

		$checked = LinkChecker::run( $links );
		foreach ( $checked['broken'] as $url => $reason ) {
			$add( 'broken_link', md5( $url ), get_the_title( $links[ $url ] ), self::edit( $links[ $url ] ), "$reason: $url" );
		}

		$issues = array_replace( array_intersect_key( array_fill_keys( array_keys( self::TYPES ), array() ), $issues ), $issues );
		$flat   = static fn ( array $list ): array => array_merge( array(), ...array_map( static fn ( string $type, array $items ): array => array_map( static fn ( int|string $key ): string => "$type:$key", array_keys( $items ) ), array_keys( $list ), $list ) );
		$old    = self::last();
		$before = $old ? $flat( $old['issues'] ) : array();
		$now    = $flat( $issues );
		$result = array(
			'at'       => time(),
			'issues'   => $issues,
			'articles' => count( $articles ),
			'products' => count( $products ),
			'links'    => $checked,
			'fixed'    => $old ? count( array_diff( $before, $now ) ) : null,
			'new'      => $old ? count( array_diff( $now, $before ) ) : null,
		);
		update_option( self::OPTION, $result, false );
		return $result;
	}

	/** @return list<\WP_Post> Konten terbit, tanpa data contoh. */
	private static function content( string $type ): array {
		return get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => self::MAX_CONTENT, 'meta_query' => array( array( 'key' => '_pickme_sample', 'compare' => 'NOT EXISTS' ) ) ) );
	}

	private static function edit( int $id ): string {
		$extra = 'post' === get_post_type( $id ) ? '&pickme=1' : '';
		return admin_url( "post.php?post=$id&action=edit$extra" );
	}

	/**
	 * @param list<\WP_Post> $posts
	 * @return array<string, int> Alamat tautan ke ID artikel.
	 */
	private static function articles( array $posts, callable $add ): array {
		$links = array();
		foreach ( $posts as $post ) {
			$id       = (string) $post->ID;
			$put      = static fn ( string $type, string $detail = '' ) => $add( $type, $id, $post->post_title, self::edit( $post->ID ), $detail );
			$result   = Analyzer::post( $post );
			$checks   = array_column( $result['checks'], null, 'key' );
			$first    = static fn ( string $key ): string => $checks[ $key ]['problems'][0]['text'] ?? '';
			$text     = Text::from( $post->post_content );

			if ( '' === Meta::description( $post->ID ) ) {
				$put( 'description' );
			}
			if ( $checks['title']['score'] < 80 ) {
				$put( 'title', $first( 'title' ) );
			}
			if ( '' === Meta::get( $post->ID )['keyword'] ) {
				$put( 'keyword' );
			}
			if ( null !== $checks['disclosure']['score'] && $checks['disclosure']['score'] < 100 ) {
				$put( 'disclosure' );
			}
			if ( $checks['internal']['score'] < 50 ) {
				$put( 'internal_link' );
			}
			if ( null === $result['score'] || $result['score'] < 60 ) {
				$put( 'score', null === $result['score'] ? "Isi baru {$result['words']} kata" : "Skor {$result['score']}" );
			}
			$without = count( array_filter( $text->images, static fn ( array $i ): bool => '' === $i['alt'] ) );
			if ( $without ) {
				$put( 'image_alt', "$without gambar" );
			}
			if ( ! has_post_thumbnail( $post ) ) {
				$put( 'featured_image' );
			}
			if ( ! is_array( get_the_terms( $post, Types::CATEGORY ) ) || ! is_array( get_the_terms( $post, Types::FORMAT ) ) ) {
				$put( 'format' );
			}
			if ( strtotime( $post->post_modified_gmt . ' UTC' ) < time() - self::OLD_DAYS * DAY_IN_SECONDS ) {
				$put( 'old_article', 'Terakhir ' . get_the_modified_date( 'j M Y', $post ) );
			}
			foreach ( $text->links as $url ) {
				$url = str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ? site_url( '/' ) . ltrim( $url, '/' ) : $url;
				if ( preg_match( '#^https?://#i', $url ) ) {
					$links[ strtok( $url, '#' ) ] ??= $post->ID;
				}
			}
		}
		return $links;
	}

	/** @param list<\WP_Post> $products */
	private static function products( array $products, callable $add ): void {
		foreach ( $products as $product ) {
			$put   = static fn ( string $type, string $detail = '' ) => $add( $type, (string) $product->ID, $product->post_title, self::edit( $product->ID ), $detail );
			$offer = Offers::for_product( $product->ID )[0] ?? null;
			if ( '' === ( $offer['url'] ?? '' ) ) {
				$put( 'product_link' );
			} elseif ( null === $offer['price'] ) {
				$put( 'stale_price', 'Harga belum diisi' );
			} elseif ( Offers::is_stale( $offer['price_checked'] ) ) {
				$put( 'stale_price', $offer['price_checked'] ? 'Terakhir ' . mysql2date( 'j M Y', $offer['price_checked'] ) : 'Belum pernah dicek' );
			}
			if ( ! PostLinks::posts( $product->ID, 1 ) ) {
				$put( 'no_article' );
			}
			if ( ! has_post_thumbnail( $product ) ) {
				$put( 'product_photo' );
			}
			$missing = count( array_filter( Details::list( $product->ID, 'facts' ), static fn ( array $f ): bool => '' !== $f['value'] && '' === $f['source_url'] ) );
			if ( $missing ) {
				$put( 'facts', "$missing spesifikasi" );
			}
		}
	}

	private static function site( callable $add ): void {
		if ( ! Site::is_local() ) {
			if ( '0' === (string) get_option( 'blog_public' ) ) {
				$add( 'hidden_site', 'site', 'Pengaturan situs', admin_url( 'options-reading.php' ) );
			}
			if ( get_posts( array( 'post_type' => array( 'post', Types::PRODUCT ), 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_pickme_sample', 'meta_value' => '1' ) ) ) {
				$add( 'sample_live', 'site', 'Ringkasan PickMe', admin_url( 'admin.php?page=pickme' ) );
			}
			if ( ! str_starts_with( home_url(), 'https://' ) ) {
				$add( 'no_https', 'site', 'Alamat situs', admin_url( 'options-general.php' ) );
			}
		}
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			$add( 'permalink', 'site', 'Pengaturan permalink', admin_url( 'options-permalink.php' ) );
		}
		$new = admin_url( 'post-new.php?post_type=page' );
		if ( '' === get_privacy_policy_url() ) {
			$add( 'about', 'privacy', 'Kebijakan Privasi', admin_url( 'options-privacy.php' ), 'Situs ini mencatat klik, jadi jelaskan kepada pembaca.' );
		}
		foreach ( array( 'tentang' => 'Tentang Kami', 'kontak' => 'Kontak' ) as $slug => $title ) {
			global $wpdb;
			if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND (post_name LIKE %s OR post_title LIKE %s) LIMIT 1", $wpdb->esc_like( $slug ) . '%', $wpdb->esc_like( $title ) . '%' ) ) ) {
				$add( 'about', $slug, $title, $new );
			}
		}
		foreach ( Types::tree() as $branch ) {
			if ( ! $branch['is_empty'] && '' === trim( $branch['term']->description ) ) {
				$add( 'category_text', (string) $branch['term']->term_id, $branch['term']->name, (string) get_edit_term_link( $branch['term'], Types::CATEGORY, Types::PRODUCT ) );
			}
		}
		if ( ! Meta::rank_math() && ! defined( 'WPSEO_VERSION' ) && ! defined( 'AIOSEO_VERSION' ) && ! defined( 'SEOPRESS_VERSION' ) ) {
			$add( 'seo_plugin', 'site', 'Pasang Rank Math', admin_url( 'plugin-install.php?s=rank+math+seo&tab=search&type=term' ) );
		}
	}
}
