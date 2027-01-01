<?php
declare(strict_types=1);

namespace PickMe\Core\Admin;

use PickMe\Core\Growth\Calendar;
use PickMe\Core\Growth\Channel;
use PickMe\Core\Growth\Growth;
use PickMe\Core\Growth\IndexNow;
use PickMe\Core\Growth\InnerLinks;
use PickMe\Core\Growth\Share;
use PickMe\Core\Growth\Visits;
use PickMe\Core\Product\Types;
use PickMe\Core\Support\Site;

defined( 'ABSPATH' ) || exit;

/** Halaman Tumbuhkan pengunjung. */
final class GrowthPage {
	private const string SLUG = 'pickme-growth';
	private const array TABS  = array(
		''         => 'Asal pengunjung',
		'bagikan'  => 'Bagikan',
		'kalender' => 'Kalender 90 hari',
		'tautan'   => 'Tautan antarartikel',
		'pencari'  => 'Mesin pencari',
		'email'    => 'Daftar email',
	);

	public static function register(): void {
		add_action( 'admin_post_pickme_growth', self::handle( ... ) );
		foreach ( array( 'post_row_actions', 'page_row_actions' ) as $hook ) {
			add_filter( $hook, self::row_action( ... ), 10, 2 );
		}
	}

	private static function url( string $tab = '', array $more = array() ): string {
		return add_query_arg( array( 'page' => self::SLUG ) + ( '' !== $tab ? array( 'tab' => $tab ) : array() ) + $more, admin_url( 'admin.php' ) );
	}

	/** @param array<string, string> $actions */
	private static function row_action( array $actions, \WP_Post $post ): array {
		if ( 'publish' === $post->post_status && in_array( $post->post_type, array( 'post', Types::PRODUCT ), true ) && current_user_can( Menu::CAP ) ) {
			$actions['pickme_share'] = sprintf( '<a href="%s">Bagikan</a>', esc_url( self::url( 'bagikan', array( 'id' => $post->ID ) ) ) );
		}
		return $actions;
	}

	private static function handle(): never {
		check_admin_referer( 'pickme_growth' );
		if ( ! current_user_can( Menu::CAP ) ) {
			wp_die( 'Kamu tidak punya izin untuk tindakan ini.', '', array( 'response' => 403 ) );
		}
		$post = wp_unslash( $_POST );
		$read = static fn ( string $key ): string => is_string( $post[ $key ] ?? null ) ? trim( sanitize_text_field( $post[ $key ] ) ) : '';
		$back = static fn ( string $tab, string $line ): never => Menu::back( self::SLUG . "&tab=$tab", '' !== $line ? array( $line ) : array() );

		if ( '' !== $read( 'task' ) ) {
			Calendar::toggle( sanitize_key( $read( 'task' ) ) );
			$back( 'kalender', '' );
		}
		switch ( $read( 'do' ) ) {
			case 'start':
				$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', $read( 'start' ) );
				Growth::set( array( 'start' => $date && $date->format( 'Y-m-d' ) === $read( 'start' ) ? $read( 'start' ) : '' ) );
				$back( 'kalender', $date ? 'Tanggal tayang disimpan.' : 'Tanggal dikosongkan. Kalender kembali memakai nomor hari.' );
			case 'share':
				Growth::set( array( 'share' => ! Growth::get( 'share' ) ) );
				$back( 'bagikan', Growth::get( 'share' ) ? 'Tombol bagikan tampil di artikel dan produk.' : 'Tombol bagikan disembunyikan.' );
			case 'shared':
				$id      = absint( $read( 'id' ) );
				$channel = Channel::tryFrom( $read( 'channel' ) );
				if ( $channel && in_array( get_post_type( $id ), array( 'post', Types::PRODUCT ), true ) ) {
					Share::mark( $id, $channel );
				}
				$back( "bagikan&id=$id", $channel ? 'Dicatat: sudah dibagikan ke ' . $channel->label() . '.' : '' );
			case 'indexnow':
				Growth::set( array( 'indexnow' => ! Growth::get( 'indexnow' ) ) );
				if ( Growth::get( 'indexnow' ) ) {
					IndexNow::key();
				}
				$back( 'pencari', Growth::get( 'indexnow' ) ? 'Pemberitahuan otomatis menyala.' : 'Pemberitahuan otomatis mati.' );
			case 'search_done':
				Growth::set( array( 'search_done' => ! Growth::get( 'search_done' ) ) );
				$back( 'pencari', '' );
			case 'email':
				$raw = $read( 'list_url' );
				$url = esc_url_raw( $raw, array( 'https' ) );
				if ( '' !== $raw && '' === $url ) {
					$back( 'email', 'Alamat formulir harus diawali https, jadi belum disimpan.' );
				}
				Growth::set( array( 'list_url' => $url, 'list_field' => preg_replace( '/[^A-Za-z0-9_\-\[\]]/', '', $read( 'list_field' ) ) ?: 'email' ) );
				$back( 'email', '' !== $url ? 'Formulir email tampil di beranda dan di bawah artikel.' : 'Formulir email disembunyikan.' );
		}
		$back( '', '' );
	}

