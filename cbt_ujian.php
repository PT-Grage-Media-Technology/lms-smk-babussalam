<?php
// =====================================================================
// STANDALONE CBT EXAMBRO PAGE (1 soal per layar + anti pindah tab / un-fullscreen)
// Kompatibel PHP 5.6 & PHP 8.3 (Babussalam polyfill)
// =====================================================================
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000);
ini_set('session.gc_maxlifetime', 31536000);
@session_start();

require_once __DIR__ . '/config/koneksi.php';

$level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$sess_id = isset($_SESSION['id']) ? trim((string)$_SESSION['id']) : '';

if ($level !== 'siswa' || $sess_id === '') {
    header('Location: index.php');
    exit;
}

$idsoal     = isset($_GET['idsoal']) ? (int)$_GET['idsoal'] : 0;
$jdwl       = isset($_GET['jdwl']) ? (int)$_GET['jdwl'] : 0;
$kode_kelas = isset($_GET['kode_kelas']) ? trim((string)$_GET['kode_kelas']) : '';
$kd         = isset($_GET['kd']) ? trim((string)$_GET['kd']) : '';
$mode       = isset($_GET['mode']) ? strtolower(trim((string)$_GET['mode'])) : 'all';
if (!in_array($mode, array('all', 'pg', 'essai'))) {
    $mode = 'all';
}

$return_url = 'index.php?view=soal&act=listsoalsiswa&jdwl=' . $jdwl . '&kode_kelas=' . urlencode($kode_kelas) . '&kd=' . urlencode($kd);

// Ambil data siswa aktif
$sess_esc = mysql_real_escape_string($sess_id);
$q_sw = mysql_query("SELECT id_siswa, nisn, nama, kode_kelas FROM rb_siswa WHERE (nisn='$sess_esc' OR id_siswa='$sess_esc') LIMIT 1");
$siswa = $q_sw ? mysql_fetch_assoc($q_sw) : null;
if (!$siswa) {
    die('Data siswa tidak ditemukan.');
}
$nisn = trim(str_replace(array("\r", "\n"), '', (string)$siswa['nisn']));
$nisn_esc = mysql_real_escape_string($nisn);
if ($kode_kelas === '') {
    $kode_kelas = $siswa['kode_kelas'];
}

