<?php
//date_default_timezone_set('Asia/Jakarta'); // PHP 6 mengharuskan penyebutan timezone.
$seminggu = array("Minggu","Senin","Selasa","Rabu","Kamis","Jumat","Sabtu");
$hari = date("w");
$hari_ini = $seminggu[$hari];

$tgl_sekarang = date("Ymd");
$tgl_cetak = date("j F Y");
$tgl_skrg     = date("d");
$bln_sekarang = date("m");
$thn_sekarang = date("Y");
$jam_sekarang = date("H:i:s");

$nama_bln=array(1=> "Januari", "Februari", "Maret", "April", "Mei", 
                    "Juni", "Juli", "Agustus", "September", 
                    "Oktober", "November", "Desember");

if (!function_exists('is_video_or_audio_file')) {
    function is_video_or_audio_file($filename, $tmp_path = '') {
        if (empty($filename)) return false;
        
        $forbidden_ext = array(
            'mp4', 'mkv', 'avi', 'mov', 'wmv', 'flv', 'webm', '3gp', 'm4v', 'mpg', 'mpeg',
            'mp3', 'wav', 'ogg', 'm4a', 'flac', 'aac', 'wma', 'mid', 'midi', 'opus', 'amr', 'aiff'
        );
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($ext, $forbidden_ext)) {
            return true;
        }
        
        if (!empty($tmp_path) && file_exists($tmp_path) && function_exists('mime_content_type')) {
            $mime = @mime_content_type($tmp_path);
            if ($mime && (strpos($mime, 'video/') === 0 || strpos($mime, 'audio/') === 0)) {
                return true;
            }
        }
        
        return false;
    }
}

if (!function_exists('show_sweetalert_error')) {
    function show_sweetalert_error($title, $message) {
        echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>" . htmlspecialchars($title) . "</title>";
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
        echo "</head><body style='background:#f4f6f9; font-family:sans-serif;'>";
        echo "<script>
            window.onload = function() {
                Swal.fire({
                    icon: 'error',
                    title: '" . addslashes($title) . "',
                    text: '" . addslashes($message) . "',
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'OK'
                }).then(function() {
                    window.history.back();
                });
            };
        </script>";
        echo "</body></html>";
        exit;
    }
}

if (!function_exists('show_sweetalert_success')) {
    function show_sweetalert_success($title, $message, $redirect_url = '') {
        echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>" . htmlspecialchars($title) . "</title>";
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
        echo "</head><body style='background:#f4f6f9; font-family:sans-serif;'>";
        echo "<script>
            window.onload = function() {
                Swal.fire({
                    icon: 'success',
                    title: '" . addslashes($title) . "',
                    text: '" . addslashes($message) . "',
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'OK'
                }).then(function() {
                    " . (!empty($redirect_url) ? "window.location='" . addslashes($redirect_url) . "';" : "window.history.back();") . "
                });
            };
        </script>";
        echo "</body></html>";
        exit;
    }
}

if (!function_exists('show_sweetalert_warning')) {
    function show_sweetalert_warning($title, $message, $redirect_url = '') {
        echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>" . htmlspecialchars($title) . "</title>";
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>";
        echo "</head><body style='background:#f4f6f9; font-family:sans-serif;'>";
        echo "<script>
            window.onload = function() {
                Swal.fire({
                    icon: 'warning',
                    title: '" . addslashes($title) . "',
                    text: '" . addslashes($message) . "',
                    confirmButtonColor: '#f39c12',
                    confirmButtonText: 'OK'
                }).then(function() {
                    " . (!empty($redirect_url) ? "window.location='" . addslashes($redirect_url) . "';" : "window.history.back();") . "
                });
            };
        </script>";
        echo "</body></html>";
        exit;
    }
}

