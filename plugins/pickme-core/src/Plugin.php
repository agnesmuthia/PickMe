<?php
declare(strict_types=1);

namespace PickMe\Core;

use PickMe\Core\Admin\Menu;
use PickMe\Core\Affiliate\Clicks;
use PickMe\Core\Blocks\Blocks;
use PickMe\Core\Product\CategoryFields;
use PickMe\Core\Product\Editor;
use PickMe\Core\Product\PostLinks;
use PickMe\Core\Product\Types;
use PickMe\Core\Seo\Seo;
use PickMe\Core\Support\Db;

defined( 'ABSPATH' ) || exit;

final class Plugin {
	public static function boot(): void {
		Db::maybe_upgrade();
		Types::register();
		PostLinks::register();
		Clicks::register();
		Blocks::register();
		Seo::register();
		if ( is_admin() ) {
			Editor::register();
			CategoryFields::register();
			Menu::register();
		}
	}

	public static function activate(): void {
		Db::install();
		Types::register_types();
		Types::seed_terms();
		flush_rewrite_rules();
		if ( ! wp_next_scheduled( Clicks::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', Clicks::CRON );
		}
	}

	/** Menonaktifkan plugin tidak menghapus data apa pun. */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( Clicks::CRON );
		flush_rewrite_rules();
	}
}
