<?php
declare(strict_types=1);

namespace PickMe\Core\Article;

use PickMe\Core\Support\Parse;

defined( 'ABSPATH' ) || exit;

/**
 * Kerangka artikel untuk lima format.
 *
 * Petunjuk menulis memakai placeholder paragraf, jadi tidak pernah ikut terbit.
 * Fakta hanya diambil dari data produk.
 */
final class Templates {
	/** @return array<string, array{label: string, help: string, example: string}> */
	public static function formats(): array {
		return array(
			'rekomendasi'  => array( 'label' => 'Rekomendasi', 'help' => 'Beberapa pilihan untuk satu kebutuhan.', 'example' => 'vacuum cleaner untuk rumah kecil' ),
			'perbandingan' => array( 'label' => 'Perbandingan', 'help' => 'Dua sampai empat produk berdampingan.', 'example' => 'air fryer vs oven listrik' ),
			'panduan'      => array( 'label' => 'Panduan belanja', 'help' => 'Cara memilih, langkah demi langkah.', 'example' => 'cara memilih laptop untuk kuliah' ),
			'anggaran'     => array( 'label' => 'Sesuai anggaran', 'help' => 'Pilihan di bawah harga tertentu.', 'example' => 'peralatan dapur di bawah Rp300 ribu' ),
			'solusi'       => array( 'label' => 'Solusi masalah', 'help' => 'Mulai dari masalah pembaca.', 'example' => 'peralatan rumah untuk ruangan sempit' ),
		);
	}

	/** @param list<array<string, mixed>> $products */
	public static function title( string $format, string $keyword, array $products ): string {
		$name  = mb_strtoupper( mb_substr( $keyword, 0, 1 ) ) . mb_substr( $keyword, 1 );
		$count = count( $products );
		$title = match ( $format ) {
			'rekomendasi'  => ( $count > 1 ? "$count " : '' ) . 'Rekomendasi ' . preg_replace( '/^rekomendasi\s+/iu', '', $keyword ) . ' Sesuai Kebutuhan',
			'perbandingan' => "$name: Mana yang Cocok Untukmu?",
			'panduan'      => ( preg_match( '/^(cara|panduan|tips|hal)\b/iu', $keyword ) ? $name : "Cara Memilih $keyword" ) . ': Hal yang Perlu Dicek',
			'anggaran'     => "$name: Pilihan dan Cara Memilihnya",
			default        => "$name: Pilihan yang Bisa Membantu",
		};
		return trim( $title );
	}

	/** @param list<array<string, mixed>> $products */
	public static function description( string $format, string $keyword, array $products ): string {
		$count = count( $products );
		return match ( $format ) {
			'perbandingan' => "Bingung memilih $keyword? Lihat perbedaan utama, kelebihan, kekurangan, dan siapa yang cocok memakai masing-masing.",
			'panduan'      => ucfirst( "$keyword: hal yang perlu dicek sebelum membeli, kesalahan yang sering terjadi, dan pilihan yang bisa dipertimbangkan." ),
			default        => "Mencari $keyword? Lihat " . ( $count > 1 ? "$count pilihan" : 'pilihan' ) . ' beserta kelebihan, kekurangan, dan siapa yang cocok memakainya sebelum kamu membeli.',
		};
	}

	/** @param list<array<string, mixed>> $products */
	public static function content( string $format, string $keyword, array $products, string $audience = '' ): string {
		$reader = '' !== $audience ? $audience : 'pembaca';
		$ids    = array_column( $products, 'id' );
		$out    = self::block( 'pickme/disclosure' )
			. self::hint( "Pembuka, 2 sampai 3 kalimat. Sebut \"$keyword\", masalah yang dihadapi $reader, dan apa yang akan mereka dapat dari artikel ini." );

		$each = implode( '', array_map( static fn ( array $p ): string => self::product( $p ), $products ) );
		if ( '' === $each ) {
			$each = self::heading( 'Nama produk pertama', 3 ) . self::hint( 'Jelaskan untuk siapa produk ini. Tambahkan blok Kotak produk dengan tombol +.' );
		}
		$check   = self::heading( 'Hal yang perlu dicek sebelum membeli' ) . self::hint( 'Sebutkan 3 sampai 5 hal, dan jelaskan alasannya. Contoh: ukuran, daya listrik, garansi.' ) . self::list( array( '' ) );
		$compare = count( $ids ) > 1 ? self::heading( 'Perbandingan singkat' ) . self::block( 'pickme/compare', array( 'productIds' => array_slice( $ids, 0, 4 ) ) ) : '';

		$out .= match ( $format ) {
			'perbandingan' => ( $compare ?: self::heading( 'Perbandingan singkat' ) . self::block( 'pickme/compare' ) )
				. self::heading( 'Perbedaan utama' ) . self::hint( 'Jelaskan 2 atau 3 perbedaan yang paling terasa saat dipakai. Ambil dari spesifikasi yang punya sumber.' )
				. $each,
			'panduan'      => self::heading( 'Kenali kebutuhanmu dulu' ) . self::hint( 'Ajak pembaca menjawab: dipakai untuk apa, oleh siapa, dan seberapa sering?' )
				. $check
				. self::heading( 'Kesalahan yang sering terjadi' ) . self::hint( 'Tulis kesalahan umum dan cara menghindarinya.' )
				. ( $products ? self::heading( 'Pilihan yang bisa dipertimbangkan' ) . $each : '' ),
			'anggaran'     => self::heading( 'Apa yang wajar diharapkan di harga ini' ) . self::hint( 'Jujur tentang apa yang didapat dan apa yang harus dikorbankan.' )
				. self::heading( 'Pilihan yang masuk anggaran' ) . $each . $compare . $check,
			'solusi'       => self::heading( 'Kenapa masalah ini terjadi' ) . self::hint( 'Jelaskan penyebabnya dengan bahasa sehari-hari.' )
				. self::heading( 'Cara mengatasinya tanpa membeli' ) . self::hint( 'Beri langkah yang bisa dicoba dulu. Bagian ini membangun kepercayaan.' )
				. self::heading( 'Produk yang bisa membantu' ) . $each,
			default        => self::heading( 'Pilihan kami' ) . $each . $compare . $check,
		};

		$out .= self::heading( 'Pertanyaan yang sering diajukan' )
			. self::heading( 'Tulis pertanyaan pertama', 3 ) . self::hint( 'Ambil dari pertanyaan nyata, misalnya kotak "Orang lain juga bertanya" di Google.' )
			. self::heading( 'Kesimpulan' ) . self::hint( 'Bantu pembaca memutuskan: kalau kebutuhannya A, pilih ini. Kalau B, pilih itu.' );

		$sources = array();
		foreach ( $products as $product ) {
			foreach ( $product['facts'] as $fact ) {
				if ( '' !== $fact['source_url'] ) {
					$sources[ $fact['source_url'] ] ??= $product['name'];
				}
			}
		}
		if ( $sources ) {
			$out .= self::heading( 'Sumber' ) . self::list( array_map( static fn ( string $url, string $name ): string => esc_html( $name ) . ': <a href="' . esc_url( $url ) . '">' . esc_html( (string) wp_parse_url( $url, PHP_URL_HOST ) ) . '</a>', array_keys( $sources ), $sources ) );
		}
		return $out;
	}

