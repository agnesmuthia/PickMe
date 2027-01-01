<?php
declare(strict_types=1);

namespace PickMe\Core\Admin;

use PickMe\Core\Affiliate\Clicks;
use PickMe\Core\Affiliate\Commission;
use PickMe\Core\Import\ProductCsv;
use PickMe\Core\Product\Offers;
use PickMe\Core\Product\StoreType;
use PickMe\Core\Product\Types;
use PickMe\Core\Sample\Sample;
use PickMe\Core\Support\Db;
use PickMe\Core\Support\Parse;
use PickMe\Core\Support\Settings;

defined( 'ABSPATH' ) || exit;

/** Menu PickMe di dashboard. */
final class Menu {
	public const string CAP = 'manage_options';

	public static function register(): void {
		// Sebelum prioritas 10, karena menu Produk menempel ke menu ini.
		add_action( 'admin_menu', self::menu( ... ), 9 );
		add_action( 'admin_menu', self::terms_menu( ... ), 11 );
		add_filter( 'parent_file', self::highlight( ... ) );
		foreach ( array( 'save_settings', 'save_links', 'import', 'template', 'sample' ) as $action ) {
			add_action( "admin_post_pickme_$action", static fn () => self::handle( $action ) );
		}
	}

	public static function menu(): void {
		add_menu_page( 'PickMe', 'PickMe', 'edit_posts', 'pickme', self::overview( ... ), 'dashicons-yes-alt', 3 );
		add_submenu_page( 'pickme', 'Ringkasan PickMe', 'Ringkasan', 'edit_posts', 'pickme', '', 0 );
	}

	public static function terms_menu(): void {
		$terms = static fn ( string $taxonomy, string $type ): string => "edit-tags.php?taxonomy=$taxonomy&post_type=$type";
		add_submenu_page( 'pickme', 'Tulis artikel SEO', 'Tulis artikel SEO', 'edit_posts', 'pickme-studio', StudioPage::render( ... ) );
		add_submenu_page( 'pickme', 'Pemantau SEO', 'Pemantau SEO' . MonitorPage::badge(), self::CAP, 'pickme-monitor', MonitorPage::render( ... ) );
		add_submenu_page( 'pickme', 'Tumbuhkan pengunjung', 'Tumbuhkan pengunjung', self::CAP, 'pickme-growth', GrowthPage::render( ... ) );
		add_submenu_page( 'pickme', 'Kategori', 'Kategori', 'manage_categories', $terms( Types::CATEGORY, Types::PRODUCT ) );
		add_submenu_page( 'pickme', 'Merek', 'Merek', 'manage_categories', $terms( Types::BRAND, Types::PRODUCT ) );
		add_submenu_page( 'pickme', 'Kebutuhan', 'Kebutuhan', 'manage_categories', $terms( Types::NEED, Types::PRODUCT ) );
		add_submenu_page( 'pickme', 'Tautan dan harga', 'Tautan dan harga', self::CAP, 'pickme-links', self::links( ... ) );
		add_submenu_page( 'pickme', 'Kalkulator komisi', 'Kalkulator komisi', 'edit_posts', 'pickme-calculator', self::calculator( ... ) );
		add_submenu_page( 'pickme', 'Impor produk', 'Impor produk', self::CAP, 'pickme-import', self::import( ... ) );
		add_submenu_page( 'pickme', 'Pengaturan PickMe', 'Pengaturan', self::CAP, 'pickme-settings', self::settings( ... ) );
	}

	public static function highlight( mixed $parent ): mixed {
		$screen = get_current_screen();
		if ( $screen && in_array( $screen->taxonomy, array( Types::CATEGORY, Types::BRAND, Types::NEED ), true ) && Types::PRODUCT === $screen->post_type ) {
			$GLOBALS['submenu_file'] = "edit-tags.php?taxonomy={$screen->taxonomy}&post_type=" . Types::PRODUCT;
			return 'pickme';
		}
		return $parent;
	}

	private static function rupiah( int $amount ): string {
		return 'Rp' . number_format( $amount, 0, ',', '.' );
	}

