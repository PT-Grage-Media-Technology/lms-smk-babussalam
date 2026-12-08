<?php

$url = "https://api-harilibur.vercel.app/api?month=8&year=2025"; // Ganti dengan URL API yang sesuai

// Inisialisasi cURL
$ch = curl_init($url);

// Set opsi cURL
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Mengembalikan hasil sebagai string
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // Mengikuti redirect jika ada

// Eksekusi cURL
$response = curl_exec($ch);

// Cek jika terjadi kesalahan
if (curl_errno($ch)) {
    die('Error occurred: ' . curl_error($ch));
}

// Tutup cURL
curl_close($ch);

// Mengonversi JSON menjadi array PHP
$data = json_decode($response, true);

// Menampilkan data
print_r($data[0]['holiday_date']);
?>