	private static function button( string $do, bool $on, string $label ): void {
		Menu::form( 'growth' );
		printf( '<button class="pickme-switch" role="switch" aria-checked="%s" name="do" value="%s"><span class="pickme-switch__track" aria-hidden="true"></span>%s: <strong>%s</strong></button></form>', $on ? 'true' : 'false', esc_attr( $do ), esc_html( $label ), $on ? 'menyala' : 'mati' );
	}

	public static function render(): void {
		$tab = sanitize_key( $_GET['tab'] ?? '' );
		$tab = isset( self::TABS[ $tab ] ) ? $tab : '';
		Menu::open( 'Tumbuhkan pengunjung', 'Cara jujur membawa lebih banyak orang yang memang mencari.' );
		echo '<nav class="pickme-tabs" aria-label="Bagian">';
		foreach ( self::TABS as $key => $label ) {
			printf( '<a href="%s"%s>%s</a>', esc_url( self::url( $key ) ), $key === $tab ? ' aria-current="page"' : '', esc_html( $label ) );
		}
		echo '</nav>';
		match ( $tab ) {
			''         => self::sources(),
			'bagikan'  => self::share(),
			'kalender' => self::calendar(),
			'tautan'   => self::links(),
			'pencari'  => self::search(),
			'email'    => self::email(),
		};
		echo '</div>';
	}

	/* Asal pengunjung */

