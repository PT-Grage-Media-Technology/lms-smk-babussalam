<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Identitas Buku Induk Siswa</title>

    <style>
        /* ===== SETTING HALAMAN CETAK ===== */
        @page {
            size: A4;
            margin: 1.5cm;
        }

        body {
            font-family: "Times New Roman", serif;
            font-size: 11px;
            color: #000;
            line-height: 1.2;
        }

        h3 {
            text-align: center;
            margin-bottom: 10px;
            margin-top: 0;
        }

        /* ===== TABLE GLOBAL ===== */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        td,
        th {
            /* border: 1px solid #000; */
            padding: 4px 6px;
            vertical-align: top;
        }

        /* ===== STRUKTUR KOLOM YANG LEBIH TEPAT ===== */
        .col-label {
            width: 35%;
            border-right: none;
            padding-right: 5px;
            text-align: left;
        }

        .col-sep {
            width: 15px;
            text-align: center;
            border-left: none;
            border-right: none;
            padding: 4px 2px;
        }

        .col-value {
            width: 65%;
            border-left: none;
        }

        /* Kolom khusus untuk alamat */
        .col-alamat-label {
            width: 15%;
            border-right: none;
            padding-right: 5px;
            text-align: left;
        }

        .col-alamat-value {
            width: 85%;
            border-left: none;
        }

        /* ===== UTILITAS ===== */
        .section-title {
            font-weight: bold;
            background-color: #f2f2f2;
            text-align: left;
            padding: 6px;
        }

        .no-border td {
            border: none;
            padding: 2px 0;
        }

        .indent {
            padding-left: 20px !important;
        }

        .double-indent {
            padding-left: 40px !important;
        }

        .photo-cell {
            width: 130px;
            text-align: center;
            vertical-align: top;
        }

        .photo-box {
            border: 1px solid #000;
            width: 120px;
            height: 160px;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }

        .signature {
            margin-top: 40px;
        }

        .signature div {
            margin-bottom: 5px;
        }

        .page-break {
            page-break-before: always;
            margin-top: 30px;
        }

        /* Hilangkan border untuk baris kosong */
        .no-borders {
            border: none !important;
        }

        .no-borders td {
            border: none !important;
        }

        .page-container {
            display: flex;
            gap: 20px;
            align-items: start;
        }

        .main-content {
            flex: 1;
        }

        .sidebar-panel {
            width: 130px;
            flex-shrink: 0;
            text-align: center;
            padding-top: 30px;
        }
    </style>
</head>

<?php
include '../config/koneksi.php';
$siswa = mysql_query("SELECT s.*, a.nama_agama FROM rb_siswa s LEFT JOIN rb_agama a ON s.id_agama = a.id_agama WHERE s.nisn = '" . $_GET['nisn'] . "'");
$row = mysql_fetch_array($siswa);
?>

