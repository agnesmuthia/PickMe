<?php
declare(strict_types=1);

namespace PickMe\Core\Growth;

defined( 'ABSPATH' ) || exit;

/** Kalender konten 90 hari, dihitung dari hari situs tayang. */
final class Calendar {
	/**
	 * Setiap tugas: hari mulai, hari selesai, judul, penjelasan, lalu tindakan
	 * (halaman admin, atau array kata kunci dan jenis artikel).
	 *
	 * @return array<string, array{int, int, string, string, string|array{string, string}}>
	 */
	public static function tasks(): array {
		return array(
			'halaman'     => array( 1, 3, 'Lengkapi halaman dasar', 'Tentang Kami, pengungkapan afiliasi, dan kebijakan privasi.', 'edit.php?post_type=page' ),
			'console'     => array( 1, 3, 'Hubungkan Search Console dan kirim sitemap', 'Tanpa ini kamu tidak tahu kata apa yang membawa orang ke PickMe.', 'admin.php?page=pickme-growth&tab=pencari' ),
			'produk'      => array( 2, 7, 'Isi 10 produk pertama yang datanya lengkap', 'Tautan, harga, kelebihan, kekurangan, dan sumber spesifikasi.', 'post-new.php?post_type=pickme_product' ),
			'airfryer'    => array( 4, 7, 'Panduan: cara memilih air fryer untuk keluarga kecil', 'Panduan utama Kitchen & Dining.', array( 'cara memilih air fryer untuk keluarga kecil', 'panduan' ) ),
			'kursi'       => array( 8, 11, 'Panduan: cara memilih kursi belajar yang nyaman', 'Panduan utama Home & Furniture.', array( 'cara memilih kursi belajar yang nyaman', 'panduan' ) ),
			'vacuum'      => array( 11, 14, 'Panduan: cara memilih vacuum cleaner untuk rumah kecil', 'Panduan utama Home Appliances.', array( 'cara memilih vacuum cleaner untuk rumah kecil', 'panduan' ) ),
			'akun'        => array( 8, 14, 'Siapkan satu atau dua saluran sosial saja', 'Pilih yang paling sering kamu pakai. Pasang tautan PickMe di bio. Di Facebook, pakai halaman (fan page), bukan profil pribadi.', '' ),
			'bagi1'       => array( 14, 14, 'Bagikan ketiga panduan utama', 'Satu kali per saluran, dengan teks yang berbeda.', 'admin.php?page=pickme-growth&tab=bagikan' ),
			'oven'        => array( 15, 20, 'Perbandingan: air fryer atau oven listrik', 'Tautkan ke panduan air fryer.', array( 'air fryer atau oven listrik', 'perbandingan' ) ),
			'setrika'     => array( 21, 26, 'Perbandingan: setrika uap atau setrika biasa', 'Tautkan ke artikel Home Appliances lain.', array( 'setrika uap atau setrika biasa', 'perbandingan' ) ),
			'dapur300'    => array( 27, 32, 'Anggaran: peralatan dapur di bawah Rp300 ribu untuk anak kos', 'Cek ulang semua harga sebelum terbit.', array( 'peralatan dapur di bawah Rp300 ribu untuk anak kos', 'anggaran' ) ),
			'lampu200'    => array( 33, 38, 'Anggaran: lampu belajar di bawah Rp200 ribu', 'Tautkan ke panduan kursi belajar.', array( 'lampu belajar di bawah Rp200 ribu', 'anggaran' ) ),
			'tautan1'     => array( 39, 42, 'Sambungkan semua artikel', 'Setiap artikel sebaiknya ditaut dari artikel lain.', 'admin.php?page=pickme-growth&tab=tautan' ),
			'kueri'       => array( 43, 45, 'Catat kata yang mulai muncul di Search Console', 'Pakai kata itu untuk memilih topik periode berikutnya. Kalau belum ada data, lanjutkan topik di bawah.', 'admin.php?page=pickme-growth&tab=pencari' ),
			'meja'        => array( 46, 52, 'Solusi masalah: meja lipat untuk kamar sempit', 'Mulai dari masalah pembaca, baru produknya.', array( 'meja lipat untuk kamar sempit', 'solusi' ) ),
			'kipas'       => array( 53, 59, 'Solusi masalah: kipas angin hemat listrik untuk kamar panas', 'Jelaskan daya dan ukuran kamar dengan sumbernya.', array( 'kipas angin hemat listrik untuk kamar panas', 'solusi' ) ),
			'bagi2'       => array( 60, 60, 'Bagikan artikel yang belum pernah dibagikan', 'Lihat kolom saluran untuk tahu mana yang membawa pengunjung.', 'admin.php?page=pickme-growth&tab=bagikan' ),
			'rekomendasi' => array( 61, 75, 'Dua artikel rekomendasi dari kata di Search Console', 'Topiknya dari data, bukan tebakan.', 'admin.php?page=pickme-studio' ),
			'perbaiki'    => array( 76, 82, 'Perbaiki artikel yang hampir berhasil', 'Tayangan naik tetapi klik Google rendah: perbaiki judul. Pembaca datang tetapi tombol jarang ditekan: perbaiki produk atau letaknya.', 'admin.php?page=pickme-monitor' ),
			'harga'       => array( 83, 86, 'Cek ulang semua harga dan tautan', 'Harga lama tidak ditampilkan ke pembaca.', 'admin.php?page=pickme-links' ),
			'evaluasi'    => array( 87, 90, 'Pilih satu kategori untuk dilanjutkan', 'Bandingkan kunjungan, klik, dan komisi tiap kategori. Hentikan yang lemah.', 'admin.php?page=pickme-growth' ),
		);
	}

