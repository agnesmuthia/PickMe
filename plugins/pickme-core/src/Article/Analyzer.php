<?php
declare(strict_types=1);

namespace PickMe\Core\Article;

use PickMe\Core\Product\Offers;
use PickMe\Core\Product\Types;
use PickMe\Core\Seo\Meta;
use PickMe\Core\Support\Site;

defined( 'ABSPATH' ) || exit;

/**
 * Menilai artikel dengan aturan terbuka, tanpa AI dan tanpa layanan luar.
 *
 * Setiap bagian mulai dari 100 lalu dikurangi untuk setiap masalah. Ini pedoman PickMe, bukan skor Google.
 */
final class Analyzer {
	/** Nilai yang dikurangi menurut beratnya masalah. */
	private const array COST = array( 'high' => 80, 'mid' => 30, 'low' => 15 );

	/** Panjang yang biasanya cukup untuk membahas tiap jenis. Google tidak menetapkan jumlah kata. */
	private const array WORDS = array( 'rekomendasi' => 800, 'perbandingan' => 600, 'panduan' => 700, 'anggaran' => 700, 'solusi' => 500 );

	public const int MIN_WORDS = 100;

	/** @var list<array<string, mixed>> */
	private array $checks = array();

	/** @param array<string, mixed> $data */
	private function __construct( private readonly array $data, private readonly Text $text ) {}

	/** @return array<string, mixed> */
	public static function post( \WP_Post $post ): array {
		$formats = get_the_terms( $post, Types::FORMAT );
		$terms   = get_the_terms( $post, Types::CATEGORY );
		return self::run(
			Meta::get( $post->ID ) + array(
				'id'         => $post->ID,
				'post_title' => $post->post_title,
				'excerpt'    => $post->post_excerpt,
				'slug'       => $post->post_name,
				'content'    => $post->post_content,
				'format'     => is_array( $formats ) ? $formats[0]->slug : '',
				'categories' => is_array( $terms ) ? array_column( $terms, 'term_id' ) : array(),
			)
		);
	}

	/**
	 * @param array<string, mixed> $data keyword, keywords, title, description, post_title, excerpt, slug, content, format, categories, id.
	 * @return array<string, mixed>
	 */
	public static function run( array $data ): array {
		$data += array( 'id' => 0, 'keyword' => '', 'keywords' => '', 'title' => '', 'description' => '', 'post_title' => '', 'excerpt' => '', 'slug' => '', 'content' => '', 'format' => '', 'categories' => array() );
		$self  = new self( $data, Text::from( (string) $data['content'] ) );
		$self->intent();
		$self->keyword();
		$self->title();
		$self->description();
		$self->headings();
		$self->completeness();
		$self->readability();
		$self->internal_links();
		$self->references();
		$self->products();
		$self->disclosure();
		$self->editorial();

		$average = static function ( string $group ) use ( $self ): ?int {
			$scores = array_filter( array_column( array_filter( $self->checks, static fn ( array $c ): bool => '' === $group || $group === $c['group'] ), 'score' ), is_int( ... ) );
			return $scores ? (int) round( array_sum( $scores ) / count( $scores ) ) : null;
		};
		$enough = $self->text->words >= self::MIN_WORDS;
		// Kerangka yang baru terisi sedikit tidak boleh terlihat sudah bagus.
		$limit  = $self->text->words < $self->target() / 2 ? 50 : 100;
		$cap    = static fn ( ?int $score ): ?int => null === $score ? null : min( $score, $limit );
		return array(
			'score'     => $enough ? $cap( $average( '' ) ) : null,
			'technical' => $enough ? $average( 'teknis' ) : null,
			'editorial' => $enough ? $cap( $average( 'editorial' ) ) : null,
			'words'     => $self->text->words,
			'minutes'   => max( 1, (int) ceil( $self->text->words / 200 ) ),
			'checks'    => $self->checks,
		);
	}