	private static function sources(): void {
		$rows   = Visits::by_channel( 30 );
		$visits = array_sum( array_column( $rows, 'visits' ) );
		if ( Site::is_local() ) {
			echo '<div class="pickme-panel pickme-panel--note"><p><strong>Situs belum tayang.</strong> Pengunjung baru bisa datang setelah PickMe dipasang di hosting. Sekarang waktunya mengisi artikel dan menyiapkan kalender.</p></div>';
		}
		echo '<div class="pickme-panel"><h3>Dari mana pengunjung datang, 30 hari</h3>';
		if ( ! $visits && ! array_sum( array_column( $rows, 'clicks' ) ) ) {
			echo '<p><strong>Belum ada data.</strong> Tabel ini terisi sendiri saat ada pengunjung.</p>';
		} else {
			echo '<table class="widefat striped pickme-table pickme-table--plain"><thead><tr><th>Saluran</th><th class="pickme-num">Kunjungan</th><th class="pickme-num">30 hari sebelumnya</th><th class="pickme-num">Klik ke toko</th></tr></thead><tbody>';
			foreach ( $rows as $key => $row ) {
				printf( '<tr><td data-label="Saluran"><strong>%s</strong></td><td data-label="Kunjungan" class="pickme-num">%s</td><td data-label="30 hari sebelumnya" class="pickme-num">%s</td><td data-label="Klik ke toko" class="pickme-num">%s</td></tr>', esc_html( ( Channel::tryFrom( $key ) ?? Channel::Other )->label() ), esc_html( number_format_i18n( $row['visits'] ) ), $row['before'] ? esc_html( number_format_i18n( $row['before'] ) ) : 'Belum ada data', esc_html( number_format_i18n( $row['clicks'] ) ) );
			}
			echo '</tbody></table>';
		}
		echo '<p class="description">Satu kunjungan dihitung sekali per tab browser. Kunjunganmu saat login dan robot yang dikenali tidak dihitung. Alamat IP, cookie, dan identitas tidak disimpan. Klik bukan pesanan.</p></div>';

		$pages = array_filter( Visits::top_pages( 30 ), static fn ( int $id ): bool => null !== get_post( $id ), ARRAY_FILTER_USE_KEY );
		if ( $pages ) {
			echo '<div class="pickme-panel"><h3>Halaman yang paling sering dibuka pertama</h3><table class="widefat striped pickme-table pickme-table--plain"><thead><tr><th>Halaman</th><th class="pickme-num">Kunjungan</th></tr></thead><tbody>';
			foreach ( $pages as $id => $total ) {
				printf( '<tr><td data-label="Halaman"><a href="%s">%s</a></td><td data-label="Kunjungan" class="pickme-num">%s</td></tr>', esc_url( (string) get_permalink( $id ) ), esc_html( get_the_title( $id ) ), esc_html( number_format_i18n( $total ) ) );
			}
			echo '</tbody></table></div>';
		}
		?>
		<div class="pickme-columns pickme-columns--two">
			<div class="pickme-panel"><h3>Yang menaikkan pengunjung</h3><ul class="pickme-list"><li>Artikel yang menjawab pertanyaan nyata, terbit teratur.</li><li>Artikel lama yang diperbarui dan saling bertautan.</li><li>Satu atau dua saluran sosial yang kamu rawat.</li><li>Pembaca yang membagikan karena terbantu.</li></ul><p class="description">Pengunjung dari Google biasanya baru terasa setelah beberapa bulan. Tidak ada alat yang bisa menjaminnya.</p></div>
			<div class="pickme-panel"><h3>Yang tidak dilakukan PickMe</h3><ul class="pickme-list"><li>Robot pengunjung, kunjungan palsu, atau klik palsu.</li><li>Kiriman otomatis ke grup dan kolom komentar.</li><li>Membuka tautan toko tanpa diklik pembaca.</li></ul><p class="description">Cara seperti itu melanggar aturan Shopee Affiliate. Akun dan komisimu bisa hilang.</p></div>
		</div>
		<?php
	}

	/* Bagikan */

