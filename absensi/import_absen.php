<?php
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000);
ini_set('session.gc_maxlifetime', 31536000);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$simplexlsx_path = file_exists(__DIR__ . '/../Classes/SimpleXLSX.php')
    ? __DIR__ . '/../Classes/SimpleXLSX.php'
    : (file_exists('Classes/SimpleXLSX.php') ? 'Classes/SimpleXLSX.php' : '../Classes/SimpleXLSX.php');
if (file_exists($simplexlsx_path)) {
    require_once $simplexlsx_path;
}

$koneksi_path = file_exists(__DIR__ . '/../config/koneksi.php')
    ? __DIR__ . '/../config/koneksi.php'
    : (file_exists('config/koneksi.php') ? 'config/koneksi.php' : '../config/koneksi.php');
include_once $koneksi_path;
cek_session_guru();

use Shuchkin\SimpleXLSX;

$is_validate_only = (isset($_GET['validate_only']) && $_GET['validate_only'] == '1');

function respond_import_error($message, $details = array(), $is_json = false)
{
    if ($is_json) {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'valid'   => false,
            'message' => $message,
            'details' => $details
        ));
        exit;
    }

    $full_msg = $message;
    if (!empty($details)) {
        $full_msg .= "\n- " . implode("\n- ", $details);
    }
    $safe_msg = addslashes(str_replace(array("\r", "\n"), "\\n", $full_msg));
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'>
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
    </head><body><script>
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Format Import Tidak Sesuai',
                html: '<div style=\"text-align:left; font-size:13px; white-space:pre-line;\">{$safe_msg}</div>',
                confirmButtonColor: '#d33',
                confirmButtonText: 'Kembali'
            }).then(function() { history.back(); });
        } else {
            alert('{$safe_msg}');
            history.back();
        }
    </script></body></html>";
    exit;
}

// ================= VALIDASI FILE UPLOAD =================
if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] !== 0) {
    respond_import_error('File belum dipilih atau gagal diunggah.', array(), $is_validate_only);
}

$filename_orig = $_FILES['excel_file']['name'];
$filename      = strtolower($filename_orig);
$ext           = strtolower(pathinfo($filename_orig, PATHINFO_EXTENSION));

if ($ext !== 'xlsx') {
    respond_import_error('Format file harus Excel (.xlsx). Silakan unduh template resmi terlebih dahulu.', array(), $is_validate_only);
}

if (strpos($filename, 'sub') !== false || strpos($filename, 'utama') !== false) {
    respond_import_error('File export tidak dapat langsung diimport. Silakan gunakan file dari tombol "Unduh Format".', array(), $is_validate_only);
}

if (!$is_validate_only && (!isset($_GET['tgl']) || empty($_GET['tgl']))) {
    respond_import_error('Tanggal tidak ditemukan!', array(), $is_validate_only);
}

$file           = $_FILES['excel_file']['tmp_name'];
$tanggal        = isset($_GET['tgl']) ? mysql_real_escape_string($_GET['tgl']) : '';
$kodejdwl_param = isset($_GET['kodejdwl']) ? mysql_real_escape_string($_GET['kodejdwl']) : '';
$jam_param      = isset($_GET['jam']) ? mysql_real_escape_string($_GET['jam']) : '';
$id_journal_param = isset($_GET['id_journal']) ? mysql_real_escape_string($_GET['id_journal']) : '';

// ================= HITUNG HEADER YANG DIHARAPKAN (SESUAI format_import_absen.php) =================
$expected_headers = array('kodejdwl', 'nisn', 'nama', 'kode_kehadiran');
$is_sub_expected  = false;
$sikap_set_exp    = false;
$pengetahuan_set_exp  = false;
$keterampilan_set_exp = false;