	/** @param list<array{0: string, 1: string}>|null $problems Berat dan saran. Null berarti tidak berlaku. */
	private function add( string $key, string $group, string $label, ?array $problems, string $note = '' ): void {
		$this->checks[] = array(
			'key'      => $key,
			'group'    => $group,
			'label'    => $label,
			'score'    => null === $problems ? null : max( 0, 100 - array_sum( array_map( static fn ( array $p ): int => self::COST[ $p[0] ], $problems ) ) ),
			'problems' => array_map( static fn ( array $p ): array => array( 'level' => $p[0], 'text' => $p[1] ), $problems ?? array() ),
			'note'     => $note,
		);
	}

	private static function cut( string $text, int $length = 70 ): string {
		return mb_strlen( $text ) > $length ? rtrim( mb_substr( $text, 0, $length ) ) . '…' : $text;
	}

	private function seo_title(): string {
		return (string) ( $this->data['title'] ?: $this->data['post_title'] );
	}

	private function intent(): void {
		$count    = count( $this->text->products );
		$problems = array();
		switch ( $this->data['format'] ) {
			case '':
				$problems[] = array( 'mid', 'Pilih Format Artikel di panel kanan, supaya isi artikel bisa dicocokkan dengan maksud pencari.' );
				break;
			case 'perbandingan':
				if ( $count < 2 ) {
					$problems[] = array( 'high', 'Pencari perbandingan ingin melihat minimal dua produk. Tambahkan produknya.' );
				} elseif ( ! in_array( 'pickme/compare', $this->text->blocks, true ) ) {
					$problems[] = array( 'mid', 'Tambahkan blok Tabel perbandingan agar bedanya langsung terlihat.' );
				}
				break;
			case 'rekomendasi':
			case 'anggaran':
				if ( $count < 3 ) {
					$problems[] = array( $count ? 'mid' : 'high', "Pencari rekomendasi ingin beberapa pilihan. Sekarang ada $count produk, usahakan minimal tiga." );
				}
				if ( 'anggaran' === $this->data['format'] && ! preg_match( '/\d/', $this->seo_title() ) ) {
					$problems[] = array( 'mid', 'Sebutkan batas anggaran di judul, misalnya "di bawah Rp500 ribu".' );
				}
				break;
			case 'panduan':
				if ( ! $this->text->has_list ) {
					$problems[] = array( 'low', 'Ringkas hal yang perlu dicek dalam bentuk daftar.' );
				}
				break;
			case 'solusi':
				if ( ! $count ) {
					$problems[] = array( 'mid', 'Tunjukkan produk yang bisa membantu masalah ini.' );
				}
		}
		$this->add( 'intent', 'editorial', 'Sesuai maksud pencari', $problems );
	}

	private function keyword(): void {
		$keyword = trim( (string) $this->data['keyword'] );
		if ( '' === $keyword ) {
			$this->add( 'keyword', 'teknis', 'Kata kunci', array( array( 'high', 'Isi kata kunci utama, yaitu kalimat yang diketik orang di Google.' ) ) );
			return;
		}
		$problems = array();
		$opening  = implode( ' ', array_slice( Text::split( $this->text->body() ), 0, 100 ) );
		if ( ! Text::has_words( $this->seo_title(), $keyword ) ) {
			$problems[] = array( 'mid', "Masukkan \"$keyword\" ke judul." );
		}
		if ( ! Text::has_words( $opening, $keyword ) ) {
			$problems[] = array( 'mid', "Sebutkan \"$keyword\" di paragraf pembuka." );
		}
		if ( ! array_filter( $this->text->headings, static fn ( array $h ): bool => Text::has_words( $h['text'], $keyword ) ) ) {
			$problems[] = array( 'low', 'Pakai kata kunci di salah satu subjudul bila terdengar wajar.' );
		}
		if ( '' !== $this->data['slug'] && ! Text::has_words( str_replace( '-', ' ', (string) $this->data['slug'] ), $keyword ) ) {
			$problems[] = array( 'low', 'Alamat artikel (slug) belum memuat kata kunci. Ubah hanya sebelum artikel terbit.' );
		}
		$uses = Text::count_phrase( $this->text->body(), $keyword );
		if ( $uses > 5 && $uses * count( Text::split( $keyword ) ) > $this->text->words * 0.04 ) {
			$problems[] = array( 'mid', "Kata kunci muncul $uses kali dan terasa dipaksakan. Ganti sebagian dengan kata lain." );
		}
		$missing = array_filter( array_map( trim( ... ), explode( ',', (string) $this->data['keywords'] ) ), fn ( string $k ): bool => '' !== $k && ! Text::has_words( $this->text->body(), $k ) );
		if ( $missing ) {
			$problems[] = array( 'low', 'Kata kunci pendukung belum dibahas: ' . implode( ', ', array_slice( $missing, 0, 4 ) ) . '.' );
		}
		$this->add( 'keyword', 'teknis', 'Kata kunci', $problems );
	}

