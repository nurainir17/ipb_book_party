<?php
$host = "localhost";
$port = "5432";
$dbname = "ipb_book_party";
$user = "postgres";
$password = "12345678";

$conn = pg_connect("host=$host port=$port dbname=$dbname user=$user password=$password");

if (!$conn) {
    die("Koneksi ke database PostgreSQL gagal: " . pg_last_error());
}
?>