	private static function share(): void {
		$list = get_posts( array( 'post_type' => array( 'post', Types::PRODUCT ), 'post_status' => 'publish', 'has_password' => false, 'numberposts' => 300 ) );
		echo '<div class="pickme-panel pickme-control">';
		self::button( 'share', (bool) Growth::get( 'share' ), 'Tombol bagikan untuk pembaca' );
		echo '</div>';
		self::rules();
		if ( ! $list ) {
			printf( '<div class="pickme-panel"><p>Belum ada artikel atau produk terbit. <a href="%s">Tulis artikel pertama</a>.</p></div>', esc_url( admin_url( 'admin.php?page=pickme-studio' ) ) );
			return;
		}
		$id   = absint( $_GET['id'] ?? 0 );
		$post = array_find( $list, static fn ( \WP_Post $p ): bool => $p->ID === $id ) ?? $list[0];
		echo '<form method="get" class="pickme-filter"><input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '"><input type="hidden" name="tab" value="bagikan"><label>Yang dibagikan <select name="id">';
		foreach ( $list as $item ) {
			printf( '<option value="%d" %s>%s: %s</option>', (int) $item->ID, selected( $item->ID, $post->ID, false ), 'post' === $item->post_type ? 'Artikel' : 'Produk', esc_html( get_the_title( $item ) ) );
		}
		echo '</select></label><button class="button">Buat teks</button></form>';
		if ( get_post_meta( $post->ID, '_pickme_sample', true ) ) {
			echo '<div class="pickme-panel pickme-panel--note"><p><strong>Ini data contoh.</strong> Teks di bawah hanya untuk melihat cara kerjanya. Jangan dibagikan.</p></div>';
		} elseif ( Site::is_local() ) {
			echo '<div class="pickme-panel pickme-panel--note"><p><strong>Situs belum tayang.</strong> Tautan di bawah hanya bisa dibuka di komputermu. Salin lagi setelah situs tayang.</p></div>';
		}

		$shared = Share::shared( $post->ID );
		$image  = (string) get_the_post_thumbnail_url( $post, 'large' );
		echo '<div class="pickme-columns pickme-columns--two">';
		foreach ( Channel::shareable() as $channel ) {
			$captions = Share::captions( $post, $channel );
			$url      = $channel->tag( (string) get_permalink( $post ) );
			$date     = $shared[ $channel->value ] ?? '';
			$recent   = '' !== $date && $date > current_datetime()->modify( '-14 days' )->format( 'Y-m-d' );
			printf( '<div class="pickme-panel pickme-caption" data-pickme-caption="%s"><h3>%s</h3><p class="description">%s</p>', esc_attr( (string) wp_json_encode( $captions ) ), esc_html( $channel->label() ), esc_html( self::tip( $channel ) ) );
			if ( '' !== $date ) {
				printf( '<p class="%s">Terakhir dibagikan %s.%s</p>', $recent ? 'pickme-warn' : 'description', esc_html( wp_date( 'j M Y', strtotime( $date . ' 12:00 UTC' ) ) ), $recent ? ' Tunggu dulu, atau pakai versi teks yang berbeda untuk orang yang berbeda.' : '' );
			}
			printf( '<textarea rows="9" aria-label="Teks untuk %s">%s</textarea><div class="pickme-caption__actions"><button type="button" class="button button-primary" data-pickme-copytext>Salin teks</button>', esc_attr( $channel->label() ), esc_textarea( $captions[0] ) );
			if ( count( $captions ) > 1 ) {
				echo '<button type="button" class="button" data-pickme-version>Versi lain</button>';
			}
			if ( in_array( $channel, array( Channel::Instagram, Channel::TikTok ), true ) ) {
				printf( '<button type="button" class="button" data-pickme-copylink="%s">Salin tautan untuk bio</button>', esc_attr( $url ) );
			} else {
				printf( '<a class="button" href="%s" target="_blank" rel="noopener" data-pickme-open="%s">Buka %s</a>', esc_url( Share::open_url( $channel, $url, $captions[0], $image ) ), esc_attr( $channel->value ), esc_html( $channel->label() ) );
			}
			echo '<span role="status"></span></div>';
			Menu::form( 'growth' );
			printf( '<input type="hidden" name="id" value="%d"><input type="hidden" name="channel" value="%s"><button class="button-link" name="do" value="shared">Tandai sudah dibagikan hari ini</button></form></div>', (int) $post->ID, esc_attr( $channel->value ) );
		}
		echo '</div><p class="description">Teks dirangkai dari judul, deskripsi, dan isi halamanmu, bukan oleh AI. Sesuaikan dengan gaya bicaramu. Tautannya bertanda saluran, jadi kunjungannya terlihat di Asal pengunjung.</p>';
	}

	private static function tip( Channel $channel ): string {
		return match ( $channel ) {
			Channel::WhatsApp  => 'Status, atau obrolan dengan orang yang memang bertanya.',
			Channel::Instagram => 'Tautan di keterangan tidak bisa diklik, jadi pasang di bio atau stiker Story.',
			Channel::TikTok    => 'Rekam videomu sendiri. Jangan pura-pura sudah memakai produknya.',
			Channel::Facebook  => 'Pakai halaman (fan page), bukan profil pribadi. Salin teksnya, lalu tempel di Facebook.',
			default            => 'Pakai foto tegak yang kamu punya hak memakainya.',
		};
	}