	public static function form( string $action, string $attrs = '' ): void {
		printf( '<form method="post" action="%s" %s><input type="hidden" name="action" value="pickme_%s">', esc_url( admin_url( 'admin-post.php' ) ), $attrs, esc_attr( $action ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- $attrs selalu teks tetap.
		wp_nonce_field( "pickme_$action" );
	}

	public static function open( string $title, string $intro = '', string $actions = '' ): void {
		echo '<div class="wrap pickme-wrap"><div class="pickme-head"><svg viewBox="0 0 132 196" width="26" height="39" aria-hidden="true"><path fill="#fff" fill-rule="evenodd" d="M8 66A58 58 0 1 1 66 124A58 58 0 0 1 31 112.25V188H8ZM31 66A35 35 0 1 0 101 66A35 35 0 1 0 31 66Z"/><circle cx="66" cy="66" r="18" fill="#14B8A6"/></svg><div><h1>' . esc_html( $title ) . '</h1>';
		if ( '' !== $intro ) {
			echo '<p>' . esc_html( $intro ) . '</p>';
		}
		echo '</div><div class="pickme-head__actions">' . wp_kses_post( $actions ) . '</div></div><hr class="wp-header-end">';
		$key    = 'pickme_flash_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( is_array( $notice ) && $notice ) {
			delete_transient( $key );
			echo '<div class="notice notice-info is-dismissible">';
			foreach ( $notice as $line ) {
				echo '<p>' . esc_html( $line ) . '</p>';
			}
			echo '</div>';
		}
	}

	/** @param list<string> $lines */
	public static function back( string $page, array $lines ): never {
		set_transient( 'pickme_flash_' . get_current_user_id(), $lines, MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( "admin.php?page=$page" ) );
		exit;
	}

	private static function handle( string $action ): void {
		check_admin_referer( "pickme_$action" );
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'Kamu tidak punya izin untuk tindakan ini.', '', array( 'response' => 403 ) );
		}
		match ( $action ) {
			'save_settings' => self::save_settings(),
			'save_links'    => self::save_links(),
			'import'        => self::run_import(),
			'template'      => self::send_template(),
			'sample'        => self::run_sample(),
		};
	}

	/* Ringkasan */

	public static function overview(): void {
		global $wpdb;
		$counts  = wp_count_posts( Types::PRODUCT );
		$new     = admin_url( 'post-new.php?post_type=' . Types::PRODUCT );
		$article = admin_url( 'admin.php?page=pickme-studio' );
		self::open(
			'Ringkasan PickMe',
			'Lihat apa yang perlu dikerjakan hari ini.',
			sprintf( '<a class="button button-hero pickme-cta" href="%s">Tambah produk</a> <a class="button button-hero pickme-ghost" href="%s">Tulis artikel</a>', esc_url( $new ), esc_url( $article ) )
		);

		echo '<div class="pickme-cards">';
		foreach ( array(
			array( 'products', 'Produk terbit', (int) ( $counts->publish ?? 0 ) ),
			array( 'edit', 'Produk draft', (int) ( $counts->draft ?? 0 ) ),
			array( 'admin-links', 'Klik 7 hari', Clicks::total( 7 ) ),
			array( 'chart-bar', 'Klik 30 hari', Clicks::total( 30 ) ),
		) as [ $icon, $label, $value ] ) {
			printf( '<div class="pickme-stat"><span class="dashicons dashicons-%s" aria-hidden="true"></span><div><strong>%s</strong>%s</div></div>', esc_attr( $icon ), esc_html( number_format_i18n( $value ) ), esc_html( $label ) );
		}
		echo '</div><p class="description">Klik bukan pesanan. Pesanan dan komisi yang sebenarnya hanya ada di dashboard affiliate.</p>';

		self::sample_panel();
		if ( current_user_can( self::CAP ) ) {
			GrowthPage::summary();
			MonitorPage::summary();
		}

		echo '<h2 class="pickme-title">Yang perlu dikerjakan</h2><div class="pickme-columns">';
		$no_offer = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_title FROM {$wpdb->posts} p WHERE p.post_type = %s AND p.post_status = 'publish' AND NOT EXISTS (SELECT 1 FROM %i o WHERE o.product_id = p.ID AND o.url <> '') ORDER BY p.post_date DESC LIMIT 6", Types::PRODUCT, Db::table( 'offers' ) ) );
		$no_post  = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_title FROM {$wpdb->posts} p LEFT JOIN %i l ON l.product_id = p.ID WHERE p.post_type = %s AND p.post_status = 'publish' AND l.post_id IS NULL ORDER BY p.post_date DESC LIMIT 6", Db::table( 'post_products' ), Types::PRODUCT ) );
		self::panel( 'Tambahkan tautan toko', 'Tanpa tautan, produk ini tidak bisa menghasilkan komisi.', $no_offer, 'Semua produk sudah punya tautan.' );
		self::panel( 'Cek ulang harga', 'Harga lama tidak ditampilkan ke pembaca.', self::stale_products(), 'Semua harga masih baru.', current_user_can( self::CAP ) ? admin_url( 'admin.php?page=pickme-links&perlu=1' ) : '' );
		self::panel( 'Muat di artikel', 'Produk ini belum ada di artikel mana pun.', $no_post, 'Semua produk sudah dimuat di artikel.' );
		echo '</div><h2 class="pickme-title">Yang paling diminati, 30 hari</h2><div class="pickme-columns pickme-columns--two">';
		self::ranking( 'Artikel', 'post_id' );
		self::ranking( 'Produk', 'product_id' );
		echo '</div></div>';
	}

	private static function sample_panel(): void {
		if ( ! current_user_can( self::CAP ) || ! Sample::is_available() ) {
			return;
		}
		echo '<div class="pickme-panel pickme-panel--note">';
		self::form( 'sample' );
		if ( Sample::ids() ) {
			echo '<p><strong>Data contoh sedang terpasang.</strong> Hapus sebelum situs tayang.</p><button class="button" name="do" value="remove">Hapus data contoh</button>';
		} else {
			echo '<p><strong>Ingin melihat tampilan situs dulu?</strong> Pasang produk dan artikel contoh. Semuanya bisa dihapus sekali klik.</p><button class="button button-primary" name="do" value="add">Pasang data contoh</button>';
		}
		echo '</form></div>';
	}

	/** Syarat SQL untuk harga yang kosong atau sudah lama, dengan satu parameter tanggal. */
	private const string STALE = '(o.price IS NULL OR o.price_checked IS NULL OR o.price_checked < %s)';

	private static function stale_before(): string {
		return current_datetime()->modify( '-' . (int) Settings::get( 'stale_days' ) . ' days' )->format( 'Y-m-d' );
	}

	/** @return list<object> */
	private static function stale_products(): array {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_title FROM {$wpdb->posts} p JOIN %i o ON o.product_id = p.ID AND o.is_primary = 1 WHERE p.post_type = %s AND p.post_status = 'publish' AND " . self::STALE . ' ORDER BY o.price_checked ASC LIMIT 6', Db::table( 'offers' ), Types::PRODUCT, self::stale_before() ) ) ?: array();
	}

	/** @param list<object> $items */
	private static function panel( string $title, string $why, array $items, string $empty, string $all = '' ): void {
		printf( '<div class="pickme-panel"><h3>%s</h3>', esc_html( $title ) );
		if ( ! $items ) {
			printf( '<p class="pickme-empty"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> %s</p></div>', esc_html( $empty ) );
			return;
		}
		echo '<p class="description">' . esc_html( $why ) . '</p><ul class="pickme-list">';
		foreach ( $items as $item ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( (string) get_edit_post_link( (int) $item->ID ) ), esc_html( $item->post_title ) );
		}
		echo '</ul>';
		if ( '' !== $all ) {
			printf( '<p><a class="button" href="%s">Perbarui sekaligus</a></p>', esc_url( $all ) );
		}
		echo '</div>';
	}

	private static function ranking( string $title, string $column ): void {
		echo '<div class="pickme-panel"><h3>' . esc_html( $title ) . '</h3>';
		$rows = array_filter( Clicks::ranking( $column, 30 ), static fn ( int $id ): bool => $id > 0 && null !== get_post( $id ), ARRAY_FILTER_USE_KEY );
		if ( ! $rows ) {
			echo '<p class="description">Belum ada klik. Daftarnya terisi setelah pembaca menekan tombol produk.</p></div>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>Judul</th><th class="pickme-num">Klik</th></tr></thead><tbody>';
		foreach ( $rows as $id => $total ) {
			printf( '<tr><td><a href="%s">%s</a></td><td class="pickme-num">%s</td></tr>', esc_url( (string) get_edit_post_link( $id ) ), esc_html( get_the_title( $id ) ), esc_html( number_format_i18n( $total ) ) );
		}
		echo '</tbody></table></div>';
	}

	/* Tautan dan harga */

	public static function links(): void {
		global $wpdb;
		$per    = 50;
		$page   = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$stale  = ! empty( $_GET['perlu'] );
		$search = isset( $_GET['cari'] ) && is_string( $_GET['cari'] ) ? sanitize_text_field( wp_unslash( $_GET['cari'] ) ) : '';
		$where  = "p.post_status <> 'trash' AND p.post_title LIKE %s";
		$args   = array( '%' . $wpdb->esc_like( $search ) . '%' );
		if ( $stale ) {
			$where .= ' AND ' . self::STALE;
			$args[] = self::stale_before();
		}
		// $where hanya berisi teks tetap. Semua nilai lewat prepare().
		$from   = "FROM %i o JOIN {$wpdb->posts} p ON p.ID = o.product_id WHERE $where";
		$total  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) $from", Db::table( 'offers' ), ...$args ) );
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT o.id, o.product_id, o.store_name, o.url, o.price, o.price_checked, p.post_title $from ORDER BY p.post_title, o.is_primary DESC, o.id LIMIT %d OFFSET %d", Db::table( 'offers' ), ...$args, ...array( $per, ( $page - 1 ) * $per ) ) );
		$clicks = Clicks::ranking( 'product_id', 30, 100000 );

		self::open( 'Tautan dan harga', 'Ubah di sini, dan semua artikel yang memuat produknya langsung ikut berubah.' );
		printf(
			'<form method="get" class="pickme-filter"><input type="hidden" name="page" value="pickme-links"><input type="search" name="cari" value="%s" placeholder="Cari produk" aria-label="Cari produk"><label><input type="checkbox" name="perlu" value="1" %s> Hanya harga yang perlu dicek</label><button class="button">Tampilkan</button></form>',
			esc_attr( $search ),
			checked( $stale, true, false )
		);
		if ( ! $rows ) {
			echo '<div class="pickme-panel"><p>' . ( $stale || '' !== $search ? 'Tidak ada yang cocok dengan pilihan ini.' : 'Belum ada tautan. Tambahkan lewat menu Produk.' ) . '</p></div></div>';
			return;
		}
		self::form( 'save_links' );
		printf( '<input type="hidden" name="paged" value="%d"><input type="hidden" name="perlu" value="%d"><input type="hidden" name="cari" value="%s">', (int) $page, (int) $stale, esc_attr( $search ) );
		echo '<table class="widefat striped pickme-table"><thead><tr><th>Produk</th><th>Tautan afiliasi</th><th>Harga (Rp)</th><th>Terakhir dicek</th><th class="pickme-num">Klik 30 hari</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$id    = (int) $row->id;
			$price = null === $row->price ? '' : number_format( (int) $row->price, 0, ',', '.' );
			printf(
				'<tr><td data-label="Produk"><a href="%1$s"><strong>%2$s</strong></a><br><span class="description">%3$s</span></td><td data-label="Tautan"><input type="url" name="links[%4$d]" value="%5$s" aria-label="Tautan untuk %6$s"></td><td data-label="Harga"><input type="text" inputmode="numeric" name="prices[%4$d]" value="%7$s" aria-label="Harga %6$s"></td><td data-label="Terakhir dicek"><span class="%8$s">%9$s</span><br><label><input type="checkbox" name="checked[%4$d]" value="1"> Sudah dicek hari ini</label></td><td data-label="Klik 30 hari" class="pickme-num">%10$s</td></tr>',
				esc_url( (string) get_edit_post_link( (int) $row->product_id ) ),
				esc_html( $row->post_title ),
				esc_html( $row->store_name ?: 'Toko belum diisi' ),
				$id, // phpcs:ignore WordPress.Security.EscapeOutput -- bilangan bulat.
				esc_attr( $row->url ),
				esc_attr( $row->post_title ),
				esc_attr( $price ),
				Offers::is_stale( $row->price_checked ) ? 'pickme-warn' : 'pickme-ok',
				esc_html( $row->price_checked ? wp_date( 'j M Y', strtotime( $row->price_checked . ' 12:00 UTC' ) ) : 'Belum pernah' ),
				esc_html( number_format_i18n( $clicks[ (int) $row->product_id ] ?? 0 ) )
			);
		}
		echo '</tbody></table><p class="description">Harga yang kamu ubah otomatis bertanggal hari ini.</p>';
		submit_button( 'Simpan perubahan' );
		echo '</form>';
		echo wp_kses_post( (string) paginate_links( array( 'total' => (int) ceil( $total / $per ), 'current' => $page, 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '' ) ) );
		echo '</div>';
	}

	private static function save_links(): never {
		$post    = wp_unslash( $_POST );
		$read    = static fn ( string $group, int|string $id ): string => is_string( $post[ $group ][ $id ] ?? null ) ? trim( $post[ $group ][ $id ] ) : '';
		$changed = 0;
		$lines   = array();
		foreach ( array_keys( (array) ( $post['links'] ?? array() ) ) as $id ) {
			$offer = Offers::find( (int) $id );
			if ( ! $offer ) {
				continue;
			}
			$name = get_the_title( $offer['product_id'] );
			$data = array();

			$url = $read( 'links', $id );
			if ( $url !== $offer['url'] ) {
				if ( '' === $url || Offers::is_allowed_url( $url ) ) {
					$data['url'] = esc_url_raw( $url, array( 'https' ) );
				} else {
					$lines[] = "$name: tautan harus https dan berasal dari Shopee, jadi tidak diubah.";
				}
			}

			$text  = $read( 'prices', $id );
			$price = '' === $text ? null : Parse::integer( $text );
			$valid = '' === $text || null !== $price;
			if ( ! $valid ) {
				$lines[] = "$name: harga \"$text\" tidak dikenali, jadi tidak diubah.";
			} elseif ( $price !== $offer['price'] ) {
				$data['price']         = $price;
				$data['price_checked'] = null === $price ? null : current_time( 'Y-m-d' );
			} elseif ( null !== $price && '' !== $read( 'checked', $id ) && current_time( 'Y-m-d' ) !== $offer['price_checked'] ) {
				$data['price_checked'] = current_time( 'Y-m-d' );
			}

			if ( $data ) {
				Offers::save( $offer['product_id'], $data, $offer['id'] );
				++$changed;
			}
		}
		$query = http_build_query( array( 'paged' => max( 1, absint( $post['paged'] ?? 1 ) ), 'perlu' => absint( $post['perlu'] ?? 0 ), 'cari' => sanitize_text_field( (string) ( $post['cari'] ?? '' ) ) ) );
		self::back( "pickme-links&$query", array( "$changed produk diperbarui.", ...$lines ) );
	}

	/* Kalkulator */

	public static function calculator(): void {
		$read  = static fn ( string $key ): string => isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
		$price = Parse::integer( $read( 'harga' ) );
		$base  = Parse::decimal( $read( 'dasar' ), 100 );
		$xtra  = Parse::decimal( $read( 'xtra' ), 100 );
		$cap   = '' === $read( 'batas' ) ? (int) Settings::get( 'default_cap' ) : Parse::integer( $read( 'batas' ) );
		$order = Parse::integer( $read( 'pesanan' ) ) ?? 1;

		self::open( 'Kalkulator komisi', 'Salin persentase dari dashboard affiliate. Hasilnya perkiraan sebelum pajak, bukan janji penghasilan.' );
		echo '<div class="pickme-panel"><form method="get"><input type="hidden" name="page" value="pickme-calculator"><div class="pickme-grid">';
		foreach ( array(
			'harga'   => array( 'Nilai pesanan (Rp)', '450.000' ),
			'dasar'   => array( 'Komisi dasar (%)', '2' ),
			'xtra'    => array( 'Komisi XTRA (%)', 'Kosongkan bila tidak ada' ),
			'batas'   => array( 'Batas komisi dasar per pesanan (Rp)', (string) Settings::get( 'default_cap' ) ),
			'pesanan' => array( 'Jumlah pesanan', '1' ),
		) as $key => [ $label, $hint ] ) {
			printf( '<label>%s<input type="text" name="%s" value="%s" placeholder="%s"></label>', esc_html( $label ), esc_attr( $key ), esc_attr( $read( $key ) ), esc_attr( $hint ) );
		}
		echo '</div>';
		submit_button( 'Hitung', 'primary', '' );
		echo '</form>';

		if ( '' !== $read( 'harga' ) ) {
			if ( null === $price || ( null === $base && null === $xtra ) || null === $cap ) {
				echo '<p class="pickme-warn">Isi nilai pesanan dan salah satu persentase dengan angka yang benar.</p>';
			} else {
				$result = Commission::estimate( $price, $base ?? 0.0, $xtra ?? 0.0, $cap );
				printf(
					'<div class="pickme-result"><div><span>Komisi dasar%2$s</span><output>%1$s</output></div><div><span>Komisi XTRA</span><output>%3$s</output></div><div><span>Total per pesanan</span><output>%4$s</output></div><div class="is-main"><span>Perkiraan untuk %5$s pesanan</span><output>%6$s</output></div></div>',
					esc_html( self::rupiah( $result->base ) ),
					$result->capped ? ', terkena batas' : '',
					esc_html( self::rupiah( $result->xtra ) ),
					esc_html( self::rupiah( $result->total ) ),
					esc_html( number_format_i18n( $order ) ),
					esc_html( self::rupiah( $result->for_orders( $order ) ) )
				);
			}
		}
		echo '</div>';
		self::commission_table();
		echo '</div>';
	}

	private static function commission_table(): void {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT o.*, p.post_title FROM %i o JOIN {$wpdb->posts} p ON p.ID = o.product_id WHERE o.is_primary = 1 AND p.post_status IN ('publish','draft') AND o.price IS NOT NULL AND (o.base_rate IS NOT NULL OR o.xtra_rate IS NOT NULL) LIMIT 500", Db::table( 'offers' ) ) );
		echo '<div class="pickme-panel"><h3>Perkiraan komisi produkmu</h3>';
		if ( ! $rows ) {
			echo '<p>Isi harga dan persentase komisi di halaman produk, lalu daftarnya muncul di sini.</p></div>';
			return;
		}
		$list = array_map(
			static fn ( object $r ): array => array(
				'row'    => $r,
				'result' => StoreType::tryFrom( $r->store_type )?->earns_commission() === false
					? Commission::estimate( 0, 0.0 )
					: Commission::estimate( (int) $r->price, (float) $r->base_rate, (float) $r->xtra_rate, null === $r->commission_cap ? (int) Settings::get( 'default_cap' ) : (int) $r->commission_cap ),
			),
			$rows
		);
		usort( $list, static fn ( array $a, array $b ): int => $b['result']->total <=> $a['result']->total );
		echo '<table class="widefat striped"><thead><tr><th>Produk</th><th>Harga</th><th>Dasar</th><th>XTRA</th><th>Total per pesanan</th></tr></thead><tbody>';
		foreach ( array_slice( $list, 0, 50 ) as [ 'row' => $row, 'result' => $result ] ) {
			printf( '<tr><td><a href="%s">%s</a></td><td>%s</td><td>%s%s</td><td>%s</td><td><strong>%s</strong></td></tr>', esc_url( (string) get_edit_post_link( (int) $row->product_id ) ), esc_html( $row->post_title ), esc_html( self::rupiah( (int) $row->price ) ), esc_html( self::rupiah( $result->base ) ), $result->capped ? ' (batas)' : '', esc_html( self::rupiah( $result->xtra ) ), esc_html( self::rupiah( $result->total ) ) );
		}
		echo '</tbody></table></div>';
	}

	/* Impor */

	public static function import(): void {
		self::open( 'Impor produk', 'Masukkan banyak produk sekaligus dari Excel atau Google Sheets.' );
		echo '<div class="pickme-columns pickme-columns--two"><div class="pickme-panel"><h3><span class="pickme-step__no">1</span> Unduh contoh CSV</h3><p>Buka di Excel atau Google Sheets. Pisahkan beberapa kelebihan, kekurangan, kebutuhan, dan spesifikasi dengan tanda |. Contoh spesifikasi: Daya=800 watt|Kapasitas=4 liter.</p>';
		self::form( 'template' );
		echo '<p><button class="button">Unduh contoh CSV</button></p></form></div><div class="pickme-panel"><h3><span class="pickme-step__no">2</span> Unggah CSV yang sudah diisi</h3><p>Produk baru masuk sebagai draft. Kosongkan data yang belum kamu ketahui.</p>';
		self::form( 'import', 'enctype="multipart/form-data"' );
		echo '<p><input type="file" name="csv" accept=".csv,text/csv" required aria-label="File CSV"></p><p><label><input type="checkbox" name="update" value="1"> Perbarui produk yang namanya sama</label></p><p><button class="button button-primary">Impor</button></p></form></div></div></div>';
	}

	private static function run_import(): never {
		$file = $_FILES['csv'] ?? array();
		if ( UPLOAD_ERR_OK !== ( $file['error'] ?? null ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::back( 'pickme-import', array( 'File gagal diunggah. Coba lagi.' ) );
		}
		if ( $file['size'] > ProductCsv::MAX_BYTES ) {
			self::back( 'pickme-import', array( 'File lebih besar dari 2 MB. Bagi menjadi beberapa file.' ) );
		}
		$parsed = ProductCsv::parse( (string) file_get_contents( $file['tmp_name'] ) );
		if ( '' !== $parsed['error'] ) {
			self::back( 'pickme-import', array( $parsed['error'] ) );
		}
		$report = ProductCsv::import( $parsed['rows'], ! empty( $_POST['update'] ) );
		$lines  = $report['messages'];
		if ( count( $lines ) > 30 ) {
			$lines = array( ...array_slice( $lines, 0, 30 ), sprintf( 'Dan %d catatan lain.', count( $lines ) - 30 ) );
		}
		self::back( 'pickme-import', array( sprintf( '%d produk baru, %d diperbarui, %d dilewati.', $report['created'], $report['updated'], $report['skipped'] ), ...$lines ) );
	}

	private static function send_template(): never {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="contoh-produk-pickme.csv"' );
		echo ProductCsv::template(); // phpcs:ignore WordPress.Security.EscapeOutput -- teks tetap.
		exit;
	}

	/* Pengaturan */

	public static function settings(): void {
		self::open( 'Pengaturan PickMe' );
		echo '<div class="pickme-panel">';
		self::form( 'save_settings' );
		?>
		<table class="form-table">
			<tr><th><label for="disclosure">Kalimat pengungkapan afiliasi</label></th><td><textarea id="disclosure" name="disclosure" rows="3" class="large-text"><?php echo esc_textarea( (string) Settings::get( 'disclosure' ) ); ?></textarea></td></tr>
			<tr><th><label for="default_cap">Batas komisi dasar per pesanan (Rp)</label></th><td><input id="default_cap" name="default_cap" value="<?php echo esc_attr( (string) Settings::get( 'default_cap' ) ); ?>"><p class="description">Rp10.000 menurut halaman bantuan Shopee per Januari 2027. Ubah bila aturannya berganti.</p></td></tr>
			<tr><th><label for="stale_days">Harga dianggap lama setelah (hari)</label></th><td><input type="number" min="1" max="365" id="stale_days" name="stale_days" value="<?php echo esc_attr( (string) Settings::get( 'stale_days' ) ); ?>"></td></tr>
			<tr><th>Pemantau SEO harian</th><td><label><input type="checkbox" name="monitor" value="1" <?php checked( Settings::get( 'monitor' ) ); ?>> Periksa situs dan artikel setiap hari</label></td></tr>
			<tr><th>Saat plugin dihapus</th><td><label><input type="checkbox" name="delete_data" value="1" <?php checked( Settings::get( 'delete_data' ) ); ?>> Hapus juga semua produk, tautan, dan data klik</label><p class="description">Biarkan kosong agar data tetap aman.</p></td></tr>
		</table>
		<?php
		submit_button( 'Simpan pengaturan' );
		echo '</form></div></div>';
	}

	private static function save_settings(): never {
		Settings::save( (array) wp_unslash( $_POST ) );
		self::back( 'pickme-settings', array( 'Pengaturan disimpan.' ) );
	}

	private static function run_sample(): never {
		if ( ! Sample::is_available() ) {
			wp_die( 'Data contoh hanya tersedia di situs lokal.', '', array( 'response' => 403 ) );
		}
		if ( 'remove' === ( $_POST['do'] ?? '' ) ) {
			self::back( 'pickme', array( Sample::remove() . ' data contoh dihapus.' ) );
		}
		self::back( 'pickme', array( Sample::add() . ' data contoh dipasang.' ) );
	}
}
