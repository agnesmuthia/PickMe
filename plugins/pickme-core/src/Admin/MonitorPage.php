<?php
declare(strict_types=1);

namespace PickMe\Core\Admin;

use PickMe\Core\Seo\Monitor;
use PickMe\Core\Support\Settings;
use PickMe\Core\Support\Site;

defined( 'ABSPATH' ) || exit;

/** Halaman Pemantau SEO, tanda di menu, dan kotak di dashboard. */
final class MonitorPage {
	private const array LEVELS = array(
		'high' => array( 'Kerjakan dulu', 'Langsung berpengaruh pada komisi, kepercayaan, atau Google.' ),
		'mid'  => array( 'Lalu ini', 'Membuat artikel dan produk lebih mudah ditemukan.' ),
		'low'  => array( 'Kalau sempat', 'Penyempurnaan.' ),
	);

	public static function register(): void {
		add_action( 'admin_post_pickme_monitor', self::handle( ... ) );
		add_action( 'wp_dashboard_setup', self::widget( ... ) );
	}

	/** Angka kecil di menu untuk temuan yang paling penting. */
	public static function badge(): string {
		$last  = Monitor::is_on() ? Monitor::last() : null;
		$count = $last ? Monitor::totals( $last )['high'] : 0;
		return $count ? sprintf( ' <span class="awaiting-mod"><span aria-hidden="true">%1$d</span><span class="screen-reader-text">%1$d temuan penting</span></span>', $count ) : '';
	}

	private static function handle(): never {
		check_admin_referer( 'pickme_monitor' );
		if ( ! current_user_can( Menu::CAP ) ) {
			wp_die( 'Kamu tidak punya izin untuk tindakan ini.', '', array( 'response' => 403 ) );
		}
		$do = sanitize_key( $_POST['do'] ?? '' );
		if ( 'run' === $do ) {
			Monitor::run();
			Menu::back( 'pickme-monitor', array( 'Pemeriksaan selesai.' ) );
		}
		Settings::set( 'monitor', 'on' === $do );
		Monitor::schedule();
		Menu::back( 'pickme-monitor', array( 'on' === $do ? 'Pemantauan harian menyala.' : 'Pemantauan harian mati. Kamu masih bisa menekan Periksa sekarang.' ) );
	}

	private static function buttons(): string {
		$on = Monitor::is_on();
		ob_start();
		Menu::form( 'monitor', 'class="pickme-switch-form"' );
		printf(
			'<button class="pickme-switch" role="switch" aria-checked="%s" name="do" value="%s"><span class="pickme-switch__track" aria-hidden="true"></span>Pantau setiap hari: <strong>%s</strong></button><button class="button button-hero pickme-cta" name="do" value="run">Periksa sekarang</button></form>',
			$on ? 'true' : 'false',
			$on ? 'off' : 'on',
			$on ? 'menyala' : 'mati'
		);
		return (string) ob_get_clean();
	}

	public static function render(): void {
		$last = Monitor::last();
		Menu::open( 'Pemantau SEO', 'Daftar kekurangan situs dan artikelmu, dari yang paling penting.' );
		echo '<div class="pickme-panel pickme-control">' . self::buttons(); // phpcs:ignore WordPress.Security.EscapeOutput -- di-escape di buttons().
		if ( $last ) {
			printf( '<p class="description">Terakhir diperiksa %s.</p>', esc_html( wp_date( 'j M Y, H.i', $last['at'] ) ) );
		}
		if ( Site::is_local() ) {
			echo '<p class="description">Di LocalWP, pemeriksaan harian hanya berjalan saat situs menyala dan dibuka.</p>';
		}
		echo '</div>';

		if ( ! $last ) {
			echo '<div class="pickme-panel"><p><strong>Belum ada data.</strong> Klik Periksa sekarang untuk pemeriksaan pertama.</p></div>';
		} else {
			self::result( $last );
		}
		self::google();
		echo '</div>';
	}