	private static function rules(): void {
		?>
		<details class="pickme-panel pickme-more"><summary><strong>Batas membagikan menurut aturan Shopee Affiliate</strong></summary>
			<ul class="pickme-list">
				<li>Yang dibagikan dari sini adalah halaman PickMe. Tautan afiliasi tetap berada di dalam halamannya.</li>
				<li>Jangan mengirim pesan massal atau pesan yang tidak diminta, termasuk siaran WhatsApp dan grup yang tidak berkaitan.</li>
				<li>Jangan membagikan tautan tanpa isi, atau teks yang sama berulang kali ke orang yang sama.</li>
				<li>Di Facebook, pakai halaman (fan page), bukan profil pribadi.</li>
				<li>Jangan berpromosi di akun milik Shopee, penjual, atau affiliate lain tanpa izin.</li>
				<li>Iklan berbayar dan email promosi Shopee perlu persetujuan tertulis dari Shopee lebih dulu.</li>
				<li>Jangan memasang nama atau logo Shopee, dan jangan menautkan ke toko online lain.</li>
				<li>Jangan membeli lewat tautanmu sendiri.</li>
			</ul>
			<p class="description">Ringkasan dari <a href="https://help.shopee.co.id/portal/4/article/71217" target="_blank" rel="noopener">syarat program</a>, dibaca 1 Januari 2027. Aturannya bisa berubah, dan teks di sana yang berlaku. Syarat itu tidak menyebut WhatsApp secara khusus, jadi aturan umum tentang pesan massal yang dipakai.</p>
		</details>
		<?php
	}

	/* Kalender */

	private static function calendar(): void {
		$done  = Calendar::done();
		$total = count( Calendar::tasks() );
		$today = current_time( 'Y-m-d' );
		echo '<div class="pickme-panel pickme-control">';
		Menu::form( 'growth' );
		printf( '<label><strong>Tanggal situs tayang</strong> <input type="date" name="start" value="%s"></label><button class="button" name="do" value="start">Simpan</button><span>%d dari %d selesai <progress max="%d" value="%d"></progress></span></form>', esc_attr( (string) Growth::get( 'start' ) ), count( $done ), (int) $total, (int) $total, count( $done ) );
		echo '<p class="description">Isi setelah situs tayang, lalu setiap tugas mendapat tanggal. Artikel boleh ditulis lebih awal. Volume pencarian topiknya belum diperiksa, jadi cek dulu di Google Keyword Planner dan ganti bila perlu.</p></div>';
		Menu::form( 'growth' );
		foreach ( Calendar::grouped() as $day => $tasks ) {
			printf( '<h2 class="pickme-title">%s</h2><div class="pickme-panel pickme-tasks">', esc_html( Calendar::PERIODS[ $day ] ) );
			foreach ( $tasks as $key => [ $from, $to, $title, $why, $go ] ) {
				$is_done = isset( $done[ $key ] );
				$end     = Calendar::date( $to );
				$when    = $end ? wp_date( 'j M Y', Calendar::date( $from )->getTimestamp() ) . ( $from === $to ? '' : ' sampai ' . wp_date( 'j M Y', $end->getTimestamp() ) ) : ( $from === $to ? "Hari $from" : "Hari $from sampai $to" );
				$late    = ! $is_done && $end && $end->format( 'Y-m-d' ) < $today;
				$link    = is_array( $go ) ? add_query_arg( array( 'page' => 'pickme-studio', 'kata' => rawurlencode( $go[0] ), 'jenis' => $go[1] ), admin_url( 'admin.php' ) ) : ( '' !== $go ? admin_url( $go ) : '' );
				printf(
					'<div class="pickme-task%s"><button class="pickme-check" role="checkbox" aria-checked="%s" aria-label="%s" name="task" value="%s"></button><div><strong>%s</strong><p>%s</p><span class="%s">%s%s</span></div>%s</div>',
					$is_done ? ' is-done' : '',
					$is_done ? 'true' : 'false',
					esc_attr( $title ),
					esc_attr( $key ),
					esc_html( $title ),
					esc_html( $why ),
					$late ? 'pickme-warn' : 'description',
					esc_html( $when ),
					$is_done ? ', selesai ' . esc_html( wp_date( 'j M Y', strtotime( $done[ $key ] . ' 12:00 UTC' ) ) ) : ( $late ? ', terlewat' : '' ),
					'' !== $link && ! $is_done ? sprintf( '<a class="button" href="%s">%s</a>', esc_url( $link ), is_array( $go ) ? 'Siapkan artikel' : 'Buka' ) : ''
				);
			}
			echo '</div>';
		}
		echo '</form>';
	}

