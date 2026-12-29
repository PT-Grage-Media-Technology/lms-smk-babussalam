<?php
$can_edit = (!isset($_SESSION['level']) || $_SESSION['level'] != 'kepala');
$self_url = "index.php?view=predikat";

function predikat_alert($type, $title, $msg, $redirect_url) {
    if ($type === 'success' && function_exists('show_sweetalert_success')) {
        show_sweetalert_success($title, $msg, $redirect_url);
        exit;
    }
    if ($type === 'warning' && function_exists('show_sweetalert_warning')) {
        show_sweetalert_warning($title, $msg, $redirect_url);
        exit;
    }
    echo "<script>alert(" . json_encode($title . ': ' . $msg) . "); document.location=" . json_encode($redirect_url) . ";</script>";
    exit;
}

// ==========================================
// PROSES HAPUS
// ==========================================
if (isset($_GET['hapus']) && $can_edit) {
    $id_hapus = (int)$_GET['hapus'];
    $q_cek = mysql_query("SELECT id_predikat FROM rb_predikat WHERE id_predikat = '$id_hapus' AND kode_kelas = '0' LIMIT 1");
    if ($q_cek && mysql_num_rows($q_cek) > 0) {
        mysql_query("DELETE FROM rb_predikat WHERE id_predikat = '$id_hapus'");
        predikat_alert('success', 'Berhasil Dihapus', 'Rentang predikat nilai berhasil dihapus.', $self_url);
    } else {
        predikat_alert('warning', 'Tidak Ditemukan', 'Data predikat tidak ditemukan.', $self_url);
    }
}

