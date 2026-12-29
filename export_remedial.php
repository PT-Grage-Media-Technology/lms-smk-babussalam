<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
@session_start();

if (empty($_SESSION['level']) || $_SESSION['level'] === 'siswa') {
    http_response_code(403);
    die('Akses ditolak.');
}

require_once __DIR__ . '/config/koneksi.php';

$id_rem = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$q_param_quiz = isset($_GET['id_quiz']) ? (int)$_GET['id_quiz'] : 0;

if ($id_rem <= 0 && $q_param_quiz > 0) {
    $q_find_r = mysql_query("SELECT id_remedial FROM rb_remedial WHERE id_quiz_ujian='$q_param_quiz' ORDER BY id_remedial DESC LIMIT 1");
    if ($q_find_r && ($rfr = mysql_fetch_assoc($q_find_r))) {
        $id_rem = (int)$rfr['id_remedial'];
    }
}

$rh = null;
if ($id_rem > 0) {
    $q_rh = mysql_query("SELECT r.*, jp.kode_kelas, mp.namamatapelajaran, kl.nama_kelas, g.nama_guru
                         FROM rb_remedial r
                         LEFT JOIN rb_jadwal_pelajaran jp ON r.kodejdwl = jp.kodejdwl
                         LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                         LEFT JOIN rb_kelas kl ON jp.kode_kelas = kl.kode_kelas
                         LEFT JOIN rb_guru g ON r.nip_guru = g.nip
                         WHERE r.id_remedial='$id_rem' LIMIT 1");
    $rh = $q_rh ? mysql_fetch_assoc($q_rh) : null;
}

if (!$rh && $q_param_quiz > 0) {
    $q_qm = mysql_query("SELECT q.id_quiz_ujian, q.keterangan AS judul, q.kodejdwl, jp.kode_kelas, jp.kktp AS kktp_acuan,
                                mp.namamatapelajaran, kl.nama_kelas, g.nama_guru
                         FROM rb_quiz_ujian q
                         LEFT JOIN rb_jadwal_pelajaran jp ON q.kodejdwl = jp.kodejdwl
                         LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                         LEFT JOIN rb_kelas kl ON jp.kode_kelas = kl.kode_kelas
                         LEFT JOIN rb_guru g ON jp.nip = g.nip
                         WHERE q.id_quiz_ujian='$q_param_quiz' LIMIT 1");
    $rh = $q_qm ? mysql_fetch_assoc($q_qm) : null;
}

if (!$rh) {
    die('Data ujian / remedial tidak ditemukan.');
}

$kode_kelas = mysql_real_escape_string((string)$rh['kode_kelas']);
$id_quiz = !empty($rh['id_quiz_ujian']) ? (int)$rh['id_quiz_ujian'] : 0;
$kktp = ((int)$rh['kktp_acuan'] > 0) ? (int)$rh['kktp_acuan'] : 75;

$rem_map = array();
if ($id_rem > 0) {
    $q_rp = mysql_query("SELECT * FROM rb_remedial_peserta WHERE id_remedial='$id_rem'");
    if ($q_rp) {
        while ($rp = mysql_fetch_assoc($q_rp)) {
            $nk = trim(str_replace(array("\r", "\n"), '', (string)$rp['nisn']));
            $rem_map[$nk] = $rp;
        }
    }
}

$pg_map = array();
$es_map = array();
if ($id_quiz > 0) {
    $q_pg = mysql_query("SELECT nisn, nilai FROM rb_nilai_quiz WHERE id_quiz='$id_quiz'");
    if ($q_pg) {
        while ($pg = mysql_fetch_assoc($q_pg)) {
            $nk = trim(str_replace(array("\r", "\n"), '', (string)$pg['nisn']));
            $pg_map[$nk] = (float)$pg['nilai'];
        }
    }
    $q_es = mysql_query("SELECT nisn, nilai_essai FROM rb_nilai_pertanyaan_essai WHERE id_quiz_ujian='$id_quiz'");
    if ($q_es) {
        while ($es = mysql_fetch_assoc($q_es)) {
            $nk = trim(str_replace(array("\r", "\n"), '', (string)$es['nisn']));
            $es_map[$nk] = (float)$es['nilai_essai'];
        }
    }
}

$all_students = array();
$q_sw = mysql_query("SELECT nisn, nama FROM rb_siswa WHERE kode_kelas='$kode_kelas' AND status_siswa='Aktif' ORDER BY nama ASC");
if ($q_sw) {
    while ($sw = mysql_fetch_assoc($q_sw)) {
        $all_students[] = $sw;
    }
}

$list_tuntas = array();
$list_remedial = array();
$list_belum = array();

foreach ($all_students as $sw) {
    $nk = trim(str_replace(array("\r", "\n"), '', (string)$sw['nisn']));
    $nama = (string)$sw['nama'];
    $n_pg = isset($pg_map[$nk]) ? $pg_map[$nk] : null;
    $n_es = isset($es_map[$nk]) ? $es_map[$nk] : null;
    $n_akhir = null;
    if ($n_pg !== null && $n_es !== null) {
        $n_akhir = round(($n_pg + $n_es) / 2, 1);
    } elseif ($n_pg !== null) {
        $n_akhir = $n_pg;
    } elseif ($n_es !== null) {
        $n_akhir = $n_es;
    }

    $rp = isset($rem_map[$nk]) ? $rem_map[$nk] : null;
    if ($rp) {
        $st_rem = ($rp['status'] === 'selesai') ? 'sudah dinilai' : (($rp['status'] === 'dikumpulkan') ? 'sudah mengumpulkan jawaban dan menunggu penilaian' : 'belum mengerjakan tugas remedial');
        $n_awal = (float)$rp['nilai_awal'];
        $kalimat = "<b>" . htmlspecialchars($nama) . "</b> (NISN: " . htmlspecialchars($nk) . ") memperoleh nilai awal <b>" . $n_awal . "</b> dan mengikuti kegiatan remedial dengan status <b>" . $st_rem . "</b>";
        if (!empty($rp['is_applied'])) {
            if ($rp['nilai_remedial'] !== null && $rp['nilai_remedial'] !== '') {
                $kalimat .= " dengan nilai remedial <b>" . (float)$rp['nilai_remedial'] . "</b>";
            }
            $ab_b = (float)$rp['absen_sebelum'];
            $ab_a = (float)$rp['absen_sesudah'];
            $kalimat .= ". Nilai pada Tujuan Pembelajaran tersebut telah diperbarui oleh guru dari <b>" . $ab_b . "</b> menjadi <b>" . $ab_a . "</b>.";
        } else {
            $kalimat .= " (belum dikonfirmasi untuk pembaruan nilai ke SRL).";
        }
        $list_remedial[] = $kalimat;
    } elseif ($n_akhir !== null && $n_akhir >= $kktp) {
        $list_tuntas[] = "<b>" . htmlspecialchars($nama) . "</b> (NISN: " . htmlspecialchars($nk) . ") — Nilai Akhir: <b>" . $n_akhir . "</b> (Tuntas).";
    } elseif ($n_akhir !== null) {
        $list_remedial[] = "<b>" . htmlspecialchars($nama) . "</b> (NISN: " . htmlspecialchars($nk) . ") memperoleh nilai akhir <b>" . $n_akhir . "</b> (di bawah KKTP " . $kktp . ") dan perlu mengikuti kegiatan remedial.";
    } else {
        $list_belum[] = "<b>" . htmlspecialchars($nama) . "</b> (NISN: " . htmlspecialchars($nk) . ") belum mengerjakan ujian.";
    }
}

$cnt_total = count($all_students);
$cnt_tuntas = count($list_tuntas);
$cnt_remedial = count($list_remedial);
$cnt_belum = count($list_belum);
$nama_guru = !empty($rh['nama_guru']) ? $rh['nama_guru'] : '-';
$nama_mapel = !empty($rh['namamatapelajaran']) ? $rh['namamatapelajaran'] : '-';
$nama_kelas = !empty($rh['nama_kelas']) ? $rh['nama_kelas'] : '-';
$judul_lap = !empty($rh['judul']) ? $rh['judul'] : '-';
$tgl_cetak = date('d-m-Y H:i') . ' WIB';

// Tanggal titi mangsa: default dari tanggal konfirmasi & perbaikan nilai terakhir
$tgl_titi_raw = date('Y-m-d');
if ($id_rem > 0) {
    $q_ttm = @mysql_query("SELECT MAX(waktu_apply) AS w FROM rb_remedial_peserta WHERE id_remedial='$id_rem' AND is_applied=1");
    if ($q_ttm && ($rttm = mysql_fetch_assoc($q_ttm)) && !empty($rttm['w']) && $rttm['w'] !== '0000-00-00 00:00:00') {
        $tgl_titi_raw = substr($rttm['w'], 0, 10);
    }
}
$bln_indo = array(1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember');
$ttm_ts = strtotime($tgl_titi_raw);
$titi_mangsa = $ttm_ts ? (date('j', $ttm_ts) . ' ' . $bln_indo[(int)date('n', $ttm_ts)] . ' ' . date('Y', $ttm_ts)) : date('d-m-Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Laporan Ujian &amp; Remedial — <?php echo htmlspecialchars($nama_kelas); ?></title>
  <style>
    @page { size: A4 portrait; margin: 14mm 16mm; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    body { font-family: "Segoe UI", Arial, Helvetica, sans-serif; color: #1e293b; font-size: 10.5pt; line-height: 1.6; margin: 0; padding: 20px 26px; background: #fff; }
    .toolbar { display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 14px; }
    .btn { padding: 8px 16px; border: 0; border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 12px; }
    .btn-pdf { background: #dc2626; color: #fff; }
    .btn-back { background: #e2e8f0; color: #1e293b; }
    .title {
      background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
      color: #fff;
      text-align: center;
      padding: 18px 20px;
      border-radius: 10px;
      border-bottom: 4px solid #f59e0b;
      margin-bottom: 18px;
    }
    .title h1 { margin: 0; font-size: 14.5pt; letter-spacing: 0.6px; text-transform: uppercase; font-weight: 800; }
    .title p { margin: 5px 0 0; font-size: 10.5pt; color: #dbeafe; font-weight: 500; }
    p.narasi { text-align: justify; margin: 0 0 10px; color: #334155; }
    h3.sec {
      font-size: 11pt;
      font-weight: 700;
      color: #1e3a8a;
      background: #eff6ff;
      border-left: 4px solid #2563eb;
      padding: 7px 12px;
      border-radius: 0 6px 6px 0;
      margin: 16px 0 8px;
      page-break-after: avoid;
    }
    ol.items { margin: 4px 0 12px 22px; padding: 0; }
    ol.items li { margin-bottom: 5px; text-align: justify; color: #334155; }
    .empty {
      font-style: italic;
      color: #64748b;
      background: #f8fafc;
      border: 1px dashed #cbd5e1;
      border-radius: 6px;
      padding: 8px 12px;
      margin: 4px 0 12px;
    }
    .ttd {
      margin-top: 28px;
      width: 240px;
      margin-left: auto;
      text-align: center;
      padding: 12px 14px;
      border-top: 2px solid #e2e8f0;
      page-break-inside: avoid;
    }
    .ttd .space { height: 56px; }
    @media print {
      .toolbar { display: none !important; }
      body { padding: 0; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <button class="btn btn-pdf" onclick="window.print();">Cetak / Simpan sebagai PDF</button>
    <button class="btn btn-back" onclick="window.close();">Tutup</button>
  </div>

  <div class="title">
    <h1>Laporan Alur Pelaksanaan Ujian &amp; Remedial Siswa</h1>
    <p>Kelas <?php echo htmlspecialchars($nama_kelas); ?> — Mata Pelajaran <?php echo htmlspecialchars($nama_mapel); ?></p>
  </div>

  <h3 class="sec">1. Persiapan &amp; Identitas Ujian</h3>
  <p class="narasi">
    Laporan ini disusun oleh guru pengampu mata pelajaran <b><?php echo htmlspecialchars($nama_mapel); ?></b>,
    yaitu <b><?php echo htmlspecialchars($nama_guru); ?></b>, untuk pelaksanaan evaluasi/ujian
    <b>&ldquo;<?php echo htmlspecialchars($judul_lap); ?>&rdquo;</b> pada kelas <b><?php echo htmlspecialchars($nama_kelas); ?></b>
    dengan Kriteria Ketuntasan Tujuan Pembelajaran (KKTP) sebesar <b><?php echo $kktp; ?></b>.
    Laporan dicetak pada tanggal <b><?php echo htmlspecialchars($tgl_cetak); ?></b>.
  </p>

  <h3 class="sec">2. Pelaksanaan Ujian Awal</h3>
  <p class="narasi">
    Dari keseluruhan <b><?php echo $cnt_total; ?> siswa aktif</b> di kelas <?php echo htmlspecialchars($nama_kelas); ?>,
    hasil ujian awal menunjukkan sebanyak <b><?php echo $cnt_tuntas; ?> siswa</b> telah mencapai ketuntasan (<b>Tuntas</b>),
    <b><?php echo $cnt_remedial; ?> siswa</b> memperoleh nilai di bawah KKTP atau masuk kategori <b>Remedial</b>,
    dan <b><?php echo $cnt_belum; ?> siswa</b> tercatat <b>belum mengerjakan ujian</b>.
  </p>
  <?php if (count($list_tuntas) > 0): ?>
    <p class="narasi"><b>Siswa yang sudah tuntas:</b></p>
    <ol class="items">
      <?php foreach ($list_tuntas as $txt): ?>
        <li><?php echo $txt; ?></li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
  <?php if (count($list_belum) > 0): ?>
    <p class="narasi"><b>Siswa yang belum mengerjakan ujian:</b></p>
    <ol class="items">
      <?php foreach ($list_belum as $txt): ?>
        <li><?php echo $txt; ?></li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>

  <h3 class="sec">3. Pemberian Tugas Remedial oleh Guru</h3>
  <?php if ($id_rem > 0):
    $bentuk_lap = (!empty($rh['bentuk_tugas']) && $rh['bentuk_tugas'] === 'essay') ? 'Soal Essay' : ((!empty($rh['bentuk_tugas']) && $rh['bentuk_tugas'] === 'pg') ? 'Soal Pilihan Ganda' : 'Tugas Tertulis / Upload File');
    $batas_lap = (!empty($rh['batas_waktu']) && $rh['batas_waktu'] !== '0000-00-00 00:00:00') ? date('d-m-Y H:i', strtotime($rh['batas_waktu'])) . ' WIB' : '-';
  ?>
    <p class="narasi">
      Menindaklanjuti hasil ujian awal, guru <b><?php echo htmlspecialchars($nama_guru); ?></b> mengambil langkah
      memberikan tugas remedial berjudul <b>&ldquo;<?php echo htmlspecialchars($judul_lap); ?>&rdquo;</b>
      dalam bentuk <b><?php echo htmlspecialchars($bentuk_lap); ?></b> kepada <b><?php echo count($rem_map); ?> siswa</b>
      yang belum mencapai ketuntasan, dengan batas waktu pengumpulan hingga <b><?php echo htmlspecialchars($batas_lap); ?></b>.
      <?php if (!empty($rh['instruksi'])): ?>
        Instruksi yang diberikan guru: <i>&ldquo;<?php echo htmlspecialchars($rh['instruksi']); ?>&rdquo;</i>.
      <?php endif; ?>
    </p>
  <?php else: ?>
    <p class="empty">Saat laporan ini dibuat, guru belum mengirimkan tugas remedial untuk evaluasi ini.</p>
  <?php endif; ?>

  <h3 class="sec">4. Pelaksanaan &amp; Penilaian Remedial</h3>
  <?php if (count($list_remedial) > 0): ?>
    <p class="narasi">
      Berikut perkembangan hasil pengerjaan remedial masing-masing siswa beserta nilai sebelum dan sesudah remedial:
    </p>
    <ol class="items">
      <?php foreach ($list_remedial as $txt): ?>
        <li><?php echo $txt; ?></li>
      <?php endforeach; ?>
    </ol>
  <?php else: ?>
    <p class="empty">Belum terdapat siswa yang tercatat mengikuti kegiatan remedial pada evaluasi ini.</p>
  <?php endif; ?>

  <h3 class="sec">5. Hasil Akhir &amp; Pembaruan Nilai SRL</h3>
  <p class="narasi">
    Seluruh nilai remedial yang telah dikonfirmasi oleh guru otomatis memperbarui nilai siswa pada
    <b>Absensi Pertemuan</b> dan <b>Rekap Sumatif Ruang Lingkup (SRL)</b> dengan tetap menyimpan riwayat nilai sebelum dan sesudah perbaikan.
    Demikian laporan alur pelaksanaan ujian dan remedial ini disusun sebagai dokumentasi resmi pembelajaran.
  </p>

  <div class="ttd">
    <div style="margin-bottom:4px;"><?php echo htmlspecialchars($titi_mangsa); ?></div>
    <div>Guru Pengampu Mata Pelajaran,</div>
    <div class="space"></div>
    <div><b><u><?php echo htmlspecialchars($nama_guru); ?></u></b></div>
  </div>

  <script>
    window.addEventListener('load', function() {
      setTimeout(function() { window.print(); }, 400);
    });
  </script>
</body>
</html>
