<?php
// API Pelanggan
//   GET    api/pelanggan.php               -> daftar pelanggan aktif + jumlah_order (opsional: ?q=nama/telepon  ?semua=1)
//   GET    api/pelanggan.php?id=1          -> satu pelanggan
//   POST   api/pelanggan.php               -> tambah   body: nama, telepon, alamat
//   PUT    api/pelanggan.php               -> ubah     body: id_pelanggan + field di atas
//   DELETE api/pelanggan.php               -> hapus    body: id_pelanggan   (kalau sudah punya pesanan -> dinonaktifkan)
require_once __DIR__ . '/../includes/helper.php';

wajib_login();
$pdo    = db();
$metode = $_SERVER['REQUEST_METHOD'];

const SQL_PELANGGAN =
    'SELECT p.id_pelanggan, p.nama, p.telepon, p.alamat, p.aktif,
            COUNT(o.id_pesanan) AS jumlah_order
       FROM pelanggan p
       LEFT JOIN pesanan o ON o.id_pelanggan = p.id_pelanggan';

function rapikan_pelanggan(array $r): array
{
    return [
        'id_pelanggan' => (int)$r['id_pelanggan'],
        'nama'         => $r['nama'],
        'telepon'      => $r['telepon'],
        'alamat'       => $r['alamat'],
        'aktif'        => (int)$r['aktif'],
        'jumlah_order' => (int)$r['jumlah_order'],
    ];
}

function validasi_pelanggan(array $in): array
{
    $galat   = [];
    $nama    = trim((string)($in['nama'] ?? ''));
    $telepon = trim((string)($in['telepon'] ?? ''));
    $alamat  = trim((string)($in['alamat'] ?? ''));

    if ($nama === '') {
        $galat['nama'] = 'Nama pelanggan wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $galat['nama'] = 'Nama maksimal 100 karakter.';
    }
    if ($telepon === '') {
        $galat['telepon'] = 'Nomor telepon wajib diisi.';
    } elseif (!preg_match('/^[0-9+\-\s]{8,20}$/', $telepon)) {
        $galat['telepon'] = 'Nomor telepon harus 8-20 karakter berisi angka, spasi, + atau -.';
    }
    if (mb_strlen($alamat) > 255) {
        $galat['alamat'] = 'Alamat maksimal 255 karakter.';
    }

    return [['nama' => $nama, 'telepon' => $telepon, 'alamat' => $alamat === '' ? null : $alamat], $galat];
}

function pelanggan_ada(PDO $pdo, int $id): bool
{
    $s = $pdo->prepare('SELECT 1 FROM pelanggan WHERE id_pelanggan = :id');
    $s->execute([':id' => $id]);
    return (bool)$s->fetchColumn();
}

// ------------------------------------------------------------------ GET
if ($metode === 'GET') {
    $id = (int)($_GET['id'] ?? 0);

    if ($id > 0) {
        $s = $pdo->prepare(SQL_PELANGGAN . ' WHERE p.id_pelanggan = :id GROUP BY p.id_pelanggan');
        $s->execute([':id' => $id]);
        $baris = $s->fetch();
        if (!$baris) {
            kirim_json(['sukses' => false, 'pesan' => 'Pelanggan tidak ditemukan.'], 404);
        }
        kirim_json(['sukses' => true, 'data' => rapikan_pelanggan($baris)]);
    }

    $sql   = SQL_PELANGGAN . ' WHERE 1 = 1';
    $param = [];
    if (($_GET['semua'] ?? '') !== '1') {
        $sql .= ' AND p.aktif = 1';
    }
    $q = trim($_GET['q'] ?? '');
    if ($q !== '') {
        $sql .= ' AND (p.nama LIKE :q1 OR p.telepon LIKE :q2)';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $param[':q1'] = $like;
        $param[':q2'] = $like;
    }
    $sql .= ' GROUP BY p.id_pelanggan ORDER BY p.nama';

    $s = $pdo->prepare($sql);
    $s->execute($param);
    $data = array_map('rapikan_pelanggan', $s->fetchAll());
    kirim_json(['sukses' => true, 'jumlah' => count($data), 'data' => $data]);
}

// ------------------------------------------------------------------ POST (tambah)
if ($metode === 'POST') {
    [$data, $galat] = validasi_pelanggan(ambil_input());
    if ($galat) {
        kirim_json(['sukses' => false, 'pesan' => 'Data tidak valid.', 'galat' => $galat], 422);
    }
    $s = $pdo->prepare('INSERT INTO pelanggan (nama, telepon, alamat) VALUES (:n, :t, :a)');
    $s->execute([':n' => $data['nama'], ':t' => $data['telepon'], ':a' => $data['alamat']]);
    kirim_json(['sukses' => true, 'pesan' => 'Pelanggan berhasil ditambahkan.',
                'id_pelanggan' => (int)$pdo->lastInsertId()], 201);
}

// ------------------------------------------------------------------ PUT (ubah)
if ($metode === 'PUT') {
    $in = ambil_input();
    $id = ambil_id($in, 'id_pelanggan');
    if ($id === 0) {
        kirim_json(['sukses' => false, 'pesan' => 'id_pelanggan tidak valid.'], 422);
    }
    if (!pelanggan_ada($pdo, $id)) {
        kirim_json(['sukses' => false, 'pesan' => 'Pelanggan tidak ditemukan.'], 404);
    }
    [$data, $galat] = validasi_pelanggan($in);
    if ($galat) {
        kirim_json(['sukses' => false, 'pesan' => 'Data tidak valid.', 'galat' => $galat], 422);
    }
    $s = $pdo->prepare('UPDATE pelanggan SET nama = :n, telepon = :t, alamat = :a WHERE id_pelanggan = :id');
    $s->execute([':n' => $data['nama'], ':t' => $data['telepon'], ':a' => $data['alamat'], ':id' => $id]);
    kirim_json(['sukses' => true, 'pesan' => 'Pelanggan berhasil diubah.']);
}

// ------------------------------------------------------------------ DELETE
if ($metode === 'DELETE') {
    $in = ambil_input();
    $id = ambil_id($in, 'id_pelanggan');
    if ($id === 0) {
        kirim_json(['sukses' => false, 'pesan' => 'id_pelanggan tidak valid.'], 422);
    }
    if (!pelanggan_ada($pdo, $id)) {
        kirim_json(['sukses' => false, 'pesan' => 'Pelanggan tidak ditemukan.'], 404);
    }

    // NFR-08: pelanggan yang sudah punya pesanan tidak boleh dihapus.
    $s = $pdo->prepare('SELECT COUNT(*) FROM pesanan WHERE id_pelanggan = :id');
    $s->execute([':id' => $id]);
    if ((int)$s->fetchColumn() > 0) {
        $pdo->prepare('UPDATE pelanggan SET aktif = 0 WHERE id_pelanggan = :id')->execute([':id' => $id]);
        kirim_json(['sukses' => true, 'dinonaktifkan' => true,
                    'pesan' => 'Pelanggan sudah punya pesanan, jadi dinonaktifkan (tidak dihapus).']);
    }

    $pdo->prepare('DELETE FROM pelanggan WHERE id_pelanggan = :id')->execute([':id' => $id]);
    kirim_json(['sukses' => true, 'dinonaktifkan' => false, 'pesan' => 'Pelanggan berhasil dihapus.']);
}

kirim_json(['sukses' => false, 'pesan' => 'Metode tidak diizinkan.'], 405);
