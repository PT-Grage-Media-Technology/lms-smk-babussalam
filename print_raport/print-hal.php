<?php
session_start();
error_reporting(0);

include "../config/koneksi.php";
include "../config/fungsi_indotgl.php";

$s = mysql_fetch_array(mysql_query("SELECT * FROM rb_siswa WHERE nisn='$_GET[id]'"));
$identitas = mysql_fetch_array(mysql_query("SELECT * FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1"));
$jenis_raport = isset($_GET['jenis_raport']) ? $_GET['jenis_raport'] : 'Umum';

$logo_path = !empty($identitas['logo']) ? "../images/logo/" . $identitas['logo'] : "logo.png";
?>
<html>

<head>
    <title>Cover Raport Siswa</title>

    <style>
        body {
            margin: 0;
            padding: 0;
        }

        @media print {
            @page {
                margin-top: 2.5cm;
                margin-bottom: 2.5cm;
                margin-left: 2cm;
                margin-right: 2cm;
            }

            body {
                margin: 0;
            }
        }

        header {
            text-align: center;
            margin-top: 30px;
        }

        header h1 {
            font-size: 24px;
            line-height: 1.3;
        }

        .content-wrapper {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            min-height: 51vh;
            /* bisa disesuaikan */
            text-align: center;
            margin-top: 35px;
            margin-bottom: 150px;
        }

        footer {
            text-align: center;
            margin-top: 40px;
            font-size: 18px;
        }

        .logo-sekolah {
            width: 170px;
            display: block;
            margin: 40px auto 40px auto;
            /* atas dan bawah sama agar benar-benar di tengah */
        }

        /* #debug {
            border: 2px solid red;
            padding: 10px;
        } */
    </style>
</head>
<script>
    function handlePrint() {
        window.print();
        setTimeout(() => {
            // window.close();
        }, 500);
    }
</script>

<body id="debug" onload="handlePrint()">

    <header>
        <h1>
            LAPORAN <br>
            HASIL BELAJAR <?php echo ($jenis_raport=='Khusus') ? 'KEAGAMAAN ' : ''; ?>PESERTA DIDIK <br>
            SEKOLAH MENENGAH KEJURUAN (SMK)
        </h1>
    </header>

    <div class="content-wrapper">
        <img src="<?php echo $logo_path; ?>" class="logo-sekolah">

        <div style="margin: 20px 0;">
            <div>
                <span style="font-size: 16px; display: block;">Nama Siswa :</span>
                <h3 style="border:1px solid #000; width:400px; padding:10px; margin:10px auto;">
                    <?= $s['nama']; ?>
                </h3>
            </div>
            <div>
                <span style="font-size: 16px; display: block;">NIS / NISN :</span>
                <h3 style="border:1px solid #000; width:400px; padding:8px; margin:10px auto;">
                    <?= $s['nipd'] . ' / ' . $s['nisn']; ?>
                </h3>
            </div>
        </div>

    </div>

    <footer>
        <p style="font-size: 20px; font-weight: bold; margin-bottom: 5px;">
            YAYASAN WAKAF ISLAM DIPONEGORO <br>
            <?= strtoupper($identitas['nama_sekolah']); ?>
        </p>

        <p style="font-style: italic; font-size: 18px; margin-top: 0;">
            Alamat : <?= $identitas['alamat_sekolah']; ?> Telp. <?= $identitas['no_telpon']; ?> <br>
            <?= $identitas['kecamatan']; ?> - <?= $identitas['kabupaten_kota']; ?> <?= $identitas['kode_pos']; ?> |
            Email : <?= $identitas['email']; ?>
        </p>
    </footer>

</body>

</html>