	public const array PERIODS = array(
		1  => 'Hari 1 sampai 14: dasar yang benar',
		15 => 'Hari 15 sampai 45: perbandingan dan anggaran',
		46 => 'Hari 46 sampai 75: solusi masalah dan rekomendasi',
		76 => 'Hari 76 sampai 90: evaluasi',
	);

	/** Dikelompokkan per periode, urut menurut hari. */
	public static function grouped(): array {
		$tasks = self::tasks();
		uasort( $tasks, static fn ( array $a, array $b ): int => $a[0] <=> $b[0] );
		$found = array_fill_keys( array_keys( self::PERIODS ), array() );
		foreach ( $tasks as $key => $task ) {
			$from                 = max( array_filter( array_keys( self::PERIODS ), static fn ( int $day ): bool => $day <= $task[0] ) );
			$found[ $from ][ $key ] = $task;
		}
		return $found;
	}

	public static function toggle( string $key ): void {
		$done = (array) Growth::get( 'done' );
		if ( isset( $done[ $key ] ) ) {
			unset( $done[ $key ] );
		} elseif ( isset( self::tasks()[ $key ] ) ) {
			$done[ $key ] = current_time( 'Y-m-d' );
		}
		Growth::set( array( 'done' => $done ) );
	}

	/** @return array<string, string> Hanya tugas yang masih ada di kalender. */
	public static function done(): array {
		return array_intersect_key( (array) Growth::get( 'done' ), self::tasks() );
	}

	public static function date( int $day ): ?\DateTimeImmutable {
		$start = (string) Growth::get( 'start' );
		return '' === $start ? null : ( new \DateTimeImmutable( $start, wp_timezone() ) )->modify( '+' . ( $day - 1 ) . ' days' );
	}

	/** @return array{string, int, int, string, string, string|array{string, string}}|null */
	public static function next(): ?array {
		$done = self::done();
		foreach ( self::grouped() as $tasks ) {
			foreach ( $tasks as $key => $task ) {
				if ( ! isset( $done[ $key ] ) ) {
					return array( $key, ...$task );
				}
			}
		}
		return null;
	}
}