	/** @param array<string, mixed> $last */
	private static function result( array $last ): void {
		$totals = Monitor::totals( $last );
		echo '<div class="pickme-cards">';
		foreach ( array(
			array( 'warning', 'Kerjakan dulu', $totals['high'] ),
			array( 'flag', 'Lalu ini', $totals['mid'] ),
			array( 'yes-alt', 'Selesai sejak pemeriksaan sebelumnya', $last['fixed'] ),
			array( 'plus-alt', 'Temuan baru', $last['new'] ),
		) as [ $icon, $label, $value ] ) {
			printf( '<div class="pickme-stat"><span class="dashicons dashicons-%s" aria-hidden="true"></span><div><strong%s>%s</strong>%s</div></div>', esc_attr( $icon ), null === $value ? ' class="is-empty"' : '', null === $value ? 'Belum ada data' : esc_html( number_format_i18n( $value ) ), esc_html( $label ) );
		}
		$links = $last['links'];
		printf(
			'</div><p class="description">Diperiksa: %s, %s, dan %d tautan.%s%s</p>',
			$last['articles'] ? (int) $last['articles'] . ' artikel' : 'belum ada artikel terbit',
			$last['products'] ? (int) $last['products'] . ' produk' : 'belum ada produk terbit',
			(int) $links['checked'],
			$links['waiting'] ? ' ' . (int) $links['waiting'] . ' tautan menunggu pemeriksaan berikutnya.' : '',
			$links['skipped'] ? ' ' . (int) $links['skipped'] . ' tautan afiliasi tidak dibuka otomatis, supaya tidak tercatat sebagai klikmu sendiri.' : ' Data contoh tidak ikut diperiksa.'
		);

		foreach ( self::LEVELS as $level => [ $title, $why ] ) {
			$types = array_filter( $last['issues'], static fn ( string $type ): bool => $level === ( Monitor::TYPES[ $type ][0] ?? '' ), ARRAY_FILTER_USE_KEY );
			if ( 'high' === $level && ! $types ) {
				echo '<div class="pickme-panel"><p class="pickme-empty"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> Tidak ada masalah mendesak.</p></div>';
				continue;
			}
			if ( ! $types ) {
				continue;
			}
			printf( '<h2 class="pickme-title">%s</h2><p class="description">%s</p>', esc_html( $title ), esc_html( $why ) );
			foreach ( $types as $type => $items ) {
				[ , $name, $todo ] = Monitor::TYPES[ $type ];
				printf( '<details class="pickme-issue is-%s" %s><summary><strong>%s</strong><span class="pickme-count">%d</span></summary><p>%s</p><ul class="pickme-list">', esc_attr( $level ), 'high' === $level ? 'open' : '', esc_html( $name ), count( $items ), esc_html( $todo ) );
				foreach ( array_slice( $items, 0, 50 ) as $item ) {
					printf( '<li><a href="%s">%s</a>%s</li>', esc_url( $item['url'] ), esc_html( $item['title'] ), '' !== $item['detail'] ? '<span class="description">' . esc_html( $item['detail'] ) . '</span>' : '' );
				}
				echo '</ul></details>';
			}
		}
	}

	private static function google(): void {
		$kit = defined( 'GOOGLESITEKIT_VERSION' );
		echo '<h2 class="pickme-title">Data dari Google</h2><div class="pickme-columns pickme-columns--two">';
		foreach ( array(
			'Search Console'   => 'Kata yang diketik orang, jumlah tampil, klik, dan posisi artikelmu di Google.',
			'Google Analytics' => 'Jumlah pengunjung dan halaman yang mereka baca.',
		) as $name => $use ) {
			printf( '<div class="pickme-panel"><h3>%s <span class="pickme-tag">%s</span></h3><p>%s</p></div>', esc_html( $name ), $kit ? 'Lihat di Site Kit' : 'Belum terhubung', esc_html( $use ) );
		}
		echo '</div><div class="pickme-panel" style="margin-top:16px"><h3>Cara menghubungkan</h3>';
		if ( $kit ) {
			printf( '<p>Site Kit sudah terpasang. <a href="%s">Buka Site Kit</a> untuk menghubungkan akun atau melihat datanya.</p></div>', esc_url( admin_url( 'admin.php?page=googlesitekit-dashboard' ) ) );
			return;
		}
		if ( Site::is_local() ) {
			echo '<p><strong>Bisa dilakukan setelah situs tayang.</strong> Google tidak dapat melihat situs di komputermu.</p>';
		}
		printf( '<ol class="pickme-steps"><li>Di situs yang sudah tayang, <a href="%s">pasang plugin Site Kit by Google</a>. Gratis.</li><li>Klik <strong>Start setup</strong>, lalu masuk dengan akun Google-mu.</li><li>Setujui Search Console dan Google Analytics.</li><li>Tunggu beberapa hari sampai Google mengumpulkan data.</li></ol></div>', esc_url( admin_url( 'plugin-install.php?s=site+kit+by+google&tab=search&type=term' ) ) );
	}

	/** Ringkasan singkat untuk halaman Ringkasan PickMe. */
	public static function summary(): void {
		echo '<div class="pickme-panel pickme-monitor">';
		self::brief();
		echo '</div>';
	}

	private static function widget(): void {
		if ( current_user_can( Menu::CAP ) ) {
			wp_add_dashboard_widget( 'pickme_monitor', 'PickMe: yang perlu diperbaiki', self::brief( ... ), null, null, 'normal', 'high' );
		}
	}

	private static function brief(): void {
		$last = Monitor::last();
		$page = admin_url( 'admin.php?page=pickme-monitor' );
		if ( ! $last ) {
			printf( '<h3>Pemantau SEO</h3><p>Belum ada data. <a href="%s">Jalankan pemeriksaan pertama</a>.</p>', esc_url( $page ) );
			return;
		}
		printf( '<h3>Pemantau SEO</h3><p class="description">%s %s</p>', esc_html( 'Diperiksa ' . wp_date( 'j M Y, H.i', $last['at'] ) . '.' ), Monitor::is_on() ? '' : 'Pemantauan harian sedang mati.' );
		$top = array_slice( array_filter( $last['issues'], static fn ( string $type ): bool => 'low' !== ( Monitor::TYPES[ $type ][0] ?? 'low' ), ARRAY_FILTER_USE_KEY ), 0, 5, true );
		if ( ! $top ) {
			echo '<p class="pickme-ok">Tidak ada yang mendesak.</p>';
		} else {
			echo '<ul class="pickme-list">';
			foreach ( $top as $type => $items ) {
				printf( '<li><a href="%s">%s (%d)</a></li>', esc_url( $page ), esc_html( Monitor::TYPES[ $type ][1] ), count( $items ) );
			}
			echo '</ul>';
		}
		printf( '<p><a class="button" href="%s">Lihat semua</a></p>', esc_url( $page ) );
	}
}