if (!function_exists('cascade_update_nisn')) {
    /**
     * Memperbarui NISN siswa di seluruh tabel relasi (hanya UPDATE, tidak ada DELETE).
     *
     * @param string $nisn_lama
     * @param string $nisn_baru
     * @return array ['updated_tables' => int, 'total_rows' => int, 'errors' => array]
     */
    function cascade_update_nisn($nisn_lama, $nisn_baru) {
        $result = array(
            'updated_tables' => 0,
            'total_rows'     => 0,
            'errors'         => array()
        );

        $nisn_lama = trim((string)$nisn_lama);
        $nisn_baru = trim((string)$nisn_baru);

        if ($nisn_lama === '' || $nisn_baru === '' || $nisn_lama === $nisn_baru) {
            return $result;
        }

        // Pastikan proses tidak terpotong di tengah jalan pada tabel besar
        @ignore_user_abort(true);
        @set_time_limit(180);

        $old_esc = mysql_real_escape_string($nisn_lama);
        $new_esc = mysql_real_escape_string($nisn_baru);

        // Daftar tabel yang tersedia di database aktif agar aman di semua environment
        $existing_tables = array();
        $q_tables = mysql_query("SHOW TABLES");
        if ($q_tables) {
            while ($row = mysql_fetch_row($q_tables)) {
                $existing_tables[$row[0]] = true;
            }
        }

        // 1. Tabel standar dengan kolom tunggal `nisn` (tipe varchar) — 31 tabel
        $standard_tables = array(
            // Absensi
            'rb_absensi_siswa',
            'rb_absensi_kegiatan_siswa',
            'rb_absen_ekstrakulikuler',
            // Nilai, Raport & Riwayat Kelas
            'rb_nilai_pengetahuan',
            'rb_nilai_keterampilan',
            'rb_nilai_sikap',
            'rb_nilai_sikap_semester',
            'rb_nilai_uts',
            'rb_nilai_sas',
            'rb_nilai_srl',
            'rb_nilai_quiz',
            'rb_nilai_extrakulikuler',
            'rb_nilai_prestasi',
            'rb_nilai_pertanyaan_essai',
            'rb_arsip_rapot',
            'rb_arsip_nilai_pengetahuan',
            'rb_arsip_nilai_eskul',
            'rb_riwayat_kelas_siswa',
            // E-Learning & Quiz
            'rb_elearning_jawab',
            'rb_jawaban_objektif',
            'rb_jawaban_essai',
            // Ekstrakurikuler & PKL
            'rb_anggota_ekstrakulikuler',
            'rb_anggota_kelompok_pkl',
            'kehadiran_pkl',
            'raport_pkl',
            'detail_raport_pkl',
            // BK, Poin, Tagihan & Lainnya
            'konsul_wakel_bk',
            'perhitungan_poin',
            'tindakan_batas_poin',
            'tagihan_siswa',
            'siswas'
        );

        foreach ($standard_tables as $table) {
            if (!isset($existing_tables[$table])) {
                continue;
            }
            $ok = mysql_query("UPDATE `$table` SET `nisn` = '$new_esc' WHERE `nisn` = '$old_esc'");
            if ($ok) {
                $aff = mysql_affected_rows();
                if ($aff > 0) {
                    $result['updated_tables']++;
                    $result['total_rows'] += $aff;
                }
            } else {
                $result['errors'][] = "$table: " . mysql_error();
            }
        }

        // 2. Tabel `rb_pertanyaan_penilaian_jawab` (2 kolom: `nisn` dan `nisn_teman`)
        if (isset($existing_tables['rb_pertanyaan_penilaian_jawab'])) {
            $aff_ppj = 0;
            $ok1 = mysql_query("UPDATE `rb_pertanyaan_penilaian_jawab` SET `nisn` = '$new_esc' WHERE `nisn` = '$old_esc'");
            if ($ok1) {
                $aff_ppj += max(0, mysql_affected_rows());
            } else {
                $result['errors'][] = "rb_pertanyaan_penilaian_jawab(nisn): " . mysql_error();
            }
            $ok2 = mysql_query("UPDATE `rb_pertanyaan_penilaian_jawab` SET `nisn_teman` = '$new_esc' WHERE `nisn_teman` = '$old_esc'");
            if ($ok2) {
                $aff_ppj += max(0, mysql_affected_rows());
            } else {
                $result['errors'][] = "rb_pertanyaan_penilaian_jawab(nisn_teman): " . mysql_error();
            }
            if ($aff_ppj > 0) {
                $result['updated_tables']++;
                $result['total_rows'] += $aff_ppj;
            }
        }

        // 3. Tabel `rb_forum_komentar` (kolom `nisn_nip`)
        if (isset($existing_tables['rb_forum_komentar'])) {
            $ok = mysql_query("UPDATE `rb_forum_komentar` SET `nisn_nip` = '$new_esc' WHERE `nisn_nip` = '$old_esc'");
            if ($ok) {
                $aff = mysql_affected_rows();
                if ($aff > 0) {
                    $result['updated_tables']++;
                    $result['total_rows'] += $aff;
                }
            } else {
                $result['errors'][] = "rb_forum_komentar: " . mysql_error();
            }
        }

        // 4. Tabel `konsul_bk_kesiswaan` (kolom `nisn` bertipe bigint(20) — tanpa angka 0 di depan)
        if (isset($existing_tables['konsul_bk_kesiswaan']) && ctype_digit($nisn_lama) && ctype_digit($nisn_baru)) {
            $old_num = ltrim($nisn_lama, '0');
            $new_num = ltrim($nisn_baru, '0');
            if ($old_num === '') $old_num = '0';
            if ($new_num === '') $new_num = '0';

            if ($old_num !== $new_num) {
                $ok = mysql_query("UPDATE `konsul_bk_kesiswaan` SET `nisn` = $new_num WHERE `nisn` = $old_num");
                if ($ok) {
                    $aff = mysql_affected_rows();
                    if ($aff > 0) {
                        $result['updated_tables']++;
                        $result['total_rows'] += $aff;
                    }
                } else {
                    $result['errors'][] = "konsul_bk_kesiswaan: " . mysql_error();
                }
            }
        }

        // 5. Tabel log `rb_users_aktivitas` (khusus status='siswa')
        if (isset($existing_tables['rb_users_aktivitas'])) {
            $ok = mysql_query("UPDATE `rb_users_aktivitas` SET `identitas` = '$new_esc' WHERE `identitas` = '$old_esc' AND `status` = 'siswa'");
            if ($ok) {
                $aff = mysql_affected_rows();
                if ($aff > 0) {
                    $result['updated_tables']++;
                    $result['total_rows'] += $aff;
                }
            } else {
                $result['errors'][] = "rb_users_aktivitas: " . mysql_error();
            }
        }

        // 6. Tabel log `log_aktivitas` (khusus jenis_pengguna='siswa')
        if (isset($existing_tables['log_aktivitas'])) {
            $ok = mysql_query("UPDATE `log_aktivitas` SET `id_pengguna` = '$new_esc' WHERE `id_pengguna` = '$old_esc' AND `jenis_pengguna` = 'siswa'");
            if ($ok) {
                $aff = mysql_affected_rows();
                if ($aff > 0) {
                    $result['updated_tables']++;
                    $result['total_rows'] += $aff;
                }
            } else {
                $result['errors'][] = "log_aktivitas: " . mysql_error();
            }
        }

        return $result;
    }
}
?>

