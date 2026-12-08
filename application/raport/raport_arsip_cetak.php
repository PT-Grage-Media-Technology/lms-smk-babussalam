<!DOCTYPE html>
<html lang="id">

<?php
include "../../config/koneksi.php";
function tgl_indo($tanggal)
{
    if (empty($tanggal) || $tanggal == '0000-00-00')
        return '-';
    $bulan = [
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    ];
    $p = explode('-', $tanggal);
    return intval($p[2]) . ' ' . $bulan[intval($p[1])] . ' ' . intval($p[0]);
}
$iden = mysql_fetch_array(mysql_query("SELECT * FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1"));
$id = mysql_real_escape_string($_GET['id']);
$siswa = mysql_fetch_array(mysql_query("SELECT * FROM rb_siswa siswa LEFT JOIN rb_jurusan jurusan ON siswa.kode_jurusan = jurusan.kode_jurusan WHERE nisn = '$id' LIMIT 1"));

?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transkrip Nilai - <?php echo $iden['nama_sekolah']; ?></title>

</head>

<body style="font-family:'Times New Roman', Times, serif; background:white; color:black; padding:35px; font-size:12px;">

    <div style="max-width:210mm; margin:0 auto; background:white;">

        <!-- HEADER -->
        <div style="text-align:center; border-bottom:2.5px solid black; padding-bottom:10px; margin-bottom:15px;">
            <div style="display:flex; align-items:center; justify-content:center; gap:18px;">
                <img src="../../images/logo/<?php echo $iden['logo']; ?>" alt="Logo Sekolah" style="width:75px; height:auto;">
                <div>
                    <h2 style="font-size:17px; font-weight:bold; margin:1px 0;">YAYASAN BABUS SALAM PANGURAGAN</h2>
                    <h3 style="font-size:15px; font-weight:bold; margin:1px 0;">
                        <?php echo strtoupper($iden['nama_sekolah']); ?>
                    </h3>
                    <p style="font-size:11px; margin:1px 0;"><?php echo $iden['alamat_sekolah']; ?> Telp.
                        <?php echo $iden['no_telpon']; ?> <?php echo $iden['kecamatan']; ?> –
                        <?php echo $iden['kabupaten_kota']; ?> <?php echo $iden['kode_pos']; ?>
                    </p>
                    <p style="font-size:11px; margin:1px 0;">Email: <?php echo $iden['email']; ?> | Website:
                        <?php echo $iden['website']; ?>
                    </p>
                    <p style="font-size:11px; margin:1px 0;">NPSN: <?php echo $iden['npsn']; ?> | NSS:
                        <?php echo $iden['nss']; ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- TITLE -->
        <div style="text-align:center; margin:18px 0;">
            <h1 style="font-size:17px; font-weight:bold; text-decoration:underline; margin-bottom:3px;">TRANSKRIP NILAI
            </h1>
            <p style="font-size:12px;">Nomor <?php echo $iden['nomor_cetak']; ?></p>
        </div>

        <!-- STUDENT INFO -->
        <div style="margin:10px 0 18px; font-size:12px; line-height:1.3;">
            <table style="width:100%; border-collapse:collapse;">
                <tr>
                    <td style="width:200px;">Satuan Pendidikan</td>
                    <td style="width:10px;">:</td>
                    <td><?php echo $iden['nama_sekolah']; ?></td>
                </tr>
                <tr>
                    <td>Nomor Pokok Sekolah Nasional</td>
                    <td>:</td>
                    <td><?php echo $iden['npsn']; ?></td>
                </tr>
                <tr>
                    <td>Nama Lengkap</td>
                    <td>:</td>
                    <td><?php echo $siswa['nama']; ?></td>
                </tr>
                <tr>
                    <td>Tempat, Tanggal Lahir</td>
                    <td>:</td>
                    <td><?php echo $siswa['tempat_lahir']; ?>,
                        <?php echo tgl_indo($siswa['tanggal_lahir']); ?>

                    </td>
                </tr>
                <tr>
                    <td>Nomor Induk Siswa Nasional</td>
                    <td>:</td>
                    <td><?php echo $siswa['nisn']; ?></td>
                </tr>
                <tr>
                    <td>Nomor Ijazah</td>
                    <td>:</td>
                    <td>0000000000000</td>
                </tr>
                <tr>
                    <td>Tanggal Kelulusan</td>
                    <td>:</td>
                    <td>-</td>
                </tr>
                <tr>
                    <td>Program Keahlian</td>
                    <td>:</td>
                    <td><?php echo $siswa['nama_jurusan']; ?></td>
                </tr>
                <tr>
                    <td>Konsentrasi Keahlian</td>
                    <td>:</td>
                    <td><?php echo $siswa['bidang_keahlian']; ?></td>
                </tr>
            </table>
        </div>


        <?php

        $nisn = isset($_GET['id']) ? mysql_real_escape_string($_GET['id']) : '';
        if (empty($nisn)) {
            echo "<p style='color:red;'>NISN tidak ditemukan di URL.</p>";
            exit;
        }

        mysql_query("SET SESSION sql_mode = (SELECT REPLACE(@@sql_mode, 'ONLY_FULL_GROUP_BY', ''))");

        $query = "
