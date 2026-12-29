<?php
// prod
require_once __DIR__ . '/mysql_polyfill.php';
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
date_default_timezone_set('Asia/Jakarta');
// $server = "127.0.0.1";
// $username = "root";
// $password = "";
// $database = "perpus-dipo";
// $server = "127.0.0.1";
// $username = "u610515881_db_diponegoro";
// $password = "SMKI-Dipo@1";
// $database = "u610515881_db_diponegoro";


// PRODUCTION VPS
$server2   = "127.0.0.1";
$username2 = "lms-babussalam";
$password2 = "babussalam@123smk";
$database2 = "lms-babussalam";

// DEV VPS
$server3   = "127.0.0.1";
$username3 = "diponegoro";
$password3 = "diponegoro@12smk";
$database3 = "diponegoro";

// Docker
$serverdocker   = getenv('DB_HOST') ?: (file_exists('/.dockerenv') ? "lms_mysql_db" : "127.0.0.1");
$usernamedocker = getenv('DB_USER') ?: (file_exists('/.dockerenv') ? "diponegoro" : "root");
$passworddocker = getenv('DB_PASS') ?: (file_exists('/.dockerenv') ? "diponegoro@12smk" : "");
$databasedocker = getenv('DB_NAME') ?: (file_exists('/.dockerenv') ? "diponegoro" : "diponegoro_db");

// ================= PILIH MODE =================
// opsi: "prod-vps", "dev", "docker"
$mode = "prod-vps";

if ($mode == "prod-vps") {
    $conn  = mysql_connect($server2, $username2, $password2);
    $label = "PRODUCTION VPS";
    $dbSel = $conn ? mysql_select_db($database2, $conn) : false;

} elseif ($mode == "dev") {
    $conn  = mysql_connect($server3, $username3, $password3);
    $label = "DEV VPS";
    $dbSel = $conn ? mysql_select_db($database3, $conn) : false;

} elseif ($mode == "docker") {
    $conn  = mysql_connect($serverdocker, $usernamedocker, $passworddocker);
    $label = "DOCKER";
    $dbSel = $conn ? mysql_select_db($databasedocker, $conn) : false;

} else {
    die("Mode '$mode' tidak dikenali. Gunakan: prod-vps, dev, atau docker.");
}

// ================= CEK KONEKSI (silent) =================
if (!$conn) {
    die("Gagal konek ke [$label]: " . mysql_error());
}

if (!$dbSel) {
    die("Konek server [$label] OK, tapi gagal pilih database: " . mysql_error($conn));
}
// Kalau sampai sini tanpa die(), berarti koneksi & select db sukses — nggak perlu echo apa-apa.

// Set timezone MySQL ke WIB agar NOW() dan DATETIME sesuai waktu Indonesia
mysql_query("SET time_zone = '+07:00'", $conn);

