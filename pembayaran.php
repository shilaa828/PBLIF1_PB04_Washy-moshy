<?php
// API Pembayaran
//   PUT api/pembayaran.php  body: { id_pesanan, status_bayar: "Lunas" | "Belum", metode_bayar (opsional: Tunai/Transfer/QRIS) }
// Daftar pembayaran sudah ikut di api/pesanan.php (status_bayar, tanggal_bayar).
require_once __DIR__ . '/../includes/helper.php';

$pengguna = wajib_login();
wajib_metode('PUT');
$pdo = db();

$in     = ambil_input();
$id     = ambil_id($in, 'id_pesanan');
$status = (string)($in['status_bayar'] ?? '');
$metode = $in['metode_bayar'] ?? null;

if ($id === 0) {
    kirim_json(['sukses' => false, 'pesan' => 'id_pesanan tidak valid.'], 422);
}
if (!in_array($status, ['Belum', 'Lunas'], true)) {
    kirim_json(['sukses' => false, 'pesan' => 'status_bayar harus Belum atau Lunas.'], 422);
}
if ($metode !== null && !in_array($metode, ['Tunai', 'Transfer', 'QRIS'], true)) {
    kirim_json(['sukses' => false, 'pesan' => 'Metode bayar tidak valid.'], 422);
}

$s = $pdo->prepare('SELECT total_harga FROM pesanan WHERE id_pesanan = :id');
$s->execute([':id' => $id]);
$total = $s->fetchColumn();
if ($total === false) {
    kirim_json(['sukses' => false, 'pesan' => 'Pesanan tidak ditemukan.'], 404);
}

$lunas = $status === 'Lunas';

$pdo->prepare(
    'INSERT INTO pembayaran (id_pesanan, id_pengguna, status_bayar, jumlah_bayar, metode_bayar, tanggal_bayar)
     VALUES (:id, :u, :s, :j, :m, :t)
     ON DUPLICATE KEY UPDATE
       id_pengguna = VALUES(id_pengguna), status_bayar = VALUES(status_bayar),
       jumlah_bayar = VALUES(jumlah_bayar), metode_bayar = VALUES(metode_bayar),
       tanggal_bayar = VALUES(tanggal_bayar)'
)->execute([
    ':id' => $id,
    ':u'  => $pengguna['id_pengguna'],
    ':s'  => $status,
    ':j'  => $lunas ? (float)$total : 0,
    ':m'  => $lunas ? $metode : null,
    ':t'  => $lunas ? date('Y-m-d') : null,
]);

kirim_json(['sukses' => true, 'pesan' => $lunas ? 'Pesanan ditandai lunas.' : 'Pesanan ditandai belum lunas.']);
