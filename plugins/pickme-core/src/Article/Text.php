<?php
declare(strict_types=1);

namespace PickMe\Core\Article;

use PickMe\Core\Product\PostLinks;

defined( 'ABSPATH' ) || exit;

/** Isi artikel yang sudah diuraikan menjadi judul bagian, paragraf, tautan, dan gambar. */
final readonly class Text {
	/**
	 * @param list<array{level: int, text: string, words: int}> $headings Kata yang dihitung adalah isi di bawah judul itu.
	 * @param list<string>                                      $paragraphs
	 * @param list<string>                                      $links
	 * @param list<array{src: string, alt: string}>             $images
	 * @param list<int>                                         $products
	 * @param list<string>                                      $blocks
	 */
	private function __construct(
		public array $headings,
		public array $paragraphs,
		public array $links,
		public array $images,
		public array $products,
		public array $blocks,
		public int $intro_words,
		public int $words,
		public int $empty_parts,
		public bool $has_list,
	) {}

	public static function from( string $content ): self {
		$parsed     = parse_blocks( $content );
		$headings   = array();
		$paragraphs = array();
		$links      = array();
		$images     = array();
		$intro      = 0;
		$total      = 0;
		$empty      = 0;
		$has_list   = false;

		$dom      = new \DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="UTF-8"><html><body>' . ( '' === trim( $content ) ? '<p></p>' : $content ) . '</body></html>' );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		foreach ( ( new \DOMXPath( $dom ) )->query( '//h1|//h2|//h3|//h4|//h5|//h6|//p|//li|//td|//th|//summary|//a[@href]|//img' ) ?: array() as $node ) {
			/** @var \DOMElement $node */
			$name = $node->nodeName;
			$text = trim( (string) preg_replace( '/\s+/u', ' ', $node->textContent ) );
			if ( 'a' === $name ) {
				$links[] = trim( $node->getAttribute( 'href' ) );
			} elseif ( 'img' === $name ) {
				$images[] = array( 'src' => $node->getAttribute( 'src' ), 'alt' => trim( $node->getAttribute( 'alt' ) ) );
			} elseif ( preg_match( '/^h([1-6])$/', $name, $m ) ) {
				$headings[] = array( 'level' => (int) $m[1], 'text' => $text, 'words' => 0 );
				$total     += count( self::split( $text ) );
			} elseif ( '' === $text ) {
				$empty += 'p' === $name || 'li' === $name ? 1 : 0;
			} else {
				$has_list = $has_list || 'li' === $name;
				// Paragraf di dalam butir daftar sudah terhitung lewat butirnya.
				if ( 'p' === $name && in_array( $node->parentNode?->nodeName, array( 'li', 'td', 'th' ), true ) ) {
					continue;
				}
				$count  = count( self::split( $text ) );
				$total += $count;
				if ( $headings ) {
					$headings[ array_key_last( $headings ) ]['words'] += $count;
				} else {
					$intro += $count;
				}
				$paragraphs[] = $text;
			}
		}

		return new self( $headings, $paragraphs, $links, $images, PostLinks::extract( $parsed ), self::names( $parsed ), $intro, $total, $empty, $has_list );
	}

	/** @return list<string> Kata dalam huruf kecil. */
	public static function split( string $text ): array {
		preg_match_all( "/[\p{L}\p{N}]+(?:[-'’.,][\p{L}\p{N}]+)*/u", mb_strtolower( $text ), $m );
		return $m[0];
	}

	/** Semua kata kunci ada, urutannya boleh berbeda. */
	public static function has_words( string $text, string $keyword ): bool {
		$needed = self::split( $keyword );
		return array() !== $needed && array() === array_diff( $needed, self::split( $text ) );
	}

	public static function count_phrase( string $text, string $phrase ): int {
		$phrase = implode( ' ', self::split( $phrase ) );
		return '' === $phrase ? 0 : substr_count( ' ' . implode( ' ', self::split( $text ) ) . ' ', " $phrase " );
	}

	public function body(): string {
		return implode( "\n", $this->paragraphs );
	}

	/** @return list<string> */
	public function sentences(): array {
		$all = array();
		foreach ( $this->paragraphs as $paragraph ) {
			array_push( $all, ...( preg_split( '/(?<=[.!?])\s+/u', $paragraph, -1, PREG_SPLIT_NO_EMPTY ) ?: array() ) );
		}
		return $all;
	}

	/**
	 * @param array<int, array<string, mixed>> $blocks
	 * @return list<string>
	 */
	private static function names( array $blocks ): array {
		$names = array();
		foreach ( $blocks as $block ) {
			if ( $block['blockName'] ?? '' ) {
				$names[] = $block['blockName'];
			}
			array_push( $names, ...self::names( $block['innerBlocks'] ?? array() ) );
		}
		return $names;
	}
}
