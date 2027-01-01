<?php
declare(strict_types=1);

namespace PickMe\Core\Product;

use PickMe\Core\Support\Settings;

use const PickMe\Core\FILE;
use const PickMe\Core\VERSION;

defined( 'ABSPATH' ) || exit;

/** Kotak isian produk di layar edit, dan kolom di daftar produk. */
final class Editor {
	private const string NONCE = 'pickme_product_nonce';

	public static function register(): void {
		// Satu formulir panjang lebih mudah diisi daripada kotak kecil di bawah editor blok.
		add_filter( 'use_block_editor_for_post_type', static fn ( bool $use, string $type ): bool => Types::PRODUCT === $type ? false : $use, 10, 2 );
		add_action( 'add_meta_boxes_' . Types::PRODUCT, self::boxes( ... ) );
		add_action( 'edit_form_after_title', self::form( ... ) );
		add_filter( 'enter_title_here', static fn ( string $text, \WP_Post $post ): string => Types::PRODUCT === $post->post_type ? 'Nama produk' : $text, 10, 2 );
		add_action( 'save_post_' . Types::PRODUCT, self::save( ... ), 10, 1 );
		add_action( 'admin_notices', self::notices( ... ) );
		add_action( 'admin_enqueue_scripts', self::assets( ... ) );
		add_filter( 'manage_' . Types::PRODUCT . '_posts_columns', self::columns( ... ) );
		add_action( 'manage_' . Types::PRODUCT . '_posts_custom_column', self::column( ... ), 10, 2 );
	}

	public static function assets(): void {
		$screen = get_current_screen();
		if ( $screen && ( Types::PRODUCT === $screen->post_type || Types::CATEGORY === $screen->taxonomy || 'dashboard' === $screen->id || str_contains( $screen->id, 'pickme' ) ) ) {
			if ( Types::CATEGORY === $screen->taxonomy ) {
				wp_enqueue_media();
			}
			wp_enqueue_style( 'pickme-admin', plugins_url( 'assets/admin.css', FILE ), array(), VERSION );
			wp_enqueue_script( 'pickme-admin', plugins_url( 'assets/admin.js', FILE ), array(), VERSION, true );
		}
	}

	/** Menyembunyikan kotak bawaan yang isinya sudah ada di formulir. */
	public static function boxes(): void {
		remove_meta_box( 'postexcerpt', Types::PRODUCT, 'normal' );
		remove_meta_box( 'authordiv', Types::PRODUCT, 'normal' );
		remove_meta_box( 'pageparentdiv', Types::PRODUCT, 'side' );
		remove_meta_box( Types::NEED . 'div', Types::PRODUCT, 'side' );
		add_meta_box( 'pickme-readiness', 'Kelengkapan produk', self::readiness_box( ... ), null, 'side', 'high' );
	}

	public static function form( \WP_Post $post ): void {
		if ( Types::PRODUCT !== $post->post_type ) {
			return;
		}
		wp_nonce_field( 'pickme_product_' . $post->ID, self::NONCE );
		echo '<div class="pickme-form">';
		self::step( 1, 'Tautan, harga, dan komisi', 'Salin tautan dari dashboard affiliate apa adanya.', static fn () => self::offers_box( $post ) );
		self::step( 2, 'Penilaianmu', 'Bagian ini yang membuat pembaca percaya. Tulis seperti memberi saran ke teman.', static fn () => self::details_box( $post ) );
		self::step( 3, 'Kebutuhan pembaca', 'Dipakai untuk fitur "Cari yang cocok untukmu". Centang hanya yang benar.', static fn () => self::needs_box( $post ) );
		self::step( 4, 'Spesifikasi dan sumber', 'Jangan menebak. Nilai tanpa sumber otomatis ditandai "Sumber tidak ada".', static fn () => self::facts_box( $post ) );
		echo '<section class="pickme-step pickme-step--last"><header><span class="pickme-step__no">5</span><div><h2>Ulasan lengkap</h2><p>Boleh dikosongkan. Tulis di kotak di bawah ini.</p></div></header></section></div>';
	}

	private static function step( int $number, string $title, string $help, callable $body ): void {
		printf( '<section class="pickme-step"><header><span class="pickme-step__no">%d</span><div><h2>%s</h2><p>%s</p></div></header>', (int) $number, esc_html( $title ), esc_html( $help ) );
		$body();
		echo '</section>';
	}

