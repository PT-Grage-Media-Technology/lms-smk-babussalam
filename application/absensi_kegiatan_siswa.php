<?php
// Auto create table if not exists
@mysql_query("CREATE TABLE IF NOT EXISTS `rb_absensi_kegiatan_siswa` (
  `id_absensi_kegiatan_siswa` INT(11) NOT NULL AUTO_INCREMENT,
  `id_agenda_kegiatan_siswa` INT(11) NOT NULL,
  `kode_kelas` VARCHAR(10) NOT NULL,
  `nisn` VARCHAR(30) NOT NULL,
  `kode_kehadiran` ENUM('H','S','I','A') NOT NULL DEFAULT 'H',
  `tanggal` DATE NOT NULL,
  `waktu_input` DATETIME NOT NULL,
  `user_input` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id_absensi_kegiatan_siswa`),
  KEY `id_agenda_kegiatan_siswa` (`id_agenda_kegiatan_siswa`),
  KEY `nisn` (`nisn`),
  KEY `kode_kelas` (`kode_kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;");

$id_guru = mysql_real_escape_string($_SESSION['id']);
$user_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$is_kurikulum = (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true) || $user_level == 'superuser' || $user_level == 'kepala' || $user_level == 'admin';

// Cek apakah guru merupakan Wali Kelas
$q_wali = mysql_query("SELECT ke.*, gu.nama_guru FROM rb_kelas ke 
                       JOIN rb_guru gu ON ke.nip=gu.nip 
                       WHERE ke.nip='$id_guru'");
$is_wali = (mysql_num_rows($q_wali) > 0);
$data_wali = $is_wali ? mysql_fetch_array($q_wali) : null;

$is_readonly_guru = (!$is_wali && !$is_kurikulum);

// Tentukan kode_kelas & nama_kelas
$kode_kelas = '';
$nama_kelas = '';

if (isset($_GET['kode_kelas']) && !empty($_GET['kode_kelas'])) {
    $kode_kelas_param = mysql_real_escape_string($_GET['kode_kelas']);
    $q_kls = mysql_query("SELECT * FROM rb_kelas WHERE kode_kelas='$kode_kelas_param'");
    if (mysql_num_rows($q_kls) > 0) {
        $d_kls = mysql_fetch_array($q_kls);
        $kode_kelas = $d_kls['kode_kelas'];
        $nama_kelas = $d_kls['nama_kelas'];
    }
}

if (empty($kode_kelas) && $is_wali) {
    $kode_kelas = $data_wali['kode_kelas'];
    $nama_kelas = $data_wali['nama_kelas'];
}

// Handle Simpan / Perbarui Absensi Siswa
if (isset($_POST['simpan_absen_kegiatan']) || (isset($_POST['id_agenda']) && isset($_POST['nisn']))) {
    if ($is_readonly_guru) {
        echo "<script>
        alert('Akses ditolak! Anda bukan Wali Kelas sehingga tidak dapat mengisi atau mengubah absensi siswa.');
        document.location='index.php?view=absensi_kegiatan_siswa';
        </script>";
        exit;
    }
    $id_agenda_post = (int)$_POST['id_agenda'];
        $kode_kelas_post = mysql_real_escape_string($_POST['kode_kelas']);
        $nisn_arr = isset($_POST['nisn']) ? $_POST['nisn'] : array();
        $kehadiran_arr = isset($_POST['kehadiran']) ? $_POST['kehadiran'] : array();
        $tgl_post = mysql_real_escape_string($_POST['tanggal_kegiatan']);

        // Cek apakah agenda ini diset tidak memerlukan absensi siswa
        $q_chk_keg = mysql_query("SELECT is_absensi_siswa FROM rb_agenda_kegiatan_kurikulum WHERE id_agenda='$id_agenda_post'");
        $d_chk_keg = mysql_fetch_array($q_chk_keg);
        if ($d_chk_keg && $d_chk_keg['is_absensi_siswa'] == 'Tidak') {
            echo "<script>
            alert('Kegiatan ini diatur tidak memerlukan pengisian absensi siswa!');
            document.location='index.php?view=absensi_kegiatan_siswa&id_agenda=$id_agenda_post&kode_kelas=$kode_kelas_post';
            </script>";
            exit;
        }

        // Cek apakah sudah pernah absen sebelumnya untuk keperluan penentuan pesan
        $q_cek_double = mysql_query("SELECT id_absensi_kegiatan_siswa FROM rb_absensi_kegiatan_siswa 
                                     WHERE id_agenda_kegiatan_siswa='$id_agenda_post' 
                                     AND kode_kelas='$kode_kelas_post' 
                                     AND tanggal='$tgl_post' LIMIT 1");
        $is_update_action = (mysql_num_rows($q_cek_double) > 0);

        // Proteksi Server-Side: Pengeditan absensi siswa hanya diizinkan sebelum jam 16:00 WIB
        $current_hour_post = (int)date('H');
        if ($is_update_action && $current_hour_post >= 16) {
            echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                if (window.Swal) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Batas Waktu Edit Berakhir!',
                        text: 'Pengeditan absensi siswa hanya dapat dilakukan sebelum jam 16:00 WIB.',
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Tutup'
                    }).then(function() {
                        document.location='index.php?view=absensi_kegiatan_siswa&id_agenda=$id_agenda_post&kode_kelas=$kode_kelas_post';
                    });
                } else {
                    alert('Pengeditan absensi siswa hanya dapat dilakukan sebelum jam 16:00 WIB!');
                    document.location='index.php?view=absensi_kegiatan_siswa&id_agenda=$id_agenda_post&kode_kelas=$kode_kelas_post';
                }
            });
            </script>";
            exit;
        }

        if (!empty($nisn_arr) && $id_agenda_post > 0 && !empty($kode_kelas_post)) {
            // Optimisasi Server: Batch fetch data absensi siswa yang sudah ada untuk menghindari N+1 query
            $existing_map = array();
            $q_batch = mysql_query("SELECT id_absensi_kegiatan_siswa, nisn, kode_kehadiran 
                                    FROM rb_absensi_kegiatan_siswa 
                                    WHERE id_agenda_kegiatan_siswa='$id_agenda_post' 
                                    AND kode_kelas='$kode_kelas_post' 
                                    AND tanggal='$tgl_post'");
            if ($q_batch) {
                while ($row = mysql_fetch_assoc($q_batch)) {
                    $existing_map[$row['nisn']] = $row;
                }
            }

            foreach ($nisn_arr as $idx => $nisn_val) {
                $nisn_clean = mysql_real_escape_string($nisn_val);
                $kehadiran_val = mysql_real_escape_string($kehadiran_arr[$idx]);

                if (isset($existing_map[$nisn_clean])) {
                    $ex_row = $existing_map[$nisn_clean];
                    // Hanya jalankan UPDATE jika kode_kehadiran siswa benar-benar berubah!
                    if ($ex_row['kode_kehadiran'] != $kehadiran_val) {
                        $id_rec = intval($ex_row['id_absensi_kegiatan_siswa']);
                        mysql_query("UPDATE rb_absensi_kegiatan_siswa 
                                     SET kode_kehadiran='$kehadiran_val', 
                                         user_input='$id_guru', 
                                         waktu_input=NOW() 
                                     WHERE id_absensi_kegiatan_siswa='$id_rec'");
                    }
                } else {
                    // INSERT baru jika record belum tersedia
                    mysql_query("INSERT INTO rb_absensi_kegiatan_siswa 
                                 (id_agenda_kegiatan_siswa, kode_kelas, nisn, kode_kehadiran, tanggal, waktu_input, user_input) 
                                 VALUES 
                                 ('$id_agenda_post', '$kode_kelas_post', '$nisn_clean', '$kehadiran_val', '$tgl_post', NOW(), '$id_guru')");
                }
            }

            // Otomatis catat presensi guru karena absensi kegiatan siswa telah diselesaikan!
            $cek_absen_guru = mysql_query("SELECT id_absensi FROM rb_rekap_absen_guru WHERE nip = '$id_guru' AND tanggal = '$tgl_post'");
            if ($cek_absen_guru && mysql_num_rows($cek_absen_guru) == 0) {
                $target_name_str = isset($_SESSION['geo_target_name_today']) ? $_SESSION['geo_target_name_today'] : 'Kegiatan';
                $keterangan_guru = 'Hadir via Geolocation ' . mysql_real_escape_string($target_name_str) . ' (Absensi Siswa Selesai)';
                
                mysql_query("INSERT INTO rb_rekap_absen_guru 
                    (nip, kode_kehadiran, foto_bukti, keterangan, tanggal, waktu_input, status) 
                    VALUES ('$id_guru', 'hadir', '', '$keterangan_guru', '$tgl_post', NOW(), 1)");
            }

            if ($id_agenda_post > 0) {
                $koordinat_str = (isset($_SESSION['geo_lat_today']) && isset($_SESSION['geo_lng_today'])) 
                    ? mysql_real_escape_string($_SESSION['geo_lat_today'] . ',' . $_SESSION['geo_lng_today']) 
                    : '';
                $cek_keg_guru = mysql_query("SELECT id_absensi_kegiatan_guru FROM rb_absensi_kegiatan_guru WHERE id_agenda_kegiatan = '$id_agenda_post' AND nip = '$id_guru' AND tanggal = '$tgl_post'");
                if ($cek_keg_guru && mysql_num_rows($cek_keg_guru) == 0) {
                    mysql_query("INSERT INTO rb_absensi_kegiatan_guru 
                        (id_agenda_kegiatan, nip, kode_kehadiran, tanggal, waktu_input, user_input, koordinat) 
                        VALUES ('$id_agenda_post', '$id_guru', 'H', '$tgl_post', NOW(), '$id_guru', '$koordinat_str')");
                }
            }

            $_SESSION['geo_checked_today'] = $tgl_post;

            $swal_title = $is_update_action ? "Absensi Siswa Diperbarui!" : "Absensi Siswa Berhasil!";
            $swal_text = $is_update_action 
                ? "Perubahan data absensi kegiatan siswa berhasil disimpan.<br><b>Presensi Kehadiran Anda tetap TERHITUNG!</b>"
                : "Data absensi kegiatan siswa berhasil disimpan.<br><b>Presensi Kehadiran Anda kini TELAH TERHITUNG!</b>";

            echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                try { sessionStorage.removeItem('geo_popup_dismissed'); } catch(e) {}
                if (window.Swal) {
                    Swal.fire({
                        icon: 'success',
                        title: '$swal_title',
                        html: '$swal_text',
                        confirmButtonColor: '#00a65a',
                        confirmButtonText: 'Mantap, Siap!'
                    }).then(function() {
                        document.location='index.php?view=absensi_kegiatan_siswa&id_agenda=$id_agenda_post&kode_kelas=$kode_kelas_post';
                    });
                } else {
                    alert('Data absensi kegiatan siswa berhasil diproses!');
                    document.location='index.php?view=absensi_kegiatan_siswa&id_agenda=$id_agenda_post&kode_kelas=$kode_kelas_post';
                }
            });
            </script>";
        }
    }

    $id_agenda_selected = isset($_GET['id_agenda']) ? (int)$_GET['id_agenda'] : 0;

    $header_badge = "";
    if ($is_kurikulum) {
        $header_badge = "<span class='label label-primary pull-right' style='font-size: 14px; padding: 6px 12px;'><i class='fa fa-user-secret'></i> Akses Kurikulum</span>";
    } elseif ($is_wali) {
        $header_badge = "<span class='label label-success pull-right' style='font-size: 14px; padding: 6px 12px;'><i class='fa fa-user'></i> Wali Kelas : " . htmlspecialchars($nama_kelas) . "</span>";
    } else {
        $header_badge = "<span class='label label-info pull-right' style='font-size: 14px; padding: 6px 12px;'><i class='fa fa-eye'></i> Guru (Read Only)</span>";
    }

    echo "
    <div class='col-md-12'>
        <div class='box box-info'>
            <div class='box-header with-border'>
                <h3 class='box-title'>Agenda Kegiatan</h3>
                $header_badge
            </div>
            <div class='box-body'>";

    if ($id_agenda_selected > 0) {
        if ($is_readonly_guru) {
            echo "<div class='alert alert-warning' style='background-color: #f39c12 !important; border-color: #e08e0b !important; color: #fff !important;'>
                <h4><i class='icon fa fa-warning'></i> Akses Dibatasi</h4>
                Halaman detail absensi siswa hanya dapat diakses oleh Wali Kelas atau Tim Kurikulum.<br><br>
                <a href='index.php?view=absensi_kegiatan_siswa' class='btn btn-sm btn-default'><i class='fa fa-arrow-left'></i> Kembali ke Daftar Agenda</a>
            </div>";
        } else {
            // =========================================================================
            // MODUL 1: FORM ABSENSI SISWA (DETAIL VIEW)
            // =========================================================================
            $q_selected_ag = mysql_query("SELECT * FROM rb_agenda_kegiatan_kurikulum WHERE id_agenda='$id_agenda_selected'");
        $data_ag = mysql_fetch_array($q_selected_ag);

        if (!$data_ag) {
            echo "<div class='alert alert-danger'>Agenda kegiatan tidak ditemukan. <a href='index.php?view=absensi_kegiatan_siswa' class='btn btn-xs btn-default'>Kembali</a></div>";
        } else {
            $is_need_absen_form = (empty($data_ag['is_absensi_siswa']) || $data_ag['is_absensi_siswa'] == 'Ya');

            // Ambil daftar Wali Kelas yang terpilih di agenda ini (Tanpa Duplikat)
            $wk_list_agenda = array();
            if ($data_ag['tipe_guru'] == 'semua') {
                $q_wk_all = mysql_query("SELECT k.kode_kelas, k.nama_kelas, g.nip, g.nama_guru 
                                         FROM rb_kelas k 
                                         JOIN rb_guru g ON k.nip = g.nip 
                                         WHERE k.nip IS NOT NULL AND k.nip != '' 
                                         GROUP BY k.kode_kelas 
                                         ORDER BY k.nama_kelas ASC");
                while ($w = mysql_fetch_array($q_wk_all)) {
                    $wk_list_agenda[] = $w;
                }
            } else {
                $q_wk_spec = mysql_query("SELECT k.kode_kelas, k.nama_kelas, g.nip, g.nama_guru 
                                          FROM rb_agenda_kegiatan_kurikulum_guru ag 
                                          JOIN rb_kelas k ON ag.nip = k.nip 
                                          JOIN rb_guru g ON k.nip = g.nip 
                                          WHERE ag.id_agenda_kegiatan = '$id_agenda_selected' 
                                          GROUP BY k.kode_kelas 
                                          ORDER BY k.nama_kelas ASC");
                while ($w = mysql_fetch_array($q_wk_spec)) {
                    $wk_list_agenda[] = $w;
                }
            }

            // Jika kode_kelas belum terpilih
            if (empty($kode_kelas) && !empty($wk_list_agenda)) {
                $kode_kelas = $wk_list_agenda[0]['kode_kelas'];
                $nama_kelas = $wk_list_agenda[0]['nama_kelas'];
            }

            $tgl_start_clean = date('Y-m-d', strtotime($data_ag['tanggal']));
            $tgl_end_clean   = (!empty($data_ag['tanggal_selesai']) && $data_ag['tanggal_selesai'] != '0000-00-00 00:00:00') ? date('Y-m-d', strtotime($data_ag['tanggal_selesai'])) : $tgl_start_clean;

            $date_range = array();
            $c_dt = $tgl_start_clean;
            while (strtotime($c_dt) <= strtotime($tgl_end_clean)) {
                $date_range[] = $c_dt;
                $c_dt = date('Y-m-d', strtotime("$c_dt +1 day"));
            }

            $tgl_pilihan = isset($_GET['tanggal']) ? mysql_real_escape_string($_GET['tanggal']) : '';
            if (empty($tgl_pilihan) || !in_array($tgl_pilihan, $date_range)) {
                $tgl_pilihan = in_array(date('Y-m-d'), $date_range) ? date('Y-m-d') : $tgl_start_clean;
            }
            $tgl_kegiatan_clean = $tgl_pilihan;

            $q_cek_absen_form = mysql_query("SELECT id_absensi_kegiatan_siswa FROM rb_absensi_kegiatan_siswa 
                                             WHERE id_agenda_kegiatan_siswa='$id_agenda_selected' 
                                             AND kode_kelas='$kode_kelas' 
                                             AND tanggal='$tgl_kegiatan_clean' LIMIT 1");
            $is_already_submitted = (mysql_num_rows($q_cek_absen_form) > 0);

            // Cek batas waktu edit (sampai jam 16:00 WIB)
            $current_hour = (int)date('H');
            $is_allow_edit_time = ($current_hour < 16);
            $is_edit_mode = ($is_already_submitted && isset($_GET['mode']) && $_GET['mode'] == 'edit' && $is_allow_edit_time);

            // Jika agenda diatur TIDAK perlu absensi siswa, paksa status Read-Only!
            if (!$is_need_absen_form) {
                $is_already_submitted = true;
            }

            echo "
            <div class='mb-3' style='margin-bottom: 15px;'>
                <a href='index.php?view=absensi_kegiatan_siswa' class='btn btn-default btn-sm'>
                    <i class='fa fa-arrow-left'></i> Kembali ke Daftar Agenda
                </a>
            </div>";

            // Dropdown Pilihan Wali Kelas untuk Kurikulum / Guru (Read Only) dengan Tom Select Search
            if (!empty($wk_list_agenda) && ($is_kurikulum || $is_readonly_guru)) {
                echo "
                <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap4.min.css'>
                <script src='https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js'></script>
                
                <div class='box box-solid box-primary' style='border:1px solid #3c8dbc; margin-bottom:15px;'>
                    <div class='box-body' style='background:#f4f8fb; padding:15px;'>
                        <div class='form-group' style='margin-bottom:0;'>
                            <label style='font-size:14px; color:#222; margin-bottom:8px;'><i class='fa fa-search text-primary'></i> Cari & Pilih Wali Kelas / Kelas di Agenda Ini (Tom Select):</label>
                            <select id='selectWaliKelasTom' placeholder='Cari NAMA GURU atau KELAS di sini...' autocomplete='off' style='width:100%; font-size:15px;'>";
                foreach ($wk_list_agenda as $wk_item) {
                    $q_chk = mysql_query("SELECT id_absensi_kegiatan_siswa FROM rb_absensi_kegiatan_siswa 
                                          WHERE id_agenda_kegiatan_siswa = '$id_agenda_selected' 
                                          AND kode_kelas = '{$wk_item['kode_kelas']}' 
                                          AND tanggal = '$tgl_kegiatan_clean' LIMIT 1");
                    
                    if (!$is_need_absen_form) {
                        $st_str = "[ℹ️ Tidak Perlu Absen]";
                    } else {
                        $st_str = (mysql_num_rows($q_chk) > 0) ? "[✓ Sudah Absen]" : "[⏳ Belum Absen]";
                    }
                    
                    $selected_opt = ($wk_item['kode_kelas'] == $kode_kelas) ? "selected='selected'" : "";
                    echo "<option value='index.php?view=absensi_kegiatan_siswa&id_agenda=$id_agenda_selected&kode_kelas={$wk_item['kode_kelas']}&tanggal=$tgl_kegiatan_clean' $selected_opt>
                            Wali Kelas {$wk_item['nama_kelas']} - {$wk_item['nama_guru']} $st_str
                          </option>";
                }
                echo "      </select>
                        </div>
                    </div>
                </div>";
            }

            if (empty($kode_kelas)) {
                echo "<div class='alert alert-warning'>Tidak ada wali kelas terpilih pada agenda kegiatan ini.</div>";
            } else {
                if ($is_readonly_guru) {
                    echo "
                    <div class='alert alert-info' style='background-color: #00c0ef !important; border-color: #00acd6 !important; color: #fff !important;'>
                        <h4><i class='icon fa fa-eye'></i> Data Absensi Siswa (Read-Only)</h4>
                        Anda sedang melihat data absensi siswa kelas <b>" . htmlspecialchars($nama_kelas) . "</b>. Karena Anda bukan Wali Kelas, halaman ini ditampilkan dalam mode <b>Read-Only (Hanya Lihat Data)</b>.
                    </div>";
                } elseif (!$is_need_absen_form) {
                    echo "
                    <div class='alert alert-warning' style='background-color: #f39c12 !important; border-color: #e08e0b !important; color: #fff !important;'>
                        <h4><i class='icon fa fa-info-circle'></i> Agenda Tidak Memerlukan Absensi Siswa</h4>
                        Kegiatan ini diatur untuk <b>tidak memerlukan pengisian absensi siswa</b>. Halaman di bawah ini ditampilkan dalam mode <b>Read-Only (Terkunci)</b>.
                    </div>";
                } elseif ($is_edit_mode) {
                    echo "
                    <div class='alert alert-warning' style='background-color: #f39c12 !important; border-color: #e08e0b !important; color: #fff !important;'>
                        <h4><i class='icon fa fa-edit'></i> Mode Edit / Perbarui Data Absensi</h4>
                        Anda sedang dalam <b>Mode Edit</b>. Silakan ubah data kehadiran siswa (misal: Sakit / Izin / Alpha) di bawah ini lalu klik <b>Perbarui Data Absensi Siswa</b>.
                    </div>";
                } elseif ($is_already_submitted) {
                    echo "
                    <div class='alert alert-success' style='background-color: #00a65a !important; border-color: #008d4c !important; color: #fff !important;'>
                        <h4><i class='icon fa fa-check-circle'></i> Riwayat Absensi Kegiatan (Sudah Disimpan)</h4>
                        Absensi kegiatan siswa untuk kelas <b>" . htmlspecialchars($nama_kelas) . "</b> pada agenda ini <b>telah berhasil disimpan</b>. Form di bawah ini ditampilkan sebagai riwayat (Read-Only). Klik tombol <b>Edit Absen Siswa</b> di bawah jika ingin mengubah data (sebelum jam 16:00 WIB).
                    </div>";
                } else {
                    echo "
                    <div class='alert alert-info' style='background-color: #00c0ef !important; border-color: #00acd6 !important; color: #fff !important;'>
                        <h4><i class='icon fa fa-pencil'></i> Form Pengisian Absensi</h4>
                        Silakan isi status kehadiran siswa kelas <b>" . htmlspecialchars($nama_kelas) . "</b> untuk kegiatan di bawah ini, lalu klik <b>Simpan Absensi Siswa</b>.
                    </div>";
                }

                echo "
                <div class='box box-primary'>
                    <div class='box-header with-border'>
                        <h3 class='box-title'><i class='fa fa-list-alt'></i> Form Absensi Siswa Kelas <b>" . htmlspecialchars($nama_kelas) . "</b></h3>
                        <br><small style='color:#555;'>Kegiatan: <b>" . htmlspecialchars($data_ag['nama_kegiatan']) . "</b> (" . tgl_indo($tgl_kegiatan_clean) . ")</small>
                    </div>
                    <form id='formAbsenKegiatanSiswa' data-no-sweet='true' method='POST' action=''>
                        <input type='hidden' name='simpan_absen_kegiatan' value='1'>
                        <input type='hidden' name='id_agenda' value='$id_agenda_selected'>
                        <input type='hidden' name='kode_kelas' value='$kode_kelas'>
                        <input type='hidden' name='tanggal_kegiatan' value='$tgl_kegiatan_clean'>
                        <div class='box-body'>
                            <div class='table-responsive'>
                                <table class='table table-bordered table-striped table-condensed'>
                                    <thead>
                                        <tr style='background-color: #3c8dbc; color: #fff;'>
                                            <th width='40px'>No</th>
                                            <th>NISN</th>
                                            <th>NIPD</th>
                                            <th>Nama Siswa</th>
                                            <th>Jenis Kelamin</th>
                                            <th width='150px'>Kehadiran</th>
                                        </tr>
                                    </thead>
                                    <tbody>";

                $q_siswa = mysql_query("SELECT s.*, jk.jenis_kelamin 
                                        FROM rb_siswa s 
                                        LEFT JOIN rb_jenis_kelamin jk ON s.id_jenis_kelamin=jk.id_jenis_kelamin 
                                        WHERE s.kode_kelas='$kode_kelas' AND s.status_siswa='Aktif' 
                                        ORDER BY s.nama ASC");

                if (mysql_num_rows($q_siswa) == 0) {
                    echo "<tr><td colspan='6' style='text-align:center;'>Tidak ada data siswa aktif di kelas ini.</td></tr>";
                } else {
                    $no_s = 1;
                    $disabled_attr = ($is_readonly_guru || !$is_need_absen_form || ($is_already_submitted && !$is_edit_mode)) ? "disabled='disabled'" : "";
                    while ($s = mysql_fetch_array($q_siswa)) {
                        $q_existing = mysql_query("SELECT kode_kehadiran FROM rb_absensi_kegiatan_siswa 
                                                   WHERE id_agenda_kegiatan_siswa='$id_agenda_selected' 
                                                   AND kode_kelas='$kode_kelas' 
                                                   AND nisn='$s[nisn]' 
                                                   AND tanggal='$tgl_kegiatan_clean'");
                        $existing_kh = mysql_fetch_array($q_existing);
                        $val_kh = $existing_kh ? $existing_kh['kode_kehadiran'] : 'H';

                        $opt_h = ($val_kh == 'H') ? 'selected' : '';
                        $opt_s = ($val_kh == 'S') ? 'selected' : '';
                        $opt_i = ($val_kh == 'I') ? 'selected' : '';
                        $opt_a = ($val_kh == 'A') ? 'selected' : '';

                        $jk_label = ($s['id_jenis_kelamin'] == 1 || strtoupper($s['jenis_kelamin']) == 'LAKU-LAKI') ? 'L' : 'P';

                        echo "<tr>
                                <td>$no_s</td>
                                <td>" . htmlspecialchars($s['nisn']) . "
                                    <input type='hidden' name='nisn[]' value='" . htmlspecialchars($s['nisn']) . "'>
                                </td>
                                <td>" . htmlspecialchars($s['nipd']) . "</td>
                                <td><b>" . htmlspecialchars($s['nama']) . "</b></td>
                                <td>$jk_label</td>
                                <td>
                                    <select name='kehadiran[]' class='form-control input-sm' $disabled_attr>
                                        <option value='H' $opt_h>Hadir</option>
                                        <option value='S' $opt_s>Sakit</option>
                                        <option value='I' $opt_i>Izin</option>
                                        <option value='A' $opt_a>Alpha</option>
                                    </select>
                                </td>
                              </tr>";
                        $no_s++;
                    }
                }

                echo "              </tbody>
                                </table>
                            </div>
                        </div>
                        <div class='box-footer'>";
                if ($is_readonly_guru) {
                    echo "        <span class='btn btn-default pull-right disabled' style='cursor: not-allowed;'>
                                <i class='fa fa-lock'></i> Akses Read-Only (Hanya Wali Kelas yang dapat mengisi absensi)
                            </span>";
                } elseif (!$is_need_absen_form) {
                    echo "        <span class='btn btn-default pull-right disabled' style='cursor: not-allowed;'>
                                <i class='fa fa-lock'></i> Absensi Terkunci (Tidak Perlu Absen)
                            </span>";
                } elseif ($is_edit_mode) {
                    echo "        <button type='submit' name='simpan_absen_kegiatan' id='btnSimpanAbsenKegiatan' class='btn btn-warning pull-right'>
                                <i class='fa fa-save'></i> Perbarui Data Absensi Siswa
                            </button>
                            <a href='index.php?view=absensi_kegiatan_siswa&id_agenda=$id_agenda_selected&kode_kelas=$kode_kelas' class='btn btn-default pull-right' style='margin-right:10px;'>
                                <i class='fa fa-times'></i> Batal Edit
                            </a>";
                } elseif ($is_already_submitted) {
                    if (!$is_allow_edit_time) {
                        echo "        <button type='button' id='btnEditExpired' class='btn btn-default pull-right'>
                                    <i class='fa fa-lock'></i> Edit Absen Siswa (Waktu Berakhir)
                                </button>";
                    } else {
                        echo "        <button type='button' id='btnBukaEditAbsen' class='btn btn-warning pull-right'>
                                    <i class='fa fa-edit'></i> Edit Absen Siswa
                                </button>";
                    }
                } else {
                    echo "        <button type='submit' name='simpan_absen_kegiatan' id='btnSimpanAbsenKegiatan' class='btn btn-success pull-right'>
                                <i class='fa fa-save'></i> Simpan Absensi Siswa
                            </button>";
                }
                echo "    </div>
                    </form>
                </div>";

                // Script konfirmasi SweetAlert & Button Handlers
                echo "
                <script type='text/javascript'>
                document.addEventListener('DOMContentLoaded', function() {
                    // Handler Tombol Edit Expired (Jam >= 16:00 WIB)
                    var btnExpired = document.getElementById('btnEditExpired');
                    if (btnExpired) {
                        btnExpired.addEventListener('click', function() {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Batas Waktu Edit Berakhir!',
                                    text: 'Pengeditan absensi siswa hanya dapat dilakukan sebelum jam 16:00 WIB.',
                                    confirmButtonColor: '#d33',
                                    confirmButtonText: 'Tutup'
                                });
                            } else {
                                alert('Pengeditan absensi siswa hanya dapat dilakukan sebelum jam 16:00 WIB!');
                            }
                        });
                    }

                    // Handler Tombol Buka Mode Edit (Jam < 16:00 WIB)
                    var btnBukaEdit = document.getElementById('btnBukaEditAbsen');
                    if (btnBukaEdit) {
                        btnBukaEdit.addEventListener('click', function() {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'question',
                                    title: 'Edit Data Absensi Siswa?',
                                    text: 'Apakah Anda yakin ingin membuka mode edit untuk mengubah data kehadiran siswa pada agenda ini?',
                                    showCancelButton: true,
                                    confirmButtonColor: '#f39c12',
                                    cancelButtonColor: '#777',
                                    confirmButtonText: '<i class=\"fa fa-edit\"></i> Ya, Buka Mode Edit',
                                    cancelButtonText: 'Batal'
                                }).then(function(result) {
                                    if (result.isConfirmed) {
                                        window.location.href = 'index.php?view=absensi_kegiatan_siswa&id_agenda=$id_agenda_selected&kode_kelas=$kode_kelas&mode=edit';
                                    }
                                });
                            } else {
                                if (confirm('Apakah Anda yakin ingin membuka mode edit untuk mengubah data kehadiran siswa pada agenda ini?')) {
                                    window.location.href = 'index.php?view=absensi_kegiatan_siswa&id_agenda=$id_agenda_selected&kode_kelas=$kode_kelas&mode=edit';
                                }
                            }
                        });
                    }

                    // Handler Submit Form Absensi
                    var form = document.getElementById('formAbsenKegiatanSiswa');
                    if (form) {
                        form.addEventListener('submit', function(e) {
                            if (form.getAttribute('data-confirmed') === 'true') {
                                return true;
                            }
                            e.preventDefault();

                            var isEditMode = " . ($is_edit_mode ? 'true' : 'false') . ";
                            var titleText = isEditMode ? 'Perbarui Data Absensi?' : 'Simpan Data Absensi?';
                            var bodyText = isEditMode 
                                ? 'Apakah Anda yakin ingin memperbarui perubahan data absensi siswa pada agenda ini?' 
                                : 'Apakah Anda yakin data absensi siswa yang diinput sudah benar?';
                            var confirmBtnText = isEditMode ? 'Ya, Perbarui Data' : 'Ya, Simpan Data';
                            var confirmBtnColor = isEditMode ? '#f39c12' : '#00a65a';

                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'question',
                                    title: titleText,
                                    text: bodyText,
                                    showCancelButton: true,
                                    confirmButtonColor: confirmBtnColor,
                                    cancelButtonColor: '#777',
                                    confirmButtonText: '<i class=\"fa fa-check\"></i> ' + confirmBtnText,
                                    cancelButtonText: 'Batal'
                                }).then(function(result) {
                                    if (result.isConfirmed) {
                                        form.setAttribute('data-confirmed', 'true');
                                        if (typeof Swal !== 'undefined') {
                                            Swal.fire({
                                                title: 'Memproses Absensi...',
                                                text: 'Mohon tunggu sebentar',
                                                allowOutsideClick: false,
                                                allowEscapeKey: false,
                                                showConfirmButton: false,
                                                didOpen: function() {
                                                    Swal.showLoading();
                                                }
                                            });
                                        }
                                        form.submit();
                                    }
                                });
                            } else {
                                if (confirm(bodyText)) {
                                    form.setAttribute('data-confirmed', 'true');
                                    form.submit();
                                }
                            }
                        });
                    }
                });
                </script>";
            }
        }
    }

    } else {
        // =========================================================================
        // MODUL 2: DAFTAR AGENDA KEGIATAN GURU (HALAMAN UTAMA - RINGKAS)
        // =========================================================================
        $hero_info_text = "";
        if ($is_kurikulum) {
            $hero_info_text = "Pilih agenda kegiatan di bawah ini untuk melihat dan mengelola <b>Wali Kelas terpilih</b> dalam pengisian absensi siswa.";
            $q_agenda_list = mysql_query("SELECT * FROM rb_agenda_kegiatan_kurikulum ORDER BY tanggal DESC, id_agenda DESC");
        } elseif ($is_wali) {
            $hero_info_text = "Anda terdaftar sebagai <b>Wali Kelas " . htmlspecialchars($nama_kelas) . "</b>. Pilih agenda kegiatan di bawah ini untuk mengisi absensi siswa kelas Anda.";
            $q_agenda_list = mysql_query("SELECT DISTINCT a.* 
                                           FROM rb_agenda_kegiatan_kurikulum a 
                                           LEFT JOIN rb_agenda_kegiatan_kurikulum_guru b ON a.id_agenda = b.id_agenda_kegiatan 
                                           WHERE a.tipe_guru = 'semua' OR b.nip = '$id_guru' 
                                           ORDER BY a.tanggal DESC, a.id_agenda DESC");
        } else {
            $hero_info_text = "Berikut adalah daftar agenda kegiatan guru yang Anda ikuti <b>(Mode Read-Only)</b>.";
            $q_agenda_list = mysql_query("SELECT DISTINCT a.* 
                                           FROM rb_agenda_kegiatan_kurikulum a 
                                           LEFT JOIN rb_agenda_kegiatan_kurikulum_guru b ON a.id_agenda = b.id_agenda_kegiatan 
                                           WHERE a.tipe_guru = 'semua' OR b.nip = '$id_guru' 
                                           ORDER BY a.tanggal DESC, a.id_agenda DESC");
        }

        if (mysql_num_rows($q_agenda_list) == 0) {
            echo "<div class='alert alert-warning'>Belum ada agenda kegiatan guru yang tersedia.</div>";
        } else {
            $th_action_html = "<th width='160px' style='text-align:center;'>Aksi</th>";
            echo "
            <style>
            .card-hero-agenda {
                background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
                color: #ffffff;
                border-radius: 12px;
                padding: 18px 24px;
                margin-bottom: 20px;
                box-shadow: 0 10px 25px -5px rgba(15,23,42,0.15);
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 15px;
            }
            .card-hero-agenda h4 {
                margin: 0 0 4px 0;
                font-weight: 700;
                font-size: 18px;
                color: #ffffff;
            }
            .card-hero-agenda p {
                margin: 0;
                opacity: 0.85;
                font-size: 13px;
            }
            .legend-pill-group {
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
                align-items: center;
            }
            .legend-pill-hadir {
                background: rgba(16, 185, 129, 0.15);
                color: #34d399;
                border: 1px solid rgba(52, 211, 153, 0.3);
                padding: 5px 12px;
                border-radius: 20px;
                font-size: 11px;
                font-weight: 600;
            }
            .legend-pill-absen {
                background: rgba(245, 158, 11, 0.15);
                color: #fbbf24;
                border: 1px solid rgba(251, 191, 36, 0.3);
                padding: 5px 12px;
                border-radius: 20px;
                font-size: 11px;
                font-weight: 600;
            }
            .table-agenda-container {
                background: #ffffff;
                border-radius: 12px;
                box-shadow: 0 4px 20px rgba(0,0,0,0.04);
                border: 1px solid #e2e8f0;
                overflow: hidden;
                margin-bottom: 25px;
            }
            .table-agenda-custom {
                margin-bottom: 0 !important;
            }
            .table-agenda-custom th {
                background: #f8fafc;
                color: #475569;
                font-weight: 700;
                font-size: 12px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                border-bottom: 2px solid #e2e8f0 !important;
                padding: 14px 16px !important;
            }
            .row-main-agenda {
                background-color: #ffffff !important;
                border-top: 2px solid #e2e8f0 !important;
            }
            .row-main-agenda td {
                padding: 14px 16px !important;
                vertical-align: middle !important;
            }
            .row-main-agenda:hover {
                background-color: #f8fafc !important;
            }
            .sub-hari-row-hadir {
                background-color: #ffffff !important;
                border-left: 4px solid #10b981 !important;
            }
            .sub-hari-row-hadir:hover {
                background-color: #f0fdf4 !important;
            }
            .sub-hari-row-absen {
                background-color: #ffffff !important;
                border-left: 4px solid #f59e0b !important;
            }
            .sub-hari-row-absen:hover {
                background-color: #fffbe6 !important;
            }
            .sub-hari-row td {
                border-top: 1px dashed #f1f5f9 !important;
                padding: 10px 16px !important;
                vertical-align: middle !important;
            }
            .icon-tree-branch {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 26px;
                height: 26px;
                background: #f1f5f9;
                color: #64748b;
                border-radius: 50%;
                font-size: 11px;
            }
            .badge-tgl-pill {
                background: #eff6ff;
                color: #1d4ed8;
                padding: 5px 14px;
                border-radius: 20px;
                font-size: 11px;
                font-weight: 700;
                display: inline-block;
                border: 1px solid #bfdbfe;
            }
            .badge-today-pill {
                background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                color: #fff;
                font-size: 10px;
                font-weight: 700;
                border-radius: 12px;
                padding: 3px 8px;
                margin-left: 6px;
                box-shadow: 0 2px 5px rgba(16,185,129,0.25);
            }
            .btn-modern-action {
                border-radius: 6px !important;
                font-weight: 600 !important;
                padding: 5px 12px !important;
                box-shadow: 0 2px 4px rgba(0,0,0,0.06) !important;
                transition: all 0.2s ease !important;
            }
            .btn-modern-action:hover {
                transform: translateY(-1px);
                box-shadow: 0 4px 8px rgba(0,0,0,0.12) !important;
            }
            @media (max-width: 768px) {
                .table-responsive {
                    border: 0;
                    margin-bottom: 15px;
                    overflow-x: auto;
                    -webkit-overflow-scrolling: touch;
                }
            }
            </style>

            <div class='card-hero-agenda'>
                <div>
                    <h4><i class='fa fa-calendar-check-o text-warning'></i> Agenda Kegiatan & Presensi Guru</h4>
                    <p>$hero_info_text</p>
                </div>
                <div class='legend-pill-group'>
                    <span class='legend-pill-hadir'><i class='fa fa-check-circle'></i> Garis Hijau: Guru Hadir</span>
                    <span class='legend-pill-absen'><i class='fa fa-clock-o'></i> Garis Oranye: Belum Presensi</span>
                </div>
            </div>

            <div class='table-agenda-container'>
                <div class='table-responsive'>
                    <table class='table table-agenda-custom table-hover' style='vertical-align:middle;'>
                        <thead>
                            <tr>
                                <th width='45px' style='text-align:center;'>No</th>
                                <th>Nama Agenda Kegiatan</th>
                                <th>Waktu Pelaksanaan</th>
                                <th>Status Presensi & Absensi</th>
                                $th_action_html
                            </tr>
                        </thead>
                        <tbody>";

            $no_ag = 1;
            $nama_hari_indo = array('Sunday'=>'Minggu', 'Monday'=>'Senin', 'Tuesday'=>'Selasa', 'Wednesday'=>'Rabu', 'Thursday'=>'Kamis', 'Friday'=>'Jumat', 'Saturday'=>'Sabtu');

            while ($ag = mysql_fetch_array($q_agenda_list)) {
                $tgl_start_clean = date('Y-m-d', strtotime($ag['tanggal']));
                $tgl_end_clean   = (!empty($ag['tanggal_selesai']) && $ag['tanggal_selesai'] != '0000-00-00 00:00:00') ? date('Y-m-d', strtotime($ag['tanggal_selesai'])) : $tgl_start_clean;

                $date_range = array();
                $c_dt = $tgl_start_clean;
                while (strtotime($c_dt) <= strtotime($tgl_end_clean)) {
                    $date_range[] = $c_dt;
                    $c_dt = date('Y-m-d', strtotime("$c_dt +1 day"));
                }
                $total_days = count($date_range);
                $is_need_absen = (empty($ag['is_absensi_siswa']) || $ag['is_absensi_siswa'] == 'Ya');

                $tgl_m_str = date('d-m-Y H:i', strtotime($ag['tanggal']));
                $tgl_s_str = (!empty($ag['tanggal_selesai']) && $ag['tanggal_selesai'] != '0000-00-00 00:00:00') ? date('d-m-Y H:i', strtotime($ag['tanggal_selesai'])) : $tgl_m_str;
                $tgl_display = ($tgl_m_str != $tgl_s_str) ? "$tgl_m_str s/d $tgl_s_str" : $tgl_m_str;

                // Query Wali Kelas Terpilih di Agenda ini (Tanpa Duplikat)
                $wk_rows = array();
                if ($ag['tipe_guru'] == 'semua') {
                    $q_wk = mysql_query("SELECT k.kode_kelas, k.nama_kelas, g.nip, g.nama_guru 
                                         FROM rb_kelas k 
                                         JOIN rb_guru g ON k.nip = g.nip 
                                         WHERE k.nip IS NOT NULL AND k.nip != '' 
                                         GROUP BY k.kode_kelas 
                                         ORDER BY k.nama_kelas ASC");
                    while ($w = mysql_fetch_array($q_wk)) {
                        $wk_rows[] = $w;
                    }
                } else {
                    $q_wk = mysql_query("SELECT k.kode_kelas, k.nama_kelas, g.nip, g.nama_guru 
                                         FROM rb_agenda_kegiatan_kurikulum_guru ag 
                                         JOIN rb_kelas k ON ag.nip = k.nip 
                                         JOIN rb_guru g ON k.nip = g.nip 
                                         WHERE ag.id_agenda_kegiatan = '$ag[id_agenda]' 
                                         GROUP BY k.kode_kelas 
                                         ORDER BY k.nama_kelas ASC");
                    while ($w = mysql_fetch_array($q_wk)) {
                        $wk_rows[] = $w;
                    }
                }

                $ket_text = htmlspecialchars($ag['keterangan']);

                // Render Main Agenda Row
                echo "<tr class='row-main-agenda'>
                        <td style='text-align:center; vertical-align:middle; font-weight:700; color:#64748b;'>$no_ag</td>
                        <td style='vertical-align:middle;'>
                            <b style='color:#0f172a; font-size:14px;'><i class='fa fa-calendar-check-o text-primary' style='margin-right:5px;'></i> " . htmlspecialchars($ag['nama_kegiatan']) . "</b>
                            " . ($total_days > 1 ? "<div style='margin-top:4px;'><span class='label label-info' style='font-size:10px; border-radius:8px; padding:2px 7px;'><i class='fa fa-calendar'></i> $total_days Hari Pelaksanaan</span></div>" : "") . "
                        </td>
                        <td style='vertical-align:middle;'><div class='badge-tgl-agenda'><i class='fa fa-clock-o text-primary'></i> " . $tgl_display . "</div></td>
                        <td style='vertical-align:middle;'><small style='color:#475569;'>" . $ket_text . "</small></td>
                        <td style='text-align:center; vertical-align:middle;'>
                            <a href='index.php?view=absensi_kegiatan_siswa&id_agenda=" . $ag['id_agenda'] . ($is_kurikulum ? "" : "&kode_kelas=$kode_kelas") . "' class='btn btn-xs btn-default btn-modern-action' style='border-color:#cbd5e1; color:#334155;'><i class='fa fa-eye'></i> Detail Agenda</a>
                        </td>
                      </tr>";

                // Render Sub-Rows for each Date
                foreach ($date_range as $dt_idx => $dt_cur) {
                    $day_name = isset($nama_hari_indo[date('l', strtotime($dt_cur))]) ? $nama_hari_indo[date('l', strtotime($dt_cur))] : '';
                    $tgl_str  = tgl_indo($dt_cur);
                    $is_today = ($dt_cur == date('Y-m-d'));
                    $badge_today = $is_today ? "<span class='badge-today-pill'><i class='fa fa-bolt'></i> Hari Ini</span>" : "";

                    // Cek Kehadiran Guru ($id_guru) pada agenda & tanggal ini
                    $q_chk_g_keg = mysql_query("SELECT id_absensi_kegiatan_guru FROM rb_absensi_kegiatan_guru 
                                                WHERE id_agenda_kegiatan = '{$ag['id_agenda']}' 
                                                AND nip = '$id_guru' 
                                                AND tanggal = '$dt_cur' LIMIT 1");
                    $is_guru_hadir = ($q_chk_g_keg && mysql_num_rows($q_chk_g_keg) > 0);

                    if (!$is_guru_hadir) {
                        $q_chk_g_rk = mysql_query("SELECT id_absensi FROM rb_rekap_absen_guru 
                                                   WHERE nip = '$id_guru' 
                                                   AND tanggal = '$dt_cur' 
                                                   AND (LOWER(kode_kehadiran) = 'hadir' OR LOWER(kode_kehadiran) = 'h') 
                                                   AND status = '1' LIMIT 1");
                        $is_guru_hadir = ($q_chk_g_rk && mysql_num_rows($q_chk_g_rk) > 0);
                    }

                    $row_class = $is_guru_hadir ? "sub-hari-row-hadir" : "sub-hari-row-absen";

                    $badge_guru_presensi = $is_guru_hadir 
                        ? "<span style='background:#dcfce7; color:#15803d; border:1px solid #86efac; padding:3px 9px; border-radius:12px; font-size:11px; font-weight:600;'><i class='fa fa-check-circle'></i> Guru: Hadir</span>"
                        : "<span style='background:#fff7ed; color:#c2410c; border:1px solid #ffedd5; padding:3px 9px; border-radius:12px; font-size:11px; font-weight:600;'><i class='fa fa-clock-o'></i> Guru: Belum Presensi</span>";

                    // Tombol Presensi GPS Guru (jika hari ini)
                    $btn_gps_guru = "";
                    if ($is_today) {
                        if ($is_guru_hadir) {
                            $btn_gps_guru = "<button type='button' class='btn btn-xs btn-success btn-modern-action' disabled style='background:#059669; border:none; margin-right:3px;'><i class='fa fa-check-circle'></i> Presensi Hadir (GPS)</button>";
                        } else {
                            $btn_gps_guru = "<button type='button' class='btn btn-xs btn-info trigger-gps-absen btn-modern-action' data-id='{$ag['id_agenda']}' data-nama='" . htmlspecialchars($ag['nama_kegiatan']) . "' style='background:linear-gradient(135deg, #06b6d4 0%, #0891b2 100%); border:none; margin-right:3px;'><i class='fa fa-map-marker'></i> Absen Kehadiran (GPS)</button>";
                        }
                    }

                    if (!$is_need_absen) {
                        $status_badge_sis = "<span class='label label-default' style='font-size:11px; padding:3px 8px; border-radius:10px;'><i class='fa fa-info-circle'></i> Tidak Perlu Absen Siswa</span>";
                        $ket_sub_display = $badge_guru_presensi . " " . $status_badge_sis;
                        $btn_action = "<a href='index.php?view=absensi_kegiatan_siswa&id_agenda=" . $ag['id_agenda'] . ($is_kurikulum ? "" : "&kode_kelas=$kode_kelas") . "&tanggal=$dt_cur' class='btn btn-xs btn-default btn-modern-action'><i class='fa fa-eye'></i> Lihat Absen</a>";
                        if (!empty($btn_gps_guru)) {
                            $btn_action = $btn_gps_guru . " " . $btn_action;
                        }
                    } elseif ($is_kurikulum) {
                        $total_wk = count($wk_rows);
                        $done_count = 0;
                        foreach ($wk_rows as $wk_item) {
                            $q_chk = mysql_query("SELECT id_absensi_kegiatan_siswa FROM rb_absensi_kegiatan_siswa 
                                                  WHERE id_agenda_kegiatan_siswa = '$ag[id_agenda]' 
                                                  AND kode_kelas = '{$wk_item['kode_kelas']}' 
                                                  AND tanggal = '$dt_cur' LIMIT 1");
                            if (mysql_num_rows($q_chk) > 0) {
                                $done_count++;
                            }
                        }

                        $status_badge_k = ($done_count > 0 && $done_count == $total_wk)
                            ? "<span style='background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; padding:3px 9px; border-radius:12px; font-size:11px; font-weight:600;'><i class='fa fa-check-circle text-success'></i> Siswa: Selesai ($done_count/$total_wk Kelas)</span>"
                            : "<span style='background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:3px 9px; border-radius:12px; font-size:11px; font-weight:600;'><i class='fa fa-users text-muted'></i> Siswa: " . ($done_count > 0 ? "$done_count/$total_wk Kelas" : "Belum Absen") . "</span>";

                        $ket_sub_display = $badge_guru_presensi . " " . $status_badge_k;
                        if ($dt_cur > date('Y-m-d')) {
                            $btn_action = "<button type='button' class='btn btn-xs btn-default btn-modern-action' disabled style='border-color:#cbd5e1; color:#94a3b8; font-weight:600;'><i class='fa fa-lock'></i> Belum Waktunya</button>";
                        } else {
                            $btn_action = "<a href='index.php?view=absensi_kegiatan_siswa&id_agenda=" . $ag['id_agenda'] . "&tanggal=$dt_cur' class='btn btn-xs btn-primary btn-modern-action' style='background:linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); border:none;'><i class='fa fa-pencil-square-o'></i> Isi Absen</a>";
                        }
                        if (!empty($btn_gps_guru)) {
                            $btn_action = $btn_gps_guru . " " . $btn_action;
                        }
                    } elseif ($is_readonly_guru) {
                        $total_wk = count($wk_rows);
                        $done_count = 0;
                        foreach ($wk_rows as $wk_item) {
                            $q_chk = mysql_query("SELECT id_absensi_kegiatan_siswa FROM rb_absensi_kegiatan_siswa 
                                                  WHERE id_agenda_kegiatan_siswa = '$ag[id_agenda]' 
                                                  AND kode_kelas = '{$wk_item['kode_kelas']}' 
                                                  AND tanggal = '$dt_cur' LIMIT 1");
                            if (mysql_num_rows($q_chk) > 0) {
                                $done_count++;
                            }
                        }

                        $status_badge_r = ($done_count > 0 && $done_count == $total_wk)
                            ? "<span style='background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; padding:3px 9px; border-radius:12px; font-size:11px; font-weight:600;'><i class='fa fa-check-circle text-success'></i> Siswa: Selesai</span>"
                            : "<span style='background:#f1f5f9; color:#475569; border:1px solid #cbd5e1; padding:3px 9px; border-radius:12px; font-size:11px; font-weight:600;'><i class='fa fa-eye text-muted'></i> Read Only</span>";

                        $ket_sub_display = $badge_guru_presensi . " " . $status_badge_r;
                        $btn_action = !empty($btn_gps_guru) ? $btn_gps_guru : "<span class='text-muted'>-</span>";
                    } else {
                        $is_future_date = ($dt_cur > date('Y-m-d'));
                        $q_cek_absen_done = mysql_query("SELECT id_absensi_kegiatan_siswa FROM rb_absensi_kegiatan_siswa 
                                                         WHERE id_agenda_kegiatan_siswa = '$ag[id_agenda]' 
                                                         AND kode_kelas = '$kode_kelas' 
                                                         AND tanggal = '$dt_cur' LIMIT 1");
                        $sudah_absen = (mysql_num_rows($q_cek_absen_done) > 0);

                        if ($sudah_absen) {
                            $status_badge = "<span style='background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; padding:3px 9px; border-radius:12px; font-size:11px; font-weight:600;'><i class='fa fa-check-circle text-success'></i> Siswa: Sudah Absen</span>";
                            $btn_action = "<a href='index.php?view=absensi_kegiatan_siswa&id_agenda=" . $ag['id_agenda'] . "&kode_kelas=$kode_kelas&tanggal=$dt_cur' class='btn btn-xs btn-primary btn-modern-action' style='background:linear-gradient(135deg, #10b981 0%, #059669 100%); border:none;'><i class='fa fa-eye'></i> Lihat Absen</a>";
                        } elseif ($is_future_date) {
                            $status_badge = "<span style='background:#f1f5f9; color:#64748b; border:1px solid #cbd5e1; padding:3px 9px; border-radius:12px; font-size:11px; font-weight:600;'><i class='fa fa-lock text-muted'></i> Siswa: Belum Absen</span>";
                            $btn_action = "<button type='button' class='btn btn-xs btn-default btn-modern-action' disabled style='border-color:#cbd5e1; color:#94a3b8; font-weight:600;'><i class='fa fa-lock'></i> Belum Waktunya</button>";
                        } else {
                            $status_badge = "<span style='background:#fff7ed; color:#c2410c; border:1px solid #ffedd5; padding:3px 9px; border-radius:12px; font-size:11px; font-weight:600;'><i class='fa fa-clock-o text-muted'></i> Siswa: Belum Absen</span>";
                            $btn_action = "<a href='index.php?view=absensi_kegiatan_siswa&id_agenda=" . $ag['id_agenda'] . "&kode_kelas=$kode_kelas&tanggal=$dt_cur' class='btn btn-xs btn-primary btn-modern-action' style='background:linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); border:none;'><i class='fa fa-pencil-square-o'></i> Isi Absen</a>";
                        }

                        $ket_sub_display = $badge_guru_presensi . " " . $status_badge;
                    }

                    echo "<tr class='sub-hari-row $row_class'>
                            <td style='text-align:center; vertical-align:middle;'><span class='icon-tree-branch'><i class='fa fa-level-up fa-rotate-90'></i></span></td>
                            <td style='vertical-align:middle;'><span class='badge-tgl-pill'><i class='fa fa-calendar-o text-primary'></i> $day_name, $tgl_str</span>$badge_today</td>
                            <td style='vertical-align:middle;'><small style='color:#475569;'><b>Tanggal:</b> " . date('d/m/Y', strtotime($dt_cur)) . ($total_days > 1 ? " <span style='color:#64748b;'>(Hari ke-" . ($dt_idx+1) . " dari $total_days)</span>" : "") . "</small></td>
                            <td style='vertical-align:middle;'>$ket_sub_display</td>
                            <td style='text-align:center; vertical-align:middle;'>$btn_action</td>
                          </tr>";
                }

                $no_ag++;
            }

            echo "  </tbody>
                </table>
            </div></div>";
        }
    }

    echo "  </div>
        </div>
    </div>";
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Inisialisasi Tom Select untuk Pencarian Guru / Kelas
    var elTom = document.getElementById('selectWaliKelasTom');
    if (elTom && typeof TomSelect !== 'undefined') {
        new TomSelect('#selectWaliKelasTom', {
            create: false,
            maxOptions: 500,
            placeholder: 'Ketik NAMA GURU atau KELAS untuk mencari...',
            onChange: function(val) {
                if (val) {
                    window.location.href = val;
                }
            }
        });
    }

    var btn = document.getElementById('btnSimpanAbsenKegiatan');
    if (btn) {
        btn.addEventListener('click', function() {
            if (window.Swal) {
                Swal.fire({
                    title: 'Konfirmasi',
                    text: 'Apakah Anda yakin ingin menyimpan absensi kegiatan siswa ini?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#00a65a',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Ya, Simpan!',
                    cancelButtonText: 'Batal'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        var hiddenInput = document.createElement('input');
                        hiddenInput.type = 'hidden';
                        hiddenInput.name = 'simpan_absen_kegiatan';
                        hiddenInput.value = '1';
                        document.getElementById('formAbsenKegiatanSiswa').appendChild(hiddenInput);
                        document.getElementById('formAbsenKegiatanSiswa').submit();
                    }
                });
            } else {
                if (confirm('Apakah Anda yakin ingin menyimpan absensi kegiatan siswa ini?')) {
                    var hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'simpan_absen_kegiatan';
                    hiddenInput.value = '1';
                    document.getElementById('formAbsenKegiatanSiswa').appendChild(hiddenInput);
                    document.getElementById('formAbsenKegiatanSiswa').submit();
                }
            }
        });
    }

    // Event listener untuk Tombol Manual Absen Kehadiran (GPS) Guru
    var gpsButtons = document.querySelectorAll('.trigger-gps-absen');
    gpsButtons.forEach(function(btnGps) {
        btnGps.addEventListener('click', function() {
            var idAgenda = btnGps.getAttribute('data-id') || 0;
            var namaKegiatan = btnGps.getAttribute('data-nama') || 'Kegiatan';
            
            if (!("geolocation" in navigator)) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Fitur GPS Tidak Didukung', 'Browser Anda tidak mendukung fitur Geolocation.', 'error');
                } else {
                    alert('Browser Anda tidak mendukung fitur Geolocation.');
                }
                return;
            }

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Mendapatkan Lokasi GPS...',
                    text: 'Mohon izinkan akses lokasi jika browser meminta konfirmasi izin GPS.',
                    allowOutsideClick: false,
                    didOpen: function() {
                        Swal.showLoading();
                    }
                });
            }

            navigator.geolocation.getCurrentPosition(function(position) {
                var lat = position.coords.latitude;
                var lng = position.coords.longitude;

                $.ajax({
                    url: 'application/absensi_geolocation_handler.php',
                    type: 'POST',
                    data: { latitude: lat, longitude: lng, id_agenda: idAgenda },
                    dataType: 'json',
                    success: function(response) {
                        if (!response) return;
                        if (response.status === 'success') {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Absensi Berhasil!',
                                    text: response.message,
                                    confirmButtonColor: '#00a65a'
                                }).then(function() {
                                    window.location.reload();
                                });
                            } else {
                                alert(response.message);
                                window.location.reload();
                            }
                        } else if (response.status === 'need_student_absensi') {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'warning',
                                    title: response.title || 'Absensi Siswa Diperlukan!',
                                    html: response.message,
                                    showCancelButton: true,
                                    confirmButtonColor: '#00a65a',
                                    cancelButtonColor: '#777',
                                    confirmButtonText: '<i class="fa fa-pencil-square-o"></i> Isi Absensi Siswa Sekarang',
                                    cancelButtonText: 'Tutup'
                                }).then(function(res) {
                                    if (res.isConfirmed && response.redirect_url) {
                                        window.location.href = response.redirect_url;
                                    } else {
                                        window.location.reload();
                                    }
                                });
                            } else {
                                alert(response.message);
                                if (response.redirect_url) window.location.href = response.redirect_url;
                            }
                        } else {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Lokasi Tidak Valid!',
                                    text: response.message,
                                    confirmButtonColor: '#d33'
                                });
                            } else {
                                alert(response.message);
                            }
                        }
                    },
                    error: function() {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire('Gagal', 'Terjadi kesalahan sistem saat memproses presensi lokasi.', 'error');
                        } else {
                            alert('Terjadi kesalahan sistem saat memproses presensi lokasi.');
                        }
                    }
                });
            }, function(error) {
                var errMsg = 'Gagal mendapatkan lokasi GPS HP Anda. Pastikan GPS aktif dan izin lokasi telah diberikan di browser.';
                if (window.location.protocol !== 'https:' && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
                    errMsg += '\n\nCatatan Server: Website wajib diakses via HTTPS (SSL) agar browser mengizinkan akses lokasi GPS.';
                }
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Izin Lokasi Dibutuhkan!',
                        text: errMsg,
                        confirmButtonColor: '#d33'
                    });
                } else {
                    alert(errMsg);
                }
            }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 });
        });
    });
});
</script>