	private function title(): void {
		$title    = trim( $this->seo_title() );
		$length   = mb_strlen( $title );
		$problems = array();
		if ( 0 === $length ) {
			$problems[] = array( 'high', 'Judul masih kosong. Tulis judul yang menjelaskan isi artikel.' );
		} elseif ( $length < 30 ) {
			$problems[] = array( 'mid', "Judul hanya $length huruf. Jelaskan lebih rinci apa yang didapat pembaca." );
		} elseif ( $length > 65 ) {
			$problems[] = array( 'low', "Judul $length huruf dan bisa terpotong di hasil pencarian. Coba di bawah 65, atau isi Judul SEO yang lebih pendek." );
		}
		if ( $length > 10 && mb_strtoupper( $title ) === $title ) {
			$problems[] = array( 'mid', 'Jangan tulis seluruh judul dengan huruf besar.' );
		}
		if ( preg_match( '/shopee/i', $title ) ) {
			$problems[] = array( 'high', 'Hapus nama Shopee dari judul. Syarat affiliate melarang menarget nama mereknya.' );
		}
		$this->add( 'title', 'teknis', 'Judul', $problems );
	}

	private function description(): void {
		$text     = trim( (string) ( $this->data['description'] ?: wp_strip_all_tags( (string) $this->data['excerpt'] ) ) );
		$length   = mb_strlen( $text );
		$problems = array();
		if ( 0 === $length ) {
			$problems = array( array( 'high', 'Tulis meta description, satu atau dua kalimat yang membuat orang ingin membuka artikel. Tanpa itu, Google memilih potongan teksnya sendiri.' ) );
		} else {
			if ( $length < 90 ) {
				$problems[] = array( 'mid', "Meta description hanya $length huruf. Tambahkan apa yang akan dijawab artikel ini." );
			} elseif ( $length > 165 ) {
				$problems[] = array( 'low', "Meta description $length huruf dan bisa terpotong. Coba di bawah 165." );
			}
			if ( '' !== $this->data['keyword'] && ! Text::has_words( $text, (string) $this->data['keyword'] ) ) {
				$problems[] = array( 'low', 'Masukkan kata kunci ke meta description.' );
			}
		}
		$this->add( 'description', 'teknis', 'Meta description', $problems );
	}

	private function headings(): void {
		$levels   = array_column( $this->text->headings, 'level' );
		$problems = array();
		if ( count( array_keys( $levels, 2, true ) ) < 2 ) {
			$problems[] = array( 'high', 'Bagi artikel dengan minimal dua subjudul (Heading 2).' );
		}
		if ( in_array( 1, $levels, true ) ) {
			$problems[] = array( 'mid', 'Ada Heading 1 di dalam isi. Judul artikel sudah Heading 1, jadi ubah menjadi Heading 2.' );
		}
		$before = 2;
		foreach ( $this->text->headings as $heading ) {
			if ( $heading['level'] > $before + 1 ) {
				$problems[] = array( 'low', 'Tingkat subjudul melompat di "' . self::cut( $heading['text'], 50 ) . '". Gunakan Heading ' . ( $before + 1 ) . '.' );
				break;
			}
			$before = $heading['level'];
		}
		if ( in_array( '', array_column( $this->text->headings, 'text' ), true ) ) {
			$problems[] = array( 'mid', 'Ada subjudul kosong. Isi atau hapus.' );
		}
		foreach ( $this->text->headings as $heading ) {
			if ( $heading['words'] > 350 ) {
				$problems[] = array( 'low', 'Bagian "' . self::cut( $heading['text'], 50 ) . "\" panjangnya {$heading['words']} kata. Pecah dengan subjudul." );
				break;
			}
		}
		$this->add( 'headings', 'teknis', 'Susunan subjudul', $problems );
	}

