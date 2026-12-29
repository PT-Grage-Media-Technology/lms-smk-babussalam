<?php
date_default_timezone_set('Asia/Jakarta');
include "../../config/koneksi.php";

if (!function_exists('tgl_indo_transkrip')) {
    function tgl_indo_transkrip($tanggal)
    {
        if (empty($tanggal) || $tanggal == '0000-00-00')
            return '-';
        $bulan = array(
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        );
        $p = explode('-', substr($tanggal, 0, 10));
        if (count($p) < 3) return $tanggal;
        return intval($p[2]) . ' ' . $bulan[intval($p[1])] . ' ' . intval($p[0]);
    }
}

if (!function_exists('fmt_nilai_koma')) {
    function fmt_nilai_koma($val)
    {
        return number_format(floatval($val), 2, ',', '.');
    }
}

if (!function_exists('romawi_jurusan')) {
    function romawi_jurusan($n)
    {
        $map = array(1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X');
        return isset($map[$n]) ? $map[$n] : $n;
    }
}

$id_raw = isset($_GET['id']) ? trim($_GET['id']) : '';
$angkatan_raw = isset($_GET['angkatan']) ? trim($_GET['angkatan']) : '';

if ($id_raw === '' || $angkatan_raw === '') {
    echo "<p style='color:red;'>Parameter <b>id</b> (kode kelas) dan <b>angkatan</b> wajib diisi.</p>";
    exit;
}

$id = mysql_real_escape_string($id_raw);
$angkatan = mysql_real_escape_string($angkatan_raw);

$iden = mysql_fetch_assoc(mysql_query("SELECT * FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1"));
$kepsek = mysql_fetch_array(mysql_query("SELECT * FROM rb_users WHERE level!='superuser' AND jabatan='Kepala Sekolah' ORDER BY id_user DESC LIMIT 1"));
$kurikulum_aktif = mysql_fetch_array(mysql_query("SELECT * FROM rb_kurikulum WHERE status_kurikulum='Ya' ORDER BY kode_kurikulum DESC LIMIT 1"));
$nama_kurikulum = (!empty($kurikulum_aktif['nama_kurikulum'])) ? $kurikulum_aktif['nama_kurikulum'] : 'Kurikulum Merdeka';

$jurusan_list = array();
$q_jur = mysql_query("SELECT nama_jurusan FROM rb_jurusan ORDER BY kode_jurusan ASC");
if ($q_jur) {
    while ($rj = mysql_fetch_assoc($q_jur)) {
        if (!empty($rj['nama_jurusan'])) $jurusan_list[] = $rj['nama_jurusan'];
    }
}

$siswa_q = mysql_query("SELECT * FROM rb_siswa WHERE kode_kelas='$id' AND angkatan='$angkatan' ORDER BY nama ASC") or die(mysql_error());
if (mysql_num_rows($siswa_q) == 0) {
    echo "<p>Tidak ditemukan siswa untuk kelas <b>" . htmlspecialchars($id_raw) . "</b> dan angkatan <b>" . htmlspecialchars($angkatan_raw) . "</b>.</p>";
    exit;
}

function render_transkrip_for($iden, $nisn, $kepsek, $nama_kurikulum, $jurusan_list)
{
    $id_safe = mysql_real_escape_string($nisn);
    $siswa = mysql_fetch_assoc(mysql_query("
        SELECT s.*, j.nama_jurusan, j.bidang_keahlian
        FROM rb_siswa s
        LEFT JOIN rb_jurusan j ON s.kode_jurusan = j.kode_jurusan
        WHERE s.nisn = '$id_safe' LIMIT 1
    "));

    if (!$siswa) {
        echo "<p>Data siswa tidak ditemukan.</p>";
        return;
    }

    mysql_query("SET SESSION sql_mode = (SELECT REPLACE(@@sql_mode, 'ONLY_FULL_GROUP_BY', ''))");
    $q = mysql_query("
        SELECT
            mp.kode_pelajaran, mp.namamatapelajaran,
            km.nama_kelompok_mata_pelajaran, km.jenis_kelompok_mata_pelajaran,
            ROUND(AVG(np.nilai_akhir), 2) AS nilai_rata
        FROM rb_nilai_pengetahuan np
        JOIN rb_jadwal_pelajaran jp ON np.kodejdwl = jp.kodejdwl
        JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
        JOIN rb_kelompok_mata_pelajaran km ON mp.id_kelompok_mata_pelajaran = km.id_kelompok_mata_pelajaran
        WHERE np.nisn = '$id_safe'
        GROUP BY mp.kode_pelajaran
        ORDER BY km.nama_kelompok_mata_pelajaran ASC, mp.namamatapelajaran ASC
    ") or die(mysql_error());

    $umum = array();
    $kejuruan = array();
    $muatan_lokal = array();
    $pilihan = array();

    while ($r = mysql_fetch_assoc($q)) {
        $kel = strtolower(trim($r['nama_kelompok_mata_pelajaran']));
        if (strpos($kel, 'pilihan') !== false || strpos($kel, 'pilih') !== false) {
            $pilihan[] = $r;
        } elseif (strpos($kel, 'kejuruan') !== false) {
            $kejuruan[] = $r;
        } elseif (strpos($kel, 'muatan') !== false) {
            $muatan_lokal[] = $r;
        } else {
            $umum[] = $r;
        }
    }

    $pilihan_avg = null;
    if (!empty($pilihan)) {
        $sum_p = 0; $cnt_p = 0;
        foreach ($pilihan as $p) { $sum_p += floatval($p['nilai_rata']); $cnt_p++; }
        if ($cnt_p > 0) $pilihan_avg = round($sum_p / $cnt_p, 2);
    }

    $q_pkl = mysql_query("SELECT AVG(nilai) as rata_pkl FROM raport_pkl WHERE nisn = '$id_safe'");
    $rata_pkl = 0;
    if ($q_pkl && mysql_num_rows($q_pkl) > 0) {
        $r_pkl = mysql_fetch_assoc($q_pkl);
        if (!empty($r_pkl['rata_pkl'])) $rata_pkl = floatval($r_pkl['rata_pkl']);
    }

    $no_ijazah = !empty($siswa['no_ijazah']) ? $siswa['no_ijazah'] : (!empty($siswa['nomor_ijazah']) ? $siswa['nomor_ijazah'] : '-');
    $tgl_lulus = !empty($siswa['tanggal_kelulusan']) ? tgl_indo_transkrip($siswa['tanggal_kelulusan']) : (!empty($siswa['tgl_lulus']) ? tgl_indo_transkrip($siswa['tgl_lulus']) : '-');
    $program_keahlian = !empty($siswa['nama_jurusan']) ? $siswa['nama_jurusan'] : '-';
    $konsentrasi_keahlian = !empty($siswa['bidang_keahlian']) ? $siswa['bidang_keahlian'] : '-';
    $nama_kepsek = !empty($kepsek['nama_lengkap']) ? $kepsek['nama_lengkap'] : '';
    $nama_sekolah = !empty($iden['nama_sekolah']) ? $iden['nama_sekolah'] : 'SMK Babussalam Panguragan';
    $logo_src = !empty($iden['logo']) ? '../../images/logo/' . $iden['logo'] : '../../files/logo.png';
    $kab_kota = !empty($iden['kabupaten_kota']) ? $iden['kabupaten_kota'] : 'Cirebon';
    if (stripos($kab_kota, 'kabupaten') === false && stripos($kab_kota, 'kota') === false) {
        $kab_kota = 'Kabupaten ' . $kab_kota;
    }
    $website_clean = preg_replace('#^https?://#i', '', rtrim(isset($iden['website']) ? $iden['website'] : '', '/'));
    ?>
    <div class="sheet">
        <div class="kop-wrap">
            <img src="<?php echo htmlspecialchars($logo_src); ?>" alt="Logo Sekolah" class="kop-logo">
            <div class="kop-text">
                <p class="kop-yayasan">YAYASAN BABUS SALAM PANGURAGAN</p>
                <p class="kop-sekolah"><?php echo htmlspecialchars(strtoupper($nama_sekolah)); ?></p>
                <p class="kop-alamat">
                    <?php echo htmlspecialchars($iden['alamat_sekolah']); ?>
                    Telp. <?php echo htmlspecialchars($iden['no_telpon']); ?>
                    <?php echo htmlspecialchars($iden['kecamatan']); ?> &ndash; <?php echo htmlspecialchars($iden['kabupaten_kota']); ?> <?php echo htmlspecialchars($iden['kode_pos']); ?>
                </p>
                <p class="kop-alamat">
                    Email : <?php echo htmlspecialchars($iden['email']); ?> &nbsp; Website. <?php echo htmlspecialchars($website_clean); ?>
                </p>
                <p class="kop-meta">
                    NPSN : <?php echo htmlspecialchars($iden['npsn']); ?> &nbsp;&nbsp;&nbsp;&nbsp; NSS : <?php echo htmlspecialchars($iden['nss']); ?>
                </p>
            </div>
        </div>

        <?php if (!empty($jurusan_list)) {
            $j_count = count($jurusan_list);
            $half = (int)ceil($j_count / 2);
            echo "<table class='jurusan-box'>";
            for ($i = 0; $i < $half; $i++) {
                $left = "&#10146; &nbsp;" . romawi_jurusan($i + 1) . ". &nbsp;" . htmlspecialchars($jurusan_list[$i]);
                $right_idx = $i + $half;
                $right = isset($jurusan_list[$right_idx])
                    ? "&#10146; &nbsp;" . romawi_jurusan($right_idx + 1) . ". &nbsp;" . htmlspecialchars($jurusan_list[$right_idx])
                    : "&nbsp;";
                echo "<tr><td>{$left}</td><td>{$right}</td></tr>";
            }
            echo "</table>";
        } ?>

        <div class="title-block">
            <h1>TRANSKRIP NILAI</h1>
            <p>Nomor : <?php echo htmlspecialchars($iden['nomor_cetak']); ?></p>
        </div>

        <table class="identitas-table">
            <tr><td class="lbl">Satuan Pendidikan</td><td class="sep">:</td><td><?php echo htmlspecialchars($nama_sekolah); ?></td></tr>
            <tr><td class="lbl">Nomor Pokok Sekolah Nasional</td><td class="sep">:</td><td><?php echo htmlspecialchars($iden['npsn']); ?></td></tr>
            <tr><td class="lbl">Nama Lengkap</td><td class="sep">:</td><td><?php echo htmlspecialchars($siswa['nama']); ?></td></tr>
            <tr><td class="lbl">Tempat, Tanggal Lahir</td><td class="sep">:</td><td><?php echo htmlspecialchars($siswa['tempat_lahir']); ?>, <?php echo tgl_indo_transkrip($siswa['tanggal_lahir']); ?></td></tr>
            <tr><td class="lbl">Nomor Induk Siswa Nasional</td><td class="sep">:</td><td><?php echo htmlspecialchars($siswa['nisn']); ?></td></tr>
            <tr><td class="lbl">Nomor Ijazah</td><td class="sep">:</td><td><?php echo htmlspecialchars($no_ijazah); ?></td></tr>
            <tr><td class="lbl">Tanggal Kelulusan</td><td class="sep">:</td><td><?php echo htmlspecialchars($tgl_lulus); ?></td></tr>
            <tr><td class="lbl">Kurikulum</td><td class="sep">:</td><td><?php echo htmlspecialchars($nama_kurikulum); ?></td></tr>
            <tr><td class="lbl">Program Keahlian</td><td class="sep">:</td><td><?php echo htmlspecialchars($program_keahlian); ?></td></tr>
            <tr><td class="lbl">Konsentrasi Keahlian</td><td class="sep">:</td><td><?php echo htmlspecialchars($konsentrasi_keahlian); ?></td></tr>
        </table>

        <table class="nilai-table">
            <thead>
                <tr>
                    <th style="width:42px;">NO</th>
                    <th>MATA PELAJARAN</th>
                    <th style="width:135px;">NILAI AKHIR</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                $sum_total = 0.0;
                $count_total = 0;

                if (!empty($umum)) {
                    echo "<tr class='group-row'><td colspan='3'>Mata Pelajaran Umum</td></tr>";
                    foreach ($umum as $row) {
                        $nilai = floatval($row['nilai_rata']);
                        echo "<tr><td class='no'>{$no}.</td><td>" . htmlspecialchars($row['namamatapelajaran']) . "</td><td class='nilai'>" . fmt_nilai_koma($nilai) . "</td></tr>";
                        $sum_total += $nilai; $count_total++; $no++;
                    }
                }

                echo "<tr class='group-row'><td colspan='3'>Mata Pelajaran Kejuruan</td></tr>";
                foreach ($kejuruan as $kj) {
                    $nilai_kj = floatval($kj['nilai_rata']);
                    echo "<tr><td class='no'>{$no}.</td><td>" . htmlspecialchars($kj['namamatapelajaran']) . "</td><td class='nilai'>" . fmt_nilai_koma($nilai_kj) . "</td></tr>";
                    $sum_total += $nilai_kj; $count_total++; $no++;
                }

                echo "<tr><td class='no'>{$no}.</td><td>Praktik Kerja Lapangan</td><td class='nilai'>" . fmt_nilai_koma($rata_pkl) . "</td></tr>";
                $sum_total += $rata_pkl; $count_total++; $no++;

                if ($pilihan_avg !== null) {
                    echo "<tr><td class='no'>{$no}.</td><td>Mata Pelajaran Pilihan</td><td class='nilai'>" . fmt_nilai_koma($pilihan_avg) . "</td></tr>";
                    $sum_total += floatval($pilihan_avg); $count_total++; $no++;
                }

                if (!empty($muatan_lokal)) {
                    echo "<tr class='group-row'><td colspan='3'>Muatan Lokal</td></tr>";
                    foreach ($muatan_lokal as $ml) {
                        $nilai_ml = floatval($ml['nilai_rata']);
                        echo "<tr><td class='no'>{$no}.</td><td>" . htmlspecialchars($ml['namamatapelajaran']) . "</td><td class='nilai'>" . fmt_nilai_koma($nilai_ml) . "</td></tr>";
                        $sum_total += $nilai_ml; $count_total++; $no++;
                    }
                }

                $avg_total = $count_total > 0 ? ($sum_total / $count_total) : 0;
                ?>
                <tr class="avg-row">
                    <td colspan="2">Rata-rata</td>
                    <td><?php echo fmt_nilai_koma($avg_total); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="footer-ttd">
            <div class="foto-box">Foto</div>
            <div class="ttd-box">
                <div><?php echo htmlspecialchars($kab_kota); ?>, <?php echo tgl_indo_transkrip(date('Y-m-d')); ?></div>
                <div>Kepala <?php echo htmlspecialchars($nama_sekolah); ?></div>
                <div class="ttd-space"></div>
                <p class="ttd-name"><?php echo htmlspecialchars($nama_kepsek); ?></p>
            </div>
        </div>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Transkrip Kelas <?php echo htmlspecialchars($id_raw . ' - ' . $angkatan_raw); ?></title>
    <style>
        @page { size: A4 portrait; margin: 12mm 16mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; background: #fff; color: #000; margin: 0; padding: 10px 18px; font-size: 11.5px; }
        .sheet { max-width: 190mm; margin: 0 auto; background: #fff; page-break-after: always; }
        .sheet:last-child { page-break-after: auto; }
        .kop-wrap { display: flex; align-items: center; justify-content: flex-start; gap: 14px; padding-bottom: 6px; font-family: 'Times New Roman', Times, serif; }
        .kop-logo { width: 82px; height: auto; flex-shrink: 0; }
        .kop-text { flex: 1; text-align: center; line-height: 1.25; padding-right: 45px; }
        .kop-yayasan { font-size: 17px; font-weight: bold; margin: 0; letter-spacing: 0.3px; }
        .kop-sekolah { font-size: 16px; font-weight: bold; margin: 1px 0 2px; }
        .kop-alamat { font-size: 11px; font-style: italic; margin: 1px 0; }
        .kop-meta { font-size: 11px; font-weight: bold; margin: 1px 0; }
        .jurusan-box { width: 100%; border-collapse: collapse; margin-top: 2px; margin-bottom: 18px; font-family: 'Times New Roman', Times, serif; font-size: 11px; }
        .jurusan-box td { border: 1px solid #000; padding: 2px 10px; width: 50%; vertical-align: middle; }
        .title-block { text-align: center; margin-bottom: 16px; }
        .title-block h1 { font-size: 15px; font-weight: bold; margin: 0 0 3px; letter-spacing: 0.4px; }
        .title-block p { font-size: 12px; margin: 0; }
        .identitas-table { width: 92%; margin: 0 auto 14px; border-collapse: collapse; font-size: 11.5px; line-height: 1.38; }
        .identitas-table td { padding: 1px 2px; vertical-align: top; }
        .identitas-table td.lbl { width: 215px; }
        .identitas-table td.sep { width: 12px; text-align: center; }
        .nilai-table { width: 100%; border-collapse: collapse; font-size: 11.5px; margin-bottom: 22px; }
        .nilai-table th, .nilai-table td { border: 1px solid #000; padding: 3px 7px; vertical-align: middle; }
        .nilai-table th { text-align: center; font-weight: bold; padding: 4px 6px; }
        .nilai-table td.no { width: 42px; text-align: center; }
        .nilai-table td.nilai { width: 135px; text-align: center; }
        .nilai-table tr.group-row td { font-weight: bold; background: #fff; padding: 3px 7px; }
        .nilai-table tr.avg-row td { font-weight: bold; text-align: center; padding: 4px 7px; }
        .footer-ttd { display: flex; justify-content: flex-end; align-items: flex-start; gap: 28px; margin-top: 26px; font-size: 11.5px; }
        .foto-box { width: 30mm; height: 40mm; border: 1px solid #000; display: flex; align-items: center; justify-content: center; font-size: 11px; margin-top: 10px; }
        .ttd-box { width: 245px; line-height: 1.4; }
        .ttd-space { height: 62px; }
        .ttd-name { font-weight: bold; text-decoration: underline; margin: 0; }
        .no-print { margin-bottom: 12px; }
        @media print { body { padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:6px 14px; cursor:pointer;">Print Semua</button>
        <span style="margin-left:12px;">Cetak Transkrip Kelas <b><?php echo htmlspecialchars($id_raw); ?></b> &mdash; Angkatan <b><?php echo htmlspecialchars($angkatan_raw); ?></b></span>
    </div>
    <?php
    while ($s = mysql_fetch_assoc($siswa_q)) {
        render_transkrip_for($iden, $s['nisn'], $kepsek, $nama_kurikulum, $jurusan_list);
    }
    ?>
    <script>
        window.print();
    </script>
</body>
</html>
