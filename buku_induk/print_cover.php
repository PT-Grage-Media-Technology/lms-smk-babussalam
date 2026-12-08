<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cover Buku Induk</title>

<style>
@page{
    size: A4;
    margin: 2cm;
}

body{
    font-family:"Times New Roman", serif;
    font-size:12px;
    text-align:center;
}

/* ===== BOX ATAS ===== */
.box{
    display:inline-block;
    border:1px solid #000;
    padding:6px 20px;
    margin:6px 0;
    font-weight:bold;
}

/* ===== LOGO ===== */
.logo{
    margin:20px 0;
}
.logo img{
    width:120px;
}

/* ===== JUDUL ===== */
.judul{
    font-size:18px;
    font-weight:bold;
    margin-top:10px;
}
.subjudul{
    font-size:16px;
    font-weight:bold;
    margin-top:6px;
}

/* ===== BOX SEKOLAH ===== */
.box-sekolah{
    width:70%;
    margin:30px auto 0 auto;
    border:2px solid #000;
    border-radius:25px;
    padding:20px;
    text-align:left;
}

.box-sekolah table{
    width:100%;
}

.box-sekolah td{
    padding:4px 6px;
    vertical-align:top;
}

/* ===== TAHUN AJARAN (DI BAWAH, TENGAH) ===== */
.tahun-ajaran{
    margin-top:15px;
    font-size:14px;
    font-weight:bold;
    text-align:center;
}
</style>
</head>

<body>

<?php
include '../config/koneksi.php';

/* Ambil identitas sekolah */
$sql = "SELECT * FROM rb_identitas_sekolah LIMIT 1";
$result = mysql_query($sql) or die(mysql_error());
$row = mysql_fetch_array($result);
$logo_path = !empty($row['logo']) ? "../images/logo/" . $row['logo'] : "logo.png";
?>

<!-- ===== KOTAK ATAS (TETAP DI ATAS) ===== -->
<div class="box">
    Nomor Pokok Sekolah Nasional<br>
    <?= $row['npsn']; ?>
</div><br>

<div class="box">Kode Sekolah<br><?= isset($row['kode_sekolah']) && $row['kode_sekolah'] !== '' ? $row['kode_sekolah'] : '-' ?></div><br>
<div class="box">Nomor Statistik Sekolah<br><?= $row['nss']; ?></div>

<!-- ===== LOGO ===== -->
<div class="logo">
    <img src="<?= $logo_path; ?>" alt="Logo Sekolah">
</div>

<!-- ===== JUDUL ===== -->
<div class="judul">BUKU INDUK REGISTER</div>
<div class="judul">PESERTA DIDIK</div>
<div class="subjudul">KURIKULUM MERDEKA</div>
<div class="subjudul">SEKOLAH MENENGAH KEJURUAN</div>
<div class="subjudul">(SMK)</div>

<!-- ===== BOX IDENTITAS SEKOLAH ===== -->
<div class="box-sekolah">
<table>
<tr>
    <td width="40%">NAMA SEKOLAH</td>
    <td width="60%">: <?= $row['nama_sekolah']; ?></td>
</tr>
<tr>
    <td>ALAMAT SEKOLAH</td>
    <td>: <?= $row['alamat_sekolah']; ?></td>
</tr>
<tr>
    <td></td>
    <td><?= $row['kecamatan']; ?> <?= $row['kabupaten_kota']; ?></td>
</tr>
<tr>
    <td>KODE POS</td>
    <td>: <?= $row['kode_pos']; ?></td>
</tr>
<tr>
    <td>DESA/KELURAHAN</td>
    <td>: <?= $row['kelurahan']; ?></td>
</tr>
<tr>
    <td>KECAMATAN</td>
    <td>: <?= $row['kecamatan']; ?></td>
</tr>
<tr>
    <td>KOTA/KABUPATEN</td>
    <td>: <?= $row['kabupaten_kota']; ?></td>
</tr>
<tr>
    <td>PROVINSI</td>
    <td>: <?= $row['provinsi']; ?></td>
</tr>
<tr>
    <td>TAHUN AJARAN</td>
    <td>: <?= $row['tahun_ajaran']; ?></td>
</tr>
</table>
</div>


</body>
</html>
