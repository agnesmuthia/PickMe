<?php
declare(strict_types=1);

namespace PickMe\Core;

use PickMe\Core\Admin\GrowthPage;
use PickMe\Core\Admin\Menu;
use PickMe\Core\Admin\MonitorPage;
use PickMe\Core\Admin\StudioPage;
use PickMe\Core\Affiliate\Clicks;
use PickMe\Core\Article\Studio;
use PickMe\Core\Blocks\Blocks;
use PickMe\Core\Growth\Growth;
use PickMe\Core\Product\CategoryFields;
use PickMe\Core\Product\Editor;
use PickMe\Core\Product\PostLinks;
use PickMe\Core\Product\Types;
use PickMe\Core\Seo\Meta;
use PickMe\Core\Seo\Monitor;
use PickMe\Core\Seo\Seo;
use PickMe\Core\Support\Db;

defined( 'ABSPATH' ) || exit;

final class Plugin {
	public static function boot(): void {
		Db::maybe_upgrade();
		add_action( 'init', self::upgrade( ... ), 6 );
		Types::register();
		PostLinks::register();
		Clicks::register();
		Blocks::register();
		Seo::register();
		Meta::register();
		Studio::register();
		Monitor::register();
		Growth::register();
		if ( is_admin() ) {
			Editor::register();
			CategoryFields::register();
			Menu::register();
			StudioPage::register();
			MonitorPage::register();
			GrowthPage::register();
		}
	}

	/** Memperbarui lewat unggah zip tidak menjalankan activate(), jadi perubahan data dikerjakan di sini, sekali per versi. */
	public static function upgrade(): void {
		$from = (string) get_option( 'pickme_core_version', '' );
		if ( VERSION === $from ) {
			return;
		}
		if ( version_compare( $from ?: '0', '1.1.0', '<' ) ) {
			Types::activate_all();
		}
		update_option( 'pickme_core_version', VERSION );
	}

	public static function activate(): void {
		Db::install();
		Types::register_types();
		Types::seed_terms();
		self::upgrade();
		flush_rewrite_rules();
		if ( ! wp_next_scheduled( Clicks::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', Clicks::CRON );
		}
	}

	/** Menonaktifkan plugin tidak menghapus data apa pun. */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( Clicks::CRON );
		wp_clear_scheduled_hook( Monitor::CRON );
		wp_clear_scheduled_hook( 'pickme_core_indexnow' );
		flush_rewrite_rules();
	}
}
