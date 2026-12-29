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
    function show_sweetalert_error($title, $message, $redirect_url = '') {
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
                    " . (!empty($redirect_url) ? "window.location='" . addslashes($redirect_url) . "';" : "window.history.back();") . "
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

if (!function_exists('hitung_dan_sync_nilai_srl')) {
    /**
     * Menghitung dan menyinkronkan nilai UH (rb_nilai_srl) secara konsisten
     * sesuai rumus Rekap SRL agar hasil di halaman Wali Kelas, Admin, Guru Mapel,
     * dan Rekap SRL selalu sama.
     *
     * @param string|int $kodejdwl
     * @param string $kode_kelas
     * @return array Map [nisn => ['nilai' => int, 'nilai_tertinggi' => int, 'nilai_terendah' => int]]
     */
    function hitung_dan_sync_nilai_srl($kodejdwl, $kode_kelas) {
        $srl_map = array();
        $jdwl_esc  = mysql_real_escape_string(trim((string)$kodejdwl));
        $kelas_esc = mysql_real_escape_string(trim((string)$kode_kelas));
        if ($jdwl_esc === '' || $kelas_esc === '') {
            return $srl_map;
        }

        // Ambil semua tanggal jurnal induk (id_parent_journal IS NULL) seperti di rekap_srl.php
        $tanggalArray = array();
        $q_headers = mysql_query("SELECT tanggal FROM rb_journal_list WHERE kodejdwl='$jdwl_esc' AND id_parent_journal IS NULL ORDER BY tanggal ASC");
        if ($q_headers) {
            while ($h = mysql_fetch_assoc($q_headers)) {
                $tanggalArray[] = $h['tanggal'];
            }
        }
        $header_count = count($tanggalArray);
        if ($header_count === 0) {
            // Jika belum ada jurnal induk, fallback ke data existing di rb_nilai_srl
            $q_old = mysql_query("SELECT nisn, nilai, nilai_tertinggi, nilai_terendah FROM rb_nilai_srl WHERE kodejdwl='$jdwl_esc'");
            if ($q_old) {
                while ($row = mysql_fetch_assoc($q_old)) {
                    $srl_map[trim($row['nisn'])] = array(
                        'nilai'           => (int)$row['nilai'],
                        'nilai_tertinggi' => (int)$row['nilai_tertinggi'],
                        'nilai_terendah'  => (int)$row['nilai_terendah']
                    );
                }
            }
            return $srl_map;
        }

        // Ambil nilai absensi/harian untuk semua tanggal jurnal induk dalam 1 query
        $tgl_in = "'" . implode("','", array_map('mysql_real_escape_string', $tanggalArray)) . "'";
        $absensiData = array();
        $q_abs = mysql_query("SELECT nisn, tanggal, total FROM rb_absensi_siswa WHERE kodejdwl='$jdwl_esc' AND tanggal IN ($tgl_in)");
        if ($q_abs) {
            while ($ab = mysql_fetch_assoc($q_abs)) {
                $absensiData[trim($ab['nisn'])][$ab['tanggal']] = is_numeric($ab['total']) ? (float)$ab['total'] : 0;
            }
        }

        // Ambil data existing rb_nilai_srl untuk jadwal ini dalam 1 query
        $existing_srl = array();
        $q_ex = mysql_query("SELECT id_nilai_srl, nisn, nilai, nilai_tertinggi, nilai_terendah FROM rb_nilai_srl WHERE kodejdwl='$jdwl_esc'");
        if ($q_ex) {
            while ($ex = mysql_fetch_assoc($q_ex)) {
                $existing_srl[trim($ex['nisn'])] = $ex;
            }
        }

        // Hitung untuk semua siswa aktif di kelas tersebut dan sinkronkan jika ada perubahan
        $q_siswa = mysql_query("SELECT nisn FROM rb_siswa WHERE kode_kelas='$kelas_esc' AND status_siswa='Aktif'");
        if ($q_siswa) {
            while ($sw = mysql_fetch_assoc($q_siswa)) {
                $nisn = trim($sw['nisn']);
                if ($nisn === '') continue;

                $totalAbsensi = 0;
                $nilaiArray = array();
                for ($i = 0; $i < $header_count; $i++) {
                    $tgl = $tanggalArray[$i];
                    $val = isset($absensiData[$nisn][$tgl]) ? $absensiData[$nisn][$tgl] : 0;
                    $totalAbsensi += $val;
                    $nilaiArray[] = $val;
                }

                $nilaiTertinggi = (int)round(max($nilaiArray));
                $nilaiTerendah  = (int)round(min($nilaiArray));
                $rataRata       = (int)round($totalAbsensi / $header_count);

                $srl_map[$nisn] = array(
                    'nilai'           => $rataRata,
                    'nilai_tertinggi' => $nilaiTertinggi,
                    'nilai_terendah'  => $nilaiTerendah
                );

                $nisn_esc = mysql_real_escape_string($nisn);
                if (isset($existing_srl[$nisn])) {
                    $ex = $existing_srl[$nisn];
                    if ((int)$ex['nilai'] !== $rataRata || (int)$ex['nilai_tertinggi'] !== $nilaiTertinggi || (int)$ex['nilai_terendah'] !== $nilaiTerendah) {
                        mysql_query("UPDATE rb_nilai_srl SET nilai='$rataRata', nilai_tertinggi='$nilaiTertinggi', nilai_terendah='$nilaiTerendah', waktu_input=NOW() WHERE kodejdwl='$jdwl_esc' AND nisn='$nisn_esc'");
                    }
                } else {
                    mysql_query("INSERT INTO rb_nilai_srl (kodejdwl, nisn, nilai, nilai_tertinggi, nilai_terendah, waktu_input) VALUES ('$jdwl_esc', '$nisn_esc', '$rataRata', '$nilaiTertinggi', '$nilaiTerendah', NOW())");
                }
            }
        }

        return $srl_map;
    }
}

if (!function_exists('clean_raport_text')) {
    /**
     * Membersihkan karakter Windows-1252 / latin1 (seperti en-dash 0x96, smart quotes)
     * agar tidak hilang saat di-escape dengan htmlspecialchars() di halaman UTF-8.
     */
    function clean_raport_text($str) {
        $str = (string)$str;
        $map = array(
            "\x91" => "'",  "\x92" => "'",
            "\x93" => '"',  "\x94" => '"',
            "\x96" => '-',  "\x97" => '-',
            "\x85" => '...', "\xA0" => ' '
        );
        return trim(strtr($str, $map));
    }
}

if (!function_exists('extract_tingkat_kelas')) {
    /**
     * Mengambil tingkat kelas (X, XI, XII) dari nama_kelas.
     * Fallback ke kolom tingkat pada rb_mata_pelajaran bila tidak cocok.
     */
    function extract_tingkat_kelas($nama_kelas, $fallback = '') {
        $nama = trim((string)$nama_kelas);
        if (preg_match('/^(XII|XI|X)\b/i', $nama, $m)) {
            return strtoupper($m[1]);
        }
        if (preg_match('/^(12|11|10)\b/', $nama, $m)) {
            $map = array('10' => 'X', '11' => 'XI', '12' => 'XII');
            return $map[$m[1]];
        }
        $fb = strtoupper(trim((string)$fallback));
        if (in_array($fb, array('10', '11', '12'))) {
            $map = array('10' => 'X', '11' => 'XI', '12' => 'XII');
            return $map[$fb];
        }
        return $fb !== '' ? $fb : 'X';
    }
}

if (!function_exists('normalize_mapel_key')) {
    /**
     * Normalisasi nama mata pelajaran agar mapel yang sama dengan kode berbeda
     * (contoh: Bahasa Jawa kode 07 dan 25) tetap berbagi 1 kerangka pembelajaran.
     */
    function normalize_mapel_key($namamatapelajaran) {
        $s = trim((string)$namamatapelajaran);
        $s = preg_replace('/\s+/', ' ', $s);
        return strtolower($s);
    }
}

if (!function_exists('get_kerangka_by_jadwal')) {
    /**
     * Mengambil informasi kerangka pembelajaran 1 semester berdasarkan kodejdwl.
     */
    function get_kerangka_by_jadwal($kodejdwl) {
        $jdwl_esc = mysql_real_escape_string($kodejdwl);
        $q_jdwl = mysql_query("SELECT a.*, b.nama_kelas, c.namamatapelajaran, c.tingkat AS mapel_tingkat,
                                      d.nama_guru, t.nama_tahun
                               FROM rb_jadwal_pelajaran a
                               JOIN rb_kelas b ON a.kode_kelas = b.kode_kelas
                               JOIN rb_mata_pelajaran c ON a.kode_pelajaran = c.kode_pelajaran
                               LEFT JOIN rb_guru d ON a.nip = d.nip
                               LEFT JOIN rb_tahun_akademik t ON a.id_tahun_akademik = t.id_tahun_akademik
                               WHERE a.kodejdwl = '$jdwl_esc' LIMIT 1");
        if (!$q_jdwl || mysql_num_rows($q_jdwl) == 0) {
            return null;
        }
        $jadwal = mysql_fetch_assoc($q_jdwl);
        $tingkat = extract_tingkat_kelas($jadwal['nama_kelas'], $jadwal['mapel_tingkat']);
        $mapel_key = normalize_mapel_key($jadwal['namamatapelajaran']);
        $thn_esc = mysql_real_escape_string($jadwal['id_tahun_akademik']);
        $tkt_esc = mysql_real_escape_string($tingkat);
        $key_esc = mysql_real_escape_string($mapel_key);

        $kerangka = null;
        $details = array();
        $q_k = mysql_query("SELECT kp.*, g.nama_guru AS nama_pembuat
                            FROM rb_kerangka_pembelajaran kp
                            LEFT JOIN rb_guru g ON kp.nip_pembuat = g.nip
                            WHERE kp.id_tahun_akademik = '$thn_esc'
                              AND kp.tingkat = '$tkt_esc'
                              AND kp.nama_mapel_key = '$key_esc'
                            LIMIT 1");
        if ($q_k && mysql_num_rows($q_k) > 0) {
            $kerangka = mysql_fetch_assoc($q_k);
            $id_k = (int)$kerangka['id_kerangka'];
            $q_det = mysql_query("SELECT d.*,
                                         (SELECT COUNT(*) FROM rb_journal_list jl WHERE jl.id_kerangka_detail = d.id_detail) AS jml_digunakan
                                  FROM rb_kerangka_pembelajaran_detail d
                                  WHERE d.id_kerangka = '$id_k'
                                  ORDER BY d.urutan ASC, d.id_detail ASC");
            if ($q_det) {
                while ($row = mysql_fetch_assoc($q_det)) {
                    $details[] = $row;
                }
            }
        }

        return array(
            'jadwal' => $jadwal,
            'tingkat' => $tingkat,
            'nama_mapel' => trim($jadwal['namamatapelajaran']),
            'nama_mapel_key' => $mapel_key,
            'kerangka' => $kerangka,
            'details' => $details
        );
    }
}

if (!function_exists('get_predikat_nilai')) {
    /**
     * Mengambil grade & keterangan predikat nilai secara dinamis dari rb_predikat (berlaku untuk semua kelas).
     */
    function get_predikat_nilai($nilai, $kode_kelas = '0') {
        $n = (float)$nilai;
        $q_def = mysql_query("SELECT grade, keterangan, nilai_a, nilai_b FROM rb_predikat
                              WHERE kode_kelas = '0'
                                AND $n >= nilai_a AND $n <= nilai_b
                              ORDER BY (nilai_b - nilai_a) ASC, id_predikat DESC
                              LIMIT 1");
        if ($q_def && mysql_num_rows($q_def) > 0) {
            return mysql_fetch_assoc($q_def);
        }
        return array('grade' => '-', 'keterangan' => 'Belum diatur', 'nilai_a' => 0, 'nilai_b' => 0);
    }
}

if (!function_exists('format_tp_phrase')) {
    /**
     * Merapikan redaksi Tujuan Pembelajaran / CP / Materi agar enak dibaca setelah kata "dalam ...".
     */
    function format_tp_phrase($raw) {
        $s = function_exists('clean_raport_text') ? clean_raport_text($raw) : trim((string)$raw);
        $s = preg_replace('/\s+/', ' ', $s);
        $s = trim($s, " \t\n\r\0\x0B.,;");
        if ($s === '') return '';

        // Hapus awalan kalimat umum supaya menyatu natural setelah "dalam ..."
        $prefixes = array(
            '/^setelah\s+(?:mengikuti|selesai)\s+(?:kegiatan\s+)?pembelajaran[,\s]+(?:peserta\s+didik|siswa)\s+(?:diharapkan\s+)?(?:mampu|dapat)\s+/i',
            '/^(?:peserta\s+didik|siswa)\s+(?:diharapkan\s+)?(?:mampu|dapat)\s+/i',
            '/^mampu\s+/i'
        );
        foreach ($prefixes as $rx) {
            $s2 = preg_replace($rx, '', $s);
            if ($s2 !== null && trim($s2) !== '') {
                $s = trim($s2);
            }
        }

        // Huruf pertama kecil jika bukan akronim (contoh: "Memahami" -> "memahami", tapi "IPAS" tetap "IPAS")
        if (strlen($s) >= 2 && ctype_upper($s[0]) && !ctype_upper($s[1])) {
            $s[0] = strtolower($s[0]);
        }
        if (function_exists('mb_check_encoding') && !mb_check_encoding($s, 'UTF-8')) {
            $s = utf8_encode($s);
        }
        return $s;
    }
}

if (!function_exists('generate_deskripsi_raport_map')) {
    /**
     * Menghasilkan deskripsi raport otomatis per siswa berdasarkan:
     * 1. Rencana/Kerangka pembelajaran (rb_kerangka_pembelajaran_detail) & Agenda mengajar (rb_journal_list)
     * 2. Nilai masing-masing siswa per agenda/TP (rb_absensi_siswa.total)
     * 3. Predikat nilai dinamis (rb_predikat via get_predikat_nilai)
     *
     * @param string|int $kodejdwl
     * @param string $kode_kelas
     * @param array $srl_map Optional map dari hitung_dan_sync_nilai_srl()
     * @return array ['items' => [nisn => [...]], 'sumber' => 'agenda'|'kerangka'|'kosong']
     */
    function generate_deskripsi_raport_map($kodejdwl, $kode_kelas, $srl_map = array()) {
        $result = array(
            'items' => array(),
            'sumber' => 'kosong',
            'jumlah_tp' => 0
        );

        $jdwl_esc = mysql_real_escape_string(trim((string)$kodejdwl));
        $kelas_esc = mysql_real_escape_string(trim((string)$kode_kelas));
        if ($jdwl_esc === '' || $kelas_esc === '') {
            return $result;
        }

        // Preload seluruh rentang predikat global sekali saja (berlaku untuk nilai tertinggi maupun terendah)
        $predikat_ranges = array();
        $q_pr = mysql_query("SELECT grade, keterangan, nilai_a, nilai_b
                             FROM rb_predikat
                             WHERE kode_kelas = '0'
                             ORDER BY (nilai_b - nilai_a) ASC, id_predikat DESC");
        if ($q_pr) {
            while ($pr = mysql_fetch_assoc($q_pr)) {
                $predikat_ranges[] = $pr;
            }
        }
        $lookup_predikat = function($score) use ($predikat_ranges) {
            $n = (float)$score;
            foreach ($predikat_ranges as $pr) {
                if ($n >= (float)$pr['nilai_a'] && $n <= (float)$pr['nilai_b']) {
                    return trim($pr['keterangan']);
                }
            }
            return '';
        };

        // 1. Ambil seluruh TP Sumatif Lingkup Materi (jurnal induk: id_parent_journal IS NULL),
        //    sama persis dengan kolom pada Rekap SRL dan sumber Nilai Tertinggi / Terendah.
        $srl_tp_items = array(); // list of ['phrase' => string, 'tanggal' => string, 'linked' => bool]
        $all_dates = array();
        $has_linked_kerangka = false;
        $q_parent = mysql_query("SELECT jl.id_journal, jl.tanggal, jl.tujuan_pembelajaran, jl.materi, jl.id_kerangka_detail,
                                        kpd.capaian_pembelajaran AS kp_cp,
                                        kpd.tujuan_pembelajaran AS kp_tp,
                                        kpd.materi AS kp_materi
                                 FROM rb_journal_list jl
                                 LEFT JOIN rb_kerangka_pembelajaran_detail kpd ON jl.id_kerangka_detail = kpd.id_detail
                                 WHERE jl.kodejdwl = '$jdwl_esc'
                                   AND jl.id_parent_journal IS NULL
                                 ORDER BY jl.tanggal ASC, jl.id_journal ASC");
        if ($q_parent) {
            while ($jl = mysql_fetch_assoc($q_parent)) {
                $tgl = trim((string)$jl['tanggal']);
                $is_linked = !empty($jl['id_kerangka_detail']);
                if ($is_linked) {
                    $has_linked_kerangka = true;
                }

                $raw_label = '';
                if ($is_linked) {
                    // Jika agenda terhubung ke kerangka, prioritaskan redaksi resmi dari kerangka
                    if (!empty($jl['kp_tp']) && trim($jl['kp_tp']) !== '') {
                        $raw_label = $jl['kp_tp'];
                    } elseif (!empty($jl['kp_cp']) && trim($jl['kp_cp']) !== '') {
                        $raw_label = $jl['kp_cp'];
                    } elseif (!empty($jl['tujuan_pembelajaran']) && trim($jl['tujuan_pembelajaran']) !== '') {
                        $raw_label = $jl['tujuan_pembelajaran'];
                    } elseif (!empty($jl['kp_materi']) && trim($jl['kp_materi']) !== '') {
                        $raw_label = $jl['kp_materi'];
                    } elseif (!empty($jl['materi']) && trim($jl['materi']) !== '') {
                        $raw_label = $jl['materi'];
                    }
                } else {
                    if (!empty($jl['tujuan_pembelajaran']) && trim($jl['tujuan_pembelajaran']) !== '') {
                        $raw_label = $jl['tujuan_pembelajaran'];
                    } elseif (!empty($jl['materi']) && trim($jl['materi']) !== '') {
                        $raw_label = $jl['materi'];
                    }
                }

                $phrase = format_tp_phrase($raw_label);
                if ($phrase === '' || $tgl === '') continue;

                $srl_tp_items[] = array(
                    'phrase'  => $phrase,
                    'tanggal' => $tgl,
                    'linked'  => $is_linked
                );
                if (!in_array($tgl, $all_dates)) {
                    $all_dates[] = $tgl;
                }
            }
        }

        // 2. Fallback: bila belum ada jurnal induk sama sekali, ambil dari Kerangka Pembelajaran
        $tp_source_list = $srl_tp_items;
        $sumber = '';
        if (count($srl_tp_items) > 0) {
            $sumber = $has_linked_kerangka ? 'kerangka_agenda' : 'agenda';
        } elseif (function_exists('get_kerangka_by_jadwal')) {
            $kp_ctx = get_kerangka_by_jadwal($kodejdwl);
            if ($kp_ctx && !empty($kp_ctx['details'])) {
                foreach ($kp_ctx['details'] as $kpd) {
                    $raw_label = trim($kpd['tujuan_pembelajaran']) !== '' ? $kpd['tujuan_pembelajaran'] : (trim($kpd['capaian_pembelajaran']) !== '' ? $kpd['capaian_pembelajaran'] : $kpd['materi']);
                    $phrase = format_tp_phrase($raw_label);
                    if ($phrase === '') continue;
                    $tp_source_list[] = array(
                        'phrase'  => $phrase,
                        'tanggal' => '',
                        'linked'  => true
                    );
                }
                if (count($tp_source_list) > 0) {
                    $sumber = 'kerangka';
                }
            }
        }

        if (count($tp_source_list) == 0) {
            return $result;
        }

        $result['sumber'] = $sumber;
        $result['jumlah_tp'] = count($tp_source_list);

        // 3. Ambil seluruh nilai absensi/SRL siswa pada tanggal jurnal induk dalam 1 query
        $scores_by_nisn_tgl = array();
        if (count($all_dates) > 0) {
            $tgl_in = "'" . implode("','", array_map('mysql_real_escape_string', $all_dates)) . "'";
            $q_ab = mysql_query("SELECT nisn, tanggal, total
                                 FROM rb_absensi_siswa
                                 WHERE kodejdwl = '$jdwl_esc' AND tanggal IN ($tgl_in)");
            if ($q_ab) {
                while ($ab = mysql_fetch_assoc($q_ab)) {
                    $n_key = trim(str_replace(array("\r", "\n"), '', $ab['nisn']));
                    $t_key = trim($ab['tanggal']);
                    $scores_by_nisn_tgl[$n_key][$t_key] = is_numeric($ab['total']) ? (float)$ab['total'] : 0;
                }
            }
        }

        // 4. Preload Nilai Rapor (UH, STS, SAS) hanya sebagai fallback bila belum ada jurnal induk
        $bobot_uh = 0; $bobot_sts = 0; $bobot_sas = 0;
        $uh_map = array(); $sts_map = array(); $sas_map = array();
        if (count($srl_tp_items) == 0) {
            $q_bobot = mysql_query("SELECT id, bobot FROM rb_bobot_raport WHERE id IN (1, 2, 3)");
            if ($q_bobot) {
                while ($bb = mysql_fetch_assoc($q_bobot)) {
                    if ((int)$bb['id'] === 1) $bobot_uh = (float)$bb['bobot'];
                    elseif ((int)$bb['id'] === 2) $bobot_sts = (float)$bb['bobot'];
                    elseif ((int)$bb['id'] === 3) $bobot_sas = (float)$bb['bobot'];
                }
            }
            if (is_array($srl_map) && count($srl_map) > 0) {
                foreach ($srl_map as $sk => $sv) {
                    $nk = trim(str_replace(array("\r", "\n"), '', $sk));
                    $uh_map[$nk] = (isset($sv['nilai']) && is_numeric($sv['nilai'])) ? (float)$sv['nilai'] : 0;
                }
            }
            $q_sts = mysql_query("SELECT nisn, angka_pengetahuan FROM rb_nilai_uts WHERE kodejdwl = '$jdwl_esc'");
            if ($q_sts) {
                while ($st = mysql_fetch_assoc($q_sts)) {
                    $nk = trim(str_replace(array("\r", "\n"), '', $st['nisn']));
                    $sts_map[$nk] = is_numeric($st['angka_pengetahuan']) ? (float)$st['angka_pengetahuan'] : 0;
                }
            }
            $q_sas = mysql_query("SELECT nisn, nilai FROM rb_nilai_sas WHERE kodejdwl = '$jdwl_esc'");
            if ($q_sas) {
                while ($sa = mysql_fetch_assoc($q_sas)) {
                    $nk = trim(str_replace(array("\r", "\n"), '', $sa['nisn']));
                    $sas_map[$nk] = is_numeric($sa['nilai']) ? (float)$sa['nilai'] : 0;
                }
            }
        }

        // 5. Susun deskripsi tertinggi & terendah untuk setiap siswa aktif
        $q_sw = mysql_query("SELECT nisn FROM rb_siswa WHERE kode_kelas = '$kelas_esc' AND status_siswa = 'Aktif'");
        if (!$q_sw) {
            return $result;
        }

        while ($sw = mysql_fetch_assoc($q_sw)) {
            $nisn = trim(str_replace(array("\r", "\n"), '', $sw['nisn']));
            if ($nisn === '') continue;

            if (count($srl_tp_items) > 0) {
                // Cocokkan persis dengan Rekap SRL: setiap tanggal jurnal induk diambil nilainya (default 0 bila belum diisi)
                $scored_tps = array();
                foreach ($srl_tp_items as $idx_tp => $tp_info) {
                    $tgl = $tp_info['tanggal'];
                    $val = isset($scores_by_nisn_tgl[$nisn][$tgl]) ? (float)$scores_by_nisn_tgl[$nisn][$tgl] : 0;
                    $scored_tps[] = array(
                        'idx'    => $idx_tp,
                        'phrase' => $tp_info['phrase'],
                        'score'  => $val
                    );
                }

                $best = $scored_tps[0];
                $worst = $scored_tps[0];
                foreach ($scored_tps as $st) {
                    if ($st['score'] > $best['score']) {
                        $best = $st;
                    }
                }
                $worst_found = false;
                foreach ($scored_tps as $st) {
                    if (!$worst_found) {
                        $worst = $st;
                        $worst_found = true;
                        continue;
                    }
                    if ($st['score'] < $worst['score']) {
                        $worst = $st;
                    } elseif ($st['score'] == $worst['score'] && $worst['idx'] == $best['idx'] && $st['idx'] != $best['idx']) {
                        // Bila nilai sama, pilih TP berbeda agar deskripsi tertinggi & terendah tidak identik
                        $worst = $st;
                    }
                }

                $hi_phrase = $best['phrase'];
                $hi_score  = (int)round($best['score']);
                $lo_phrase = $worst['phrase'];
                $lo_score  = (int)round($worst['score']);
            } else {
                // Fallback bila belum ada jurnal induk: gunakan TP Kerangka + Nilai Rapor
                $val_uh  = isset($uh_map[$nisn]) ? $uh_map[$nisn] : 0;
                $val_sts = isset($sts_map[$nisn]) ? $sts_map[$nisn] : 0;
                $val_sas = isset($sas_map[$nisn]) ? $sas_map[$nisn] : 0;
                $nilai_rapor = (int)round((($bobot_uh / 100) * $val_uh) + (($bobot_sts / 100) * $val_sts) + (($bobot_sas / 100) * $val_sas));

                $hi_phrase = $tp_source_list[0]['phrase'];
                $lo_phrase = $tp_source_list[count($tp_source_list) - 1]['phrase'];
                $hi_score = $nilai_rapor;
                $lo_score = $nilai_rapor;
            }

            // Cek predikat dinamis dari rb_predikat untuk MASING-MASING nilai (tertinggi DAN terendah)
            $pred_hi = $lookup_predikat($hi_score);
            $pred_lo = $lookup_predikat($lo_score);

            $desk_hi = ($pred_hi !== '' ? $pred_hi : 'Menunjukkan penguasaan yang baik') . ' dalam ' . $hi_phrase . '.';
            $desk_lo = ($pred_lo !== '' ? $pred_lo : 'Perlu bimbingan') . ' dalam ' . $lo_phrase . '.';

            $result['items'][$nisn] = array(
                'deskripsi_tertinggi' => $desk_hi,
                'deskripsi_terendah'  => $desk_lo,
                'nilai_tertinggi'     => $hi_score,
                'nilai_terendah'      => $lo_score
            );
        }

        return $result;
    }
}
