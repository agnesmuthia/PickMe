<?php
/**
 * Uji plugin di WordPress yang sudah terpasang. Jalankan hanya di situs lokal:
 * wp eval-file wp-content/plugins/pickme-core/tests/run.php
 * Data uji dihapus lagi di akhir.
 */

use PickMe\Core\Affiliate\Clicks;
use PickMe\Core\Affiliate\Commission;
use PickMe\Core\Article\Analyzer;
use PickMe\Core\Article\Studio;
use PickMe\Core\Article\Templates;
use PickMe\Core\Article\Text;
use PickMe\Core\Growth\Calendar;
use PickMe\Core\Growth\Channel;
use PickMe\Core\Growth\Growth;
use PickMe\Core\Growth\IndexNow;
use PickMe\Core\Growth\Share;
use PickMe\Core\Import\ProductCsv;
use PickMe\Core\Product\Details;
use PickMe\Core\Product\FactStatus;
use PickMe\Core\Product\Offers;
use PickMe\Core\Product\PostLinks;
use PickMe\Core\Product\StoreType;
use PickMe\Core\Product\Types;
use PickMe\Core\Seo\LinkChecker;
use PickMe\Core\Seo\Meta;
use PickMe\Core\Seo\Monitor;
use PickMe\Core\Seo\Seo;
use PickMe\Core\Support\Db;
use PickMe\Core\Support\Parse;
use PickMe\Core\Support\Settings;

defined( 'WP_CLI' ) || exit;
if ( 'local' !== wp_get_environment_type() ) {
	WP_CLI::error( 'Uji ini hanya boleh dijalankan di situs lokal.' );
}

$failed = 0;
$passed = 0;
$is     = static function ( string $name, mixed $actual, mixed $expected ) use ( &$failed, &$passed ): void {
	if ( $actual === $expected ) {
		++$passed;
		return;
	}
	++$failed;
	WP_CLI::warning( $name . "\n  hasil: " . var_export( $actual, true ) . "\n  harus: " . var_export( $expected, true ) );
};
$today = current_time( 'Y-m-d' );
$made  = array();

// Angka dan tanggal.
foreach ( array( '450000' => 450000, 'Rp1.250.000' => 1250000, '1,250,000' => 1250000, '1.250.000,00' => 1250000, 'Rp 99.900' => 99900, '12.5' => null, 'abc' => null, '-5' => null, '1.25.000' => null ) as $in => $out ) {
	$is( "integer $in", Parse::integer( (string) $in ), $out );
}
$is( 'decimal koma', Parse::decimal( '4,8', 5 ), 4.8 );
$is( 'decimal persen', Parse::decimal( '12%', 100 ), 12.0 );
$is( 'decimal lewat batas', Parse::decimal( '48', 5 ), null );
$is( 'date lokal', Parse::date( '31/12/2026', '2027-01-01' ), '2026-12-31' );
$is( 'date mustahil', Parse::date( '2026-02-30', '2027-01-01' ), null );
$is( 'date masa depan', Parse::date( '2027-01-02', '2027-01-01' ), null );

// Komisi.
$c = Commission::estimate( 450000, 2, 5, 10000 );
$is( 'komisi biasa', array( $c->base, $c->xtra, $c->total, $c->capped ), array( 9000, 22500, 31500, false ) );
$c = Commission::estimate( 8000000, 2, 0, 10000 );
$is( 'komisi kena batas', array( $c->total, $c->capped, $c->for_orders( 3 ) ), array( 10000, true, 30000 ) );
$is( 'pecahan tidak meleset', Commission::estimate( 100, 1.1 )->base, 1 );

// Aturan tautan dan status fakta.
foreach ( array( 'https://s.shopee.co.id/abc' => true, 'https://shopee.co.id/x' => true, 'http://shopee.co.id/x' => false, 'https://tokopedia.com/x' => false, 'https://shopee.co.id.evil.com/' => false, 'https://evilshopee.co.id/' => false, 'https://shopee.co.id@evil.com/' => false, 'javascript:alert(1)' => false ) as $url => $ok ) {
	$is( "tautan $url", Offers::is_allowed_url( $url ), $ok );
}
$is( 'fakta tanpa sumber', FactStatus::resolve( 'verified', '800 watt', '' ), FactStatus::Missing );
$is( 'fakta bersumber', FactStatus::resolve( 'verified', '800 watt', 'https://a.id' ), FactStatus::Verified );
$is( 'jenis toko', StoreType::guess( 'Star+ Seller' ), StoreType::StarPlus );

