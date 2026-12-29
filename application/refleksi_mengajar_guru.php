<?php
// =====================================================================
// REFLEKSI GURU SETELAH PEMBELAJARAN
// Guru dapat mengisi, melihat riwayat, mengedit & menghapus refleksinya.
// Kurikulum / Admin / Kepsek / Penjamin Mutu dapat memantau seluruh riwayat.
// =====================================================================

$sess_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$sess_id    = isset($_SESSION['id']) ? trim((string)$_SESSION['id']) : '';

$is_supervisor = (
  !empty($_SESSION['is_kurikulum']) ||
  !empty($_SESSION['is_penjamin_mutu']) ||
  $sess_level === 'superuser' ||
  $sess_level === 'admin' ||
  $sess_level === 'kepala'
);
$is_guru = ($sess_level === 'guru');

if (!$is_supervisor && !$is_guru) {
  show_sweetalert_error('Akses Ditolak', 'Anda tidak memiliki akses ke halaman Refleksi Guru.');
  exit;
}

// Tahun akademik default (terbaru)
$q_thn_all = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
$tahun_list = array();
$tahun_default = '';
if ($q_thn_all) {
  while ($t = mysql_fetch_assoc($q_thn_all)) {
    if ($tahun_default === '') $tahun_default = $t['id_tahun_akademik'];
    $tahun_list[] = $t;
  }
}

$act_rm = isset($_GET['act']) ? $_GET['act'] : '';

$kondisi_opsi = array('Sangat Baik', 'Baik', 'Cukup', 'Kurang', 'Perlu Perhatian');
function rm_badge_kondisi($kondisi) {
  $k = trim((string)$kondisi);
  if ($k === 'Sangat Baik') return "<span class='label label-primary'><i class='fa fa-star'></i> Sangat Baik</span>";
  if ($k === 'Baik') return "<span class='label label-success'><i class='fa fa-thumbs-up'></i> Baik</span>";
  if ($k === 'Cukup') return "<span class='label label-info'><i class='fa fa-minus-circle'></i> Cukup</span>";
  if ($k === 'Kurang') return "<span class='label label-warning'><i class='fa fa-exclamation-triangle'></i> Kurang</span>";
  if ($k === 'Perlu Perhatian') return "<span class='label label-danger'><i class='fa fa-warning'></i> Perlu Perhatian</span>";
  return "<span class='label label-default'>" . htmlspecialchars($k) . "</span>";
}

function rm_format_materi($raw) {
  $items = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$raw)), 'strlen');
  return implode(', ', $items);
}

