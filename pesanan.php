<?php
// API Pesanan (order laundry)
//   GET    api/pesanan.php            -> semua pesanan + status pembayarannya
//   GET    api/pesanan.php?id=1       -> satu pesanan
//   POST   api/pesanan.php            -> tambah  body: id_pelanggan, id_layanan, tanggal_masuk, berat_kg, status_pesanan, catatan
//   PUT    api/pesanan.php            -> ubah    body: id_pesanan + field di atas
//   PUT    api/pesanan.php            -> ubah status saja: { aksi:"status", id_pesanan, status_pesanan }
//   DELETE api/pesanan.php            -> hapus   body: id_pesanan
// Kode order (LD-001, dst), harga per kg, dan total dihitung oleh SERVER, bukan dari kiriman browser.
require_once __DIR__ . '/../includes/helper.php';

$pengguna = wajib_login();
$pdo      = db();
$metode   = $_SERVER['REQUEST_METHOD'];

const STATUS_PESANAN = ['Diterima', 'Dicuci', 'Selesai', 'Diambil'];

const SQL_PESANAN =
    'SELECT p.id_pesanan, p.kode_pesanan, p.id_pelanggan, p.id_layanan, p.tanggal_masuk,
            p.berat_kg, p.harga_per_kg, p.total_harga, p.status_pesanan, p.tanggal_diambil,
            p.catatan, pb.status_bayar, pb.tanggal_bayar
       FROM pesanan p
       LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan';

function rapikan_pesanan(array $r): array
{
    return [
        'id_pesanan'     => (int)$r['id_pesanan'],
        'kode_pesanan'   => $r['kode_pesanan'],
        'id_pelanggan'   => (int)$r['id_pelanggan'],
        'id_layanan'     => (int)$r['id_layanan'],
        'tanggal_masuk'  => $r['tanggal_masuk'],
        'berat_kg'       => (float)$r['berat_kg'],
        'harga_per_kg'   => (float)$r['harga_per_kg'],
        'total_harga'    => (float)$r['total_harga'],
        'status_pesanan' => $r['status_pesanan'],
        'tanggal_diambil'=> $r['tanggal_diambil'],
        'catatan'        => $r['catatan'],
        'status_bayar'   => $r['status_bayar'] ?? 'Belum',
        'tanggal_bayar'  => $r['tanggal_bayar'],
    ];
}

// Kode berikutnya: LD-001, LD-002, ... (angka tertinggi + 1)
function kode_berikutnya(PDO $pdo): string
{
    $n = (int)$pdo->query(
        "SELECT COALESCE(MAX(CAST(SUBSTRING(kode_pesanan, 4) AS UNSIGNED)), 0) FROM pesanan"
    )->fetchColumn();
    return 'LD-' . str_pad((string)($n + 1), 3, '0', STR_PAD_LEFT);
}

function ambil_baris_pesanan(PDO $pdo, int $id): ?array
{
    $s = $pdo->prepare(
        'SELECT id_layanan, harga_per_kg, status_pesanan, tanggal_diambil FROM pesanan WHERE id_pesanan = :id'
    );
    $s->execute([':id' => $id]);
    $r = $s->fetch();
    return $r ?: null;
}

// Tanggal diambil: terisi saat status Diambil, kosong untuk status lain.
function tanggal_ambil(string $status, ?string $lama): ?string
{
    return $status === 'Diambil' ? ($lama ?: date('Y-m-d')) : null;
}