// Impor CSV.
$csv    = "\xEF\xBB\xBFnama;merek;kategori;subkategori;kelebihan;spesifikasi;sumber_spesifikasi;harga;tanggal_cek;rating;jenis_toko;tautan_afiliasi\r\n"
	. "Uji Panci \"A\\B\";Merek Uji;Kitchen & Dining;Peralatan Memasak;Ringan|Awet;Daya=800 watt|Garansi=;https://contoh.id/p;Rp150.000;$today;4,8;Mall;https://s.shopee.co.id/uji\r\n"
	. ";;;;;;;;;;;\r\nUji Salah;;Tidak Ada;;;;;seratus;;9;;https://tokopedia.com/x\r\n";
$parsed = ProductCsv::parse( $csv );
$is( 'csv jumlah baris', count( $parsed['rows'] ), 2 );
$is( 'csv tanpa nama', ProductCsv::parse( "a,b\n1,2" )['rows'], array() );
$report = ProductCsv::import( $parsed['rows'], false );
$is( 'impor hitungan', array( $report['created'], $report['updated'], $report['skipped'] ), array( 2, 0, 0 ) );
$is( 'impor catatan', count( $report['messages'] ), 4 );
$is( 'impor ulang dilewati', ProductCsv::import( $parsed['rows'], false )['skipped'], 2 );
$found = get_posts( array( 'post_type' => Types::PRODUCT, 'post_status' => 'draft', 's' => 'Uji', 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) );
$made  = $found;
$is( 'impor menjadi draft', count( $found ), 2 );
[ $a, $b ] = $found;
$is( 'judul utuh', get_post( $a )->post_title, 'Uji Panci "A\B"' );
$product = pickme_core_get_product( $a );
$is( 'produk harga', $product['offer']['price'], 150000 );
$is( 'produk merek', $product['brand'], 'Merek Uji' );
$is( 'produk kategori', $product['category'], 'Peralatan Memasak' );
$is( 'produk fakta', array_column( $product['facts'], 'status' ), array( 'review', 'missing' ) );
$is( 'harga baru tidak lama', $product['offer']['is_stale'], false );
$is( 'tautan asing ditolak', pickme_core_get_product( $b )['offer'], null );
ProductCsv::import( array( array( 'nama' => 'Uji Panci "A\B"', 'harga' => '175000', 'tanggal_cek' => $today ) ), true );
$product = pickme_core_get_product( $a );
$is( 'perbarui harga saja', array( $product['offer']['price'], $product['offer']['url'], $product['pros'] ), array( 175000, 'https://s.shopee.co.id/uji', array( 'Ringan', 'Awet' ) ) );
$is( 'satu penawaran', count( Offers::for_product( $a ) ), 1 );

// Cari yang cocok.
wp_update_post( array( 'ID' => $a, 'post_status' => 'publish' ) );
wp_update_post( array( 'ID' => $b, 'post_status' => 'publish' ) );
$need_1 = Types::ensure_term( 'Uji butuh satu', 0, Types::NEED );
$need_2 = Types::ensure_term( 'Uji butuh dua', 0, Types::NEED );
wp_set_object_terms( $a, array( $need_1 ), Types::NEED );
wp_set_object_terms( $b, array( $need_1, $need_2 ), Types::NEED );
$find = static fn ( array $request ): array => array_column( pickme_core_find_products( $request ), 'in_budget', 'id' );
$is( 'kecocokan terbanyak dulu', array_keys( $find( array( 'needs' => array( $need_1, $need_2 ) ) ) ), array( $b, $a ) );
$is( 'harga pas anggaran', $find( array( 'needs' => array( $need_1 ), 'budget' => 175000 ) ), array( $a => true, $b => null ) );
$is( 'lewat anggaran hilang', $find( array( 'needs' => array( $need_1 ), 'budget' => 174999 ) ), array( $b => null ) );
$is( 'kebutuhan belum terpenuhi', pickme_core_find_products( array( 'needs' => array( $need_1, $need_2 ) ) )[1]['misses'], array( 'Uji butuh dua' ) );
$kitchen = (int) term_exists( 'Kitchen & Dining', Types::CATEGORY, 0 )['term_id'];
$is( 'kebutuhan per kategori', array( in_array( $need_1, array_column( pickme_core_get_needs( $kitchen ), 'term_id' ), true ), in_array( $need_2, array_column( pickme_core_get_needs( $kitchen ), 'term_id' ), true ) ), array( true, false ) );
$_GET = array( 'pm_butuh' => array( get_term( $need_2 )->slug, 'tidak-ada', array( 'x' ) ), 'pm_anggaran' => '200000' );
$is( 'alamat pencari', pickme_core_get_finder_request(), array( 'category' => 0, 'needs' => array( $need_2 ), 'budget' => 200000, 'submitted' => true ) );
$_GET = array();
wp_delete_term( $need_1, Types::NEED );
wp_delete_term( $need_2, Types::NEED );

