<?php
// Modul Pengisian Nilai Kokurikuler oleh Koordinator (dan dapat diakses Kurikulum / Admin)
$act = isset($_GET['act']) ? trim($_GET['act']) : '';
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
    echo "<div class='col-xs-12'><div class='alert alert-danger' style='border-radius:8px;'><i class='fa fa-lock'></i> <strong>Akses Ditolak:</strong> Menu Pengisian Nilai Kokurikuler hanya dapat diakses oleh Guru Koordinator yang ditunjuk, Kurikulum, atau Admin.</div></div>";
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

if (!function_exists('koku_predikat_desc')) {
    function koku_predikat_desc($rubrik_row, $predikat) {
        if (!$rubrik_row || !is_array($rubrik_row)) return '';
        if ($predikat === 'Sangat Baik') return isset($rubrik_row['sangat_baik']) ? trim($rubrik_row['sangat_baik']) : '';
        if ($predikat === 'Baik') return isset($rubrik_row['baik']) ? trim($rubrik_row['baik']) : '';
        if ($predikat === 'Cukup') return isset($rubrik_row['cukup']) ? trim($rubrik_row['cukup']) : '';
        if ($predikat === 'Kurang') return isset($rubrik_row['kurang']) ? trim($rubrik_row['kurang']) : '';
        return '';
    }
}

