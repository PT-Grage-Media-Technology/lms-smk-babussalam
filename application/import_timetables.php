<?php
/**
 * Fitur Import Jadwal Pelajaran dari aSc TimeTables (XML)
 * Di-include dari application/master_jadwalpelajaran.php saat act=import_timetables
 * Kompatibel dengan PHP 5.6+ dan PHP 8.x.
 */

if (!isset($_SESSION['level']) || $_SESSION['level'] == 'kepala') {
    echo "<div class='col-xs-12'><div class='alert alert-danger'>Anda tidak memiliki akses untuk mengimport jadwal pelajaran.</div></div>";
    return;
}

require_once __DIR__ . '/timetables_parser.php';

$step = isset($_GET['step']) ? $_GET['step'] : 'upload';
$errorMsg = '';

// Ambil master data LMS untuk form upload & mapping
$lmsTahun = array();
$qTahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
if ($qTahun) {
    while ($row = mysql_fetch_assoc($qTahun)) {
        $lmsTahun[] = $row;
    }
}

$lmsKelas = array();
$qKelas = mysql_query("SELECT * FROM rb_kelas ORDER BY nama_kelas ASC");
if ($qKelas) {
    while ($row = mysql_fetch_assoc($qKelas)) {
        $lmsKelas[] = $row;
    }
}

$lmsMapel = array();
$qMapel = mysql_query("SELECT * FROM rb_mata_pelajaran ORDER BY namamatapelajaran ASC");
if ($qMapel) {
    while ($row = mysql_fetch_assoc($qMapel)) {
        $lmsMapel[] = $row;
    }
}