// ==========================================
// PROSES TAMBAH RENTANG BARU (BERLAKU SEMUA KELAS)
// ==========================================
if (isset($_POST['tambah_predikat']) && $can_edit) {
    $nilai_a = isset($_POST['nilai_a']) ? (int)$_POST['nilai_a'] : 0;
    $nilai_b = isset($_POST['nilai_b']) ? (int)$_POST['nilai_b'] : 0;
    $grade = isset($_POST['grade']) ? trim($_POST['grade']) : '';
    $keterangan = isset($_POST['keterangan']) ? trim($_POST['keterangan']) : '';

    if ($nilai_a < 0 || $nilai_a > 100 || $nilai_b < 0 || $nilai_b > 100) {
        predikat_alert('warning', 'Rentang Tidak Valid', 'Nilai Dari dan Nilai Sampai harus di antara 0 sampai 100.', $self_url);
    }
    if ($nilai_a > $nilai_b) {
        predikat_alert('warning', 'Rentang Tidak Valid', 'Nilai Dari tidak boleh lebih besar dari Nilai Sampai.', $self_url);
    }
    if ($keterangan === '') {
        predikat_alert('warning', 'Keterangan Wajib Diisi', 'Silakan isi keterangan predikat (misal: Sangat Baik, Baik, Lumayan, Kurang).', $self_url);
    }
    if ($grade === '') $grade = '-';
    if (strlen($grade) > 5) $grade = substr($grade, 0, 5);

    $grade_esc = mysql_real_escape_string($grade);
    $ket_esc = mysql_real_escape_string($keterangan);

    // Cek bentrok dengan range umum yang sudah ada -> TOLAK jika sama/tumpang tindih
    $q_ov = mysql_query("SELECT nilai_a, nilai_b, keterangan FROM rb_predikat
                         WHERE kode_kelas = '0'
                           AND NOT ($nilai_b < nilai_a OR $nilai_a > nilai_b)
                         LIMIT 1");
    if ($q_ov && mysql_num_rows($q_ov) > 0) {
        $ov_info = mysql_fetch_assoc($q_ov);
        predikat_alert(
            'warning',
            'Rentang Bentrok (Ditolak)',
            "Rentang nilai $nilai_a-$nilai_b bertumpuk dengan rentang {$ov_info['nilai_a']}-{$ov_info['nilai_b']} ({$ov_info['keterangan']}). Data tidak disimpan!",
            $self_url
        );
    }

    mysql_query("INSERT INTO rb_predikat (kode_kelas, nilai_a, nilai_b, grade, keterangan)
                 VALUES ('0', '$nilai_a', '$nilai_b', '$grade_esc', '$ket_esc')");

    predikat_alert('success', 'Berhasil Ditambahkan', "Rentang nilai $nilai_a-$nilai_b ($keterangan) berhasil ditambahkan.", $self_url);
}

// ==========================================
// PROSES UPDATE SEMUA (DINAMIS / INLINE)
// ==========================================
if (isset($_POST['update_semua']) && $can_edit) {
    $ids = isset($_POST['id_predikat']) && is_array($_POST['id_predikat']) ? $_POST['id_predikat'] : array();
    $to_update = array();

    foreach ($ids as $raw_id) {
        $id_p = (int)$raw_id;
        $na = isset($_POST['nilai_a'][$id_p]) ? (int)$_POST['nilai_a'][$id_p] : 0;
        $nb = isset($_POST['nilai_b'][$id_p]) ? (int)$_POST['nilai_b'][$id_p] : 0;
        $gr = isset($_POST['grade'][$id_p]) ? trim($_POST['grade'][$id_p]) : '-';
        $kt = isset($_POST['keterangan'][$id_p]) ? trim($_POST['keterangan'][$id_p]) : '';

        if ($na < 0 || $na > 100 || $nb < 0 || $nb > 100 || $na > $nb) {
            predikat_alert('warning', 'Perubahan Ditolak', "Rentang nilai $na-$nb tidak valid. Pastikan 0 <= Dari <= Sampai <= 100.", $self_url);
        }
        if ($kt === '') {
            predikat_alert('warning', 'Perubahan Ditolak', "Keterangan untuk rentang $na-$nb tidak boleh kosong.", $self_url);
        }
        if ($gr === '') $gr = '-';
        if (strlen($gr) > 5) $gr = substr($gr, 0, 5);

        $to_update[] = array(
            'id' => $id_p,
            'na' => $na,
            'nb' => $nb,
            'gr' => $gr,
            'kt' => $kt
        );
    }

    // Validasi agar tidak ada rentang yang sama atau tumpang tindih
    for ($i = 0; $i < count($to_update); $i++) {
        for ($j = $i + 1; $j < count($to_update); $j++) {
            $r1 = $to_update[$i];
            $r2 = $to_update[$j];
            if (!($r1['nb'] < $r2['na'] || $r1['na'] > $r2['nb'])) {
                predikat_alert(
                    'warning',
                    'Rentang Bentrok (Ditolak)',
                    "Rentang nilai {$r1['na']}-{$r1['nb']} ({$r1['kt']}) bertumpuk dengan {$r2['na']}-{$r2['nb']} ({$r2['kt']}). Perubahan tidak disimpan!",
                    $self_url
                );
            }
        }
    }

    $updated_count = 0;
    foreach ($to_update as $u) {
        $gr_esc = mysql_real_escape_string($u['gr']);
        $kt_esc = mysql_real_escape_string($u['kt']);
        $ok = mysql_query("UPDATE rb_predikat
                           SET nilai_a = '{$u['na']}',
                               nilai_b = '{$u['nb']}',
                               grade = '$gr_esc',
                               keterangan = '$kt_esc'
                           WHERE id_predikat = '{$u['id']}' AND kode_kelas = '0'");
        if ($ok) $updated_count++;
    }

    predikat_alert('success', 'Berhasil Diperbarui', "Semua perubahan ($updated_count rentang predikat) berhasil disimpan.", $self_url);
}

// Ambil seluruh rentang predikat (berlaku untuk semua kelas)
$tampil = mysql_query("SELECT * FROM rb_predikat
                       WHERE kode_kelas = '0'
                       ORDER BY nilai_a DESC, nilai_b DESC, id_predikat ASC");

$rows = array();
if ($tampil) {
    while ($r = mysql_fetch_assoc($tampil)) {
        $rows[] = $r;
    }
}

// Deteksi overlap antar rentang
$overlap_ids = array();
for ($i = 0; $i < count($rows); $i++) {
    for ($j = $i + 1; $j < count($rows); $j++) {
        $a1 = (int)$rows[$i]['nilai_a']; $b1 = (int)$rows[$i]['nilai_b'];
        $a2 = (int)$rows[$j]['nilai_a']; $b2 = (int)$rows[$j]['nilai_b'];
        if (!($b1 < $a2 || $a1 > $b2)) {
            $overlap_ids[(int)$rows[$i]['id_predikat']] = true;
            $overlap_ids[(int)$rows[$j]['id_predikat']] = true;
        }
    }
}

$sim_rows = array();
foreach ($rows as $sr) {
    $sim_rows[] = array(
        'min' => (int)$sr['nilai_a'],
        'max' => (int)$sr['nilai_b'],
        'grade' => (string)$sr['grade'],
        'ket' => (string)$sr['keterangan']
    );
}
?>

<style>
.predikat-sim-box {
    background: #f0f7ff;
    border: 1px solid #bfdbfe;
    border-radius: 6px;
    padding: 12px 15px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 15px;
}
.predikat-overlap-row {
    background-color: #fff5f5 !important;
}
.predikat-num-input {
    width: 72px;
    text-align: center;
    display: inline-block;
}
.predikat-grade-input {
    width: 68px;
    text-align: center;
    font-weight: bold;
    display: inline-block;
}
@media (max-width: 767px) {
    .predikat-sim-box {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>

<!-- BOX 1: Tambah Rentang Predikat Nilai Baru -->
<?php if ($can_edit): ?>
<div class="col-xs-12">
    <div class="box box-success" style="border-radius:8px;">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-plus-circle text-success"></i> Tambah Rentang Predikat Nilai</h3>
        </div>
        <form method="POST" action="<?php echo $self_url; ?>">
            <div class="box-body">
                <div class="row">
                    <div class="col-md-2 col-xs-6">
                        <div class="form-group">
                            <label>Nilai Dari <span class="text-danger">*</span></label>
                            <input type="number" name="nilai_a" class="form-control" min="0" max="100" placeholder="Misal: 10" required>
                        </div>
                    </div>
                    <div class="col-md-2 col-xs-6">
                        <div class="form-group">
                            <label>Nilai Sampai <span class="text-danger">*</span></label>
                            <input type="number" name="nilai_b" class="form-control" min="0" max="100" placeholder="Misal: 20" required>
                        </div>
                    </div>
                    <div class="col-md-2 col-xs-4">
                        <div class="form-group">
                            <label>Grade</label>
                            <input type="text" name="grade" class="form-control" maxlength="5" placeholder="A / B / C">
                        </div>
                    </div>
                    <div class="col-md-6 col-xs-8">
                        <div class="form-group">
                            <label>Keterangan / Predikat <span class="text-danger">*</span></label>
                            <input type="text" name="keterangan" class="form-control" placeholder="Misal: Ga Bagus / Lumayan / Baik" required>
                        </div>
                    </div>
                </div>
            </div>
            <div class="box-footer">
                <button type="submit" name="tambah_predikat" class="btn btn-success btn-sm">
                    <i class="fa fa-plus"></i> Tambahkan Rentang
                </button>
                <small class="text-muted" style="margin-left:8px;">
                    Berlaku untuk <b>semua kelas</b>. Contoh: <b>0–20</b> → <i>Ga Bagus</i>, <b>21–40</b> → <i>Lumayan</i>, <b>41–75</b> → <i>Cukup</i>, <b>76–100</b> → <i>Bagus</i>.
                </small>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- BOX 2: Daftar & Edit Dinamis Predikat Nilai -->
<div class="col-xs-12">
    <div class="box box-primary" style="border-radius:8px;">
        <div class="box-header with-border">
            <h3 class="box-title">
                <i class="fa fa-sliders text-primary"></i> Data Predikat / Rentang Nilai (<?php echo count($rows); ?> Rentang)
            </h3>
        </div>

        <div class="box-body">
            <!-- Simulasi Cek Nilai -->
            <div class="predikat-sim-box">
                <div>
                    <b><i class="fa fa-calculator text-primary"></i> Tes / Simulasi Nilai:</b>
                    <span class="text-muted" style="font-size:12.5px;"> Coba masukkan angka 0–100 untuk melihat hasil predikatnya.</span>
                </div>
                <div class="form-inline">
                    <input type="number" id="sim-nilai-input" class="form-control input-sm" min="0" max="100" placeholder="Misal: 75" style="width:95px; text-align:center; margin-right:8px;">
                    <span id="sim-nilai-hasil" class="label label-default" style="font-size:12.5px; padding:6px 10px;">Masukkan nilai</span>
                </div>
            </div>

            <?php if (count($overlap_ids) > 0): ?>
                <div class="alert alert-warning" style="border-radius:6px;">
                    <i class="fa fa-exclamation-triangle"></i>
                    <b>Perhatian:</b> Ditemukan rentang nilai yang bertumpuk/overlap (ditandai warna merah muda). Sebaiknya sesuaikan angkanya agar tidak bentrok (contoh: <code>0–60</code>, <code>61–75</code>, <code>76–85</code>, <code>86–100</code>).
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo $self_url; ?>">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead style="background-color:#f1f3f5;">
                            <tr>
                                <th style="width:45px; text-align:center;">No</th>
                                <th style="width:110px; text-align:center;">Nilai Dari</th>
                                <th style="width:110px; text-align:center;">Nilai Sampai</th>
                                <th style="width:100px; text-align:center;">Grade</th>
                                <th>Keterangan / Predikat</th>
                                <th style="width:130px; text-align:center;">Pratinjau</th>
                                <?php if ($can_edit): ?>
                                    <th style="width:70px; text-align:center;">Hapus</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($rows) == 0): ?>
                                <tr>
                                    <td colspan="<?php echo $can_edit ? 7 : 6; ?>" style="text-align:center; color:#888; padding:20px;">
                                        Belum ada data rentang predikat nilai. Tambahkan di form atas.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($rows as $idx => $r):
                                    $id_p = (int)$r['id_predikat'];
                                    $is_ov = isset($overlap_ids[$id_p]);
                                ?>
                                    <tr class="<?php echo $is_ov ? 'predikat-overlap-row' : ''; ?>">
                                        <td style="text-align:center; vertical-align:middle;">
                                            <?php echo ($idx + 1); ?>
                                            <input type="hidden" name="id_predikat[]" value="<?php echo $id_p; ?>">
                                        </td>
                                        <td style="text-align:center; vertical-align:middle;">
                                            <?php if ($can_edit): ?>
                                                <input type="number" name="nilai_a[<?php echo $id_p; ?>]" class="form-control input-sm predikat-num-input" min="0" max="100" value="<?php echo (int)$r['nilai_a']; ?>" required>
                                            <?php else: ?>
                                                <b><?php echo (int)$r['nilai_a']; ?></b>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:center; vertical-align:middle;">
                                            <?php if ($can_edit): ?>
                                                <input type="number" name="nilai_b[<?php echo $id_p; ?>]" class="form-control input-sm predikat-num-input" min="0" max="100" value="<?php echo (int)$r['nilai_b']; ?>" required>
                                            <?php else: ?>
                                                <b><?php echo (int)$r['nilai_b']; ?></b>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:center; vertical-align:middle;">
                                            <?php if ($can_edit): ?>
                                                <input type="text" name="grade[<?php echo $id_p; ?>]" class="form-control input-sm predikat-grade-input" maxlength="5" value="<?php echo htmlspecialchars($r['grade'], ENT_QUOTES); ?>">
                                            <?php else: ?>
                                                <span class="label label-info"><?php echo htmlspecialchars($r['grade']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="vertical-align:middle;">
                                            <?php if ($can_edit): ?>
                                                <input type="text" name="keterangan[<?php echo $id_p; ?>]" class="form-control input-sm" value="<?php echo htmlspecialchars($r['keterangan'], ENT_QUOTES); ?>" required>
                                            <?php else: ?>
                                                <?php echo htmlspecialchars($r['keterangan']); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:center; vertical-align:middle; white-space:nowrap;">
                                            <span class="label <?php echo $is_ov ? 'label-danger' : 'label-info'; ?>">
                                                <?php echo (int)$r['nilai_a'] . '–' . (int)$r['nilai_b']; ?>
                                            </span>
                                            <?php if ($is_ov): ?>
                                                <br><small class="text-danger"><b>Bentrok!</b></small>
                                            <?php endif; ?>
                                        </td>
                                        <?php if ($can_edit): ?>
                                            <td style="text-align:center; vertical-align:middle;">
                                                <a href="<?php echo $self_url . '&hapus=' . $id_p; ?>"
                                                   class="btn btn-danger btn-xs"
                                                   title="Hapus Rentang"
                                                   onclick="return confirm('Yakin ingin menghapus rentang predikat <?php echo (int)$r['nilai_a'] . '-' . (int)$r['nilai_b']; ?>?');">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($can_edit && count($rows) > 0): ?>
                    <div style="margin-top:10px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                        <small class="text-muted">
                            <i class="fa fa-info-circle"></i> Anda dapat langsung mengubah angka rentang, grade, atau keterangan di tabel lalu klik <b>Update Semua</b>.
                        </small>
                        <button type="submit" name="update_semua" class="btn btn-primary btn-sm">
                            <i class="fa fa-save"></i> Update Semua
                        </button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<script>
(function() {
    var ranges = <?php echo json_encode($sim_rows); ?>;
    var inputEl = document.getElementById('sim-nilai-input');
    var resultEl = document.getElementById('sim-nilai-hasil');
    if (!inputEl || !resultEl) return;

    function checkNilai() {
        var raw = inputEl.value.trim();
        if (raw === '') {
            resultEl.className = 'label label-default';
            resultEl.textContent = 'Masukkan nilai';
            return;
        }
        var n = parseFloat(raw);
        if (isNaN(n) || n < 0 || n > 100) {
            resultEl.className = 'label label-warning';
            resultEl.textContent = 'Nilai harus 0–100';
            return;
        }
        var matched = null;
        for (var i = 0; i < ranges.length; i++) {
            if (n >= ranges[i].min && n <= ranges[i].max) {
                matched = ranges[i];
                break;
            }
        }
        if (matched) {
            resultEl.className = 'label label-success';
            resultEl.textContent = (matched.grade && matched.grade !== '-' ? matched.grade + ' — ' : '') + matched.ket + ' (' + matched.min + '–' + matched.max + ')';
        } else {
            resultEl.className = 'label label-danger';
            resultEl.textContent = 'Belum ada rentang untuk nilai ' + n;
        }
    }

    inputEl.addEventListener('input', checkNilai);
    inputEl.addEventListener('change', checkNilai);
})();
</script>