// Ambil info quiz
$q_quiz = mysql_query("SELECT q.*, k.kategori_quiz_ujian, mp.namamatapelajaran, kl.nama_kelas
                       FROM rb_quiz_ujian q
                       LEFT JOIN rb_kategori_quiz_ujian k ON q.id_kategori_quiz_ujian = k.id_kategori_quiz_ujian
                       LEFT JOIN rb_jadwal_pelajaran jp ON q.kodejdwl = jp.kodejdwl
                       LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                       LEFT JOIN rb_kelas kl ON jp.kode_kelas = kl.kode_kelas
                       WHERE q.id_quiz_ujian = '$idsoal' LIMIT 1");
$quiz = $q_quiz ? mysql_fetch_assoc($q_quiz) : null;
if (!$quiz) {
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Quiz Tidak Ditemukan</title></head><body style='font-family:sans-serif;text-align:center;padding:50px;'><h2>Quiz tidak ditemukan</h2><a href='" . htmlspecialchars($return_url) . "'>Kembali ke Daftar Quiz</a></body></html>";
    exit;
}

if ($jdwl <= 0) {
    $jdwl = (int)$quiz['kodejdwl'];
}

// ===== AJAX LOG PELANGGARAN CBT (PERSISTEN DI DATABASE) =====
if (isset($_GET['action']) && $_GET['action'] === 'log_violation' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $nisn_v = mysql_real_escape_string(trim(str_replace(array("\r", "\n"), '', (string)$nisn)));
    $alasan_v = isset($_POST['reason']) ? mysql_real_escape_string(substr(trim((string)$_POST['reason']), 0, 240)) : 'Pelanggaran ujian';
    $q_ex = mysql_query("SELECT id_log, jumlah_pelanggaran, is_blocked FROM rb_cbt_pelanggaran WHERE id_quiz='$idsoal' AND nisn='$nisn_v' LIMIT 1");
    $force_blk = (isset($_GET['force_block']) && $_GET['force_block'] === '1') ? 1 : 0;
    if ($q_ex && ($rex = mysql_fetch_assoc($q_ex))) {
        $new_cnt = (int)$rex['jumlah_pelanggaran'] + 1;
        $new_blk = ($force_blk === 1 || $new_cnt >= 3 || (int)$rex['is_blocked'] === 1) ? 1 : 0;
        mysql_query("UPDATE rb_cbt_pelanggaran SET jumlah_pelanggaran='$new_cnt', is_blocked='$new_blk', alasan_terakhir='$alasan_v', updated_at=NOW() WHERE id_log='" . (int)$rex['id_log'] . "'");
    } else {
        $new_cnt = 1;
        $new_blk = $force_blk;
        mysql_query("INSERT INTO rb_cbt_pelanggaran (id_quiz, kodejdwl, nisn, jumlah_pelanggaran, is_blocked, alasan_terakhir, updated_at) VALUES ('$idsoal', '$jdwl', '$nisn_v', 1, '$new_blk', '$alasan_v', NOW())");
    }
    echo json_encode(array('ok' => true, 'count' => $new_cnt, 'blocked' => ($new_blk === 1)));
    exit;
}

// Resolve return_url ke halaman Detail Pembelajaran pertemuan terkait (dipakai juga saat terblokir)
$q_j_ret = @mysql_query("SELECT id_journal, kodejdwl, tanggal, jam_ke FROM rb_journal_list WHERE id_quiz_ujian='$idsoal' LIMIT 1");
if ($q_j_ret && ($r_jr = mysql_fetch_assoc($q_j_ret))) {
    $return_url = 'index.php?view=home&act=detailpembelajaran&kodejdwl=' . (int)$r_jr['kodejdwl']
                . '&tanggal=' . urlencode($r_jr['tanggal'])
                . '&jam_ke=' . urlencode($r_jr['jam_ke'])
                . '&id_journal=' . (int)$r_jr['id_journal'];
}

// ===== CEK STATUS BLOKIR PELANGGARAN DI SERVER =====
$nisn_blk_esc = mysql_real_escape_string(trim(str_replace(array("\r", "\n"), '', (string)$nisn)));
$q_blk_chk = @mysql_query("SELECT jumlah_pelanggaran, is_blocked, alasan_terakhir FROM rb_cbt_pelanggaran WHERE id_quiz='$idsoal' AND nisn='$nisn_blk_esc' LIMIT 1");
$init_warn_count = 0;
if ($q_blk_chk && ($rbc = mysql_fetch_assoc($q_blk_chk))) {
    $init_warn_count = (int)$rbc['jumlah_pelanggaran'];
    if ((int)$rbc['is_blocked'] === 1) {
        $alasan_blk_txt = !empty($rbc['alasan_terakhir']) ? htmlspecialchars($rbc['alasan_terakhir']) : 'Melampaui batas pelanggaran (3/3)';
        echo "<!DOCTYPE html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Ujian Diblokir</title></head>
              <body style='font-family:sans-serif;background:#fef2f2;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px;'>
                <div style='background:#fff;border:2px solid #ef4444;border-radius:14px;max-width:460px;width:100%;padding:28px 24px;text-align:center;box-shadow:0 8px 24px rgba(239,68,68,0.15);'>
                  <h2 style='margin:0 0 10px;color:#b91c1c;'>Ujian Anda Diblokir</h2>
                  <p style='color:#334155;font-size:14px;line-height:1.6;margin:0 0 8px;'>
                    Terdeteksi pelanggaran ujian sebanyak <b>{$init_warn_count}x</b>.<br>
                    <small style='color:#64748b;'>Alasan terakhir: {$alasan_blk_txt}</small>
                  </p>
                  <p style='color:#475569;font-size:13px;margin:0 0 18px;'>Silakan hubungi <b>Guru Pengampu</b> untuk membuka blokir jika ingin melanjutkan.</p>
                  <a href='" . htmlspecialchars($return_url) . "' style='display:inline-block;background:#dc2626;color:#fff;text-decoration:none;padding:9px 20px;border-radius:6px;font-size:14px;font-weight:600;'>Kembali</a>
                </div>
              </body></html>";
        exit;
    }
}

// ===== CEK KEHADIRAN SISWA & WAKTU MULAI QUIZ =====
$q_j_abs = mysql_query("SELECT id_journal, kodejdwl, tanggal, jam_ke, waktu_mulai_quiz, waktu_selesai_quiz, durasi_quiz FROM rb_journal_list WHERE id_quiz_ujian='$idsoal' LIMIT 1");
if ($q_j_abs && ($r_ja = mysql_fetch_assoc($q_j_abs))) {
    $return_url = 'index.php?view=home&act=detailpembelajaran&kodejdwl=' . (int)$r_ja['kodejdwl']
                . '&tanggal=' . urlencode($r_ja['tanggal'])
                . '&jam_ke=' . urlencode($r_ja['jam_ke'])
                . '&id_journal=' . (int)$r_ja['id_journal'];
    // 1. Cek waktu mulai soal
    if (!empty($r_ja['waktu_mulai_quiz']) && $r_ja['waktu_mulai_quiz'] !== '0000-00-00 00:00:00') {
        $ts_mulai = strtotime($r_ja['waktu_mulai_quiz']);
        if ($ts_mulai && time() < $ts_mulai) {
            $wm_label = date('d-m-Y H:i', $ts_mulai) . ' WIB';
            echo "<!DOCTYPE html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Quiz Belum Dibuka</title></head>
                  <body style='font-family:sans-serif;background:#f1f5f9;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px;'>
                    <div style='background:#fff;border:1px solid #fde68a;border-radius:12px;max-width:460px;width:100%;padding:28px 24px;text-align:center;box-shadow:0 4px 16px rgba(0,0,0,0.06);'>
                      <h2 style='margin:0 0 10px;color:#b45309;'>Quiz Belum Dibuka</h2>
                      <p style='color:#334155;font-size:14px;line-height:1.6;margin:0 0 18px;'>
                        Soal quiz ini baru dapat dikerjakan mulai:<br><b>$wm_label</b>
                      </p>
                      <a href='" . htmlspecialchars($return_url) . "' style='display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:9px 18px;border-radius:6px;font-size:14px;font-weight:600;'>Kembali</a>
                    </div>
                  </body></html>";
            exit;
        }
    }
    // 2. Cek waktu tutup soal
    if (!empty($r_ja['waktu_selesai_quiz']) && $r_ja['waktu_selesai_quiz'] !== '0000-00-00 00:00:00') {
        $ts_tutup = strtotime($r_ja['waktu_selesai_quiz']);
        if ($ts_tutup && time() > $ts_tutup) {
            $wt_label = date('d-m-Y H:i', $ts_tutup) . ' WIB';
            echo "<!DOCTYPE html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Quiz Sudah Ditutup</title></head>
                  <body style='font-family:sans-serif;background:#fef2f2;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px;'>
                    <div style='background:#fff;border:1px solid #fecaca;border-radius:12px;max-width:460px;width:100%;padding:28px 24px;text-align:center;box-shadow:0 4px 16px rgba(0,0,0,0.06);'>
                      <h2 style='margin:0 0 10px;color:#b91c1c;'>Waktu Akses Quiz Berakhir</h2>
                      <p style='color:#334155;font-size:14px;line-height:1.6;margin:0 0 18px;'>
                        Soal quiz ini sudah ditutup pada:<br><b>$wt_label</b>
                      </p>
                      <a href='" . htmlspecialchars($return_url) . "' style='display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:9px 18px;border-radius:6px;font-size:14px;font-weight:600;'>Kembali</a>
                    </div>
                  </body></html>";
            exit;
        }
    }
    $j_kd = (int)$r_ja['kodejdwl'];
    $j_tg = mysql_real_escape_string($r_ja['tanggal']);
    $nisn_gate_esc = mysql_real_escape_string(trim(str_replace(array("\r", "\n"), '', (string)$nisn)));
    $q_ab_gate = mysql_query("SELECT kode_kehadiran FROM rb_absensi_siswa WHERE kodejdwl='$j_kd' AND tanggal='$j_tg' AND REPLACE(REPLACE(TRIM(nisn), '\\r', ''), '\\n', '')='$nisn_gate_esc' LIMIT 1");
    if ($q_ab_gate && ($r_abg = mysql_fetch_assoc($q_ab_gate))) {
        $kd_hdr = strtoupper(trim((string)$r_abg['kode_kehadiran']));
        if ($kd_hdr !== '' && $kd_hdr !== 'H') {
            $lbl_hdr = ($kd_hdr === 'I') ? 'Izin' : (($kd_hdr === 'S') ? 'Sakit' : (($kd_hdr === 'A') ? 'Alpha' : $kd_hdr));
            // Pastikan nilai quiz tercatat 0 bila belum ada
            $cek_nq0 = mysql_query("SELECT id_nilai FROM rb_nilai_quiz WHERE id_quiz='$idsoal' AND REPLACE(REPLACE(TRIM(nisn), '\\r', ''), '\\n', '')='$nisn_gate_esc' LIMIT 1");
            if (!$cek_nq0 || mysql_num_rows($cek_nq0) == 0) {
                $kat_0 = isset($quiz['id_kategori_quiz_ujian']) ? (int)$quiz['id_kategori_quiz_ujian'] : 0;
                @mysql_query("INSERT INTO rb_nilai_quiz (id_quiz, kodejdwl, kategori_quiz, nisn, nilai) VALUES ('$idsoal', '$j_kd', '$kat_0', '$nisn_gate_esc', '0')");
            }
            echo "<!DOCTYPE html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Akses Quiz Ditolak</title></head>
                  <body style='font-family:sans-serif;background:#f1f5f9;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px;'>
                    <div style='background:#fff;border:1px solid #fecaca;border-radius:12px;max-width:460px;width:100%;padding:28px 24px;text-align:center;box-shadow:0 4px 16px rgba(0,0,0,0.06);'>
                      <h2 style='margin:0 0 10px;color:#b91c1c;'>Tidak Dapat Mengerjakan Quiz</h2>
                      <p style='color:#334155;font-size:14px;line-height:1.6;margin:0 0 18px;'>
                        Status kehadiran Anda pada pertemuan ini tercatat <b>$lbl_hdr</b>.<br>
                        Siswa yang tidak hadir tidak dapat mengerjakan quiz dan memperoleh nilai <b>0</b>.
                      </p>
                      <a href='" . htmlspecialchars($return_url) . "' style='display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:9px 18px;border-radius:6px;font-size:14px;font-weight:600;'>Kembali</a>
                    </div>
                  </body></html>";
            exit;
        }
    }
}

// Ambil seluruh soal PG & Essay sesuai mode
$questions = array();
$pg_answer_key = array();
if ($mode === 'all' || $mode === 'pg') {
    $q_pg = mysql_query("SELECT * FROM rb_pertanyaan_objektif WHERE id_quiz_ujian='$idsoal' ORDER BY id_pertanyaan_objektif ASC");
    if ($q_pg) {
        while ($row = mysql_fetch_assoc($q_pg)) {
            $qid = (int)$row['id_pertanyaan_objektif'];
            $pg_answer_key[$qid] = strtoupper(trim((string)$row['kunci_jawaban']));
            $questions[] = array(
                'type'   => 'pg',
                'id'     => $qid,
                'text'   => (string)$row['pertanyaan_objektif'],
                'gambar' => isset($row['gambar']) ? (string)$row['gambar'] : '',
                'a'      => (string)$row['jawab_a'],
                'b'    => (string)$row['jawab_b'],
                'c'    => (string)$row['jawab_c'],
                'd'    => (string)$row['jawab_d'],
                'e'    => (string)$row['jawab_e']
            );
        }
    }
}
if ($mode === 'all' || $mode === 'essai') {
    $q_es = mysql_query("SELECT * FROM rb_pertanyaan_essai WHERE id_quiz_ujian='$idsoal' ORDER BY id_pertanyaan_essai ASC");
    if ($q_es) {
        while ($row = mysql_fetch_assoc($q_es)) {
            $questions[] = array(
                'type'   => 'essai',
                'id'     => (int)$row['id_pertanyaan_essai'],
                'text'   => (string)$row['pertanyaan_essai'],
                'gambar' => isset($row['gambar']) ? (string)$row['gambar'] : ''
            );
        }
    }
}

// Acak urutan soal secara deterministik per siswa (nomor tetap urut 1, 2, 3, ...)
if (count($questions) > 1) {
    $seed_val = abs(crc32(trim((string)$nisn) . '-' . $idsoal));
    mt_srand($seed_val);
    for ($si = count($questions) - 1; $si > 0; $si--) {
        $sj = mt_rand(0, $si);
        $tmp_q = $questions[$si];
        $questions[$si] = $questions[$sj];
        $questions[$sj] = $tmp_q;
    }
    mt_srand();
}

// =====================================================================
// PROSES SUBMIT JAWABAN (Normal POST / Auto-Submit Pelanggaran / Waktu Habis)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cbt_submit'])) {
    $is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $now_dt = date('Y-m-d H:i:s');
    $reason = isset($_POST['submit_reason']) ? trim((string)$_POST['submit_reason']) : 'manual';

    // Simpan seluruh jawaban Pilihan Ganda
    $pg_answered_map = array();
    if (isset($_POST['pg']) && is_array($_POST['pg'])) {
        foreach ($_POST['pg'] as $qid_raw => $ans_raw) {
            $qid = (int)$qid_raw;
            $ans = strtoupper(trim((string)$ans_raw));
            if ($qid <= 0 || !in_array($ans, array('A', 'B', 'C', 'D', 'E'))) continue;
            $pg_answered_map[$qid] = $ans;

            $cek = mysql_query("SELECT id_jawaban_objektif FROM rb_jawaban_objektif WHERE nisn='$nisn_esc' AND id_pertanyaan_objektif='$qid' LIMIT 1");
            $ans_esc = mysql_real_escape_string($ans);
            if ($cek && mysql_num_rows($cek) > 0) {
                $rc = mysql_fetch_assoc($cek);
                $cid = (int)$rc['id_jawaban_objektif'];
                mysql_query("UPDATE rb_jawaban_objektif SET jawaban='$ans_esc', waktu_objektif='$now_dt' WHERE id_jawaban_objektif='$cid'");
            } else {
                mysql_query("INSERT INTO rb_jawaban_objektif (nisn, id_pertanyaan_objektif, jawaban, waktu_objektif) VALUES ('$nisn_esc', '$qid', '$ans_esc', '$now_dt')");
            }
        }
    }

    // Pastikan setiap soal PG yang tidak dijawab tetap tercatat bila submit karena pelanggaran / waktu habis (opsional: skip kosong agar tidak merusak progress kecuali memang semua dijawab — di sini simpan nilai PG dari total soal)
    $pg_total = count($pg_answer_key);
    if ($pg_total > 0) {
        $q_all_ans = mysql_query("SELECT j.id_pertanyaan_objektif, j.jawaban
                                  FROM rb_jawaban_objektif j
                                  WHERE j.nisn='$nisn_esc'
                                    AND j.id_pertanyaan_objektif IN (" . implode(',', array_map('intval', array_keys($pg_answer_key))) . ")");
        $benar = 0;
        if ($q_all_ans) {
            while ($ar = mysql_fetch_assoc($q_all_ans)) {
                $aqid = (int)$ar['id_pertanyaan_objektif'];
                if (isset($pg_answer_key[$aqid]) && strtoupper(trim($ar['jawaban'])) === $pg_answer_key[$aqid]) {
                    $benar++;
                }
            }
        }
        $nilai_pg = (int)round(($benar / $pg_total) * 100);
        $kat_id = (int)$quiz['id_kategori_quiz_ujian'];
        $cek_nq = mysql_query("SELECT id_nilai FROM rb_nilai_quiz WHERE id_quiz='$idsoal' AND nisn='$nisn_esc' LIMIT 1");
        if ($cek_nq && mysql_num_rows($cek_nq) > 0) {
            $rn = mysql_fetch_assoc($cek_nq);
            $nid = (int)$rn['id_nilai'];
            mysql_query("UPDATE rb_nilai_quiz SET nilai='$nilai_pg' WHERE id_nilai='$nid'");
        } else {
            mysql_query("INSERT INTO rb_nilai_quiz (id_quiz, kodejdwl, kategori_quiz, nisn, nilai) VALUES ('$idsoal', '$jdwl', '$kat_id', '$nisn_esc', '$nilai_pg')");
        }

        // Auto-sync nilai Pilihan Ganda CBT ke rb_absensi_siswa sesuai jenis_nilai_quiz pada agenda mengajar
        $q_jl_sync = mysql_query("SELECT jl.id_journal, jl.kodejdwl, jl.tanggal, jl.jenis_nilai_quiz, jp.id_tahun_akademik
                                  FROM rb_journal_list jl
                                  LEFT JOIN rb_jadwal_pelajaran jp ON jl.kodejdwl = jp.kodejdwl
                                  WHERE jl.id_quiz_ujian = '$idsoal'
                                  LIMIT 1");
        if ($q_jl_sync && ($jl_sync = mysql_fetch_assoc($q_jl_sync))) {
            $jn_sync = strtolower(trim((string)$jl_sync['jenis_nilai_quiz']));
            if ($jn_sync === 'pengetahuan' || $jn_sync === 'keterampilan') {
                $sync_jdwl = (int)$jl_sync['kodejdwl'];
                $sync_tgl  = mysql_real_escape_string($jl_sync['tanggal']);
                $sync_thn  = (int)$jl_sync['id_tahun_akademik'];
                $col_target = ($jn_sync === 'keterampilan') ? 'nilai_keterampilan' : 'nilai_pengetahuan';

                $q_ab_ex = mysql_query("SELECT id_absensi_siswa, nilai_sikap, nilai_pengetahuan, nilai_keterampilan
                                        FROM rb_absensi_siswa
                                        WHERE kodejdwl='$sync_jdwl' AND tanggal='$sync_tgl'
                                          AND REPLACE(REPLACE(TRIM(nisn), '\\r', ''), '\\n', '')='$nisn_esc'
                                        LIMIT 1");
                if ($q_ab_ex && mysql_num_rows($q_ab_ex) > 0) {
                    $ab_ex = mysql_fetch_assoc($q_ab_ex);
                    $ab_id = (int)$ab_ex['id_absensi_siswa'];
                    $parts = array((float)$nilai_pg);
                    $sk_ex = trim((string)$ab_ex['nilai_sikap']);
                    if ($sk_ex !== '' && is_numeric($sk_ex) && (float)$sk_ex > 0) {
                        $parts[] = (float)$sk_ex;
                    }
                    $new_total = (int)round(array_sum($parts) / count($parts));
                    mysql_query("UPDATE rb_absensi_siswa
                                 SET $col_target = '$nilai_pg',
                                     total = '$new_total'
                                 WHERE id_absensi_siswa = '$ab_id'");
                } else {
                    $val_p = ($col_target === 'nilai_pengetahuan') ? "'$nilai_pg'" : "''";
                    $val_k = ($col_target === 'nilai_keterampilan') ? "'$nilai_pg'" : "''";
                    mysql_query("INSERT INTO rb_absensi_siswa
                                 (kodejdwl, nisn, kode_kehadiran, nilai_sikap, nilai_pengetahuan, nilai_keterampilan, total, tanggal, id_tahun_akademik, waktu_input)
                                 VALUES ('$sync_jdwl', '$nisn_esc', 'H', '', $val_p, $val_k, '$nilai_pg', '$sync_tgl', '$sync_thn', '$now_dt')");
                }
            }
        }
    }

    // Simpan seluruh jawaban Essay
    if (isset($_POST['essai']) && is_array($_POST['essai'])) {
        foreach ($_POST['essai'] as $eid_raw => $etxt_raw) {
            $eid = (int)$eid_raw;
            $etxt = trim((string)$etxt_raw);
            if ($eid <= 0 || $etxt === '') continue;
            $etxt_esc = mysql_real_escape_string($etxt);
            $cek_e = mysql_query("SELECT id_jawaban_essai FROM rb_jawaban_essai WHERE nisn='$nisn_esc' AND id_pertanyaan_essai='$eid' LIMIT 1");
            if ($cek_e && mysql_num_rows($cek_e) > 0) {
                $rce = mysql_fetch_assoc($cek_e);
                $eid_row = (int)$rce['id_jawaban_essai'];
                mysql_query("UPDATE rb_jawaban_essai SET jawaban_essai='$etxt_esc', waktu_tugas='$now_dt' WHERE id_jawaban_essai='$eid_row'");
            } else {
                mysql_query("INSERT INTO rb_jawaban_essai (nisn, id_pertanyaan_essai, jawaban_essai, waktu_tugas) VALUES ('$nisn_esc', '$eid', '$etxt_esc', '$now_dt')");
            }
        }
    }

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => true, 'redirect' => $return_url));
        exit;
    }

    $msg_title = ($reason === 'violation') ? 'Ujian Dihentikan!' : (($reason === 'timeout') ? 'Waktu Habis!' : 'Jawaban Tersimpan!');
    $msg_text = ($reason === 'violation')
        ? 'Anda melampaui batas peringatan ExamBro (pindah tab / keluar layar penuh). Seluruh jawaban yang sudah diisi telah disimpan otomatis.'
        : (($reason === 'timeout')
            ? 'Waktu pengerjaan telah berakhir. Jawaban Anda telah dikumpulkan otomatis.'
            : 'Terima kasih! Seluruh jawaban ujian Anda berhasil dikumpulkan dan tersimpan.');
    $msg_icon = ($reason === 'violation') ? 'error' : (($reason === 'timeout') ? 'warning' : 'success');
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?php echo htmlspecialchars($msg_title); ?></title>
      <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body style="margin:0; background:#0f172a; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;">
      <script>
        Swal.fire({
          icon: <?php echo json_encode($msg_icon); ?>,
          title: <?php echo json_encode($msg_title); ?>,
          text: <?php echo json_encode($msg_text); ?>,
          confirmButtonText: 'Kembali ke Daftar Quiz',
          confirmButtonColor: '#2563eb',
          allowOutsideClick: false
        }).then(function() {
          window.location.href = <?php echo json_encode($return_url); ?>;
        });
      </script>
    </body>
    </html>
    <?php
    exit;
}

// Cek sisa waktu & soal kosong
$batas_ts = strtotime($quiz['batas_waktu']);
$remaining_sec = ($batas_ts !== false) ? ($batas_ts - time()) : 3600;
$is_expired = ($remaining_sec <= 0);
if (count($questions) === 0) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Soal Belum Tersedia</title></head>
    <body style="margin:0; background:#f1f5f9; font-family:sans-serif; display:flex; align-items:center; justify-content:center; min-height:100vh; padding:20px;">
      <div style="background:#fff; border-radius:12px; padding:28px; max-width:420px; width:100%; text-align:center; box-shadow:0 8px 30px rgba(0,0,0,0.08);">
        <h2 style="margin:0 0 8px;">Soal Belum Tersedia</h2>
        <p style="color:#64748b; margin-bottom:20px;">Belum ada soal untuk quiz ini.</p>
        <a href="<?php echo htmlspecialchars($return_url); ?>" style="display:inline-block; background:#2563eb; color:#fff; padding:10px 20px; border-radius:8px; text-decoration:none; font-weight:600;">Kembali</a>
      </div>
    </body>
    </html>
    <?php
    exit;
}
if ($is_expired) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Waktu Habis</title></head>
    <body style="margin:0; background:#f1f5f9; font-family:sans-serif; display:flex; align-items:center; justify-content:center; min-height:100vh; padding:20px;">
      <div style="background:#fff; border-radius:12px; padding:28px; max-width:420px; width:100%; text-align:center; box-shadow:0 8px 30px rgba(0,0,0,0.08);">
        <h2 style="margin:0 0 8px; color:#dc2626;">Waktu Ujian Habis</h2>
        <p style="color:#64748b; margin-bottom:20px;">Batas waktu berakhir pada <?php echo htmlspecialchars($quiz['batas_waktu']); ?> WIB.</p>
        <a href="<?php echo htmlspecialchars($return_url); ?>" style="display:inline-block; background:#2563eb; color:#fff; padding:10px 20px; border-radius:8px; text-decoration:none; font-weight:600;">Kembali ke Daftar Quiz</a>
      </div>
    </body>
    </html>
    <?php
    exit;
}

