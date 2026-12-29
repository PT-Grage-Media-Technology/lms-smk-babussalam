<?php
// Modul Refleksi Teman Sejawat (khusus Guru dengan id_jenis_ptk = '2')
$sess_id = isset($_SESSION['id']) ? trim($_SESSION['id']) : '';
$sess_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$nip_esc = mysql_real_escape_string($sess_id);

// Pastikan user adalah guru dengan id_jenis_ptk = '2'
$q_me = mysql_query("SELECT nip, nama_guru, id_jenis_ptk FROM rb_guru WHERE nip = '$nip_esc' AND id_jenis_ptk = '2' LIMIT 1");
if ($sess_level !== 'guru' || !$q_me || mysql_num_rows($q_me) == 0) {
    echo "<div class='col-xs-12'>
            <div class='alert alert-danger' style='border-radius:8px;'>
              <i class='fa fa-lock'></i> <strong>Akses Ditolak:</strong> Fitur Refleksi Teman Sejawat hanya tersedia untuk guru (PTK jenis guru).
            </div>
          </div>";
    return;
}

$me = mysql_fetch_assoc($q_me);
$current_nip = $me['nip'];
$current_nama = $me['nama_guru'];
$current_nip_esc = mysql_real_escape_string($current_nip);
$today = date('Y-m-d');

// Ambil daftar tahun akademik / semester (urut terbaru)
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

// Helper badge nilai penilaian
if (!function_exists('refleksi_nilai_badge')) {
    function refleksi_nilai_badge($nilai) {
        $n = trim((string)$nilai);
        if ($n == 'Sangat Baik') return "<span class='label label-success'><i class='fa fa-star'></i> Sangat Baik</span>";
        if ($n == 'Baik') return "<span class='label label-primary'><i class='fa fa-thumbs-up'></i> Baik</span>";
        if ($n == 'Cukup') return "<span class='label label-warning'><i class='fa fa-minus-circle'></i> Cukup</span>";
        if ($n == 'Perlu Ditingkatkan') return "<span class='label label-danger'><i class='fa fa-exclamation-circle'></i> Perlu Ditingkatkan</span>";
        return "<span class='label label-default'>" . htmlspecialchars($n) . "</span>";
    }
}

