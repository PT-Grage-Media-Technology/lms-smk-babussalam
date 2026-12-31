<?php
/**
 * AJAX Handler untuk CRUD Cepat Jadwal Pelajaran (Tambah, Edit, Hapus, Cek Bentrok, Salin Semester).
 * Kompatibel dengan PHP 5.6+ dan PHP 8.x.
 */

if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000);
ini_set('session.gc_maxlifetime', 31536000);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

ob_start();
require_once __DIR__ . '/../config/koneksi.php';
ob_end_clean();

header('Content-Type: application/json; charset=utf-8');

function jp_json_out($arr)
{
    echo json_encode($arr);
    exit;
}

function jp_norm_time($t)
{
    $t = trim((string)$t);
    if ($t === '') return '07:00:00';
    $t = str_replace('.', ':', $t);
    $p = explode(':', $t);
    $h = isset($p[0]) ? str_pad((int)$p[0], 2, '0', STR_PAD_LEFT) : '07';
    $m = isset($p[1]) ? str_pad((int)$p[1], 2, '0', STR_PAD_LEFT) : '00';
    $s = isset($p[2]) ? str_pad((int)$p[2], 2, '0', STR_PAD_LEFT) : '00';
    return $h . ':' . $m . ':' . $s;
}

$allowed = (
    isset($_SESSION['level']) &&
    $_SESSION['level'] !== 'kepala' &&
    (
        $_SESSION['level'] === 'superuser' ||
        (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == 'true') ||
        (isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == 'true')
    )
);

if (!$allowed) {
    jp_json_out(array('ok' => false, 'message' => 'Akses ditolak.'));
}

$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';