function validasi_pesanan(PDO $pdo, array $in): array
{
    $galat   = [];
    $idPel   = filter_var($in['id_pelanggan'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $idLay   = filter_var($in['id_layanan'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $tgl     = (string)($in['tanggal_masuk'] ?? '');
    $berat   = $in['berat_kg'] ?? null;
    $status  = (string)($in['status_pesanan'] ?? 'Diterima');
    $catatan = trim((string)($in['catatan'] ?? ''));
    $harga   = null;

    if ($idPel === false) {
        $galat['id_pelanggan'] = 'Pelanggan wajib dipilih.';
    } else {
        $s = $pdo->prepare('SELECT 1 FROM pelanggan WHERE id_pelanggan = :id');
        $s->execute([':id' => $idPel]);
        if (!$s->fetchColumn()) {
            $galat['id_pelanggan'] = 'Pelanggan tidak ditemukan.';
        }
    }

    if ($idLay === false) {
        $galat['id_layanan'] = 'Layanan wajib dipilih.';
    } else {
        $s = $pdo->prepare('SELECT harga_per_kg FROM layanan WHERE id_layanan = :id');
        $s->execute([':id' => $idLay]);
        $h = $s->fetchColumn();
        if ($h === false) {
            $galat['id_layanan'] = 'Layanan tidak ditemukan.';
        } else {
            $harga = (float)$h;
        }
    }

    $d = DateTime::createFromFormat('!Y-m-d', $tgl);
    if (!$d || $d->format('Y-m-d') !== $tgl) {
        $galat['tanggal_masuk'] = 'Tanggal masuk tidak valid.';
    }
    if (!is_numeric($berat) || $berat <= 0 || $berat > 9999.99) {
        $galat['berat_kg'] = 'Berat harus lebih dari 0 kg.';
    }
    if (!in_array($status, STATUS_PESANAN, true)) {
        $galat['status_pesanan'] = 'Status pesanan tidak valid.';
    }
    if (mb_strlen($catatan) > 255) {
        $galat['catatan'] = 'Catatan maksimal 255 karakter.';
    }

    return [[
        'id_pelanggan'   => (int)$idPel,
        'id_layanan'     => (int)$idLay,
        'tanggal_masuk'  => $tgl,
        'berat_kg'       => is_numeric($berat) ? round((float)$berat, 2) : 0,
        'status_pesanan' => $status,
        'catatan'        => $catatan === '' ? null : $catatan,
        'harga_layanan'  => $harga,
    ], $galat];
}

// ------------------------------------------------------------------ GET
if ($metode === 'GET') {
    $id = (int)($_GET['id'] ?? 0);

    if ($id > 0) {
        $s = $pdo->prepare(SQL_PESANAN . ' WHERE p.id_pesanan = :id');
        $s->execute([':id' => $id]);
        $baris = $s->fetch();
        if (!$baris) {
            kirim_json(['sukses' => false, 'pesan' => 'Pesanan tidak ditemukan.'], 404);
        }
        kirim_json(['sukses' => true, 'data' => rapikan_pesanan($baris)]);
    }

    $rows = $pdo->query(SQL_PESANAN . ' ORDER BY p.tanggal_masuk DESC, p.kode_pesanan DESC')->fetchAll();
    $data = array_map('rapikan_pesanan', $rows);
    kirim_json(['sukses' => true, 'jumlah' => count($data), 'data' => $data]);
}

// ------------------------------------------------------------------ POST (tambah)
if ($metode === 'POST') {
    [$d, $galat] = validasi_pesanan($pdo, ambil_input());
    if ($galat) {
        kirim_json(['sukses' => false, 'pesan' => 'Data tidak valid.', 'galat' => $galat], 422);
    }
    $tglAmbil = tanggal_ambil($d['status_pesanan'], null);

    // Ulangi beberapa kali kalau dua orang menyimpan bersamaan dan kodenya bentrok.
    for ($i = 0; $i < 5; $i++) {
        try {
            $pdo->beginTransaction();
            $kode = kode_berikutnya($pdo);

            $s = $pdo->prepare(
                'INSERT INTO pesanan
                   (kode_pesanan, id_pelanggan, id_layanan, id_pengguna, tanggal_masuk,
                    berat_kg, harga_per_kg, status_pesanan, tanggal_diambil, catatan)
                 VALUES (:k, :p, :l, :u, :t, :b, :h, :s, :a, :c)'
            );
            $s->execute([
                ':k' => $kode, ':p' => $d['id_pelanggan'], ':l' => $d['id_layanan'],
                ':u' => $pengguna['id_pengguna'], ':t' => $d['tanggal_masuk'],
                ':b' => $d['berat_kg'], ':h' => $d['harga_layanan'],
                ':s' => $d['status_pesanan'], ':a' => $tglAmbil, ':c' => $d['catatan'],
            ]);
            $id = (int)$pdo->lastInsertId();

            // Setiap pesanan langsung punya baris pembayaran berstatus Belum.
            $pdo->prepare(
                "INSERT INTO pembayaran (id_pesanan, id_pengguna, status_bayar, jumlah_bayar)
                 VALUES (:id, :u, 'Belum', 0)"
            )->execute([':id' => $id, ':u' => $pengguna['id_pengguna']]);

            $pdo->commit();
            kirim_json(['sukses' => true, 'pesan' => 'Pesanan berhasil ditambahkan.',
                        'id_pesanan' => $id, 'kode_pesanan' => $kode], 201);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (galat_data_kembar($e) && $i < 4) {
                continue;
            }
            throw $e;
        }
    }
}

// ------------------------------------------------------------------ PUT (ubah)
if ($metode === 'PUT') {
    $in = ambil_input();
    $id = ambil_id($in, 'id_pesanan');
    if ($id === 0) {
        kirim_json(['sukses' => false, 'pesan' => 'id_pesanan tidak valid.'], 422);
    }
    $lama = ambil_baris_pesanan($pdo, $id);
    if (!$lama) {
        kirim_json(['sukses' => false, 'pesan' => 'Pesanan tidak ditemukan.'], 404);
    }

    // Ubah status saja (tombol "Status Selanjutnya")
    if (($in['aksi'] ?? '') === 'status') {
        $st = (string)($in['status_pesanan'] ?? '');
        if (!in_array($st, STATUS_PESANAN, true)) {
            kirim_json(['sukses' => false, 'pesan' => 'Status pesanan tidak valid.'], 422);
        }
        $pdo->prepare('UPDATE pesanan SET status_pesanan = :s, tanggal_diambil = :a WHERE id_pesanan = :id')
            ->execute([':s' => $st, ':a' => tanggal_ambil($st, $lama['tanggal_diambil']), ':id' => $id]);
        kirim_json(['sukses' => true, 'pesan' => 'Status pesanan diperbarui.']);
    }

    [$d, $galat] = validasi_pesanan($pdo, $in);
    if ($galat) {
        kirim_json(['sukses' => false, 'pesan' => 'Data tidak valid.', 'galat' => $galat], 422);
    }

    // Layanan tidak berubah -> pakai harga lama (harga saat order dibuat).
    // Layanan diganti       -> pakai harga layanan yang sekarang.
    $harga = ($d['id_layanan'] === (int)$lama['id_layanan'])
        ? (float)$lama['harga_per_kg']
        : $d['harga_layanan'];

    try {
        $pdo->beginTransaction();
        $pdo->prepare(
            'UPDATE pesanan
                SET id_pelanggan = :p, id_layanan = :l, tanggal_masuk = :t, berat_kg = :b,
                    harga_per_kg = :h, status_pesanan = :s, tanggal_diambil = :a, catatan = :c
              WHERE id_pesanan = :id'
        )->execute([
            ':p' => $d['id_pelanggan'], ':l' => $d['id_layanan'], ':t' => $d['tanggal_masuk'],
            ':b' => $d['berat_kg'], ':h' => $harga, ':s' => $d['status_pesanan'],
            ':a' => tanggal_ambil($d['status_pesanan'], $lama['tanggal_diambil']),
            ':c' => $d['catatan'], ':id' => $id,
        ]);
        // Kalau sudah lunas, jumlah bayar mengikuti total terbaru.
        $pdo->prepare(
            "UPDATE pembayaran pb JOIN pesanan p ON p.id_pesanan = pb.id_pesanan
                SET pb.jumlah_bayar = p.total_harga
              WHERE pb.id_pesanan = :id AND pb.status_bayar = 'Lunas'"
        )->execute([':id' => $id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    kirim_json(['sukses' => true, 'pesan' => 'Pesanan berhasil diubah.']);
}

// ------------------------------------------------------------------ DELETE
if ($metode === 'DELETE') {
    $in = ambil_input();
    $id = ambil_id($in, 'id_pesanan');
    if ($id === 0) {
        kirim_json(['sukses' => false, 'pesan' => 'id_pesanan tidak valid.'], 422);
    }
    if (!ambil_baris_pesanan($pdo, $id)) {
        kirim_json(['sukses' => false, 'pesan' => 'Pesanan tidak ditemukan.'], 404);
    }
    // Baris pembayaran ikut terhapus otomatis (ON DELETE CASCADE).
    $pdo->prepare('DELETE FROM pesanan WHERE id_pesanan = :id')->execute([':id' => $id]);
    kirim_json(['sukses' => true, 'pesan' => 'Pesanan berhasil dihapus.']);
}

kirim_json(['sukses' => false, 'pesan' => 'Metode tidak diizinkan.'], 405);