// Handle POST kirim refleksi teman sejawat
if (isset($_POST['simpan_refleksi'])) {
    $nip_dinilai = isset($_POST['nip_dinilai']) ? trim($_POST['nip_dinilai']) : '';
    $id_ta_post = isset($_POST['id_tahun_akademik']) ? trim($_POST['id_tahun_akademik']) : $latest_ta_id;
    $tgl_post = isset($_POST['tanggal']) ? trim($_POST['tanggal']) : $today;
    $nilai_post = isset($_POST['nilai_penilaian']) ? trim($_POST['nilai_penilaian']) : '';
    $catatan_post = isset($_POST['catatan']) ? trim($_POST['catatan']) : '';

    $allowed_nilai = array('Sangat Baik', 'Baik', 'Cukup', 'Perlu Ditingkatkan');

    if ($nip_dinilai === '') {
        show_sweetalert_error('Validasi Gagal!', 'Silakan pilih guru yang akan diberikan refleksi.');
    }
    if ($nip_dinilai === $current_nip) {
        show_sweetalert_error('Tidak Valid!', 'Anda tidak dapat memberikan refleksi kepada diri sendiri.');
    }
    if (!in_array($nilai_post, $allowed_nilai)) {
        show_sweetalert_error('Validasi Gagal!', 'Silakan pilih kategori penilaian yang valid.');
    }
    if ($catatan_post === '') {
        show_sweetalert_error('Validasi Gagal!', 'Catatan / masukan / keterangan refleksi wajib diisi.');
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_post)) {
        $tgl_post = $today;
    }

    // Validasi guru tujuan memang aktif dan id_jenis_ptk = '2'
    $nip_dinilai_esc = mysql_real_escape_string($nip_dinilai);
    $q_chk_target = mysql_query("SELECT nip, nama_guru FROM rb_guru WHERE nip = '$nip_dinilai_esc' AND id_jenis_ptk = '2' AND id_status_keaktifan = '1' LIMIT 1");
    if (!$q_chk_target || mysql_num_rows($q_chk_target) == 0) {
        show_sweetalert_error('Guru Tidak Valid!', 'Guru yang dipilih tidak ditemukan atau bukan guru aktif (PTK jenis guru).');
    }
    $target_guru = mysql_fetch_assoc($q_chk_target);

    $id_ta_esc = mysql_real_escape_string($id_ta_post);
    $tgl_esc = mysql_real_escape_string($tgl_post);
    $nilai_esc = mysql_real_escape_string($nilai_post);
    $catatan_esc = mysql_real_escape_string($catatan_post);
    $now_dt = date('Y-m-d H:i:s');

    $ins = mysql_query("INSERT INTO rb_refleksi_teman_sejawat
        (nip_penilai, nip_dinilai, id_tahun_akademik, tanggal, nilai_penilaian, catatan, is_read, created_at, updated_at)
        VALUES ('$current_nip_esc', '$nip_dinilai_esc', '$id_ta_esc', '$tgl_esc', '$nilai_esc', '$catatan_esc', 0, '$now_dt', '$now_dt')");

    if (!$ins) {
        show_sweetalert_error('Gagal Simpan!', 'MySQL Error: ' . mysql_error());
    } else {
        show_sweetalert_success(
            'Refleksi Terkirim!',
            'Refleksi untuk ' . $target_guru['nama_guru'] . ' berhasil disimpan dan notifikasi telah dikirim.',
            'index.php?view=refleksi_teman_sejawat&tab=terkirim'
        );
    }
}

// Tentukan tab aktif
$valid_tabs = array('beri', 'diterima', 'terkirim');
$active_tab = isset($_GET['tab']) ? trim($_GET['tab']) : 'beri';
if (!in_array($active_tab, $valid_tabs)) {
    $active_tab = 'beri';
}

// Filter semester (default: semester paling terbaru)
$filter_ta = isset($_GET['tahun']) ? trim($_GET['tahun']) : $latest_ta_id;

// Hitung jumlah belum dibaca (sebelum menandai dibaca jika di tab diterima)
$unread_ids = array();
$q_unr = mysql_query("SELECT id_refleksi FROM rb_refleksi_teman_sejawat WHERE nip_dinilai = '$current_nip_esc' AND is_read = 0");
if ($q_unr) {
    while ($ru = mysql_fetch_assoc($q_unr)) {
        $unread_ids[] = intval($ru['id_refleksi']);
    }
}
$unread_count = count($unread_ids);