<body>

    <h3>LEMBAR BUKU INDUK SISWA</h3>

    <!-- IDENTITAS SISWA -->
    <table class="no-borders">
        <tr>
            <td width="20%">NIS</td>
            <td width="2%">:</td>
            <td width="28%"><?php echo $row['nipd']; ?></td>
            <td width="20%">NISN</td>
            <td width="2%">:</td>
            <td width="28%"><?php echo $row['nisn']; ?></td>
        </tr>
    </table>

    <br>

    <!-- ================= HALAMAN 1 ================= -->
    
    <!-- Bagian A -->
    <div class="page-container" style="margin-bottom: 20px;">
        <div class="main-content">
            <table>
                <!-- Bagian A: KETERANGAN PESERTA DIDIK -->
                <tr>
                    <td colspan="3" class="section-title">
                        A. KETERANGAN PESERTA DIDIK
                    </td>
                </tr>

                <tr>
                    <td class="col-label">1 a. Nama Lengkap</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['nama']; ?></td>
                </tr>

                <tr>
                    <td class="col-label indent">b. Nama Panggilan</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['nama']; ?></td>
                </tr>

                <tr>
                    <td class="col-label">2 Jenis Kelamin</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo ($row['id_jenis_kelamin'] == 1 ? 'Laki-laki' : ($row['id_jenis_kelamin'] == 2 ? 'Perempuan' : '')); ?></td>
                </tr>

                <tr>
                    <td class="col-label">3 a. Tempat Lahir</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['tempat_lahir']; ?></td>
                </tr>

                <tr>
                    <td class="col-label indent">b. Tanggal Lahir</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo date('d F Y', strtotime($row['tanggal_lahir'])); ?></td>
                </tr>

                <tr>
                    <td class="col-label">4 Agama</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['nama_agama']; ?></td>
                </tr>
            </table>
        </div>

        <div class="sidebar-panel">
            <div class="photo-box">
                Pas Foto<br>3 x 4
            </div>
            <div class="signature">
                <div>Tanda Tangan</div>
                <div style="margin-top: 30px;">(.....................)</div>
            </div>
        </div>
    </div>

    <!-- Bagian B -->
    <div class="page-container" style="margin-bottom: 20px;">
        <div class="main-content">
            <table>
                <!-- Bagian B: KETERANGAN TEMPAT TINGGAL -->
                <tr>
                    <td colspan="3" class="section-title">
                        B. KETERANGAN TEMPAT TINGGAL
                    </td>
                </tr>

                <tr>
                    <td class="col-label">12 Alamat</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"></td>
                </tr>

                <tr>
                    <td class="col-alamat-label"></td>
                    <td class="col-sep">:</td>
                    <td class="col-alamat-value">Jalan <?php echo $row['alamat']; ?></td>
                </tr>

                <tr>
                    <td class="col-alamat-label"></td>
                    <td class="col-sep">:</td>
                    <td class="col-alamat-value">RT / RW <?php echo $row['rt'] . '/' . $row['rw']; ?></td>
                </tr>

                <tr>
                    <td class="col-alamat-label"></td>
                    <td class="col-sep">:</td>
                    <td class="col-alamat-value">Desa <?php echo $row['kelurahan']; ?></td>
                </tr>

                <tr>
                    <td class="col-alamat-label"></td>
                    <td class="col-sep">:</td>
                    <td class="col-alamat-value">Kecamatan <?php echo $row['kecamatan']; ?></td>
                </tr>

                <tr>
                    <td class="col-alamat-label"></td>
                    <td class="col-sep">:</td>
                    <td class="col-alamat-value">Kode Pos <?php echo $row['kode_pos']; ?></td>
                </tr>

                <tr>
                    <td class="col-label">Nomor Telepon / HP</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['no_hp']; ?></td>
                </tr>
            </table>
        </div>

        <div class="sidebar-panel">
            <div class="photo-box">
                Pas Foto<br>3 x 4
            </div>
            <div class="signature">
                <div>Tanda Tangan</div>
                <div style="margin-top: 30px;">(.....................)</div>
            </div>
        </div>
    </div>

    <!-- Bagian C -->
    <div class="page-container" style="margin-bottom: 20px;">
        <div class="main-content">
            <table>
                <!-- Bagian C: KETERANGAN KESEHATAN -->
                <tr>
                    <td colspan="3" class="section-title">
                        C. KETERANGAN KESEHATAN
                    </td>
                </tr>
            </table>
        </div>

        <div class="sidebar-panel">
            <div class="photo-box">
                Pas Foto<br>3 x 4
            </div>
            <div class="signature">
                <div>Tanda Tangan</div>
                <div style="margin-top: 30px;">(.....................)</div>
            </div>
        </div>
    </div>

    <div class="page-break"></div>

    <!-- HALAMAN 2 -->
    
    <!-- Bagian D -->
    <div class="page-container" style="margin-bottom: 20px;">
        <div class="main-content">
            <table>
                <!-- Bagian D: KETERANGAN PENDIDIKAN -->
                <tr>
                    <td colspan="3" class="section-title">
                        D. KETERANGAN PENDIDIKAN
                    </td>
                </tr>

                <tr>
                    <td class="col-label indent">a. Dari Sekolah</td>
                    <td class="col-sep">:</td>
                    <td class="col-value">0</td>
                </tr>

                <tr>
                    <td class="col-label indent">b. Alasan</td>
                    <td class="col-sep">:</td>
                    <td class="col-value">0</td>
                </tr>

                <tr>
                    <td class="col-label">21 Diterima di Sekolah Ini</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"></td>
                </tr>

                <tr>
                    <td class="col-label indent">a. Di Kelas</td>
                    <td class="col-sep">:</td>
                    <td class="col-value">X / Sepuluh</td>
                </tr>

                <tr>
                    <td class="col-label indent">b. Program Keahlian</td>
                    <td class="col-sep">:</td>
                    <td class="col-value">Perhotelan</td>
                </tr>

                <tr>
                    <td class="col-label indent">c. Konsentrasi Keahlian</td>
                    <td class="col-sep">:</td>
                    <td class="col-value">Perhotelan</td>
                </tr>

                <tr>
                    <td class="col-label indent">d. Tanggal</td>
                    <td class="col-sep">:</td>
                    <td class="col-value">17 Juli 2022</td>
                </tr>
            </table>
        </div>

        <div class="sidebar-panel">
            <div class="photo-box">
                Pas Foto<br>3 x 4
            </div>
            <div class="signature">
                <div>Tanda Tangan</div>
                <div style="margin-top: 30px;">(.....................)</div>
            </div>
        </div>
    </div>

    <!-- Bagian E -->
    <div class="page-container" style="margin-bottom: 20px;">
        <div class="main-content">
            <table>
                <!-- Bagian E: KETERANGAN ORANG TUA KANDUNG -->
                <tr>
                    <td colspan="3" class="section-title">
                        E. KETERANGAN ORANG TUA KANDUNG
                    </td>
                </tr>

                <!-- Ayah -->
                <tr>
                    <td class="col-label">22 Ayah Kandung</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"></td>
                </tr>

                <tr>
                    <td class="col-label indent">a. Nama</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['nama_ayah']; ?></td>
                </tr>

                <tr>
                    <td class="col-label indent">d. Pendidikan Terakhir</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['pendidikan_ayah']; ?></td>
                </tr>

                <tr>
                    <td class="col-label indent">e. Pekerjaan</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['pekerjaan_ayah']; ?></td>
                </tr>

                <tr>
                    <td class="col-label indent">f. Penghasilan per bulan</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['penghasilan_ayah']; ?></td>
                </tr>

                <!-- Ibu -->
                <tr>
                    <td class="col-label">23 Ibu Kandung</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"></td>
                </tr>

                <tr>
                    <td class="col-label indent">a. Nama</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['nama_ibu'] ? $row['nama_ibu'] : 'belum ada di isi'; ?></td>
                </tr>

                <tr>
                    <td class="col-label indent">d. Pendidikan Terakhir</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['pendidikan_ibu']; ?></td>
                </tr>

                <tr>
                    <td class="col-label indent">e. Pekerjaan</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['pekerjaan_ibu']; ?></td>
                </tr>

                <tr>
                    <td class="col-label indent">f. Penghasilan per bulan</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"><?php echo $row['penghasilan_ibu']; ?></td>
                </tr>
            </table>
        </div>

        <div class="sidebar-panel">
            <div style="border: none; width: 130px;"></div>
        </div>
    </div>

    <!-- Bagian F -->
    <div class="page-container" style="margin-bottom: 20px;">
        <div class="main-content">
            <table>
                <!-- Bagian F: KETERANGAN PERKEMBANGAN PESERTA DIDIK -->
                <tr>
                    <td colspan="3" class="section-title">
                        F. KETERANGAN PERKEMBANGAN PESERTA DIDIK
                    </td>
                </tr>

                <tr>
                    <td class="col-label">24 Menerima Beasiswa</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"></td>
                </tr>

                <tr>
                    <td class="col-label indent">a. Tahun</td>
                    <td class="col-sep">:</td>
                    <td class="col-value">/TK dari</td>
                </tr>

                <tr>
                    <td class="col-label indent">b. Tahun</td>
                    <td class="col-sep">:</td>
                    <td class="col-value">/TK dari</td>
                </tr>

                <tr>
                    <td class="col-label indent">c. Tahun</td>
                    <td class="col-sep">:</td>
                    <td class="col-value">/TK dari</td>
                </tr>

                <tr>
                    <td class="col-label">25 Meninggalkan Sekolah</td>
                    <td class="col-sep">:</td>
                    <td class="col-value"></td>
                </tr>
            </table>
        </div>

        <div class="sidebar-panel">
            <div style="border: none; width: 130px;"></div>
        </div>
    </div>

    <!-- Bagian G -->
    <div class="page-container" style="margin-bottom: 20px;">
        <div class="main-content">
            <table>
                <!-- Bagian G: KETERANGAN SETELAH SELESAI PENDIDIKAN -->
                <tr>
                    <td colspan="3" class="section-title">
                        G. KETERANGAN SETELAH SELESAI PENDIDIKAN
                    </td>
                </tr>
            </table>
        </div>

        <div class="sidebar-panel">
            <div style="border: none; width: 130px;"></div>
        </div>
    </div>

</body>

</html>