<?php
// Konfigurasi database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'my_money');

// Koneksi ke database
function getConnection()
{
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

        if ($conn->connect_error) {
            die("Koneksi gagal: " . $conn->connect_error);
        }

        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (Exception $e) {
        die("Error: " . $e->getMessage());
    }
}

// Fungsi untuk memulai session
function startSession()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Fungsi untuk mengecek apakah user sudah login
function isLoggedIn()
{
    startSession();
    return isset($_SESSION['user_id']);
}

// Fungsi untuk redirect
function redirect($url)
{
    header("Location: $url");
    exit();
}
