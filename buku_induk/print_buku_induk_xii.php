<?php
include "../config/koneksi.php";
$siswa = mysql_query("
    SELECT * 
    FROM rb_siswa a
    LEFT JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas
    LEFT JOIN rb_jurusan c ON a.kode_jurusan=c.kode_jurusan
    WHERE a.nisn='$_GET[nisn]'
");
$r = mysql_fetch_array($siswa);
var_dump($r['kode_kelas']);

// Ambil data angkatan dari siswa (asumsi angkatan tersimpan di field angkatan)
$angkatan = $kelas_xii;

// Query untuk mengambil mata pelajaran berdasarkan tahun akademik (angkatan + semester)

// var_dump($mapel_data, $mapel_query);
$kelas_xii = $r['angkatan'] + 2;

?>
<!DOCTYPE html>
<html lang="id">
<script>
    function handlePrint() {
        // Membuka dialog cetak
        window.print();

        // Setelah dialog cetak ditutup, kembali ke halaman sebelumnya
        setTimeout(() => {
            window.close();
        }, 500); // Tambahkan sedikit jeda untuk memastikan dialog selesai ditutup
    }
</script>

<head>
    <meta charset="UTF-8">
    <title>Buku Induk Siswa <?= $r['nama']; ?></title>

    <style>
        /* ================= GLOBAL ================= */
        body {
            font-family: "Times New Roman", serif;
            font-size: 11px;
            margin: 20px;
        }

        h3 {
            text-align: center;
            font-size: 14px;
            margin: 0;
        }

        /* ================= TABLE ================= */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 4px;
            vertical-align: middle;
        }

        .no-border td {
            border: none;
            padding: 2px 4px;
        }

        /* ================= UTIL ================= */
        .center {
            text-align: center;
        }

        .bold {
            font-weight: bold;
        }

        /* ================= SECTION ================= */
        .section {
            font-weight: bold;
            background: #f2f2f2;
        }

        /* ================= VERTICAL ================= */
        .vertical {
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            text-align: center;
            padding: 4px 2px;
        }

        @media print {
            body {
                margin: 0;
            }
        }
    </style>
</head>