if ($id_journal_param !== '') {
    $j_exp = mysql_fetch_array(mysql_query("SELECT * FROM rb_journal_list WHERE id_journal='$id_journal_param' LIMIT 1"));
    if ($j_exp) {
        $is_sub_expected = isset($j_exp['id_parent_journal']) && $j_exp['id_parent_journal'] != '' && $j_exp['id_parent_journal'] != 0;
        if ($is_sub_expected) {
            $tujuan_exp = mysql_real_escape_string($j_exp['tujuan_pembelajaran']);
            $q_jdw_exp  = mysql_query("SELECT kodejdwl, tanggal FROM rb_journal_list WHERE tujuan_pembelajaran='$tujuan_exp'");
            $tot_d = 0; $sk_k = 0; $pg_k = 0; $kt_k = 0;
            while ($rj = mysql_fetch_assoc($q_jdw_exp)) {
                $q_ab = mysql_query("SELECT nilai_sikap, nilai_pengetahuan, nilai_keterampilan FROM rb_absensi_siswa WHERE kodejdwl='{$rj['kodejdwl']}' AND tanggal='{$rj['tanggal']}'");
                while ($ra = mysql_fetch_assoc($q_ab)) {
                    $tot_d++;
                    if (empty($ra['nilai_sikap']) || $ra['nilai_sikap'] == 0) $sk_k++;
                    if (empty($ra['nilai_pengetahuan']) || $ra['nilai_pengetahuan'] == 0) $pg_k++;
                    if (empty($ra['nilai_keterampilan']) || $ra['nilai_keterampilan'] == 0) $kt_k++;
                }
            }
            if ($tot_d > 0) {
                if ($sk_k != $tot_d) $sikap_set_exp = true;
                if ($pg_k != $tot_d) $pengetahuan_set_exp = true;
                if ($kt_k != $tot_d) $keterampilan_set_exp = true;
            }
        }
    }
}

if (!$is_sub_expected) {
    $expected_headers[] = 'nilai_pengetahuan';
    $expected_headers[] = 'nilai_keterampilan';
    $expected_headers[] = 'nilai_sikap';
} else {
    if (!$pengetahuan_set_exp)  $expected_headers[] = 'nilai_pengetahuan';
    if (!$keterampilan_set_exp) $expected_headers[] = 'nilai_keterampilan';
    if (!$sikap_set_exp)        $expected_headers[] = 'nilai_sikap';
}

$absensi_guru_done = false;

