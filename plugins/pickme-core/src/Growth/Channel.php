<?php
declare(strict_types=1);

namespace PickMe\Core\Growth;

defined( 'ABSPATH' ) || exit;

/** Saluran asal pengunjung. */
enum Channel: string {
	case Google    = 'google';
	case Search    = 'search';
	case WhatsApp  = 'whatsapp';
	case Instagram = 'instagram';
	case TikTok    = 'tiktok';
	case Facebook  = 'facebook';
	case Pinterest = 'pinterest';
	case Email     = 'email';
	case Other     = 'other';
	case Direct    = 'direct';

	public function label(): string {
		return match ( $this ) {
			self::Google    => 'Google',
			self::Search    => 'Mesin pencari lain',
			self::WhatsApp  => 'WhatsApp',
			self::Instagram => 'Instagram',
			self::TikTok    => 'TikTok',
			self::Facebook  => 'Facebook',
			self::Pinterest => 'Pinterest',
			self::Email     => 'Email',
			self::Other     => 'Situs lain',
			self::Direct    => 'Langsung atau tidak diketahui',
		};
	}

	/** @return list<self> Saluran yang punya teks siap salin. */
	public static function shareable(): array {
		return array( self::WhatsApp, self::Instagram, self::TikTok, self::Facebook, self::Pinterest );
	}

	/** Tautan halaman PickMe bertanda saluran. Tautan afiliasi tidak pernah diberi tanda. */
	public function tag( string $url, string $medium = 'sosial' ): string {
		return add_query_arg( array( 'utm_source' => $this->value, 'utm_medium' => $medium ), $url );
	}
}