	public static function readiness_box( \WP_Post $post ): void {
		$items = Readiness::check( $post->ID );
		$done  = count( array_filter( $items ) );
		printf( '<p class="pickme-progress"><progress max="%d" value="%d"></progress> <strong>%2$d dari %1$d</strong></p><ul class="pickme-checks">', count( $items ), (int) $done );
		foreach ( $items as $label => $ok ) {
			printf( '<li class="%s"><span class="dashicons dashicons-%s" aria-hidden="true"></span> %s<span class="screen-reader-text">%s</span></li>', $ok ? 'is-done' : '', $ok ? 'yes-alt' : 'marker', esc_html( $label ), $ok ? ' sudah' : ' belum' );
		}
		echo '</ul><p class="description">Diperbarui setiap kali produk disimpan.</p>';
	}

	private static function needs_box( \WP_Post $post ): void {
		$chosen = get_the_terms( $post->ID, Types::NEED );
		$chosen = is_array( $chosen ) ? array_column( $chosen, 'term_id' ) : array();
		$terms  = get_terms( array( 'taxonomy' => Types::NEED, 'hide_empty' => false, 'orderby' => 'name' ) );
		echo '<input type="hidden" name="pickme_needs[]" value="0"><div class="pickme-chips">';
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			printf( '<label class="pickme-chip"><input type="checkbox" name="pickme_needs[]" value="%d" %s><span>%s</span></label>', (int) $term->term_id, checked( in_array( $term->term_id, $chosen, true ), true, false ), esc_html( html_entity_decode( $term->name, ENT_QUOTES ) ) );
		}
		echo '</div>';
		printf( '<p class="description"><a href="%s">Tambah atau ubah daftar kebutuhan</a></p>', esc_url( admin_url( 'edit-tags.php?taxonomy=' . Types::NEED . '&post_type=' . Types::PRODUCT ) ) );
	}

	private static function details_box( \WP_Post $post ): void {
		$areas = array(
			'summary'  => array( 'Ringkasan', 'Satu atau dua kalimat tentang produk ini.' ),
			'audience' => array( 'Cocok untuk', 'Contoh: keluarga kecil dan penghuni kos.' ),
			'pick_if'  => array( 'Pilih kalau', 'Contoh: kamu memasak untuk 2 sampai 3 orang.' ),
			'skip_if'  => array( 'Lewati kalau', 'Contoh: daya listrik rumahmu di bawah 900 watt.' ),
			'pros'     => array( 'Kelebihan', 'Satu per baris.' ),
			'cons'     => array( 'Kekurangan', 'Satu per baris.' ),
		);
		echo '<div class="pickme-grid pickme-grid--two">';
		foreach ( $areas as $key => [ $label, $help ] ) {
			$value = in_array( $key, Details::LISTS, true ) ? implode( "\n", Details::list( $post->ID, $key ) ) : Details::text( $post->ID, $key );
			printf( '<label class="pickme-area--%2$s"><strong>%1$s</strong><textarea name="pickme[%2$s]" rows="3">%3$s</textarea><span class="description">%4$s</span></label>', esc_html( $label ), esc_attr( $key ), esc_textarea( $value ), esc_html( $help ) );
		}
		echo '</div>';
		printf( '<p><input type="hidden" name="pickme[featured]" value="0"><label><input type="checkbox" name="pickme[featured]" value="1" %s> Tampilkan di Pilihan Editor</label></p>', checked( Details::text( $post->ID, 'featured' ), '1', false ) );

		$chosen  = array_map( intval( ... ), Details::list( $post->ID, 'alternatives' ) );
		$options = get_posts( array( 'post_type' => Types::PRODUCT, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 300, 'orderby' => 'title', 'order' => 'ASC', 'exclude' => array( $post->ID ) ) );
		echo '<input type="hidden" name="pickme[alternatives][]" value="0">';
		if ( ! $options ) {
			return;
		}
		printf( '<details class="pickme-more" %s><summary>Produk alternatif</summary><div class="pickme-scroll">', $chosen ? 'open' : '' );
		foreach ( $options as $item ) {
			printf( '<label><input type="checkbox" name="pickme[alternatives][]" value="%d" %s> %s</label>', (int) $item->ID, checked( in_array( $item->ID, $chosen, true ), true, false ), esc_html( get_the_title( $item ) ) );
		}
		echo '</div></details>';
	}

	private static function facts_box( \WP_Post $post ): void {
		echo '<input type="hidden" name="pickme[facts][0][label]" value=""><div data-pickme-rows><table class="widefat pickme-rows"><thead><tr><th>Nama</th><th>Nilai</th><th>Tautan sumber</th><th>Dicek</th><th>Status</th><th></th></tr></thead><tbody>';
		$i = 1;
		foreach ( Details::list( $post->ID, 'facts' ) as $fact ) {
			self::fact_row( (string) $i++, $fact );
		}
		echo '</tbody></table><template>';
		self::fact_row( '__i__', array() );
		echo '</template><p><button type="button" class="button" data-pickme-add>Tambah spesifikasi</button></p></div>';
	}

	/** @param array<string, string> $fact */
	private static function fact_row( string $i, array $fact ): void {
		$name = static fn ( string $key ): string => esc_attr( "pickme[facts][$i][$key]" );
		echo '<tr>';
		printf( '<td><input type="text" name="%s" value="%s" placeholder="Daya" aria-label="Nama spesifikasi"></td>', $name( 'label' ), esc_attr( $fact['label'] ?? '' ) );
		printf( '<td><input type="text" name="%s" value="%s" placeholder="800 watt" aria-label="Nilai"></td>', $name( 'value' ), esc_attr( $fact['value'] ?? '' ) );
		printf( '<td><input type="url" name="%s" value="%s" placeholder="https://" aria-label="Tautan sumber"></td>', $name( 'source_url' ), esc_attr( $fact['source_url'] ?? '' ) );
		printf( '<td><input type="date" name="%s" value="%s" aria-label="Tanggal dicek"></td>', $name( 'checked_at' ), esc_attr( $fact['checked_at'] ?? '' ) );
		printf( '<td><select name="%s" aria-label="Status">', $name( 'status' ) );
		foreach ( FactStatus::cases() as $case ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $case->value ), selected( $fact['status'] ?? 'review', $case->value, false ), esc_html( $case->label() ) );
		}
		echo '</select></td><td><button type="button" class="button-link-delete" data-pickme-remove>Hapus</button></td></tr>';
	}

	private static function offers_box( \WP_Post $post ): void {
		echo '<div data-pickme-rows data-pickme-cap="' . (int) Settings::get( 'default_cap' ) . '"><div class="pickme-offers" data-pickme-body>';
		$offers = Offers::for_product( $post->ID );
		foreach ( $offers ?: array( array() ) as $i => $offer ) {
			self::offer_row( (string) $i, $offer );
		}
		echo '</div><template>';
		self::offer_row( '__i__', array() );
		echo '</template><p><button type="button" class="button" data-pickme-add>Tambah toko lain</button></p></div>';
	}

	/** @param array<string, mixed> $offer */
	private static function offer_row( string $i, array $offer ): void {
		$number = static fn ( string $key ): string => isset( $offer[ $key ] ) ? str_replace( '.', ',', (string) $offer[ $key ] ) : '';
		$field  = static function ( string $key, string $label, string $value, string $type = 'text', string $hint = '' ) use ( $i ): void {
			printf( '<label>%s<input type="%s" name="%s" value="%s" placeholder="%s"></label>', esc_html( $label ), esc_attr( $type ), esc_attr( "pickme_offers[$i][$key]" ), esc_attr( $value ), esc_attr( $hint ) );
		};
		echo '<fieldset class="pickme-offer">';
		printf( '<input type="hidden" name="pickme_offers[%s][id]" value="%d">', esc_attr( $i ), (int) ( $offer['id'] ?? 0 ) );
		printf( '<p class="pickme-offer__bar"><label><input type="radio" name="pickme_primary" value="%s" %s> Dipakai di situs</label> <label class="pickme-offer__remove"><input type="checkbox" name="pickme_offers[%1$s][remove]" value="1"> Hapus saat disimpan</label></p>', esc_attr( $i ), checked( ! empty( $offer['is_primary'] ) || ( '0' === $i && ! $offer ), true, false ) );
		echo '<div class="pickme-grid pickme-grid--wide-first">';
		$field( 'url', 'Tautan afiliasi', (string) ( $offer['url'] ?? '' ), 'url', 'https://s.shopee.co.id/...' );
		$field( 'price', 'Harga (Rp)', isset( $offer['price'] ) ? number_format( $offer['price'], 0, ',', '.' ) : '', 'text', '450.000' );
		$field( 'price_checked', 'Harga dicek tanggal', (string) ( $offer['price_checked'] ?? '' ), 'date' );
		$field( 'store_name', 'Nama toko', (string) ( $offer['store_name'] ?? '' ) );
		printf( '<label>Jenis toko<select name="pickme_offers[%s][store_type]"><option value="">Belum diisi</option>', esc_attr( $i ) );
		foreach ( StoreType::cases() as $case ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $case->value ), selected( $offer['store_type'] ?? '', $case->value, false ), esc_html( $case->label() . ( $case->earns_commission() ? '' : ' (tanpa komisi)' ) ) );
		}
		echo '</select></label>';
		$field( 'base_rate', 'Komisi dasar (%)', $number( 'base_rate' ), 'text', 'Dari dashboard affiliate' );
		$field( 'xtra_rate', 'Komisi XTRA (%)', $number( 'xtra_rate' ), 'text', 'Kosongkan bila tidak ada' );
		echo '</div><p class="pickme-estimate" data-pickme-estimate hidden>Perkiraan komisi per pesanan: <strong></strong> <span></span></p>';
		echo '<details class="pickme-more"><summary>Catatan tambahan, tidak tampil di situs</summary><div class="pickme-grid">';
		$field( 'commission_cap', 'Batas komisi dasar (Rp)', $number( 'commission_cap' ), 'text', 'Kosong = batas di Pengaturan' );
		$field( 'rating', 'Rating di toko', $number( 'rating' ), 'text', '4,8' );
		$field( 'review_count', 'Jumlah ulasan', $number( 'review_count' ) );
		$field( 'source_url', 'Halaman sumber', (string) ( $offer['source_url'] ?? '' ), 'url', 'https://' );
		echo '</div></details></fieldset>';
	}

	public static function save( int $post_id ): void {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id )
			|| ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( $_POST[ self::NONCE ] ), 'pickme_product_' . $post_id ) ) {
			return;
		}
		// Dibersihkan per kolom di Details::save() dan Offers::clean().
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		Details::save( $post_id, (array) wp_unslash( $_POST['pickme'] ?? array() ) );
		if ( isset( $_POST['pickme_needs'] ) ) {
			wp_set_object_terms( $post_id, array_values( array_filter( array_map( absint( ... ), (array) $_POST['pickme_needs'] ) ) ), Types::NEED );
		}
		$rows    = (array) wp_unslash( $_POST['pickme_offers'] ?? array() );
		$primary = sanitize_key( (string) wp_unslash( $_POST['pickme_primary'] ?? '' ) );
		// phpcs:enable

		$owned      = array_column( Offers::for_product( $post_id ), 'id' );
		$errors     = array();
		$primary_id = 0;
		foreach ( $rows as $key => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$id = (int) ( $row['id'] ?? 0 );
			$id = in_array( $id, $owned, true ) ? $id : 0;
			if ( ! empty( $row['remove'] ) ) {
				if ( $id ) {
					Offers::delete( $post_id, $id );
				}
				continue;
			}
			[ 'data' => $data, 'errors' => $found ] = Offers::clean( $row );
			$errors = array( ...$errors, ...$found );
			if ( ! $id && Offers::is_blank( $data ) ) {
				continue;
			}
			$saved      = Offers::save( $post_id, $data, $id );
			$primary_id = (string) $key === $primary || ! $primary_id ? $saved : $primary_id;
		}
		if ( $primary_id ) {
			Offers::set_primary( $post_id, $primary_id );
		}
		if ( $errors ) {
			set_transient( 'pickme_errors_' . get_current_user_id(), array_values( array_unique( $errors ) ), 5 * MINUTE_IN_SECONDS );
		}
	}

	public static function notices(): void {
		$key    = 'pickme_errors_' . get_current_user_id();
		$errors = get_transient( $key );
		if ( ! is_array( $errors ) || ! $errors ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-warning is-dismissible"><p><strong>Periksa data produk terakhir:</strong></p><ul class="ul-disc">';
		foreach ( $errors as $error ) {
			echo '<li>' . esc_html( $error ) . '</li>';
		}
		echo '</ul></div>';
	}

	/** @param array<string, string> $columns @return array<string, string> */
	public static function columns( array $columns ): array {
		$date = $columns['date'] ?? '';
		unset( $columns['date'], $columns['author'] );
		return $columns + array( 'pickme_price' => 'Harga', 'pickme_link' => 'Tautan', 'pickme_ready' => 'Kelengkapan', 'date' => $date );
	}

	public static function column( string $column, int $post_id ): void {
		if ( 'pickme_ready' === $column ) {
			$items = Readiness::check( $post_id );
			$left  = array_keys( array_filter( $items, static fn ( bool $ok ): bool => ! $ok ) );
			printf( '<span title="%s"><progress max="%d" value="%d"></progress> %s</span>', esc_attr( $left ? 'Belum: ' . implode( ', ', $left ) : 'Lengkap' ), count( $items ), count( $items ) - count( $left ), $left ? esc_html( ( count( $items ) - count( $left ) ) . '/' . count( $items ) ) : 'Lengkap' );
			return;
		}
		if ( 'pickme_price' !== $column && 'pickme_link' !== $column ) {
			return;
		}
		$offer = Offers::for_product( $post_id )[0] ?? null;
		if ( 'pickme_link' === $column ) {
			echo $offer && '' !== $offer['url'] ? '<span class="pickme-ok">Ada</span>' : '<span class="pickme-warn">Belum ada</span>';
			return;
		}
		if ( ! $offer || null === $offer['price'] ) {
			echo '<span class="pickme-warn">Belum diisi</span>';
			return;
		}
		echo 'Rp' . esc_html( number_format( $offer['price'], 0, ',', '.' ) );
		if ( Offers::is_stale( $offer['price_checked'] ) ) {
			echo '<br><span class="pickme-warn">Perlu dicek</span>';
		}
	}
}
