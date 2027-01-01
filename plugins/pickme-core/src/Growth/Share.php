<?php
declare(strict_types=1);

namespace PickMe\Core\Growth;

use PickMe\Core\Article\Text;
use PickMe\Core\Product\Types;
use PickMe\Core\Seo\Meta;

use const PickMe\Core\FILE;
use const PickMe\Core\VERSION;

defined( 'ABSPATH' ) || exit;

/** Tombol bagikan untuk pembaca dan teks siap salin untuk admin. */
final class Share {
	private const string SHARED = '_pickme_shared';

	public static function register(): void {
		add_action( 'wp_enqueue_scripts', self::assets( ... ) );
		add_filter( 'the_content', self::after_content( ... ), 20 );
		add_filter( 'render_block_pickme-theme/product-single', static fn ( string $html ): string => '' !== $html && self::is_shown( Types::PRODUCT ) ? $html . '<section class="pm-sec">' . self::buttons( get_queried_object_id() ) . '</section>' : $html );
	}

	private static function is_shown( string $type ): bool {
		return Growth::get( 'share' ) && is_singular( $type ) && 'publish' === get_post_status( get_queried_object_id() );
	}

	private static function assets(): void {
		if ( self::is_shown( 'post' ) || self::is_shown( Types::PRODUCT ) ) {
			wp_enqueue_style( 'pickme-share', plugins_url( 'assets/share.css', FILE ), array(), VERSION );
			wp_enqueue_script( 'pickme-share', plugins_url( 'assets/share.js', FILE ), array(), VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		}
	}

	private static function after_content( string $html ): string {
		return self::is_shown( 'post' ) && get_the_ID() === get_queried_object_id() && ! doing_filter( 'get_the_excerpt' ) ? $html . self::buttons( get_queried_object_id() ) : $html;
	}

	/** Alamat untuk membuka aplikasi dengan isian siap kirim, atau teks kosong bila tidak ada jalur resminya. */
	public static function open_url( Channel $channel, string $url, string $text, string $image = '' ): string {
		return match ( $channel ) {
			Channel::WhatsApp  => 'https://wa.me/?text=' . rawurlencode( $text ),
			Channel::Facebook  => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url ),
			Channel::Pinterest => 'https://www.pinterest.com/pin/create/button/?url=' . rawurlencode( $url ) . '&description=' . rawurlencode( $text ) . ( '' !== $image ? '&media=' . rawurlencode( $image ) : '' ),
			default            => '',
		};
	}

	private static function plain_title( int $id ): string {
		return trim( wp_strip_all_tags( html_entity_decode( get_the_title( $id ), ENT_QUOTES ) ) );
	}

	private static function buttons( int $id ): string {
		$title = self::plain_title( $id );
		$image = (string) get_the_post_thumbnail_url( $id, 'large' );
		$html  = '';
		foreach ( array( Channel::WhatsApp, Channel::Facebook, Channel::Pinterest ) as $channel ) {
			$url   = $channel->tag( (string) get_permalink( $id ), 'dibagikan' );
			$text  = Channel::WhatsApp === $channel ? "$title\n$url" : $title;
			$html .= sprintf( '<a href="%s" target="_blank" rel="nofollow noopener">%s<span class="screen-reader-text">, membuka tab baru</span></a>', esc_url( self::open_url( $channel, $url, $text, $image ) ), esc_html( $channel->label() ) );
		}
		return sprintf( '<div class="pickme-share"><strong>Bagikan ke yang membutuhkan</strong><div>%s<button type="button" data-pickme-copy="%s">Salin tautan</button></div><span role="status"></span></div>', $html, esc_url( (string) get_permalink( $id ) ) );
	}

	/* Teks siap salin */

