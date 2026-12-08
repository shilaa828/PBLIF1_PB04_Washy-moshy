<?php
// config/koneksi.php
// Semua pengaturan koneksi database ada di file ini saja (NFR-11).

const DB_HOST    = 'localhost';
const DB_NAME    = 'db_pblif4_washy_moshy';
const DB_USER    = 'root';   // default XAMPP / Laragon
const DB_PASS    = '';       // default XAMPP / Laragon kosong
const DB_CHARSET = 'utf8mb4';

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // prepared statement asli (NFR-02)
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'sukses' => false,
                'pesan'  => 'Tidak dapat terhubung ke database. Periksa config/koneksi.php.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    return $pdo;
}