// Kategori.
$hidden = (int) term_exists( 'Audio & Gaming', Types::CATEGORY, 0 )['term_id'];
$names  = static fn (): array => array_map( static fn ( array $b ): string => html_entity_decode( $b['term']->name ), pickme_core_get_category_tree() );
$is( 'dua belas kategori', count( $names() ), 12 );
update_term_meta( $hidden, 'pickme_active', '0' );
\PickMe\Core\Plugin::upgrade();
$is( 'kategori yang disembunyikan tetap tersembunyi', in_array( 'Audio & Gaming', $names(), true ), false );
update_option( 'pickme_core_version', '' );
\PickMe\Core\Plugin::upgrade();
$is( 'naik dari 1.0 menyalakan semua', count( $names() ), 12 );

// Penilaian artikel.
$check = static fn ( array $data, string $key ): array => array_column( Analyzer::run( $data )['checks'], null, 'key' )[ $key ];
$para  = static fn ( string $text ): string => "<!-- wp:paragraph --><p>$text</p><!-- /wp:paragraph -->";
$is( 'artikel kosong tanpa skor', Analyzer::run( array() )['score'], null );
$text = Text::from( $para( 'Satu dua.' ) . '<h2>Judul</h2>' . $para( 'Tiga <a href="/x">empat</a> é.' ) . '<p></p><img src="a.jpg"><ul><li>lima</li></ul>' );
$is( 'hitung kata', array( $text->words, $text->intro_words, $text->headings[0]['words'], $text->empty_parts, $text->has_list ), array( 7, 2, 4, 1, true ) );
$is( 'gambar tanpa alt', $text->images[0]['alt'], '' );
$is( 'kata kunci beda urutan', Text::has_words( 'Laptop kuliah terbaik', 'terbaik laptop' ), true );
$is( 'kata kunci bukan potongan kata', Text::has_words( 'Laptopnya bagus', 'laptop' ), false );
$is( 'judul memuat Shopee', $check( array( 'post_title' => 'Rekomendasi vacuum cleaner murah di Shopee' ), 'title' )['problems'][0]['level'], 'high' );
$is( 'judul baik', $check( array( 'post_title' => 'Cara memilih vacuum cleaner untuk rumah kecil' ), 'title' )['score'], 100 );
$is( 'tanpa produk tidak perlu pengungkapan', $check( array( 'content' => $para( 'Halo.' ) ), 'disclosure' )['score'], null );
$is( 'produk tanpa pengungkapan', $check( array( 'content' => "<!-- wp:pickme/product {\"productId\":$a} /-->" ), 'disclosure' )['score'], 20 );
$is( 'klaim mutlak', str_contains( $check( array( 'content' => $para( 'Produk ini dijamin awet.' ) ), 'editorial' )['problems'][0]['text'], 'dijamin' ), true );
$is( 'pastikan bukan klaim', str_contains( (string) wp_json_encode( $check( array( 'content' => $para( 'Pastikan ukurannya pas dan lihat kepastian garansi.' ) ), 'editorial' )['problems'] ), 'Klaim' ), false );
$is( 'pastinya tetap klaim', str_contains( $check( array( 'content' => $para( 'Pastinya awet.' ) ), 'editorial' )['problems'][0]['text'], 'pasti' ), true );
$is( 'heading melompat', count( $check( array( 'content' => '<h2>a</h2><h4>b</h4><h2>c</h2>' ), 'headings' )['problems'] ), 1 );