	private function target(): int {
		return self::WORDS[ $this->data['format'] ] ?? 500;
	}

	private function completeness(): void {
		$target   = $this->target();
		$words    = $this->text->words;
		$names    = implode( "\n", array_column( $this->text->headings, 'text' ) );
		$problems = array();
		if ( $words < $target / 2 ) {
			$problems[] = array( 'high', "Isi baru $words kata. Artikel sejenis biasanya perlu sekitar $target kata agar pertanyaan pembaca terjawab." );
		} elseif ( $words < $target ) {
			$problems[] = array( 'low', "Isi $words kata. Periksa apakah ada pertanyaan pembaca yang belum terjawab." );
		}
		if ( $this->text->empty_parts ) {
			$problems[] = array( 'mid', "{$this->text->empty_parts} bagian kerangka masih kosong. Isi atau hapus." );
		}
		if ( $this->text->intro_words < 20 ) {
			$problems[] = array( 'mid', 'Tulis pembuka sebelum subjudul pertama: masalah pembaca dan apa yang akan ia dapat.' );
		}
		if ( ! preg_match( '/kesimpulan|ringkas|jadi,|pilihan akhir|penutup/iu', $names ) ) {
			$problems[] = array( 'low', 'Tutup dengan kesimpulan yang membantu pembaca memutuskan.' );
		}
		if ( ! preg_match( '/pertanyaan|tanya|faq/iu', $names ) ) {
			$problems[] = array( 'low', 'Tambahkan jawaban untuk pertanyaan yang sering diajukan, bila memang ada.' );
		}
		$this->add( 'completeness', 'editorial', 'Kelengkapan isi', $problems );
	}

	private function readability(): void {
		$sentences = $this->text->sentences();
		if ( count( $sentences ) < 3 ) {
			$this->add( 'readability', 'editorial', 'Mudah dibaca', null, 'Belum cukup kalimat untuk dinilai.' );
			return;
		}
		$problems = array();
		$long     = array_values( array_filter( $sentences, static fn ( string $s ): bool => count( Text::split( $s ) ) > 25 ) );
		if ( count( $long ) > count( $sentences ) * 0.2 ) {
			$problems[] = array( 'mid', count( $long ) . ' dari ' . count( $sentences ) . ' kalimat lebih dari 25 kata. Pecah, mulai dari: "' . self::cut( $long[0] ) . '"' );
		} elseif ( $long ) {
			$problems[] = array( 'low', 'Pecah kalimat panjang: "' . self::cut( $long[0] ) . '"' );
		}
		$blocks = array_values( array_filter( $this->text->paragraphs, static fn ( string $p ): bool => count( Text::split( $p ) ) > 90 ) );
		if ( $blocks ) {
			$problems[] = array( 'mid', count( $blocks ) . ' paragraf terlalu panjang untuk layar HP. Bagi dua: "' . self::cut( $blocks[0] ) . '"' );
		}
		$this->add( 'readability', 'editorial', 'Mudah dibaca', $problems );
	}

	/** @return list<string> */
	private function own_links(): array {
		return array_values( array_filter( $this->text->links, static fn ( string $url ): bool => ! str_starts_with( $url, '#' ) && ! preg_match( '/^(mailto|tel|javascript):/i', $url ) && Site::is_own_url( $url ) ) );
	}

	private function internal_links(): void {
		// Kotak produk sudah menaut ke halaman produk di situs sendiri.
		$count    = count( array_unique( $this->own_links() ) ) + count( $this->text->products );
		$problems = match ( true ) {
			0 === $count => array( array( 'high', 'Belum ada tautan ke halaman PickMe lain. Pakai saran di bawah.' ) ),
			1 === $count => array( array( 'low', 'Tambahkan satu tautan lagi ke artikel atau produk terkait.' ) ),
			default      => array(),
		};
		$this->add( 'internal', 'teknis', 'Tautan di dalam situs', $problems );
	}