// --- Self-healing / Database Migration ---
$checkTable = mysql_query("SHOW TABLES LIKE 'rb_agenda_guru_piket'", $conn);
if ($checkTable && mysql_num_rows($checkTable) == 0) {
    mysql_query("CREATE TABLE `rb_agenda_guru_piket` (
      `id_agenda` int(11) NOT NULL AUTO_INCREMENT,
      `nip` varchar(30) NOT NULL,
      `tanggal` date NOT NULL,
      `kegiatan` text NOT NULL,
      `lampiran` varchar(255) DEFAULT NULL,
      `waktu_input` datetime NOT NULL,
      PRIMARY KEY (`id_agenda`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
}

$checkTablePoin = mysql_query("SHOW TABLES LIKE 'rb_guru_poin_kinerja'", $conn);
if ($checkTablePoin && mysql_num_rows($checkTablePoin) == 0) {
    mysql_query("CREATE TABLE `rb_guru_poin_kinerja` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `nip` varchar(30) NOT NULL,
      `id_poin` int(11) NOT NULL,
      `nilai_poin` int(11) NOT NULL,
      `id_tahun_akademik` varchar(10) NOT NULL,
      `id_agenda` int(11) DEFAULT NULL,
      `id_journal` int(11) DEFAULT NULL,
      `created_at` datetime NOT NULL,
      PRIMARY KEY (`id`),
      KEY `nip` (`nip`),
      KEY `id_poin` (`id_poin`),
      KEY `id_tahun_akademik` (`id_tahun_akademik`),
      KEY `id_agenda` (`id_agenda`),
      KEY `id_journal` (`id_journal`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
}

$checkMasterPoin = mysql_query("SHOW TABLES LIKE 'rb_master_poin_kinerja'", $conn);
if ($checkMasterPoin && mysql_num_rows($checkMasterPoin) == 0) {
    mysql_query("CREATE TABLE `rb_master_poin_kinerja` (
      `id_poin` int(11) NOT NULL AUTO_INCREMENT,
      `nama_kegiatan` varchar(150) NOT NULL,
      `poin` int(11) NOT NULL,
      PRIMARY KEY (`id_poin`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
    
    mysql_query("INSERT INTO `rb_master_poin_kinerja` (`id_poin`, `nama_kegiatan`, `poin`) VALUES
      (1, 'Mengajar (Agenda Pembelajaran)', 5),
      (2, 'Piket Harian (Agenda Piket)', 4);", $conn);
}

$checkAgendaKurikulum = mysql_query("SHOW TABLES LIKE 'rb_agenda_kegiatan_kurikulum'", $conn);
if ($checkAgendaKurikulum && mysql_num_rows($checkAgendaKurikulum) == 0) {
    mysql_query("CREATE TABLE `rb_agenda_kegiatan_kurikulum` (
      `id_agenda` int(11) NOT NULL AUTO_INCREMENT,
      `nama_kegiatan` varchar(255) NOT NULL,
      `tanggal` date NOT NULL,
      `hari` varchar(30) NOT NULL,
      `tipe_guru` enum('semua','tertentu') NOT NULL DEFAULT 'tertentu',
      `keterangan` text,
      `waktu_input` datetime NOT NULL,
      `user_input` varchar(50) NOT NULL,
      PRIMARY KEY (`id_agenda`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
}

$checkAgendaKurikulumGuru = mysql_query("SHOW TABLES LIKE 'rb_agenda_kegiatan_kurikulum_guru'", $conn);
if ($checkAgendaKurikulumGuru && mysql_num_rows($checkAgendaKurikulumGuru) == 0) {
    mysql_query("CREATE TABLE `rb_agenda_kegiatan_kurikulum_guru` (
      `id_agenda_kegiatan_guru` int(11) NOT NULL AUTO_INCREMENT,
      `id_agenda_kegiatan` int(11) NOT NULL,
      `nip` varchar(30) NOT NULL,
      PRIMARY KEY (`id_agenda_kegiatan_guru`),
      KEY `id_agenda_kegiatan` (`id_agenda_kegiatan`),
      KEY `nip` (`nip`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
}

// Auto Migration: Rename relation columns to non-ambiguous names
$checkGuruColsRename = mysql_query("DESCRIBE rb_agenda_kegiatan_kurikulum_guru", $conn);
if ($checkGuruColsRename) {
    while ($col = mysql_fetch_assoc($checkGuruColsRename)) {
        if ($col['Field'] == 'id_agenda') {
            mysql_query("ALTER TABLE rb_agenda_kegiatan_kurikulum_guru CHANGE id_agenda id_agenda_kegiatan INT(11) NOT NULL;", $conn);
        }
    }
}

$checkAbsenColsRename = mysql_query("DESCRIBE rb_absensi_kegiatan_siswa", $conn);
if ($checkAbsenColsRename) {
    while ($col = mysql_fetch_assoc($checkAbsenColsRename)) {
        if ($col['Field'] == 'id_agenda' || $col['Field'] == 'id_agenda_kegiatan') {
            mysql_query("ALTER TABLE rb_absensi_kegiatan_siswa CHANGE " . $col['Field'] . " id_agenda_kegiatan_siswa INT(11) NOT NULL;", $conn);
        }
    }
}

$checkCols = mysql_query("DESCRIBE rb_guru_poin_kinerja", $conn);
if ($checkCols) {
    $has_id_agenda_piket = false;
    $has_id_journal = false;
    $has_old_id_agenda = false;
    while ($col = mysql_fetch_assoc($checkCols)) {
        if ($col['Field'] == 'id_agenda_piket') {
            $has_id_agenda_piket = true;
        }
        if ($col['Field'] == 'id_journal') {
            $has_id_journal = true;
        }
        if ($col['Field'] == 'id_agenda') {
            $has_old_id_agenda = true;
        }
    }
    if (!$has_id_agenda_piket) {
        mysql_query("ALTER TABLE rb_guru_poin_kinerja ADD COLUMN id_agenda_piket INT(11) NULL DEFAULT NULL;", $conn);
    }
    if ($has_old_id_agenda) {
        mysql_query("UPDATE rb_guru_poin_kinerja SET id_agenda_piket = id_agenda WHERE id_agenda_piket IS NULL AND id_agenda IS NOT NULL;", $conn);
        mysql_query("ALTER TABLE rb_guru_poin_kinerja DROP COLUMN id_agenda;", $conn);
    }
    if (!$has_id_journal) {
        mysql_query("ALTER TABLE rb_guru_poin_kinerja ADD COLUMN id_journal INT(11) NULL DEFAULT NULL;", $conn);
    }
}

// Migration for Geolocation: rb_identitas_sekolah
$checkIdenCols = mysql_query("DESCRIBE rb_identitas_sekolah", $conn);
if ($checkIdenCols) {
    $has_lat = false; $has_lng = false; $has_rad = false; $has_jam_masuk = false;
    while ($col = mysql_fetch_assoc($checkIdenCols)) {
        if ($col['Field'] == 'latitude') $has_lat = true;
        if ($col['Field'] == 'longitude') $has_lng = true;
        if ($col['Field'] == 'radius') $has_rad = true;
        if ($col['Field'] == 'jam_masuk') $has_jam_masuk = true;
    }
    if (!$has_lat) mysql_query("ALTER TABLE rb_identitas_sekolah ADD COLUMN latitude VARCHAR(50) NULL DEFAULT NULL;", $conn);
    if (!$has_lng) mysql_query("ALTER TABLE rb_identitas_sekolah ADD COLUMN longitude VARCHAR(50) NULL DEFAULT NULL;", $conn);
    if (!$has_rad) mysql_query("ALTER TABLE rb_identitas_sekolah ADD COLUMN radius INT(11) NULL DEFAULT 100;", $conn);
    if (!$has_jam_masuk) mysql_query("ALTER TABLE rb_identitas_sekolah ADD COLUMN jam_masuk TIME NULL DEFAULT '07:00:00';", $conn);
}

// Migration for Absensi Kehadiran Guru: absensi_kehadiran_guru
$checkAbsenKehadiranGuru = mysql_query("SHOW TABLES LIKE 'absensi_kehadiran_guru'", $conn);
if ($checkAbsenKehadiranGuru && mysql_num_rows($checkAbsenKehadiranGuru) == 0) {
    mysql_query("CREATE TABLE `absensi_kehadiran_guru` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `nip` varchar(30) NOT NULL,
      `nama_guru` varchar(150) NOT NULL,
      `tahun_akademik` varchar(50) NOT NULL,
      `tanggal` date NOT NULL,
      `lokasi` varchar(100) NOT NULL,
      `jam_masuk` time NOT NULL,
      `kode_kehadiran` varchar(10) NOT NULL DEFAULT 'H',
      `keterangan` text NULL DEFAULT NULL,
      `lampiran` varchar(255) NULL DEFAULT NULL,
      `created_At` datetime NOT NULL,
      `updated_At` datetime DEFAULT NULL,
      PRIMARY KEY (`id`),
      KEY `idx_nip_tanggal` (`nip`, `tanggal`),
      KEY `idx_tahun_akademik` (`tahun_akademik`),
      KEY `idx_tanggal` (`tanggal`),
      KEY `idx_kode_kehadiran` (`kode_kehadiran`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
} else {
    $checkAbsenKCols = mysql_query("DESCRIBE absensi_kehadiran_guru", $conn);
    if ($checkAbsenKCols) {
        $has_kode = false; $has_ket = false; $has_lamp = false;
        while ($col = mysql_fetch_assoc($checkAbsenKCols)) {
            if ($col['Field'] == 'kode_kehadiran') $has_kode = true;
            if ($col['Field'] == 'keterangan') $has_ket = true;
            if ($col['Field'] == 'lampiran') $has_lamp = true;
        }
        if (!$has_kode) mysql_query("ALTER TABLE absensi_kehadiran_guru ADD COLUMN kode_kehadiran VARCHAR(10) NOT NULL DEFAULT 'H' AFTER jam_masuk;", $conn);
        if (!$has_ket) mysql_query("ALTER TABLE absensi_kehadiran_guru ADD COLUMN keterangan TEXT NULL DEFAULT NULL AFTER kode_kehadiran;", $conn);
        if (!$has_lamp) mysql_query("ALTER TABLE absensi_kehadiran_guru ADD COLUMN lampiran VARCHAR(255) NULL DEFAULT NULL AFTER keterangan;", $conn);
    }
}

// Migration for Refleksi Teman Sejawat: rb_refleksi_teman_sejawat
$checkRefleksiTS = mysql_query("SHOW TABLES LIKE 'rb_refleksi_teman_sejawat'", $conn);
if ($checkRefleksiTS && mysql_num_rows($checkRefleksiTS) == 0) {
    mysql_query("CREATE TABLE `rb_refleksi_teman_sejawat` (
      `id_refleksi` int(11) NOT NULL AUTO_INCREMENT,
      `nip_penilai` varchar(30) NOT NULL,
      `nip_dinilai` varchar(30) NOT NULL,
      `id_tahun_akademik` varchar(20) NOT NULL,
      `tanggal` date NOT NULL,
      `nilai_penilaian` varchar(50) NOT NULL DEFAULT 'Baik',
      `catatan` text NOT NULL,
      `is_read` tinyint(1) NOT NULL DEFAULT 0,
      `created_at` datetime NOT NULL,
      `updated_at` datetime DEFAULT NULL,
      PRIMARY KEY (`id_refleksi`),
      KEY `idx_nip_penilai` (`nip_penilai`),
      KEY `idx_nip_dinilai_read` (`nip_dinilai`, `is_read`),
      KEY `idx_tahun_akademik` (`id_tahun_akademik`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
}

// Migration for Data Master Kokurikuler: rb_kokurikuler & rb_kokurikuler_aspek & rubrik & nilai & absensi
$checkKokurikuler = mysql_query("SHOW TABLES LIKE 'rb_kokurikuler'", $conn);
if ($checkKokurikuler && mysql_num_rows($checkKokurikuler) == 0) {
    mysql_query("CREATE TABLE `rb_kokurikuler` (
      `id_kokurikuler` int(11) NOT NULL AUTO_INCREMENT,
      `nama_kegiatan` varchar(255) NOT NULL,
      `kode_kelas` varchar(20) NOT NULL,
      `tingkat` varchar(10) NOT NULL,
      `fase` varchar(10) NOT NULL,
      `nip_koordinator` varchar(30) NOT NULL,
      `tanggal_mulai` date DEFAULT NULL,
      `tanggal_selesai` date DEFAULT NULL,
      `waktu_pelaksanaan` varchar(150) NOT NULL,
      `id_tahun_akademik` varchar(20) DEFAULT NULL,
      `created_at` datetime NOT NULL,
      `updated_at` datetime DEFAULT NULL,
      PRIMARY KEY (`id_kokurikuler`),
      KEY `idx_kode_kelas` (`kode_kelas`),
      KEY `idx_nip_koordinator` (`nip_koordinator`),
      KEY `idx_tahun_akademik` (`id_tahun_akademik`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
} else {
    $checkKokuCols = mysql_query("DESCRIBE rb_kokurikuler", $conn);
    if ($checkKokuCols) {
        $has_tm = false; $has_ts = false;
        while ($col = mysql_fetch_assoc($checkKokuCols)) {
            if ($col['Field'] == 'tanggal_mulai') $has_tm = true;
            if ($col['Field'] == 'tanggal_selesai') $has_ts = true;
        }
        if (!$has_tm) mysql_query("ALTER TABLE rb_kokurikuler ADD COLUMN tanggal_mulai DATE NULL DEFAULT NULL AFTER nip_koordinator;", $conn);
        if (!$has_ts) mysql_query("ALTER TABLE rb_kokurikuler ADD COLUMN tanggal_selesai DATE NULL DEFAULT NULL AFTER tanggal_mulai;", $conn);
    }
}

$checkKokurikulerAspek = mysql_query("SHOW TABLES LIKE 'rb_kokurikuler_aspek'", $conn);
if ($checkKokurikulerAspek && mysql_num_rows($checkKokurikulerAspek) == 0) {
    mysql_query("CREATE TABLE `rb_kokurikuler_aspek` (
      `id_aspek` int(11) NOT NULL AUTO_INCREMENT,
      `id_kokurikuler` int(11) NOT NULL,
      `nama_aspek` varchar(255) NOT NULL,
      `urutan` int(11) NOT NULL DEFAULT 1,
      PRIMARY KEY (`id_aspek`),
      KEY `idx_id_kokurikuler` (`id_kokurikuler`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
}

$checkKokurikulerRubrik = mysql_query("SHOW TABLES LIKE 'rb_kokurikuler_rubrik'", $conn);
if ($checkKokurikulerRubrik && mysql_num_rows($checkKokurikulerRubrik) == 0) {
    mysql_query("CREATE TABLE `rb_kokurikuler_rubrik` (
      `id_rubrik` int(11) NOT NULL AUTO_INCREMENT,
      `id_kokurikuler` int(11) NOT NULL,
      `dimensi_profil_lulusan` varchar(255) NOT NULL,
      `aspek_yang_dinilai` text NOT NULL,
      `sangat_baik` text DEFAULT NULL,
      `baik` text DEFAULT NULL,
      `cukup` text DEFAULT NULL,
      `kurang` text DEFAULT NULL,
      `urutan` int(11) NOT NULL DEFAULT 1,
      `created_at` datetime NOT NULL,
      `updated_at` datetime DEFAULT NULL,
      PRIMARY KEY (`id_rubrik`),
      KEY `idx_id_kokurikuler` (`id_kokurikuler`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
}

$checkKokurikulerNilai = mysql_query("SHOW TABLES LIKE 'rb_kokurikuler_nilai'", $conn);
if ($checkKokurikulerNilai && mysql_num_rows($checkKokurikulerNilai) == 0) {
    mysql_query("CREATE TABLE `rb_kokurikuler_nilai` (
      `id_nilai` int(11) NOT NULL AUTO_INCREMENT,
      `id_kokurikuler` int(11) NOT NULL,
      `nisn` varchar(30) NOT NULL,
      `id_aspek` int(11) NOT NULL,
      `predikat` varchar(20) NOT NULL,
      `deskripsi` text DEFAULT NULL,
      `nip_penilai` varchar(30) NOT NULL,
      `created_at` datetime NOT NULL,
      `updated_at` datetime DEFAULT NULL,
      PRIMARY KEY (`id_nilai`),
      UNIQUE KEY `uniq_koku_siswa_aspek` (`id_kokurikuler`, `nisn`, `id_aspek`),
      KEY `idx_id_kokurikuler` (`id_kokurikuler`),
      KEY `idx_nisn` (`nisn`),
      KEY `idx_id_aspek` (`id_aspek`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
}

$checkKokurikulerAbsensi = mysql_query("SHOW TABLES LIKE 'rb_kokurikuler_absensi'", $conn);
if ($checkKokurikulerAbsensi && mysql_num_rows($checkKokurikulerAbsensi) == 0) {
    mysql_query("CREATE TABLE `rb_kokurikuler_absensi` (
      `id_absensi` int(11) NOT NULL AUTO_INCREMENT,
      `id_kokurikuler` int(11) NOT NULL,
      `nisn` varchar(30) NOT NULL,
      `tanggal` date NOT NULL,
      `kode_kehadiran` varchar(5) NOT NULL DEFAULT 'H',
      `keterangan` varchar(255) DEFAULT NULL,
      `nip_pencatat` varchar(30) NOT NULL,
      `created_at` datetime NOT NULL,
      `updated_at` datetime DEFAULT NULL,
      PRIMARY KEY (`id_absensi`),
      UNIQUE KEY `uniq_koku_absen_siswa_tgl` (`id_kokurikuler`, `nisn`, `tanggal`),
      KEY `idx_id_kokurikuler` (`id_kokurikuler`),
      KEY `idx_nisn` (`nisn`),
      KEY `idx_tanggal` (`tanggal`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
}

// Migration for Geolocation: rb_agenda_kegiatan_kurikulum
$checkAgendaCols = mysql_query("DESCRIBE rb_agenda_kegiatan_kurikulum", $conn);
if ($checkAgendaCols) {
    $has_lat = false; $has_lng = false; $has_rad = false; $has_tgl_selesai = false; $has_is_absen = false;
    $tgl_type = ''; $tgl_sel_type = '';
    while ($col = mysql_fetch_assoc($checkAgendaCols)) {
        if ($col['Field'] == 'latitude') $has_lat = true;
        if ($col['Field'] == 'longitude') $has_lng = true;
        if ($col['Field'] == 'radius') $has_rad = true;
        if ($col['Field'] == 'is_absensi_siswa') $has_is_absen = true;
        if ($col['Field'] == 'tanggal') $tgl_type = strtolower($col['Type']);
        if ($col['Field'] == 'tanggal_selesai') {
            $has_tgl_selesai = true;
            $tgl_sel_type = strtolower($col['Type']);
        }
    }
    if (!$has_lat) mysql_query("ALTER TABLE rb_agenda_kegiatan_kurikulum ADD COLUMN latitude VARCHAR(50) NULL DEFAULT NULL;", $conn);
    if (!$has_lng) mysql_query("ALTER TABLE rb_agenda_kegiatan_kurikulum ADD COLUMN longitude VARCHAR(50) NULL DEFAULT NULL;", $conn);
    if (!$has_rad) mysql_query("ALTER TABLE rb_agenda_kegiatan_kurikulum ADD COLUMN radius INT(11) NULL DEFAULT 100;", $conn);
    if (!$has_is_absen) mysql_query("ALTER TABLE rb_agenda_kegiatan_kurikulum ADD COLUMN is_absensi_siswa ENUM('Ya','Tidak') NOT NULL DEFAULT 'Ya';", $conn);
    if (!$has_tgl_selesai) {
        mysql_query("ALTER TABLE rb_agenda_kegiatan_kurikulum ADD COLUMN tanggal_selesai DATETIME NULL DEFAULT NULL AFTER tanggal;", $conn);
        mysql_query("UPDATE rb_agenda_kegiatan_kurikulum SET tanggal_selesai = CONCAT(tanggal, ' 23:59:59') WHERE tanggal_selesai IS NULL OR tanggal_selesai = '0000-00-00';", $conn);
    }
    if ($tgl_type == 'date') {
        mysql_query("ALTER TABLE rb_agenda_kegiatan_kurikulum MODIFY COLUMN tanggal DATETIME NULL DEFAULT NULL;", $conn);
    }
    if ($tgl_sel_type == 'date') {
        mysql_query("ALTER TABLE rb_agenda_kegiatan_kurikulum MODIFY COLUMN tanggal_selesai DATETIME NULL DEFAULT NULL;", $conn);
        mysql_query("UPDATE rb_agenda_kegiatan_kurikulum SET tanggal_selesai = CONCAT(DATE(tanggal_selesai), ' 23:59:59') WHERE TIME(tanggal_selesai) = '00:00:00';", $conn);
    }
}

// Migration for Geolocation: rb_guru_geolocation
$checkGuruGeo = mysql_query("SHOW TABLES LIKE 'rb_guru_geolocation'", $conn);
if ($checkGuruGeo && mysql_num_rows($checkGuruGeo) == 0) {
    mysql_query("CREATE TABLE `rb_guru_geolocation` (
      `nip` varchar(30) NOT NULL,
      PRIMARY KEY (`nip`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
}

// Migration for Absensi Kegiatan Guru: rb_absensi_kegiatan_guru
$checkAbsenGuru = mysql_query("SHOW TABLES LIKE 'rb_absensi_kegiatan_guru'", $conn);
if ($checkAbsenGuru && mysql_num_rows($checkAbsenGuru) == 0) {
    mysql_query("CREATE TABLE `rb_absensi_kegiatan_guru` (
      `id_absensi_kegiatan_guru` int(11) NOT NULL AUTO_INCREMENT,
      `id_agenda_kegiatan` int(11) NOT NULL,
      `nip` varchar(30) NOT NULL,
      `kode_kehadiran` varchar(10) NOT NULL DEFAULT 'H',
      `tanggal` date NOT NULL,
      `waktu_input` datetime NOT NULL,
      `user_input` varchar(50) NOT NULL,
      `koordinat` varchar(100) DEFAULT NULL,
      PRIMARY KEY (`id_absensi_kegiatan_guru`),
      KEY `id_agenda_kegiatan` (`id_agenda_kegiatan`),
      KEY `nip` (`nip`),
      KEY `tanggal` (`tanggal`)
    ) ENGINE=MyISAM DEFAULT CHARSET=latin1;", $conn);
}

// Migration for Performance Indexing: rb_absensi_siswa & rb_journal_list & teacher attendance
$checkIdxAbsen = mysql_query("SHOW INDEX FROM rb_absensi_siswa WHERE Key_name = 'idx_jdwl_tgl_nisn'", $conn);
if ($checkIdxAbsen && mysql_num_rows($checkIdxAbsen) == 0) {
    mysql_query("ALTER TABLE rb_absensi_siswa ADD INDEX idx_jdwl_tgl_nisn (kodejdwl, tanggal, nisn);", $conn);
}

$checkIdxJournal = mysql_query("SHOW INDEX FROM rb_journal_list WHERE Key_name = 'idx_jdwl_tp'", $conn);
if ($checkIdxJournal && mysql_num_rows($checkIdxJournal) == 0) {
    mysql_query("ALTER TABLE rb_journal_list ADD INDEX idx_jdwl_tp (kodejdwl, tujuan_pembelajaran(100));", $conn);
}

$checkIdxRekapG = mysql_query("SHOW INDEX FROM rb_rekap_absen_guru WHERE Key_name = 'idx_nip_tgl'", $conn);
if ($checkIdxRekapG && mysql_num_rows($checkIdxRekapG) == 0) {
    mysql_query("ALTER TABLE rb_rekap_absen_guru ADD INDEX idx_nip_tgl (nip, tanggal);", $conn);
}

$checkIdxAbsenG = mysql_query("SHOW INDEX FROM rb_absensi_guru WHERE Key_name = 'idx_nip_tgl'", $conn);
if ($checkIdxAbsenG && mysql_num_rows($checkIdxAbsenG) == 0) {
    mysql_query("ALTER TABLE rb_absensi_guru ADD INDEX idx_nip_tgl (nip, tanggal);", $conn);
}

$checkIdxUts = mysql_query("SHOW INDEX FROM rb_nilai_uts WHERE Key_name = 'idx_jdwl_nisn'", $conn);
if ($checkIdxUts && mysql_num_rows($checkIdxUts) == 0) {
    mysql_query("ALTER TABLE rb_nilai_uts ADD INDEX idx_jdwl_nisn (kodejdwl, nisn);", $conn);
}

$checkIdxAgPiket = mysql_query("SHOW INDEX FROM rb_agenda_guru_piket WHERE Key_name = 'idx_nip_tgl'", $conn);
if ($checkIdxAgPiket && mysql_num_rows($checkIdxAgPiket) == 0) {
    mysql_query("ALTER TABLE rb_agenda_guru_piket ADD INDEX idx_nip_tgl (nip, tanggal);", $conn);
}

$checkColCatatanWali = mysql_query("SHOW COLUMNS FROM rb_nilai_pengetahuan LIKE 'catatan_walikelas'", $conn);
if ($checkColCatatanWali && mysql_num_rows($checkColCatatanWali) == 0) {
    mysql_query("ALTER TABLE rb_nilai_pengetahuan ADD COLUMN catatan_walikelas TEXT NULL AFTER deskripsi_terendah;", $conn);
}


function anti_injection($data)
{
	$filter = mysql_real_escape_string(stripslashes(strip_tags(htmlspecialchars($data, ENT_QUOTES))));
	return $filter;
}

function average($arr)
{
	if (!is_array($arr))
		return false;
	return array_sum($arr) / count($arr);
}

function cek_session_admin()
{
	$level = $_SESSION[level];
	if ($level != 'superuser' and $level != 'kepala' and $_SESSION['is_penjamin_mutu'] != true) {
		echo "<script>document.location='index.php';</script>";
	}
}

function cek_walikelas()
{
	session_start();
	$id = $_SESSION['id'];
	$kd = isset($_GET['id']) ? $_GET['id'] : '';

	$cek = mysql_query("SELECT kode_kelas FROM rb_kelas WHERE nip='$id'");
	if (mysql_num_rows($cek) > 0) {
		$data = mysql_fetch_array($cek);
		$_SESSION['walikelas'] = true;

		// Jika parameter kd tidak cocok dengan kode_kelas, tendang
		if ($kd != '' && $kd != $data['kode_kelas']) {
			echo "<script>alert('Akses ditolak!'); document.location='index.php';</script>";
			exit;
		}
	} else {
		unset($_SESSION['walikelas']);
		echo "<script>document.location='index.php';</script>";
		exit;
	}
}

function cek_session_adminkhusus()
{
	session_start();

	$level = $_SESSION['level'];

	// Izinkan hanya jika level termasuk allowed ATAU punya flag tertentu
	if (
		$level == 'admin' || $level == 'superuser' || $level == 'kepala' ||
		isset($_SESSION['is_bk']) && $_SESSION['is_bk'] == true ||
		isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true ||
		isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == true ||
		isset($_SESSION['is_kesiswaan']) && $_SESSION['is_kesiswaan'] == true ||
		isset($_SESSION['walikelas']) && $_SESSION['walikelas'] == true
	) {
		// Akses diperbolehkan
		return;
	}

	// Selain itu, tendang
	echo "<script>alert('Akses ditolak!'); document.location='index.php';</script>";
	exit;
}

function cek_session_guru()
{
	if (session_status() === PHP_SESSION_NONE) {
		if (is_dir('/tmp')) {
			ini_set('session.save_path', '/tmp');
		}
		ini_set('session.cookie_lifetime', 31536000);
		ini_set('session.gc_maxlifetime', 31536000);
		session_start();
	}
	$level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
	if ($level != 'guru' and $level != 'superuser' and $level != 'kepala' and $level != 'admin') {
		$target = file_exists('index.php') ? 'index.php' : '../index.php';
		echo "<script>document.location='$target';</script>";
		exit;
	}
}

function cek_session_siswa()
{
	if (session_status() === PHP_SESSION_NONE) {
		if (is_dir('/tmp')) {
			ini_set('session.save_path', '/tmp');
		}
		ini_set('session.cookie_lifetime', 31536000);
		ini_set('session.gc_maxlifetime', 31536000);
		session_start();
	}
	$level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
	if ($level != 'siswa') {
		$target = file_exists('index.php') ? 'index.php' : '../index.php';
		echo "<script>document.location='$target';</script>";
		exit;
	}
}
?>
