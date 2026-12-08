<?php
// Prevent unauthorized access - khusus Kurikulum / Admin / Superuser / Kepala
if (!isset($_SESSION['id'])) {
    echo "<script>document.location='index.php';</script>";
    exit;
}

$id_user_log = mysql_real_escape_string($_SESSION['id']);
$user_level  = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$is_kurikulum = (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true) || $user_level == 'superuser' || $user_level == 'kepala' || $user_level == 'admin';

if (!$is_kurikulum) {
    echo "<div class='col-xs-12'><div class='alert alert-danger'><h4><i class='icon fa fa-ban'></i> Akses Dibatasi</h4>Halaman ini hanya dapat diakses oleh Tim Kurikulum atau Administrator.</div></div>";
    exit;
}

// Auto create table pendukung jika belum ada
@mysql_query("CREATE TABLE IF NOT EXISTS `rb_absensi_kegiatan_guru` (
  `id_absensi_kegiatan_guru` INT(11) NOT NULL AUTO_INCREMENT,
  `id_agenda_kegiatan` INT(11) NOT NULL,
  `nip` VARCHAR(30) NOT NULL,
  `kode_kehadiran` ENUM('H','S','I','A') NOT NULL DEFAULT 'H',
  `tanggal` DATE NOT NULL,
  `waktu_input` DATETIME NOT NULL,
  `user_input` VARCHAR(50) NOT NULL,
  `koordinat` VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (`id_absensi_kegiatan_guru`),
  KEY `id_agenda_kegiatan` (`id_agenda_kegiatan`),
  KEY `nip` (`nip`),
  KEY `tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;");

// Handle POST Simpan Absen Manual Guru
if (isset($_POST['simpan_absen_manual'])) {
    $id_ag_post   = (int)$_POST['id_agenda'];
    $tgl_post     = mysql_real_escape_string($_POST['tanggal_pilihan']);
    $nips_post    = isset($_POST['nip_guru']) ? $_POST['nip_guru'] : array();
    $status_post  = isset($_POST['status_kehadiran']) ? $_POST['status_kehadiran'] : array();
    $ket_post     = isset($_POST['keterangan_manual']) ? $_POST['keterangan_manual'] : array();

    if ($id_ag_post > 0 && !empty($tgl_post) && !empty($nips_post)) {
        foreach ($nips_post as $idx => $nip_val) {
            $nip_clean = mysql_real_escape_string($nip_val);
            $st_val    = mysql_real_escape_string($status_post[$idx]);
            $ket_val   = mysql_real_escape_string($ket_post[$idx]);

            $st_rekap = (strtolower($st_val) == 'h' || strtolower($st_val) == 'hadir') ? 'Hadir' : (strtolower($st_val) == 'i' ? 'Izin' : (strtolower($st_val) == 's' ? 'Sakit' : 'Alpa'));
            $ket_str  = 'Hadir Manual Kurikulum' . (!empty($ket_val) ? ' (' . $ket_val . ')' : '');

            // 1. Update/Insert ke rb_rekap_absen_guru
            $q_chk_rk = mysql_query("SELECT id_absensi FROM rb_rekap_absen_guru WHERE nip='$nip_clean' AND tanggal='$tgl_post'");
            if ($q_chk_rk && mysql_num_rows($q_chk_rk) > 0) {
                mysql_query("UPDATE rb_rekap_absen_guru SET kode_kehadiran='$st_rekap', keterangan='$ket_str', status=1, waktu_input=NOW() WHERE nip='$nip_clean' AND tanggal='$tgl_post'");
            } else {
                mysql_query("INSERT INTO rb_rekap_absen_guru (nip, kode_kehadiran, foto_bukti, keterangan, tanggal, waktu_input, status) VALUES ('$nip_clean', '$st_rekap', '', '$ket_str', '$tgl_post', NOW(), 1)");
            }

            // 2. Update/Insert ke rb_absensi_kegiatan_guru
            $kd_keg = (strtolower($st_val) == 'hadir' || strtolower($st_val) == 'h') ? 'H' : strtoupper(substr($st_val, 0, 1));
            $q_chk_kg = mysql_query("SELECT id_absensi_kegiatan_guru FROM rb_absensi_kegiatan_guru WHERE id_agenda_kegiatan='$id_ag_post' AND nip='$nip_clean' AND tanggal='$tgl_post'");
            if ($q_chk_kg && mysql_num_rows($q_chk_kg) > 0) {
                mysql_query("UPDATE rb_absensi_kegiatan_guru SET kode_kehadiran='$kd_keg', waktu_input=NOW(), user_input='$id_user_log', koordinat='Manual (Kurikulum)' WHERE id_agenda_kegiatan='$id_ag_post' AND nip='$nip_clean' AND tanggal='$tgl_post'");
            } else {
                mysql_query("INSERT INTO rb_absensi_kegiatan_guru (id_agenda_kegiatan, nip, kode_kehadiran, tanggal, waktu_input, user_input, koordinat) VALUES ('$id_ag_post', '$nip_clean', '$kd_keg', '$tgl_post', NOW(), '$id_user_log', 'Manual (Kurikulum)')");
            }
        }

        echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.Swal) {
                Swal.fire({
                    icon: 'success',
                    title: 'Absensi Manual Berhasil!',
                    text: 'Data absensi kegiatan guru berhasil disimpan.',
                    confirmButtonColor: '#00a65a'
                }).then(function() {
                    window.location.href = 'index.php?view=absen_manual_kegiatan_guru&id_agenda=$id_ag_post&tanggal=$tgl_post';
                });
            } else {
                alert('Data absensi kegiatan guru berhasil disimpan!');
                window.location.href = 'index.php?view=absen_manual_kegiatan_guru&id_agenda=$id_ag_post&tanggal=$tgl_post';
            }
        });
        </script>";
    }
}

// Parameter pilihan agenda & tanggal
$id_agenda_selected = isset($_GET['id_agenda']) ? (int)$_GET['id_agenda'] : 0;
$tanggal_selected   = isset($_GET['tanggal']) ? mysql_real_escape_string($_GET['tanggal']) : '';
?>

<style>
.card-agenda-header {
    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
    color: #fff;
    border-radius: 10px;
    padding: 18px 22px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}
.card-agenda-header h3 {
    margin: 0 0 6px 0;
    font-weight: 700;
    font-size: 20px;
}
.badge-status-tgl {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}
.status-pill-h { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.status-pill-i { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
.status-pill-s { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
.status-pill-a { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
</style>

<div class="col-xs-12">
    <!-- Header Hero Card -->
    <div class="card-agenda-header">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div>
                <h3><i class="fa fa-user-plus text-warning"></i> Presensi & Absen Manual Guru (Kurikulum)</h3>
                <p style="margin:0; opacity:0.9; font-size:13px;">Kelola presensi kehadiran guru per agenda kegiatan dan per tanggal pelaksanaan secara manual tanpa verifikasi GPS.</p>
            </div>
            <div style="display:flex; gap:8px; align-items:center;">
                <a href="index.php?view=agenda_kegiatan_guru" class="btn btn-warning btn-sm" style="border-radius:6px; font-weight:bold; color:#fff; box-shadow: 0 2px 5px rgba(0,0,0,0.15);">
                    <i class="fa fa-arrow-left"></i> Kembali ke Agenda Kegiatan
                </a>
            </div>
        </div>
    </div>

    <!-- Form Filter Agenda & Tanggal -->
    <div class="box box-primary" style="border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.05);">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-filter text-primary"></i> Pilih Agenda Kegiatan & Tanggal</h3>
        </div>
        <div class="box-body" style="padding:15px 20px; background:#fbfbfb;">
            <form method="GET" action="" class="form-horizontal">
                <input type="hidden" name="view" value="absen_manual_kegiatan_guru">
                <div class="form-group" style="margin-bottom:12px;">
                    <label class="col-sm-2 control-label" style="text-align:left;">Pilih Agenda:</label>
                    <div class="col-sm-10">
                        <select name="id_agenda" class="form-control" onchange="this.form.submit()" style="border-radius:6px; font-size:14px; border-color:#3c8dbc;" required>
                            <option value="">-- Pilih Agenda Kegiatan Guru --</option>
                            <?php
                            $q_ag_opt = mysql_query("SELECT * FROM rb_agenda_kegiatan_kurikulum ORDER BY tanggal DESC, id_agenda DESC");
                            while ($ag_row = mysql_fetch_assoc($q_ag_opt)) {
                                $selected_ag = ($ag_row['id_agenda'] == $id_agenda_selected) ? "selected='selected'" : "";
                                $tgl_m_str = date('d-m-Y', strtotime($ag_row['tanggal']));
                                $tgl_s_str = (!empty($ag_row['tanggal_selesai']) && $ag_row['tanggal_selesai'] != '0000-00-00 00:00:00') ? date('d-m-Y', strtotime($ag_row['tanggal_selesai'])) : $tgl_m_str;
                                $tgl_lbl = ($tgl_m_str != $tgl_s_str) ? "$tgl_m_str s/d $tgl_s_str" : $tgl_m_str;
                                echo "<option value='{$ag_row['id_agenda']}' $selected_ag>" . htmlspecialchars($ag_row['nama_kegiatan']) . " ($tgl_lbl)</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <?php if ($id_agenda_selected > 0) {
                    $q_curr_ag = mysql_query("SELECT * FROM rb_agenda_kegiatan_kurikulum WHERE id_agenda='$id_agenda_selected'");
                    $curr_ag   = mysql_fetch_assoc($q_curr_ag);

                    if ($curr_ag) {
                        $tgl_start = date('Y-m-d', strtotime($curr_ag['tanggal']));
                        $tgl_end   = (!empty($curr_ag['tanggal_selesai']) && $curr_ag['tanggal_selesai'] != '0000-00-00 00:00:00') ? date('Y-m-d', strtotime($curr_ag['tanggal_selesai'])) : $tgl_start;

                        $date_range = array();
                        $c_dt = $tgl_start;
                        while (strtotime($c_dt) <= strtotime($tgl_end)) {
                            $date_range[] = $c_dt;
                            $c_dt = date('Y-m-d', strtotime("$c_dt +1 day"));
                        }

                        if (empty($tanggal_selected) || !in_array($tanggal_selected, $date_range)) {
                            $tanggal_selected = in_array(date('Y-m-d'), $date_range) ? date('Y-m-d') : $tgl_start;
                        }
                ?>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="col-sm-2 control-label" style="text-align:left;">Pilih Tanggal:</label>
                    <div class="col-sm-10">
                        <div class="btn-group" role="group">
                            <?php foreach ($date_range as $dt_item) {
                                $btn_cls = ($dt_item == $tanggal_selected) ? "btn-primary active" : "btn-default";
                                $is_today_str = ($dt_item == date('Y-m-d')) ? " (Hari Ini)" : "";
                                echo "<a href='index.php?view=absen_manual_kegiatan_guru&id_agenda=$id_agenda_selected&tanggal=$dt_item' class='btn btn-sm $btn_cls' style='font-weight:600; border-radius:4px; margin-right:5px; margin-bottom:5px;'>
                                        <i class='fa fa-calendar-check-o'></i> " . tgl_indo($dt_item) . $is_today_str . "
                                      </a>";
                            } ?>
                        </div>
                    </div>
                </div>
                <?php } } ?>
            </form>
        </div>
    </div>

    <!-- Halaman Utama Pengisian Absensi Guru -->
    <?php if ($id_agenda_selected > 0 && !empty($tanggal_selected) && isset($curr_ag) && $curr_ag) { ?>
    <div class="box box-success" style="border-radius:8px; box-shadow:0 3px 12px rgba(0,0,0,0.06);">
        <div class="box-header with-border" style="background:#f4fbf7; padding:15px 20px;">
            <h3 class="box-title" style="color:#00a65a; font-weight:bold;">
                <i class="fa fa-check-square-o"></i> Form Presensi Manual Guru: <u><?php echo htmlspecialchars($curr_ag['nama_kegiatan']); ?></u>
            </h3>
            <span class="pull-right label label-success" style="font-size:12px; padding:6px 12px; border-radius:12px;">
                Tanggal: <?php echo tgl_indo($tanggal_selected); ?>
            </span>
        </div>

        <form method="POST" action="" id="formAbsenManualGuru" data-no-sweet="true">
            <input type="hidden" name="simpan_absen_manual" value="1">
            <input type="hidden" name="id_agenda" value="<?php echo $id_agenda_selected; ?>">
            <input type="hidden" name="tanggal_pilihan" value="<?php echo $tanggal_selected; ?>">

            <div class="box-body" style="padding:20px;">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover" style="vertical-align:middle;">
                        <thead>
                            <tr style="background:#00a65a; color:#fff;">
                                <th width="40px" style="text-align:center;">No</th>
                                <th width="120px">NIP</th>
                                <th>Nama Guru</th>
                                <th width="200px" style="text-align:center;">Status Presensi</th>
                                <th width="180px">Lokasi / Metode</th>
                                <th>Keterangan / Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Ambil daftar guru yang ditugaskan pada agenda ini
                            if ($curr_ag['tipe_guru'] == 'semua') {
                                $q_guru_ag = mysql_query("SELECT nip, nama_guru FROM rb_guru WHERE id_jenis_ptk='2' ORDER BY nama_guru ASC");
                            } else {
                                $q_guru_ag = mysql_query("SELECT g.nip, g.nama_guru FROM rb_agenda_kegiatan_kurikulum_guru ag JOIN rb_guru g ON ag.nip=g.nip WHERE ag.id_agenda_kegiatan='$id_agenda_selected' ORDER BY g.nama_guru ASC");
                            }

                            if (mysql_num_rows($q_guru_ag) == 0) {
                                echo "<tr><td colspan='6' style='text-align:center;'>Tidak ada data guru yang terdaftar pada agenda ini.</td></tr>";
                            } else {
                                $no_g = 1;
                                while ($g_row = mysql_fetch_assoc($q_guru_ag)) {
                                    $nip_g = $g_row['nip'];

                                    // Cek presensi di rb_absensi_kegiatan_guru & rb_rekap_absen_guru
                                    $q_pres_kg = mysql_query("SELECT * FROM rb_absensi_kegiatan_guru WHERE id_agenda_kegiatan='$id_agenda_selected' AND nip='$nip_g' AND tanggal='$tanggal_selected' LIMIT 1");
                                    $d_pres_kg = ($q_pres_kg && mysql_num_rows($q_pres_kg) > 0) ? mysql_fetch_assoc($q_pres_kg) : null;

                                    $q_pres_rk = mysql_query("SELECT * FROM rb_rekap_absen_guru WHERE nip='$nip_g' AND tanggal='$tanggal_selected' LIMIT 1");
                                    $d_pres_rk = ($q_pres_rk && mysql_num_rows($q_pres_rk) > 0) ? mysql_fetch_assoc($q_pres_rk) : null;

                                    // Tentukan nilai default status presensi
                                    $current_st = 'H';
                                    if ($d_pres_kg) {
                                        $current_st = strtoupper($d_pres_kg['kode_kehadiran']);
                                    } elseif ($d_pres_rk) {
                                        $st_rk_lower = strtolower($d_pres_rk['kode_kehadiran']);
                                        if ($st_rk_lower == 'hadir' || $st_rk_lower == 'h') $current_st = 'H';
                                        elseif ($st_rk_lower == 'izin' || $st_rk_lower == 'i') $current_st = 'I';
                                        elseif ($st_rk_lower == 'sakit' || $st_rk_lower == 's') $current_st = 'S';
                                        elseif ($st_rk_lower == 'alpa' || $st_rk_lower == 'a') $current_st = 'A';
                                    } else {
                                        $current_st = 'H'; // Default Hadir
                                    }

                                    // Tentukan info metode, koordinat, & waktu input
                                    $metode_str = "<span class='label label-default'><i class='fa fa-clock-o'></i> Belum Absen</span>";
                                    $waktu_input_str = "";

                                    if ($d_pres_kg) {
                                        $waktu_input_str = !empty($d_pres_kg['waktu_input']) ? "<div style='font-size:11px; color:#666; margin-top:2px;'><i class='fa fa-clock-o'></i> " . date('H:i', strtotime($d_pres_kg['waktu_input'])) . " WIB</div>" : "";
                                        if (!empty($d_pres_kg['koordinat']) && strpos(strtolower($d_pres_kg['koordinat']), 'manual') !== false) {
                                            $metode_str = "<span class='label label-warning'><i class='fa fa-edit'></i> Manual Kurikulum</span>" . $waktu_input_str;
                                        } elseif (!empty($d_pres_kg['koordinat'])) {
                                            $metode_str = "<span class='label label-success'><i class='fa fa-map-marker'></i> GPS (" . htmlspecialchars($d_pres_kg['koordinat']) . ")</span>" . $waktu_input_str;
                                        } else {
                                            $metode_str = "<span class='label label-success'><i class='fa fa-check'></i> Mandiri</span>" . $waktu_input_str;
                                        }
                                    } elseif ($d_pres_rk) {
                                        $waktu_input_str = !empty($d_pres_rk['waktu_input']) ? "<div style='font-size:11px; color:#666; margin-top:2px;'><i class='fa fa-clock-o'></i> " . date('H:i', strtotime($d_pres_rk['waktu_input'])) . " WIB</div>" : "";
                                        if (strpos(strtolower($d_pres_rk['keterangan']), 'manual') !== false) {
                                            $metode_str = "<span class='label label-warning'><i class='fa fa-edit'></i> Manual Kurikulum</span>" . $waktu_input_str;
                                        } else {
                                            $metode_str = "<span class='label label-success'><i class='fa fa-map-marker'></i> Geolocation</span>" . $waktu_input_str;
                                        }
                                    }

                                    $ket_val_str = $d_pres_rk ? $d_pres_rk['keterangan'] : '';

                                    echo "<tr>
                                            <td style='text-align:center;'>$no_g</td>
                                            <td><code>{$g_row['nip']}</code></td>
                                            <td><b>" . htmlspecialchars($g_row['nama_guru']) . "</b></td>
                                            <td>
                                                <input type='hidden' name='nip_guru[]' value='{$g_row['nip']}'>
                                                <select name='status_kehadiran[]' class='form-control input-sm' style='border-radius:4px; font-weight:bold;'>
                                                    <option value='H' " . ($current_st == 'H' ? 'selected' : '') . ">Hadir</option>
                                                    <option value='I' " . ($current_st == 'I' ? 'selected' : '') . ">Izin</option>
                                                    <option value='S' " . ($current_st == 'S' ? 'selected' : '') . ">Sakit</option>
                                                    <option value='A' " . ($current_st == 'A' ? 'selected' : '') . ">Alpa</option>
                                                </select>
                                            </td>
                                            <td>$metode_str</td>
                                            <td>
                                                <input type='text' name='keterangan_manual[]' class='form-control input-sm' value='" . htmlspecialchars($ket_val_str) . "' placeholder='Catatan/Keterangan...' style='border-radius:4px;'>
                                            </td>
                                          </tr>";
                                    $no_g++;
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="box-footer" style="padding:15px 20px; background:#fafafa; border-top:1px solid #eee;">
                <button type="submit" name="simpan_absen_manual" class="btn btn-success pull-right" style="font-weight:bold; border-radius:6px; padding:8px 20px;">
                    <i class="fa fa-save"></i> Simpan Presensi Guru
                </button>
                <a href="index.php?view=absen_manual_kegiatan_guru" class="btn btn-default pull-right" style="margin-right:10px; border-radius:6px;">
                    Batal
                </a>
            </div>
        </form>
    </div>
    <?php } ?>
</div>
