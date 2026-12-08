<?php
// API Pengaturan (profil usaha, satu baris)
//   GET api/pengaturan.php  -> { data: { nama_laundry, telepon, alamat } }
//   PUT api/pengaturan.php  -> body: nama_laundry, telepon, alamat
require_once __DIR__ . '/../includes/helper.php';

wajib_login();
$pdo    = db();
$metode = $_SERVER['REQUEST_METHOD'];

if ($metode === 'GET') {
    $baris = $pdo->query('SELECT nama_laundry, telepon, alamat FROM pengaturan WHERE id_pengaturan = 1')->fetch();
    kirim_json(['sukses' => true, 'data' => $baris ?: ['nama_laundry' => '', 'telepon' => '', 'alamat' => '']]);
}

if ($metode === 'PUT') {
    $in      = ambil_input();
    $nama    = trim((string)($in['nama_laundry'] ?? ''));
    $telepon = trim((string)($in['telepon'] ?? ''));
    $alamat  = trim((string)($in['alamat'] ?? ''));
    $galat   = [];

    if ($nama === '') {
        $galat['nama_laundry'] = 'Nama laundry wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $galat['nama_laundry'] = 'Nama laundry maksimal 100 karakter.';
    }
    if (mb_strlen($telepon) > 20) {
        $galat['telepon'] = 'Telepon maksimal 20 karakter.';
    }
    if (mb_strlen($alamat) > 255) {
        $galat['alamat'] = 'Alamat maksimal 255 karakter.';
    }
    if ($galat) {
        kirim_json(['sukses' => false, 'pesan' => 'Data tidak valid.', 'galat' => $galat], 422);
    }

    $pdo->prepare(
        'INSERT INTO pengaturan (id_pengaturan, nama_laundry, telepon, alamat)
         VALUES (1, :n, :t, :a)
         ON DUPLICATE KEY UPDATE
           nama_laundry = VALUES(nama_laundry), telepon = VALUES(telepon), alamat = VALUES(alamat)'
    )->execute([':n' => $nama, ':t' => $telepon === '' ? null : $telepon, ':a' => $alamat === '' ? null : $alamat]);

    kirim_json(['sukses' => true, 'pesan' => 'Pengaturan berhasil disimpan.']);
}

kirim_json(['sukses' => false, 'pesan' => 'Metode tidak diizinkan.'], 405);