$lmsGuru = array();
$qGuru = mysql_query("SELECT gr.nip, gr.nama_guru, jp.jenis_ptk
                      FROM rb_guru gr
                      LEFT JOIN rb_jenis_ptk jp ON gr.id_jenis_ptk = jp.id_jenis_ptk
                      WHERE gr.id_status_keaktifan = '1'
                      GROUP BY gr.nip
                      ORDER BY gr.nama_guru ASC");
if ($qGuru) {
    while ($row = mysql_fetch_assoc($qGuru)) {
        $lmsGuru[] = $row;
    }
}

$lmsRuangan = array();
$qRuangan = mysql_query("SELECT a.kode_ruangan, a.nama_ruangan, b.nama_gedung
                         FROM rb_ruangan a
                         LEFT JOIN rb_gedung b ON a.kode_gedung = b.kode_gedung
                         ORDER BY b.nama_gedung ASC, a.nama_ruangan ASC");
if ($qRuangan) {
    while ($row = mysql_fetch_assoc($qRuangan)) {
        $row['label_ruangan'] = (!empty($row['nama_gedung']) ? $row['nama_gedung'] . ' - ' : '') . $row['nama_ruangan'];
        $lmsRuangan[] = $row;
    }
}

// =========================================================================
// HANDLER STEP 1 -> STEP 2 : Upload & Parse XML
// =========================================================================
if (isset($_POST['tt_upload_submit'])) {
    $idTahun = isset($_POST['id_tahun_akademik']) ? trim($_POST['id_tahun_akademik']) : '';
    $importMode = isset($_POST['import_mode']) ? $_POST['import_mode'] : 'merge';
    $mergeConsecutive = isset($_POST['merge_consecutive']) && $_POST['merge_consecutive'] == '1';
    $defaultKktp = isset($_POST['default_kktp']) && trim($_POST['default_kktp']) !== '' ? trim($_POST['default_kktp']) : '75';
    $defaultRuangan = isset($_POST['default_ruangan']) ? trim($_POST['default_ruangan']) : '';

    if ($idTahun === '') {
        $errorMsg = 'Silakan pilih Tahun Akademik terlebih dahulu.';
    } elseif (!isset($_FILES['xml_file']) || $_FILES['xml_file']['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = 'Gagal mengunggah file XML. Pastikan Anda memilih file hasil export dari aSc TimeTables (.xml).';
    } else {
        $fileName = $_FILES['xml_file']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if ($ext !== 'xml') {
            $errorMsg = 'Format file harus <b>.xml</b> (hasil dari menu <i>File &rarr; Export &rarr; aSc TimeTables XML</i>).';
        } else {
            $xmlContent = file_get_contents($_FILES['xml_file']['tmp_name']);
            $parsed = tt_parse_asc_xml($xmlContent, $mergeConsecutive);
            if (!$parsed['ok']) {
                $errorMsg = $parsed['error'];
            } else {
                $_SESSION['tt_import'] = array(
                    'file_name' => $fileName,
                    'id_tahun_akademik' => $idTahun,
                    'import_mode' => $importMode,
                    'merge_consecutive' => $mergeConsecutive ? 1 : 0,
                    'default_kktp' => $defaultKktp,
                    'default_ruangan' => $defaultRuangan,
                    'parsed' => $parsed
                );
                $step = 'mapping';
            }
        }
    }
}

// Reset session jika user klik upload ulang
if ($step === 'reset') {
    unset($_SESSION['tt_import']);
    echo "<script>document.location='index.php?view=jadwalpelajaran&act=import_timetables';</script>";
    return;
}

// =========================================================================
// HANDLER STEP 2 -> STEP 3 : Eksekusi Import ke Database
// =========================================================================
$importReport = null;
if (isset($_POST['tt_execute_import'])) {
    if (!isset($_SESSION['tt_import']) || empty($_SESSION['tt_import']['parsed']['slots'])) {
        $errorMsg = 'Sesi data import sudah habis. Silakan upload ulang file XML.';
        $step = 'upload';
    } else {
        $sess = $_SESSION['tt_import'];
        $parsed = $sess['parsed'];
        $idTahunEsc = mysql_real_escape_string($sess['id_tahun_akademik']);
        $importMode = $sess['import_mode'];
        $defaultKktpEsc = mysql_real_escape_string($sess['default_kktp']);
        $defaultRuanganEsc = mysql_real_escape_string($sess['default_ruangan']);

        $mapClass = isset($_POST['map_class']) && is_array($_POST['map_class']) ? $_POST['map_class'] : array();
        $mapSubject = isset($_POST['map_subject']) && is_array($_POST['map_subject']) ? $_POST['map_subject'] : array();
        $mapTeacher = isset($_POST['map_teacher']) && is_array($_POST['map_teacher']) ? $_POST['map_teacher'] : array();
        $mapRoom = isset($_POST['map_room']) && is_array($_POST['map_room']) ? $_POST['map_room'] : array();

        // Kelompokkan slot berdasarkan (kode_kelas, kode_pelajaran, nip)
        $grouped = array();
        $skippedSlots = 0;
        $skipReasons = array(
            'class' => 0,
            'subject' => 0,
            'teacher' => 0
        );
        $mappedClassCodes = array();

        foreach ($parsed['slots'] as $slot) {
            $ttClassId = $slot['class_id'];
            $ttSubjId = $slot['subject_id'];
            $ttTeachId = $slot['teacher_id'];
            $ttRoomId = $slot['classroom_id'];

            $kodeKelas = isset($mapClass[$ttClassId]) ? trim($mapClass[$ttClassId]) : '';
            $kodeMapel = isset($mapSubject[$ttSubjId]) ? trim($mapSubject[$ttSubjId]) : '';
            $nip = isset($mapTeacher[$ttTeachId]) ? trim($mapTeacher[$ttTeachId]) : '';
            $kodeRuangan = ($ttRoomId !== '' && isset($mapRoom[$ttRoomId]) && trim($mapRoom[$ttRoomId]) !== '')
                ? trim($mapRoom[$ttRoomId])
                : $sess['default_ruangan'];

            if ($kodeKelas === '') {
                $skippedSlots++;
                $skipReasons['class']++;
                continue;
            }
            if ($kodeMapel === '') {
                $skippedSlots++;
                $skipReasons['subject']++;
                continue;
            }
            if ($nip === '') {
                $skippedSlots++;
                $skipReasons['teacher']++;
                continue;
            }

            $mappedClassCodes[$kodeKelas] = true;
            $groupKey = $kodeKelas . '||' . $kodeMapel . '||' . $nip;
            if (!isset($grouped[$groupKey])) {
                $grouped[$groupKey] = array(
                    'kode_kelas' => $kodeKelas,
                    'kode_pelajaran' => $kodeMapel,
                    'nip' => $nip,
                    'slots' => array()
                );
            }
            $grouped[$groupKey]['slots'][] = array(
                'hari' => $slot['hari'],
                'jam_mulai' => $slot['jam_mulai'],
                'jam_selesai' => $slot['jam_selesai'],
                'kode_ruangan' => $kodeRuangan
            );
        }

        // Jika mode replace: hapus jadwal lama untuk tahun akademik & kelas yang di-mapping
        $deletedOldHeaders = 0;
        if ($importMode === 'replace' && !empty($mappedClassCodes)) {
            foreach (array_keys($mappedClassCodes) as $kc) {
                $kcEsc = mysql_real_escape_string($kc);
                $qOld = mysql_query("SELECT kodejdwl FROM rb_jadwal_pelajaran WHERE id_tahun_akademik = '$idTahunEsc' AND kode_kelas = '$kcEsc'");
                if ($qOld) {
                    while ($oldRow = mysql_fetch_assoc($qOld)) {
                        $oldId = (int)$oldRow['kodejdwl'];
                        mysql_query("DELETE FROM rb_jadwal_hari_pelajaran WHERE kodejdwl = '$oldId'");
                        mysql_query("DELETE FROM rb_jadwal_pelajaran WHERE kodejdwl = '$oldId'");
                        $deletedOldHeaders++;
                    }
                }
            }
        }

        $insertedHeaders = 0;
        $reusedHeaders = 0;
        $insertedSlots = 0;
        $duplicateSlots = 0;
        $dbErrors = array();

        foreach ($grouped as $grp) {
            $kcEsc = mysql_real_escape_string($grp['kode_kelas']);
            $kmEsc = mysql_real_escape_string($grp['kode_pelajaran']);
            $nipEsc = mysql_real_escape_string($grp['nip']);

            $kodejdwl = 0;
            // Cek apakah header jadwal sudah ada (untuk mode merge)
            $qCek = mysql_query("SELECT kodejdwl FROM rb_jadwal_pelajaran
                                 WHERE id_tahun_akademik = '$idTahunEsc'
                                   AND kode_kelas = '$kcEsc'
                                   AND kode_pelajaran = '$kmEsc'
                                   AND nip = '$nipEsc'
                                 LIMIT 1");
            if ($qCek && mysql_num_rows($qCek) > 0) {
                $rCek = mysql_fetch_assoc($qCek);
                $kodejdwl = (int)$rCek['kodejdwl'];
                $reusedHeaders++;
            } else {
                $qIns = mysql_query("INSERT INTO rb_jadwal_pelajaran
                    (id_tahun_akademik, kode_kelas, kode_pelajaran, nip, paralel, jadwal_serial, kktp, aktif)
                    VALUES ('$idTahunEsc', '$kcEsc', '$kmEsc', '$nipEsc', '', '', '$defaultKktpEsc', 'Ya')");
                if ($qIns) {
                    $kodejdwl = (int)mysql_insert_id();
                    $insertedHeaders++;
                } else {
                    $dbErrors[] = "Gagal insert jadwal ($grp[kode_kelas] / $grp[kode_pelajaran] / $grp[nip]): " . mysql_error();
                    continue;
                }
            }

            if ($kodejdwl > 0) {
                foreach ($grp['slots'] as $s) {
                    $hariEsc = mysql_real_escape_string($s['hari']);
                    $jmEsc = mysql_real_escape_string($s['jam_mulai']);
                    $jsEsc = mysql_real_escape_string($s['jam_selesai']);
                    $ruangEsc = mysql_real_escape_string($s['kode_ruangan'] !== '' ? $s['kode_ruangan'] : $defaultRuanganEsc);

                    // Hindari duplikasi slot identik
                    $qCekSlot = mysql_query("SELECT id FROM rb_jadwal_hari_pelajaran
                                             WHERE kodejdwl = '$kodejdwl'
                                               AND hari = '$hariEsc'
                                               AND jam_mulai = '$jmEsc'
                                               AND jam_selesai = '$jsEsc'
                                             LIMIT 1");
                    if ($qCekSlot && mysql_num_rows($qCekSlot) > 0) {
                        $duplicateSlots++;
                        continue;
                    }

                    $qSlot = mysql_query("INSERT INTO rb_jadwal_hari_pelajaran (kodejdwl, jam_mulai, jam_selesai, hari, kode_ruangan)
                                          VALUES ('$kodejdwl', '$jmEsc', '$jsEsc', '$hariEsc', '$ruangEsc')");
                    if ($qSlot) {
                        $insertedSlots++;
                    } else {
                        $dbErrors[] = "Gagal insert hari/jam (kodejdwl=$kodejdwl, $s[hari] $s[jam_mulai]): " . mysql_error();
                    }
                }
            }
        }

        $importReport = array(
            'id_tahun_akademik' => $sess['id_tahun_akademik'],
            'first_class' => !empty($mappedClassCodes) ? key($mappedClassCodes) : '',
            'file_name' => $sess['file_name'],
            'import_mode' => $importMode,
            'deleted_old_headers' => $deletedOldHeaders,
            'inserted_headers' => $insertedHeaders,
            'reused_headers' => $reusedHeaders,
            'inserted_slots' => $insertedSlots,
            'duplicate_slots' => $duplicateSlots,
            'skipped_slots' => $skippedSlots,
            'skip_reasons' => $skipReasons,
            'db_errors' => $dbErrors
        );

        unset($_SESSION['tt_import']);
        $step = 'done';
    }
}

// Jika user masuk ke step=mapping tanpa session, kembalikan ke upload
if ($step === 'mapping' && !isset($_SESSION['tt_import'])) {
    $step = 'upload';
}
?>

<div class="col-md-12">
  <div class="box box-info">
    <div class="box-header with-border">
      <h3 class="box-title"><i class="fa fa-upload"></i> Import Jadwal Pelajaran dari aSc TimeTables (XML)</h3>
      <a href="index.php?view=jadwalpelajaran" class="btn btn-default btn-sm pull-right">
        <i class="fa fa-arrow-left"></i> Kembali ke Jadwal Pelajaran
      </a>
    </div>

    <div class="box-body">
      <!-- Indikator Langkah -->
      <div class="row" style="margin-bottom: 18px;">
        <div class="col-md-4">
          <div class="callout <?php echo ($step === 'upload') ? 'callout-info' : 'callout-success'; ?>" style="margin-bottom:0; padding:10px 15px;">
            <b>1. Upload File XML</b><br>
            <small>Pilih tahun akademik &amp; file export aSc TimeTables</small>
          </div>
        </div>
        <div class="col-md-4">
          <div class="callout <?php echo ($step === 'mapping') ? 'callout-info' : (($step === 'done') ? 'callout-success' : 'callout-default'); ?>" style="margin-bottom:0; padding:10px 15px; <?php echo ($step === 'upload') ? 'background:#f4f4f4; border-left:5px solid #d2d6de;' : ''; ?>">
            <b>2. Mapping &amp; Preview</b><br>
            <small>Cocokkan Kelas, Mapel, Guru, &amp; Ruangan</small>
          </div>
        </div>
        <div class="col-md-4">
          <div class="callout <?php echo ($step === 'done') ? 'callout-success' : 'callout-default'; ?>" style="margin-bottom:0; padding:10px 15px; <?php echo ($step !== 'done') ? 'background:#f4f4f4; border-left:5px solid #d2d6de;' : ''; ?>">
            <b>3. Selesai</b><br>
            <small>Simpan ke database &amp; lihat laporan</small>
          </div>
        </div>
      </div>

      <?php if ($errorMsg !== '') { ?>
        <div class="alert alert-danger alert-dismissible">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <i class="fa fa-exclamation-triangle"></i> <?php echo $errorMsg; ?>
        </div>
      <?php } ?>

      <?php
      // ===================================================================
      // VIEW STEP 1 : FORM UPLOAD XML
      // ===================================================================
      if ($step === 'upload') {
      ?>
        <div class="row">
          <div class="col-md-7">
            <form method="POST" action="index.php?view=jadwalpelajaran&act=import_timetables" enctype="multipart/form-data" class="form-horizontal">
              <div class="form-group">
                <label class="col-sm-4 control-label">Tahun Akademik <span class="text-danger">*</span></label>
                <div class="col-sm-8">
                  <select name="id_tahun_akademik" class="form-control" required>
                    <option value="">- Pilih Tahun Akademik -</option>
                    <?php
                    $firstTahun = true;
                    foreach ($lmsTahun as $t) {
                        $sel = $firstTahun ? 'selected' : '';
                        $firstTahun = false;
                        echo "<option value='" . htmlspecialchars($t['id_tahun_akademik']) . "' $sel>" . htmlspecialchars($t['nama_tahun']) . "</option>";
                    }
                    ?>
                  </select>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">File XML TimeTables <span class="text-danger">*</span></label>
                <div class="col-sm-8">
                  <input type="file" name="xml_file" accept=".xml" class="form-control" required>
                  <p class="help-block">Format yang didukung: <code>.xml</code> hasil export <b>aSc TimeTables XML</b>.</p>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Mode Import</label>
                <div class="col-sm-8">
                  <div class="radio">
                    <label>
                      <input type="radio" name="import_mode" value="merge" checked>
                      <b>Tambahkan / Gabungkan (Aman)</b> — Jadwal lama tetap dipertahankan, jadwal baru ditambahkan tanpa duplikasi.
                    </label>
                  </div>
                  <div class="radio">
                    <label>
                      <input type="radio" name="import_mode" value="replace">
                      <b class="text-danger">Ganti Jadwal Lama Kelas Terkait</b> — Hapus jadwal lama pada Tahun Akademik &amp; Kelas yang ada di file XML, lalu ganti dengan yang baru.
                    </label>
                  </div>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Gabungkan Jam Berurutan</label>
                <div class="col-sm-8">
                  <div class="checkbox">
                    <label>
                      <input type="checkbox" name="merge_consecutive" value="1" checked>
                      Ya, gabungkan jam pelajaran berurutan untuk Mapel, Kelas, Guru &amp; Ruangan yang sama (misal Jam 1 &amp; Jam 2 menjadi <code>07:00 - 08:30</code>).
                    </label>
                  </div>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">Ruangan Default (Fallback)</label>
                <div class="col-sm-8">
                  <select name="default_ruangan" class="form-control">
                    <option value="0">- Tanpa Ruangan Default -</option>
                    <?php
                    foreach ($lmsRuangan as $r) {
                        echo "<option value='" . htmlspecialchars($r['kode_ruangan']) . "'>" . htmlspecialchars($r['label_ruangan']) . "</option>";
                    }
                    ?>
                  </select>
                  <p class="help-block">Dipakai jika di file XML tidak ada ruangan atau ruangan tidak dimapping.</p>
                </div>
              </div>

              <div class="form-group">
                <label class="col-sm-4 control-label">KKTP Default</label>
                <div class="col-sm-4">
                  <input type="number" name="default_kktp" class="form-control" value="75" min="0" max="100">
                </div>
              </div>

              <div class="form-group">
                <div class="col-sm-offset-4 col-sm-8">
                  <button type="submit" name="tt_upload_submit" class="btn btn-primary">
                    <i class="fa fa-arrow-right"></i> Baca File XML &amp; Lanjut Mapping
                  </button>
                </div>
              </div>
            </form>
          </div>

          <div class="col-md-5">
            <div class="panel panel-success">
              <div class="panel-heading"><b><i class="fa fa-download"></i> Export LMS &rarr; aSc TimeTables (.xml)</b></div>
              <div class="panel-body">
                <p style="margin-bottom:8px;">
                  <b>1. Export Jadwal Lengkap per Semester Akademik:</b><br>
                  <small class="text-muted">Mengunduh seluruh Kelas, Mapel, Guru, Ruangan <b>beserta jadwal (&lt;lessons&gt; &amp; &lt;cards&gt;)</b> dari LMS pada semester yang dipilih untuk dibuka/edit di aSc TimeTables.</small>
                </p>
                <form method="GET" action="export_template_timetables.php" class="form-inline" style="margin-bottom:12px;">
                  <select name="tahun" class="form-control input-sm" style="max-width:210px; margin-bottom:4px;" required>
                    <?php
                    $firstTaExp = true;
                    foreach ($lmsTahun as $t) {
                        $sel = $firstTaExp ? 'selected' : '';
                        $firstTaExp = false;
                        echo "<option value='" . htmlspecialchars($t['id_tahun_akademik']) . "' $sel>" . htmlspecialchars($t['nama_tahun']) . "</option>";
                    }
                    ?>
                  </select>
                  <button type="submit" class="btn btn-success btn-sm" style="margin-bottom:4px;">
                    <i class="fa fa-calendar-check-o"></i> Export Jadwal Semester Ini
                  </button>
                </form>

                <hr style="margin:10px 0;">
                <p style="margin-bottom:6px;">
                  <b>2. Export Template Master Kosong (Tanpa Jadwal):</b><br>
                  <small class="text-muted">Untuk menyusun jadwal baru dari nol di aSc TimeTables tanpa input Kelas/Mapel/Guru/Ruangan satu per satu.</small>
                </p>
                <div class="btn-group" style="margin-bottom:6px;">
                  <a href="export_template_timetables.php?hari=5" class="btn btn-default btn-xs">
                    <i class="fa fa-download"></i> Master 5 Hari (Sen-Jum)
                  </a>
                  <a href="export_template_timetables.php?hari=6" class="btn btn-default btn-xs">
                    <i class="fa fa-download"></i> Master 6 Hari (Sen-Sab)
                  </a>
                </div>
                <br>
                <small class="text-muted">Master LMS: <?php echo count($lmsKelas); ?> Kelas, <?php echo count($lmsMapel); ?> Mapel, <?php echo count($lmsGuru); ?> Guru, <?php echo count($lmsRuangan); ?> Ruangan.</small>
              </div>
            </div>

            <div class="panel panel-info">
              <div class="panel-heading"><b><i class="fa fa-info-circle"></i> Cara Export XML dari aSc TimeTables</b></div>
              <div class="panel-body">
                <ol style="padding-left:18px; margin-bottom:10px;">
                  <li>Buka file jadwal (<code>.roz</code>) Anda di aplikasi <b>aSc TimeTables</b>.</li>
                  <li>Pastikan jadwal sudah di-<i>generate</i> / terisi.</li>
                  <li>Klik menu <b>File &rarr; Export &rarr; aSc TimeTables XML</b>.</li>
                  <li>Simpan file <code>.xml</code> tersebut, lalu upload melalui form di sebelah kiri.</li>
                </ol>
                <hr style="margin:10px 0;">
                <small class="text-muted">
                  <b>Tips:</b> Pada langkah berikutnya, sistem akan otomatis mencocokkan nama Kelas, Mapel, Guru, dan Ruangan dari TimeTables ke data master LMS. Anda tetap bisa mengecek &amp; memperbaiki mapping sebelum data disimpan ke database.
                </small>
                <div style="margin-top:12px;">
                  <button type="button" class="btn btn-default btn-xs" onclick="downloadSampleTimetablesXml()">
                    <i class="fa fa-file-code-o"></i> Download Contoh File Jadwal XML (Dummy)
                  </button>
                </div>
              </div>
            </div>
            <script>
              function downloadSampleTimetablesXml() {
                var xml = [
                  '<?xml version="1.0" encoding="UTF-8"?>',
                  '<timetable>',
                  '  <periods>',
                  '    <period period="1" name="1" short="1" starttime="07:00" endtime="07:45"/>',
                  '    <period period="2" name="2" short="2" starttime="07:45" endtime="08:30"/>',
                  '    <period period="3" name="3" short="3" starttime="08:30" endtime="09:15"/>',
                  '  </periods>',
                  '  <daysdefs>',
                  '    <daysdef id="D1" name="Senin" short="Sen" days="10000"/>',
                  '    <daysdef id="D2" name="Selasa" short="Sel" days="01000"/>',
                  '    <daysdef id="D3" name="Rabu" short="Rab" days="00100"/>',
                  '    <daysdef id="D4" name="Kamis" short="Kam" days="00010"/>',
                  '    <daysdef id="D5" name="Jumat" short="Jum" days="00001"/>',
                  '  </daysdefs>',
                  '  <classes>',
                  '    <class id="C1" name="X RPL 1" short="XRPL1"/>',
                  '  </classes>',
                  '  <subjects>',
                  '    <subject id="S1" name="Matematika" short="MTK"/>',
                  '  </subjects>',
                  '  <teachers>',
                  '    <teacher id="T1" name="Budi Santoso, S.Pd" short="BS"/>',
                  '  </teachers>',
                  '  <classrooms>',
                  '    <classroom id="R1" name="Lab Komputer 1" short="LAB1"/>',
                  '  </classrooms>',
                  '  <lessons>',
                  '    <lesson id="L1" classids="C1" subjectid="S1" teacherids="T1" classroomids="R1" periodspercard="2"/>',
                  '  </lessons>',
                  '  <cards>',
                  '    <card lessonid="L1" classroomids="R1" period="1" days="10000"/>',
                  '  </cards>',
                  '</timetable>'
                ].join('\n');
                var blob = new Blob([xml], { type: 'application/xml;charset=utf-8' });
                var url = URL.createObjectURL(blob);
                var a = document.createElement('a');
                a.href = url;
                a.download = 'contoh_asc_timetables.xml';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
              }
            </script>
          </div>
        </div>

      <?php
      // ===================================================================
      // VIEW STEP 2 : MAPPING & PREVIEW
      // ===================================================================
      } elseif ($step === 'mapping') {
          $sess = $_SESSION['tt_import'];
          $parsed = $sess['parsed'];

          // Cari nama tahun akademik
          $namaTahunAktif = $sess['id_tahun_akademik'];
          foreach ($lmsTahun as $t) {
              if ($t['id_tahun_akademik'] == $sess['id_tahun_akademik']) {
                  $namaTahunAktif = $t['nama_tahun'];
                  break;
              }
          }

          // Hitung auto-match untuk tiap kategori
          $autoClasses = array();
          $matchedClassCount = 0;
          foreach ($parsed['classes'] as $id => $item) {
              $m = tt_auto_match($item, $lmsKelas, 'kode_kelas', 'nama_kelas', false);
              $autoClasses[$id] = $m;
              if ($m['matched_key'] !== '') $matchedClassCount++;
          }

          $autoSubjects = array();
          $matchedSubjectCount = 0;
          foreach ($parsed['subjects'] as $id => $item) {
              $m = tt_auto_match($item, $lmsMapel, 'kode_pelajaran', 'namamatapelajaran', false);
              $autoSubjects[$id] = $m;
              if ($m['matched_key'] !== '') $matchedSubjectCount++;
          }

          $autoTeachers = array();
          $matchedTeacherCount = 0;
          foreach ($parsed['teachers'] as $id => $item) {
              $m = tt_auto_match($item, $lmsGuru, 'nip', 'nama_guru', true);
              $autoTeachers[$id] = $m;
              if ($m['matched_key'] !== '') $matchedTeacherCount++;
          }

          $autoRooms = array();
          $matchedRoomCount = 0;
          foreach ($parsed['classrooms'] as $id => $item) {
              $m = tt_auto_match($item, $lmsRuangan, 'kode_ruangan', 'nama_ruangan', false);
              $autoRooms[$id] = $m;
              if ($m['matched_key'] !== '') $matchedRoomCount++;
          }
      ?>
        <div class="alert alert-info" style="margin-bottom:15px;">
          <b>File:</b> <?php echo htmlspecialchars($sess['file_name']); ?> &nbsp;|&nbsp;
          <b>Tahun Akademik:</b> <?php echo htmlspecialchars($namaTahunAktif); ?> &nbsp;|&nbsp;
          <b>Mode:</b> <?php echo ($sess['import_mode'] === 'replace') ? '<span class="label label-danger">Ganti Jadwal Lama</span>' : '<span class="label label-primary">Tambahkan / Gabungkan</span>'; ?> &nbsp;|&nbsp;
          <b>Total Sesi Jadwal Terbaca:</b> <span class="badge bg-navy"><?php echo count($parsed['slots']); ?></span>
          <a href="index.php?view=jadwalpelajaran&act=import_timetables&step=reset" class="btn btn-xs btn-default pull-right">
            <i class="fa fa-refresh"></i> Upload File Lain
          </a>
        </div>

        <form method="POST" action="index.php?view=jadwalpelajaran&act=import_timetables" id="formExecuteImport"
              onsubmit="return confirm('Yakin ingin memproses dan menyimpan jadwal sesuai mapping di bawah ini?');">

          <div class="nav-tabs-custom">
            <ul class="nav nav-tabs">
              <li class="active">
                <a href="#tab_kelas" data-toggle="tab">
                  1. Kelas
                  <span class="label <?php echo ($matchedClassCount == count($parsed['classes'])) ? 'label-success' : 'label-warning'; ?>">
                    <?php echo $matchedClassCount . '/' . count($parsed['classes']); ?>
                  </span>
                </a>
              </li>
              <li>
                <a href="#tab_mapel" data-toggle="tab">
                  2. Mata Pelajaran
                  <span class="label <?php echo ($matchedSubjectCount == count($parsed['subjects'])) ? 'label-success' : 'label-warning'; ?>">
                    <?php echo $matchedSubjectCount . '/' . count($parsed['subjects']); ?>
                  </span>
                </a>
              </li>
              <li>
                <a href="#tab_guru" data-toggle="tab">
                  3. Guru
                  <span class="label <?php echo ($matchedTeacherCount == count($parsed['teachers'])) ? 'label-success' : 'label-warning'; ?>">
                    <?php echo $matchedTeacherCount . '/' . count($parsed['teachers']); ?>
                  </span>
                </a>
              </li>
              <li>
                <a href="#tab_ruangan" data-toggle="tab">
                  4. Ruangan
                  <span class="label label-info">
                    <?php echo $matchedRoomCount . '/' . count($parsed['classrooms']); ?>
                  </span>
                </a>
              </li>
              <li>
                <a href="#tab_preview" data-toggle="tab">
                  5. Preview Jadwal <span class="badge bg-blue"><?php echo count($parsed['slots']); ?></span>
                </a>
              </li>
            </ul>

            <div class="tab-content">
              <!-- TAB 1: KELAS -->
              <div class="tab-pane active" id="tab_kelas">
                <p class="text-muted">Cocokkan daftar kelas dari TimeTables dengan master kelas di LMS. Kelas yang dikosongkan akan dilewati.</p>
                <div class="table-responsive">
                  <table class="table table-bordered table-condensed table-striped">
                    <thead>
                      <tr>
                        <th style="width:40px;">No</th>
                        <th>Nama di TimeTables</th>
                        <th style="width:120px;">Singkatan</th>
                        <th style="width:110px;">Status Auto</th>
                        <th>Mapping ke Kelas LMS</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $no = 1;
                      foreach ($parsed['classes'] as $id => $c) {
                          $m = $autoClasses[$id];
                          $badge = ($m['matched_key'] !== '')
                              ? "<span class='label label-success'>Cocok ({$m['score']}%)</span>"
                              : "<span class='label label-warning'>Perlu Dipilih</span>";
                      ?>
                        <tr>
                          <td><?php echo $no++; ?></td>
                          <td><b><?php echo htmlspecialchars($c['name']); ?></b></td>
                          <td><code><?php echo htmlspecialchars($c['short']); ?></code></td>
                          <td><?php echo $badge; ?></td>
                          <td>
                            <select name="map_class[<?php echo htmlspecialchars($id); ?>]" class="form-control input-sm">
                              <option value="">-- Lewati Kelas Ini --</option>
                              <?php foreach ($lmsKelas as $lk) {
                                  $sel = ($m['matched_key'] === $lk['kode_kelas']) ? 'selected' : '';
                                  echo "<option value='" . htmlspecialchars($lk['kode_kelas']) . "' $sel>" . htmlspecialchars($lk['nama_kelas']) . " (" . htmlspecialchars($lk['kode_kelas']) . ")</option>";
                              } ?>
                            </select>
                          </td>
                        </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- TAB 2: MATA PELAJARAN -->
              <div class="tab-pane" id="tab_mapel">
                <p class="text-muted">Cocokkan daftar mata pelajaran dari TimeTables dengan master mata pelajaran di LMS.</p>
                <div class="table-responsive">
                  <table class="table table-bordered table-condensed table-striped">
                    <thead>
                      <tr>
                        <th style="width:40px;">No</th>
                        <th>Nama Mapel di TimeTables</th>
                        <th style="width:120px;">Singkatan</th>
                        <th style="width:110px;">Status Auto</th>
                        <th>Mapping ke Mapel LMS</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $no = 1;
                      foreach ($parsed['subjects'] as $id => $s) {
                          $m = $autoSubjects[$id];
                          $badge = ($m['matched_key'] !== '')
                              ? "<span class='label label-success'>Cocok ({$m['score']}%)</span>"
                              : "<span class='label label-warning'>Perlu Dipilih</span>";
                      ?>
                        <tr>
                          <td><?php echo $no++; ?></td>
                          <td><b><?php echo htmlspecialchars($s['name']); ?></b></td>
                          <td><code><?php echo htmlspecialchars($s['short']); ?></code></td>
                          <td><?php echo $badge; ?></td>
                          <td>
                            <select name="map_subject[<?php echo htmlspecialchars($id); ?>]" class="form-control input-sm">
                              <option value="">-- Lewati Mapel Ini --</option>
                              <?php foreach ($lmsMapel as $lm) {
                                  $sel = ($m['matched_key'] === $lm['kode_pelajaran']) ? 'selected' : '';
                                  echo "<option value='" . htmlspecialchars($lm['kode_pelajaran']) . "' $sel>" . htmlspecialchars($lm['namamatapelajaran']) . " [" . htmlspecialchars($lm['kode_pelajaran']) . "]</option>";
                              } ?>
                            </select>
                          </td>
                        </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- TAB 3: GURU -->
              <div class="tab-pane" id="tab_guru">
                <p class="text-muted">Cocokkan daftar guru dari TimeTables dengan master guru aktif di LMS (gelar akademik otomatis diabaikan saat pencocokan).</p>
                <div class="table-responsive">
                  <table class="table table-bordered table-condensed table-striped">
                    <thead>
                      <tr>
                        <th style="width:40px;">No</th>
                        <th>Nama Guru di TimeTables</th>
                        <th style="width:120px;">Singkatan</th>
                        <th style="width:110px;">Status Auto</th>
                        <th>Mapping ke Guru LMS</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $no = 1;
                      foreach ($parsed['teachers'] as $id => $t) {
                          $m = $autoTeachers[$id];
                          $badge = ($m['matched_key'] !== '')
                              ? "<span class='label label-success'>Cocok ({$m['score']}%)</span>"
                              : "<span class='label label-warning'>Perlu Dipilih</span>";
                      ?>
                        <tr>
                          <td><?php echo $no++; ?></td>
                          <td><b><?php echo htmlspecialchars($t['name']); ?></b></td>
                          <td><code><?php echo htmlspecialchars($t['short']); ?></code></td>
                          <td><?php echo $badge; ?></td>
                          <td>
                            <select name="map_teacher[<?php echo htmlspecialchars($id); ?>]" class="form-control input-sm">
                              <option value="">-- Lewati Guru Ini --</option>
                              <?php foreach ($lmsGuru as $lg) {
                                  $sel = ($m['matched_key'] === $lg['nip']) ? 'selected' : '';
                                  echo "<option value='" . htmlspecialchars($lg['nip']) . "' $sel>" . htmlspecialchars($lg['nama_guru']) . " (" . htmlspecialchars($lg['nip']) . ")</option>";
                              } ?>
                            </select>
                          </td>
                        </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- TAB 4: RUANGAN -->
              <div class="tab-pane" id="tab_ruangan">
                <p class="text-muted">Cocokkan ruangan dari TimeTables ke master ruangan LMS. Jika dikosongkan, sistem akan memakai Ruangan Default yang dipilih di langkah 1.</p>
                <?php if (empty($parsed['classrooms'])) { ?>
                  <div class="alert alert-warning">Tidak ada data ruangan di dalam file XML. Semua jadwal akan memakai Ruangan Default.</div>
                <?php } else { ?>
                  <div class="table-responsive">
                    <table class="table table-bordered table-condensed table-striped">
                      <thead>
                        <tr>
                          <th style="width:40px;">No</th>
                          <th>Nama Ruangan di TimeTables</th>
                          <th style="width:120px;">Singkatan</th>
                          <th style="width:110px;">Status Auto</th>
                          <th>Mapping ke Ruangan LMS</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        $no = 1;
                        foreach ($parsed['classrooms'] as $id => $r) {
                            $m = $autoRooms[$id];
                            $badge = ($m['matched_key'] !== '')
                                ? "<span class='label label-success'>Cocok ({$m['score']}%)</span>"
                                : "<span class='label label-default'>Pakai Default</span>";
                        ?>
                          <tr>
                            <td><?php echo $no++; ?></td>
                            <td><b><?php echo htmlspecialchars($r['name']); ?></b></td>
                            <td><code><?php echo htmlspecialchars($r['short']); ?></code></td>
                            <td><?php echo $badge; ?></td>
                            <td>
                              <select name="map_room[<?php echo htmlspecialchars($id); ?>]" class="form-control input-sm">
                                <option value="">-- Gunakan Ruangan Default --</option>
                                <?php foreach ($lmsRuangan as $lr) {
                                    $sel = ($m['matched_key'] === $lr['kode_ruangan']) ? 'selected' : '';
                                    echo "<option value='" . htmlspecialchars($lr['kode_ruangan']) . "' $sel>" . htmlspecialchars($lr['label_ruangan']) . "</option>";
                                } ?>
                              </select>
                            </td>
                          </tr>
                        <?php } ?>
                      </tbody>
                    </table>
                  </div>
                <?php } ?>
              </div>

              <!-- TAB 5: PREVIEW JADWAL (GRID TIMETABLES & DAFTAR TABEL) -->
              <div class="tab-pane" id="tab_preview">
                <div class="row" style="margin-bottom:12px;">
                  <div class="col-md-3 col-sm-6" style="margin-bottom:6px;">
                    <div class="btn-group btn-group-sm" role="group">
                      <button type="button" class="btn btn-primary" id="btnViewGrid" onclick="ttSwitchPreview('grid')">
                        <i class="fa fa-th"></i> Grid TimeTables
                      </button>
                      <button type="button" class="btn btn-default" id="btnViewList" onclick="ttSwitchPreview('list')">
                        <i class="fa fa-list"></i> Daftar Tabel
                      </button>
                    </div>
                  </div>
                  <div class="col-md-9 col-sm-6" id="ttGridControls">
                    <div class="form-inline pull-right">
                      <label style="margin-right:6px;">Lihat Berdasarkan:</label>
                      <select id="ttPreviewMode" class="form-control input-sm" style="margin-right:8px;" onchange="ttPopulateEntityFilter()">
                        <option value="class">Per Kelas</option>
                        <option value="teacher">Per Guru</option>
                      </select>
                      <select id="ttPreviewEntity" class="form-control input-sm" style="min-width:220px;" onchange="ttRenderGrid()"></select>
                    </div>
                  </div>
                </div>

                <!-- MODE 1: VISUAL GRID TIMETABLES -->
                <div id="ttPreviewGridWrap">
                  <div class="table-responsive">
                    <table class="table table-bordered" id="ttVisualGrid" style="margin-bottom:0; background:#fff;">
                      <thead id="ttVisualGridHead"></thead>
                      <tbody id="ttVisualGridBody"></tbody>
                    </table>
                  </div>
                  <p class="help-block" style="margin-top:8px;">
                    <i class="fa fa-info-circle"></i> Preview grid menampilkan jadwal persis seperti di aSc TimeTables (Jam Pelajaran &times; Hari) sebelum Anda menyimpannya ke database LMS.
                  </p>
                </div>

                <!-- MODE 2: DAFTAR TABEL -->
                <div id="ttPreviewListWrap" style="display:none;">
                  <p class="text-muted">Menampilkan hingga 200 sesi pertama yang terbaca dari file XML (total <?php echo count($parsed['slots']); ?> sesi).</p>
                  <div class="table-responsive">
                    <table class="table table-bordered table-condensed table-striped">
                      <thead>
                        <tr>
                          <th style="width:40px;">No</th>
                          <th>Kelas (TT)</th>
                          <th>Mapel (TT)</th>
                          <th>Guru (TT)</th>
                          <th>Hari</th>
                          <th>Jam</th>
                          <th>Ruangan (TT)</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php
                        $no = 1;
                        $maxPreview = 200;
                        foreach ($parsed['slots'] as $sl) {
                            if ($no > $maxPreview) break;
                            $cName = isset($parsed['classes'][$sl['class_id']]) ? $parsed['classes'][$sl['class_id']]['name'] : $sl['class_id'];
                            $sName = isset($parsed['subjects'][$sl['subject_id']]) ? $parsed['subjects'][$sl['subject_id']]['name'] : $sl['subject_id'];
                            $tName = isset($parsed['teachers'][$sl['teacher_id']]) ? $parsed['teachers'][$sl['teacher_id']]['name'] : ($sl['teacher_id'] !== '' ? $sl['teacher_id'] : '-');
                            $rName = ($sl['classroom_id'] !== '' && isset($parsed['classrooms'][$sl['classroom_id']])) ? $parsed['classrooms'][$sl['classroom_id']]['name'] : '-';
                        ?>
                          <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($cName); ?></td>
                            <td><b><?php echo htmlspecialchars($sName); ?></b></td>
                            <td><?php echo htmlspecialchars($tName); ?></td>
                            <td><span class="label label-primary"><?php echo htmlspecialchars($sl['hari']); ?></span></td>
                            <td><code><?php echo htmlspecialchars($sl['jam_mulai'] . ' - ' . $sl['jam_selesai']); ?></code></td>
                            <td><?php echo htmlspecialchars($rName); ?></td>
                          </tr>
                        <?php } ?>
                      </tbody>
                    </table>
                  </div>
                </div>

                <?php
                // Siapkan payload JSON untuk Visual Grid Preview
                $gridPayload = array(
                    'periods'    => array_values($parsed['periods']),
                    'classes'    => $parsed['classes'],
                    'subjects'   => $parsed['subjects'],
                    'teachers'   => $parsed['teachers'],
                    'classrooms' => $parsed['classrooms'],
                    'slots'      => $parsed['slots']
                );
                ?>
                <style>
                  #ttVisualGrid th { background: #f4f6f9; text-align: center; vertical-align: middle; font-size: 12px; }
                  #ttVisualGrid td { vertical-align: top; padding: 4px; min-width: 135px; }
                  #ttVisualGrid td.tt-period-col { background: #f9fafc; text-align: center; vertical-align: middle; width: 95px; min-width: 95px; font-size: 11px; }
                  .tt-card { border-radius: 4px; padding: 6px 7px; margin-bottom: 4px; border-left: 4px solid #3c8dbc; font-size: 11px; line-height: 1.35; }
                  .tt-card:last-child { margin-bottom: 0; }
                  .tt-card-subj { font-weight: bold; font-size: 12px; color: #222; margin-bottom: 2px; }
                  .tt-card-meta { color: #444; }
                  .tt-card-time { font-size: 10px; color: #666; margin-top: 2px; }
                </style>
                <script>
                  var __TT_DATA__ = <?php echo json_encode($gridPayload); ?>;
                  var __TT_PALETTE__ = [
                    { bg: '#e3f2fd', border: '#1e88e5' },
                    { bg: '#e8f5e9', border: '#43a047' },
                    { bg: '#fff3e0', border: '#fb8c00' },
                    { bg: '#f3e5f5', border: '#8e24aa' },
                    { bg: '#e0f7fa', border: '#00acc1' },
                    { bg: '#fce4ec', border: '#d81b60' },
                    { bg: '#ede7f6', border: '#5e35b1' },
                    { bg: '#f1f8e9', border: '#7cb342' },
                    { bg: '#fff8e1', border: '#ffb300' },
                    { bg: '#e8eaf6', border: '#3949ab' }
                  ];

                  function ttEsc(s) {
                    return String(s == null ? '' : s)
                      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                      .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
                  }

                  function ttColorFor(key) {
                    var h = 0, str = String(key || '');
                    for (var i = 0; i < str.length; i++) {
                      h = ((h << 5) - h) + str.charCodeAt(i);
                      h |= 0;
                    }
                    return __TT_PALETTE__[Math.abs(h) % __TT_PALETTE__.length];
                  }

                  function ttSwitchPreview(mode) {
                    var isGrid = (mode === 'grid');
                    document.getElementById('ttPreviewGridWrap').style.display = isGrid ? 'block' : 'none';
                    document.getElementById('ttGridControls').style.display = isGrid ? 'block' : 'none';
                    document.getElementById('ttPreviewListWrap').style.display = isGrid ? 'none' : 'block';
                    document.getElementById('btnViewGrid').className = isGrid ? 'btn btn-primary' : 'btn btn-default';
                    document.getElementById('btnViewList').className = isGrid ? 'btn btn-default' : 'btn btn-primary';
                  }

                  function ttPopulateEntityFilter() {
                    var mode = document.getElementById('ttPreviewMode').value;
                    var sel = document.getElementById('ttPreviewEntity');
                    var src = (mode === 'class') ? __TT_DATA__.classes : __TT_DATA__.teachers;
                    var keys = Object.keys(src || {});
                    keys.sort(function(a, b) {
                      return String(src[a].name || '').localeCompare(String(src[b].name || ''));
                    });
                    sel.innerHTML = '';
                    for (var i = 0; i < keys.length; i++) {
                      var id = keys[i];
                      var opt = document.createElement('option');
                      opt.value = id;
                      opt.textContent = src[id].name + (src[id].short ? ' (' + src[id].short + ')' : '');
                      sel.appendChild(opt);
                    }
                    ttRenderGrid();
                  }

                  function ttRenderGrid() {
                    var mode = document.getElementById('ttPreviewMode').value;
                    var entityId = document.getElementById('ttPreviewEntity').value;
                    var thead = document.getElementById('ttVisualGridHead');
                    var tbody = document.getElementById('ttVisualGridBody');

                    var allSlots = __TT_DATA__.slots || [];
                    var filtered = [];
                    var daysPresent = {};
                    var maxPeriod = 0;

                    for (var i = 0; i < allSlots.length; i++) {
                      var sl = allSlots[i];
                      daysPresent[sl.hari] = true;
                      if (sl.period_end > maxPeriod) maxPeriod = sl.period_end;
                      if ((mode === 'class' && sl.class_id === entityId) || (mode === 'teacher' && sl.teacher_id === entityId)) {
                        filtered.push(sl);
                      }
                    }

                    var dayOrder = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
                    var days = [];
                    for (var d = 0; d < dayOrder.length; d++) {
                      if (daysPresent[dayOrder[d]]) days.push(dayOrder[d]);
                    }
                    if (days.length === 0) days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

                    var periods = (__TT_DATA__.periods && __TT_DATA__.periods.length > 0) ? __TT_DATA__.periods : [];
                    if (periods.length === 0) {
                      for (var p = 1; p <= Math.max(maxPeriod, 8); p++) {
                        periods.push({ period: p, name: String(p), starttime: '', endtime: '' });
                      }
                    }

                    // Header hari
                    var hHtml = '<tr><th style="width:95px;">Jam Ke</th>';
                    for (var di = 0; di < days.length; di++) {
                      hHtml += '<th>' + ttEsc(days[di]) + '</th>';
                    }
                    hHtml += '</tr>';
                    thead.innerHTML = hHtml;

                    // Index slot berdasarkan hari & period_start, serta tandai sel yang tertutup rowspan
                    var cellSlots = {};
                    var covered = {};
                    for (var s = 0; s < filtered.length; s++) {
                      var sl = filtered[s];
                      var pStart = parseInt(sl.period_start, 10) || 1;
                      var pEnd = parseInt(sl.period_end, 10) || pStart;
                      var key = sl.hari + '|' + pStart;
                      if (!cellSlots[key]) cellSlots[key] = [];
                      cellSlots[key].push(sl);
                      for (var px = pStart + 1; px <= pEnd; px++) {
                        covered[sl.hari + '|' + px] = true;
                      }
                    }

                    var bHtml = '';
                    for (var pi = 0; pi < periods.length; pi++) {
                      var per = periods[pi];
                      var pNum = parseInt(per.period, 10);
                      var timeLabel = (per.starttime && per.endtime)
                        ? per.starttime.substring(0, 5) + ' - ' + per.endtime.substring(0, 5)
                        : '';
                      bHtml += '<tr>';
                      bHtml += '<td class="tt-period-col"><b>JP ' + ttEsc(per.name || pNum) + '</b>' + (timeLabel ? '<br><span class="text-muted">' + ttEsc(timeLabel) + '</span>' : '') + '</td>';

                      for (var dj = 0; dj < days.length; dj++) {
                        var dayName = days[dj];
                        var cKey = dayName + '|' + pNum;
                        if (covered[cKey] && !cellSlots[cKey]) {
                          continue;
                        }
                        var items = cellSlots[cKey] || [];
                        var span = 1;
                        if (items.length === 1) {
                          var pE = parseInt(items[0].period_end, 10) || pNum;
                          span = Math.max(1, (pE - pNum) + 1);
                        }
                        bHtml += '<td' + (span > 1 ? ' rowspan="' + span + '"' : '') + '>';
                        for (var k = 0; k < items.length; k++) {
                          var it = items[k];
                          var subjObj = __TT_DATA__.subjects[it.subject_id];
                          var teachObj = __TT_DATA__.teachers[it.teacher_id];
                          var clsObj = __TT_DATA__.classes[it.class_id];
                          var roomObj = __TT_DATA__.classrooms[it.classroom_id];
                          var subjName = subjObj ? subjObj.name : it.subject_id;
                          var subLine = (mode === 'class')
                            ? (teachObj ? teachObj.name : (it.teacher_id || '-'))
                            : (clsObj ? clsObj.name : it.class_id);
                          var roomName = roomObj ? roomObj.name : '';
                          var col = ttColorFor(it.subject_id);
                          var jamStr = (it.jam_mulai || '').substring(0, 5) + ' - ' + (it.jam_selesai || '').substring(0, 5);

                          bHtml += '<div class="tt-card" style="background:' + col.bg + '; border-left-color:' + col.border + ';">';
                          bHtml += '<div class="tt-card-subj">' + ttEsc(subjName) + '</div>';
                          bHtml += '<div class="tt-card-meta"><i class="fa ' + (mode === 'class' ? 'fa-user' : 'fa-users') + '"></i> ' + ttEsc(subLine) + '</div>';
                          if (roomName) {
                            bHtml += '<div class="tt-card-meta"><i class="fa fa-building-o"></i> ' + ttEsc(roomName) + '</div>';
                          }
                          bHtml += '<div class="tt-card-time"><i class="fa fa-clock-o"></i> ' + ttEsc(jamStr) + '</div>';
                          bHtml += '</div>';
                        }
                        bHtml += '</td>';
                      }
                      bHtml += '</tr>';
                    }

                    tbody.innerHTML = bHtml;
                  }

                  (function() {
                    if (document.getElementById('ttPreviewEntity')) {
                      ttPopulateEntityFilter();
                    }
                  })();
                </script>
              </div>
            </div>
          </div>

          <div class="box-footer" style="padding-left:0; padding-right:0;">
            <button type="submit" name="tt_execute_import" class="btn btn-success btn-lg">
              <i class="fa fa-check-circle"></i> Proses &amp; Simpan ke Database LMS
            </button>
            <a href="index.php?view=jadwalpelajaran&act=import_timetables&step=reset" class="btn btn-default pull-right">
              Batal / Upload Ulang
            </a>
          </div>
        </form>

      <?php
      // ===================================================================
      // VIEW STEP 3 : LAPORAN HASIL IMPORT
      // ===================================================================
      } elseif ($step === 'done' && $importReport !== null) {
          $redirectUrl = "index.php?view=jadwalpelajaran&tahun=" . urlencode($importReport['id_tahun_akademik']);
          if ($importReport['first_class'] !== '') {
              $redirectUrl .= "&kelas=" . urlencode($importReport['first_class']);
          }
      ?>
        <div class="alert alert-success">
          <h4><i class="fa fa-check"></i> Proses Import Jadwal Selesai!</h4>
          File <b><?php echo htmlspecialchars($importReport['file_name']); ?></b> telah selesai diproses ke database LMS.
        </div>

        <div class="row">
          <div class="col-md-3 col-sm-6">
            <div class="small-box bg-aqua">
              <div class="inner">
                <h3><?php echo $importReport['inserted_headers']; ?></h3>
                <p>Jadwal Mapel Baru</p>
              </div>
              <div class="icon"><i class="fa fa-book"></i></div>
            </div>
          </div>
          <div class="col-md-3 col-sm-6">
            <div class="small-box bg-green">
              <div class="inner">
                <h3><?php echo $importReport['inserted_slots']; ?></h3>
                <p>Slot Hari &amp; Jam Tersimpan</p>
              </div>
              <div class="icon"><i class="fa fa-clock-o"></i></div>
            </div>
          </div>
          <div class="col-md-3 col-sm-6">
            <div class="small-box bg-yellow">
              <div class="inner">
                <h3><?php echo $importReport['skipped_slots']; ?></h3>
                <p>Sesi Dilewati (Belum Dimapping)</p>
              </div>
              <div class="icon"><i class="fa fa-forward"></i></div>
            </div>
          </div>
          <div class="col-md-3 col-sm-6">
            <div class="small-box bg-gray">
              <div class="inner">
                <h3><?php echo $importReport['duplicate_slots']; ?></h3>
                <p>Duplikat Diabaikan</p>
              </div>
              <div class="icon"><i class="fa fa-copy"></i></div>
            </div>
          </div>
        </div>

        <table class="table table-bordered table-condensed" style="max-width:600px;">
          <tr>
            <th>Jadwal Mapel Lama Dipakai Ulang (Merge)</th>
            <td><?php echo $importReport['reused_headers']; ?> jadwal</td>
          </tr>
          <?php if ($importReport['import_mode'] === 'replace') { ?>
            <tr>
              <th>Jadwal Lama Dihapus (Mode Replace)</th>
              <td><?php echo $importReport['deleted_old_headers']; ?> jadwal</td>
            </tr>
          <?php } ?>
          <?php if ($importReport['skipped_slots'] > 0) { ?>
            <tr>
              <th>Rincian Sesi Dilewati</th>
              <td>
                Kelas belum dimapping: <b><?php echo $importReport['skip_reasons']['class']; ?></b>,
                Mapel belum dimapping: <b><?php echo $importReport['skip_reasons']['subject']; ?></b>,
                Guru belum dimapping: <b><?php echo $importReport['skip_reasons']['teacher']; ?></b>
              </td>
            </tr>
          <?php } ?>
        </table>

        <?php if (!empty($importReport['db_errors'])) { ?>
          <div class="alert alert-warning">
            <b>Beberapa baris mengalami error database:</b>
            <ul style="margin-top:6px;">
              <?php foreach ($importReport['db_errors'] as $err) {
                  echo "<li>" . htmlspecialchars($err) . "</li>";
              } ?>
            </ul>
          </div>
        <?php } ?>

        <div style="margin-top:15px;">
          <a href="<?php echo htmlspecialchars($redirectUrl); ?>" class="btn btn-primary">
            <i class="fa fa-calendar"></i> Lihat Hasil Jadwal Pelajaran
          </a>
          <a href="index.php?view=jadwalpelajaran&act=import_timetables" class="btn btn-default">
            <i class="fa fa-upload"></i> Import File Lain
          </a>
        </div>
      <?php } ?>
    </div>
  </div>
</div>