SELECT 
    s.*,
    mp.kode_pelajaran,
    mp.namamatapelajaran,
    km.nama_kelompok_mata_pelajaran,
    km.jenis_kelompok_mata_pelajaran,
    ROUND(AVG(np.nilai_akhir), 2) AS nilai_rata
FROM rb_nilai_pengetahuan AS np
JOIN rb_jadwal_pelajaran AS jp ON np.kodejdwl = jp.kodejdwl
JOIN rb_mata_pelajaran AS mp ON jp.kode_pelajaran = mp.kode_pelajaran
JOIN rb_kelompok_mata_pelajaran AS km ON mp.id_kelompok_mata_pelajaran = km.id_kelompok_mata_pelajaran
JOIN rb_siswa AS s ON np.nisn = s.nisn
WHERE s.nisn = '$nisn'
GROUP BY mp.kode_pelajaran
ORDER BY km.nama_kelompok_mata_pelajaran ASC, mp.namamatapelajaran ASC
";

        $result = mysql_query($query);
        if (!$result) {
            die('Query Error: ' . mysql_error());
        }

        // TINGGALKAN BARIS INI AKTIF UNTUK MENGECEK NILAI ASLI. 
        // Hapus/beri komentar (//) jika sudah selesai mengecek.

        //  vardump


        // $query_asli = "
        // SELECT 
        //     np.*,
        //     mp.namamatapelajaran,
        //     mp.kode_pelajaran,
        //     ta.nama_tahun
        // FROM rb_nilai_pengetahuan AS np
        // LEFT JOIN rb_jadwal_pelajaran AS jp ON np.kodejdwl = jp.kodejdwl
        // LEFT JOIN rb_mata_pelajaran AS mp ON jp.kode_pelajaran = mp.kode_pelajaran
        // LEFT JOIN rb_tahun_akademik AS ta ON jp.id_tahun_akademik = ta.id_tahun_akademik
        // WHERE np.nisn = '$nisn'
        // ORDER BY mp.namamatapelajaran ASC, np.id_nilai_pengetahuan ASC
        // ";
        // $result_asli = mysql_query($query_asli);
        // if (!$result_asli) {
        //     die('Query Error Asli: ' . mysql_error());
        // }
        
        // $grouped_data = [];
        // while ($row = mysql_fetch_assoc($result_asli)) {
        //     $tahun = !empty($row['nama_tahun']) ? $row['nama_tahun'] : 'Tahun Akademik Tidak Diketahui';
            
        //     // Format data yang lebih ringkas agar mudah dibaca
        //     $grouped_data[$tahun][] = [
        //         'id_nilai_pengetahuan' => $row['id_nilai_pengetahuan'],
        //         'kodejdwl'             => $row['kodejdwl'],
        //         'kode_pelajaran'       => $row['kode_pelajaran'],
        //         'namamatapelajaran'    => $row['namamatapelajaran'],
        //         'nilai_ulangan_harian' => $row['nilai_ulangan_harian'],
        //         'nilai_sts'            => $row['nilai_sts'],
        //         'nilai_sas'            => $row['nilai_sas'],
        //         'nilai_akhir'          => $row['nilai_akhir']
        //     ];
        // }
        
        // echo "<h3>Data Nilai Asli Dikelompokkan Berdasarkan Tahun Ajaran / Semester (NISN: $nisn)</h3><pre>";
        // print_r($grouped_data);
        // echo "</pre>";
        // exit;


        //sampe sini



        if (mysql_num_rows($result) == 0) {
            echo "<p>Tidak ada data nilai untuk NISN <b>$nisn</b>.</p>";
            exit;
        }

        $first_row = mysql_fetch_assoc($result);
        mysql_data_seek($result, 0);


        // mulai tabel dan inisialisasi counter
        echo "<table style='width:100%; border-collapse:collapse; font-size:14px;'>