// =========================================================================
// 1. GET DETAIL JADWAL UNTUK MODAL EDIT
// =========================================================================
if ($action === 'get_detail') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        jp_json_out(array('ok' => false, 'message' => 'ID jadwal tidak valid.'));
    }

    $q = mysql_query("SELECT a.*, b.id_kelompok_mata_pelajaran AS jenis_mapel
                      FROM rb_jadwal_pelajaran a
                      LEFT JOIN rb_mata_pelajaran b ON a.kode_pelajaran = b.kode_pelajaran
                      WHERE a.kodejdwl = '$id' LIMIT 1");
    if (!$q || mysql_num_rows($q) === 0) {
        jp_json_out(array('ok' => false, 'message' => 'Data jadwal tidak ditemukan.'));
    }
    $header = mysql_fetch_assoc($q);

    $slots = array();
    $qSlots = mysql_query("SELECT id, hari, jam_mulai, jam_selesai, kode_ruangan
                           FROM rb_jadwal_hari_pelajaran
                           WHERE kodejdwl = '$id'
                           ORDER BY id ASC");
    if ($qSlots) {
        while ($s = mysql_fetch_assoc($qSlots)) {
            $slots[] = array(
                'id' => $s['id'],
                'hari' => $s['hari'],
                'jam_mulai' => substr($s['jam_mulai'], 0, 5),
                'jam_selesai' => substr($s['jam_selesai'], 0, 5),
                'kode_ruangan' => $s['kode_ruangan']
            );
        }
    }

    jp_json_out(array(
        'ok' => true,
        'data' => array(
            'kodejdwl' => $header['kodejdwl'],
            'id_tahun_akademik' => $header['id_tahun_akademik'],
            'kode_kelas' => $header['kode_kelas'],
            'jenis_mapel' => isset($header['jenis_mapel']) ? $header['jenis_mapel'] : '',
            'kode_pelajaran' => $header['kode_pelajaran'],
            'nip' => $header['nip'],
            'kktp' => !empty($header['kktp']) ? $header['kktp'] : '75',
            'aktif' => !empty($header['aktif']) ? $header['aktif'] : 'Ya',
            'slots' => $slots
        )
    ));
}

// =========================================================================
// 2. CEK BENTROK GURU / RUANGAN / KELAS SECARA REAL-TIME
// =========================================================================
if ($action === 'check_conflict') {
    $tahun = isset($_POST['tahun']) ? mysql_real_escape_string(trim($_POST['tahun'])) : '';
    $kelas = isset($_POST['kelas']) ? mysql_real_escape_string(trim($_POST['kelas'])) : '';
    $nip = isset($_POST['nip']) ? mysql_real_escape_string(trim($_POST['nip'])) : '';
    $excludeId = isset($_POST['exclude_id']) ? (int)$_POST['exclude_id'] : 0;

    $hariArr = isset($_POST['hari']) && is_array($_POST['hari']) ? $_POST['hari'] : array();
    $jmArr = isset($_POST['jam_mulai']) && is_array($_POST['jam_mulai']) ? $_POST['jam_mulai'] : array();
    $jsArr = isset($_POST['jam_selesai']) && is_array($_POST['jam_selesai']) ? $_POST['jam_selesai'] : array();
    $ruangArr = isset($_POST['ruangan']) && is_array($_POST['ruangan']) ? $_POST['ruangan'] : array();

    $conflicts = array();
    if ($tahun !== '') {
        for ($i = 0; $i < count($hariArr); $i++) {
            $hari = mysql_real_escape_string(trim($hariArr[$i]));
            $jm = mysql_real_escape_string(jp_norm_time(isset($jmArr[$i]) ? $jmArr[$i] : ''));
            $js = mysql_real_escape_string(jp_norm_time(isset($jsArr[$i]) ? $jsArr[$i] : ''));
            $ruang = mysql_real_escape_string(isset($ruangArr[$i]) ? trim($ruangArr[$i]) : '');

            if ($hari === '' || $jm >= $js) continue;

            $exclSql = ($excludeId > 0) ? " AND jp.kodejdwl != '$excludeId'" : '';

            // A. Cek bentrok Guru di kelas lain pada hari & jam beririsan
            if ($nip !== '') {
                $qG = mysql_query("SELECT k.nama_kelas, m.namamatapelajaran, jhp.jam_mulai, jhp.jam_selesai
                                   FROM rb_jadwal_pelajaran jp
                                   INNER JOIN rb_jadwal_hari_pelajaran jhp ON jp.kodejdwl = jhp.kodejdwl
                                   LEFT JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
                                   LEFT JOIN rb_mata_pelajaran m ON jp.kode_pelajaran = m.kode_pelajaran
                                   WHERE jp.id_tahun_akademik = '$tahun'
                                     AND jp.nip = '$nip'
                                     AND jhp.hari = '$hari'
                                     AND jhp.jam_mulai < '$js'
                                     AND jhp.jam_selesai > '$jm'
                                     $exclSql
                                   LIMIT 3");
                if ($qG) {
                    while ($cg = mysql_fetch_assoc($qG)) {
                        $jamInfo = substr($cg['jam_mulai'], 0, 5) . '-' . substr($cg['jam_selesai'], 0, 5);
                        $conflicts[] = "<b>Bentrok Guru ($hari $jamInfo):</b> Guru sudah mengajar <i>{$cg['namamatapelajaran']}</i> di kelas <b>{$cg['nama_kelas']}</b>.";
                    }
                }
            }

            // B. Cek bentrok Ruangan di kelas lain
            if ($ruang !== '' && $ruang !== '0') {
                $qR = mysql_query("SELECT k.nama_kelas, m.namamatapelajaran, r.nama_ruangan, jhp.jam_mulai, jhp.jam_selesai
                                   FROM rb_jadwal_pelajaran jp
                                   INNER JOIN rb_jadwal_hari_pelajaran jhp ON jp.kodejdwl = jhp.kodejdwl
                                   LEFT JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
                                   LEFT JOIN rb_mata_pelajaran m ON jp.kode_pelajaran = m.kode_pelajaran
                                   LEFT JOIN rb_ruangan r ON jhp.kode_ruangan = r.kode_ruangan
                                   WHERE jp.id_tahun_akademik = '$tahun'
                                     AND jhp.kode_ruangan = '$ruang'
                                     AND jhp.hari = '$hari'
                                     AND jhp.jam_mulai < '$js'
                                     AND jhp.jam_selesai > '$jm'
                                     $exclSql
                                   LIMIT 3");
                if ($qR) {
                    while ($cr = mysql_fetch_assoc($qR)) {
                        $jamInfo = substr($cr['jam_mulai'], 0, 5) . '-' . substr($cr['jam_selesai'], 0, 5);
                        $conflicts[] = "<b>Bentrok Ruangan ($hari $jamInfo):</b> Ruang <b>{$cr['nama_ruangan']}</b> sudah dipakai kelas <b>{$cr['nama_kelas']}</b> ({$cr['namamatapelajaran']}).";
                    }
                }
            }

            // C. Cek bentrok Kelas sendiri (mapel lain di kelas yang sama pada jam sama)
            if ($kelas !== '') {
                $qK = mysql_query("SELECT m.namamatapelajaran, g.nama_guru, jhp.jam_mulai, jhp.jam_selesai
                                   FROM rb_jadwal_pelajaran jp
                                   INNER JOIN rb_jadwal_hari_pelajaran jhp ON jp.kodejdwl = jhp.kodejdwl
                                   LEFT JOIN rb_mata_pelajaran m ON jp.kode_pelajaran = m.kode_pelajaran
                                   LEFT JOIN rb_guru g ON jp.nip = g.nip
                                   WHERE jp.id_tahun_akademik = '$tahun'
                                     AND jp.kode_kelas = '$kelas'
                                     AND jhp.hari = '$hari'
                                     AND jhp.jam_mulai < '$js'
                                     AND jhp.jam_selesai > '$jm'
                                     $exclSql
                                   LIMIT 3");
                if ($qK) {
                    while ($ck = mysql_fetch_assoc($qK)) {
                        $jamInfo = substr($ck['jam_mulai'], 0, 5) . '-' . substr($ck['jam_selesai'], 0, 5);
                        $conflicts[] = "<b>Bentrok Jam Kelas ($hari $jamInfo):</b> Di kelas ini sudah ada mapel <i>{$ck['namamatapelajaran']}</i> ({$ck['nama_guru']}).";
                    }
                }
            }
        }
    }

    jp_json_out(array('ok' => true, 'conflicts' => array_values(array_unique($conflicts))));
}

// =========================================================================
// 3. SIMPAN (TAMBAH / EDIT) JADWAL PELAJARAN
// =========================================================================
if ($action === 'save') {
    $kodejdwl = isset($_POST['kodejdwl']) ? (int)$_POST['kodejdwl'] : 0;
    $tahun = isset($_POST['id_tahun_akademik']) ? mysql_real_escape_string(trim($_POST['id_tahun_akademik'])) : '';
    $kelas = isset($_POST['kode_kelas']) ? mysql_real_escape_string(trim($_POST['kode_kelas'])) : '';
    $mapel = isset($_POST['kode_pelajaran']) ? mysql_real_escape_string(trim($_POST['kode_pelajaran'])) : '';
    $nip = isset($_POST['nip']) ? mysql_real_escape_string(trim($_POST['nip'])) : '';
    $kktp = isset($_POST['kktp']) && trim($_POST['kktp']) !== '' ? mysql_real_escape_string(trim($_POST['kktp'])) : '75';
    $aktif = (isset($_POST['aktif']) && $_POST['aktif'] === 'Tidak') ? 'Tidak' : 'Ya';

    $hariArr = isset($_POST['hari']) && is_array($_POST['hari']) ? $_POST['hari'] : array();
    $jmArr = isset($_POST['jam_mulai']) && is_array($_POST['jam_mulai']) ? $_POST['jam_mulai'] : array();
    $jsArr = isset($_POST['jam_selesai']) && is_array($_POST['jam_selesai']) ? $_POST['jam_selesai'] : array();
    $ruangArr = isset($_POST['ruangan']) && is_array($_POST['ruangan']) ? $_POST['ruangan'] : array();

    if ($tahun === '' || $kelas === '' || $mapel === '' || $nip === '') {
        jp_json_out(array('ok' => false, 'message' => 'Tahun Akademik, Kelas, Mata Pelajaran, dan Guru wajib diisi.'));
    }

    $validSlots = array();
    for ($i = 0; $i < count($hariArr); $i++) {
        $h = trim((string)$hariArr[$i]);
        $jm = jp_norm_time(isset($jmArr[$i]) ? $jmArr[$i] : '');
        $js = jp_norm_time(isset($jsArr[$i]) ? $jsArr[$i] : '');
        $r = isset($ruangArr[$i]) ? trim((string)$ruangArr[$i]) : '0';
        if ($h === '') continue;
        if ($js <= $jm) {
            jp_json_out(array('ok' => false, 'message' => "Jam selesai harus lebih besar dari jam mulai pada baris hari $h."));
        }
        $validSlots[] = array(
            'hari' => $h,
            'jam_mulai' => $jm,
            'jam_selesai' => $js,
            'ruangan' => ($r !== '' ? $r : '0')
        );
    }

    if (empty($validSlots)) {
        jp_json_out(array('ok' => false, 'message' => 'Minimal tambahkan 1 baris Hari & Jam pelajaran.'));
    }

    if ($kodejdwl > 0) {
        // UPDATE
        $qUpd = mysql_query("UPDATE rb_jadwal_pelajaran SET
                               id_tahun_akademik = '$tahun',
                               kode_kelas = '$kelas',
                               kode_pelajaran = '$mapel',
                               nip = '$nip',
                               kktp = '$kktp',
                               aktif = '$aktif'
                             WHERE kodejdwl = '$kodejdwl'");
        if (!$qUpd) {
            jp_json_out(array('ok' => false, 'message' => 'Gagal mengupdate jadwal: ' . mysql_error()));
        }
        mysql_query("DELETE FROM rb_jadwal_hari_pelajaran WHERE kodejdwl = '$kodejdwl'");
        $targetId = $kodejdwl;
    } else {
        // INSERT
        $qIns = mysql_query("INSERT INTO rb_jadwal_pelajaran
            (id_tahun_akademik, kode_kelas, kode_pelajaran, nip, paralel, jadwal_serial, kktp, aktif)
            VALUES ('$tahun', '$kelas', '$mapel', '$nip', '', '', '$kktp', '$aktif')");
        if (!$qIns) {
            jp_json_out(array('ok' => false, 'message' => 'Gagal menambahkan jadwal: ' . mysql_error()));
        }
        $targetId = (int)mysql_insert_id();
    }

    foreach ($validSlots as $sl) {
        $hEsc = mysql_real_escape_string($sl['hari']);
        $jmEsc = mysql_real_escape_string($sl['jam_mulai']);
        $jsEsc = mysql_real_escape_string($sl['jam_selesai']);
        $rEsc = mysql_real_escape_string($sl['ruangan']);
        $qS = mysql_query("INSERT INTO rb_jadwal_hari_pelajaran (kodejdwl, jam_mulai, jam_selesai, hari, kode_ruangan)
                           VALUES ('$targetId', '$jmEsc', '$jsEsc', '$hEsc', '$rEsc')");
        if (!$qS) {
            jp_json_out(array('ok' => false, 'message' => 'Gagal menyimpan detail hari/jam: ' . mysql_error()));
        }
    }

    jp_json_out(array(
        'ok' => true,
        'kodejdwl' => $targetId,
        'message' => ($kodejdwl > 0) ? 'Jadwal pelajaran berhasil diperbarui.' : 'Jadwal pelajaran berhasil ditambahkan.'
    ));
}

// =========================================================================
// 4. HAPUS JADWAL PELAJARAN
// =========================================================================
if ($action === 'delete') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id <= 0) {
        jp_json_out(array('ok' => false, 'message' => 'ID jadwal tidak valid.'));
    }
    mysql_query("DELETE FROM rb_jadwal_hari_pelajaran WHERE kodejdwl = '$id'");
    $qDel = mysql_query("DELETE FROM rb_jadwal_pelajaran WHERE kodejdwl = '$id'");
    if ($qDel) {
        jp_json_out(array('ok' => true, 'message' => 'Jadwal pelajaran berhasil dihapus.'));
    } else {
        jp_json_out(array('ok' => false, 'message' => 'Gagal menghapus jadwal: ' . mysql_error()));
    }
}

// =========================================================================
// 5. SALIN JADWAL DARI SEMESTER LAIN
// =========================================================================
if ($action === 'copy_semester') {
    $srcTahun = isset($_POST['src_tahun']) ? mysql_real_escape_string(trim($_POST['src_tahun'])) : '';
    $dstTahun = isset($_POST['dst_tahun']) ? mysql_real_escape_string(trim($_POST['dst_tahun'])) : '';
    $scope = isset($_POST['scope']) ? trim($_POST['scope']) : 'class';
    $kelas = isset($_POST['kode_kelas']) ? mysql_real_escape_string(trim($_POST['kode_kelas'])) : '';

    if ($srcTahun === '' || $dstTahun === '') {
        jp_json_out(array('ok' => false, 'message' => 'Semester asal dan semester tujuan wajib dipilih.'));
    }
    if ($srcTahun === $dstTahun) {
        jp_json_out(array('ok' => false, 'message' => 'Semester asal dan tujuan tidak boleh sama.'));
    }

    $whereKelas = ($scope === 'class' && $kelas !== '') ? " AND kode_kelas = '$kelas'" : '';
    $qSrc = mysql_query("SELECT * FROM rb_jadwal_pelajaran WHERE id_tahun_akademik = '$srcTahun' $whereKelas");
    if (!$qSrc || mysql_num_rows($qSrc) === 0) {
        jp_json_out(array('ok' => false, 'message' => 'Tidak ada data jadwal pada semester asal yang dipilih.'));
    }

    $copiedHeaders = 0;
    $copiedSlots = 0;
    while ($hdr = mysql_fetch_assoc($qSrc)) {
        $oldId = (int)$hdr['kodejdwl'];
        $kc = mysql_real_escape_string($hdr['kode_kelas']);
        $km = mysql_real_escape_string($hdr['kode_pelajaran']);
        $nip = mysql_real_escape_string($hdr['nip']);
        $kktp = mysql_real_escape_string(!empty($hdr['kktp']) ? $hdr['kktp'] : '75');
        $aktif = mysql_real_escape_string(!empty($hdr['aktif']) ? $hdr['aktif'] : 'Ya');

        // Cek apakah sudah ada di semester tujuan
        $qCek = mysql_query("SELECT kodejdwl FROM rb_jadwal_pelajaran
                             WHERE id_tahun_akademik = '$dstTahun'
                               AND kode_kelas = '$kc'
                               AND kode_pelajaran = '$km'
                               AND nip = '$nip'
                             LIMIT 1");
        if ($qCek && mysql_num_rows($qCek) > 0) {
            $rCek = mysql_fetch_assoc($qCek);
            $newId = (int)$rCek['kodejdwl'];
        } else {
            $qIns = mysql_query("INSERT INTO rb_jadwal_pelajaran
                (id_tahun_akademik, kode_kelas, kode_pelajaran, nip, paralel, jadwal_serial, kktp, aktif)
                VALUES ('$dstTahun', '$kc', '$km', '$nip', '', '', '$kktp', '$aktif')");
            if (!$qIns) continue;
            $newId = (int)mysql_insert_id();
            $copiedHeaders++;
        }

        $qSub = mysql_query("SELECT * FROM rb_jadwal_hari_pelajaran WHERE kodejdwl = '$oldId'");
        if ($qSub) {
            while ($sl = mysql_fetch_assoc($qSub)) {
                $h = mysql_real_escape_string($sl['hari']);
                $jm = mysql_real_escape_string($sl['jam_mulai']);
                $js = mysql_real_escape_string($sl['jam_selesai']);
                $rg = mysql_real_escape_string($sl['kode_ruangan']);

                $qCekS = mysql_query("SELECT id FROM rb_jadwal_hari_pelajaran
                                      WHERE kodejdwl = '$newId' AND hari = '$h' AND jam_mulai = '$jm' AND jam_selesai = '$js'
                                      LIMIT 1");
                if ($qCekS && mysql_num_rows($qCekS) > 0) continue;

                if (mysql_query("INSERT INTO rb_jadwal_hari_pelajaran (kodejdwl, jam_mulai, jam_selesai, hari, kode_ruangan)
                                 VALUES ('$newId', '$jm', '$js', '$h', '$rg')")) {
                    $copiedSlots++;
                }
            }
        }
    }

    jp_json_out(array(
        'ok' => true,
        'message' => "Berhasil menyalin $copiedHeaders jadwal mapel ($copiedSlots slot hari/jam) ke semester tujuan."
    ));
}

// Helper fungsi cek bentrok massal (dipakai oleh check_bulk_conflict dan save_bulk)
function jp_find_bulk_conflicts($tahunEsc, $rows)
{
    $conflicts = array();
    $conflictRowIndices = array();
    $parsedRows = array();

    // Lookup nama kelas, mapel, guru, ruangan agar pesan bentrok spesifik & jelas
    $kelasNames = array();
    $qKn = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas");
    if ($qKn) { while ($r = mysql_fetch_assoc($qKn)) { $kelasNames[$r['kode_kelas']] = $r['nama_kelas']; } }

    $mapelNames = array();
    $qMn = mysql_query("SELECT kode_pelajaran, namamatapelajaran FROM rb_mata_pelajaran");
    if ($qMn) { while ($r = mysql_fetch_assoc($qMn)) { $mapelNames[$r['kode_pelajaran']] = $r['namamatapelajaran']; } }

    $guruNames = array();
    $qGn = mysql_query("SELECT nip, nama_guru FROM rb_guru");
    if ($qGn) { while ($r = mysql_fetch_assoc($qGn)) { $guruNames[$r['nip']] = $r['nama_guru']; } }

    $ruangNames = array();
    $qRn = mysql_query("SELECT kode_ruangan, nama_ruangan FROM rb_ruangan");
    if ($qRn) { while ($r = mysql_fetch_assoc($qRn)) { $ruangNames[$r['kode_ruangan']] = $r['nama_ruangan']; } }

    for ($i = 0; $i < count($rows); $i++) {
        $r = $rows[$i];
        $rowNo = $i + 1;
        $kelas = isset($r['kode_kelas']) ? trim((string)$r['kode_kelas']) : '';
        $mapel = isset($r['kode_pelajaran']) ? trim((string)$r['kode_pelajaran']) : '';
        $nip = isset($r['nip']) ? trim((string)$r['nip']) : '';
        $hari = isset($r['hari']) ? trim((string)$r['hari']) : '';
        $jm = jp_norm_time(isset($r['jam_mulai']) ? $r['jam_mulai'] : '');
        $js = jp_norm_time(isset($r['jam_selesai']) ? $r['jam_selesai'] : '');
        $ruang = isset($r['ruangan']) ? trim((string)$r['ruangan']) : '0';

        if ($kelas === '' || $mapel === '' || $nip === '' || $hari === '' || $js <= $jm) {
            continue;
        }

        $curKelasName = isset($kelasNames[$kelas]) ? $kelasNames[$kelas] : $kelas;
        $curMapelName = isset($mapelNames[$mapel]) ? $mapelNames[$mapel] : $mapel;
        $curGuruName  = isset($guruNames[$nip]) ? $guruNames[$nip] : $nip;
        $curRuangName = isset($ruangNames[$ruang]) ? $ruangNames[$ruang] : $ruang;

        // Cek bentrok internal antar-baris di form yang sama
        foreach ($parsedRows as $prev) {
            if ($prev['hari'] === $hari && $prev['jm'] < $js && $prev['js'] > $jm) {
                $jamTxt = substr($jm, 0, 5) . '-' . substr($js, 0, 5);
                if ($prev['kelas'] === $kelas) {
                    $conflicts[] = "Baris #$rowNo bentrok dengan Baris #{$prev['no']} ($hari $jamTxt): <b>Jam di Kelas {$curKelasName}</b> sudah diisi <i>{$prev['mapel_name']}</i> (Guru: <b>{$prev['guru_name']}</b>).";
                    $conflictRowIndices[$i] = true;
                    $conflictRowIndices[$prev['idx']] = true;
                }
                if ($prev['nip'] === $nip && $prev['kelas'] !== $kelas) {
                    $conflicts[] = "Baris #$rowNo bentrok dengan Baris #{$prev['no']} ($hari $jamTxt): <b>Guru {$curGuruName}</b> sudah dijadwalkan di kelas <b>{$prev['kelas_name']}</b> (<i>{$prev['mapel_name']}</i>).";
                    $conflictRowIndices[$i] = true;
                    $conflictRowIndices[$prev['idx']] = true;
                }
                if ($ruang !== '' && $ruang !== '0' && $prev['ruang'] === $ruang && $prev['kelas'] !== $kelas) {
                    $conflicts[] = "Baris #$rowNo bentrok dengan Baris #{$prev['no']} ($hari $jamTxt): <b>Ruangan {$curRuangName}</b> sudah dipakai di kelas <b>{$prev['kelas_name']}</b> (<i>{$prev['mapel_name']}</i>).";
                    $conflictRowIndices[$i] = true;
                    $conflictRowIndices[$prev['idx']] = true;
                }
            }
        }

        $parsedRows[] = array(
            'idx' => $i,
            'no' => $rowNo,
            'kelas' => $kelas,
            'kelas_name' => $curKelasName,
            'mapel' => $mapel,
            'mapel_name' => $curMapelName,
            'nip' => $nip,
            'guru_name' => $curGuruName,
            'hari' => $hari,
            'jm' => $jm,
            'js' => $js,
            'ruang' => $ruang
        );

        // Cek bentrok terhadap database LMS
        $kelasEsc = mysql_real_escape_string($kelas);
        $nipEsc = mysql_real_escape_string($nip);
        $hariEsc = mysql_real_escape_string($hari);
        $jmEsc = mysql_real_escape_string($jm);
        $jsEsc = mysql_real_escape_string($js);
        $ruangEsc = mysql_real_escape_string($ruang);

        // 1. Bentrok jam di kelas tersebut (DB)
        $qK = mysql_query("SELECT k.nama_kelas, m.namamatapelajaran, g.nama_guru, jhp.jam_mulai, jhp.jam_selesai
                           FROM rb_jadwal_pelajaran jp
                           INNER JOIN rb_jadwal_hari_pelajaran jhp ON jp.kodejdwl = jhp.kodejdwl
                           LEFT JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
                           LEFT JOIN rb_mata_pelajaran m ON jp.kode_pelajaran = m.kode_pelajaran
                           LEFT JOIN rb_guru g ON jp.nip = g.nip
                           WHERE jp.id_tahun_akademik = '$tahunEsc'
                             AND jp.kode_kelas = '$kelasEsc'
                             AND jhp.hari = '$hariEsc'
                             AND jhp.jam_mulai < '$jsEsc'
                             AND jhp.jam_selesai > '$jmEsc'
                           LIMIT 1");
        if ($qK && mysql_num_rows($qK) > 0) {
            $ck = mysql_fetch_assoc($qK);
            $jamInfo = substr($ck['jam_mulai'], 0, 5) . '-' . substr($ck['jam_selesai'], 0, 5);
            $klsLabel = !empty($ck['nama_kelas']) ? $ck['nama_kelas'] : $curKelasName;
            $conflicts[] = "Baris #$rowNo ($hari $jamInfo): <b>Jam di Kelas {$klsLabel} sudah terisi</b> oleh <i>{$ck['namamatapelajaran']}</i> — Guru: <b>{$ck['nama_guru']}</b>.";
            $conflictRowIndices[$i] = true;
        }

        // 2. Bentrok guru di kelas lain (DB)
        $qG = mysql_query("SELECT k.nama_kelas, m.namamatapelajaran, jhp.jam_mulai, jhp.jam_selesai
                           FROM rb_jadwal_pelajaran jp
                           INNER JOIN rb_jadwal_hari_pelajaran jhp ON jp.kodejdwl = jhp.kodejdwl
                           LEFT JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
                           LEFT JOIN rb_mata_pelajaran m ON jp.kode_pelajaran = m.kode_pelajaran
                           WHERE jp.id_tahun_akademik = '$tahunEsc'
                             AND jp.nip = '$nipEsc'
                             AND jp.kode_kelas != '$kelasEsc'
                             AND jhp.hari = '$hariEsc'
                             AND jhp.jam_mulai < '$jsEsc'
                             AND jhp.jam_selesai > '$jmEsc'
                           LIMIT 1");
        if ($qG && mysql_num_rows($qG) > 0) {
            $cg = mysql_fetch_assoc($qG);
            $jamInfo = substr($cg['jam_mulai'], 0, 5) . '-' . substr($cg['jam_selesai'], 0, 5);
            $conflicts[] = "Baris #$rowNo ($hari $jamInfo): <b>Guru {$curGuruName} bentrok</b> — sudah mengajar <i>{$cg['namamatapelajaran']}</i> di kelas <b>{$cg['nama_kelas']}</b>.";
            $conflictRowIndices[$i] = true;
        }

        // 3. Bentrok ruangan di kelas lain (DB)
        if ($ruang !== '' && $ruang !== '0') {
            $qR = mysql_query("SELECT k.nama_kelas, m.namamatapelajaran, r.nama_ruangan, jhp.jam_mulai, jhp.jam_selesai
                               FROM rb_jadwal_pelajaran jp
                               INNER JOIN rb_jadwal_hari_pelajaran jhp ON jp.kodejdwl = jhp.kodejdwl
                               LEFT JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
                               LEFT JOIN rb_mata_pelajaran m ON jp.kode_pelajaran = m.kode_pelajaran
                               LEFT JOIN rb_ruangan r ON jhp.kode_ruangan = r.kode_ruangan
                               WHERE jp.id_tahun_akademik = '$tahunEsc'
                                 AND jhp.kode_ruangan = '$ruangEsc'
                                 AND jp.kode_kelas != '$kelasEsc'
                                 AND jhp.hari = '$hariEsc'
                                 AND jhp.jam_mulai < '$jsEsc'
                                 AND jhp.jam_selesai > '$jmEsc'
                               LIMIT 1");
            if ($qR && mysql_num_rows($qR) > 0) {
                $cr = mysql_fetch_assoc($qR);
                $jamInfo = substr($cr['jam_mulai'], 0, 5) . '-' . substr($cr['jam_selesai'], 0, 5);
                $conflicts[] = "Baris #$rowNo ($hari $jamInfo): <b>Ruangan {$cr['nama_ruangan']} sudah dipakai</b> kelas <b>{$cr['nama_kelas']}</b> (<i>{$cr['namamatapelajaran']}</i>).";
                $conflictRowIndices[$i] = true;
            }
        }
    }

    return array(
        'conflicts' => array_values(array_unique($conflicts)),
        'row_indices' => array_keys($conflictRowIndices)
    );
}

// =========================================================================
// 6. CEK BENTROK MASSAL (OTOMATIS REAL-TIME)
// =========================================================================
if ($action === 'check_bulk_conflict') {
    $tahun = isset($_POST['id_tahun_akademik']) ? mysql_real_escape_string(trim($_POST['id_tahun_akademik'])) : '';
    $rowsJson = isset($_POST['rows_json']) ? $_POST['rows_json'] : '[]';
    $rows = json_decode($rowsJson, true);
    if (!is_array($rows) || $tahun === '') {
        jp_json_out(array('ok' => true, 'conflicts' => array(), 'row_indices' => array()));
    }
    $res = jp_find_bulk_conflicts($tahun, $rows);
    jp_json_out(array(
        'ok' => true,
        'conflicts' => $res['conflicts'],
        'row_indices' => $res['row_indices']
    ));
}

// =========================================================================
// 7. SIMPAN JADWAL MASSAL (PER KELAS / PER GURU — TOLAK JIKA BENTROK)
// =========================================================================
if ($action === 'save_bulk') {
    $tahun = isset($_POST['id_tahun_akademik']) ? mysql_real_escape_string(trim($_POST['id_tahun_akademik'])) : '';
    $kktpDefault = isset($_POST['kktp']) && trim($_POST['kktp']) !== '' ? mysql_real_escape_string(trim($_POST['kktp'])) : '75';
    $rowsJson = isset($_POST['rows_json']) ? $_POST['rows_json'] : '[]';
    $rows = json_decode($rowsJson, true);

    if ($tahun === '') {
        jp_json_out(array('ok' => false, 'message' => 'Tahun Akademik wajib dipilih.'));
    }
    if (!is_array($rows) || count($rows) === 0) {
        jp_json_out(array('ok' => false, 'message' => 'Belum ada baris jadwal yang diisi.'));
    }

    // Validasi bentrok keras di sisi server (tidak bisa disimpan jika masih ada bentrok)
    $bulkCheck = jp_find_bulk_conflicts($tahun, $rows);
    if (!empty($bulkCheck['conflicts'])) {
        jp_json_out(array(
            'ok' => false,
            'blocked_conflict' => true,
            'conflicts' => $bulkCheck['conflicts'],
            'row_indices' => $bulkCheck['row_indices'],
            'message' => 'Jadwal tidak dapat disimpan karena masih ada ' . count($bulkCheck['conflicts']) . ' bentrok jadwal. Silakan perbaiki baris yang ditandai merah.'
        ));
    }

    // Validasi & kelompokkan berdasarkan (kode_kelas, kode_pelajaran, nip)
    $grouped = array();
    $rowErrors = array();

    for ($i = 0; $i < count($rows); $i++) {
        $r = $rows[$i];
        $rowNo = $i + 1;
        $kelas = isset($r['kode_kelas']) ? trim((string)$r['kode_kelas']) : '';
        $mapel = isset($r['kode_pelajaran']) ? trim((string)$r['kode_pelajaran']) : '';
        $nip = isset($r['nip']) ? trim((string)$r['nip']) : '';
        $hari = isset($r['hari']) ? trim((string)$r['hari']) : '';
        $jm = jp_norm_time(isset($r['jam_mulai']) ? $r['jam_mulai'] : '');
        $js = jp_norm_time(isset($r['jam_selesai']) ? $r['jam_selesai'] : '');
        $ruang = isset($r['ruangan']) && trim((string)$r['ruangan']) !== '' ? trim((string)$r['ruangan']) : '0';

        // Abaikan baris yang benar-benar kosong
        if ($kelas === '' && $mapel === '' && $nip === '') {
            continue;
        }
        if ($kelas === '' || $mapel === '' || $nip === '' || $hari === '') {
            $rowErrors[] = "Baris #$rowNo belum lengkap (Kelas, Mapel, Guru, dan Hari wajib diisi).";
            continue;
        }
        if ($js <= $jm) {
            $rowErrors[] = "Baris #$rowNo: Jam selesai harus lebih besar dari jam mulai.";
            continue;
        }

        $gKey = $kelas . '||' . $mapel . '||' . $nip;
        if (!isset($grouped[$gKey])) {
            $grouped[$gKey] = array(
                'kode_kelas' => $kelas,
                'kode_pelajaran' => $mapel,
                'nip' => $nip,
                'slots' => array()
            );
        }
        $grouped[$gKey]['slots'][] = array(
            'hari' => $hari,
            'jam_mulai' => $jm,
            'jam_selesai' => $js,
            'ruangan' => $ruang
        );
    }

    if (!empty($rowErrors)) {
        jp_json_out(array('ok' => false, 'message' => implode(' | ', $rowErrors)));
    }
    if (empty($grouped)) {
        jp_json_out(array('ok' => false, 'message' => 'Tidak ada baris jadwal valid yang siap disimpan.'));
    }

    $insertedHeaders = 0;
    $reusedHeaders = 0;
    $insertedSlots = 0;
    $skippedDup = 0;

    foreach ($grouped as $grp) {
        $kcEsc = mysql_real_escape_string($grp['kode_kelas']);
        $kmEsc = mysql_real_escape_string($grp['kode_pelajaran']);
        $nipEsc = mysql_real_escape_string($grp['nip']);

        $qCek = mysql_query("SELECT kodejdwl FROM rb_jadwal_pelajaran
                             WHERE id_tahun_akademik = '$tahun'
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
                VALUES ('$tahun', '$kcEsc', '$kmEsc', '$nipEsc', '', '', '$kktpDefault', 'Ya')");
            if (!$qIns) {
                jp_json_out(array('ok' => false, 'message' => 'Gagal menyimpan jadwal: ' . mysql_error()));
            }
            $kodejdwl = (int)mysql_insert_id();
            $insertedHeaders++;
        }

        foreach ($grp['slots'] as $sl) {
            $hEsc = mysql_real_escape_string($sl['hari']);
            $jmEsc = mysql_real_escape_string($sl['jam_mulai']);
            $jsEsc = mysql_real_escape_string($sl['jam_selesai']);
            $rEsc = mysql_real_escape_string($sl['ruangan']);

            $qCekS = mysql_query("SELECT id FROM rb_jadwal_hari_pelajaran
                                  WHERE kodejdwl = '$kodejdwl'
                                    AND hari = '$hEsc'
                                    AND jam_mulai = '$jmEsc'
                                    AND jam_selesai = '$jsEsc'
                                  LIMIT 1");
            if ($qCekS && mysql_num_rows($qCekS) > 0) {
                $skippedDup++;
                continue;
            }

            $qS = mysql_query("INSERT INTO rb_jadwal_hari_pelajaran (kodejdwl, jam_mulai, jam_selesai, hari, kode_ruangan)
                               VALUES ('$kodejdwl', '$jmEsc', '$jsEsc', '$hEsc', '$rEsc')");
            if ($qS) {
                $insertedSlots++;
            }
        }
    }

    jp_json_out(array(
        'ok' => true,
        'inserted_headers' => $insertedHeaders,
        'reused_headers' => $reusedHeaders,
        'inserted_slots' => $insertedSlots,
        'skipped_dup' => $skippedDup,
        'message' => "Berhasil menyimpan $insertedSlots sesi jadwal ($insertedHeaders jadwal mapel baru, $reusedHeaders digabung ke jadwal yang ada" . ($skippedDup > 0 ? ", $skippedDup duplikat dilewati" : "") . ")."
    ));
}

jp_json_out(array('ok' => false, 'message' => 'Action tidak dikenali.'));
