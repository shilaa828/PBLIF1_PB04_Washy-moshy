<?php
// includes/helper.php
// Fungsi bantu bersama untuk semua API (layanan, pelanggan, pesanan, dst).

require_once __DIR__ . '/auth.php';

// Zona waktu Batam (WIB) supaya tanggal bayar / tanggal diambil sesuai hari ini.
date_default_timezone_set('Asia/Jakarta');

// Selama belajar/pengembangan biarkan true agar pesan error terlihat jelas.
// Ubah jadi false saat aplikasi dikumpulkan atau dipakai sungguhan.
const MODE_DEBUG = true;

// Menangkap error tak terduga dan mengubahnya jadi JSON (bukan halaman error PHP).
set_exception_handler(function (Throwable $e) {
    error_log('[Washy Moshy] ' . $e->getMessage());
    $data = ['sukses' => false, 'pesan' => 'Terjadi kesalahan pada server.'];
    if (MODE_DEBUG) {
        $data['detail'] = $e->getMessage();
    }
    kirim_json($data, 500);
});

// Mengambil id (angka > 0) dari body JSON atau dari ?id= di URL. Hasil 0 = tidak valid.
function ambil_id(array $input, string $kunci): int
{
    $nilai = $input[$kunci] ?? ($_GET['id'] ?? 0);
    $id = filter_var($nilai, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? 0 : $id;
}

// Cek apakah error database karena data kembar (kode MySQL 1062).
function galat_data_kembar(PDOException $e): bool
{
    return isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062;
}