// Membuat draft.
wp_set_current_user( 1 );
$is( 'kata kunci wajib', is_string( Studio::create( array( 'format' => 'panduan' ) ) ), true );
foreach ( array_keys( Templates::formats() ) as $format ) {
	$draft  = Studio::create( array( 'keyword' => "uji panci \"$format\"", 'format' => $format, 'products' => array( $a, $b ), 'category' => $hidden ) );
	$made[] = $draft;
	$post   = get_post( $draft );
	$is( "draft $format", array( $post->post_status, get_the_terms( $post, Types::FORMAT )[0]->slug, Meta::get( $draft )['keyword'] ), array( 'draft', $format, "uji panci \"$format\"" ) );
	$is( "produk di draft $format", PostLinks::extract( parse_blocks( $post->post_content ) ), array( $a, $b ) );
	$is( "blok utuh $format", serialize_blocks( parse_blocks( $post->post_content ) ), $post->post_content );
	$is( "petunjuk tidak ikut terbit $format", str_contains( wp_strip_all_tags( do_blocks( $post->post_content ) ), 'Pembuka, 2 sampai 3' ), false );
}
$is( 'tempel artikel', substr_count( Templates::from_text( "## Judul A\nIsi <b>satu</b>.\n\n- x\n- y" ), '<li>' ), 2 );

// Pemantau.
$live   = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Uji pantau', 'post_content' => '<p>Halo <a href="https://contoh.id/hilang">a</a> <a href="https://contoh.id/tolak">b</a> <a href="https://s.shopee.co.id/uji">c</a></p><img src="x.jpg">' ) );
$made[] = $live;
$asked  = array();
$fake   = static function ( mixed $pre, array $args, string $url ) use ( &$asked ): array {
	$asked[] = $url;
	return array( 'headers' => array(), 'body' => '', 'cookies' => array(), 'response' => array( 'code' => str_contains( $url, 'hilang' ) ? 404 : 403, 'message' => '' ) );
};
$saved  = array( get_option( Monitor::OPTION ), get_option( LinkChecker::OPTION ) );
delete_option( Monitor::OPTION );
delete_option( LinkChecker::OPTION );
add_filter( 'pre_http_request', $fake, 10, 3 );
$found = Monitor::run();
$is( 'pertama kali tanpa pembanding', $found['fixed'], null );
$is( 'tautan rusak', array_values( array_map( static fn ( array $i ): string => $i['detail'], $found['issues']['broken_link'] ?? array() ) ), array( 'Halaman tidak ditemukan: https://contoh.id/hilang' ) );
$is( 'tautan afiliasi tidak dibuka', array_filter( $asked, static fn ( string $u ): bool => str_contains( $u, 'shopee' ) ), array() );
foreach ( array( 'description', 'keyword', 'image_alt', 'disclosure', 'featured_image', 'format' ) as $type ) {
	$is( "temuan $type", isset( $found['issues'][ $type ][ $live ] ), true );
}
$levels = array_map( static fn ( string $t ): int => array_search( Monitor::TYPES[ $t ][0], array( 'high', 'mid', 'low' ), true ), array_keys( $found['issues'] ) );
$order  = $levels;
sort( $order );
$is( 'urut dari yang penting', $levels, $order );
Meta::save( $live, array( 'description' => 'Uji', 'keyword' => 'pantau' ) );
$is( 'perbaikan terhitung', Monitor::run()['fixed'], 2 );
remove_filter( 'pre_http_request', $fake );
foreach ( array( Monitor::OPTION, LinkChecker::OPTION ) as $i => $option ) {
	false === $saved[ $i ] ? delete_option( $option ) : update_option( $option, $saved[ $i ], false );
}
$on = Monitor::is_on();
Settings::set( 'monitor', false );
Monitor::schedule();
$is( 'mati berarti tanpa jadwal', wp_next_scheduled( Monitor::CRON ), false );
Settings::set( 'monitor', true );
Monitor::schedule();
$is( 'menyala berarti terjadwal', is_int( wp_next_scheduled( Monitor::CRON ) ), true );
Settings::set( 'monitor', $on );
Monitor::schedule();