	/* Tautan antarartikel */

	private static function links(): void {
		$report = InnerLinks::report();
		echo '<div class="pickme-panel"><h3>Artikel yang belum ditaut dari artikel lain</h3><p class="description">Tautan antarartikel membuat pembaca membuka halaman kedua, dan membantu Google menemukan artikel baru.</p>';
		if ( ! $report['total'] ) {
			echo '<p><strong>Belum ada data.</strong> Daftar ini terisi setelah ada artikel terbit.</p></div>';
			return;
		}
		if ( ! $report['lonely'] ) {
			echo '<p class="pickme-ok">Semua artikel sudah ditaut. Bagus!</p></div>';
			return;
		}
		echo '<table class="widefat striped pickme-table pickme-table--plain"><thead><tr><th style="width:50%">Artikel ini</th><th style="width:50%">Tautkan dari</th></tr></thead><tbody>';
		foreach ( $report['lonely'] as [ 'post' => $post, 'from' => $from ] ) {
			$sources = array_map( static fn ( int $id ): string => sprintf( '<a href="%s">%s</a>', esc_url( admin_url( "post.php?post=$id&action=edit&pickme=1" ) ), esc_html( get_the_title( $id ) ) ), $from );
			printf( '<tr><td data-label="Artikel ini"><a href="%s"><strong>%s</strong></a></td><td data-label="Tautkan dari">%s</td></tr>', esc_url( (string) get_permalink( $post ) ), esc_html( get_the_title( $post ) ), $sources ? wp_kses_post( implode( '<br>', $sources ) ) : 'Belum ada artikel yang berkaitan. Tulis satu artikel pendukung.' );
		}
		echo '</tbody></table><p class="description">Buka artikel di kolom kanan, lalu pakai tombol <strong>Sisipkan</strong> pada bagian Saran tautan di panel PickMe SEO.</p></div>';
	}

	/* Mesin pencari */

	private static function search(): void {
		$sitemap = home_url( defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) ? '/sitemap_index.xml' : '/wp-sitemap.xml' );
		$blocked = IndexNow::blocked();
		$done    = (bool) Growth::get( 'search_done' );
		echo '<div class="pickme-columns pickme-columns--two"><div class="pickme-panel"><h3>Google <span class="pickme-tag">' . ( $done ? 'Sudah kamu kirim' : 'Belum dikirim' ) . '</span></h3>';
		echo '<p>Google menemukan artikel baru lewat sitemap. Cukup dikirim sekali.</p><ol class="pickme-steps"><li>Buka <a href="https://search.google.com/search-console" target="_blank" rel="noopener">Google Search Console</a>, lalu tambahkan alamat PickMe yang sudah tayang.</li><li>Pilih menu <strong>Sitemaps</strong>.</li><li>Tempel alamat ini, lalu klik <strong>Submit</strong>.</li></ol>';
		printf( '<p><code>%s</code></p>', esc_html( $sitemap ) );
		if ( Site::is_local() ) {
			echo '<p class="pickme-warn">Lakukan setelah situs tayang. Google tidak dapat melihat situs di komputermu.</p>';
		} elseif ( ! get_option( 'blog_public' ) ) {
			echo '<p class="pickme-warn">WordPress sedang meminta mesin pencari tidak mengindeks situs ini. Matikan di Settings, Reading.</p>';
		}
		Menu::form( 'growth' );
		printf( '<button class="button" name="do" value="search_done">%s</button></form></div>', $done ? 'Tandai belum dikirim' : 'Tandai sudah dikirim' );