// ================= TAHUN AKADEMIK =================
$tahun = mysql_fetch_array(mysql_query("
SELECT * FROM rb_tahun_akademik 
ORDER BY id_tahun_akademik DESC LIMIT 1
"));
$id_tahun_akademik = $tahun['id_tahun_akademik'];

// ================= PARSE & VALIDASI KETAT =================
if ($xlsx = SimpleXLSX::parse($file)) {

    $rows = $xlsx->rows();
    if (count($rows) < 2) {
        respond_import_error('File Excel kosong atau tidak memiliki baris data siswa.', array(), $is_validate_only);
    }

    // Normalisasi header baris 1 (buang trailing kolom kosong)
    $raw_header = $rows[0];
    while (!empty($raw_header) && trim((string)end($raw_header)) === '') {
        array_pop($raw_header);
    }

    $normalized_header = array();
    foreach ($raw_header as $col) {
        $normalized_header[] = strtolower(str_replace(' ', '_', trim((string)$col)));
    }

    // Validasi kecocokan header persis dengan template resmi
    if ($normalized_header !== $expected_headers) {
        $details = array(
            'Header yang diharapkan: ' . implode(', ', $expected_headers),
            'Header pada file Anda: ' . (empty($normalized_header) ? '(kosong)' : implode(', ', $normalized_header)),
            'Pastikan Anda menggunakan file terbaru dari tombol "Unduh Format".'
        );
        respond_import_error('Format kolom Excel tidak sesuai dengan template absensi untuk pertemuan ini.', $details, $is_validate_only);
    }

    // Mapping header
    $map = array();
    foreach ($normalized_header as $idx => $col) {
        if ($col == 'kodejdwl')           $map['kodejdwl'] = $idx;
        if ($col == 'nisn')               $map['nisn'] = $idx;
        if ($col == 'kode_kehadiran')     $map['kehadiran'] = $idx;
        if ($col == 'nilai_sikap')        $map['sikap'] = $idx;
        if ($col == 'nilai_pengetahuan')  $map['pengetahuan'] = $idx;
        if ($col == 'nilai_keterampilan') $map['keterampilan'] = $idx;
    }

    // Validasi isi baris (kodejdwl, kehadiran, dan rentang nilai 0-100)
    $validation_errors = array();
    $total_siswa_rows  = 0;
    $filled_rows       = 0;
    $allowed_kehadiran = array('H', 'I', 'S', 'A');

    for ($r_i = 1; $r_i < count($rows); $r_i++) {
        $excel_row_num = $r_i + 1;
        $r_jdwl = isset($rows[$r_i][$map['kodejdwl']]) ? trim((string)$rows[$r_i][$map['kodejdwl']]) : '';
        $r_nisn = isset($rows[$r_i][$map['nisn']]) ? trim((string)$rows[$r_i][$map['nisn']]) : '';

        if ($r_jdwl === '' && $r_nisn === '') {
            continue;
        }
        $total_siswa_rows++;

        if ($kodejdwl_param !== '' && $r_jdwl !== '' && $r_jdwl != $kodejdwl_param) {
            $validation_errors[] = "Baris {$excel_row_num}: Kode jadwal di file ({$r_jdwl}) tidak cocok dengan jadwal ini ({$kodejdwl_param}).";
            if (count($validation_errors) >= 5) break;
        }

        $r_khd = isset($map['kehadiran'], $rows[$r_i][$map['kehadiran']]) ? strtoupper(trim((string)$rows[$r_i][$map['kehadiran']])) : '';
        if ($r_khd !== '' && !in_array($r_khd, $allowed_kehadiran, true)) {
            $validation_errors[] = "Baris {$excel_row_num}: Kode kehadiran '{$r_khd}' tidak valid (harus H, S, I, atau A).";
            if (count($validation_errors) >= 5) break;
        }

        $row_has_input = ($r_khd !== '');
        foreach (array('pengetahuan' => 'Nilai Pengetahuan', 'keterampilan' => 'Nilai Keterampilan', 'sikap' => 'Nilai Sikap') as $k_key => $k_label) {
            if (isset($map[$k_key])) {
                $v_raw = isset($rows[$r_i][$map[$k_key]]) ? trim((string)$rows[$r_i][$map[$k_key]]) : '';
                if ($v_raw !== '') {
                    if (!is_numeric($v_raw) || $v_raw < 0 || $v_raw > 100) {
                        $validation_errors[] = "Baris {$excel_row_num}: {$k_label} ('{$v_raw}') harus angka antara 0 sampai 100.";
                        if (count($validation_errors) >= 5) break 2;
                    } elseif ((float)$v_raw > 0) {
                        $row_has_input = true;
                    }
                }
            }
        }
        if ($row_has_input) {
            $filled_rows++;
        }
    }

    if ($total_siswa_rows === 0) {
        respond_import_error('Tidak ada baris data siswa di dalam file Excel.', array(), $is_validate_only);
    }

    if (!empty($validation_errors)) {
        respond_import_error('Ditemukan data tidak valid di dalam file Excel:', $validation_errors, $is_validate_only);
    }

    // Jika hanya pengecekan pre-import (AJAX), kembalikan hasil valid
    if ($is_validate_only) {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'valid'       => true,
            'message'     => "Format sesuai! Ditemukan {$total_siswa_rows} siswa ({$filled_rows} baris berisi kehadiran/nilai baru). Klik tombol Import untuk memproses.",
            'total_rows'  => $total_siswa_rows,
            'filled_rows' => $filled_rows
        ));
        exit;
    }

    // ================= LOOP =================
    for ($i = 1; $i < count($rows); $i++) {

        $kodejdwl = mysql_real_escape_string($rows[$i][$map['kodejdwl']]);
        $nisn     = mysql_real_escape_string($rows[$i][$map['nisn']]);

        if ($kodejdwl == '' || $nisn == '') continue;

        // ================= KEHADIRAN =================
        $kehadiran_raw = isset($map['kehadiran']) ? strtoupper(trim($rows[$i][$map['kehadiran']])) : '';
        $allowed = ['H','I','S','A'];
        $kehadiran_new = in_array($kehadiran_raw, $allowed) ? $kehadiran_raw : NULL;

        // ================= NILAI DINAMIS (VALIDASI 0 - 100) =================
        $sikap_raw = (isset($map['sikap']) && trim((string)$rows[$i][$map['sikap']]) !== '' && is_numeric($rows[$i][$map['sikap']]))
            ? max(0, min(100, (int)round($rows[$i][$map['sikap']]))) : NULL;

        $pengetahuan_raw = (isset($map['pengetahuan']) && trim((string)$rows[$i][$map['pengetahuan']]) !== '' && is_numeric($rows[$i][$map['pengetahuan']]))
            ? max(0, min(100, (int)round($rows[$i][$map['pengetahuan']]))) : NULL;

        $keterampilan_raw = (isset($map['keterampilan']) && trim((string)$rows[$i][$map['keterampilan']]) !== '' && is_numeric($rows[$i][$map['keterampilan']]))
            ? max(0, min(100, (int)round($rows[$i][$map['keterampilan']]))) : NULL;

        // Lewati baris yang benar-benar tidak diisi (kehadiran kosong & semua nilai kosong/default 0)
        $has_any_input = ($kehadiran_new !== NULL)
            || ($sikap_raw !== NULL && $sikap_raw > 0)
            || ($pengetahuan_raw !== NULL && $pengetahuan_raw > 0)
            || ($keterampilan_raw !== NULL && $keterampilan_raw > 0);

        if (!$has_any_input) {
            continue;
        }

        // ================= INSERT / UPDATE =================
        $cek = mysql_query("
            SELECT * FROM rb_absensi_siswa 
            WHERE kodejdwl='$kodejdwl' 
            AND nisn='$nisn' 
            AND tanggal='$tanggal'
        ");

        if (mysql_num_rows($cek) > 0) {
            $existing = mysql_fetch_assoc($cek);

            // Kehadiran: jangan timpa jika di Excel kosong; hanya timpa jika diisi (H/S/I/A)
            $kehadiran_final = ($kehadiran_new !== NULL)
                ? $kehadiran_new
                : (isset($existing['kode_kehadiran']) && $existing['kode_kehadiran'] !== '' ? $existing['kode_kehadiran'] : NULL);

            // Nilai: jangan timpa nilai lama (> 0) dengan sel kosong atau default 0;
            // hanya timpa jika di Excel diisi nilai > 0, atau jika nilai lama memang belum ada / 0
            $sikap_old        = (isset($existing['nilai_sikap']) && $existing['nilai_sikap'] !== '' && $existing['nilai_sikap'] !== NULL) ? (int)$existing['nilai_sikap'] : NULL;
            $pengetahuan_old  = (isset($existing['nilai_pengetahuan']) && $existing['nilai_pengetahuan'] !== '' && $existing['nilai_pengetahuan'] !== NULL) ? (int)$existing['nilai_pengetahuan'] : NULL;
            $keterampilan_old = (isset($existing['nilai_keterampilan']) && $existing['nilai_keterampilan'] !== '' && $existing['nilai_keterampilan'] !== NULL) ? (int)$existing['nilai_keterampilan'] : NULL;

            $sikap_val        = ($sikap_raw !== NULL && ($sikap_raw > 0 || $sikap_old === NULL || $sikap_old == 0)) ? $sikap_raw : $sikap_old;
            $pengetahuan_val  = ($pengetahuan_raw !== NULL && ($pengetahuan_raw > 0 || $pengetahuan_old === NULL || $pengetahuan_old == 0)) ? $pengetahuan_raw : $pengetahuan_old;
            $keterampilan_val = ($keterampilan_raw !== NULL && ($keterampilan_raw > 0 || $keterampilan_old === NULL || $keterampilan_old == 0)) ? $keterampilan_raw : $keterampilan_old;

            $kehadiran    = ($kehadiran_final !== NULL) ? "'" . mysql_real_escape_string($kehadiran_final) . "'" : "NULL";
            $sikap        = ($sikap_val !== NULL) ? "'$sikap_val'" : "NULL";
            $pengetahuan  = ($pengetahuan_val !== NULL) ? "'$pengetahuan_val'" : "NULL";
            $keterampilan = ($keterampilan_val !== NULL) ? "'$keterampilan_val'" : "NULL";

            // Hitung ulang total berdasarkan nilai final gabungan
            $total = 0; $count = 0;
            if ($sikap_val !== NULL) { $total += $sikap_val; $count++; }
            if ($pengetahuan_val !== NULL) { $total += $pengetahuan_val; $count++; }
            if ($keterampilan_val !== NULL) { $total += $keterampilan_val; $count++; }
            $total_nilai = $count > 0 ? round($total / $count) : 0;

            mysql_query("
                UPDATE rb_absensi_siswa SET
                    kode_kehadiran=$kehadiran,
                    nilai_sikap=$sikap,
                    nilai_pengetahuan=$pengetahuan,
                    nilai_keterampilan=$keterampilan,
                    total='$total_nilai',
                    id_tahun_akademik='$id_tahun_akademik'
                WHERE kodejdwl='$kodejdwl'
                AND nisn='$nisn'
                AND tanggal='$tanggal'
            ");

        } else {
            $sikap_val        = $sikap_raw;
            $pengetahuan_val  = $pengetahuan_raw;
            $keterampilan_val = $keterampilan_raw;

            $kehadiran    = ($kehadiran_new !== NULL) ? "'$kehadiran_new'" : "NULL";
            $sikap        = ($sikap_val !== NULL) ? "'$sikap_val'" : "NULL";
            $pengetahuan  = ($pengetahuan_val !== NULL) ? "'$pengetahuan_val'" : "NULL";
            $keterampilan = ($keterampilan_val !== NULL) ? "'$keterampilan_val'" : "NULL";

            $total = 0; $count = 0;
            if ($sikap_val !== NULL) { $total += $sikap_val; $count++; }
            if ($pengetahuan_val !== NULL) { $total += $pengetahuan_val; $count++; }
            if ($keterampilan_val !== NULL) { $total += $keterampilan_val; $count++; }
            $total_nilai = $count > 0 ? round($total / $count) : 0;

            mysql_query("
                INSERT INTO rb_absensi_siswa (
                    kodejdwl, nisn, kode_kehadiran,
                    nilai_sikap, nilai_pengetahuan, nilai_keterampilan,
                    total, tanggal, id_tahun_akademik, waktu_input
                ) VALUES (
                    '$kodejdwl',
                    '$nisn',
                    $kehadiran,
                    $sikap,
                    $pengetahuan,
                    $keterampilan,
                    '$total_nilai',
                    '$tanggal',
                    '$id_tahun_akademik',
                    NOW()
                )
            ");
        }

        // ================= UPDATE PARENT =================
        $j = mysql_fetch_array(mysql_query("
            SELECT * FROM rb_journal_list 
            WHERE kodejdwl='$kodejdwl' 
            AND tanggal='$tanggal'
        "));

        if ($j && $j['id_parent_journal']) {

            $parent = mysql_fetch_array(mysql_query("
                SELECT * FROM rb_journal_list 
                WHERE id_journal='".$j['id_parent_journal']."'
            "));

            if ($parent) {

                $parent_kode = $parent['kodejdwl'];
                $parent_tgl  = $parent['tanggal'];

                $cekParent = mysql_query("
                    SELECT * FROM rb_absensi_siswa 
                    WHERE kodejdwl='$parent_kode'
                    AND nisn='$nisn'
                    AND tanggal='$parent_tgl'
                ");

                if (mysql_num_rows($cekParent) > 0) {

                    $dataParent = mysql_fetch_array($cekParent);

                    $s_parent = $dataParent['nilai_sikap'];
                    $p_parent = $dataParent['nilai_pengetahuan'];
                    $k_parent = $dataParent['nilai_keterampilan'];

                    if ($sikap_raw !== NULL && ($sikap_raw > 0 || $s_parent === NULL || $s_parent == 0)) $s_parent = $sikap_raw;
                    if ($pengetahuan_raw !== NULL && ($pengetahuan_raw > 0 || $p_parent === NULL || $p_parent == 0)) $p_parent = $pengetahuan_raw;
                    if ($keterampilan_raw !== NULL && ($keterampilan_raw > 0 || $k_parent === NULL || $k_parent == 0)) $k_parent = $keterampilan_raw;

                    // total parent FIX
                    $tp = 0; $cp = 0;
                    if ($s_parent !== NULL) { $tp += $s_parent; $cp++; }
                    if ($p_parent !== NULL) { $tp += $p_parent; $cp++; }
                    if ($k_parent !== NULL) { $tp += $k_parent; $cp++; }

                    $total_parent = $cp > 0 ? round($tp / $cp) : 0;

                    mysql_query("
                        UPDATE rb_absensi_siswa SET
                            nilai_sikap=" . ($s_parent !== NULL ? "'$s_parent'" : "NULL") . ",
                            nilai_pengetahuan=" . ($p_parent !== NULL ? "'$p_parent'" : "NULL") . ",
                            nilai_keterampilan=" . ($k_parent !== NULL ? "'$k_parent'" : "NULL") . ",
                            total='$total_parent'
                        WHERE kodejdwl='$parent_kode'
                        AND nisn='$nisn'
                        AND tanggal='$parent_tgl'
                    ");
                }
            }
        }

        // ================= ABSENSI GURU =================
        if (!$absensi_guru_done) {

            $getGuru = mysql_fetch_array(mysql_query("
                SELECT nip FROM rb_jadwal_pelajaran 
                WHERE kodejdwl='$kodejdwl_param'
            "));

            $nip = isset($getGuru['nip']) ? $getGuru['nip'] : '';

            $cekGuru = mysql_query("
                SELECT * FROM rb_absensi_guru 
                WHERE kodejdwl='$kodejdwl_param' 
                AND tanggal='$tanggal'
            ");

            if (mysql_num_rows($cekGuru) == 0) {

                mysql_query("
                    INSERT INTO rb_absensi_guru VALUES (
                        NULL,
                        '$kodejdwl_param',
                        '$nip',
                        'Hadir',
                        '$jam_param',
                        '$tanggal',
                        NOW()
                    )
                ");
            }

            $absensi_guru_done = true;
        }
    }

    echo "<script>
    document.location='../index.php?view=rekapsrl&id=".$_GET['kode_kelas']."&kd=".$_GET['pelajaran']."&idjr=".$_GET['kodejdwl']."&tgl=".$_GET['tgl']."&jam=".$_GET['jam']."&tahun=".$_GET['tahun']."&id_journal=".$_GET['id_journal']."&absen=true';
    </script>";

} else {
    respond_import_error('File Excel rusak atau tidak bisa dibaca. Pastikan file adalah .xlsx asli dari tombol "Unduh Format".', array(), $is_validate_only);
}