// Tumbuhkan pengunjung.
global $wpdb;
$day  = current_time( 'Y-m-d' );
$sum  = static fn ( string $column, int $post ): int => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(%i) FROM %i WHERE day = %s AND post_id = %d', $column, Db::table( 'visits_daily' ), $day, $post ) );
$send = static function ( string $route, array $body, string $agent ): int {
	$request = new WP_REST_Request( 'POST', "/pickme/v1/$route" );
	$request->set_header( 'content-type', 'application/json' );
	$request->set_header( 'user-agent', $agent );
	$request->set_body( (string) wp_json_encode( $body ) );
	return rest_do_request( $request )->get_status();
};
$_SERVER['REMOTE_ADDR'] = 'uji-' . wp_rand();
$is( 'kunjungan diterima', $send( 'visit', array( 'source' => 'whatsapp', 'post' => $a ), 'Mozilla/5.0' ), 204 );
$send( 'visit', array( 'source' => 'whatsapp', 'post' => $a ), 'Googlebot/2.1' );
$is( 'saluran karangan ditolak', $send( 'visit', array( 'source' => 'karangan', 'post' => $a ), 'Mozilla/5.0' ), 400 );
$is( 'kunjungan robot tidak dihitung', $sum( 'visits', $a ), 1 );
$send( 'click', array( 'offer' => Offers::for_product( $a )[0]['id'], 'post' => $a, 'source' => 'whatsapp' ), 'Mozilla/5.0' );
$is( 'klik tercatat per saluran', (int) $wpdb->get_var( $wpdb->prepare( "SELECT clicks FROM %i WHERE day = %s AND post_id = %d AND source = 'whatsapp'", Db::table( 'visits_daily' ), $day, $a ) ), 1 );
for ( $i = 0; $i < 30; $i++ ) {
	$send( 'visit', array( 'source' => 'direct', 'post' => $a ), 'Mozilla/5.0' );
}
$is( 'kunjungan beruntun dibatasi', $sum( 'visits', $a ) <= 20, true );
$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE post_id IN (%d, %d)', Db::table( 'visits_daily' ), $a, $b ) );
foreach ( array( 'clicks', 'clicks_daily' ) as $table ) {
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE product_id = %d', Db::table( $table ), $a ) );
}

foreach ( Channel::shareable() as $channel ) {
	$all = implode( "\n", Share::captions( get_post( $a ), $channel ) );
	$is( "teks {$channel->value} tanpa merek dan tautan toko", preg_match( '/shopee/i', $all ), 0 );
	$is( "teks {$channel->value} menyebut afiliasi", str_contains( $all, 'tautan afiliasi' ), true );
}
$is( 'tautan bertanda saluran', str_contains( Share::captions( get_post( $a ), Channel::WhatsApp )[0], 'utm_source=whatsapp' ), true );
Share::mark( $a, Channel::TikTok );
$is( 'tanda sudah dibagikan', Share::shared( $a ), array( 'tiktok' => $day ) );

$growth = get_option( Growth::OPTION );
delete_option( Growth::OPTION );
$is( 'tugas pertama', Calendar::next()[0], 'halaman' );
Calendar::toggle( 'halaman' );
Calendar::toggle( 'tidak-ada' );
$is( 'tugas dicentang', array( array_keys( Calendar::done() ), 'halaman' !== Calendar::next()[0] ), array( array( 'halaman' ), true ) );
Calendar::toggle( 'halaman' );
$is( 'centang dibatalkan', Calendar::done(), array() );
Growth::set( array( 'start' => '2027-02-01' ) );
$is( 'hari ke-15', Calendar::date( 15 )->format( 'Y-m-d' ), '2027-02-15' );
$formats = array_filter( array_column( Calendar::tasks(), 4 ), is_array( ... ) );
$is( 'jenis artikel di kalender dikenal', array_diff( array_column( $formats, 1 ), array_keys( Templates::formats() ) ), array() );

// IndexNow, dengan situs dianggap sudah tayang dan jaringan dipalsukan.
$sent = array();
$net  = static function ( mixed $pre, array $args, string $url ) use ( &$sent ): array {
	$sent[] = array( $url, json_decode( $args['body'], true ) );
	return array( 'headers' => array(), 'body' => '', 'cookies' => array(), 'response' => array( 'code' => 202, 'message' => '' ) );
};
$log  = get_option( IndexNow::LOG );
add_filter( 'pre_http_request', $net, 10, 3 );
Growth::set( array( 'indexnow' => true ) );
wp_update_post( array( 'ID' => $a ) );
IndexNow::send();
$is( 'situs lokal tidak mengirim apa pun', $sent, array() );
remove_filter( 'pre_http_request', $net );
wp_clear_scheduled_hook( 'pickme_core_indexnow' );
foreach ( array( Growth::OPTION => $growth, IndexNow::LOG => $log ) as $option => $old ) {
	false === $old ? delete_option( $option ) : update_option( $option, $old );
}