		echo '<div class="pickme-panel"><h3>Bing dan lainnya</h3><p>Lewat IndexNow, PickMe memberi tahu Bing dan mesin pencari lain yang mendukungnya saat halaman terbit atau berubah. Google tidak memakai IndexNow. Yang dikirim hanya alamat halaman yang sudah terbit.</p>';
		self::button( 'indexnow', (bool) Growth::get( 'indexnow' ), 'Pemberitahuan otomatis' );
		if ( '' !== $blocked ) {
			echo '<p class="pickme-warn">' . esc_html( $blocked ) . '</p>';
		}
		$log = (array) get_option( IndexNow::LOG, array() );
		if ( $log ) {
			echo '<ul class="pickme-list">';
			foreach ( $log as $row ) {
				printf( '<li>%s: %d halaman. %s.</li>', esc_html( wp_date( 'j M Y, H.i', $row['at'] ) ), (int) $row['count'], esc_html( IndexNow::explain( (int) $row['code'] ) ) );
			}
			echo '</ul>';
		} else {
			echo '<p class="description">Belum ada pemberitahuan terkirim.</p>';
		}
		echo '<p class="description">Diterima berarti alamatnya sudah dicatat, bukan jaminan tampil di hasil pencarian.</p></div></div>';
	}

	/* Daftar email */

	private static function email(): void {
		$url = (string) Growth::get( 'list_url' );
		echo '<div class="pickme-columns pickme-columns--two"><div class="pickme-panel"><h3>Formulir daftar email <span class="pickme-tag">' . ( '' !== $url ? 'Tampil' : 'Belum terhubung' ) . '</span></h3><p>Pembaca yang mendaftar bisa kamu kabari saat ada panduan baru. Formulirnya tampil di beranda dan di bawah artikel setelah terhubung.</p>';
		Menu::form( 'growth' );
		printf( '<div class="pickme-grid pickme-grid--wide-first"><label>Alamat formulir dari layanan email<input type="url" name="list_url" value="%s" placeholder="https://"><span class="description">Kosongkan untuk menyembunyikan formulir.</span></label><label>Nama kolom email<input type="text" name="list_field" value="%s"><span class="description">Terlihat di kode formulir, misalnya EMAIL.</span></label></div>', esc_attr( $url ), esc_attr( (string) Growth::get( 'list_field' ) ) );
		echo '<p><button class="button button-primary" name="do" value="email">Simpan</button></p></form></div>';
		?>
		<div class="pickme-panel"><h3>Cara menghubungkan</h3>
			<ol class="pickme-steps"><li>Buat akun di layanan email, misalnya Brevo, MailerLite, atau Mailchimp. Cek batas paket gratisnya di situs mereka.</li><li>Buat formulir pendaftaran dan nyalakan konfirmasi lewat email (double opt-in).</li><li>Ambil kode HTML formulirnya. Salin alamat setelah tulisan <code>action=</code> dan nama kolom email setelah <code>name=</code>.</li><li>Tempel di sini, lalu coba daftar dengan emailmu sendiri.</li></ol>
			<p class="description">Alamat pembaca disimpan di layanan itu, bukan di situsmu. Layanan itu juga yang mengurus tombol berhenti berlangganan. Sebutkan layanannya di kebijakan privasi.</p>
			<p class="pickme-warn">Isi email dengan tautan ke artikel PickMe, bukan tautan Shopee. Email promosi Shopee perlu persetujuan tertulis dari Shopee.</p>
		</div></div>
		<?php
	}

	/** Ringkasan singkat untuk halaman Ringkasan PickMe. */
	public static function summary(): void {
		$next   = Calendar::next();
		$visits = array_sum( array_column( Visits::by_channel( 7 ), 'visits' ) );
		printf( '<div class="pickme-panel pickme-monitor"><h3>Tumbuhkan pengunjung</h3><p>Kunjungan 7 hari: <strong>%s</strong></p>', $visits ? esc_html( number_format_i18n( $visits ) ) : 'Belum ada data' );
		if ( $next ) {
			printf( '<p>Tugas berikutnya: <a href="%s">%s</a></p>', esc_url( self::url( 'kalender' ) ), esc_html( $next[3] ) );
		}
		printf( '<p><a class="button" href="%s">Buka</a></p></div>', esc_url( self::url() ) );
	}
}