// Jika membuka tab "Refleksi Diterima", tandai notifikasi sebagai sudah dibaca
if ($active_tab == 'diterima' && $unread_count > 0) {
    mysql_query("UPDATE rb_refleksi_teman_sejawat SET is_read = 1, updated_at = NOW() WHERE nip_dinilai = '$current_nip_esc' AND is_read = 0");
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" />
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

<style>
.refleksi-hero {
    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
    color: #fff;
    border-radius: 10px;
    padding: 20px 25px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
}
.refleksi-hero h3 {
    margin: 0 0 5px 0;
    font-weight: 700;
    font-size: 22px;
}
.refleksi-hero p {
    margin: 0;
    opacity: 0.9;
    font-size: 13px;
}
.refleksi-badge-box {
    background: rgba(255,255,255,0.16);
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 10px;
    padding: 10px 18px;
    text-align: center;
    min-width: 150px;
}
.refleksi-badge-box .num {
    font-size: 24px;
    font-weight: 800;
    color: #ffd700;
    line-height: 1.1;
}
.refleksi-badge-box .lbl {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    opacity: 0.95;
}
.nav-tabs-custom > .nav-tabs > li.active {
    border-top-color: #1e3c72;
}
.ts-wrapper .ts-control {
    min-height: 34px;
    border-radius: 3px;
    border-color: #d2d6de;
    box-shadow: none;
}
</style>

<div class="col-xs-12">
    <div class="refleksi-hero">
        <div>
            <h3><i class="fa fa-comments text-warning"></i> Refleksi Teman Sejawat</h3>
            <p>Berikan catatan, masukan, dan penilaian konstruktif untuk sesama guru berdasarkan pengamatan kegiatan pembelajaran.</p>
        </div>
        <div class="refleksi-badge-box">
            <div class="num"><?php echo $unread_count; ?></div>
            <div class="lbl">Refleksi Baru Masuk</div>
        </div>
    </div>

    <div class="nav-tabs-custom" style="border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,0.06);">
        <ul class="nav nav-tabs">
            <li class="<?php echo ($active_tab == 'beri') ? 'active' : ''; ?>">
                <a href="index.php?view=refleksi_teman_sejawat&tab=beri">
                    <i class="fa fa-pencil-square-o"></i> Beri Refleksi
                </a>
            </li>
            <li class="<?php echo ($active_tab == 'diterima') ? 'active' : ''; ?>">
                <a href="index.php?view=refleksi_teman_sejawat&tab=diterima">
                    <i class="fa fa-inbox"></i> Refleksi Diterima
                    <?php if ($unread_count > 0 && $active_tab != 'diterima') { ?>
                        <span class="label label-danger" style="margin-left:5px;"><?php echo $unread_count; ?></span>
                    <?php } ?>
                </a>
            </li>
            <li class="<?php echo ($active_tab == 'terkirim') ? 'active' : ''; ?>">
                <a href="index.php?view=refleksi_teman_sejawat&tab=terkirim">
                    <i class="fa fa-history"></i> Riwayat Refleksi Saya
                </a>
            </li>
        </ul>

        <div class="tab-content" style="padding:20px;">
            <?php if ($active_tab == 'beri') { ?>
            <!-- TAB 1: FORM BERI REFLEKSI -->
            <div class="row">
                <div class="col-md-8 col-md-offset-2">
                    <div class="box box-solid" style="border:1px solid #e5e7eb; border-radius:8px;">
                        <div class="box-header with-border">
                            <h3 class="box-title"><i class="fa fa-edit text-primary"></i> Form Refleksi Teman Sejawat</h3>
                        </div>
                        <div class="box-body">
                            <form method="POST" action="" id="form-refleksi-ts">
                                <div class="form-group">
                                    <label>Guru Penilai</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($current_nip . ' - ' . $current_nama); ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label>Pilih Guru yang Dinilai <span class="text-danger">*</span></label>
                                    <select name="nip_dinilai" id="select-guru-dinilai" placeholder="Cari nama atau NIP guru..." required>
                                        <option value="">-- Pilih Guru --</option>
                                        <?php
                                        $q_guru_list = mysql_query("SELECT nip, nama_guru FROM rb_guru WHERE id_jenis_ptk = '2' AND id_status_keaktifan = '1' AND nip != '$current_nip_esc' ORDER BY nama_guru ASC");
                                        if ($q_guru_list) {
                                            while ($gl = mysql_fetch_assoc($q_guru_list)) {
                                                echo "<option value='" . htmlspecialchars($gl['nip']) . "'>" . htmlspecialchars($gl['nama_guru']) . " (" . htmlspecialchars($gl['nip']) . ")</option>";
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Semester / Tahun Akademik <span class="text-danger">*</span></label>
                                            <select name="id_tahun_akademik" class="form-control" required>
                                                <?php foreach ($list_ta as $ta) {
                                                    $sel = ($ta['id_tahun_akademik'] == $latest_ta_id) ? 'selected' : '';
                                                    echo "<option value='" . htmlspecialchars($ta['id_tahun_akademik']) . "' $sel>" . htmlspecialchars($ta['nama_tahun']) . "</option>";
                                                } ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Tanggal Pengamatan <span class="text-danger">*</span></label>
                                            <input type="date" name="tanggal" class="form-control" value="<?php echo htmlspecialchars($today); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Penilaian / Kategori <span class="text-danger">*</span></label>
                                    <select name="nilai_penilaian" class="form-control" required>
                                        <option value="">-- Pilih Penilaian --</option>
                                        <option value="Sangat Baik">Sangat Baik</option>
                                        <option value="Baik">Baik</option>
                                        <option value="Cukup">Cukup</option>
                                        <option value="Perlu Ditingkatkan">Perlu Ditingkatkan</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Catatan / Masukan / Keterangan <span class="text-danger">*</span></label>
                                    <textarea name="catatan" class="form-control" rows="5" placeholder="Tuliskan pengamatan, masukan, atau catatan refleksi selama kegiatan pembelajaran..." required></textarea>
                                </div>
                                <button type="submit" name="simpan_refleksi" class="btn btn-primary btn-block btn-lg">
                                    <i class="fa fa-paper-plane"></i> Kirim Refleksi
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <?php } elseif ($active_tab == 'diterima') { ?>
            <!-- TAB 2: REFLEKSI DITERIMA -->
            <div style="margin-bottom:15px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <h4 style="margin:0; font-weight:600;"><i class="fa fa-inbox text-primary"></i> Refleksi yang Diberikan Teman Sejawat kepada Anda</h4>
                <form method="GET" class="form-inline" style="margin:0;">
                    <input type="hidden" name="view" value="refleksi_teman_sejawat">
                    <input type="hidden" name="tab" value="diterima">
                    <select name="tahun" class="form-control input-sm" onchange="this.form.submit()">
                        <option value="">- Semua Semester -</option>
                        <?php foreach ($list_ta as $ta) {
                            $sel = ($filter_ta == $ta['id_tahun_akademik']) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($ta['id_tahun_akademik']) . "' $sel>" . htmlspecialchars($ta['nama_tahun']) . "</option>";
                        } ?>
                    </select>
                </form>
            </div>
            <div class="table-responsive">
                <table id="example1" class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr style="background:#f1f3f5;">
                            <th width="40" class="text-center">No</th>
                            <th width="120">Tanggal</th>
                            <th>Semester</th>
                            <th>Dari Guru</th>
                            <th width="150" class="text-center">Penilaian</th>
                            <th>Catatan / Masukan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $where_in = array("r.nip_dinilai = '$current_nip_esc'");
                        if ($filter_ta !== '') {
                            $where_in[] = "r.id_tahun_akademik = '" . mysql_real_escape_string($filter_ta) . "'";
                        }
                        $q_in = mysql_query("SELECT r.*, g.nama_guru AS nama_penilai
                                             FROM rb_refleksi_teman_sejawat r
                                             LEFT JOIN rb_guru g ON r.nip_penilai = g.nip
                                             WHERE " . implode(' AND ', $where_in) . "
                                             ORDER BY r.tanggal DESC, r.id_refleksi DESC");
                        $no_in = 1;
                        if ($q_in) {
                            while ($ri = mysql_fetch_assoc($q_in)) {
                                $ta_lbl = isset($ta_map[$ri['id_tahun_akademik']]) ? $ta_map[$ri['id_tahun_akademik']] : $ri['id_tahun_akademik'];
                                $nama_pen = !empty($ri['nama_penilai']) ? $ri['nama_penilai'] : $ri['nip_penilai'];
                                $badge_baru = in_array(intval($ri['id_refleksi']), $unread_ids) ? " <span class='label label-danger'>Baru</span>" : "";
                                echo "<tr>
                                    <td class='text-center'>{$no_in}</td>
                                    <td>" . tgl_indo($ri['tanggal']) . "</td>
                                    <td>" . htmlspecialchars($ta_lbl) . "</td>
                                    <td><strong>" . htmlspecialchars($nama_pen) . "</strong>{$badge_baru}<br><small class='text-muted'>" . htmlspecialchars($ri['nip_penilai']) . "</small></td>
                                    <td class='text-center'>" . refleksi_nilai_badge($ri['nilai_penilaian']) . "</td>
                                    <td>" . nl2br(htmlspecialchars($ri['catatan'])) . "</td>
                                </tr>";
                                $no_in++;
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <?php } elseif ($active_tab == 'terkirim') { ?>
            <!-- TAB 3: RIWAYAT REFLEKSI SAYA (TERKIRIM) -->
            <div style="margin-bottom:15px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <h4 style="margin:0; font-weight:600;"><i class="fa fa-history text-info"></i> Riwayat Refleksi yang Telah Anda Berikan</h4>
                <form method="GET" class="form-inline" style="margin:0;">
                    <input type="hidden" name="view" value="refleksi_teman_sejawat">
                    <input type="hidden" name="tab" value="terkirim">
                    <select name="tahun" class="form-control input-sm" onchange="this.form.submit()">
                        <option value="">- Semua Semester -</option>
                        <?php foreach ($list_ta as $ta) {
                            $sel = ($filter_ta == $ta['id_tahun_akademik']) ? 'selected' : '';
                            echo "<option value='" . htmlspecialchars($ta['id_tahun_akademik']) . "' $sel>" . htmlspecialchars($ta['nama_tahun']) . "</option>";
                        } ?>
                    </select>
                </form>
            </div>
            <div class="table-responsive">
                <table id="example1" class="table table-bordered table-striped table-hover">
                    <thead>
                        <tr style="background:#f1f3f5;">
                            <th width="40" class="text-center">No</th>
                            <th width="120">Tanggal</th>
                            <th>Semester</th>
                            <th>Kepada Guru</th>
                            <th width="150" class="text-center">Penilaian</th>
                            <th>Catatan / Masukan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $where_out = array("r.nip_penilai = '$current_nip_esc'");
                        if ($filter_ta !== '') {
                            $where_out[] = "r.id_tahun_akademik = '" . mysql_real_escape_string($filter_ta) . "'";
                        }
                        $q_out = mysql_query("SELECT r.*, g.nama_guru AS nama_dinilai
                                              FROM rb_refleksi_teman_sejawat r
                                              LEFT JOIN rb_guru g ON r.nip_dinilai = g.nip
                                              WHERE " . implode(' AND ', $where_out) . "
                                              ORDER BY r.tanggal DESC, r.id_refleksi DESC");
                        $no_out = 1;
                        if ($q_out) {
                            while ($ro = mysql_fetch_assoc($q_out)) {
                                $ta_lbl = isset($ta_map[$ro['id_tahun_akademik']]) ? $ta_map[$ro['id_tahun_akademik']] : $ro['id_tahun_akademik'];
                                $nama_din = !empty($ro['nama_dinilai']) ? $ro['nama_dinilai'] : $ro['nip_dinilai'];
                                echo "<tr>
                                    <td class='text-center'>{$no_out}</td>
                                    <td>" . tgl_indo($ro['tanggal']) . "</td>
                                    <td>" . htmlspecialchars($ta_lbl) . "</td>
                                    <td><strong>" . htmlspecialchars($nama_din) . "</strong><br><small class='text-muted'>" . htmlspecialchars($ro['nip_dinilai']) . "</small></td>
                                    <td class='text-center'>" . refleksi_nilai_badge($ro['nilai_penilaian']) . "</td>
                                    <td>" . nl2br(htmlspecialchars($ro['catatan'])) . "</td>
                                </tr>";
                                $no_out++;
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            <?php } ?>
        </div>
    </div>
</div>

<script type="text/javascript">
(function() {
    var selGuru = document.getElementById('select-guru-dinilai');
    if (selGuru && typeof TomSelect !== 'undefined') {
        new TomSelect(selGuru, {
            create: false,
            sortField: { field: 'text', direction: 'asc' },
            placeholder: 'Cari nama atau NIP guru...'
        });
    }
})();
</script>