<tr>
    <th style='border:1px solid black; text-align:center;'>NO</th>
    <th style='border:1px solid black; text-align:center;'>MATA PELAJARAN</th>
    <th style='border:1px solid black; text-align:center;'>NILAI</th>
</tr>";

        $no = 1;
        $umum = [];
        $muatan_lokal = [];
        $kejuruan = [];
        $pilihan = []; // untuk mapel pilihan
        
        // === Pisahkan kelompok ===
        while ($row = mysql_fetch_assoc($result)) {
            $kel = strtolower(trim($row['nama_kelompok_mata_pelajaran']));
            if (strpos($kel, 'pilihan') !== false || strpos($kel, 'pilih') !== false) {
                $pilihan[] = $row;
            } elseif (strpos($kel, 'kejuruan') !== false) {
                $kejuruan[] = $row;
            } elseif (strpos($kel, 'muatan') !== false) {
                $muatan_lokal[] = $row;
            } else {
                $umum[] = $row;
            }
        }

        // total counters
        $sum_total = 0.0;
        $count_total = 0;

        // =====================
        // KELOMPOK UMUM
        // =====================
        $current_kelompok = '';
        foreach ($umum as $row) {
            if ($current_kelompok != $row['nama_kelompok_mata_pelajaran']) {
                echo "<tr>
            <td colspan='3' style='border:1px solid black; background:#eee; font-weight:bold;'>
                {$row['jenis_kelompok_mata_pelajaran']}. {$row['nama_kelompok_mata_pelajaran']}
            </td>
        </tr>";
                $current_kelompok = $row['nama_kelompok_mata_pelajaran'];
            }

            $nilai = floatval($row['nilai_rata']);
            echo "<tr>
        <td style='border:1px solid black; text-align:center;'>{$no}</td>
        <td style='border:1px solid black;'>{$row['namamatapelajaran']}</td>
        <td style='border:1px solid black; text-align:center;'>" . htmlspecialchars($row['nilai_rata']) . "</td>
    </tr>";
            $sum_total += $nilai;
            $count_total++;
            $no++;
        }

        // =====================
        // MUATAN LOKAL (dipaksa muncul setelah umum)
        // =====================
        if (!empty($muatan_lokal)) {
            echo "<tr>
        <td colspan='3' style='border:1px solid black; font-weight:bold; background:#f5f5f5; padding:2px;'>Muatan Lokal</td>
    </tr>";

            $sub = 'a';
            foreach ($muatan_lokal as $ml) {
                $nilai_ml = floatval($ml['nilai_rata']);
                echo "<tr>
            <td style='border:1px solid black; text-align:center;'>&nbsp;</td>
            <td style='border:1px solid black; padding-left:25px;'>{$sub}. {$ml['namamatapelajaran']}</td>
            <td style='border:1px solid black; text-align:center;'>" . htmlspecialchars($ml['nilai_rata']) . "</td>
        </tr>";
                // muatan masuk ke total juga
                $sum_total += $nilai_ml;
                $count_total++;
                $sub++;
            }
            // jangan ubah $no di sini
        }

        // =====================
        // KELOMPOK KEJURUAN (terakhir) + PILIHAN
        // =====================
        
        // Hitung rata-rata untuk kelompok PILIHAN (jika ada)
        $pilihan_avg = null;
        if (!empty($pilihan)) {
            $sum_p = 0;
            $cnt_p = 0;
            foreach ($pilihan as $p) {
                $sum_p += floatval($p['nilai_rata']);
                $cnt_p++;
            }
            if ($cnt_p > 0)
                $pilihan_avg = round($sum_p / $cnt_p, 2);
        }

        // Tampilkan header kejuruan jika ada data
        if (!empty($kejuruan) || $pilihan_avg !== null) {
            // gunakan header dari data kejuruan kalau tersedia; jika tidak, pakai teks default
            $header_text = 'B. Kelompok Kejuruan';
            if (!empty($kejuruan) && !empty($kejuruan[0]['jenis_kelompok_mata_pelajaran'])) {
                $header_text = $kejuruan[0]['jenis_kelompok_mata_pelajaran'] . '. ' . $kejuruan[0]['nama_kelompok_mata_pelajaran'];
            }
            echo "<tr>
        <td colspan='3' style='border:1px solid black; background:#eee; font-weight:bold; padding:2px;'>{$header_text}</td>
    </tr>";
        }

        // tampilkan mapel kejuruan biasa
        foreach ($kejuruan as $kj) {
            $nilai_kj = floatval($kj['nilai_rata']);
            echo "<tr>
        <td style='border:1px solid black; text-align:center;'>{$no}</td>
        <td style='border:1px solid black;'>{$kj['namamatapelajaran']}</td>
        <td style='border:1px solid black; text-align:center;'>" . htmlspecialchars($kj['nilai_rata']) . "</td>
    </tr>";
            $sum_total += $nilai_kj;
            $count_total++;
            $no++;
        }

        // --- PKL (selalu muncul, walau nilai 0) ---
        $q_pkl = mysql_query("SELECT AVG(nilai) as rata_pkl FROM raport_pkl WHERE nisn = '$nisn'");
        $rata_pkl = 0; // default 0
        
        if ($q_pkl && mysql_num_rows($q_pkl) > 0) {
            $r_pkl = mysql_fetch_assoc($q_pkl);
            if (!empty($r_pkl['rata_pkl'])) {
                $rata_pkl = floatval($r_pkl['rata_pkl']);
            }
        }

        echo "<tr>
              <td style='border:1px solid black;text-align:center;'>$no</td>
              <td style='border:1px solid black;text-align:left;'><b>Praktik Kerja Lapangan (PKL)</b></td>
              <td style='border:1px solid black;text-align:center;'><b>" . number_format($rata_pkl, 2) . "</b></td>
            </tr>";

        $sum_total += $rata_pkl;
        $count_total++;
        $no++;

        // tampilkan 1 baris gabungan untuk Mata Pelajaran Pilihan (jika ada)
        if ($pilihan_avg !== null) {
            echo "<tr>
        <td style='border:1px solid black; text-align:center;'>{$no}</td>
        <td style='border:1px solid black;'><strong>Mata Pelajaran Pilihan</strong></td>
        <td style='border:1px solid black; text-align:center;'><strong>" . number_format($pilihan_avg, 2, '.', '') . "</strong></td>
    </tr>";
            // masukkan pilihan_avg ke total sebagai 1 nilai
            $sum_total += floatval($pilihan_avg);
            $count_total++;
            $no++;
        }

        // =====================
        // Tambahkan baris Jumlah & Rata-rata di bagian paling bawah tabel
        // =====================
        $avg_total = $count_total > 0 ? $sum_total / $count_total : 0;

        echo "<tr>
    <td colspan='2' style='border:1px solid black; text-align:center; font-weight:bold; padding-right:8px;'>Jumlah</td>
    <td style='border:1px solid black; text-align:center; font-weight:bold;'>" . number_format($sum_total, 0, '.', '') . "</td>
