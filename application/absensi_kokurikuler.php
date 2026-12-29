<?php
// Modul Absensi Kegiatan Kokurikuler oleh Koordinator (dan dapat diakses Kurikulum / Admin)
// Absensi dilakukan khusus per hari pelaksanaan kegiatan (tanggal_mulai s.d. tanggal_selesai)
$act = isset($_GET['act']) ? trim($_GET['act']) : '';
$tab = isset($_GET['tab']) ? trim($_GET['tab']) : 'input';
$sess_id = isset($_SESSION['id']) ? trim($_SESSION['id']) : '';
$sess_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$sess_id_esc = mysql_real_escape_string($sess_id);

$is_manager = (
    $sess_level == 'superuser' ||
    $sess_level == 'admin' ||
    $sess_level == 'kepala' ||
    (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == true) ||
    (isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == true)
);

$q_koor_access = mysql_query("SELECT id_kokurikuler FROM rb_kokurikuler WHERE nip_koordinator = '$sess_id_esc' LIMIT 1");
$is_koordinator = ($q_koor_access && mysql_num_rows($q_koor_access) > 0);

if (!$is_manager && !$is_koordinator) {
    echo "<div class='col-xs-12'><div class='alert alert-danger' style='border-radius:8px;'><i class='fa fa-lock'></i> <strong>Akses Ditolak:</strong> Menu Absensi Kokurikuler hanya dapat diakses oleh Guru Koordinator yang ditunjuk, Kurikulum, atau Admin.</div></div>";
    return;
}

if (!function_exists('format_range_waktu')) {
    function format_range_waktu($tgl_mulai, $tgl_selesai) {
        if (empty($tgl_mulai) || empty($tgl_selesai)) return '-';
        $str = tgl_indo($tgl_mulai) . ' s.d. ' . tgl_indo($tgl_selesai);
        $d1 = strtotime($tgl_mulai);
        $d2 = strtotime($tgl_selesai);
        if ($d1 && $d2 && $d2 >= $d1) {
            $hari = floor(($d2 - $d1) / 86400) + 1;
            $str .= ' (' . $hari . ' hari)';
        }
        return $str;
    }
}

if (!function_exists('koku_get_activity_days')) {
    function koku_get_activity_days($tgl_mulai, $tgl_selesai) {
        $days = array();
        if (empty($tgl_mulai) || empty($tgl_selesai)) return $days;
        $t1 = strtotime($tgl_mulai);
        $t2 = strtotime($tgl_selesai);
        if (!$t1 || !$t2 || $t2 < $t1) return $days;
        $cur = $t1;
        $limit = 0;
        while ($cur <= $t2 && $limit < 180) {
            $days[] = date('Y-m-d', $cur);
            $cur = strtotime('+1 day', $cur);
            $limit++;
        }
        return $days;
    }
}

// Ambil daftar tahun akademik
$list_ta = array();
$latest_ta_id = '';
$ta_map = array();
$q_ta = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
if ($q_ta) {
    $first = true;
    while ($rt = mysql_fetch_assoc($q_ta)) {
        $list_ta[] = $rt;
        $ta_map[$rt['id_tahun_akademik']] = $rt['nama_tahun'];
        if ($first) {
            $latest_ta_id = $rt['id_tahun_akademik'];
            $first = false;
        }
    }
}

