<?php
/**
 * Uji plugin di WordPress yang sudah terpasang. Jalankan hanya di situs lokal:
 * wp eval-file wp-content/plugins/pickme-core/tests/run.php
 * Data uji dihapus lagi di akhir.
 */

use PickMe\Core\Affiliate\Clicks;
use PickMe\Core\Affiliate\Commission;
use PickMe\Core\Import\ProductCsv;
use PickMe\Core\Product\Details;
use PickMe\Core\Product\FactStatus;
use PickMe\Core\Product\Offers;
use PickMe\Core\Product\StoreType;
use PickMe\Core\Product\Types;
use PickMe\Core\Seo\Seo;
use PickMe\Core\Support\Db;
use PickMe\Core\Support\Parse;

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
$brand = get_term_by( 'name', 'Merek Uji', Types::BRAND );
if ( $brand ) {
	wp_delete_term( $brand->term_id, Types::BRAND );
}

$failed ? WP_CLI::error( "$failed gagal, $passed lolos." ) : WP_CLI::success( "$passed uji lolos." );
