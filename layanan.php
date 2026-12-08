<?php
// API Layanan
//   GET    api/layanan.php               -> daftar layanan  (opsional: ?q=kata  ?aktif=1)
//   GET    api/layanan.php?id=1          -> satu layanan
//   POST   api/layanan.php               -> tambah   body: nama_layanan, deskripsi, harga_per_kg, estimasi_hari, aktif
//   PUT    api/layanan.php               -> ubah     body: id_layanan + field di atas
//   DELETE api/layanan.php               -> hapus    body: id_layanan   (kalau sudah dipakai pesanan -> dinonaktifkan)
require_once __DIR__ . '/../includes/helper.php';

wajib_login();
$pdo    = db();
$metode = $_SERVER['REQUEST_METHOD'];

function rapikan_layanan(array $r): array
{
    return [
        'id_layanan'    => (int)$r['id_layanan'],
        'nama_layanan'  => $r['nama_layanan'],
        'deskripsi'     => $r['deskripsi'],
        'harga_per_kg'  => (float)$r['harga_per_kg'],
        'estimasi_hari' => (int)$r['estimasi_hari'],
        'aktif'         => (int)$r['aktif'],
    ];
}

// Validasi input (NFR-06). Mengembalikan [data bersih, daftar galat].
function validasi_layanan(array $in): array
{
    $galat     = [];
    $nama      = trim((string)($in['nama_layanan'] ?? ''));
    $deskripsi = trim((string)($in['deskripsi'] ?? ''));
    $harga     = $in['harga_per_kg'] ?? null;
    $hari      = $in['estimasi_hari'] ?? null;
    $aktif     = $in['aktif'] ?? 1;

    if ($nama === '') {
        $galat['nama_layanan'] = 'Nama layanan wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $galat['nama_layanan'] = 'Nama layanan maksimal 100 karakter.';
    }
    if (mb_strlen($deskripsi) > 255) {
        $galat['deskripsi'] = 'Deskripsi maksimal 255 karakter.';
    }
    if (!is_numeric($harga) || $harga < 0 || $harga > 99999999) {
        $galat['harga_per_kg'] = 'Harga per kg harus berupa angka 0 atau lebih.';
    }
    if (filter_var($hari, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 60]]) === false) {
        $galat['estimasi_hari'] = 'Estimasi hari harus angka 1 sampai 60.';
    }

    $data = [
        'nama_layanan'  => $nama,
        'deskripsi'     => $deskripsi === '' ? null : $deskripsi,
        'harga_per_kg'  => is_numeric($harga) ? (float)$harga : 0,
        'estimasi_hari' => (int)$hari,
        'aktif'         => in_array($aktif, [1, '1', true, 'true'], true) ? 1 : 0,
    ];
    return [$data, $galat];
}

function layanan_ada(PDO $pdo, int $id): bool
{
    $s = $pdo->prepare('SELECT 1 FROM layanan WHERE id_layanan = :id');
    $s->execute([':id' => $id]);
    return (bool)$s->fetchColumn();
}

// ------------------------------------------------------------------ GET
if ($metode === 'GET') {
    $id = (int)($_GET['id'] ?? 0);

    if ($id > 0) {
        $s = $pdo->prepare('SELECT * FROM layanan WHERE id_layanan = :id');
        $s->execute([':id' => $id]);
        $baris = $s->fetch();
        if (!$baris) {
            kirim_json(['sukses' => false, 'pesan' => 'Layanan tidak ditemukan.'], 404);
        }
        kirim_json(['sukses' => true, 'data' => rapikan_layanan($baris)]);
    }

    $sql    = 'SELECT * FROM layanan WHERE 1 = 1';
    $param  = [];
    $q      = trim($_GET['q'] ?? '');
    if ($q !== '') {
        $sql .= ' AND nama_layanan LIKE :q';
        $param[':q'] = '%' . addcslashes($q, '%_\\') . '%';
    }
    if (($_GET['aktif'] ?? '') === '1') {
        $sql .= ' AND aktif = 1';
    }
    $sql .= ' ORDER BY nama_layanan';

    $s = $pdo->prepare($sql);
    $s->execute($param);
    $data = array_map('rapikan_layanan', $s->fetchAll());
    kirim_json(['sukses' => true, 'jumlah' => count($data), 'data' => $data]);
}