	/** Mengubah tulisan yang ditempel menjadi blok, tanpa mengubah kata-katanya. */
	public static function from_text( string $text ): string {
		$out = self::block( 'pickme/disclosure' );
		foreach ( preg_split( '/\n\s*\n|\n(?=#)|(?<=\n)(?=#)/', str_replace( "\r", '', $text ) ) ?: array() as $part ) {
			$lines = Parse::lines( $part );
			if ( ! $lines ) {
				continue;
			}
			if ( preg_match( '/^(#{1,6})\s+(.+)$/u', $lines[0], $m ) ) {
				$out .= self::heading( $m[2], max( 2, strlen( $m[1] ) ) );
				array_shift( $lines );
			}
			if ( ! $lines ) {
				continue;
			}
			$is_list = array() === array_filter( $lines, static fn ( string $l ): bool => ! preg_match( '/^[-*•]\s+/u', $l ) );
			$out    .= $is_list
				? self::list( array_map( static fn ( string $l ): string => esc_html( (string) preg_replace( '/^[-*•]\s+/u', '', $l ) ), $lines ) )
				: "<!-- wp:paragraph -->\n<p>" . implode( '<br>', array_map( esc_html( ... ), $lines ) ) . "</p>\n<!-- /wp:paragraph -->\n\n";
		}
		return $out;
	}

	/** @param array<string, mixed> $product */
	private static function product( array $product ): string {
		$out = self::heading( $product['name'], 3 ) . self::block( 'pickme/product', array( 'productId' => $product['id'] ) )
			. self::hint( 'Jelaskan dengan kata-katamu sendiri kenapa produk ini masuk daftar. Jangan menulis pengalaman memakai bila belum pernah mencoba.' );
		foreach ( array( 'Kelebihan' => $product['pros'], 'Kekurangan' => $product['cons'] ) as $label => $list ) {
			if ( $list ) {
				$out .= "<!-- wp:paragraph -->\n<p><strong>$label</strong></p>\n<!-- /wp:paragraph -->\n\n" . self::list( array_map( esc_html( ... ), $list ) );
			}
		}
		return $out;
	}

	/** @param array<string, mixed> $attrs */
	private static function block( string $name, array $attrs = array() ): string {
		return "<!-- wp:$name " . ( $attrs ? serialize_block_attributes( $attrs ) . ' ' : '' ) . "/-->\n\n";
	}

	private static function hint( string $text ): string {
		return '<!-- wp:paragraph ' . serialize_block_attributes( array( 'placeholder' => $text ) ) . " -->\n<p></p>\n<!-- /wp:paragraph -->\n\n";
	}

	private static function heading( string $text, int $level = 2 ): string {
		$attrs = 2 === $level ? '' : ' {"level":' . $level . '}';
		return "<!-- wp:heading$attrs -->\n<h$level class=\"wp-block-heading\">" . esc_html( $text ) . "</h$level>\n<!-- /wp:heading -->\n\n";
	}

	/** @param list<string> $html Sudah di-escape. */
	private static function list( array $html ): string {
		return "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . implode( '', array_map( static fn ( string $i ): string => "<!-- wp:list-item -->\n<li>$i</li>\n<!-- /wp:list-item -->", $html ) ) . "</ul>\n<!-- /wp:list -->\n\n";
	}
}
