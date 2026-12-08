<?php
date_default_timezone_set('Asia/Jakarta');
include "../../config/koneksi.php";

// === Helper tanggal Indonesia ===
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

// === Parameter ===
$id_raw = isset($_GET['id']) ? trim($_GET['id']) : '';
$angkatan_raw = isset($_GET['angkatan']) ? trim($_GET['angkatan']) : '';

if ($id_raw === '' || $angkatan_raw === '') {
    echo "<p style='color:red;'>Parameter <b>id</b> (kode kelas) dan <b>angkatan</b> wajib diisi.</p>";
    exit;
}

$id = mysql_real_escape_string($id_raw);
$angkatan = mysql_real_escape_string($angkatan_raw);

// === Identitas sekolah ===
$iden = mysql_fetch_assoc(mysql_query("SELECT * FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1"));
$kepsek = mysql_fetch_array(mysql_query("SELECT * FROM rb_users 
    WHERE level!='superuser' 
      AND jabatan='Kepala Sekolah' 
    ORDER BY id_user DESC 
    LIMIT 1
"));



// === Data siswa ===
$siswa_q = mysql_query("SELECT * FROM rb_siswa WHERE kode_kelas='$id' AND angkatan='$angkatan' ORDER BY nama ASC") or die(mysql_error());
if (mysql_num_rows($siswa_q) == 0) {
    echo "<p>Tidak ditemukan siswa untuk kelas <b>$id</b> dan angkatan <b>$angkatan</b>.</p>";
    exit;
}

// === Fungsi render per siswa ===
// === Fungsi render per siswa ===
function render_transkrip_for($iden, $nisn, $kepsek)
{
    $id_safe = mysql_real_escape_string($nisn);

    $siswa = mysql_fetch_assoc(mysql_query("
        SELECT s.*, j.nama_jurusan, j.bidang_keahlian
        FROM rb_siswa s 
        LEFT JOIN rb_jurusan j ON s.kode_jurusan=j.kode_jurusan
        WHERE s.nisn='$id_safe' LIMIT 1
    "));

    if (!$siswa)
        return "<p>Data siswa tidak ditemukan.</p>";

    mysql_query("SET SESSION sql_mode = (SELECT REPLACE(@@sql_mode, 'ONLY_FULL_GROUP_BY', ''))");
    $q = mysql_query("
        SELECT 
            mp.kode_pelajaran, mp.namamatapelajaran,
            km.nama_kelompok_mata_pelajaran, km.jenis_kelompok_mata_pelajaran,
            ROUND(AVG(np.nilai_akhir),2) AS nilai_rata
        FROM rb_nilai_pengetahuan np
        JOIN rb_jadwal_pelajaran jp ON np.kodejdwl=jp.kodejdwl
        JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran=mp.kode_pelajaran
        JOIN rb_kelompok_mata_pelajaran km ON mp.id_kelompok_mata_pelajaran=km.id_kelompok_mata_pelajaran
        JOIN rb_siswa s ON np.nisn=s.nisn
        WHERE s.nisn='$id_safe'
        GROUP BY mp.kode_pelajaran
        ORDER BY km.nama_kelompok_mata_pelajaran ASC, mp.namamatapelajaran ASC
    ") or die(mysql_error());

    // --- Kelompokkan mapel ---
    $umum = [];
    $muatan = [];
    $kejuruan = [];
    $pilihan = [];

    while ($r = mysql_fetch_assoc($q)) {
        $kel = strtolower(trim($r['nama_kelompok_mata_pelajaran']));
        if (strpos($kel, 'pilihan') !== false) {
            $pilihan[] = $r;
        } elseif (strpos($kel, 'kejuruan') !== false) {
            $kejuruan[] = $r;
        } elseif (strpos($kel, 'muatan') !== false) {
            $muatan[] = $r;
        } else {
            $umum[] = $r;
        }
    }

    // --- Hitung rata-rata pilihan ---
    $pilihan_avg = null;
    if (!empty($pilihan)) {
        $sum = 0;
        $cnt = 0;
        foreach ($pilihan as $p) {
            $sum += floatval($p['nilai_rata']);
            $cnt++;
        }
        if ($cnt > 0)
            $pilihan_avg = round($sum / $cnt, 2);
    }

    // variabel total untuk seluruh nilai
    $sum_total = 0.0;
    $count_total = 0;

    // === MULAI HTML ===
    echo "
    <div style='max-width:210mm;margin:0 auto;background:white;padding:15px;'>
        <div style='text-align:center;border-bottom:2px solid black;padding-bottom:10px;margin-bottom:15px;'>
            <div style='display:flex;align-items:center;justify-content:center;gap:18px;'>
                <img src='../../images/logo/{$iden['logo']}' style='width:75px;height:auto;'>
                <div>
                    <h2 style='margin:2px 0;font-size:17px;font-weight:bold;'>YAYASAN BABUS SALAM PANGURAGAN</h2>
                    <h3 style='margin:2px 0;font-size:15px;font-weight:bold;'>" . strtoupper($iden['nama_sekolah']) . "</h3>
                    <p style='margin:1px 0;font-size:11px;'>{$iden['alamat_sekolah']} Telp. {$iden['no_telpon']} {$iden['kecamatan']} – {$iden['kabupaten_kota']} {$iden['kode_pos']}</p>
                    <p style='margin:1px 0;font-size:11px;'>Email: {$iden['email']} | Website: {$iden['website']}</p>
                    <p style='margin:1px 0;font-size:11px;'>NPSN: {$iden['npsn']} | NSS: {$iden['nss']}</p>
                </div>
            </div>
        </div>

        <div style='text-align:center;margin:18px 0;'>
            <h1 style='font-size:17px;font-weight:bold;text-decoration:underline;'>TRANSKRIP NILAI</h1>
            <p style='font-size:12px;'>Nomor {$iden['nomor_cetak']}</p>
        </div>

        <table style='width:100%;font-size:12px;margin-bottom:18px;'>
            <tr><td style='width:200px;'>Satuan Pendidikan</td><td>:</td><td>{$iden['nama_sekolah']}</td></tr>
            <tr><td>NPSN</td><td>:</td><td>{$iden['npsn']}</td></tr>
            <tr><td>Nama Lengkap</td><td>:</td><td>{$siswa['nama']}</td></tr>
            <tr><td>Tempat, Tanggal Lahir</td><td>:</td><td>{$siswa['tempat_lahir']}, " . tgl_indo($siswa['tanggal_lahir']) . "</td></tr>
            <tr><td>NISN</td><td>:</td><td>{$siswa['nisn']}</td></tr>
            <tr><td>Program Keahlian</td><td>:</td><td>{$siswa['nama_jurusan']}</td></tr>
            <tr><td>Konsentrasi Keahlian</td><td>:</td><td>{$siswa['bidang_keahlian']}</td></tr>
        </table>

        <table style='width:100%;border-collapse:collapse;font-size:14px;'>
            <tr>
                <th style='border:1px solid black;text-align:center;'>NO</th>
                <th style='border:1px solid black;text-align:center;'>MATA PELAJARAN</th>
                <th style='border:1px solid black;text-align:center;'>NILAI</th>
            </tr>";

    // === KELOMPOK UMUM ===
    $no = 1;
    $current_kelompok = '';
    foreach ($umum as $row) {
        if ($current_kelompok != $row['nama_kelompok_mata_pelajaran']) {
            echo "<tr><td colspan='3' style='border:1px solid black;background:#eee;font-weight:bold;text-align:left;'>{$row['jenis_kelompok_mata_pelajaran']}. {$row['nama_kelompok_mata_pelajaran']}</td></tr>";
            $current_kelompok = $row['nama_kelompok_mata_pelajaran'];
        }
        $nilai = floatval($row['nilai_rata']);
        echo "<tr>
                <td style='border:1px solid black;text-align:center;'>$no</td>
                <td style='border:1px solid black;'>{$row['namamatapelajaran']}</td>
                <td style='border:1px solid black;text-align:center;'>{$row['nilai_rata']}</td>
              </tr>";
        $sum_total += $nilai;
        $count_total++;
        $no++;
    }

    // === MUATAN LOKAL (sub dari umum, seperti contoh kamu) ===
    if (!empty($muatan)) {
        echo "<tr>
            <td colspan='3' style='border:1px solid black;font-weight:bold;background:#f5f5f5;text-align:left;padding:6px;'>Muatan Lokal</td>
        </tr>";

        $sub = 'a';
        foreach ($muatan as $ml) {
            $nilai_ml = floatval($ml['nilai_rata']);
            echo "<tr>
                <td style='border:1px solid black;text-align:center;'>&nbsp;</td>
                <td style='border:1px solid black;padding-left:25px;'>{$sub}. {$ml['namamatapelajaran']}</td>
                <td style='border:1px solid black;text-align:center;'>{$ml['nilai_rata']}</td>
            </tr>";
            $sum_total += $nilai_ml;
            $count_total++;
            $sub++;
        }
    }

    // === KELOMPOK KEJURUAN (termasuk mapel pilihan dirata-rata) ===
    // === KELOMPOK KEJURUAN (termasuk PKL dan mapel pilihan) ===
    if (!empty($kejuruan) || $pilihan_avg !== null) {
        echo "<tr><td colspan='3' style='border:1px solid black;background:#eee;font-weight:bold;text-align:left;'>B. Kelompok Kejuruan</td></tr>";

        // --- tampilkan semua mapel kejuruan ---
        foreach ($kejuruan as $kj) {
            $nilai_kj = floatval($kj['nilai_rata']);
            echo "<tr>
                <td style='border:1px solid black;text-align:center;'>$no</td>
                <td style='border:1px solid black;'>{$kj['namamatapelajaran']}</td>
                <td style='border:1px solid black;text-align:center;'>{$kj['nilai_rata']}</td>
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

        // --- Mata Pelajaran Pilihan (setelah PKL) ---
        if ($pilihan_avg !== null) {
            echo "<tr>
                <td style='border:1px solid black;text-align:center;'>$no</td>
                <td style='border:1px solid black;text-align:left;'><b>Mata Pelajaran Pilihan</b></td>
                <td style='border:1px solid black;text-align:center;'><b>" . number_format($pilihan_avg, 2) . "</b></td>
              </tr>";
            $sum_total += $pilihan_avg;
            $count_total++;
            $no++;
        }
    }

    // === JUMLAH & RATA-RATA (akhir tabel) ===
    $avg_total = $count_total > 0 ? $sum_total / $count_total : 0;
    echo "
    <tr>
        <td colspan='2' style='border:1px solid black;text-align:center;font-weight:bold;padding-right:10px;'>Jumlah</td>
        <td style='border:1px solid black;text-align:center;font-weight:bold;'>" . number_format($sum_total, 0) . "</td>
    </tr>
    <tr>
        <td colspan='2' style='border:1px solid black;text-align:center;font-weight:bold;padding-right:10px;'>Rata-rata</td>
        <td style='border:1px solid black;text-align:center;font-weight:bold;'>" . number_format($avg_total, 2) . "</td>
    </tr>
";

    echo "</table>
    <div style='display:flex;justify-content:space-between;font-size:12px;margin-top:20px;'>
        <div style='text-align:center;width:45%;'></div>
        <div style='text-align:center;width:45%;'>
    <p>Kabupaten Brebes, " . tgl_indo(date('Y-m-d')) . "</p>
    <p>Kepala Sekolah</p>
    <div style='height:55px;'></div>
    <p style='text-decoration:underline;font-weight:bold;'>{$kepsek['nama_lengkap']}</p>
</div>

    </div>
</div>";

}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Cetak Transkrip Kelas <?php echo htmlspecialchars($id_raw . ' - ' . $angkatan_raw); ?></title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            background: white;
            color: black;
            padding: 15px;
        }

        .sheet {
            page-break-after: always;
            margin-bottom: 20px;
        }

        @media print {
            .no-print {
                display: none;
            }

            .sheet {
                page-break-after: always;
            }
        }
    </style>
</head>

<body>
    <div class="no-print" style="margin-bottom:12px;">
        <button onclick="window.print()">Print</button>
        <span style="margin-left:12px;">Cetak Transkrip Kelas <b><?php echo htmlspecialchars($id_raw); ?></b> — Angkatan
            <b><?php echo htmlspecialchars($angkatan_raw); ?></b></span>
    </div>
    <?php
    while ($s = mysql_fetch_assoc($siswa_q)) {
        echo '<div class="sheet">';
        render_transkrip_for($iden, $s['nisn'],$kepsek);
        echo '</div>';
    }
    ?>
    <script>
        window.print();
    </script>
</body>

</html>