// ------------------------------------------------------------------ POST (tambah)
if ($metode === 'POST') {
    $in = ambil_input();
    [$data, $galat] = validasi_layanan($in);
    if ($galat) {
        kirim_json(['sukses' => false, 'pesan' => 'Data tidak valid.', 'galat' => $galat], 422);
    }
    try {
        $s = $pdo->prepare(
            'INSERT INTO layanan (nama_layanan, deskripsi, harga_per_kg, estimasi_hari, aktif)
             VALUES (:n, :d, :h, :e, :a)'
        );
        $s->execute([':n' => $data['nama_layanan'], ':d' => $data['deskripsi'], ':h' => $data['harga_per_kg'],
                     ':e' => $data['estimasi_hari'], ':a' => $data['aktif']]);
    } catch (PDOException $e) {
        if (galat_data_kembar($e)) {
            kirim_json(['sukses' => false, 'pesan' => 'Nama layanan sudah dipakai.'], 409);
        }
        throw $e;
    }
    kirim_json(['sukses' => true, 'pesan' => 'Layanan berhasil ditambahkan.',
                'id_layanan' => (int)$pdo->lastInsertId()], 201);
}

// ------------------------------------------------------------------ PUT (ubah)
if ($metode === 'PUT') {
    $in = ambil_input();
    $id = ambil_id($in, 'id_layanan');
    if ($id === 0) {
        kirim_json(['sukses' => false, 'pesan' => 'id_layanan tidak valid.'], 422);
    }
    if (!layanan_ada($pdo, $id)) {
        kirim_json(['sukses' => false, 'pesan' => 'Layanan tidak ditemukan.'], 404);
    }
    [$data, $galat] = validasi_layanan($in);
    if ($galat) {
        kirim_json(['sukses' => false, 'pesan' => 'Data tidak valid.', 'galat' => $galat], 422);
    }
    try {
        $s = $pdo->prepare(
            'UPDATE layanan
                SET nama_layanan = :n, deskripsi = :d, harga_per_kg = :h, estimasi_hari = :e, aktif = :a
              WHERE id_layanan = :id'
        );
        $s->execute([':n' => $data['nama_layanan'], ':d' => $data['deskripsi'], ':h' => $data['harga_per_kg'],
                     ':e' => $data['estimasi_hari'], ':a' => $data['aktif'], ':id' => $id]);
    } catch (PDOException $e) {
        if (galat_data_kembar($e)) {
            kirim_json(['sukses' => false, 'pesan' => 'Nama layanan sudah dipakai.'], 409);
        }
        throw $e;
    }
    kirim_json(['sukses' => true, 'pesan' => 'Layanan berhasil diubah.']);
}

// ------------------------------------------------------------------ DELETE
if ($metode === 'DELETE') {
    $in = ambil_input();
    $id = ambil_id($in, 'id_layanan');
    if ($id === 0) {
        kirim_json(['sukses' => false, 'pesan' => 'id_layanan tidak valid.'], 422);
    }
    if (!layanan_ada($pdo, $id)) {
        kirim_json(['sukses' => false, 'pesan' => 'Layanan tidak ditemukan.'], 404);
    }

    // NFR-08: data master yang masih dipakai transaksi tidak boleh dihapus.
    $s = $pdo->prepare('SELECT COUNT(*) FROM pesanan WHERE id_layanan = :id');
    $s->execute([':id' => $id]);
    if ((int)$s->fetchColumn() > 0) {
        $pdo->prepare('UPDATE layanan SET aktif = 0 WHERE id_layanan = :id')->execute([':id' => $id]);
        kirim_json(['sukses' => true, 'dinonaktifkan' => true,
                    'pesan' => 'Layanan masih dipakai pesanan, jadi dinonaktifkan (tidak dihapus).']);
    }

    $pdo->prepare('DELETE FROM layanan WHERE id_layanan = :id')->execute([':id' => $id]);
    kirim_json(['sukses' => true, 'dinonaktifkan' => false, 'pesan' => 'Layanan berhasil dihapus.']);
}

kirim_json(['sukses' => false, 'pesan' => 'Metode tidak diizinkan.'], 405);