$selected_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle Simpan Absensi Harian
if (isset($_POST['simpan_absensi_kokurikuler'])) {
    $id_koku_s = intval($_POST['id_kokurikuler']);
    $tgl_post = isset($_POST['tanggal']) ? trim($_POST['tanggal']) : '';

    $q_ks = mysql_query("SELECT * FROM rb_kokurikuler WHERE id_kokurikuler = '$id_koku_s' LIMIT 1");
    if (!$q_ks || mysql_num_rows($q_ks) == 0) {
        show_sweetalert_error('Tidak Ditemukan!', 'Data kegiatan kokurikuler tidak ditemukan.', 'index.php?view=absensi_kokurikuler');
    }
    $ks = mysql_fetch_assoc($q_ks);
    if (!$is_manager && $ks['nip_koordinator'] !== $sess_id) {
        show_sweetalert_error('Akses Ditolak!', 'Anda bukan koordinator untuk kegiatan kokurikuler ini.', 'index.php?view=absensi_kokurikuler');
    }

    $valid_days = koku_get_activity_days($ks['tanggal_mulai'], $ks['tanggal_selesai']);
    if (!in_array($tgl_post, $valid_days)) {
        show_sweetalert_error('Tanggal Tidak Valid!', 'Absensi hanya dapat diisi pada tanggal pelaksanaan kegiatan.', 'index.php?view=absensi_kokurikuler&id=' . $id_koku_s);
    }

    $kode_post = isset($_POST['kode']) && is_array($_POST['kode']) ? $_POST['kode'] : array();
    $ket_post = isset($_POST['ket']) && is_array($_POST['ket']) ? $_POST['ket'] : array();
    $allowed_kode = array('H', 'S', 'I', 'A');
    $now_dt = date('Y-m-d H:i:s');
    $tgl_esc = mysql_real_escape_string($tgl_post);
    $jml_saved = 0;

    foreach ($kode_post as $nisn_raw => $kd_raw) {
        $nisn_clean = trim((string)$nisn_raw);
        $kd = strtoupper(trim((string)$kd_raw));
        if ($nisn_clean === '' || !in_array($kd, $allowed_kode)) continue;
        $ket = isset($ket_post[$nisn_raw]) ? trim((string)$ket_post[$nisn_raw]) : '';

        $nisn_esc = mysql_real_escape_string($nisn_clean);
        $kd_esc = mysql_real_escape_string($kd);
        $ket_esc = mysql_real_escape_string($ket);

        $q_chk = mysql_query("SELECT id_absensi FROM rb_kokurikuler_absensi WHERE id_kokurikuler = '$id_koku_s' AND nisn = '$nisn_esc' AND tanggal = '$tgl_esc' LIMIT 1");
        if ($q_chk && mysql_num_rows($q_chk) > 0) {
            mysql_query("UPDATE rb_kokurikuler_absensi SET
                kode_kehadiran = '$kd_esc',
                keterangan = '$ket_esc',
                nip_pencatat = '$sess_id_esc',
                updated_at = '$now_dt'
                WHERE id_kokurikuler = '$id_koku_s' AND nisn = '$nisn_esc' AND tanggal = '$tgl_esc'");
        } else {
            mysql_query("INSERT INTO rb_kokurikuler_absensi
                (id_kokurikuler, nisn, tanggal, kode_kehadiran, keterangan, nip_pencatat, created_at, updated_at)
                VALUES ('$id_koku_s', '$nisn_esc', '$tgl_esc', '$kd_esc', '$ket_esc', '$sess_id_esc', '$now_dt', '$now_dt')");
        }
        $jml_saved++;
    }

    show_sweetalert_success('Tersimpan!', 'Absensi ' . $jml_saved . ' siswa tanggal ' . tgl_indo($tgl_post) . ' berhasil disimpan.', 'index.php?view=absensi_kokurikuler&id=' . $id_koku_s . '&tab=input&tgl=' . urlencode($tgl_post));
}
?>

<link rel="stylesheet" href="application/koku_responsive.css" />
<style>
.abs-koku-hero {
    background: linear-gradient(135deg, #b24592 0%, #f15f79 100%);
    color: #fff;
    border-radius: 10px;
    padding: 20px 25px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
}
.abs-koku-hero h3 {
    margin: 0 0 5px 0;
    font-weight: 700;
    font-size: 22px;
}
.abs-koku-hero p {
    margin: 0;
    opacity: 0.92;
    font-size: 13px;
}
.abs-select.abs-H { background-color: #dff0d8; border-color: #3c763d; color: #2b542c; font-weight: bold; }
.abs-select.abs-S { background-color: #fcf8e3; border-color: #8a6d3b; color: #66512c; font-weight: bold; }
.abs-select.abs-I { background-color: #d9edf7; border-color: #31708f; color: #245269; font-weight: bold; }
.abs-select.abs-A { background-color: #f2dede; border-color: #a94442; color: #843534; font-weight: bold; }
</style>

<div class="col-xs-12">
<?php if ($selected_id <= 0) {
    $filter_ta = isset($_GET['tahun']) ? trim($_GET['tahun']) : $latest_ta_id;
    $where_list = array("1=1");
    if ($filter_ta !== '') {
        $where_list[] = "k.id_tahun_akademik = '" . mysql_real_escape_string($filter_ta) . "'";
    }
    if (!$is_manager && $is_koordinator) {
        $where_list[] = "k.nip_koordinator = '$sess_id_esc'";
    }

    $hari_absen_cnt = array();
    $q_hc = mysql_query("SELECT id_kokurikuler, COUNT(DISTINCT tanggal) AS jml FROM rb_kokurikuler_absensi GROUP BY id_kokurikuler");
    if ($q_hc) {
        while ($rhc = mysql_fetch_assoc($q_hc)) {
            $hari_absen_cnt[$rhc['id_kokurikuler']] = intval($rhc['jml']);
        }
    }
?>
    <div class="abs-koku-hero">
        <div>
            <h3><i class="fa fa-calendar-check-o text-warning"></i> Absensi Kegiatan Kokurikuler</h3>
            <p><?php echo $is_manager
                ? 'Pantau dan kelola kehadiran peserta per hari pelaksanaan kegiatan kokurikuler.'
                : 'Catat kehadiran siswa per hari kegiatan kokurikuler yang menjadi tanggung jawab Anda.'; ?></p>
        </div>
        <div>
            <a href="index.php?view=nilai_kokurikuler" class="btn btn-warning btn-sm" style="border-radius:6px; font-weight:bold;">
                <i class="fa fa-pencil"></i> Input Nilai Kokurikuler
            </a>
        </div>
    </div>

    <div class="box box-info" style="border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,0.06);">
        <div class="box-header with-border" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <h3 class="box-title" style="font-weight:bold;"><i class="fa fa-list text-primary"></i> Pilih Kegiatan Kokurikuler</h3>
            <form method="GET" class="form-inline" style="margin:0;">
                <input type="hidden" name="view" value="absensi_kokurikuler">
                <select name="tahun" class="form-control input-sm" onchange="this.form.submit()">
                    <option value="">- Semua Semester -</option>
                    <?php foreach ($list_ta as $ta) {
                        $sel = ($filter_ta == $ta['id_tahun_akademik']) ? 'selected' : '';
                        echo "<option value='" . htmlspecialchars($ta['id_tahun_akademik']) . "' $sel>" . htmlspecialchars($ta['nama_tahun']) . "</option>";
                    } ?>
                </select>
            </form>
        </div>
        <div class="box-body">
            <div class="table-responsive koku-mobile-cards">
                <table id="example1" class="table table-bordered table-striped table-hover koku-card-table">
                    <thead>
                        <tr style="background:#f1f3f5;">
                            <th width="40" class="text-center">No</th>
                            <th>Nama Kegiatan</th>
                            <th>Kelas</th>
                            <th class="text-center">Tingkat / Fase</th>
                            <th>Koordinator</th>
                            <th>Waktu Pelaksanaan</th>
                            <th class="text-center" width="120">Progres Hari</th>
                            <th class="text-center" width="160">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $q_list = mysql_query("SELECT k.*, kl.nama_kelas, g.nama_guru
                            FROM rb_kokurikuler k
                            LEFT JOIN rb_kelas kl ON k.kode_kelas = kl.kode_kelas
                            LEFT JOIN rb_guru g ON k.nip_koordinator = g.nip
                            WHERE " . implode(' AND ', $where_list) . "
                            ORDER BY k.id_kokurikuler DESC");
                        $no = 1;
                        if ($q_list) {
                            while ($r = mysql_fetch_assoc($q_list)) {
                                $idk = intval($r['id_kokurikuler']);
                                $kelas_lbl = !empty($r['nama_kelas']) ? $r['nama_kelas'] : $r['kode_kelas'];
                                $koor_lbl = !empty($r['nama_guru']) ? $r['nama_guru'] : $r['nip_koordinator'];
                                $ta_lbl = isset($ta_map[$r['id_tahun_akademik']]) ? $ta_map[$r['id_tahun_akademik']] : $r['id_tahun_akademik'];
                                $waktu_lbl = (!empty($r['tanggal_mulai']) && !empty($r['tanggal_selesai']))
                                    ? format_range_waktu($r['tanggal_mulai'], $r['tanggal_selesai'])
                                    : $r['waktu_pelaksanaan'];
                                $days_r = koku_get_activity_days($r['tanggal_mulai'], $r['tanggal_selesai']);
                                $tot_days = count($days_r);
                                $done_days = isset($hari_absen_cnt[$idk]) ? $hari_absen_cnt[$idk] : 0;
                                $lbl_cls = ($tot_days > 0 && $done_days >= $tot_days) ? 'label-success' : (($done_days > 0) ? 'label-info' : 'label-warning');
                                echo "<tr>
                                    <td class='text-center koku-td-no' data-label='No'>{$no}</td>
                                    <td data-label='Nama Kegiatan'><strong>" . htmlspecialchars($r['nama_kegiatan']) . "</strong><br><small class='text-muted'>" . htmlspecialchars($ta_lbl) . "</small></td>
                                    <td data-label='Kelas'><span class='label label-default'>" . htmlspecialchars($kelas_lbl) . "</span></td>
                                    <td class='text-center' data-label='Tingkat / Fase'><span class='label label-primary'>" . htmlspecialchars($r['tingkat']) . "</span> <span class='label label-info'>Fase " . htmlspecialchars($r['fase']) . "</span></td>
                                    <td data-label='Koordinator'>" . htmlspecialchars($koor_lbl) . "<br><small class='text-muted'>" . htmlspecialchars($r['nip_koordinator']) . "</small></td>
                                    <td data-label='Waktu Pelaksanaan'>" . htmlspecialchars($waktu_lbl) . "</td>
                                    <td class='text-center' data-label='Progres Hari'><span class='label {$lbl_cls}'>{$done_days} / {$tot_days} Hari</span></td>
                                    <td class='text-center' data-label='Aksi'>
                                        <a href='index.php?view=absensi_kokurikuler&id={$idk}&tab=input' class='btn btn-primary btn-xs'><i class='fa fa-check-square-o'></i> Absensi</a>
                                        <a href='index.php?view=absensi_kokurikuler&id={$idk}&tab=rekap' class='btn btn-success btn-xs'><i class='fa fa-history'></i> Rekap</a>
                                    </td>
                                </tr>";
                                $no++;
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php } else {
    $q_kr = mysql_query("SELECT k.*, kl.nama_kelas, g.nama_guru
        FROM rb_kokurikuler k
        LEFT JOIN rb_kelas kl ON k.kode_kelas = kl.kode_kelas
        LEFT JOIN rb_guru g ON k.nip_koordinator = g.nip
        WHERE k.id_kokurikuler = '$selected_id' LIMIT 1");
    if (!$q_kr || mysql_num_rows($q_kr) == 0) {
        echo "<div class='alert alert-danger'>Data kokurikuler tidak ditemukan.</div>
              <a href='index.php?view=absensi_kokurikuler' class='btn btn-default'><i class='fa fa-arrow-left'></i> Kembali</a>";
    } else {
        $kr = mysql_fetch_assoc($q_kr);
        if (!$is_manager && $kr['nip_koordinator'] !== $sess_id) {
            echo "<div class='alert alert-danger'>Anda bukan koordinator untuk kegiatan kokurikuler ini.</div>
                  <a href='index.php?view=absensi_kokurikuler' class='btn btn-default'><i class='fa fa-arrow-left'></i> Kembali</a>";
        } else {
            $days = koku_get_activity_days($kr['tanggal_mulai'], $kr['tanggal_selesai']);
            $today = date('Y-m-d');
            $tgl_req = isset($_GET['tgl']) ? trim($_GET['tgl']) : '';
            if (in_array($tgl_req, $days)) {
                $active_tgl = $tgl_req;
            } elseif (in_array($today, $days)) {
                $active_tgl = $today;
            } elseif (!empty($days)) {
                $active_tgl = $days[0];
            } else {
                $active_tgl = '';
            }

            $kls_esc = mysql_real_escape_string($kr['kode_kelas']);
            $siswa_list = array();
            $q_sw = mysql_query("SELECT nisn, nipd, nama FROM rb_siswa WHERE kode_kelas = '$kls_esc' AND status_siswa = 'Aktif' ORDER BY nama ASC");
            if ($q_sw) {
                while ($rsw = mysql_fetch_assoc($q_sw)) {
                    $siswa_list[] = $rsw;
                }
            }

            $abs_map = array();
            $filled_days = array();
            $q_am = mysql_query("SELECT * FROM rb_kokurikuler_absensi WHERE id_kokurikuler = '$selected_id'");
            if ($q_am) {
                while ($ram = mysql_fetch_assoc($q_am)) {
                    $abs_map[$ram['nisn']][$ram['tanggal']] = $ram;
                    $filled_days[$ram['tanggal']] = true;
                }
            }

            $waktu_lbl_r = (!empty($kr['tanggal_mulai']) && !empty($kr['tanggal_selesai']))
                ? format_range_waktu($kr['tanggal_mulai'], $kr['tanggal_selesai'])
                : $kr['waktu_pelaksanaan'];
?>
    <div class="abs-koku-hero">
        <div>
            <h3><i class="fa fa-calendar-check-o text-warning"></i> Absensi Kegiatan Kokurikuler</h3>
            <p>
                <strong><?php echo htmlspecialchars($kr['nama_kegiatan']); ?></strong> &bull;
                Kelas <?php echo htmlspecialchars(!empty($kr['nama_kelas']) ? $kr['nama_kelas'] : $kr['kode_kelas']); ?>
                (Tingkat <?php echo htmlspecialchars($kr['tingkat']); ?> / Fase <?php echo htmlspecialchars($kr['fase']); ?>) &bull;
                <?php echo htmlspecialchars($waktu_lbl_r); ?>
            </p>
        </div>
        <div>
            <a href="application/cetak_absensi_kokurikuler.php?id=<?php echo $selected_id; ?>" class="btn btn-danger btn-sm" style="border-radius:6px; font-weight:bold; margin-right:6px;" data-no-sweet="true">
                <i class="fa fa-file-pdf-o"></i> Export PDF
            </a>
            <a href="index.php?view=nilai_kokurikuler&id=<?php echo $selected_id; ?>" class="btn btn-info btn-sm" style="border-radius:6px; font-weight:bold; margin-right:6px;">
                <i class="fa fa-star"></i> Ke Penilaian
            </a>
            <a href="index.php?view=absensi_kokurikuler" class="btn btn-default btn-sm" style="border-radius:6px; font-weight:bold;">
                <i class="fa fa-arrow-left"></i> Daftar Kegiatan
            </a>
        </div>
    </div>

    <?php if (empty($days)) { ?>
        <div class="alert alert-warning"><i class="fa fa-exclamation-triangle"></i> Rentang tanggal pelaksanaan (<code>tanggal_mulai</code> &amp; <code>tanggal_selesai</code>) kegiatan ini belum diatur. Silakan lengkapi di <strong>Data Master Kokurikuler</strong> terlebih dahulu.</div>
    <?php } else { ?>
    <div class="nav-tabs-custom" style="border-radius:8px; overflow:hidden; box-shadow:0 2px 12px rgba(0,0,0,0.06);">
        <ul class="nav nav-tabs">
            <li class="<?php echo ($tab !== 'rekap') ? 'active' : ''; ?>">
                <a href="index.php?view=absensi_kokurikuler&id=<?php echo $selected_id; ?>&tab=input&tgl=<?php echo urlencode($active_tgl); ?>">
                    <i class="fa fa-check-square-o"></i> Input Absensi Harian (<?php echo count($days); ?> Hari)
                </a>
            </li>
            <li class="<?php echo ($tab === 'rekap') ? 'active' : ''; ?>">
                <a href="index.php?view=absensi_kokurikuler&id=<?php echo $selected_id; ?>&tab=rekap">
                    <i class="fa fa-history"></i> Riwayat &amp; Rekapitulasi Kehadiran
                </a>
            </li>
        </ul>
        <div class="tab-content" style="padding:18px;">
            <?php if ($tab !== 'rekap') { ?>
                <?php
                $min_tgl = $days[0];
                $max_tgl = $days[count($days) - 1];
                $is_active_filled = isset($filled_days[$active_tgl]);
                $day_index = array_search($active_tgl, $days);
                $day_num_lbl = ($day_index !== false) ? ('Hari ke-' . ($day_index + 1) . ' dari ' . count($days) . ' hari') : '';
                ?>
                <div style="margin-bottom:14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                        <label for="picker-tgl-absen" style="margin:0; font-weight:bold; color:#333;">
                            <i class="fa fa-calendar text-primary"></i> Pilih Tanggal Kegiatan:
                        </label>
                        <input type="date"
                               id="picker-tgl-absen"
                               class="form-control input-sm"
                               style="width:auto; display:inline-block; font-weight:bold;"
                               value="<?php echo htmlspecialchars($active_tgl); ?>"
                               min="<?php echo htmlspecialchars($min_tgl); ?>"
                               max="<?php echo htmlspecialchars($max_tgl); ?>"
                               onchange="if(this.value && this.value >= this.min && this.value <= this.max){ window.location.href='index.php?view=absensi_kokurikuler&id=<?php echo $selected_id; ?>&tab=input&tgl=' + encodeURIComponent(this.value); }">
                        <?php if ($is_active_filled) { ?>
                            <span class="label label-success"><i class="fa fa-check-circle"></i> Sudah Diabsen</span>
                        <?php } else { ?>
                            <span class="label label-warning"><i class="fa fa-clock-o"></i> Belum Diabsen</span>
                        <?php } ?>
                    </div>
                    <div style="font-size:12px; color:#555;">
                        <span class="label label-primary"><?php echo htmlspecialchars($day_num_lbl); ?></span>
                        &nbsp;Rentang aktif: <strong><?php echo tgl_indo($min_tgl); ?></strong> s.d. <strong><?php echo tgl_indo($max_tgl); ?></strong>
                    </div>
                </div>

                <form method="POST" action="">
                    <input type="hidden" name="id_kokurikuler" value="<?php echo $selected_id; ?>">
                    <input type="hidden" name="tanggal" value="<?php echo htmlspecialchars($active_tgl); ?>">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
                        <h4 style="margin:0; font-weight:bold;">
                            Absensi Tanggal: <span class="text-primary"><?php echo tgl_indo($active_tgl); ?></span>
                            <small class="text-muted">(<?php echo count($siswa_list); ?> siswa aktif)</small>
                        </h4>
                        <div class="form-inline">
                            <select id="apply-all-absen" class="form-control input-sm">
                                <option value="">-- Terapkan Semua --</option>
                                <option value="H">Semua: Hadir (H)</option>
                                <option value="S">Semua: Sakit (S)</option>
                                <option value="I">Semua: Izin (I)</option>
                                <option value="A">Semua: Alpa (A)</option>
                            </select>
                        </div>
                    </div>

                    <?php if (empty($siswa_list)) { ?>
                        <div class="alert alert-warning">Tidak ada siswa aktif pada kelas ini.</div>
                    <?php } else { ?>
                    <div class="table-responsive koku-mobile-cards">
                        <table class="table table-bordered table-striped table-hover koku-card-table" id="tabel-absen-koku">
                            <thead>
                                <tr style="background:#f1f3f5;">
                                    <th width="40" class="text-center">No</th>
                                    <th width="120" class="text-center">NISN</th>
                                    <th>Nama Siswa</th>
                                    <th width="160" class="text-center">Status Kehadiran</th>
                                    <th width="260">Keterangan (Opsional)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($siswa_list as $idx => $sw) {
                                    $nisn = $sw['nisn'];
                                    $cur_kd = isset($abs_map[$nisn][$active_tgl]['kode_kehadiran']) ? $abs_map[$nisn][$active_tgl]['kode_kehadiran'] : 'H';
                                    $cur_ket = isset($abs_map[$nisn][$active_tgl]['keterangan']) ? $abs_map[$nisn][$active_tgl]['keterangan'] : '';
                                ?>
                                <tr>
                                    <td class="text-center koku-td-no" data-label="No"><?php echo ($idx + 1); ?></td>
                                    <td class="text-center" data-label="NISN"><small><?php echo htmlspecialchars($nisn); ?></small></td>
                                    <td data-label="Nama Siswa"><strong><?php echo htmlspecialchars($sw['nama']); ?></strong><br><small class="text-muted">NIPD: <?php echo htmlspecialchars($sw['nipd']); ?></small></td>
                                    <td data-label="Status Kehadiran">
                                        <select name="kode[<?php echo htmlspecialchars($nisn); ?>]" class="form-control input-sm abs-select abs-<?php echo htmlspecialchars($cur_kd); ?>">
                                            <option value="H" <?php echo ($cur_kd === 'H') ? 'selected' : ''; ?>>H - Hadir</option>
                                            <option value="S" <?php echo ($cur_kd === 'S') ? 'selected' : ''; ?>>S - Sakit</option>
                                            <option value="I" <?php echo ($cur_kd === 'I') ? 'selected' : ''; ?>>I - Izin</option>
                                            <option value="A" <?php echo ($cur_kd === 'A') ? 'selected' : ''; ?>>A - Alpa</option>
                                        </select>
                                    </td>
                                    <td data-label="Keterangan">
                                        <input type="text" name="ket[<?php echo htmlspecialchars($nisn); ?>]" class="form-control input-sm" value="<?php echo htmlspecialchars($cur_ket); ?>" placeholder="Catatan (opsional)...">
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top:12px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                        <a href="index.php?view=absensi_kokurikuler" class="btn btn-default">Kembali</a>
                        <button type="submit" name="simpan_absensi_kokurikuler" class="btn btn-primary">
                            <i class="fa fa-save"></i> Simpan Absensi Tanggal <?php echo tgl_indo($active_tgl); ?>
                        </button>
                    </div>
                    <?php } ?>
                </form>

                <script type="text/javascript">
                (function() {
                    function syncAbsClass(sel) {
                        sel.classList.remove('abs-H', 'abs-S', 'abs-I', 'abs-A');
                        if (sel.value) sel.classList.add('abs-' + sel.value);
                    }
                    var tbl = document.getElementById('tabel-absen-koku');
                    if (tbl) {
                        tbl.addEventListener('change', function(e) {
                            if (e.target && e.target.classList.contains('abs-select')) {
                                syncAbsClass(e.target);
                            }
                        });
                    }
                    var applyAll = document.getElementById('apply-all-absen');
                    if (applyAll && tbl) {
                        applyAll.addEventListener('change', function() {
                            syncAbsClass(this);
                            if (!this.value) return;
                            var sels = tbl.querySelectorAll('.abs-select');
                            for (var i = 0; i < sels.length; i++) {
                                sels[i].value = this.value;
                                syncAbsClass(sels[i]);
                            }
                        });
                    }
                })();
                </script>

            <?php } else { ?>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
                    <h4 style="margin:0; font-weight:bold;">Rekapitulasi Kehadiran Selama <?php echo count($days); ?> Hari Kegiatan</h4>
                    <small class="text-muted">Keterangan: <span class="label label-success">H</span> Hadir &nbsp;<span class="label label-warning">S</span> Sakit &nbsp;<span class="label label-info">I</span> Izin &nbsp;<span class="label label-danger">A</span> Alpa</small>
                </div>
                <div class="table-responsive koku-mobile-cards">
                    <table class="table table-bordered table-striped table-hover koku-card-table">
                        <thead>
                            <tr style="background:#f1f3f5;">
                                <th width="36" class="text-center" style="vertical-align:middle;">No</th>
                                <th width="110" class="text-center" style="vertical-align:middle;">NISN</th>
                                <th style="min-width:200px; vertical-align:middle;">Nama Siswa</th>
                                <?php foreach ($days as $idx => $d) { ?>
                                    <th class="text-center" style="font-size:11px; min-width:80px;">
                                        Hari <?php echo ($idx + 1); ?><br>
                                        <small class="text-muted"><?php echo date('d/m', strtotime($d)); ?></small>
                                    </th>
                                <?php } ?>
                                <th width="42" class="text-center" style="background:#dff0d8;">H</th>
                                <th width="42" class="text-center" style="background:#fcf8e3;">S</th>
                                <th width="42" class="text-center" style="background:#d9edf7;">I</th>
                                <th width="42" class="text-center" style="background:#f2dede;">A</th>
                                <th width="70" class="text-center">% Hadir</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $tot_days = count($days);
                            foreach ($siswa_list as $idx => $sw) {
                                $nisn = $sw['nisn'];
                                $ch = 0; $cs = 0; $ci = 0; $ca = 0;
                            ?>
                            <tr>
                                <td class="text-center koku-td-no" data-label="No"><?php echo ($idx + 1); ?></td>
                                <td class="text-center" data-label="NISN"><small><?php echo htmlspecialchars($nisn); ?></small></td>
                                <td data-label="Nama Siswa"><strong><?php echo htmlspecialchars($sw['nama']); ?></strong></td>
                                <?php foreach ($days as $idx_d => $d) {
                                    $kd = isset($abs_map[$nisn][$d]['kode_kehadiran']) ? $abs_map[$nisn][$d]['kode_kehadiran'] : '';
                                    if ($kd === 'H') { $ch++; $badge = "<span class='label label-success'>H</span>"; }
                                    elseif ($kd === 'S') { $cs++; $badge = "<span class='label label-warning'>S</span>"; }
                                    elseif ($kd === 'I') { $ci++; $badge = "<span class='label label-info'>I</span>"; }
                                    elseif ($kd === 'A') { $ca++; $badge = "<span class='label label-danger'>A</span>"; }
                                    else { $badge = "<span class='text-muted'>-</span>"; }
                                    $d_lbl = 'Hari ' . ($idx_d + 1) . ' (' . date('d/m', strtotime($d)) . ')';
                                    echo "<td class='text-center' data-label='{$d_lbl}'>{$badge}</td>";
                                }
                                $pct = ($tot_days > 0) ? round(($ch / $tot_days) * 100) : 0;
                                ?>
                                <td class="text-center" data-label="Hadir (H)"><strong><?php echo $ch; ?></strong></td>
                                <td class="text-center" data-label="Sakit (S)"><?php echo $cs; ?></td>
                                <td class="text-center" data-label="Izin (I)"><?php echo $ci; ?></td>
                                <td class="text-center" data-label="Alpa (A)"><?php echo $ca; ?></td>
                                <td class="text-center" data-label="% Hadir"><strong><?php echo $pct; ?>%</strong></td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
    </div>
    <?php } ?>
<?php
        }
    }
} ?>
</div>