	private function references(): void {
		$outside = array_filter( $this->text->links, static fn ( string $url ): bool => (bool) preg_match( '#^https?://#i', $url ) && ! Site::is_own_url( $url ) && ! Offers::is_allowed_url( $url ) );
		$this->add( 'references', 'teknis', 'Sumber rujukan', $outside ? array() : array( array( 'mid', 'Cantumkan sumber untuk spesifikasi atau klaim, misalnya situs resmi merek.' ) ) );
	}

	private function products(): void {
		$ids = $this->text->products;
		if ( ! $ids ) {
			$this->add( 'products', 'editorial', 'Produk', null, 'Artikel ini belum memuat produk.' );
			return;
		}
		$problems = array();
		$roots    = static fn ( array $terms ): array => array_unique( array_map( Types::root( ... ), $terms ) );
		$article  = $roots( array_map( intval( ... ), (array) $this->data['categories'] ) );
		foreach ( $ids as $id ) {
			$name = get_the_title( $id ) ?: "Produk $id";
			if ( 'publish' !== get_post_status( $id ) ) {
				$problems[] = array( 'mid', "$name belum terbit, jadi tidak terlihat pembaca." );
				continue;
			}
			$offer = Offers::for_product( $id )[0] ?? null;
			if ( '' === ( $offer['url'] ?? '' ) ) {
				$problems[] = array( 'mid', "$name belum punya tautan toko." );
			} elseif ( null === $offer['price'] || Offers::is_stale( $offer['price_checked'] ) ) {
				$problems[] = array( 'low', "Cek harga $name." );
			}
			$terms = get_the_terms( $id, Types::CATEGORY );
			if ( $article && is_array( $terms ) && ! array_intersect( $article, $roots( array_column( $terms, 'term_id' ) ) ) ) {
				$problems[] = array( 'low', "$name berada di kategori lain. Pastikan memang relevan." );
			}
		}
		$this->add( 'products', 'editorial', 'Produk', array_slice( $problems, 0, 6 ) );
	}

	private function disclosure(): void {
		$paid = $this->text->products || array_filter( $this->text->links, Offers::is_allowed_url( ... ) );
		if ( ! $paid ) {
			$this->add( 'disclosure', 'teknis', 'Pengungkapan afiliasi', null, 'Tidak perlu, karena belum ada tautan produk.' );
			return;
		}
		$has = in_array( 'pickme/disclosure', $this->text->blocks, true ) || preg_match( '/afiliasi|affiliate/i', $this->text->body() );
		$this->add( 'disclosure', 'teknis', 'Pengungkapan afiliasi', $has ? array() : array( array( 'high', 'Tambahkan blok Pengungkapan afiliasi di awal artikel, supaya pembaca tahu sebelum menekan tautan.' ) ) );
	}

	private function editorial(): void {
		$problems = array();
		$body     = $this->text->body();
		if ( preg_match_all( '/\b(pasti|dijamin|100%|nomor satu|paling murah|termurah|tanpa efek samping|tidak ada tandingannya)(?:nya|lah)?(?![\p{L}\p{N}])/iu', $body, $m ) ) {
			$problems[] = array( 'mid', 'Klaim mutlak perlu bukti atau diperhalus: ' . implode( ', ', array_slice( array_unique( array_map( mb_strtolower( ... ), $m[1] ) ), 0, 4 ) ) . '.' );
		}
		$without = count( array_filter( $this->text->images, static fn ( array $i ): bool => '' === $i['alt'] ) );
		if ( $without ) {
			$problems[] = array( 'mid', "$without gambar belum punya teks alternatif. Jelaskan isi gambarnya." );
		}
		$repeated = $this->repeated_phrases();
		if ( $repeated ) {
			$problems[] = array( 'low', 'Frasa berulang: ' . implode( ', ', array_map( static fn ( string $p, int $n ): string => "\"$p\" $n kali", array_keys( $repeated ), $repeated ) ) . '.' );
		}
		$starts = array_count_values( array_filter( array_map( static fn ( string $s ): string => Text::split( $s )[0] ?? '', $this->text->sentences() ) ) );
		arsort( $starts );
		$first = array_key_first( $starts );
		if ( null !== $first && $starts[ $first ] >= 5 && $starts[ $first ] > array_sum( $starts ) * 0.25 ) {
			$problems[] = array( 'low', "{$starts[ $first ]} kalimat dimulai dengan \"$first\". Variasikan pembukanya." );
		}
		$this->add( 'editorial', 'editorial', 'Mutu tulisan', $problems );
	}