	/** @return array{title: string, text: string, points: list<string>, question: string, tags: string, affiliate: bool} */
	private static function material( \WP_Post $post ): array {
		$points   = array();
		$question = '';
		if ( Types::PRODUCT === $post->post_type ) {
			$product   = pickme_core_get_product( $post->ID );
			$text      = (string) ( $product['summary'] ?? '' );
			$points    = array_slice( (array) ( $product['pros'] ?? array() ), 0, 3 );
			$affiliate = true;
			$question  = '' !== ( $product['pick_if'] ?? '' ) ? 'Pilih kalau ' . self::lower( $product['pick_if'] ) . ( '' !== $product['skip_if'] ? "\nLewati kalau " . self::lower( $product['skip_if'] ) : '' ) : '';
		} else {
			$parsed    = Text::from( $post->post_content );
			$text      = Meta::description( $post->ID ) ?: wp_html_excerpt( $parsed->paragraphs[0] ?? '', 160, '…' );
			$affiliate = array() !== $parsed->products;
			foreach ( $parsed->headings as $heading ) {
				if ( '' !== $heading['text'] && $heading['words'] > 0 && ! preg_match( '/kesimpulan|pertanyaan|pilihan kami|^tulis |sumber/iu', $heading['text'] ) ) {
					$points[] = $heading['text'];
				}
			}
			$points   = array_slice( $points, 0, 4 );
			$keyword  = Meta::get( $post->ID )['keyword'];
			$question = '' !== $keyword ? 'Lagi cari tahu soal ' . $keyword . '?' : '';
		}
		$terms = get_the_terms( $post, Types::CATEGORY );
		$tags  = array_map( static fn ( \WP_Term $t ): string => html_entity_decode( $t->name, ENT_QUOTES ), is_array( $terms ) ? array_slice( $terms, 0, 2 ) : array() );
		$tags  = array_map( static fn ( string $t ): string => '#' . preg_replace( '/[^\p{L}\p{N}]/u', '', ucwords( $t ) ), array( ...$tags, 'Panduan Belanja' ) );
		return array(
			'title'     => self::plain_title( $post->ID ),
			'text'      => trim( $text ),
			'points'    => array_values( $points ),
			'question'  => $question,
			'tags'      => implode( ' ', array_unique( $tags ) ),
			'affiliate' => $affiliate,
		);
	}

	private static function lower( string $text ): string {
		return mb_strtolower( mb_substr( $text, 0, 1 ) ) . mb_substr( $text, 1 );
	}

	/** @return list<string> Beberapa versi, supaya teks yang sama tidak dikirim berulang. */
	public static function captions( \WP_Post $post, Channel $channel ): array {
		$m      = self::material( $post );
		$url    = $channel->tag( (string) get_permalink( $post ) );
		$points = $m['points'] ? "- " . implode( "\n- ", $m['points'] ) : '';
		$bodies = array_filter(
			array(
				$m['title'] . ( '' !== $m['text'] ? "\n\n" . $m['text'] : '' ),
				'' !== $points ? $m['title'] . "\n\nYang dibahas:\n" . $points : '',
				'' !== $m['question'] ? $m['question'] . "\n\n" . ( Types::PRODUCT === $post->post_type || '' === $m['text'] ? $m['title'] : $m['text'] ) : '',
			)
		);
		$note = $m['affiliate'] ? "\n\nHalamannya memuat tautan afiliasi." : '';
		$make = static fn ( string $body ): string => match ( $channel ) {
			Channel::WhatsApp, Channel::Facebook => "$body\n\nSelengkapnya: $url$note",
			Channel::Instagram                   => "$body\n\nTautan lengkapnya ada di bio.$note\n\n{$m['tags']}",
			Channel::TikTok                      => "Naskah singkat\n\nPembuka (3 detik): " . strtok( $body, "\n" ) . "\n\nIsi (20 detik):\n" . ( $points ?: $m['text'] ?: 'Sebut satu hal yang paling membantu dari halaman ini.' ) . "\n\nPenutup (5 detik): Panduan lengkapnya ada di tautan bio.\n\nKeterangan video: {$m['title']}$note {$m['tags']}",
			default                              => mb_substr( str_replace( "\n\n", "\n", $body ), 0, 440 ) . ( $m['affiliate'] ? "\nHalamannya memuat tautan afiliasi." : '' ),
		};
		return array_values( array_unique( array_map( $make, $bodies ) ) );
	}

	/** @return array<string, string> Saluran ke tanggal terakhir dibagikan. */
	public static function shared( int $id ): array {
		$saved = get_post_meta( $id, self::SHARED, true );
		return is_array( $saved ) ? $saved : array();
	}

	public static function mark( int $id, Channel $channel ): void {
		update_post_meta( $id, self::SHARED, array( $channel->value => current_time( 'Y-m-d' ) ) + self::shared( $id ) );
	}
}