// Schema.
wp_update_post( array( 'ID' => $a, 'post_status' => 'publish' ) );
wp_update_post( array( 'ID' => $b, 'post_status' => 'publish' ) );
$product = pickme_core_get_product( $a );
$is( 'schema harga', Seo::build( $product )['offers']['price'] ?? null, 175000 );
$is( 'schema harga lama', Seo::build( array_replace_recursive( $product, array( 'offer' => array( 'is_stale' => true ) ) ) ), null );
$is( 'schema contoh', Seo::build( array( 'is_sample' => true ) + $product ), null );

// Artikel, blok, dan klik.
$post   = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Uji artikel', 'post_content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:pickme/compare {"productIds":[' . "$a,$b" . ']} /--></div><!-- /wp:group --><!-- wp:pickme/product {"productId":' . $a . '} /-->' ) );
$made[] = $post;
$is( 'artikel terhubung', pickme_core_get_product_posts( $a ), array( $post ) );
$is( 'artikel terhubung dari tabel', pickme_core_get_product_posts( $b ), array( $post ) );
$html = do_blocks( get_post( $post )->post_content );
$is( 'rel sponsored', substr_count( $html, 'rel="sponsored nofollow noopener"' ), 3 );
$is( 'tautan asli di tombol', substr_count( $html, 'href="https://s.shopee.co.id/uji"' ), 3 );
$is( 'nilai kosong jujur', str_contains( $html, 'Belum diverifikasi' ), true );

$offer = $product['offer']['id'];
$click = static function ( array $body, string $agent = 'Mozilla/5.0 (iPhone) Mobile' ): int {
	$request = new WP_REST_Request( 'POST', '/pickme/v1/click' );
	$request->set_header( 'content-type', 'application/json' );
	$request->set_header( 'user-agent', $agent );
	$request->set_body( wp_json_encode( $body ) );
	return rest_do_request( $request )->get_status();
};
wp_set_current_user( 0 );
$is( 'klik diterima', $click( array( 'offer' => $offer, 'post' => $post, 'placement' => 'uji' ) ), 204 );
$is( 'klik kedua', $click( array( 'offer' => $offer, 'post' => $post ) ), 204 );
$is( 'klik palsu', $click( array( 'offer' => 99999999 ) ), 204 );
$is( 'klik rusak', $click( array( 'offer' => 'x' ) ), 400 );
$click( array( 'offer' => $offer ), 'Googlebot/2.1' );
global $wpdb;
$is( 'klik tercatat', (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(clicks) FROM %i WHERE product_id = %d', Db::table( 'clicks_daily' ), $a ) ), 2 );
$is( 'populer produk', in_array( $a, pickme_core_get_popular_products( 50 ), true ), true );
$is( 'populer artikel', in_array( $post, pickme_core_get_popular_posts( 50 ), true ), true );
for ( $i = 0; $i < 30; $i++ ) {
	$click( array( 'offer' => $offer ) );
}
$is( 'pembatas klik', (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(clicks) FROM %i WHERE product_id = %d', Db::table( 'clicks_daily' ), $a ) ) < 33, true );

// Perbandingan dari alamat.
$_GET['produk'] = get_post( $b )->post_name . ',' . get_post( $a )->post_name . ',tidak-ada';
$is( 'bandingkan urut', pickme_core_get_compare_ids(), array( $b, $a ) );
unset( $_GET['produk'] );

// Kategori.
$names = static fn (): array => array_map( static fn ( WP_Term $t ): string => html_entity_decode( $t->name ), pickme_core_get_categories() );
$is( 'kategori awal dan urutan', array_values( array_intersect( $names(), array( 'Home Appliances', 'Kitchen & Dining', 'Home & Furniture' ) ) ), array( 'Home Appliances', 'Kitchen & Dining', 'Home & Furniture' ) );

// Bersih-bersih, sekaligus menguji penghapusan data terkait.
foreach ( $made as $id ) {
	wp_delete_post( $id, true );
}
$is( 'penawaran ikut terhapus', Offers::for_product( $a ), array() );
foreach ( array( 'clicks', 'clicks_daily' ) as $table ) {
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE product_id IN (%d, %d)', Db::table( $table ), $a, $b ) );
}
$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE post_id IN (%d, %d)', Db::table( 'visits_daily' ), $a, $b ) );
$brand = get_term_by( 'name', 'Merek Uji', Types::BRAND );
if ( $brand ) {
	wp_delete_term( $brand->term_id, Types::BRAND );
}

$failed ? WP_CLI::error( "$failed gagal, $passed lolos." ) : WP_CLI::success( "$passed uji lolos." );