// Muat jawaban tersimpan sebelumnya (jika ada) agar resume tetap mulus
$saved_pg = array();
$saved_es = array();
$q_spg = mysql_query("SELECT id_pertanyaan_objektif, jawaban FROM rb_jawaban_objektif WHERE nisn='$nisn_esc'");
if ($q_spg) {
    while ($r = mysql_fetch_assoc($q_spg)) {
        $saved_pg[(int)$r['id_pertanyaan_objektif']] = strtoupper(trim($r['jawaban']));
    }
}
$q_ses = mysql_query("SELECT id_pertanyaan_essai, jawaban_essai FROM rb_jawaban_essai WHERE nisn='$nisn_esc'");
if ($q_ses) {
    while ($r = mysql_fetch_assoc($q_ses)) {
        $saved_es[(int)$r['id_pertanyaan_essai']] = (string)$r['jawaban_essai'];
    }
}

$total_q = count($questions);
$quiz_title = !empty($quiz['keterangan']) ? $quiz['keterangan'] : 'Quiz CBT';
$mapel_lbl = !empty($quiz['namamatapelajaran']) ? $quiz['namamatapelajaran'] : 'CBT Exam';
$kelas_lbl = !empty($quiz['nama_kelas']) ? $quiz['nama_kelas'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
  <title>CBT Ujian — <?php echo htmlspecialchars($mapel_lbl); ?></title>
  <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.4.0/css/font-awesome.min.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    * { box-sizing: border-box; }
    html, body {
      margin: 0;
      padding: 0;
      background: #eef2f7;
      color: #1e293b;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      -webkit-user-select: none;
      user-select: none;
      min-height: 100vh;
    }
    textarea, input[type="text"] {
      -webkit-user-select: text;
      user-select: text;
    }
    .cbt-topbar {
      position: sticky;
      top: 0;
      z-index: 50;
      background: #ffffff;
      color: #0f172a;
      padding: max(12px, env(safe-area-inset-top, 12px)) 20px 12px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
      border-bottom: 1px solid #e2e8f0;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
    }
    .cbt-brand-sub { color: #64748b !important; }
    .cbt-timer { background: #eef2ff !important; color: #3730a3 !important; border: 1px solid #c7d2fe !important; }
    .cbt-brand {
      display: flex;
      flex-direction: column;
      gap: 2px;
      min-width: 0;
    }
    .cbt-brand-title {
      font-size: 15px;
      font-weight: 700;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: 55vw;
    }
    .cbt-brand-sub {
      font-size: 11.5px;
      color: #cbd5e1;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: 55vw;
    }
    .cbt-status-row {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }
    .cbt-pill {
      padding: 5px 11px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .cbt-pill-timer { background: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe; font-variant-numeric: tabular-nums; }
    .cbt-pill-timer.low { background: #dc2626; color: #fff; border-color: #b91c1c; animation: pulse 1s infinite; }
    .cbt-pill-clock { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; font-variant-numeric: tabular-nums; }
    .cbt-pill-battery { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-variant-numeric: tabular-nums; }
    .cbt-pill-battery.mid { background: #fffbeb; color: #b45309; border-color: #fde68a; }
    .cbt-pill-battery.low { background: #fee2e2; color: #b91c1c; border-color: #fecaca; }
    .cbt-pill-warn { background: #fef3c7; color: #92400e; }
    .cbt-pill-warn.danger { background: #fee2e2; color: #b91c1c; }
    @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.7} }

    .cbt-main {
      max-width: 860px;
      margin: 20px auto 34px;
      padding: 0 14px;
    }
    .cbt-progress-wrap {
      background: #fff;
      border: 1px solid #dbe3ec;
      border-radius: 10px;
      padding: 12px 14px;
      margin-bottom: 14px;
    }
    .cbt-progress-meta {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 12.5px;
      color: #475569;
      margin-bottom: 8px;
      font-weight: 600;
    }
    .cbt-nav-dots {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
    }
    .cbt-dot {
      width: 34px;
      height: 34px;
      border-radius: 7px;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      color: #334155;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.15s;
    }
    .cbt-dot:hover { border-color: #2563eb; color: #2563eb; }
    .cbt-dot.answered { background: #16a34a; border-color: #15803d; color: #fff; }
    .cbt-dot.active { background: #2563eb; border-color: #1d4ed8; color: #fff; box-shadow: 0 0 0 3px rgba(37,99,235,0.22); }

    .cbt-card {
      background: #fff;
      border: 1px solid #dbe3ec;
      border-radius: 12px;
      padding: 22px;
      box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
      display: none;
    }
    .cbt-card.active { display: block; }
    .cbt-q-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 8px;
      padding-bottom: 12px;
      margin-bottom: 16px;
      border-bottom: 1px dashed #cbd5e1;
    }
    .cbt-q-num {
      font-size: 14px;
      font-weight: 700;
      color: #1e3a8a;
    }
    .cbt-q-badge {
      font-size: 11px;
      font-weight: 700;
      padding: 3px 9px;
      border-radius: 999px;
      text-transform: uppercase;
    }
    .cbt-q-badge.pg { background: #dbeafe; color: #1d4ed8; }
    .cbt-q-badge.essai { background: #ffedd5; color: #c2410c; }
    .cbt-q-text {
      font-size: 16.5px;
      line-height: 1.55;
      color: #0f172a;
      margin-bottom: 18px;
      white-space: pre-line;
    }
    .cbt-options {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .cbt-opt {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 12px 14px;
      border: 1.5px solid #cbd5e1;
      border-radius: 10px;
      cursor: pointer;
      background: #fff;
      transition: all 0.15s;
    }
    .cbt-opt:hover { border-color: #60a5fa; background: #f8fbff; }
    .cbt-opt.selected { border-color: #2563eb; background: #eff6ff; box-shadow: 0 0 0 2px rgba(37,99,235,0.12); }
    .cbt-opt input[type="radio"] { display: none; }
    .cbt-opt-key {
      width: 28px;
      height: 28px;
      flex: 0 0 28px;
      border-radius: 50%;
      background: #e2e8f0;
      color: #334155;
      font-weight: 700;
      font-size: 13px;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .cbt-opt.selected .cbt-opt-key { background: #2563eb; color: #fff; }
    .cbt-opt-txt { font-size: 14.5px; line-height: 1.45; color: #1e293b; padding-top: 3px; }
    .cbt-textarea {
      width: 100%;
      min-height: 160px;
      border: 1.5px solid #cbd5e1;
      border-radius: 10px;
      padding: 12px 14px;
      font-size: 15px;
      line-height: 1.5;
      resize: vertical;
      outline: none;
    }
    .cbt-textarea:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,0.15); }

    .cbt-footer-nav {
      margin-top: 16px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }
    .cbt-btn {
      border: 0;
      border-radius: 8px;
      padding: 11px 18px;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 7px;
      transition: opacity 0.15s, transform 0.05s;
    }
    .cbt-btn:active { transform: scale(0.98); }
    .cbt-btn:disabled { opacity: 0.45; cursor: not-allowed; }
    .cbt-btn-prev { background: #e2e8f0; color: #1e293b; }
    .cbt-btn-next { background: #2563eb; color: #fff; }
    .cbt-btn-finish { background: #16a34a; color: #fff; }

    /* Overlay Mulai & Peringatan ExamBro */
    .cbt-overlay {
      position: fixed;
      inset: 0;
      z-index: 9999;
      background: rgba(15, 23, 42, 0.94);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    .cbt-overlay-box {
      background: #fff;
      color: #0f172a;
      max-width: 480px;
      width: 100%;
      border-radius: 14px;
      padding: 26px 24px;
      text-align: center;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
    }
    .cbt-overlay-icon {
      width: 64px;
      height: 64px;
      border-radius: 50%;
      margin: 0 auto 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 28px;
    }
    .cbt-overlay-icon.blue { background: #dbeafe; color: #1d4ed8; }
    .cbt-overlay-icon.red { background: #fee2e2; color: #dc2626; }
    .cbt-rules {
      text-align: left;
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      padding: 12px 14px 12px 28px;
      margin: 14px 0 18px;
      font-size: 13px;
      color: #334155;
      line-height: 1.55;
    }
    /* Layar putih instan saat terdeteksi screenshot / tarik notifikasi / print */
    #whiteShield {
      position: fixed;
      inset: 0;
      z-index: 999999;
      background: #ffffff;
      display: none;
    }
    .cbt-textarea.vk-active {
      border-color: #2563eb;
      box-shadow: 0 0 0 3px rgba(37,99,235,0.20);
      background: #ffffff;
    }
    .cbt-vk-trigger-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 8px;
      gap: 8px;
      flex-wrap: wrap;
    }
    .cbt-vk-hint {
      font-size: 12px;
      color: #64748b;
    }
    .cbt-vk-open-btn {
      background: #f1f5f9;
      color: #334155;
      border: 1px solid #cbd5e1;
      border-radius: 7px;
      padding: 6px 12px;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .cbt-vk-open-btn:hover { background: #e2e8f0; }

    /* Built-in CBT Virtual Keyboard (bebas clipboard / emoji / translate / toolbar OS) */
    body.vk-open { padding-bottom: 310px; }
    .cbt-vk {
      position: fixed;
      left: 0;
      right: 0;
      bottom: 0;
      z-index: 9000;
      background: #dde3ec;
      border-top: 1px solid #cbd5e1;
      box-shadow: 0 -6px 24px rgba(15, 23, 42, 0.14);
      padding: 6px 6px max(8px, env(safe-area-inset-bottom, 8px));
      display: none;
      -webkit-user-select: none;
      user-select: none;
      touch-action: manipulation;
    }
    .cbt-vk.open { display: block; }
    .cbt-vk-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      padding: 3px 6px 6px;
      max-width: 780px;
      margin: 0 auto;
    }
    .cbt-vk-preview {
      flex: 1;
      min-width: 0;
      background: #fff;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      padding: 4px 8px;
      font-size: 12.5px;
      color: #0f172a;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .cbt-vk-caret {
      display: inline-block;
      width: 1.5px;
      height: 13px;
      background: #2563eb;
      vertical-align: -2px;
      margin-left: 1px;
      animation: vkBlink 0.9s steps(1) infinite;
    }
    @keyframes vkBlink { 50% { opacity: 0; } }
    .cbt-vk-meta {
      font-size: 11px;
      color: #475569;
      font-weight: 600;
      white-space: nowrap;
    }
    .cbt-vk-close {
      background: #334155;
      color: #fff;
      border: 0;
      border-radius: 6px;
      padding: 5px 10px;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      white-space: nowrap;
    }
    .cbt-vk-rows {
      max-width: 780px;
      margin: 0 auto;
      display: flex;
      flex-direction: column;
      gap: 5px;
    }
    .cbt-vk-row {
      display: flex;
      justify-content: center;
      gap: 4px;
    }
    .cbt-vk-key {
      flex: 1;
      min-width: 0;
      height: 40px;
      border: 0;
      border-radius: 7px;
      background: #ffffff;
      color: #0f172a;
      font-size: 16px;
      font-weight: 600;
      font-family: inherit;
      box-shadow: 0 1px 0 #94a3b8;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 0 2px;
      -webkit-tap-highlight-color: transparent;
      touch-action: manipulation;
    }
    .cbt-vk-key:active {
      background: #cbd5e1;
      transform: translateY(1px);
    }
    .cbt-vk-key.num {
      height: 33px;
      font-size: 14px;
      background: #f1f5f9;
      color: #1e293b;
    }
    .cbt-vk-key.fn {
      flex: 1.45;
      background: #cbd5e1;
      color: #0f172a;
      font-size: 13.5px;
      font-weight: 700;
    }
    .cbt-vk-key.fn.active {
      background: #2563eb;
      color: #fff;
      box-shadow: 0 1px 0 #1d4ed8;
    }
    .cbt-vk-key.fn.caps-lock {
      background: #1e3a8a;
      color: #fff;
      box-shadow: 0 1px 0 #0f172a;
    }
    .cbt-vk-key.space {
      flex: 4.5;
      font-size: 13px;
      color: #475569;
    }
    .cbt-vk-key.enter {
      flex: 1.7;
      background: #2563eb;
      color: #fff;
      font-size: 13.5px;
      font-weight: 700;
      box-shadow: 0 1px 0 #1d4ed8;
    }
    .cbt-vk-key.del {
      flex: 1.5;
      background: #e2e8f0;
      color: #b91c1c;
      font-size: 16px;
    }
    .cbt-vk-row.indent { padding: 0 4.5%; }
    @media (max-width: 600px) {
      .cbt-vk-key { height: 42px; font-size: 15.5px; border-radius: 6px; }
      .cbt-vk-key.num { height: 34px; font-size: 13.5px; }
      .cbt-vk-row { gap: 3px; }
      body.vk-open { padding-bottom: 300px; }
    }
    @media print {
      html, body { background: #ffffff !important; margin: 0 !important; padding: 0 !important; }
      body > * { display: none !important; visibility: hidden !important; }
    }
    @media (hover: none) and (pointer: coarse) {
      .cbt-topbar { padding-top: max(30px, env(safe-area-inset-top, 30px)); }
    }
    @media (max-width: 600px) {
      .cbt-topbar { padding: max(28px, env(safe-area-inset-top, 28px)) 12px 10px; }
      .cbt-brand-title, .cbt-brand-sub { max-width: 100%; }
      .cbt-card { padding: 16px; }
      .cbt-q-text { font-size: 15px; }
      .cbt-footer-nav .cbt-btn { flex: 1 1 45%; justify-content: center; padding: 11px 10px; font-size: 13px; }
    }
  </style>
</head>
<body>

  <!-- Tirai putih polos saat terdeteksi screenshot / tarik notifikasi / pindah fokus -->
  <div id="whiteShield" aria-hidden="true"></div>

  <!-- Overlay Mulai Ujian (ExamBro) -->
  <div class="cbt-overlay" id="startOverlay">
    <div class="cbt-overlay-box">
      <div class="cbt-overlay-icon blue"><i class="fa fa-shield"></i></div>
      <h2 style="margin:0 0 6px; font-size:21px;">Mode Ujian CBT (ExamBro)</h2>
      <div style="color:#475569; font-size:13.5px; margin-bottom:4px;"><b><?php echo htmlspecialchars($mapel_lbl); ?></b><?php echo $kelas_lbl ? ' · ' . htmlspecialchars($kelas_lbl) : ''; ?></div>
      <div style="color:#64748b; font-size:12.5px;"><?php echo htmlspecialchars($quiz_title); ?> · <b><?php echo $total_q; ?> Soal</b></div>
      <ul class="cbt-rules">
        <li>Soal ditampilkan <b>1 soal per layar</b> agar lebih fokus.</li>
        <li>Saat dimulai, layar otomatis masuk ke <b>mode layar penuh (Fullscreen)</b>.</li>
        <li><b>Dilarang</b> berpindah tab, meminimalkan browser, atau keluar dari mode layar penuh.</li>
        <li>Setiap pelanggaran mendapat peringatan. Pada <b>peringatan ke-3</b>, ujian otomatis dihentikan &amp; jawaban disimpan.</li>
      </ul>
      <button type="button" id="btnStartExam" class="cbt-btn cbt-btn-next" style="width:100%; justify-content:center; padding:13px; font-size:15px;">
        <i class="fa fa-expand"></i> Mulai Ujian &amp; Layar Penuh
      </button>
      <div style="margin-top:12px;">
        <a href="<?php echo htmlspecialchars($return_url); ?>" style="color:#64748b; font-size:12.5px; text-decoration:none;">← Kembali ke Daftar Quiz</a>
      </div>
    </div>
  </div>

  <!-- Overlay Peringatan Pelanggaran ExamBro -->
  <div class="cbt-overlay" id="warnOverlay" style="display:none; background:rgba(127, 29, 29, 0.94);">
    <div class="cbt-overlay-box">
      <div class="cbt-overlay-icon red"><i class="fa fa-exclamation-triangle"></i></div>
      <h2 style="margin:0 0 6px; color:#b91c1c;">Peringatan!</h2>
      <p id="warnReason" style="font-size:14.5px; color:#1e293b; margin:8px 0; font-weight:600;"></p>
      <p style="font-size:13.5px; color:#475569; margin:0 0 18px;">
        Pelanggaran ke-<b id="warnCountText" style="color:#dc2626;">1</b> dari <b>3</b>.<br>
        Jika mencapai <b>3 pelanggaran</b>, ujian akan otomatis dikumpulkan dan ditutup.
      </p>
      <button type="button" id="btnResumeExam" class="cbt-btn cbt-btn-next" style="width:100%; justify-content:center; padding:12px; font-size:14.5px; background:#dc2626;">
        <i class="fa fa-expand"></i> Kembali ke Layar Penuh &amp; Lanjutkan
      </button>
    </div>
  </div>

  <!-- Top Bar Minimal Khusus Quiz -->
  <div class="cbt-topbar">
    <div class="cbt-brand">
      <div class="cbt-brand-title"><i class="fa fa-laptop"></i> <?php echo htmlspecialchars($mapel_lbl); ?><?php echo $kelas_lbl ? ' — ' . htmlspecialchars($kelas_lbl) : ''; ?></div>
      <div class="cbt-brand-sub"><?php echo htmlspecialchars($siswa['nama']); ?> · <?php echo htmlspecialchars($quiz_title); ?></div>
    </div>
    <div class="cbt-status-row">
      <span class="cbt-pill cbt-pill-clock" id="clockBadge" title="Jam sekarang"><i class="fa fa-clock-o"></i> <span id="clockText">--:--</span></span>
      <span class="cbt-pill cbt-pill-battery" id="batteryBadge" title="Baterai perangkat"><i class="fa fa-battery-half" id="batteryIcon"></i> <span id="batteryText">--%</span></span>
      <span class="cbt-pill cbt-pill-warn" id="warnBadge"><i class="fa fa-shield"></i> Peringatan: <span id="warnBadgeNum">0</span>/3</span>
      <span class="cbt-pill cbt-pill-timer" id="timerBadge" title="Sisa waktu ujian"><i class="fa fa-hourglass-half"></i> <span id="timerText">--:--</span></span>
    </div>
  </div>

  <!-- Konten Utama: 1 Soal Per Layar -->
  <div class="cbt-main">
    <div class="cbt-progress-wrap">
      <div class="cbt-progress-meta" style="align-items:center;">
        <span id="progressLabel">Soal 1 dari <?php echo $total_q; ?></span>
        <div style="display:flex; align-items:center; gap:10px;">
          <span id="answeredLabel">Terjawab: 0 / <?php echo $total_q; ?></span>
          <button type="button" id="btnToggleDaftarSoal" onclick="var vk=document.getElementById('cbtVirtualKeyboard');if(vk)vk.classList.remove('open');document.body.classList.remove('vk-open');var d=document.getElementById('daftarSoalModal'); d.style.display=(d.style.display==='flex'?'none':'flex');" style="background:#4f46e5; color:#fff; border:0; border-radius:6px; padding:5px 11px; font-size:12px; font-weight:600; cursor:pointer;">
            &#9783; Daftar Soal
          </button>
        </div>
      </div>
    </div>

    <!-- Modal / Drawer Daftar Soal (Standar CBT ExamBro — tersembunyi default) -->
    <div id="daftarSoalModal" onclick="if(event.target===this)this.style.display='none';" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:9998; align-items:center; justify-content:center; padding:16px;">
      <div style="background:#fff; border-radius:12px; max-width:520px; width:100%; max-height:80vh; display:flex; flex-direction:column; box-shadow:0 12px 32px rgba(0,0,0,0.22); overflow:hidden;">
        <div style="display:flex; align-items:center; justify-content:space-between; padding:12px 16px; border-bottom:1px solid #e2e8f0; background:#f8fafc;">
          <strong style="font-size:14px; color:#1e293b;">&#9783; Daftar Nomor Soal (<?php echo $total_q; ?> Soal)</strong>
          <button type="button" onclick="document.getElementById('daftarSoalModal').style.display='none';" style="background:#e2e8f0; border:0; border-radius:6px; width:28px; height:28px; font-size:16px; line-height:1; cursor:pointer; color:#334155;">&times;</button>
        </div>
        <div style="padding:10px 16px; display:flex; flex-wrap:wrap; gap:10px; font-size:11.5px; color:#475569; border-bottom:1px solid #f1f5f9;">
          <span><span style="display:inline-block;width:12px;height:12px;background:#4f46e5;border-radius:3px;vertical-align:middle;margin-right:4px;"></span>Aktif</span>
          <span><span style="display:inline-block;width:12px;height:12px;background:#10b981;border-radius:3px;vertical-align:middle;margin-right:4px;"></span>Terjawab</span>
          <span><span style="display:inline-block;width:12px;height:12px;background:#f59e0b;border-radius:3px;vertical-align:middle;margin-right:4px;"></span>Ragu-ragu</span>
          <span><span style="display:inline-block;width:12px;height:12px;background:#fff;border:1px solid #cbd5e1;border-radius:3px;vertical-align:middle;margin-right:4px;"></span>Belum Dijawab</span>
        </div>
        <div class="cbt-nav-dots" id="navDots" style="padding:14px 16px; overflow-y:auto; flex:1;" onclick="if(event.target.classList.contains('cbt-dot'))document.getElementById('daftarSoalModal').style.display='none';">
          <?php for ($di = 0; $di < $total_q; $di++): ?>
            <button type="button" class="cbt-dot <?php echo ($di === 0) ? 'active' : ''; ?>" data-idx="<?php echo $di; ?>"><?php echo ($di + 1); ?></button>
          <?php endfor; ?>
        </div>
      </div>
    </div>

    <form method="POST" action="" id="cbtForm">
      <input type="hidden" name="cbt_submit" value="1">
      <input type="hidden" name="submit_reason" id="submitReason" value="manual">

      <?php foreach ($questions as $qi => $q): ?>
        <div class="cbt-card <?php echo ($qi === 0) ? 'active' : ''; ?>" data-idx="<?php echo $qi; ?>" data-type="<?php echo $q['type']; ?>" data-qid="<?php echo $q['id']; ?>">
          <div class="cbt-q-header">
            <span class="cbt-q-num">Pertanyaan No. <?php echo ($qi + 1); ?></span>
            <span class="cbt-q-badge <?php echo $q['type']; ?>"><?php echo ($q['type'] === 'pg') ? 'Pilihan Ganda' : 'Essay'; ?></span>
          </div>

          <div class="cbt-q-text"><?php echo htmlspecialchars($q['text']); ?></div>
          <?php if (!empty($q['gambar']) && file_exists($q['gambar'])): ?>
            <div style="margin:10px 0 14px; text-align:center;">
              <img src="<?php echo htmlspecialchars($q['gambar'], ENT_QUOTES); ?>" alt="Gambar Soal" style="max-width:100%; max-height:340px; border-radius:8px; border:1px solid #e2e8f0; object-fit:contain;">
            </div>
          <?php endif; ?>

          <?php if ($q['type'] === 'pg'):
            $cur_ans = isset($saved_pg[$q['id']]) ? $saved_pg[$q['id']] : '';
            $opts = array('A' => $q['a'], 'B' => $q['b'], 'C' => $q['c'], 'D' => $q['d'], 'E' => $q['e']);
          ?>
            <div class="cbt-options">
              <?php foreach ($opts as $ok => $ov):
                if (trim($ov) === '' && $ok === 'E') continue;
                $is_sel = ($cur_ans === $ok);
              ?>
                <label class="cbt-opt <?php echo $is_sel ? 'selected' : ''; ?>">
                  <input type="radio" name="pg[<?php echo $q['id']; ?>]" value="<?php echo $ok; ?>" <?php echo $is_sel ? 'checked' : ''; ?>>
                  <span class="cbt-opt-key"><?php echo $ok; ?></span>
                  <span class="cbt-opt-txt"><?php echo htmlspecialchars($ov); ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          <?php else:
            $cur_es = isset($saved_es[$q['id']]) ? $saved_es[$q['id']] : '';
          ?>
            <textarea class="cbt-textarea" name="essai[<?php echo $q['id']; ?>]" placeholder="Ketuk di sini untuk menulis jawaban dengan Keyboard CBT..."><?php echo htmlspecialchars($cur_es); ?></textarea>
            <div class="cbt-vk-trigger-row">
              <span class="cbt-vk-hint"><i class="fa fa-keyboard-o"></i> Ketik menggunakan Keyboard CBT bawaan ujian</span>
              <button type="button" class="cbt-vk-open-btn" data-open-vk="1"><i class="fa fa-keyboard-o"></i> Buka Keyboard CBT</button>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <div class="cbt-footer-nav">
        <button type="button" class="cbt-btn cbt-btn-prev" id="btnPrev" disabled>
          <i class="fa fa-arrow-left"></i> Sebelumnya
        </button>
        <button type="button" class="cbt-btn" id="btnRagu" style="background:#f59e0b; color:#1f2937; border:1px solid #d97706;">
          <input type="checkbox" id="chkRagu" style="pointer-events:none; margin:0 5px 0 0; vertical-align:middle;"> Ragu-ragu
        </button>
        <button type="button" class="cbt-btn cbt-btn-next" id="btnNext">
          Berikutnya <i class="fa fa-arrow-right"></i>
        </button>
        <button type="button" class="cbt-btn cbt-btn-finish" id="btnFinish" style="<?php echo ($total_q === 1) ? '' : 'display:none;'; ?>">
          <i class="fa fa-check-circle"></i> Kumpulkan Jawaban
        </button>
      </div>
    </form>
  </div>

  <!-- Built-in CBT Virtual Keyboard -->
  <div class="cbt-vk" id="cbtVirtualKeyboard" aria-label="Keyboard Virtual CBT">
    <div class="cbt-vk-bar">
      <div class="cbt-vk-preview" id="vkPreviewWrap"><span id="vkPreview"></span><span class="cbt-vk-caret"></span></div>
      <span class="cbt-vk-meta" id="vkCharCount">0 kar</span>
      <button type="button" class="cbt-vk-close" id="vkBtnClose"><i class="fa fa-angle-down"></i> Tutup</button>
    </div>
    <div class="cbt-vk-rows" id="vkRows"></div>
  </div>

  <script>
  (function() {
    var totalQ = <?php echo (int)$total_q; ?>;
    var remaining = <?php echo max(1, (int)$remaining_sec); ?>;
    var MAX_WARN = 3;
    var curIdx = 0;
    var examStarted = false;
    var submitting = false;
    var warnCount = <?php echo (int)$init_warn_count; ?>;
    var lastWarnAt = 0;
    var warnOpen = false;
    var timerInterval = null;
    var whiteShield = document.getElementById('whiteShield');
    var shieldTimer = null;

    function showWhiteShield(holdMs) {
      if (!whiteShield) return;
      whiteShield.style.display = 'block';
      if (shieldTimer) {
        clearTimeout(shieldTimer);
        shieldTimer = null;
      }
      if (holdMs && holdMs > 0) {
        shieldTimer = setTimeout(function() {
          shieldTimer = null;
          if (document.visibilityState === 'visible' && document.hasFocus()) {
            whiteShield.style.display = 'none';
          }
        }, holdMs);
      }
    }

    function hideWhiteShieldIfFocused() {
      if (!whiteShield) return;
      if (document.visibilityState === 'visible' && document.hasFocus()) {
        if (shieldTimer) {
          clearTimeout(shieldTimer);
          shieldTimer = null;
        }
        whiteShield.style.display = 'none';
      }
    }

    function blankClipboard() {
      try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText('').catch(function() {});
        }
      } catch (e) {}
    }

    var cards = document.querySelectorAll('.cbt-card');
    var dots = document.querySelectorAll('.cbt-dot');
    var btnPrev = document.getElementById('btnPrev');
    var btnNext = document.getElementById('btnNext');
    var btnFinish = document.getElementById('btnFinish');
    var progressLabel = document.getElementById('progressLabel');
    var answeredLabel = document.getElementById('answeredLabel');
    var form = document.getElementById('cbtForm');
    var submitReason = document.getElementById('submitReason');
    var startOverlay = document.getElementById('startOverlay');
    var warnOverlay = document.getElementById('warnOverlay');
    var warnReason = document.getElementById('warnReason');
    var warnCountText = document.getElementById('warnCountText');
    var warnBadge = document.getElementById('warnBadge');
    var warnBadgeNum = document.getElementById('warnBadgeNum');
    var timerBadge = document.getElementById('timerBadge');
    var timerText = document.getElementById('timerText');

    function isCardAnswered(card) {
      var type = card.getAttribute('data-type');
      if (type === 'pg') {
        return card.querySelector('input[type="radio"]:checked') !== null;
      }
      var ta = card.querySelector('textarea');
      return ta && ta.value.trim() !== '';
    }

    var raguMap = {};
    var btnRagu = document.getElementById('btnRagu');
    var chkRagu = document.getElementById('chkRagu');
    if (btnRagu) {
      btnRagu.addEventListener('click', function() {
        raguMap[curIdx] = !raguMap[curIdx];
        updateProgress();
      });
    }

    function updateProgress() {
      var ansCount = 0;
      for (var i = 0; i < cards.length; i++) {
        var ans = isCardAnswered(cards[i]);
        if (ans) ansCount++;
        var isRagu = !!raguMap[i];
        dots[i].classList.toggle('answered', ans && !isRagu && i !== curIdx);
        dots[i].classList.toggle('active', i === curIdx);
        if (isRagu && i !== curIdx) {
          dots[i].style.background = '#f59e0b';
          dots[i].style.color = '#1f2937';
          dots[i].style.borderColor = '#d97706';
        } else {
          dots[i].style.background = '';
          dots[i].style.color = '';
          dots[i].style.borderColor = '';
        }
      }
      if (chkRagu) chkRagu.checked = !!raguMap[curIdx];
      if (btnRagu) btnRagu.style.boxShadow = raguMap[curIdx] ? '0 0 0 3px rgba(245,158,11,0.4)' : '';
      progressLabel.textContent = 'Soal ' + (curIdx + 1) + ' dari ' + totalQ;
      answeredLabel.textContent = 'Terjawab: ' + ansCount + ' / ' + totalQ;
      return ansCount;
    }

    function showQuestion(idx) {
      if (idx < 0 || idx >= totalQ) return;
      if (typeof closeVK === 'function') closeVK();
      curIdx = idx;
      for (var i = 0; i < cards.length; i++) {
        cards[i].classList.toggle('active', i === idx);
      }
      btnPrev.disabled = (idx === 0);
      if (idx === totalQ - 1) {
        btnNext.style.display = 'none';
        btnFinish.style.display = 'inline-flex';
      } else {
        btnNext.style.display = 'inline-flex';
        btnFinish.style.display = 'none';
      }
      updateProgress();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    for (var d = 0; d < dots.length; d++) {
      (function(index) {
        dots[index].addEventListener('click', function() { showQuestion(index); });
      })(d);
    }

    btnPrev.addEventListener('click', function() { showQuestion(curIdx - 1); });
    btnNext.addEventListener('click', function() { showQuestion(curIdx + 1); });

    // Pilihan ganda visual highlight
    var optLabels = document.querySelectorAll('.cbt-opt');
    for (var oi = 0; oi < optLabels.length; oi++) {
      optLabels[oi].addEventListener('click', function() {
        var parent = this.closest('.cbt-options');
        if (parent) {
          var siblings = parent.querySelectorAll('.cbt-opt');
          for (var s = 0; s < siblings.length; s++) siblings[s].classList.remove('selected');
        }
        this.classList.add('selected');
        var radio = this.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;
        updateProgress();
      });
    }

    // Update status terjawab untuk essay
    var tas = document.querySelectorAll('.cbt-textarea');
    for (var ti = 0; ti < tas.length; ti++) {
      tas[ti].addEventListener('input', updateProgress);
    }

    // ===== BUILT-IN CBT VIRTUAL KEYBOARD (Pengganti keyboard OS pada soal essay) =====
    var isTouchDevice = false;
    try {
      isTouchDevice = (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) ||
                      ('ontouchstart' in window && navigator.maxTouchPoints > 0);
    } catch (e) {}

    var vkEl = document.getElementById('cbtVirtualKeyboard');
    var vkRows = document.getElementById('vkRows');
    var vkPreview = document.getElementById('vkPreview');
    var vkCharCount = document.getElementById('vkCharCount');
    var vkBtnClose = document.getElementById('vkBtnClose');
    var activeTa = null;
    var vkMode = 'alpha'; // 'alpha' | 'sym'
    var vkShift = 0;      // 0: lower, 1: single upper, 2: caps lock
    var lastShiftTap = 0;
    var delHoldTimer = null;
    var delRepeatTimer = null;

    var VK_NUMS = ['1','2','3','4','5','6','7','8','9','0'];
    var VK_ALPHA_1 = ['q','w','e','r','t','y','u','i','o','p'];
    var VK_ALPHA_2 = ['a','s','d','f','g','h','j','k','l'];
    var VK_ALPHA_3 = ['z','x','c','v','b','n','m'];
    var VK_SYM_1 = ['+','-','=','×','÷','(',')','[',']','%'];
    var VK_SYM_2 = ['@','#','&','_',':',';','"','\'','/','\\'];
    var VK_SYM_3 = ['!','?','<','>','^','*','~'];

    function syncVKPreview() {
      if (!activeTa || !vkPreview || !vkCharCount) return;
      var val = activeTa.value || '';
      vkCharCount.textContent = val.length + ' kar';
      var pos = (typeof activeTa.selectionStart === 'number') ? activeTa.selectionStart : val.length;
      var head = val.slice(0, pos).replace(/\n/g, ' ↵ ');
      if (head.length > 48) head = '...' + head.slice(-48);
      vkPreview.textContent = head;
      var wrap = document.getElementById('vkPreviewWrap');
      if (wrap) wrap.scrollLeft = wrap.scrollWidth;
    }

    function commitTAChange(ta) {
      updateProgress();
      if (typeof saveDraftAnswers === 'function') saveDraftAnswers();
      syncVKPreview();
    }

    function insertTextAtCursor(text) {
      if (!activeTa) return;
      var ta = activeTa;
      var val = ta.value || '';
      var start = (typeof ta.selectionStart === 'number') ? ta.selectionStart : val.length;
      var end = (typeof ta.selectionEnd === 'number') ? ta.selectionEnd : val.length;
      ta.value = val.slice(0, start) + text + val.slice(end);
      var newPos = start + text.length;
      try { ta.setSelectionRange(newPos, newPos); } catch (e) {}
      if (vkShift === 1) {
        vkShift = 0;
        renderVK();
      }
      commitTAChange(ta);
    }

    function deleteAtCursor() {
      if (!activeTa) return;
      var ta = activeTa;
      var val = ta.value || '';
      var start = (typeof ta.selectionStart === 'number') ? ta.selectionStart : val.length;
      var end = (typeof ta.selectionEnd === 'number') ? ta.selectionEnd : val.length;
      if (start !== end) {
        ta.value = val.slice(0, start) + val.slice(end);
        try { ta.setSelectionRange(start, start); } catch (e) {}
      } else if (start > 0) {
        ta.value = val.slice(0, start - 1) + val.slice(end);
        var newPos = start - 1;
        try { ta.setSelectionRange(newPos, newPos); } catch (e) {}
      }
      commitTAChange(ta);
    }

    function stopDelRepeat() {
      if (delHoldTimer) { clearTimeout(delHoldTimer); delHoldTimer = null; }
      if (delRepeatTimer) { clearInterval(delRepeatTimer); delRepeatTimer = null; }
    }

    function makeKey(label, cls, onPress, isDelete) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'cbt-vk-key' + (cls ? ' ' + cls : '');
      btn.textContent = label;
      btn.setAttribute('tabindex', '-1');

      if (isDelete) {
        var startDel = function(e) {
          e.preventDefault();
          stopDelRepeat();
          deleteAtCursor();
          delHoldTimer = setTimeout(function() {
            delRepeatTimer = setInterval(deleteAtCursor, 65);
          }, 420);
        };
        if (window.PointerEvent) {
          btn.addEventListener('pointerdown', startDel);
          btn.addEventListener('pointerup', stopDelRepeat);
          btn.addEventListener('pointercancel', stopDelRepeat);
          btn.addEventListener('pointerleave', stopDelRepeat);
        } else {
          btn.addEventListener('touchstart', startDel);
          btn.addEventListener('touchend', stopDelRepeat);
          btn.addEventListener('touchcancel', stopDelRepeat);
          btn.addEventListener('mousedown', startDel);
          btn.addEventListener('mouseup', stopDelRepeat);
          btn.addEventListener('mouseleave', stopDelRepeat);
        }
      } else {
        var pressFn = function(e) {
          e.preventDefault();
          onPress();
        };
        if (window.PointerEvent) {
          btn.addEventListener('pointerdown', pressFn);
        } else {
          btn.addEventListener('touchstart', pressFn);
          btn.addEventListener('mousedown', pressFn);
        }
      }
      return btn;
    }

    function renderVK() {
      if (!vkRows) return;
      vkRows.innerHTML = '';

      // Baris 0: Angka 1-0
      var r0 = document.createElement('div');
      r0.className = 'cbt-vk-row';
      for (var ni = 0; ni < VK_NUMS.length; ni++) {
        (function(ch) {
          r0.appendChild(makeKey(ch, 'num', function() { insertTextAtCursor(ch); }));
        })(VK_NUMS[ni]);
      }
      vkRows.appendChild(r0);

      if (vkMode === 'alpha') {
        var r1 = document.createElement('div');
        r1.className = 'cbt-vk-row';
        for (var i1 = 0; i1 < VK_ALPHA_1.length; i1++) {
          (function(base) {
            var ch = vkShift > 0 ? base.toUpperCase() : base;
            r1.appendChild(makeKey(ch, '', function() { insertTextAtCursor(ch); }));
          })(VK_ALPHA_1[i1]);
        }
        vkRows.appendChild(r1);

        var r2 = document.createElement('div');
        r2.className = 'cbt-vk-row indent';
        for (var i2 = 0; i2 < VK_ALPHA_2.length; i2++) {
          (function(base) {
            var ch = vkShift > 0 ? base.toUpperCase() : base;
            r2.appendChild(makeKey(ch, '', function() { insertTextAtCursor(ch); }));
          })(VK_ALPHA_2[i2]);
        }
        vkRows.appendChild(r2);

        var r3 = document.createElement('div');
        r3.className = 'cbt-vk-row';
        var shiftCls = 'fn' + (vkShift === 1 ? ' active' : (vkShift === 2 ? ' caps-lock' : ''));
        var shiftLbl = (vkShift === 2) ? '⇪ CAPS' : '⇧';
        r3.appendChild(makeKey(shiftLbl, shiftCls, function() {
          var now = Date.now();
          if (vkShift === 2) {
            vkShift = 0;
          } else if (now - lastShiftTap < 360) {
            vkShift = 2;
          } else {
            vkShift = (vkShift === 0) ? 1 : 0;
          }
          lastShiftTap = now;
          renderVK();
        }));
        for (var i3 = 0; i3 < VK_ALPHA_3.length; i3++) {
          (function(base) {
            var ch = vkShift > 0 ? base.toUpperCase() : base;
            r3.appendChild(makeKey(ch, '', function() { insertTextAtCursor(ch); }));
          })(VK_ALPHA_3[i3]);
        }
        r3.appendChild(makeKey('⌫', 'del', null, true));
        vkRows.appendChild(r3);
      } else {
        var s1 = document.createElement('div');
        s1.className = 'cbt-vk-row';
        for (var j1 = 0; j1 < VK_SYM_1.length; j1++) {
          (function(ch) {
            s1.appendChild(makeKey(ch, '', function() { insertTextAtCursor(ch); }));
          })(VK_SYM_1[j1]);
        }
        vkRows.appendChild(s1);

        var s2 = document.createElement('div');
        s2.className = 'cbt-vk-row';
        for (var j2 = 0; j2 < VK_SYM_2.length; j2++) {
          (function(ch) {
            s2.appendChild(makeKey(ch, '', function() { insertTextAtCursor(ch); }));
          })(VK_SYM_2[j2]);
        }
        vkRows.appendChild(s2);

        var s3 = document.createElement('div');
        s3.className = 'cbt-vk-row';
        s3.appendChild(makeKey('ABC', 'fn', function() { vkMode = 'alpha'; renderVK(); }));
        for (var j3 = 0; j3 < VK_SYM_3.length; j3++) {
          (function(ch) {
            s3.appendChild(makeKey(ch, '', function() { insertTextAtCursor(ch); }));
          })(VK_SYM_3[j3]);
        }
        s3.appendChild(makeKey('⌫', 'del', null, true));
        vkRows.appendChild(s3);
      }

      // Baris 4: Mode, Koma, Spasi, Titik, Enter
      var r4 = document.createElement('div');
      r4.className = 'cbt-vk-row';
      r4.appendChild(makeKey(vkMode === 'alpha' ? '?123' : 'ABC', 'fn', function() {
        vkMode = (vkMode === 'alpha') ? 'sym' : 'alpha';
        renderVK();
      }));
      r4.appendChild(makeKey(',', '', function() { insertTextAtCursor(','); }));
      r4.appendChild(makeKey('Spasi', 'space', function() { insertTextAtCursor(' '); }));
      r4.appendChild(makeKey('.', '', function() { insertTextAtCursor('.'); }));
      r4.appendChild(makeKey('↵ Enter', 'enter', function() { insertTextAtCursor('\n'); }));
      vkRows.appendChild(r4);
    }

    function openVK(ta) {
      if (!ta || !vkEl) return;
      if (activeTa && activeTa !== ta) activeTa.classList.remove('vk-active');
      activeTa = ta;
      activeTa.classList.add('vk-active');
      if (!vkRows.hasChildNodes()) renderVK();
      vkEl.classList.add('open');
      document.body.classList.add('vk-open');
      syncVKPreview();
      setTimeout(function() {
        try {
          activeTa.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch (e) {}
      }, 60);
    }

    function closeVK() {
      stopDelRepeat();
      if (activeTa) {
        activeTa.classList.remove('vk-active');
        activeTa = null;
      }
      if (vkEl) vkEl.classList.remove('open');
      document.body.classList.remove('vk-open');
    }

    if (vkBtnClose) {
      vkBtnClose.addEventListener('click', closeVK);
    }

    // Pasang proteksi keyboard virtual pada seluruh textarea essay
    for (var tvi = 0; tvi < tas.length; tvi++) {
      (function(ta) {
        if (isTouchDevice) {
          // Matikan keyboard OS di HP/Tablet (tidak ada toolbar/clipboard/translate OS)
          ta.setAttribute('inputmode', 'none');
          ta.setAttribute('readonly', 'readonly');
          ta.setAttribute('autocomplete', 'off');
          ta.setAttribute('autocorrect', 'off');
          ta.setAttribute('autocapitalize', 'off');
          ta.setAttribute('spellcheck', 'false');
          ta.addEventListener('click', function() {
            openVK(ta);
            syncVKPreview();
          });
          ta.addEventListener('focus', function() {
            try { ta.blur(); } catch (e) {}
            openVK(ta);
          });
        } else {
          ta.addEventListener('input', function() {
            if (activeTa === ta) syncVKPreview();
          });
        }
      })(tas[tvi]);
    }

    // Tombol manual "Buka Keyboard CBT" (berguna di desktop maupun tablet)
    var vkOpenBtns = document.querySelectorAll('[data-open-vk="1"]');
    for (var vbi = 0; vbi < vkOpenBtns.length; vbi++) {
      vkOpenBtns[vbi].addEventListener('click', function() {
        var card = this.closest('.cbt-card');
        var ta = card ? card.querySelector('.cbt-textarea') : null;
        if (ta) openVK(ta);
      });
    }

    function forceSubmit(reason) {
      if (submitting) return;
      if (typeof closeVK === 'function') closeVK();
      submitting = true;
      examStarted = false;
      if (timerInterval) clearInterval(timerInterval);
      submitReason.value = reason || 'manual';
      form.submit();
    }

    btnFinish.addEventListener('click', function() {
      if (typeof closeVK === 'function') closeVK();
      var ans = updateProgress();
      var left = totalQ - ans;
      var msg = left > 0
        ? 'Masih ada ' + left + ' soal yang belum dijawab. Yakin ingin mengumpulkan sekarang?'
        : 'Semua soal (' + totalQ + '/' + totalQ + ') sudah terjawab. Kumpulkan jawaban sekarang?';
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: left > 0 ? 'warning' : 'question',
          title: 'Kumpulkan Jawaban?',
          text: msg,
          showCancelButton: true,
          confirmButtonColor: '#16a34a',
          cancelButtonColor: '#64748b',
          confirmButtonText: 'Ya, Kumpulkan',
          cancelButtonText: 'Periksa Lagi'
        }).then(function(res) {
          if (res.isConfirmed) forceSubmit('manual');
          else requestFS();
        });
      } else if (confirm(msg)) {
        forceSubmit('manual');
      }
    });

    function requestFS() {
      var el = document.documentElement;
      var fn = el.requestFullscreen || el.webkitRequestFullscreen || el.mozRequestFullScreen || el.msRequestFullscreen;
      if (fn) {
        try {
          var p = fn.call(el);
          if (p && p.catch) p.catch(function() {});
        } catch (e) {}
      }
    }

    function isFullscreen() {
      return !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement);
    }

    function triggerViolation(reasonText, withWhiteShield) {
      if (!examStarted || submitting) return;
      if (typeof closeVK === 'function') closeVK();
      if (withWhiteShield) {
        showWhiteShield(650);
      }
      var now = Date.now();
      if (now - lastWarnAt < 1500) return; // cegah double-trigger blur + visibilitychange + server log ganda
      lastWarnAt = now;

      try {
        var fd = new FormData();
        fd.append('reason', reasonText || 'Pelanggaran ujian');
        fetch('cbt_ujian.php?action=log_violation&idsoal=' + encodeURIComponent(<?php echo (int)$idsoal; ?>) + '&jdwl=' + encodeURIComponent(<?php echo (int)$jdwl; ?>), {
          method: 'POST',
          body: fd,
          credentials: 'same-origin'
        });
      } catch (e) {}

      warnCount++;
      warnBadgeNum.textContent = warnCount;
      if (warnCount >= 2) warnBadge.classList.add('danger');

      if (warnCount >= MAX_WARN) {
        warnOverlay.style.display = 'flex';
        warnReason.textContent = reasonText + ' — Batas peringatan tercapai. Ujian dihentikan & jawaban disimpan...';
        warnCountText.textContent = warnCount;
        document.getElementById('btnResumeExam').style.display = 'none';
        setTimeout(function() { forceSubmit('violation'); }, 900);
        return;
      }

      warnOpen = true;
      warnReason.textContent = reasonText;
      warnCountText.textContent = warnCount;
      warnOverlay.style.display = 'flex';
    }

    function formatTime(sec) {
      var h = Math.floor(sec / 3600);
      var m = Math.floor((sec % 3600) / 60);
      var s = sec % 60;
      var pad = function(n) { return n < 10 ? '0' + n : '' + n; };
      return (h > 0 ? pad(h) + ':' : '') + pad(m) + ':' + pad(s);
    }

    function updateLiveClock() {
      var el = document.getElementById('clockText');
      if (!el) return;
      var d = new Date();
      var pad = function(n) { return n < 10 ? '0' + n : '' + n; };
      el.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
    }
    updateLiveClock();
    setInterval(updateLiveClock, 1000);

    // Indikator Baterai Perangkat (Battery Status API — Android Chrome/Edge/dll)
    (function initBattery() {
      var badge = document.getElementById('batteryBadge');
      var txt = document.getElementById('batteryText');
      var icon = document.getElementById('batteryIcon');
      if (!badge || !txt || !icon) return;
      if (!navigator.getBattery) {
        txt.textContent = 'N/A';
        icon.className = 'fa fa-battery-half';
        badge.title = 'Persentase baterai hanya tersedia di Chrome/Edge (HTTPS)';
        return;
      }
      navigator.getBattery().then(function(bat) {
        function renderBat() {
          var pct = Math.round((bat.level || 0) * 100);
          badge.style.display = 'inline-flex';
          txt.textContent = pct + '%' + (bat.charging ? ' ⚡' : '');
          badge.classList.remove('mid', 'low');
          if (pct <= 20 && !bat.charging) badge.classList.add('low');
          else if (pct <= 50 && !bat.charging) badge.classList.add('mid');
          if (pct >= 85) icon.className = 'fa fa-battery-full';
          else if (pct >= 60) icon.className = 'fa fa-battery-three-quarters';
          else if (pct >= 35) icon.className = 'fa fa-battery-half';
          else if (pct >= 15) icon.className = 'fa fa-battery-quarter';
          else icon.className = 'fa fa-battery-empty';
        }
        renderBat();
        bat.addEventListener('levelchange', renderBat);
        bat.addEventListener('chargingchange', renderBat);
      }).catch(function() {});
    })();

    function startTimer() {
      timerText.textContent = formatTime(remaining);
      timerInterval = setInterval(function() {
        remaining--;
        if (remaining <= 0) {
          timerText.textContent = '00:00';
          forceSubmit('timeout');
          return;
        }
        timerText.textContent = formatTime(remaining);
        if (remaining <= 300) timerBadge.classList.add('low');
      }, 1000);
    }

    document.getElementById('btnStartExam').addEventListener('click', function() {
      requestFS();
      startOverlay.style.display = 'none';
      examStarted = true;
      startTimer();
      updateProgress();
    });

    document.getElementById('btnResumeExam').addEventListener('click', function() {
      warnOpen = false;
      warnOverlay.style.display = 'none';
      hideWhiteShieldIfFocused();
      requestFS();
    });

    // Tampilkan jumlah pelanggaran awal dari server
    if (warnCount > 0) {
      warnBadgeNum.textContent = warnCount;
      if (warnCount >= 2) warnBadge.classList.add('danger');
    }

    // Anti Back-Button ringan (1 state saja, aman untuk perangkat low-spec)
    try {
      history.pushState({ cbtLock: 1 }, '', window.location.href);
    } catch (e) {}
    window.addEventListener('popstate', function() {
      if (examStarted && !submitting) {
        try {
          history.pushState({ cbtLock: 1 }, '', window.location.href);
        } catch (e) {}
        triggerViolation('Terdeteksi menekan tombol Back / mencoba keluar dari halaman ujian!');
      }
    });
    window.addEventListener('beforeunload', function(e) {
      if (examStarted && !submitting) {
        saveDraftAnswers();
        e.preventDefault();
        e.returnValue = 'Ujian sedang berlangsung! Jangan keluar dari halaman ini.';
        return e.returnValue;
      }
    });

    // Simpan draft jawaban otomatis di localStorage agar tetap tersimpan saat di-unblokir guru
    var cbtDraftKey = 'cbt_draft_<?php echo (int)$idsoal; ?>_<?php echo preg_replace('/[^a-zA-Z0-9]/', '', (string)$nisn); ?>';
    function saveDraftAnswers() {
      try {
        var data = { pg: {}, essai: {} };
        var radios = document.querySelectorAll('#cbtForm input[type="radio"]:checked');
        for (var i = 0; i < radios.length; i++) data.pg[radios[i].name] = radios[i].value;
        var tas = document.querySelectorAll('#cbtForm textarea');
        for (var j = 0; j < tas.length; j++) data.essai[tas[j].name] = tas[j].value;
        localStorage.setItem(cbtDraftKey, JSON.stringify(data));
      } catch (e) {}
    }
    function restoreDraftAnswers() {
      try {
        var raw = localStorage.getItem(cbtDraftKey);
        if (!raw) return;
        var data = JSON.parse(raw);
        if (data.pg) {
          for (var name in data.pg) {
            var r = document.querySelector('#cbtForm input[type="radio"][name="' + name + '"][value="' + data.pg[name] + '"]');
            if (r) r.checked = true;
          }
        }
        if (data.essai) {
          for (var tname in data.essai) {
            var ta = document.querySelector('#cbtForm textarea[name="' + tname + '"]');
            if (ta && ta.value === '') ta.value = data.essai[tname];
          }
        }
        if (typeof updateProgress === 'function') updateProgress();
      } catch (e) {}
    }
    document.addEventListener('change', function(e) {
      if (e.target && e.target.closest && e.target.closest('#cbtForm')) saveDraftAnswers();
    });
    document.addEventListener('input', function(e) {
      if (e.target && e.target.tagName === 'TEXTAREA') saveDraftAnswers();
    });
    restoreDraftAnswers();

    // Bila siswa benar-benar meninggalkan halaman -> langsung blokir + simpan jawaban
    window.addEventListener('pagehide', function() {
      if (examStarted && !submitting) {
        saveDraftAnswers();
        try {
          var fd = new FormData();
          fd.append('reason', 'Keluar dari halaman ujian (Leave/Close Tab)');
          if (navigator.sendBeacon) {
            navigator.sendBeacon('cbt_ujian.php?action=log_violation&force_block=1&idsoal=<?php echo (int)$idsoal; ?>&jdwl=<?php echo (int)$jdwl; ?>', fd);
          }
        } catch (e) {}
      }
    });

    // Deteksi tarik panel notifikasi dari tepi atas layar & gestur screenshot 3+ jari (Mobile/Tablet)
    var topSwipeStartY = null;
    var topSwipeActive = false;
    document.addEventListener('touchstart', function(e) {
      if (!examStarted || submitting) return;
      if (e.touches && e.touches.length >= 3) {
        showWhiteShield(1200);
        blankClipboard();
        triggerViolation('Terdeteksi gestur screenshot (3 jari atau lebih)!', false);
        return;
      }
      if (e.touches && e.touches.length === 1) {
        var y = e.touches[0].clientY;
        if (y <= 38) {
          topSwipeStartY = y;
          topSwipeActive = true;
        } else {
          topSwipeStartY = null;
          topSwipeActive = false;
        }
      }
    }, { passive: true, capture: true });

    document.addEventListener('touchmove', function(e) {
      if (!examStarted || submitting || !topSwipeActive || topSwipeStartY === null) return;
      if (e.touches && e.touches.length >= 1) {
        var curY = e.touches[0].clientY;
        if (curY - topSwipeStartY >= 24) {
          topSwipeActive = false;
          topSwipeStartY = null;
          showWhiteShield(1000);
          triggerViolation('Terdeteksi menarik panel notifikasi dari atas layar!', false);
        }
      }
    }, { passive: true, capture: true });

    document.addEventListener('touchend', function() {
      topSwipeActive = false;
      topSwipeStartY = null;
    }, { passive: true });

    // Pantauan fokus ringan (400ms) untuk menangkap tarik notifikasi / overlay screenshot yang tidak memicu blur
    setInterval(function() {
      if (!examStarted || submitting) return;
      if (document.visibilityState !== 'visible' || !document.hasFocus()) {
        showWhiteShield(0);
        if (!warnOpen) {
          triggerViolation('Terdeteksi keluar fokus (menarik notifikasi / overlay / screenshot)!', false);
        }
      } else if (!shieldTimer) {
        hideWhiteShieldIfFocused();
      }
    }, 400);

    // Deteksi Floating Window / Split Screen di Mobile
    var initScreenW = window.innerWidth;
    var initScreenH = window.innerHeight;
    function checkFloatingWindow() {
      if (!examStarted || submitting) return;
      var wRatio = initScreenW > 0 ? (window.innerWidth / initScreenW) : 1;
      var hRatio = initScreenH > 0 ? (window.innerHeight / initScreenH) : 1;
      if (wRatio < 0.78 || (hRatio < 0.65 && document.activeElement && document.activeElement.tagName !== 'TEXTAREA' && document.activeElement.tagName !== 'INPUT')) {
        triggerViolation('Terdeteksi membuka Floating Window / Split Screen!');
      }
    }
    window.addEventListener('resize', checkFloatingWindow);
    if (window.visualViewport) {
      window.visualViewport.addEventListener('resize', checkFloatingWindow);
    }

    // Blokir klik kanan, seleksi, drag gambar, copy/paste, dan shortcut curang
    document.addEventListener('contextmenu', function(e) { if (examStarted) e.preventDefault(); });
    document.addEventListener('copy', function(e) { if (examStarted) e.preventDefault(); });
    document.addEventListener('cut', function(e) { if (examStarted) e.preventDefault(); });
    document.addEventListener('selectstart', function(e) {
      if (examStarted && e.target && e.target.tagName !== 'TEXTAREA' && e.target.tagName !== 'INPUT') e.preventDefault();
    });
    document.addEventListener('dragstart', function(e) { if (examStarted) e.preventDefault(); });
    document.addEventListener('keydown', function(e) {
      if (!examStarted) return;
      var k = (e.key || '').toLowerCase();
      if (e.key === 'F12' || (e.ctrlKey && (k === 'c' || k === 'v' || k === 'u' || k === 't' || k === 'n' || k === 'w' || (e.shiftKey && (k === 'i' || k === 'j'))))) {
        e.preventDefault();
        if (k === 't' || k === 'n' || k === 'w') {
          triggerViolation('Terdeteksi mencoba membuka tab/jendela baru (' + k.toUpperCase() + ')!');
        }
      }
    });

    // ExamBro monitoring events
    document.addEventListener('visibilitychange', function() {
      if (!examStarted) return;
      if (document.visibilityState !== 'visible') {
        showWhiteShield(0);
        triggerViolation('Terdeteksi berpindah tab / meminimalkan browser / membuka notifikasi!', false);
      } else {
        hideWhiteShieldIfFocused();
      }
    });
    window.addEventListener('blur', function() {
      if (!examStarted || submitting) return;
      showWhiteShield(0);
      if (!warnOpen) {
        triggerViolation('Terdeteksi keluar dari jendela ujian (notifikasi / screenshot / pindah aplikasi)!', false);
      }
    });
    window.addEventListener('focus', function() {
      if (!examStarted) return;
      hideWhiteShieldIfFocused();
    });
    ['fullscreenchange', 'webkitfullscreenchange', 'mozfullscreenchange', 'MSFullscreenChange'].forEach(function(ev) {
      document.addEventListener(ev, function() {
        if (examStarted && !isFullscreen() && !submitting) {
          triggerViolation('Terdeteksi keluar dari mode layar penuh (un-fullscreen)!', true);
        }
      });
    });

    // Blokir PrintScreen, shortcut screenshot OS, Print, DevTools, dan tab baru
    function handleForbiddenKeys(e) {
      if (!examStarted) return;
      var k = e.key || '';
      var kl = k.toLowerCase();
      var code = e.keyCode || e.which || 0;
      var ctrl = e.ctrlKey || e.metaKey;

      if (k === 'PrintScreen' || code === 44) {
        e.preventDefault();
        showWhiteShield(1500);
        blankClipboard();
        triggerViolation('Terdeteksi menekan tombol PrintScreen / Screenshot!', false);
        return;
      }
      if ((ctrl && e.shiftKey && (kl === 's' || kl === '3' || kl === '4' || kl === '5')) || (e.metaKey && e.shiftKey && /^[345s]$/i.test(k))) {
        e.preventDefault();
        showWhiteShield(1500);
        blankClipboard();
        triggerViolation('Terdeteksi shortcut screenshot layar!', false);
        return;
      }
      if (ctrl && kl === 'p') {
        e.preventDefault();
        showWhiteShield(1200);
        triggerViolation('Mencetak / Print halaman soal dilarang selama ujian!', false);
        return;
      }
      if (k === 'F12' || (ctrl && e.shiftKey && /^[ijc]$/i.test(k))) {
        e.preventDefault();
        triggerViolation('Membuka Developer Tools dilarang selama ujian!');
        return;
      }
      if (ctrl && /^[twnru]$/i.test(k)) {
        e.preventDefault();
        triggerViolation('Shortcut keyboard terlarang terdeteksi (Ctrl+' + k.toUpperCase() + ')!');
      }
    }
    window.addEventListener('keydown', handleForbiddenKeys, true);
    window.addEventListener('keyup', function(e) {
      if (!examStarted) return;
      if ((e.key || '') === 'PrintScreen' || (e.keyCode || e.which || 0) === 44) {
        showWhiteShield(1500);
        blankClipboard();
        triggerViolation('Terdeteksi menekan tombol PrintScreen / Screenshot!', false);
      }
    }, true);

    // Blokir klik kanan, copy/cut/paste, drag gambar
    ['contextmenu', 'copy', 'cut', 'paste', 'dragstart'].forEach(function(ev) {
      document.addEventListener(ev, function(e) {
        if (!examStarted) return;
        var tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
        if ((ev === 'copy' || ev === 'cut' || ev === 'paste') && tag === 'textarea') {
          e.preventDefault();
          triggerViolation('Copy / Paste tidak diperbolehkan selama ujian!');
          return;
        }
        e.preventDefault();
      }, true);
    });

    updateProgress();
  })();
  </script>
</body>
</html>