	/** @return array<string, int> Frasa empat kata yang dipakai minimal tiga kali, di luar kata kunci. */
	private function repeated_phrases(): array {
		$found   = array();
		$keyword = Text::split( (string) $this->data['keyword'] );
		foreach ( $this->text->paragraphs as $paragraph ) {
			$words = Text::split( $paragraph );
			for ( $i = 0; $i + 4 <= count( $words ); $i++ ) {
				$phrase = array_slice( $words, $i, 4 );
				if ( count( array_diff( $phrase, $keyword ) ) > 1 ) {
					$key           = implode( ' ', $phrase );
					$found[ $key ] = ( $found[ $key ] ?? 0 ) + 1;
				}
			}
		}
		$found = array_filter( $found, static fn ( int $n ): bool => $n >= 3 );
		arsort( $found );
		// Frasa yang hanya bergeser satu kata dari frasa sebelumnya tidak disebut lagi.
		$kept = array();
		foreach ( $found as $phrase => $count ) {
			if ( ! array_filter( array_keys( $kept ), static fn ( string $k ): bool => count( array_intersect( explode( ' ', $k ), explode( ' ', $phrase ) ) ) >= 2 ) ) {
				$kept[ $phrase ] = $count;
			}
		}
		return array_slice( $kept, 0, 3, true );
	}

	/**
	 * Artikel dan produk sendiri yang layak ditautkan, dari kategori dan kata kunci yang sama.
	 *
	 * @param array<string, mixed> $data
	 * @return list<array{title: string, url: string, type: string}>
	 */
	public static function suggest_links( array $data, int $limit = 5 ): array {
		$text   = Text::from( (string) ( $data['content'] ?? '' ) );
		$linked = array_map( static fn ( string $u ): string => untrailingslashit( strtok( $u, '?#' ) ?: '' ), $text->links );
		$words  = array_filter( Text::split( ( $data['keyword'] ?? '' ) . ' ' . ( $data['keywords'] ?? '' ) . ' ' . ( $data['post_title'] ?? '' ) ), static fn ( string $w ): bool => mb_strlen( $w ) > 3 );
		$terms  = array_map( intval( ... ), (array) ( $data['categories'] ?? array() ) );
		$roots  = array_unique( array_map( Types::root( ... ), $terms ) );
		$posts  = get_posts( array( 'post_type' => array( 'post', Types::PRODUCT ), 'post_status' => 'publish', 'numberposts' => 300, 'exclude' => array( (int) ( $data['id'] ?? 0 ), ...$text->products ) ) );
		$found  = array();
		foreach ( $posts as $post ) {
			$url = (string) get_permalink( $post );
			if ( in_array( untrailingslashit( $url ), $linked, true ) ) {
				continue;
			}
			$own   = get_the_terms( $post, Types::CATEGORY );
			$own   = is_array( $own ) ? array_column( $own, 'term_id' ) : array();
			$score = 2 * count( array_intersect( $words, Text::split( $post->post_title ) ) )
				+ ( array_intersect( $terms, $own ) ? 3 : 0 )
				+ ( array_intersect( $roots, array_map( Types::root( ... ), $own ) ) ? 1 : 0 );
			if ( $score ) {
				$found[] = array( 'score' => $score, 'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES ), 'url' => $url, 'type' => 'post' === $post->post_type ? 'Artikel' : 'Produk' );
			}
		}
		usort( $found, static fn ( array $a, array $b ): int => $b['score'] <=> $a['score'] );
		return array_map( static fn ( array $f ): array => array_diff_key( $f, array( 'score' => 0 ) ), array_slice( $found, 0, $limit ) );
	}
}