// Ambil bank Master Rubrik (id_kokurikuler = 0)
$master_rubrik_map = array();
$q_mr = mysql_query("SELECT * FROM rb_kokurikuler_rubrik WHERE id_kokurikuler = 0 ORDER BY urutan ASC, id_rubrik ASC");
if ($q_mr) {
    while ($rmr = mysql_fetch_assoc($q_mr)) {
        $master_rubrik_map[strtolower(trim($rmr['aspek_yang_dinilai']))] = $rmr;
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

// Handle Simpan Nilai Kokurikuler
if (isset($_POST['simpan_nilai_kokurikuler'])) {
    $id_koku_s = intval($_POST['id_kokurikuler']);
    $q_ks = mysql_query("SELECT * FROM rb_kokurikuler WHERE id_kokurikuler = '$id_koku_s' LIMIT 1");
    if (!$q_ks || mysql_num_rows($q_ks) == 0) {
        show_sweetalert_error('Tidak Ditemukan!', 'Data kegiatan kokurikuler tidak ditemukan.', 'index.php?view=nilai_kokurikuler');
    }
    $ks = mysql_fetch_assoc($q_ks);
    if (!$is_manager && $ks['nip_koordinator'] !== $sess_id) {
        show_sweetalert_error('Akses Ditolak!', 'Anda bukan koordinator untuk kegiatan kokurikuler ini.', 'index.php?view=nilai_kokurikuler');
    }

    $predikat_post = isset($_POST['predikat']) && is_array($_POST['predikat']) ? $_POST['predikat'] : array();
    $allowed_pred = array('Sangat Baik', 'Baik', 'Cukup', 'Kurang');

    // Map aspek id -> nama aspek untuk auto deskripsi dari Master Rubrik
    $aspek_name_map = array();
    $q_am = mysql_query("SELECT id_aspek, nama_aspek FROM rb_kokurikuler_aspek WHERE id_kokurikuler = '$id_koku_s'");
    if ($q_am) {
        while ($ram = mysql_fetch_assoc($q_am)) {
            $aspek_name_map[intval($ram['id_aspek'])] = $ram['nama_aspek'];
        }
    }

    // Ambil nilai existing untuk deteksi perubahan (hanya simpan yang baru / berubah, hindari save ulang & duplikat)
    $existing_nilai = array();
    $q_ex = mysql_query("SELECT id_nilai, nisn, id_aspek, predikat, deskripsi FROM rb_kokurikuler_nilai WHERE id_kokurikuler = '$id_koku_s'");
    if ($q_ex) {
        while ($rex = mysql_fetch_assoc($q_ex)) {
            $existing_nilai[$rex['nisn']][intval($rex['id_aspek'])] = $rex;
        }
    }

    $now_dt = date('Y-m-d H:i:s');
    $jml_insert = 0;
    $jml_update = 0;
    $jml_delete = 0;
    $jml_skip = 0;

    foreach ($predikat_post as $nisn_raw => $aspek_vals) {
        $nisn_clean = trim((string)$nisn_raw);
        if ($nisn_clean === '' || !is_array($aspek_vals)) continue;
        $nisn_esc = mysql_real_escape_string($nisn_clean);

        foreach ($aspek_vals as $id_aspek_raw => $pred_val) {
            $id_asp = intval($id_aspek_raw);
            if ($id_asp <= 0 || !isset($aspek_name_map[$id_asp])) continue;
            $pred = trim((string)$pred_val);
            $ex = isset($existing_nilai[$nisn_clean][$id_asp]) ? $existing_nilai[$nisn_clean][$id_asp] : null;

            if ($pred === '') {
                if ($ex !== null) {
                    $id_nil_del = intval($ex['id_nilai']);
                    mysql_query("DELETE FROM rb_kokurikuler_nilai WHERE id_nilai = '$id_nil_del'");
                    $jml_delete++;
                }
                continue;
            }
            if (!in_array($pred, $allowed_pred)) continue;

            $mkey = strtolower(trim($aspek_name_map[$id_asp]));
            $rub_row = isset($master_rubrik_map[$mkey]) ? $master_rubrik_map[$mkey] : null;
            $desc_txt = koku_predikat_desc($rub_row, $pred);

            // Jika predikat & deskripsi sama persis dengan yang sudah ada di DB -> SKIP
            if ($ex !== null && trim($ex['predikat']) === $pred && trim((string)$ex['deskripsi']) === $desc_txt) {
                $jml_skip++;
                continue;
            }

            $pred_esc = mysql_real_escape_string($pred);
            $desc_esc = mysql_real_escape_string($desc_txt);

            if ($ex !== null) {
                $id_nil_upd = intval($ex['id_nilai']);
                mysql_query("UPDATE rb_kokurikuler_nilai SET
                    predikat = '$pred_esc',
                    deskripsi = '$desc_esc',
                    nip_penilai = '$sess_id_esc',
                    updated_at = '$now_dt'
                    WHERE id_nilai = '$id_nil_upd'");
                $jml_update++;
            } else {
                mysql_query("INSERT INTO rb_kokurikuler_nilai
                    (id_kokurikuler, nisn, id_aspek, predikat, deskripsi, nip_penilai, created_at, updated_at)
                    VALUES ('$id_koku_s', '$nisn_esc', '$id_asp', '$pred_esc', '$desc_esc', '$sess_id_esc', '$now_dt', '$now_dt')");
                $jml_insert++;
            }
        }
    }

    $total_ubah = $jml_insert + $jml_update + $jml_delete;
    if ($total_ubah === 0) {
        $msg = 'Tidak ada perubahan nilai yang perlu disimpan (' . $jml_skip . ' data tetap sama).';
    } else {
        $parts = array();
        if ($jml_insert > 0) $parts[] = $jml_insert . ' baru';
        if ($jml_update > 0) $parts[] = $jml_update . ' diperbarui';
        if ($jml_delete > 0) $parts[] = $jml_delete . ' dihapus';
        $msg = 'Berhasil menyimpan perubahan (' . implode(', ', $parts) . '). ' . $jml_skip . ' nilai yang tidak berubah dilewati.';
    }

    show_sweetalert_success('Tersimpan!', $msg, 'index.php?view=nilai_kokurikuler&id=' . $id_koku_s);
}
?>

<link rel="stylesheet" href="application/koku_responsive.css" />
<style>
.nilai-koku-hero {
    background: linear-gradient(135deg, #283c86 0%, #45a247 100%);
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
.nilai-koku-hero h3 {
    margin: 0 0 5px 0;
    font-weight: 700;
    font-size: 22px;
}
.nilai-koku-hero p {
    margin: 0;
    opacity: 0.92;
    font-size: 13px;
}
.pred-select.pred-sb { background-color: #dff0d8; border-color: #3c763d; color: #2b542c; font-weight: bold; }
.pred-select.pred-b  { background-color: #d9edf7; border-color: #31708f; color: #245269; font-weight: bold; }
.pred-select.pred-c  { background-color: #fcf8e3; border-color: #8a6d3b; color: #66512c; font-weight: bold; }
.pred-select.pred-k  { background-color: #f2dede; border-color: #a94442; color: #843534; font-weight: bold; }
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

    // Hitung aspek per kegiatan
    $aspek_cnt = array();
    $q_ac = mysql_query("SELECT id_kokurikuler, COUNT(*) AS jml FROM rb_kokurikuler_aspek GROUP BY id_kokurikuler");
    if ($q_ac) {
        while ($rac = mysql_fetch_assoc($q_ac)) {
            $aspek_cnt[$rac['id_kokurikuler']] = intval($rac['jml']);
        }
    }

    // Hitung siswa aktif per kelas
    $siswa_cnt = array();
    $q_sc = mysql_query("SELECT kode_kelas, COUNT(*) AS jml FROM rb_siswa WHERE status_siswa = 'Aktif' GROUP BY kode_kelas");
    if ($q_sc) {
        while ($rsc = mysql_fetch_assoc($q_sc)) {
            $siswa_cnt[$rsc['kode_kelas']] = intval($rsc['jml']);
        }
    }

    // Hitung siswa yang sudah dinilai per kegiatan
    $dinilai_cnt = array();
    $q_dc = mysql_query("SELECT id_kokurikuler, COUNT(DISTINCT nisn) AS jml FROM rb_kokurikuler_nilai GROUP BY id_kokurikuler");
    if ($q_dc) {
        while ($rdc = mysql_fetch_assoc($q_dc)) {
            $dinilai_cnt[$rdc['id_kokurikuler']] = intval($rdc['jml']);
        }
    }
?>
    <div class="nilai-koku-hero">
        <div>
            <h3><i class="fa fa-pencil-square-o text-warning"></i> Input Nilai Kokurikuler</h3>
            <p><?php echo $is_manager
                ? 'Pilih kegiatan kokurikuler untuk mengisi atau memantau nilai siswa berdasarkan rubrik penilaian dari kurikulum.'
                : 'Daftar kegiatan kokurikuler yang menjadi tanggung jawab Anda untuk pengisian nilai siswa.'; ?></p>
        </div>
        <div>
            <a href="index.php?view=master_rubrik_kokurikuler" class="btn btn-warning btn-sm" style="border-radius:6px; font-weight:bold;">
                <i class="fa fa-table"></i> <?php echo $is_manager ? 'Master Rubrik' : 'Acuan Rubrik'; ?>
            </a>
        </div>
    </div>

    <div class="box box-info" style="border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,0.06);">
        <div class="box-header with-border" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <h3 class="box-title" style="font-weight:bold;"><i class="fa fa-list text-primary"></i> Daftar Kegiatan Kokurikuler</h3>
            <form method="GET" class="form-inline" style="margin:0;">
                <input type="hidden" name="view" value="nilai_kokurikuler">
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
                            <th class="text-center" width="80">Aspek</th>
                            <th class="text-center" width="120">Progres Nilai</th>
                            <th class="text-center" width="140">Aksi</th>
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
                                $j_asp = isset($aspek_cnt[$idk]) ? $aspek_cnt[$idk] : 0;
                                $j_sis = isset($siswa_cnt[$r['kode_kelas']]) ? $siswa_cnt[$r['kode_kelas']] : 0;
                                $j_din = isset($dinilai_cnt[$idk]) ? $dinilai_cnt[$idk] : 0;
                                $lbl_cls = ($j_sis > 0 && $j_din >= $j_sis) ? 'label-success' : (($j_din > 0) ? 'label-info' : 'label-warning');
                                echo "<tr>
                                    <td class='text-center koku-td-no' data-label='No'>{$no}</td>
                                    <td data-label='Nama Kegiatan'><strong>" . htmlspecialchars($r['nama_kegiatan']) . "</strong><br><small class='text-muted'>" . htmlspecialchars($ta_lbl) . "</small></td>
                                    <td data-label='Kelas'><span class='label label-default'>" . htmlspecialchars($kelas_lbl) . "</span></td>
                                    <td class='text-center' data-label='Tingkat / Fase'><span class='label label-primary'>" . htmlspecialchars($r['tingkat']) . "</span> <span class='label label-info'>Fase " . htmlspecialchars($r['fase']) . "</span></td>
                                    <td data-label='Koordinator'>" . htmlspecialchars($koor_lbl) . "<br><small class='text-muted'>" . htmlspecialchars($r['nip_koordinator']) . "</small></td>
                                    <td data-label='Waktu Pelaksanaan'>" . htmlspecialchars($waktu_lbl) . "</td>
                                    <td class='text-center' data-label='Aspek'><span class='badge bg-blue'>{$j_asp}</span></td>
                                    <td class='text-center' data-label='Progres Nilai'><span class='label {$lbl_cls}'>{$j_din} / {$j_sis} Siswa</span></td>
                                    <td class='text-center' data-label='Aksi'>
                                        <a href='index.php?view=nilai_kokurikuler&id={$idk}' class='btn btn-primary btn-xs'><i class='fa fa-pencil'></i> Input Nilai</a>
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
              <a href='index.php?view=nilai_kokurikuler' class='btn btn-default'><i class='fa fa-arrow-left'></i> Kembali</a>";
    } else {
        $kr = mysql_fetch_assoc($q_kr);
        if (!$is_manager && $kr['nip_koordinator'] !== $sess_id) {
            echo "<div class='alert alert-danger'>Anda bukan koordinator untuk kegiatan kokurikuler ini.</div>
                  <a href='index.php?view=nilai_kokurikuler' class='btn btn-default'><i class='fa fa-arrow-left'></i> Kembali</a>";
        } else {
            $aspek_list = array();
            $q_as = mysql_query("SELECT * FROM rb_kokurikuler_aspek WHERE id_kokurikuler = '$selected_id' ORDER BY urutan ASC, id_aspek ASC");
            if ($q_as) {
                while ($ra = mysql_fetch_assoc($q_as)) {
                    $aspek_list[] = $ra;
                }
            }

            $kls_esc = mysql_real_escape_string($kr['kode_kelas']);
            $siswa_list = array();
            $q_sw = mysql_query("SELECT nisn, nipd, nama FROM rb_siswa WHERE kode_kelas = '$kls_esc' AND status_siswa = 'Aktif' ORDER BY nama ASC");
            if ($q_sw) {
                while ($rsw = mysql_fetch_assoc($q_sw)) {
                    $siswa_list[] = $rsw;
                }
            }

            $nilai_map = array();
            $q_nm = mysql_query("SELECT * FROM rb_kokurikuler_nilai WHERE id_kokurikuler = '$selected_id'");
            if ($q_nm) {
                while ($rnm = mysql_fetch_assoc($q_nm)) {
                    $nilai_map[$rnm['nisn']][intval($rnm['id_aspek'])] = $rnm;
                }
            }

            // Hitung rekap kehadiran siswa pada kegiatan ini
            $absen_map = array();
            $q_abs = mysql_query("SELECT nisn, kode_kehadiran, COUNT(*) AS jml FROM rb_kokurikuler_absensi WHERE id_kokurikuler = '$selected_id' GROUP BY nisn, kode_kehadiran");
            if ($q_abs) {
                while ($rab = mysql_fetch_assoc($q_abs)) {
                    $absen_map[$rab['nisn']][$rab['kode_kehadiran']] = intval($rab['jml']);
                }
            }
            $tot_hari_keg = 0;
            if (!empty($kr['tanggal_mulai']) && !empty($kr['tanggal_selesai'])) {
                $d1 = strtotime($kr['tanggal_mulai']);
                $d2 = strtotime($kr['tanggal_selesai']);
                if ($d1 && $d2 && $d2 >= $d1) {
                    $tot_hari_keg = floor(($d2 - $d1) / 86400) + 1;
                }
            }

            $ta_lbl_r = isset($ta_map[$kr['id_tahun_akademik']]) ? $ta_map[$kr['id_tahun_akademik']] : $kr['id_tahun_akademik'];
            $waktu_lbl_r = (!empty($kr['tanggal_mulai']) && !empty($kr['tanggal_selesai']))
                ? format_range_waktu($kr['tanggal_mulai'], $kr['tanggal_selesai'])
                : $kr['waktu_pelaksanaan'];
?>
    <div class="nilai-koku-hero">
        <div>
            <h3><i class="fa fa-pencil-square-o text-warning"></i> Input Nilai Kokurikuler</h3>
            <p>
                <strong><?php echo htmlspecialchars($kr['nama_kegiatan']); ?></strong> &bull;
                Kelas <?php echo htmlspecialchars(!empty($kr['nama_kelas']) ? $kr['nama_kelas'] : $kr['kode_kelas']); ?>
                (Tingkat <?php echo htmlspecialchars($kr['tingkat']); ?> / Fase <?php echo htmlspecialchars($kr['fase']); ?>) &bull;
                <?php echo htmlspecialchars($ta_lbl_r); ?>
            </p>
        </div>
        <div>
            <a href="index.php?view=absensi_kokurikuler&id=<?php echo $selected_id; ?>" class="btn btn-info btn-sm" style="border-radius:6px; font-weight:bold; margin-right:6px;">
                <i class="fa fa-calendar-check-o"></i> Absensi
            </a>
            <a href="application/cetak_nilai_kokurikuler.php?id=<?php echo $selected_id; ?>" class="btn btn-danger btn-sm" style="border-radius:6px; font-weight:bold; margin-right:6px;" data-no-sweet="true">
                <i class="fa fa-file-pdf-o"></i> Export PDF
            </a>
            <a href="index.php?view=nilai_kokurikuler" class="btn btn-default btn-sm" style="border-radius:6px; font-weight:bold;">
                <i class="fa fa-arrow-left"></i> Daftar Kegiatan
            </a>
        </div>
    </div>

    <!-- Referensi Rubrik Penilaian (Collapsible) -->
    <?php if (!empty($aspek_list)) { ?>
    <div class="box box-success collapsed-box" style="border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.05);">
        <div class="box-header with-border">
            <h3 class="box-title" style="font-weight:bold;"><i class="fa fa-table text-success"></i> Acuan Rubrik Penilaian (Klik tanda + untuk membuka)</h3>
            <div class="box-tools pull-right">
                <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-plus"></i></button>
            </div>
        </div>
        <div class="box-body" style="display:none;">
            <div class="table-responsive koku-mobile-cards">
                <table class="table table-bordered table-condensed koku-card-table" style="font-size:12px;">
                    <thead>
                        <tr style="background:#e8f4fa;">
                            <th width="30" class="text-center">No</th>
                            <th width="140">Dimensi</th>
                            <th width="180">Aspek yang Dinilai</th>
                            <th style="background:#dff0d8;">Sangat Baik</th>
                            <th style="background:#d9edf7;">Baik</th>
                            <th style="background:#fcf8e3;">Cukup</th>
                            <th style="background:#f2dede;">Kurang</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($aspek_list as $idx => $asp) {
                            $mkey = strtolower(trim($asp['nama_aspek']));
                            $mr = isset($master_rubrik_map[$mkey]) ? $master_rubrik_map[$mkey] : null;
                        ?>
                        <tr>
                            <td class="text-center koku-td-no" data-label="No"><?php echo ($idx + 1); ?></td>
                            <td data-label="Dimensi"><strong><?php echo $mr && $mr['dimensi_profil_lulusan'] !== '' ? htmlspecialchars($mr['dimensi_profil_lulusan']) : '-'; ?></strong></td>
                            <td data-label="Aspek yang Dinilai"><?php echo htmlspecialchars($asp['nama_aspek']); ?></td>
                            <td data-label="Sangat Baik"><?php echo $mr ? nl2br(htmlspecialchars($mr['sangat_baik'])) : '-'; ?></td>
                            <td data-label="Baik"><?php echo $mr ? nl2br(htmlspecialchars($mr['baik'])) : '-'; ?></td>
                            <td data-label="Cukup"><?php echo $mr ? nl2br(htmlspecialchars($mr['cukup'])) : '-'; ?></td>
                            <td data-label="Kurang"><?php echo $mr ? nl2br(htmlspecialchars($mr['kurang'])) : '-'; ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php } ?>

    <!-- Form Pengisian Nilai Siswa -->
    <div class="box box-info" style="border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,0.06);">
        <div class="box-header with-border" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <h3 class="box-title" style="font-weight:bold;">
                <i class="fa fa-users text-primary"></i> Penilaian Siswa (<?php echo count($siswa_list); ?> Siswa Aktif)
            </h3>
            <span class="text-muted" style="font-size:12px;">
                Koordinator: <strong><?php echo htmlspecialchars(!empty($kr['nama_guru']) ? $kr['nama_guru'] : $kr['nip_koordinator']); ?></strong>
                &bull; <?php echo htmlspecialchars($waktu_lbl_r); ?>
            </span>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="id_kokurikuler" value="<?php echo $selected_id; ?>">
            <div class="box-body">
                <?php if (empty($aspek_list)) { ?>
                    <div class="alert alert-warning"><i class="fa fa-exclamation-triangle"></i> Kegiatan ini belum memiliki aspek penilaian. Hubungi Kurikulum untuk memilih aspek dari Master Rubrik.</div>
                <?php } elseif (empty($siswa_list)) { ?>
                    <div class="alert alert-warning"><i class="fa fa-exclamation-triangle"></i> Tidak ada siswa aktif pada kelas ini.</div>
                <?php } else { ?>
                <div class="table-responsive koku-mobile-cards">
                    <table class="table table-bordered table-striped table-hover koku-card-table" id="tabel-nilai-koku">
                        <thead>
                            <tr style="background:#f1f3f5;">
                                <th width="36" class="text-center" style="vertical-align:middle;">No</th>
                                <th width="110" class="text-center" style="vertical-align:middle;">NISN</th>
                                <th style="min-width:200px; vertical-align:middle;">Nama Siswa</th>
                                <th width="135" class="text-center" style="vertical-align:middle;">
                                    Kehadiran
                                    <?php if ($tot_hari_keg > 0) { ?>
                                        <br><small class="text-muted" style="font-weight:normal;">(<?php echo $tot_hari_keg; ?> hari)</small>
                                    <?php } ?>
                                </th>
                                <?php
                                $rubrik_js_map = array();
                                foreach ($aspek_list as $asp) {
                                    $ida = intval($asp['id_aspek']);
                                    $mkey = strtolower(trim($asp['nama_aspek']));
                                    $mr = isset($master_rubrik_map[$mkey]) ? $master_rubrik_map[$mkey] : null;
                                    $rubrik_js_map[$ida] = array(
                                        'Sangat Baik' => $mr ? trim($mr['sangat_baik']) : '',
                                        'Baik' => $mr ? trim($mr['baik']) : '',
                                        'Cukup' => $mr ? trim($mr['cukup']) : '',
                                        'Kurang' => $mr ? trim($mr['kurang']) : ''
                                    );
                                    $dim_lbl = ($mr && trim($mr['dimensi_profil_lulusan']) !== '') ? trim($mr['dimensi_profil_lulusan']) : '';
                                ?>
                                <th class="text-center" style="min-width:155px; vertical-align:top;">
                                    <?php if ($dim_lbl !== '') { ?>
                                        <span class="label label-primary" style="font-size:10px; display:inline-block; margin-bottom:3px;"><?php echo htmlspecialchars($dim_lbl); ?></span><br>
                                    <?php } ?>
                                    <span style="font-size:11px;"><?php echo htmlspecialchars($asp['nama_aspek']); ?></span>
                                    <div style="margin-top:6px;">
                                        <select class="form-control input-sm apply-all-aspek" data-aspek="<?php echo $ida; ?>" style="font-size:11px; height:24px; padding:1px 4px;">
                                            <option value="">-- Terapkan Semua --</option>
                                            <option value="Sangat Baik">Semua: Sangat Baik</option>
                                            <option value="Baik">Semua: Baik</option>
                                            <option value="Cukup">Semua: Cukup</option>
                                            <option value="Kurang">Semua: Kurang</option>
                                        </select>
                                    </div>
                                </th>
                                <?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($siswa_list as $idx => $sw) {
                                $nisn = $sw['nisn'];
                            ?>
                            <tr>
                                <td class="text-center koku-td-no" data-label="No"><?php echo ($idx + 1); ?></td>
                                <td class="text-center" data-label="NISN"><small><?php echo htmlspecialchars($nisn); ?></small></td>
                                <td data-label="Nama Siswa"><strong><?php echo htmlspecialchars($sw['nama']); ?></strong><br><small class="text-muted">NIPD: <?php echo htmlspecialchars($sw['nipd']); ?></small></td>
                                <?php
                                $ch = isset($absen_map[$nisn]['H']) ? $absen_map[$nisn]['H'] : 0;
                                $cs = isset($absen_map[$nisn]['S']) ? $absen_map[$nisn]['S'] : 0;
                                $ci = isset($absen_map[$nisn]['I']) ? $absen_map[$nisn]['I'] : 0;
                                $ca = isset($absen_map[$nisn]['A']) ? $absen_map[$nisn]['A'] : 0;
                                $tot_rec = $ch + $cs + $ci + $ca;
                                ?>
                                <td class="text-center" data-label="Kehadiran" style="white-space:nowrap; font-size:11px;">
                                    <?php if ($tot_rec === 0) { ?>
                                        <span class="text-muted">Belum diabsen</span>
                                    <?php } else { ?>
                                        <span class="label label-success" title="Hadir">H: <?php echo $ch; ?></span>
                                        <span class="label label-warning" title="Sakit">S: <?php echo $cs; ?></span>
                                        <span class="label label-info" title="Izin">I: <?php echo $ci; ?></span>
                                        <span class="label label-danger" title="Alpa">A: <?php echo $ca; ?></span>
                                    <?php } ?>
                                </td>
                                <?php foreach ($aspek_list as $asp) {
                                    $ida = intval($asp['id_aspek']);
                                    $cur_pred = isset($nilai_map[$nisn][$ida]['predikat']) ? $nilai_map[$nisn][$ida]['predikat'] : '';
                                    $cur_desc = '';
                                    if ($cur_pred !== '' && isset($rubrik_js_map[$ida][$cur_pred])) {
                                        $cur_desc = $rubrik_js_map[$ida][$cur_pred];
                                    }
                                    if ($cur_desc === '' && isset($nilai_map[$nisn][$ida]['deskripsi'])) {
                                        $cur_desc = trim($nilai_map[$nisn][$ida]['deskripsi']);
                                    }
                                    $cls_extra = '';
                                    if ($cur_pred === 'Sangat Baik') $cls_extra = 'pred-sb';
                                    elseif ($cur_pred === 'Baik') $cls_extra = 'pred-b';
                                    elseif ($cur_pred === 'Cukup') $cls_extra = 'pred-c';
                                    elseif ($cur_pred === 'Kurang') $cls_extra = 'pred-k';
                                ?>
                                <td data-label="<?php echo htmlspecialchars($asp['nama_aspek']); ?>">
                                    <select name="predikat[<?php echo htmlspecialchars($nisn); ?>][<?php echo $ida; ?>]" data-aspek="<?php echo $ida; ?>" class="form-control input-sm pred-select pred-aspek-<?php echo $ida; ?> <?php echo $cls_extra; ?>">
                                        <option value="">-- Pilih --</option>
                                        <option value="Sangat Baik" <?php echo ($cur_pred === 'Sangat Baik') ? 'selected' : ''; ?>>Sangat Baik</option>
                                        <option value="Baik" <?php echo ($cur_pred === 'Baik') ? 'selected' : ''; ?>>Baik</option>
                                        <option value="Cukup" <?php echo ($cur_pred === 'Cukup') ? 'selected' : ''; ?>>Cukup</option>
                                        <option value="Kurang" <?php echo ($cur_pred === 'Kurang') ? 'selected' : ''; ?>>Kurang</option>
                                    </select>
                                    <div class="pred-desc-preview" style="margin-top:4px; font-size:11px; line-height:1.35; color:#333; background:#f9fafb; border-left:3px solid #cbd5e1; padding:4px 6px; border-radius:2px; <?php echo ($cur_desc !== '') ? '' : 'display:none;'; ?>"><?php echo nl2br(htmlspecialchars($cur_desc)); ?></div>
                                </td>
                                <?php } ?>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <small class="text-muted" style="display:block; margin-top:6px;"><i class="fa fa-info-circle"></i> Deskripsi capaian raport akan otomatis terisi sesuai kalimat rubrik pada <strong>Master Rubrik Penilaian</strong> berdasarkan predikat yang dipilih.</small>
                <?php } ?>
            </div>
            <?php if (!empty($aspek_list) && !empty($siswa_list)) { ?>
            <div class="box-footer">
                <a href="index.php?view=nilai_kokurikuler" class="btn btn-default">Kembali</a>
                <button type="submit" name="simpan_nilai_kokurikuler" class="btn btn-primary pull-right">
                    <i class="fa fa-save"></i> Simpan Nilai Kokurikuler
                </button>
            </div>
            <?php } ?>
        </form>
    </div>

    <script type="text/javascript">
    (function() {
        var rubrikDescMap = <?php echo json_encode($rubrik_js_map); ?>;

        function updatePredClass(sel) {
            sel.classList.remove('pred-sb', 'pred-b', 'pred-c', 'pred-k');
            var borderCol = '#cbd5e1';
            var bgCol = '#f9fafb';
            if (sel.value === 'Sangat Baik') { sel.classList.add('pred-sb'); borderCol = '#3c763d'; bgCol = '#f2faf0'; }
            else if (sel.value === 'Baik') { sel.classList.add('pred-b'); borderCol = '#31708f'; bgCol = '#f0f8fc'; }
            else if (sel.value === 'Cukup') { sel.classList.add('pred-c'); borderCol = '#8a6d3b'; bgCol = '#fdfaf0'; }
            else if (sel.value === 'Kurang') { sel.classList.add('pred-k'); borderCol = '#a94442'; bgCol = '#fcf2f2'; }

            var cell = sel.parentNode;
            var preview = cell ? cell.querySelector('.pred-desc-preview') : null;
            if (!preview) return;
            var idAsp = sel.getAttribute('data-aspek');
            var desc = (idAsp && rubrikDescMap[idAsp] && rubrikDescMap[idAsp][sel.value]) ? rubrikDescMap[idAsp][sel.value] : '';
            if (sel.value !== '' && desc !== '') {
                preview.textContent = desc;
                preview.style.whiteSpace = 'pre-line';
                preview.style.borderLeftColor = borderCol;
                preview.style.background = bgCol;
                preview.style.display = 'block';
            } else {
                preview.textContent = '';
                preview.style.display = 'none';
            }
        }

        var tabel = document.getElementById('tabel-nilai-koku');
        if (tabel) {
            // Warnai preview awal untuk data yang sudah tersimpan
            var initSels = tabel.querySelectorAll('.pred-select');
            for (var j = 0; j < initSels.length; j++) {
                if (initSels[j].value !== '') {
                    updatePredClass(initSels[j]);
                }
            }

            tabel.addEventListener('change', function(e) {
                var target = e.target;
                if (!target) return;
                if (target.classList.contains('pred-select')) {
                    updatePredClass(target);
                } else if (target.classList.contains('apply-all-aspek')) {
                    var val = target.value;
                    var idAsp = target.getAttribute('data-aspek');
                    updatePredClass(target);
                    if (val !== '' && idAsp) {
                        var list = tabel.querySelectorAll('.pred-aspek-' + idAsp);
                        for (var i = 0; i < list.length; i++) {
                            list[i].value = val;
                            updatePredClass(list[i]);
                        }
                    }
                }
            });
        }
    })();
    </script>
<?php
        }
    }
} ?>
</div>
