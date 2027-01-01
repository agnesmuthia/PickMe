<?php
declare(strict_types=1);

namespace PickMe\Core\Admin;

use PickMe\Core\Article\Analyzer;
use PickMe\Core\Article\Studio;
use PickMe\Core\Article\Templates;
use PickMe\Core\Product\Types;

defined( 'ABSPATH' ) || exit;

/** Halaman "Tulis artikel SEO": membuat draft baru dan melihat skor artikel yang ada. */
final class StudioPage {
	public static function register(): void {
		add_action( 'admin_post_pickme_article', self::create( ... ) );
	}

	private static function create(): never {
		check_admin_referer( 'pickme_article' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( 'Kamu tidak punya izin menulis artikel.', '', array( 'response' => 403 ) );
		}
		$result = Studio::create( wp_unslash( $_POST ) );
		if ( is_string( $result ) ) {
			Menu::back( 'pickme-studio', array( $result ) );
		}
		wp_safe_redirect( admin_url( "post.php?post=$result&action=edit&pickme=1" ) );
		exit;
	}

	public static function render(): void {
		Menu::open( 'Tulis artikel SEO', 'Isi kata kunci, pilih jenisnya, lalu PickMe menyiapkan kerangka dan memeriksa tulisanmu.' );
		echo '<div class="pickme-columns pickme-columns--studio"><div class="pickme-panel">';
		Menu::form( 'article' );
		self::form();
		echo '</form></div><div>';
		self::guide();
		echo '</div></div><h2 class="pickme-title">Artikelmu</h2>';
		self::articles();
		echo '</div>';
	}

	private static function form(): void {
		// Isian awal dari Kalender 90 hari. Hanya mengisi kotak, tidak menyimpan apa pun.
		$keyword = isset( $_GET['kata'] ) && is_string( $_GET['kata'] ) ? sanitize_text_field( wp_unslash( $_GET['kata'] ) ) : '';
		$chosen  = sanitize_key( $_GET['jenis'] ?? '' );
		$chosen  = isset( Templates::formats()[ $chosen ] ) ? $chosen : 'rekomendasi';
		echo '<h3><span class="pickme-step__no">1</span> Apa yang dicari orang?</h3><div class="pickme-grid pickme-grid--two">';
		printf( '<label>Kata kunci utama<input type="text" name="keyword" value="%s" required maxlength="120" placeholder="vacuum cleaner untuk rumah kecil"><span class="description">Kalimat yang akan diketik orang di Google.</span></label>', esc_attr( $keyword ) );
		echo '<label>Kata kunci pendukung<input type="text" name="keywords" maxlength="300" placeholder="vacuum hemat listrik, vacuum ringan"><span class="description">Boleh kosong. Pisahkan dengan koma.</span></label></div>';

		echo '<h3><span class="pickme-step__no">2</span> Jenis artikel</h3><div class="pickme-choices">';
		foreach ( Templates::formats() as $key => $format ) {
			printf( '<label class="pickme-choice"><input type="radio" name="format" value="%s" required %s><span><strong>%s</strong>%s<em>Contoh: %s</em></span></label>', esc_attr( $key ), checked( $key, $chosen, false ), esc_html( $format['label'] ), esc_html( $format['help'] ), esc_html( $format['example'] ) );
		}

		echo '</div><h3><span class="pickme-step__no">3</span> Kategori dan produk</h3><div class="pickme-grid pickme-grid--two"><label>Kategori<select name="category"><option value="0">Pilih nanti</option>';
		foreach ( Types::tree() as $branch ) {
			printf( '<option value="%d">%s</option>', (int) $branch['term']->term_id, esc_html( html_entity_decode( $branch['term']->name, ENT_QUOTES ) ) );
			foreach ( $branch['children'] as $child ) {
				printf( '<option value="%d">&nbsp;&nbsp;&nbsp;%s</option>', (int) $child->term_id, esc_html( html_entity_decode( $child->name, ENT_QUOTES ) ) );
			}
		}
		echo '</select></label><label>Ditulis untuk siapa<input type="text" name="audience" maxlength="100" placeholder="penghuni kos"><span class="description">Boleh kosong.</span></label></div>';

		$products = get_posts( array( 'post_type' => Types::PRODUCT, 'post_status' => 'publish', 'numberposts' => 300, 'orderby' => 'title', 'order' => 'ASC' ) );
		if ( $products ) {
			echo '<p><strong>Produk yang dibahas</strong></p><div class="pickme-scroll">';
			foreach ( $products as $product ) {
				printf( '<label><input type="checkbox" name="products[]" value="%d"> %s</label>', (int) $product->ID, esc_html( get_the_title( $product ) ) );
			}
			echo '</div>';
		} else {
			printf( '<p class="description">Belum ada produk terbit. Artikel tetap bisa dibuat, atau <a href="%s">tambah produk dulu</a>.</p>', esc_url( admin_url( 'post-new.php?post_type=' . Types::PRODUCT ) ) );
		}

		echo '<details class="pickme-more"><summary>Sudah punya tulisan? Tempel di sini</summary><div class="pickme-grid pickme-grid--wide-first"><label><textarea name="text" rows="8" placeholder="Tempel artikelmu. Beri ## di depan subjudul."></textarea><span class="description">Kata-katamu tidak diubah. PickMe hanya memeriksa dan memberi saran.</span></label></div></details>';
		echo '<p><button class="button button-primary button-hero">Buat draft artikel</button></p>';
	}