// =====================================================================
// PROSES SIMPAN / UPDATE REFLEKSI
// =====================================================================
if (isset($_POST['simpan_refleksi_guru'])) {
  $id_refleksi_post = isset($_POST['id_refleksi']) ? (int)$_POST['id_refleksi'] : 0;
  $id_journal_post  = isset($_POST['id_journal']) ? (int)$_POST['id_journal'] : 0;
  $kondisi_post     = isset($_POST['kondisi_pembelajaran']) ? trim($_POST['kondisi_pembelajaran']) : 'Baik';
  $evaluasi_post    = isset($_POST['evaluasi_proses']) ? trim($_POST['evaluasi_proses']) : '';
  $kendala_post     = isset($_POST['kendala']) ? trim($_POST['kendala']) : '';
  $perbaikan_post   = isset($_POST['perbaikan']) ? trim($_POST['perbaikan']) : '';
  $return_url_post  = isset($_POST['return_url']) ? trim($_POST['return_url']) : '';

  $redirect_list = 'index.php?view=refleksimengajar';
  if ($return_url_post !== '' && strpos($return_url_post, 'index.php?') === 0) {
    $redirect_list = $return_url_post;
  }

  if (!in_array($kondisi_post, $kondisi_opsi)) {
    $kondisi_post = 'Baik';
  }
  if ($evaluasi_post === '') {
    show_sweetalert_warning('Wajib Diisi', 'Evaluasi proses pembelajaran wajib diisi.', '');
    exit;
  }

  $kondisi_esc  = mysql_real_escape_string($kondisi_post);
  $evaluasi_esc = mysql_real_escape_string($evaluasi_post);
  $kendala_esc  = mysql_real_escape_string($kendala_post);
  $perbaikan_esc = mysql_real_escape_string($perbaikan_post);

  if ($id_refleksi_post > 0) {
    $q_ex = mysql_query("SELECT * FROM rb_refleksi_mengajar_guru WHERE id_refleksi='$id_refleksi_post' LIMIT 1");
    $ex = $q_ex ? mysql_fetch_assoc($q_ex) : null;
    if (!$ex) {
      show_sweetalert_error('Gagal', 'Data refleksi tidak ditemukan.');
      exit;
    }
    if ($ex['nip'] !== $sess_id && !($sess_level === 'superuser' || $sess_level === 'admin')) {
      show_sweetalert_error('Akses Ditolak', 'Anda hanya dapat mengubah refleksi milik sendiri.');
      exit;
    }
    $upd = mysql_query("UPDATE rb_refleksi_mengajar_guru
                        SET kondisi_pembelajaran='$kondisi_esc',
                            evaluasi_proses='$evaluasi_esc',
                            kendala='$kendala_esc',
                            perbaikan='$perbaikan_esc',
                            updated_at=NOW()
                        WHERE id_refleksi='$id_refleksi_post'");
    if ($upd) {
      show_sweetalert_success('Berhasil!', 'Refleksi pembelajaran berhasil diperbarui.', $redirect_list);
    } else {
      show_sweetalert_error('Gagal', 'Gagal memperbarui refleksi: ' . mysql_error());
    }
    exit;
  }

  // Insert baru berdasarkan id_journal
  if ($id_journal_post <= 0) {
    show_sweetalert_warning('Pilih Pertemuan', 'Silakan pilih pertemuan / agenda mengajar terlebih dahulu.', '');
    exit;
  }

  $q_j = mysql_query("SELECT jl.id_journal, jl.kodejdwl, jl.tanggal, jl.users, jl.pengganti, jl.status_pelaksanaan,
                             jp.id_tahun_akademik, jp.nip AS nip_jadwal
                      FROM rb_journal_list jl
                      JOIN rb_jadwal_pelajaran jp ON jl.kodejdwl = jp.kodejdwl
                      WHERE jl.id_journal='$id_journal_post' LIMIT 1");
  $row_j = $q_j ? mysql_fetch_assoc($q_j) : null;
  if (!$row_j) {
    show_sweetalert_error('Gagal', 'Agenda mengajar tidak ditemukan.');
    exit;
  }
  if ($row_j['status_pelaksanaan'] === 'tidak_terlaksana') {
    show_sweetalert_warning('Tidak Dapat Diisi', 'Pertemuan ini berstatus Tidak Terlaksana sehingga tidak dapat diisi refleksi mengajar.', $redirect_list);
    exit;
  }

  // Cek kepemilikan guru
  $nip_pemilik = !empty($row_j['pengganti']) ? trim($row_j['pengganti']) : trim($row_j['users']);
  if ($nip_pemilik === '') $nip_pemilik = trim($row_j['nip_jadwal']);
  if ($is_guru && !$is_supervisor && $nip_pemilik !== $sess_id && trim($row_j['nip_jadwal']) !== $sess_id && trim($row_j['users']) !== $sess_id) {
    show_sweetalert_error('Akses Ditolak', 'Anda hanya dapat mengisi refleksi untuk pertemuan Anda sendiri.');
    exit;
  }

  $nip_simpan = ($sess_level === 'guru') ? $sess_id : $nip_pemilik;
  $nip_esc    = mysql_real_escape_string($nip_simpan);
  $jdwl_int   = (int)$row_j['kodejdwl'];
  $thn_esc    = mysql_real_escape_string($row_j['id_tahun_akademik']);
  $tgl_esc    = mysql_real_escape_string($row_j['tanggal']);

  // Cek jika refleksi untuk id_journal ini sudah ada -> update agar aman dari duplikasi
  $q_cek = mysql_query("SELECT id_refleksi FROM rb_refleksi_mengajar_guru WHERE id_journal='$id_journal_post' LIMIT 1");
  if ($q_cek && mysql_num_rows($q_cek) > 0) {
    $c_row = mysql_fetch_assoc($q_cek);
    $cid = (int)$c_row['id_refleksi'];
    $upd = mysql_query("UPDATE rb_refleksi_mengajar_guru
                        SET kondisi_pembelajaran='$kondisi_esc',
                            evaluasi_proses='$evaluasi_esc',
                            kendala='$kendala_esc',
                            perbaikan='$perbaikan_esc',
                            updated_at=NOW()
                        WHERE id_refleksi='$cid'");
    if ($upd) {
      show_sweetalert_success('Berhasil!', 'Refleksi pembelajaran berhasil diperbarui.', $redirect_list);
    } else {
      show_sweetalert_error('Gagal', 'Gagal memperbarui refleksi: ' . mysql_error());
    }
    exit;
  }

  $ins = mysql_query("INSERT INTO rb_refleksi_mengajar_guru
                      (id_journal, kodejdwl, id_tahun_akademik, nip, tanggal, kondisi_pembelajaran, evaluasi_proses, kendala, perbaikan, created_at, updated_at)
                      VALUES
                      ('$id_journal_post', '$jdwl_int', '$thn_esc', '$nip_esc', '$tgl_esc', '$kondisi_esc', '$evaluasi_esc', '$kendala_esc', '$perbaikan_esc', NOW(), NOW())");
  if ($ins) {
    show_sweetalert_success('Tersimpan!', 'Refleksi pembelajaran berhasil disimpan dan masuk ke riwayat refleksi.', $redirect_list);
  } else {
    show_sweetalert_error('Gagal', 'Gagal menyimpan refleksi: ' . mysql_error());
  }
  exit;
}

// =====================================================================
// PROSES HAPUS REFLEKSI
// =====================================================================
if (isset($_POST['hapus_refleksi_guru'])) {
  $id_del = isset($_POST['id_refleksi_hapus']) ? (int)$_POST['id_refleksi_hapus'] : 0;
  if ($id_del > 0) {
    $q_d = mysql_query("SELECT nip FROM rb_refleksi_mengajar_guru WHERE id_refleksi='$id_del' LIMIT 1");
    $rd = $q_d ? mysql_fetch_assoc($q_d) : null;
    if ($rd && ($rd['nip'] === $sess_id || $sess_level === 'superuser' || $sess_level === 'admin')) {
      mysql_query("DELETE FROM rb_refleksi_mengajar_guru WHERE id_refleksi='$id_del'");
      show_sweetalert_success('Dihapus', 'Riwayat refleksi berhasil dihapus.', 'index.php?view=refleksimengajar');
      exit;
    }
  }
  show_sweetalert_error('Akses Ditolak', 'Anda tidak memiliki izin menghapus refleksi ini.');
  exit;
}

// =====================================================================
// HALAMAN FORM ISI / EDIT REFLEKSI
// =====================================================================
if ($act_rm === 'isi' || $act_rm === 'edit') {
  $id_ref_edit = isset($_GET['id_refleksi']) ? (int)$_GET['id_refleksi'] : 0;
  $id_j_get    = isset($_GET['id_journal']) ? (int)$_GET['id_journal'] : 0;
  $jdwl_get    = isset($_GET['jdwl']) ? (int)$_GET['jdwl'] : 0;
  $thn_get     = isset($_GET['tahun']) ? trim($_GET['tahun']) : $tahun_default;

  $data_ref = null;
  $info_j   = null;

  if ($id_ref_edit > 0) {
    $qr = mysql_query("SELECT r.*, jl.hari, jl.jam_ke, jl.sampai_jam_ke, jl.tujuan_pembelajaran, jl.materi,
                              mp.namamatapelajaran, k.nama_kelas, g.nama_guru
                       FROM rb_refleksi_mengajar_guru r
                       LEFT JOIN rb_journal_list jl ON r.id_journal = jl.id_journal
                       LEFT JOIN rb_jadwal_pelajaran jp ON r.kodejdwl = jp.kodejdwl
                       LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                       LEFT JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
                       LEFT JOIN rb_guru g ON r.nip = g.nip
                       WHERE r.id_refleksi = '$id_ref_edit' LIMIT 1");
    $data_ref = $qr ? mysql_fetch_assoc($qr) : null;
    if (!$data_ref) {
      show_sweetalert_error('Tidak Ditemukan', 'Data refleksi tidak ditemukan.');
      exit;
    }
    if ($data_ref['nip'] !== $sess_id && !($sess_level === 'superuser' || $sess_level === 'admin')) {
      show_sweetalert_error('Akses Ditolak', 'Anda hanya dapat mengedit refleksi milik sendiri.');
      exit;
    }
    $id_j_get = (int)$data_ref['id_journal'];
    $info_j = $data_ref;
  } elseif ($id_j_get > 0) {
    // Cek apakah sudah pernah diisi refleksi
    $qc = mysql_query("SELECT * FROM rb_refleksi_mengajar_guru WHERE id_journal='$id_j_get' LIMIT 1");
    if ($qc && mysql_num_rows($qc) > 0) {
      $data_ref = mysql_fetch_assoc($qc);
      $id_ref_edit = (int)$data_ref['id_refleksi'];
    }
    $qj = mysql_query("SELECT jl.id_journal, jl.kodejdwl, jl.hari, jl.tanggal, jl.jam_ke, jl.sampai_jam_ke,
                              jl.tujuan_pembelajaran, jl.materi, jl.status_pelaksanaan,
                              jp.id_tahun_akademik, mp.namamatapelajaran, k.nama_kelas,
                              g.nama_guru
                       FROM rb_journal_list jl
                       JOIN rb_jadwal_pelajaran jp ON jl.kodejdwl = jp.kodejdwl
                       JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                       JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
                       LEFT JOIN rb_guru g ON IFNULL(jl.pengganti, jl.users) = g.nip
                       WHERE jl.id_journal='$id_j_get' LIMIT 1");
    $info_j = $qj ? mysql_fetch_assoc($qj) : null;
    if (!$info_j) {
      show_sweetalert_error('Tidak Ditemukan', 'Data agenda mengajar tidak ditemukan.');
      exit;
    }
    if ($info_j['status_pelaksanaan'] === 'tidak_terlaksana') {
      show_sweetalert_warning('Tidak Dapat Diisi', 'Pertemuan ini berstatus Tidak Terlaksana sehingga tidak dapat diisi refleksi mengajar.', 'index.php?view=refleksimengajar');
      exit;
    }
  }

  // Tentukan URL kembali
  $return_url = 'index.php?view=refleksimengajar';
  if (!empty($_GET['from']) && $_GET['from'] === 'journal' && $info_j) {
    $return_url = 'index.php?view=journalguru&act=lihat&id=' . (int)$info_j['kodejdwl'] . '&tahun=' . urlencode(!empty($info_j['id_tahun_akademik']) ? $info_j['id_tahun_akademik'] : $thn_get);
  }

  // Dropdown pilihan agenda mengajar bila guru klik "Tambah Refleksi" langsung dari menu
  $pilihan_agenda = array();
  if (!$info_j) {
    $nip_esc = mysql_real_escape_string($sess_id);
    $thn_esc = mysql_real_escape_string($thn_get);
    $where_owner = $is_supervisor && $sess_level !== 'guru' ? "1=1" : "(jl.users='$nip_esc' OR jl.pengganti='$nip_esc' OR jp.nip='$nip_esc')";
    $where_jdwl = ($jdwl_get > 0) ? " AND jl.kodejdwl='$jdwl_get'" : "";
    $q_ag = mysql_query("SELECT jl.id_journal, jl.kodejdwl, jl.tanggal, jl.hari, jl.jam_ke, jl.materi,
                                mp.namamatapelajaran, k.nama_kelas, rm.id_refleksi AS sudah_ref
                         FROM rb_journal_list jl
                         JOIN rb_jadwal_pelajaran jp ON jl.kodejdwl = jp.kodejdwl
                         JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                         JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
                         LEFT JOIN rb_refleksi_mengajar_guru rm ON jl.id_journal = rm.id_journal
                         WHERE $where_owner
                           $where_jdwl
                           AND (jl.status_pelaksanaan IS NULL OR jl.status_pelaksanaan != 'tidak_terlaksana')
                           AND jp.id_tahun_akademik = '$thn_esc'
                         ORDER BY jl.tanggal DESC, jl.id_journal DESC
                         LIMIT 120");
    if ($q_ag) {
      while ($ag = mysql_fetch_assoc($q_ag)) {
        $pilihan_agenda[] = $ag;
      }
    }
  }

  $val_kondisi  = $data_ref ? $data_ref['kondisi_pembelajaran'] : 'Baik';
  $val_evaluasi = $data_ref ? $data_ref['evaluasi_proses'] : '';
  $val_kendala  = $data_ref ? $data_ref['kendala'] : '';
  $val_perbaikan = $data_ref ? $data_ref['perbaikan'] : '';
  ?>
  <div class="col-md-12">
    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title">
          <i class="fa fa-book"></i>
          <?php echo ($id_ref_edit > 0) ? 'Edit Refleksi Pembelajaran' : 'Isi Refleksi Guru Setelah Pembelajaran'; ?>
        </h3>
        <a href="<?php echo htmlspecialchars($return_url); ?>" class="btn btn-default btn-sm pull-right">
          <i class="fa fa-arrow-left"></i> Kembali
        </a>
      </div>
      <form method="POST" action="index.php?view=refleksimengajar" id="formRefleksiGuru">
        <div class="box-body">
          <input type="hidden" name="id_refleksi" value="<?php echo $id_ref_edit; ?>">
          <input type="hidden" name="return_url" value="<?php echo htmlspecialchars($return_url); ?>">

          <?php if ($info_j): ?>
            <input type="hidden" name="id_journal" value="<?php echo (int)$info_j['id_journal']; ?>">
            <div style="background:#f4f8fb; border:1px solid #d6e4ee; border-radius:6px; padding:12px 15px; margin-bottom:16px; font-size:13.5px;">
              <div class="row">
                <div class="col-sm-6">
                  <div><b>Mata Pelajaran:</b> <?php echo htmlspecialchars($info_j['namamatapelajaran']); ?></div>
                  <div><b>Kelas:</b> <?php echo htmlspecialchars($info_j['nama_kelas']); ?></div>
                  <?php if (!empty($info_j['nama_guru'])): ?>
                    <div><b>Guru:</b> <?php echo htmlspecialchars($info_j['nama_guru']); ?></div>
                  <?php endif; ?>
                </div>
                <div class="col-sm-6">
                  <div><b>Hari / Tanggal:</b> <?php echo htmlspecialchars($info_j['hari'] . ', ' . tgl_indo($info_j['tanggal'])); ?></div>
                  <div><b>Jam ke-:</b> <?php echo htmlspecialchars($info_j['jam_ke'] . (!empty($info_j['sampai_jam_ke']) ? ' - ' . $info_j['sampai_jam_ke'] : '')); ?></div>
                </div>
              </div>
              <div style="margin-top:6px; padding-top:6px; border-top:1px dashed #c8d8e6;">
                <div><b>Tujuan Pembelajaran:</b> <?php echo htmlspecialchars((string)$info_j['tujuan_pembelajaran']); ?></div>
                <div><b>Materi:</b> <?php echo htmlspecialchars(rm_format_materi($info_j['materi'])); ?></div>
              </div>
            </div>
          <?php else: ?>
            <div class="form-group">
              <label for="id_journal_select">Pilih Pertemuan / Agenda Mengajar <span style="color:red;">*</span></label>
              <select name="id_journal" id="id_journal_select" class="form-control" required>
                <option value="">-- Pilih Pertemuan yang Sudah Dilaksanakan --</option>
                <?php foreach ($pilihan_agenda as $ag):
                  $mat_short = rm_format_materi($ag['materi']);
                  if (strlen($mat_short) > 65) $mat_short = substr($mat_short, 0, 65) . '...';
                  $sudah_lbl = !empty($ag['sudah_ref']) ? ' [Sudah Refleksi]' : '';
                ?>
                  <option value="<?php echo (int)$ag['id_journal']; ?>">
                    <?php echo htmlspecialchars(tgl_indo($ag['tanggal']) . ' | ' . $ag['nama_kelas'] . ' - ' . $ag['namamatapelajaran'] . ' | Jam ' . $ag['jam_ke'] . ' | ' . $mat_short . $sudah_lbl); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?php if (count($pilihan_agenda) == 0): ?>
                <p class="help-block text-warning"><i class="fa fa-info-circle"></i> Belum ada agenda mengajar yang ditemukan pada semester ini.</p>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <div class="form-group">
            <label for="kondisi_pembelajaran">Kondisi Pembelajaran <span style="color:red;">*</span></label>
            <select name="kondisi_pembelajaran" id="kondisi_pembelajaran" class="form-control" style="max-width:280px;" required>
              <?php foreach ($kondisi_opsi as $ko): ?>
                <option value="<?php echo htmlspecialchars($ko); ?>" <?php echo ($val_kondisi === $ko) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($ko); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <p class="help-block">Gambaran umum suasana kelas, keaktifan siswa, dan ketercapaian pembelajaran.</p>
          </div>

          <div class="form-group">
            <label for="evaluasi_proses">Evaluasi Proses Pembelajaran <span style="color:red;">*</span></label>
            <textarea name="evaluasi_proses" id="evaluasi_proses" class="form-control" rows="4" required
              placeholder="Tuliskan evaluasi pembelajaran hari ini, misalnya ketercapaian tujuan pembelajaran, respons dan pemahaman siswa..."><?php echo htmlspecialchars($val_evaluasi); ?></textarea>
          </div>

          <div class="form-group">
            <label for="kendala">Kendala yang Dihadapi <small class="text-muted">(opsional)</small></label>
            <textarea name="kendala" id="kendala" class="form-control" rows="3"
              placeholder="Contoh: Beberapa siswa belum memahami materi dasar, keterbatasan alat praktik, waktu kurang mencukupi..."><?php echo htmlspecialchars($val_kendala); ?></textarea>
          </div>

          <div class="form-group">
            <label for="perbaikan">Hal-hal yang Perlu Diperbaiki / Tindak Lanjut <small class="text-muted">(opsional)</small></label>
            <textarea name="perbaikan" id="perbaikan" class="form-control" rows="3"
              placeholder="Contoh: Tambahkan contoh soal kontekstual, gunakan media visual/video, ulangi ringkasan materi pada pertemuan berikutnya..."><?php echo htmlspecialchars($val_perbaikan); ?></textarea>
          </div>
        </div>
        <div class="box-footer">
          <button type="submit" name="simpan_refleksi_guru" class="btn btn-primary">
            <i class="fa fa-save"></i> <?php echo ($id_ref_edit > 0) ? 'Simpan Perubahan' : 'Simpan Refleksi'; ?>
          </button>
          <a href="<?php echo htmlspecialchars($return_url); ?>" class="btn btn-default">Batal</a>
        </div>
      </form>
    </div>
  </div>
  <?php
  return;
}

// =====================================================================
// HALAMAN RIWAYAT REFLEKSI GURU
// =====================================================================
$filter_tahun   = isset($_GET['tahun']) ? trim($_GET['tahun']) : $tahun_default;
$filter_bulan   = isset($_GET['bulan']) ? trim($_GET['bulan']) : '';
$filter_kondisi = isset($_GET['kondisi']) ? trim($_GET['kondisi']) : '';
$filter_guru    = ($is_supervisor && isset($_GET['guru'])) ? trim($_GET['guru']) : '';
$filter_kelas   = ($is_supervisor && isset($_GET['kelas'])) ? trim($_GET['kelas']) : '';

$where_parts = array('1=1');
if (!$is_supervisor) {
  $where_parts[] = "r.nip = '" . mysql_real_escape_string($sess_id) . "'";
} elseif ($filter_guru !== '') {
  $where_parts[] = "r.nip = '" . mysql_real_escape_string($filter_guru) . "'";
}
if ($filter_tahun !== '') {
  $where_parts[] = "r.id_tahun_akademik = '" . mysql_real_escape_string($filter_tahun) . "'";
}
if ($filter_bulan !== '' && is_numeric($filter_bulan)) {
  $where_parts[] = "MONTH(r.tanggal) = '" . (int)$filter_bulan . "'";
}
if ($filter_kondisi !== '' && in_array($filter_kondisi, $kondisi_opsi)) {
  $where_parts[] = "r.kondisi_pembelajaran = '" . mysql_real_escape_string($filter_kondisi) . "'";
}
if ($filter_kelas !== '') {
  $where_parts[] = "jp.kode_kelas = '" . mysql_real_escape_string($filter_kelas) . "'";
}
$where_sql = implode(' AND ', $where_parts);

$rows = array();
$cnt_total = 0; $cnt_baik = 0; $cnt_cukup = 0; $cnt_kurang = 0;
$q_list = mysql_query("SELECT r.*, g.nama_guru, mp.namamatapelajaran, k.nama_kelas,
                              jl.hari, jl.jam_ke, jl.sampai_jam_ke, jl.tujuan_pembelajaran, jl.materi
                       FROM rb_refleksi_mengajar_guru r
                       LEFT JOIN rb_guru g ON r.nip = g.nip
                       LEFT JOIN rb_journal_list jl ON r.id_journal = jl.id_journal
                       LEFT JOIN rb_jadwal_pelajaran jp ON r.kodejdwl = jp.kodejdwl
                       LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                       LEFT JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
                       WHERE $where_sql
                       ORDER BY r.tanggal DESC, r.id_refleksi DESC");
if ($q_list) {
  while ($row = mysql_fetch_assoc($q_list)) {
    $cnt_total++;
    if ($row['kondisi_pembelajaran'] === 'Sangat Baik' || $row['kondisi_pembelajaran'] === 'Baik') $cnt_baik++;
    elseif ($row['kondisi_pembelajaran'] === 'Cukup') $cnt_cukup++;
    else $cnt_kurang++;
    $rows[] = $row;
  }
}

$guru_opts = array();
$kelas_opts = array();
if ($is_supervisor) {
  $qg = mysql_query("SELECT nip, nama_guru FROM rb_guru ORDER BY nama_guru ASC");
  if ($qg) while ($gg = mysql_fetch_assoc($qg)) $guru_opts[] = $gg;
  $qk = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas ORDER BY nama_kelas ASC");
  if ($qk) while ($kk = mysql_fetch_assoc($qk)) $kelas_opts[] = $kk;
}

$bulan_indo = array('Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember');
?>

<style>
  @media (max-width: 767px) {
    .rm-table { border: 0 !important; background: transparent !important; }
    .rm-table thead { display: none; }
    .rm-table tbody { display: block; width: 100%; }
    .rm-table tr.rm-row {
      display: block;
      background: #fff !important;
      border: 1px solid #dce4ec;
      border-radius: 8px;
      padding: 10px 12px;
      margin-bottom: 10px;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }
    .rm-table tr.rm-row > td {
      display: block;
      width: 100% !important;
      border: 0 !important;
      padding: 3px 0 !important;
      text-align: left !important;
      white-space: normal !important;
    }
    .rm-table tr.rm-row > td.rm-no { display: none; }
    .rm-table tr.rm-row > td[data-label]::before {
      content: attr(data-label) ": ";
      font-weight: 600;
      font-size: 11px;
      color: #6b7b86;
      text-transform: uppercase;
    }
    .rm-table tr.rm-row > td.rm-kondisi { padding: 5px 0 !important; }
    .rm-table tr.rm-row > td.rm-aksi {
      display: flex;
      gap: 6px;
      margin-top: 6px;
      padding-top: 6px !important;
      border-top: 1px dashed #e2e8ee !important;
    }
    .rm-table tr.rm-row > td.rm-aksi .btn {
      flex: 1;
      padding: 6px 8px;
    }
  }
</style>

<div class="col-xs-12">
  <div class="box box-info">
    <div class="box-header with-border">
      <h3 class="box-title"><i class="fa fa-book"></i> Riwayat Refleksi Guru Setelah Pembelajaran</h3>
      <?php if ($is_guru): ?>
        <a href="index.php?view=refleksimengajar&act=isi&tahun=<?php echo urlencode($filter_tahun); ?>" class="btn btn-primary btn-sm pull-right">
          <i class="fa fa-plus"></i> Isi Refleksi Baru
        </a>
      <?php endif; ?>
    </div>
    <div class="box-body">
      <form method="GET" action="" class="form-inline" style="margin-bottom:14px; display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
        <input type="hidden" name="view" value="refleksimengajar">
        <select name="tahun" class="form-control input-sm" onchange="this.form.submit()">
          <option value="">- Semua Tahun -</option>
          <?php foreach ($tahun_list as $tl): ?>
            <option value="<?php echo htmlspecialchars($tl['id_tahun_akademik']); ?>" <?php echo ($filter_tahun == $tl['id_tahun_akademik']) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($tl['nama_tahun']); ?>
            </option>
          <?php endforeach; ?>
        </select>

        <select name="bulan" class="form-control input-sm" onchange="this.form.submit()">
          <option value="">- Semua Bulan -</option>
          <?php for ($bi = 1; $bi <= 12; $bi++): ?>
            <option value="<?php echo $bi; ?>" <?php echo ($filter_bulan == (string)$bi) ? 'selected' : ''; ?>>
              <?php echo $bulan_indo[$bi - 1]; ?>
            </option>
          <?php endfor; ?>
        </select>

        <select name="kondisi" class="form-control input-sm" onchange="this.form.submit()">
          <option value="">- Semua Kondisi -</option>
          <?php foreach ($kondisi_opsi as $ko): ?>
            <option value="<?php echo htmlspecialchars($ko); ?>" <?php echo ($filter_kondisi === $ko) ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars($ko); ?>
            </option>
          <?php endforeach; ?>
        </select>

        <?php if ($is_supervisor): ?>
          <select name="guru" class="form-control input-sm" onchange="this.form.submit()">
            <option value="">- Semua Guru -</option>
            <?php foreach ($guru_opts as $go): ?>
              <option value="<?php echo htmlspecialchars($go['nip']); ?>" <?php echo ($filter_guru === $go['nip']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($go['nama_guru']); ?>
              </option>
            <?php endforeach; ?>
          </select>

          <select name="kelas" class="form-control input-sm" onchange="this.form.submit()">
            <option value="">- Semua Kelas -</option>
            <?php foreach ($kelas_opts as $ko): ?>
              <option value="<?php echo htmlspecialchars($ko['kode_kelas']); ?>" <?php echo ($filter_kelas === $ko['kode_kelas']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($ko['nama_kelas']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
      </form>

      <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:14px;">
        <span class="label label-primary" style="font-size:12.5px; padding:6px 10px;">Total Refleksi: <?php echo $cnt_total; ?></span>
        <span class="label label-success" style="font-size:12.5px; padding:6px 10px;"><i class="fa fa-thumbs-up"></i> Sangat Baik / Baik: <?php echo $cnt_baik; ?></span>
        <span class="label label-info" style="font-size:12.5px; padding:6px 10px;">Cukup: <?php echo $cnt_cukup; ?></span>
        <span class="label label-danger" style="font-size:12.5px; padding:6px 10px;"><i class="fa fa-exclamation-triangle"></i> Kurang / Perlu Perhatian: <?php echo $cnt_kurang; ?></span>
      </div>

      <div class="table-responsive">
        <table class="table table-bordered table-striped rm-table">
          <thead>
            <tr>
              <th style="width:35px;">No</th>
              <th style="width:110px;">Tanggal</th>
              <?php if ($is_supervisor): ?><th>Guru</th><?php endif; ?>
              <th>Kelas &amp; Mapel</th>
              <th style="width:130px;">Kondisi</th>
              <th>Evaluasi Proses</th>
              <th>Kendala &amp; Perbaikan</th>
              <th style="width:150px; text-align:center;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($cnt_total == 0): ?>
              <tr>
                <td colspan="<?php echo $is_supervisor ? 8 : 7; ?>" style="text-align:center; padding:24px; color:#888;">
                  Belum ada riwayat refleksi pembelajaran untuk filter yang dipilih.
                </td>
              </tr>
            <?php else: $no = 1; foreach ($rows as $r):
              $can_modify = ($r['nip'] === $sess_id || $sess_level === 'superuser' || $sess_level === 'admin');
              $ev_short = strlen($r['evaluasi_proses']) > 120 ? substr($r['evaluasi_proses'], 0, 120) . '...' : $r['evaluasi_proses'];
              $kend_txt = trim((string)$r['kendala']);
              $perb_txt = trim((string)$r['perbaikan']);
            ?>
              <tr class="rm-row">
                <td class="rm-no"><?php echo $no++; ?></td>
                <td data-label="Tanggal">
                  <?php echo htmlspecialchars(tgl_indo($r['tanggal'])); ?>
                  <?php if (!empty($r['jam_ke'])): ?>
                    <div style="font-size:11.5px; color:#777;">Jam ke-<?php echo htmlspecialchars($r['jam_ke'] . (!empty($r['sampai_jam_ke']) ? '-' . $r['sampai_jam_ke'] : '')); ?></div>
                  <?php endif; ?>
                </td>
                <?php if ($is_supervisor): ?>
                  <td data-label="Guru">
                    <b><?php echo htmlspecialchars($r['nama_guru'] ? $r['nama_guru'] : $r['nip']); ?></b>
                    <div style="font-size:11px; color:#777;"><?php echo htmlspecialchars($r['nip']); ?></div>
                  </td>
                <?php endif; ?>
                <td data-label="Kelas &amp; Mapel">
                  <b><?php echo htmlspecialchars($r['namamatapelajaran']); ?></b>
                  <div style="font-size:12px; color:#555;"><?php echo htmlspecialchars($r['nama_kelas']); ?></div>
                </td>
                <td class="rm-kondisi" data-label="Kondisi" style="text-align:center;"><?php echo rm_badge_kondisi($r['kondisi_pembelajaran']); ?></td>
                <td data-label="Evaluasi"><?php echo nl2br(htmlspecialchars($ev_short)); ?></td>
                <td data-label="Kendala &amp; Perbaikan" style="font-size:12.5px;">
                  <?php if ($kend_txt !== ''): ?>
                    <div><b>Kendala:</b> <?php echo htmlspecialchars(strlen($kend_txt) > 80 ? substr($kend_txt, 0, 80) . '...' : $kend_txt); ?></div>
                  <?php endif; ?>
                  <?php if ($perb_txt !== ''): ?>
                    <div style="margin-top:3px;"><b>Perbaikan:</b> <?php echo htmlspecialchars(strlen($perb_txt) > 80 ? substr($perb_txt, 0, 80) . '...' : $perb_txt); ?></div>
                  <?php endif; ?>
                  <?php if ($kend_txt === '' && $perb_txt === ''): ?>
                    <span class="text-muted">-</span>
                  <?php endif; ?>
                </td>
                <td class="rm-aksi" style="text-align:center; white-space:nowrap;">
                  <button type="button" class="btn btn-info btn-xs btn-detail-refleksi"
                    data-tanggal="<?php echo htmlspecialchars((!empty($r['hari']) ? $r['hari'] . ', ' : '') . tgl_indo($r['tanggal']), ENT_QUOTES, 'UTF-8'); ?>"
                    data-guru="<?php echo htmlspecialchars($r['nama_guru'] ? $r['nama_guru'] : $r['nip'], ENT_QUOTES, 'UTF-8'); ?>"
                    data-mapel="<?php echo htmlspecialchars($r['namamatapelajaran'] . ' (' . $r['nama_kelas'] . ')', ENT_QUOTES, 'UTF-8'); ?>"
                    data-tp="<?php echo htmlspecialchars((string)$r['tujuan_pembelajaran'], ENT_QUOTES, 'UTF-8'); ?>"
                    data-materi="<?php echo htmlspecialchars(rm_format_materi($r['materi']), ENT_QUOTES, 'UTF-8'); ?>"
                    data-kondisi="<?php echo htmlspecialchars($r['kondisi_pembelajaran'], ENT_QUOTES, 'UTF-8'); ?>"
                    data-evaluasi="<?php echo htmlspecialchars((string)$r['evaluasi_proses'], ENT_QUOTES, 'UTF-8'); ?>"
                    data-kendala="<?php echo htmlspecialchars((string)$r['kendala'], ENT_QUOTES, 'UTF-8'); ?>"
                    data-perbaikan="<?php echo htmlspecialchars((string)$r['perbaikan'], ENT_QUOTES, 'UTF-8'); ?>">
                    <i class="fa fa-eye"></i> Detail
                  </button>
                  <?php if ($can_modify): ?>
                    <a href="index.php?view=refleksimengajar&act=edit&id_refleksi=<?php echo (int)$r['id_refleksi']; ?>" class="btn btn-warning btn-xs">
                      <i class="fa fa-pencil"></i> Edit
                    </a>
                    <button type="button" class="btn btn-danger btn-xs btn-hapus-refleksi" data-id="<?php echo (int)$r['id_refleksi']; ?>">
                      <i class="fa fa-trash"></i>
                    </button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Form Hapus Tersembunyi -->
<form method="POST" action="index.php?view=refleksimengajar" id="formHapusRefleksi" style="display:none;">
  <input type="hidden" name="id_refleksi_hapus" id="rm_hapus_id" value="">
  <input type="hidden" name="hapus_refleksi_guru" value="1">
</form>

<!-- Modal Detail Refleksi -->
<div class="modal fade" id="modalDetailRefleksi" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" style="border-radius:8px; overflow:hidden;">
      <div class="modal-header" style="background:#00c0ef; color:#fff;">
        <button type="button" class="close" data-dismiss="modal" style="color:#fff; opacity:0.9;"><span>&times;</span></button>
        <h4 class="modal-title"><i class="fa fa-book"></i> Detail Refleksi Pembelajaran</h4>
      </div>
      <div class="modal-body">
        <table class="table table-condensed table-bordered" style="margin-bottom:14px;">
          <tr><th style="width:170px;">Guru</th><td id="rm_d_guru">-</td></tr>
          <tr><th>Mapel / Kelas</th><td id="rm_d_mapel">-</td></tr>
          <tr><th>Hari / Tanggal</th><td id="rm_d_tanggal">-</td></tr>
          <tr><th>Tujuan Pembelajaran</th><td id="rm_d_tp">-</td></tr>
          <tr><th>Materi</th><td id="rm_d_materi">-</td></tr>
          <tr><th>Kondisi Pembelajaran</th><td id="rm_d_kondisi">-</td></tr>
        </table>
        <div class="panel panel-info">
          <div class="panel-heading"><b>Evaluasi Proses Pembelajaran</b></div>
          <div class="panel-body" id="rm_d_evaluasi" style="white-space:pre-line;">-</div>
        </div>
        <div class="panel panel-warning">
          <div class="panel-heading"><b>Kendala yang Dihadapi</b></div>
          <div class="panel-body" id="rm_d_kendala" style="white-space:pre-line;">-</div>
        </div>
        <div class="panel panel-success" style="margin-bottom:0;">
          <div class="panel-heading"><b>Hal-hal yang Perlu Diperbaiki / Tindak Lanjut</b></div>
          <div class="panel-body" id="rm_d_perbaikan" style="white-space:pre-line;">-</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
  $(document).on('click', '.btn-detail-refleksi', function() {
    var b = $(this);
    $('#rm_d_guru').text(b.data('guru') || '-');
    $('#rm_d_mapel').text(b.data('mapel') || '-');
    $('#rm_d_tanggal').text(b.data('tanggal') || '-');
    $('#rm_d_tp').text(b.data('tp') || '-');
    $('#rm_d_materi').text(b.data('materi') || '-');
    $('#rm_d_kondisi').text(b.data('kondisi') || '-');
    $('#rm_d_evaluasi').text(b.data('evaluasi') || '-');
    $('#rm_d_kendala').text(b.data('kendala') || '-');
    $('#rm_d_perbaikan').text(b.data('perbaikan') || '-');
    $('#modalDetailRefleksi').modal('show');
  });

  $(document).on('click', '.btn-hapus-refleksi', function() {
    var id = $(this).data('id');
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: 'warning',
        title: 'Hapus Refleksi?',
        text: 'Riwayat refleksi yang dihapus tidak dapat dikembalikan.',
        showCancelButton: true,
        confirmButtonColor: '#d9534f',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
      }).then(function(res) {
        if (res.isConfirmed) {
          $('#rm_hapus_id').val(id);
          $('#formHapusRefleksi').submit();
        }
      });
    } else if (confirm('Hapus riwayat refleksi ini?')) {
      $('#rm_hapus_id').val(id);
      $('#formHapusRefleksi').submit();
    }
  });
</script>