<body onload="handlePrint1()">

    <h3>DATA NILAI SISWA SMK</h3>

    <!-- ================= IDENTITAS ================= -->
    <table class="no-border">
        <tr>
            <td width="15%">Bidang Keahlian</td>
            <td width="35%">: <?= $r['kompetensi_umum']; ?></td>
            <td width="15%">Nama</td>
            <td width="35%">: <?= $r['nama']; ?></td>
        </tr>
        <tr>
            <td>Program Keahlian</td>
            <td>: <?= $r['nama_jurusan']; ?></td>
            <td>NIS / NISN</td>
            <td>: <?= $r['nipd'] . ' / ' . $r['nisn']; ?></td>
        </tr>
        <tr>
            <td>Konsentrasi</td>
            <td>: <?= $r['bidang_keahlian']; ?></td>
            <td>Tahun Ajaran</td>
            <td>: <?= $kelas_xii . ' / ' . ($kelas_xii + 1); ?></td>
        </tr>
    </table>

    <!-- ================= NILAI ================= -->


    <table>
        <tr>
            <th rowspan="2" width="4%">No</th>
            <th rowspan="2" width="26%">Mata Pelajaran</th>
            <th colspan="2">KELAS</th>
            <th colspan="2">12 (Dua Belas)</th>
            <th colspan="2">SEMESTER</th>
            <th colspan="2">1 (Ganjil)</th>


            <th colspan="2">KELAS</th>
            <th colspan="2">12 (Dua Belas)</th>
            <th colspan="2">SEMESTER</th>
            <th colspan="2">2 (Genap)</th>
        </tr>
        <tr>
            <th class="vertical" width="6%" colspan="1">KKTP</th>
            <th width="6%">Nilai</th>
            <th width="24%" colspan="6">Capaian Pembelajaran</th>
            <th class="vertical" width="6%" colspan="1">KKTP</th>
            <th width="6%">Nilai</th>
            <th width="24%" colspan="6">Capaian Pembelajaran</th>
        </tr>

        <?php

        $mapel_query = mysql_query("
    SELECT DISTINCT
        jp.kodejdwl,
        mp.kode_pelajaran,
        mp.namamatapelajaran,
        mp.id_kelompok_mata_pelajaran,
        mp.urutan,
        kmp.nama_kelompok_mata_pelajaran
    FROM rb_nilai_pengetahuan np
    INNER JOIN rb_jadwal_pelajaran jp
        ON np.kodejdwl = jp.kodejdwl
    INNER JOIN rb_mata_pelajaran mp
        ON jp.kode_pelajaran = mp.kode_pelajaran
    LEFT JOIN rb_kelompok_mata_pelajaran kmp
        ON mp.id_kelompok_mata_pelajaran = kmp.id_kelompok_mata_pelajaran
    WHERE np.nisn = '" . $r['nisn'] . "'
      AND jp.id_tahun_akademik IN ('" . $kelas_xii . "1', '" . $kelas_xii . "2')
    ORDER BY
        kmp.nama_kelompok_mata_pelajaran ASC,
        mp.urutan ASC
") or die(mysql_error());



        /* ======================================================
   2. KELOMPOKKAN MAPEL
====================================================== */
        $mapel_data = array(
            'umum' => array(
                'utama' => array(),
                'mulok' => array()
            ),
            'kejuruan' => array()
        );

        while ($mapel = mysql_fetch_array($mapel_query)) {

            $nama_kelompok = strtolower($mapel['nama_kelompok_mata_pelajaran']);
            $nama_mapel    = strtolower($mapel['namamatapelajaran']);

            if (strpos($nama_kelompok, 'kejuruan') !== false) {
                $mapel_data['kejuruan'][] = $mapel;
            } else {
                if (strpos($nama_mapel, 'jawa') !== false) {
                    $mapel_data['umum']['mulok'][] = $mapel;
                } else {
                    $mapel_data['umum']['utama'][] = $mapel;
                }
            }
        }

        /* ======================================================
   <?php
/* ======================================================
   3. AMBIL NILAI (MAP KE kodejdwl + semester)
====================================================== */
        $nilai_query = mysql_query("
    SELECT 
        a.kodejdwl,
        a.nilai_ulangan_harian,
        a.nilai_sts,
        a.nilai_sas,
        a.nilai_akhir,
        a.nilai_tertinggi,
        a.nilai_terendah,
        a.deskripsi_tertinggi,
        a.deskripsi_terendah,
        jp.id_tahun_akademik,
        jp.kktp
    FROM rb_nilai_pengetahuan a
    LEFT JOIN rb_jadwal_pelajaran jp 
        ON a.kodejdwl = jp.kodejdwl
    WHERE a.nisn = '" . $r['nisn'] . "'
      AND jp.id_tahun_akademik IN ('" . $kelas_xii . "1', '" . $kelas_xii . "2')
") or die(mysql_error());


        $nilai = array();

        while ($n = mysql_fetch_array($nilai_query)) {

            $kodejdwl = trim($n['kodejdwl']);
            $tahun    = trim($n['id_tahun_akademik']);

            $nilai[$kodejdwl][$tahun] = array(
                'nilai_akhir' => $n['nilai_akhir'],
                'kktp'        => $n['kktp'],
                'uh'          => $n['nilai_ulangan_harian'],
                'sts'         => $n['nilai_sts'],
                'sas'         => $n['nilai_sas'],
                'max'         => $n['nilai_tertinggi'],
                'min'         => $n['nilai_terendah'],
                'desk_max'    => $n['deskripsi_tertinggi'],
                'desk_min'    => $n['deskripsi_terendah']
            );
        }


        /* ======================================================
   4. CETAK TABEL
====================================================== */
        $no = 1;
        $ganjil = $kelas_xii . '1';
        $genap  = $kelas_xii . '2';




        /* ================= UMUM ================= */
        if (!empty($mapel_data['umum']['utama']) || !empty($mapel_data['umum']['mulok'])) {

            echo "<tr class='section-title'>
            <td colspan='18'>Kelompok Mata Pelajaran Umum</td>
          </tr>";

            foreach (array_merge($mapel_data['umum']['utama'], $mapel_data['umum']['mulok']) as $mapel) {

                $kodejdwl = $mapel['kodejdwl'];

                $nilai_ganjil = isset($nilai[$kodejdwl][$ganjil])
                    ? $nilai[$kodejdwl][$ganjil]
                    : array();

                $nilai_genap = isset($nilai[$kodejdwl][$genap])
                    ? $nilai[$kodejdwl][$genap]
                    : array();

                echo "
<tr>
    <td class='center'>{$no}</td>
    <td>{$mapel['namamatapelajaran']}</td>

    <td class='center'>" . ($nilai_ganjil['kktp'] ? $nilai_ganjil['kktp'] : '-') . "</td>
    <td class='center'>" . ($nilai_ganjil['nilai_akhir'] ? $nilai_ganjil['nilai_akhir'] : '-') . "</td> 

    <td colspan='6' style='padding:0;'>
        <div style='text-align:justify; border-bottom:1px solid #000;'>
            " . ($nilai_ganjil['desk_max'] ? $nilai_ganjil['desk_max'] : '-') . "
        </div>
        <div style='text-align:justify;'>
            " . ($nilai_ganjil['desk_min'] ? $nilai_ganjil['desk_min'] : '-') . "
        </div>
    </td>

    <td class='center'>" . ($nilai_genap['kktp'] ? $nilai_genap['kktp'] : '-') . "</td>
    <td class='center'>" . ($nilai_genap['nilai_akhir'] ? $nilai_genap['nilai_akhir'] : '-') . "</td>

    <td colspan='6' style='padding:0;'>
        <div style='text-align:justify; border-bottom:1px solid #000;'>
            " . ($nilai_genap['desk_max'] ? $nilai_genap['desk_max'] : '-') . "
        </div>
        <div style='text-align:justify;'>
            " . ($nilai_genap['desk_min'] ? $nilai_genap['desk_min'] : '-') . "
        </div>
    </td>
</tr>";

                $no++;
            }
        }

        /* ================= KEJURUAN ================= */
        if (!empty($mapel_data['kejuruan'])) {

            echo "<tr class='section-title'>
            <td colspan='18'>Kelompok Mata Pelajaran Kejuruan</td>
          </tr>";

            foreach ($mapel_data['kejuruan'] as $mapel) {

                $kodejdwl = $mapel['kodejdwl'];

                $nilai_ganjil = isset($nilai[$kodejdwl][$ganjil])
                    ? $nilai[$kodejdwl][$ganjil]
                    : array();

                $nilai_genap = isset($nilai[$kodejdwl][$genap])
                    ? $nilai[$kodejdwl][$genap]
                    : array();

                echo "
        <tr>
            <td class='center'>{$no}</td>
            <td>{$mapel['namamatapelajaran']}</td>

            <td class='center'>{$nilai_ganjil['kktp']}</td>
            <td class='center'>{$nilai_ganjil['nilai_akhir']}</td>

                     <td colspan='6' style='padding:0;'>
    <div style='text-align:justify; border-bottom:1px solid #000; overflow:hidden; white-space:normal; word-break:break-word;'>{$nilai_ganjil['desk_max']}</div>
    <div style='text-align:justify; overflow:hidden; white-space:normal; word-break:break-word;'>{$nilai_ganjil['desk_min']}</div>
</td>

            <td class='center'>{$nilai_genap['kktp']}</td>
            <td class='center'>{$nilai_genap['nilai_akhir']}</td>
            <td colspan='6' style='padding:0;'>
            <div style='text-align:justify; border-bottom:1px solid #000; overflow:hidden; white-space:normal; word-break:break-word;'>{$nilai_genap['desk_max']}</div>
            <div style='text-align:justify; overflow:hidden; white-space:normal; word-break:break-word;'>{$nilai_genap['desk_min']}</div>
            </td>
        </tr>";
                $no++;
            }
        }
        ?>



        <!-- ================= EKSTRAKURIKULER + KEPUTUSAN ================= -->
        <table>
            <tr>

                <!-- ===== KIRI ===== -->
                <td width="66.2%" style="border-top:none;" valign="top">
                    <table>

                        <?php
                        $nilai_eksul_q = mysql_query("
    SELECT * 
    FROM rb_nilai_extrakulikuler 
    WHERE id_tahun_akademik IN ('" . $kelas_xii . "1', '" . $kelas_xii . "2') 
      AND nisn = '$r[nisn]'
") or die(mysql_error());

                        $nilai_eksul = array();
                        while ($row = mysql_fetch_array($nilai_eksul_q)) {
                            // Kelompokkan berdasarkan ganjil/genap
                            $semester = ($row['id_tahun_akademik'] == $kelas_xii . '1') ? 'ganjil' : 'genap';
                            $nilai_eksul[$semester][] = $row;
                        }
                        ?>

                        <!-- <tr>
                        <td colspan="4" class="section">EKSTRAKURIKULER</td>
                    </tr> -->

                        <tr>
                            <th width="8%">No</th>
                            <th>Ekstrakurikuler</th>
                            <th width="18%">Semester 1</th>
                            <th width="18%">Semester 2</th>
                        </tr>
                        <?php
                        // Tampilkan maksimal 6 baris ekstrakurikuler
                        for ($i = 0; $i < 6; $i++) {
                            $eks_ganjil = isset($nilai_eksul['ganjil'][$i]) ? $nilai_eksul['ganjil'][$i] : null;
                            $eks_genap  = isset($nilai_eksul['genap'][$i])  ? $nilai_eksul['genap'][$i]  : null;
                        ?>
                            <tr>
                                <td class="center"><?= $i + 1 ?></td>
                                <td>
                                    <?= $eks_ganjil ? $eks_ganjil['kegiatan'] : ($eks_genap ? $eks_genap['kegiatan'] : '') ?>
                                </td>
                                <td class="center">
                                    <?= $eks_ganjil ? $eks_ganjil['deskripsi'] : '' ?>
                                </td>
                                <td class="center">
                                    <?= $eks_genap ? $eks_genap['deskripsi'] : '' ?>
                                </td>
                            </tr>
                        <?php } ?>


                        <tr>
                            <td colspan="4" class="section">KETIDAKHADIRAN</td>
                        </tr>

                        <?php
                        // Ambil data absensi per-semester
                        $absensi_q = mysql_query("
                            SELECT 
                                id_tahun_akademik,
                                kode_kehadiran,
                                COUNT(*) AS jml
                            FROM rb_absensi_siswa 
                            WHERE id_tahun_akademik IN ('" . $kelas_xii . "1', '" . $kelas_xii . "2') 
                              AND nisn = '$r[nisn]'
                            GROUP BY id_tahun_akademik, kode_kehadiran
                        ") or die(mysql_error());

                        // Persiapan array hasil
                        $absensi = array(
                            'S' => array('ganjil' => 0, 'genap' => 0),
                            'I' => array('ganjil' => 0, 'genap' => 0),
                            'A' => array('ganjil' => 0, 'genap' => 0)
                        );

                        // Loop hasil query
                        while ($row = mysql_fetch_assoc($absensi_q)) {
                            $semester = ($row['id_tahun_akademik'] == $kelas_xii . '1') ? 'ganjil' : 'genap';
                            if (isset($absensi[$row['kode_kehadiran']])) {
                                $absensi[$row['kode_kehadiran']][$semester] = $row['jml'];
                            }
                        }
                        ?>
                        <tr>
                            <th>No</th>
                            <th>Alasan Ketidakhadiran</th>
                            <th>Semester 1</th>
                            <th>Semester 2</th>
                        </tr>
                        <tr>
                            <td class="center">1</td>
                            <td>Sakit</td>
                            <td class="center"><?= $absensi['S']['ganjil'] ?> Hari</td>
                            <td class="center"><?= $absensi['S']['genap'] ?> Hari</td>
                        </tr>
                        <tr>
                            <td class="center">2</td>
                            <td>Izin</td>
                            <td class="center"><?= $absensi['I']['ganjil'] ?> Hari</td>
                            <td class="center"><?= $absensi['I']['genap'] ?> Hari</td>
                        </tr>
                        <tr>
                            <td class="center">3</td>
                            <td>Tanpa Keterangan</td>
                            <td class="center"><?= $absensi['A']['ganjil'] ?> Hari</td>
                            <td class="center"><?= $absensi['A']['genap'] ?> Hari</td>
                        </tr>

                    </table>
                </td>
                <!-- ===== KANAN ===== -->
                <td width="35%" valign="top" style="padding-left:10px;border-top:none;">
                    <table>
                        <?php
                        $kepsek = mysql_fetch_array(mysql_query("SELECT * FROM rb_users where level!='superuser' AND jabatan='Kepala Sekolah' ORDER BY id_user DESC"));

                        ?>
                        <tr>
                            <td style="padding:8px; border:none;">

                                <b>KEPUTUSAN :</b><br><br>
                                Berdasarkan hasil yang dicapai pada Semester 1 dan Semester 2,
                                peserta didik ditetapkan :
                                <br><br>

                                <b>NAIK / TINGGAL</b> ( .......... )
                                <br><br><br>

                                Brebes, .................... 20....
                                <br><br><br>

                                <div class="center">
                                    Kepala Sekolah SMK<br><br><br><br>
                                    <b><?= $kepsek['nama_lengkap'] ?></b><br>
                                    NIP. .....................................
                                </div>

                            </td>
                        </tr>
                    </table>
                </td>

            </tr>
        </table>

</body>

</html>