	private static function guide(): void {
		?>
		<div class="pickme-panel">
			<h3>Cara kerjanya</h3>
			<ol class="pickme-steps">
				<li>PickMe membuat draft dengan judul, kerangka, kotak produk, dan pengungkapan afiliasi.</li>
				<li>Kamu mengisi bagian yang berisi petunjuk abu-abu.</li>
				<li>Panel <strong>PickMe SEO</strong> di kanan editor menilai tulisanmu sambil kamu mengetik dan menyebutkan yang perlu diperbaiki.</li>
				<li>Terbitkan setelah kamu puas.</li>
			</ol>
		</div>
		<div class="pickme-panel">
			<h3>Gratis, tanpa AI</h3>
			<p>Alat ini tidak menulis isi artikel untukmu. Asisten AI yang bisa menulis dan memperbaiki kalimat memerlukan kunci API berbayar, dan belum dipasang.</p>
			<p class="description">Skor dihitung dengan pedoman PickMe. Ini bukan skor Google dan tidak menjamin peringkat.</p>
		</div>
		<?php
	}

	private static function articles(): void {
		$posts = get_posts( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft', 'pending', 'future' ), 'numberposts' => 20, 'orderby' => 'modified', 'perm' => 'editable' ) );
		if ( ! $posts ) {
			echo '<div class="pickme-panel"><p>Belum ada artikel. Mulai dari formulir di atas.</p></div>';
			return;
		}
		$status = array( 'publish' => 'Terbit', 'draft' => 'Draft', 'pending' => 'Menunggu', 'future' => 'Terjadwal' );
		echo '<table class="widefat striped pickme-table pickme-table--plain"><thead><tr><th>Artikel</th><th>Skor</th><th>Perbaiki dulu</th><th class="pickme-num">Kata</th></tr></thead><tbody>';
		foreach ( $posts as $post ) {
			$result = Analyzer::post( $post );
			printf(
				'<tr><td data-label="Artikel"><a href="%s"><strong>%s</strong></a><br><span class="description">%s, %s</span></td><td data-label="Skor">%s</td><td data-label="Perbaiki dulu">%s</td><td data-label="Kata" class="pickme-num">%s</td></tr>',
				esc_url( admin_url( "post.php?post={$post->ID}&action=edit&pickme=1" ) ),
				esc_html( get_the_title( $post ) ?: 'Tanpa judul' ),
				esc_html( $status[ $post->post_status ] ),
				esc_html( get_the_modified_date( 'j M Y', $post ) ),
				self::score( $result['score'] ), // phpcs:ignore WordPress.Security.EscapeOutput -- di-escape di score().
				esc_html( self::first_problem( $result['checks'] ) ),
				esc_html( number_format_i18n( $result['words'] ) )
			);
		}
		echo '</tbody></table>';
	}

	public static function score( ?int $score ): string {
		if ( null === $score ) {
			return '<span class="description">Belum cukup isi</span>';
		}
		return sprintf( '<span class="pickme-score is-%s">%d</span>', $score >= 80 ? 'good' : ( $score >= 60 ? 'fair' : 'poor' ), $score );
	}

	/** @param list<array<string, mixed>> $checks */
	public static function first_problem( array $checks ): string {
		$all = array_merge( ...array_column( $checks, 'problems' ) );
		foreach ( array( 'high', 'mid', 'low' ) as $level ) {
			foreach ( $all as $problem ) {
				if ( $level === $problem['level'] ) {
					return $problem['text'];
				}
			}
		}
		return 'Tidak ada. Bagus!';
	}
}