</tr>";

        echo "<tr>
    <td colspan='2' style='border:1px solid black; text-align:center; font-weight:bold; padding-right:8px;'>Rata-rata</td>
    <td style='border:1px solid black; text-align:center; font-weight:bold;'>" . number_format($avg_total, 0, '.', '') . "</td>
</tr>";

        echo "</table>";

        ?>







        <?php
        $kepsek = mysql_fetch_array(mysql_query("SELECT * FROM rb_users where level!='superuser' AND jabatan='Kepala Sekolah' ORDER BY id_user DESC LIMIT 1"));
        ?>
        <!-- SIGNATURE -->
        <div style="display:flex; justify-content:space-between; font-size:12px;">
            <div style="text-align:center; width:45%;">
                <!-- <p>Mengetahui,</p>
                <p>Wali Kelas</p>
                <div style="height:55px;"></div>
                <p style="text-decoration:underline; font-weight:bold;">Teguh Priyanto, S.Pd.</p> -->
            </div>
            <div style="text-align:center; width:45%;">
                <p>Kabupaten Brebes, <?php echo tgl_indo(date('Y-m-d')); ?></p>
                <p>Kepala Sekolah</p>
                <div style="height:55px;"></div>
                <p style="text-decoration:underline; font-weight:bold;"><?php echo $kepsek['nama_lengkap'] ?></p>
            </div>
        </div>

    </div>

    <script>
        window.print();
    </script>
</body>

</html>