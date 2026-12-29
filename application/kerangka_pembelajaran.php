<?php
@session_start();
include_once('config/library.php');

$jdwl_id = isset($_GET['jdwl']) ? trim($_GET['jdwl']) : '';
$base_ctx = ($jdwl_id !== '') ? get_kerangka_by_jadwal($jdwl_id) : null;

if (!$base_ctx) {
    echo "<div class='col-xs-12'>
            <div class='alert alert-danger' style='border-radius:8px;'>
              <h4><i class='fa fa-exclamation-triangle'></i> Data Jadwal Tidak Ditemukan</h4>
              Jadwal pelajaran yang dipilih tidak valid atau tidak ditemukan.
              <div style='margin-top:10px;'>
                <a href='index.php?view=jadwalguru' class='btn btn-default btn-sm'><i class='fa fa-arrow-left'></i> Kembali ke Jadwal Mengajar</a>
              </div>
            </div>
          </div>";
    return;
}

$jadwal = $base_ctx['jadwal'];
$tingkat = $base_ctx['tingkat'];
$nama_mapel = $base_ctx['nama_mapel'];
$nama_mapel_key = $base_ctx['nama_mapel_key'];
$kerangka = $base_ctx['kerangka'];
$details = $base_ctx['details'];
$id_tahun = $jadwal['id_tahun_akademik'];
$kp_status = ($kerangka && isset($kerangka['status'])) ? $kerangka['status'] : '';

$user_id = isset($_SESSION['id']) ? $_SESSION['id'] : '';
$user_level = isset($_SESSION['level']) ? $_SESSION['level'] : '';
$is_admin_edit = ($user_level == 'superuser' || $user_level == 'admin' || !empty($_SESSION['is_kurikulum']));
$is_viewer_admin = ($is_admin_edit || $user_level == 'kepala' || !empty($_SESSION['is_penjamin_mutu']));
$is_pengampu = ($user_id !== '' && $user_id == $jadwal['nip']);

// Cek apakah user juga mengajar mapel & tingkat yang sama di kelas lain pada semester ini
$is_rekan_mapel = false;
$shared_classes = array();
$shared_teachers = array();
$thn_esc = mysql_real_escape_string($id_tahun);
$q_shared = mysql_query("SELECT a.kodejdwl, a.nip, b.nama_kelas, c.namamatapelajaran, c.tingkat AS mapel_tingkat, g.nama_guru
                         FROM rb_jadwal_pelajaran a
                         JOIN rb_kelas b ON a.kode_kelas = b.kode_kelas
                         JOIN rb_mata_pelajaran c ON a.kode_pelajaran = c.kode_pelajaran
                         LEFT JOIN rb_guru g ON a.nip = g.nip
                         WHERE a.id_tahun_akademik = '$thn_esc'
                         ORDER BY b.nama_kelas ASC");
if ($q_shared) {
    while ($sh = mysql_fetch_assoc($q_shared)) {
        $sh_tkt = extract_tingkat_kelas($sh['nama_kelas'], $sh['mapel_tingkat']);
        $sh_key = normalize_mapel_key($sh['namamatapelajaran']);
        if ($sh_tkt === $tingkat && $sh_key === $nama_mapel_key) {
            $shared_classes[] = $sh['nama_kelas'];
            if (!empty($sh['nip']) && !isset($shared_teachers[$sh['nip']])) {
                $shared_teachers[$sh['nip']] = !empty($sh['nama_guru']) ? $sh['nama_guru'] : $sh['nip'];
            }
            if ($user_id !== '' && $sh['nip'] == $user_id) {
                $is_rekan_mapel = true;
            }
        }
    }
}
$shared_classes = array_values(array_unique($shared_classes));

if (!$is_pengampu && !$is_rekan_mapel && !$is_viewer_admin) {
    if (function_exists('show_sweetalert_error')) {
        show_sweetalert_error('Akses Ditolak!', 'Anda tidak memiliki akses ke kerangka pembelajaran ini.');
    }
    echo "<script>alert('Akses ditolak!'); document.location='index.php?view=jadwalguru';</script>";
    exit;
}

// Hak kelola:
// - Belum ada kerangka: guru pengampu / rekan mapel / admin / kurikulum boleh membuat (menjadi nip_pembuat).
// - Sudah ada kerangka: hanya nip_pembuat (atau superuser/admin/kurikulum).
$is_creator = ($kerangka && $user_id !== '' && $user_id == $kerangka['nip_pembuat']);
$can_manage = (!$kerangka) ? ($is_pengampu || $is_rekan_mapel || $is_admin_edit) : ($is_creator || $is_admin_edit);
$can_edit_items = $can_manage && ($kp_status !== 'final');

$self_url = "index.php?view=kerangkapembelajaran&jdwl=" . urlencode($jdwl_id) . "&tahun=" . urlencode($id_tahun);
$agenda_url = "index.php?view=journalguru&act=lihat&id=" . urlencode($jdwl_id) . "&tahun=" . urlencode($id_tahun) . "&kode_kelas=" . urlencode($jadwal['kode_kelas']);
$jadwal_url = "index.php?view=jadwalguru&tahun=" . urlencode($id_tahun);
$print_all_url = "print-rpp.php?jdwl=" . urlencode($jdwl_id);

function kp_renumber_urutan($id_kerangka) {
    $id_k = (int)$id_kerangka;
    $q = mysql_query("SELECT id_detail, urutan FROM rb_kerangka_pembelajaran_detail WHERE id_kerangka = '$id_k' ORDER BY urutan ASC, id_detail ASC");
    if (!$q) return;
    $seq = 1;
    while ($row = mysql_fetch_assoc($q)) {
        if ((int)$row['urutan'] !== $seq) {
            $id_d = (int)$row['id_detail'];
            mysql_query("UPDATE rb_kerangka_pembelajaran_detail SET urutan = '$seq' WHERE id_detail = '$id_d'");
        }
        $seq++;
    }
}

function kp_ensure_header($ctx, $nip_user, $is_admin_edit) {
    if ($ctx['kerangka']) {
        $is_owner = ($ctx['kerangka']['nip_pembuat'] == $nip_user);
        if (!$is_owner && !$is_admin_edit) {
            return array('ok' => false, 'msg' => 'Kerangka pembelajaran ini sudah dibuat oleh ' . $ctx['kerangka']['nama_pembuat'] . '. Hanya guru pembuat atau Kurikulum/Admin yang dapat mengubahnya.');
        }
        return array('ok' => true, 'id_kerangka' => (int)$ctx['kerangka']['id_kerangka']);
    }

    $thn = mysql_real_escape_string($ctx['jadwal']['id_tahun_akademik']);
    $tkt = mysql_real_escape_string($ctx['tingkat']);
    $kd_mp = mysql_real_escape_string($ctx['jadwal']['kode_pelajaran']);
    $nm_mp = mysql_real_escape_string($ctx['nama_mapel']);
    $nm_key = mysql_real_escape_string($ctx['nama_mapel_key']);
    $nip_esc = mysql_real_escape_string($nip_user);
    $now = date('Y-m-d H:i:s');

    $ins = mysql_query("INSERT INTO rb_kerangka_pembelajaran
        (id_tahun_akademik, tingkat, kode_pelajaran, nama_mapel, nama_mapel_key, nip_pembuat, status, created_at, updated_at)
        VALUES ('$thn', '$tkt', '$kd_mp', '$nm_mp', '$nm_key', '$nip_esc', 'draft', '$now', '$now')");

    if ($ins) {
        return array('ok' => true, 'id_kerangka' => (int)mysql_insert_id());
    }

    $q_cek = mysql_query("SELECT kp.*, g.nama_guru AS nama_pembuat
                          FROM rb_kerangka_pembelajaran kp
                          LEFT JOIN rb_guru g ON kp.nip_pembuat = g.nip
                          WHERE kp.id_tahun_akademik = '$thn'
                            AND kp.tingkat = '$tkt'
                            AND kp.nama_mapel_key = '$nm_key'
                          LIMIT 1");
    if ($q_cek && mysql_num_rows($q_cek) > 0) {
        $existing = mysql_fetch_assoc($q_cek);
        if ($existing['nip_pembuat'] != $nip_user && !$is_admin_edit) {
            $pembuat = !empty($existing['nama_pembuat']) ? $existing['nama_pembuat'] : $existing['nip_pembuat'];
            return array('ok' => false, 'msg' => 'Kerangka pembelajaran ini baru saja dibuat oleh ' . $pembuat . '. Anda tidak dapat menambahkan item baru.');
        }
        return array('ok' => true, 'id_kerangka' => (int)$existing['id_kerangka']);
    }

    return array('ok' => false, 'msg' => 'Gagal membuat header kerangka pembelajaran: ' . mysql_error());
}

// ==========================================
// PROSES PUBLISH / SELESAIKAN (DRAFT -> FINAL)
// ==========================================
if (isset($_POST['publish_kerangka'])) {
    if (!$can_manage || !$kerangka) {
        show_sweetalert_warning('Akses Terbatas', 'Anda tidak memiliki izin menerbitkan kerangka pembelajaran ini.', $self_url);
        exit;
    }
    if (count($details) == 0) {
        show_sweetalert_warning('Belum Ada Item', 'Tambahkan minimal 1 rencana/pertemuan sebelum menyelesaikan kerangka pembelajaran.', $self_url);
        exit;
    }
    $id_k = (int)$kerangka['id_kerangka'];
    $now = date('Y-m-d H:i:s');
    mysql_query("UPDATE rb_kerangka_pembelajaran SET status = 'final', published_at = '$now', updated_at = '$now' WHERE id_kerangka = '$id_k'");
    show_sweetalert_success('Kerangka Diterbitkan!', 'Kerangka pembelajaran 1 semester telah diselesaikan dan siap dipakai bersama di menu Agenda Mengajar.', $self_url);
    exit;
}

// ==========================================
// PROSES BUKA KEMBALI KE DRAFT (FINAL -> DRAFT)
// ==========================================
if (isset($_POST['reopen_kerangka'])) {
    if (!$can_manage || !$kerangka) {
        show_sweetalert_warning('Akses Terbatas', 'Anda tidak memiliki izin membuka kembali kerangka pembelajaran ini.', $self_url);
        exit;
    }
    $id_k = (int)$kerangka['id_kerangka'];
    $now = date('Y-m-d H:i:s');
    mysql_query("UPDATE rb_kerangka_pembelajaran SET status = 'draft', updated_at = '$now' WHERE id_kerangka = '$id_k'");
    show_sweetalert_success('Kembali ke Draft', 'Kerangka pembelajaran dibuka kembali untuk revisi. Jangan lupa klik Selesaikan & Terbitkan setelah selesai.', $self_url);
    exit;
}

// ==========================================
// PROSES TAMBAH ITEM KERANGKA
// ==========================================
if (isset($_POST['simpan_kerangka'])) {
    if (!$can_edit_items) {
        show_sweetalert_warning('Akses Terbatas', $kp_status === 'final' ? 'Kerangka sudah berstatus Final. Klik "Buka Kembali ke Draft" terlebih dahulu jika ingin menambah item.' : 'Kerangka pembelajaran ini sudah dikelola oleh guru lain pada mapel dan tingkat kelas yang sama.', $self_url);
        exit;
    }

    $urutan = isset($_POST['urutan']) ? (int)$_POST['urutan'] : 1;
    if ($urutan < 1) $urutan = 1;
    $cp = isset($_POST['capaian_pembelajaran']) ? trim($_POST['capaian_pembelajaran']) : '';
    $indikator = isset($_POST['indikator']) ? trim($_POST['indikator']) : '';
    $tp = isset($_POST['tujuan_pembelajaran']) ? trim($_POST['tujuan_pembelajaran']) : '';
    $materi_list = array();
    if (isset($_POST['materi']) && is_array($_POST['materi'])) {
        foreach ($_POST['materi'] as $m_item) {
            $m_trim = trim((string)$m_item);
            if ($m_trim !== '') {
                $materi_list[] = $m_trim;
            }
        }
        $materi = implode("\n", $materi_list);
    } else {
        $materi = isset($_POST['materi']) ? trim($_POST['materi']) : '';
    }
    $strategi = isset($_POST['strategi_pembelajaran']) ? trim($_POST['strategi_pembelajaran']) : '';
    $keg_awal = isset($_POST['kegiatan_pendahuluan']) ? trim($_POST['kegiatan_pendahuluan']) : '';
    $keg_inti = isset($_POST['kegiatan_inti']) ? trim($_POST['kegiatan_inti']) : '';
    $keg_akhir = isset($_POST['kegiatan_penutup']) ? trim($_POST['kegiatan_penutup']) : '';
    $alat_media = isset($_POST['alat_media']) ? trim($_POST['alat_media']) : '';
    $sumber = isset($_POST['sumber_belajar']) ? trim($_POST['sumber_belajar']) : '';
    $alokasi = isset($_POST['alokasi_jam']) ? trim($_POST['alokasi_jam']) : '';
    $ket = isset($_POST['keterangan']) ? trim($_POST['keterangan']) : '';

    if ($tp === '' || $materi === '') {
        show_sweetalert_warning('Data Belum Lengkap', 'Tujuan Pembelajaran (TP) dan Materi wajib diisi!', $self_url);
        exit;
    }

    $hdr = kp_ensure_header($base_ctx, $user_id, $is_admin_edit);
    if (!$hdr['ok']) {
        show_sweetalert_warning('Tidak Dapat Menyimpan', $hdr['msg'], $self_url);
        exit;
    }

    $id_k = (int)$hdr['id_kerangka'];
    $q_cnt = mysql_query("SELECT COUNT(*) AS jml FROM rb_kerangka_pembelajaran_detail WHERE id_kerangka = '$id_k'");
    $cnt_row = $q_cnt ? mysql_fetch_assoc($q_cnt) : array('jml' => 0);
    $urutan = (int)$cnt_row['jml'] + 1;
    $cp_esc = mysql_real_escape_string($cp);
    $ind_esc = mysql_real_escape_string($indikator);
    $tp_esc = mysql_real_escape_string($tp);
    $materi_esc = mysql_real_escape_string($materi);
    $str_esc = mysql_real_escape_string($strategi);
    $ka_esc = mysql_real_escape_string($keg_awal);
    $ki_esc = mysql_real_escape_string($keg_inti);
    $kp_esc = mysql_real_escape_string($keg_akhir);
    $am_esc = mysql_real_escape_string($alat_media);
    $sb_esc = mysql_real_escape_string($sumber);
    $alokasi_esc = mysql_real_escape_string($alokasi);
    $ket_esc = mysql_real_escape_string($ket);
    $now = date('Y-m-d H:i:s');

    $q_ins = mysql_query("INSERT INTO rb_kerangka_pembelajaran_detail
        (id_kerangka, urutan, capaian_pembelajaran, indikator, tujuan_pembelajaran, materi, strategi_pembelajaran, kegiatan_pendahuluan, kegiatan_inti, kegiatan_penutup, alat_media, sumber_belajar, alokasi_jam, keterangan, created_at, updated_at)
        VALUES ('$id_k', '$urutan', '$cp_esc', '$ind_esc', '$tp_esc', '$materi_esc', '$str_esc', '$ka_esc', '$ki_esc', '$kp_esc', '$am_esc', '$sb_esc', '$alokasi_esc', '$ket_esc', '$now', '$now')");

    if ($q_ins) {
        kp_renumber_urutan($id_k);
        mysql_query("UPDATE rb_kerangka_pembelajaran SET updated_at = '$now' WHERE id_kerangka = '$id_k'");
        show_sweetalert_success('Tersimpan sebagai Draft', 'Rencana Pertemuan Ke-' . $urutan . ' berhasil ditambahkan. Lanjutkan mengisi sampai 1 semester lengkap, lalu klik "Selesaikan & Terbitkan".', $self_url);
        exit;
    } else {
        show_sweetalert_error('Gagal!', 'Gagal menyimpan item: ' . mysql_error());
    }
}

// ==========================================
// PROSES UPDATE ITEM KERANGKA
// ==========================================
if (isset($_POST['update_kerangka'])) {
    if (!$can_edit_items || !$kerangka) {
        show_sweetalert_warning('Akses Terbatas', 'Anda tidak memiliki izin mengubah kerangka pembelajaran ini.', $self_url);
        exit;
    }

    $id_detail = isset($_POST['id_detail']) ? (int)$_POST['id_detail'] : 0;
    $cp = isset($_POST['capaian_pembelajaran']) ? trim($_POST['capaian_pembelajaran']) : '';
    $indikator = isset($_POST['indikator']) ? trim($_POST['indikator']) : '';
    $tp = isset($_POST['tujuan_pembelajaran']) ? trim($_POST['tujuan_pembelajaran']) : '';
    $materi_list = array();
    if (isset($_POST['materi']) && is_array($_POST['materi'])) {
        foreach ($_POST['materi'] as $m_item) {
            $m_trim = trim((string)$m_item);
            if ($m_trim !== '') {
                $materi_list[] = $m_trim;
            }
        }
        $materi = implode("\n", $materi_list);
    } else {
        $materi = isset($_POST['materi']) ? trim($_POST['materi']) : '';
    }
    $strategi = isset($_POST['strategi_pembelajaran']) ? trim($_POST['strategi_pembelajaran']) : '';
    $keg_awal = isset($_POST['kegiatan_pendahuluan']) ? trim($_POST['kegiatan_pendahuluan']) : '';
    $keg_inti = isset($_POST['kegiatan_inti']) ? trim($_POST['kegiatan_inti']) : '';
    $keg_akhir = isset($_POST['kegiatan_penutup']) ? trim($_POST['kegiatan_penutup']) : '';
    $alat_media = isset($_POST['alat_media']) ? trim($_POST['alat_media']) : '';
    $sumber = isset($_POST['sumber_belajar']) ? trim($_POST['sumber_belajar']) : '';
    $has_alokasi_post = array_key_exists('alokasi_jam', $_POST);
    $alokasi = $has_alokasi_post ? trim($_POST['alokasi_jam']) : '';
    $ket = isset($_POST['keterangan']) ? trim($_POST['keterangan']) : '';

    if ($tp === '' || $materi === '') {
        show_sweetalert_warning('Data Belum Lengkap', 'Tujuan Pembelajaran (TP) dan Materi wajib diisi!', $self_url . "&act=edit&id_detail=" . $id_detail);
        exit;
    }

    $id_k = (int)$kerangka['id_kerangka'];
    $cp_esc = mysql_real_escape_string($cp);
    $tp_esc = mysql_real_escape_string($tp);
    $materi_esc = mysql_real_escape_string($materi);
    $now = date('Y-m-d H:i:s');

    $extra_sets = array(
        "capaian_pembelajaran = '$cp_esc'",
        "tujuan_pembelajaran = '$tp_esc'",
        "materi = '$materi_esc'",
        "updated_at = '$now'"
    );
    $optional_post_map = array(
        'indikator' => 'indikator',
        'strategi_pembelajaran' => 'strategi_pembelajaran',
        'kegiatan_pendahuluan' => 'kegiatan_pendahuluan',
        'kegiatan_inti' => 'kegiatan_inti',
        'kegiatan_penutup' => 'kegiatan_penutup',
        'alat_media' => 'alat_media',
        'sumber_belajar' => 'sumber_belajar',
        'alokasi_jam' => 'alokasi_jam',
        'keterangan' => 'keterangan'
    );
    foreach ($optional_post_map as $post_key => $db_col) {
        if (array_key_exists($post_key, $_POST)) {
            $val_esc = mysql_real_escape_string(trim($_POST[$post_key]));
            $extra_sets[] = "$db_col = '$val_esc'";
        }
    }

    $q_upd = mysql_query("UPDATE rb_kerangka_pembelajaran_detail
        SET " . implode(', ', $extra_sets) . "
        WHERE id_detail = '$id_detail' AND id_kerangka = '$id_k'");

    if ($q_upd) {
        mysql_query("UPDATE rb_kerangka_pembelajaran SET updated_at = '$now' WHERE id_kerangka = '$id_k'");
        show_sweetalert_success('Berhasil!', 'Item kerangka pembelajaran berhasil diperbarui.', $self_url);
        exit;
    } else {
        show_sweetalert_error('Gagal!', 'Gagal memperbarui item: ' . mysql_error());
    }
}

// ==========================================
// PROSES IMPORT EXCEL (.xlsx)
// ==========================================
if (isset($_POST['import_kerangka'])) {
    if (!$can_edit_items) {
        show_sweetalert_warning('Akses Terbatas', $kp_status === 'final' ? 'Kerangka sudah berstatus Final. Klik "Buka Kembali ke Draft" terlebih dahulu jika ingin mengimport data.' : 'Kerangka pembelajaran ini sudah dikelola oleh guru lain pada mapel dan tingkat kelas yang sama.', $self_url);
        exit;
    }

    if (!isset($_FILES['file_excel']) || $_FILES['file_excel']['error'] !== UPLOAD_ERR_OK) {
        show_sweetalert_warning('File Belum Dipilih', 'Silakan pilih file template Excel (.xlsx) yang akan diimport.', $self_url);
        exit;
    }

    $orig_name = $_FILES['file_excel']['name'];
    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
    if ($ext !== 'xlsx') {
        show_sweetalert_warning('Format Tidak Didukung', 'File import harus berformat Excel (.xlsx). Gunakan file dari tombol "Unduh Template Excel (.xlsx)".', $self_url);
        exit;
    }

    if ($_FILES['file_excel']['size'] > 10 * 1024 * 1024) {
        show_sweetalert_warning('Ukuran Terlalu Besar', 'Ukuran file Excel maksimal 10 MB.', $self_url);
        exit;
    }

    require_once dirname(__DIR__) . '/Classes/SimpleXLSX.php';
    $xlsx = \Shuchkin\SimpleXLSX::parse($_FILES['file_excel']['tmp_name']);
    if (!$xlsx) {
        show_sweetalert_error('Gagal Membaca Excel', 'File Excel tidak dapat dibaca: ' . \Shuchkin\SimpleXLSX::parseError());
        exit;
    }

    $sheet_rows = $xlsx->rows();
    if (!$sheet_rows || count($sheet_rows) < 2) {
        show_sweetalert_warning('File Kosong', 'File Excel tidak berisi data pertemuan.', $self_url);
        exit;
    }

    // Validasi header kolom wajib
    $header_raw = array_map(function($h) { return strtoupper(trim((string)$h)); }, $sheet_rows[0]);
    $idx_cp = array_search('CAPAIAN_PEMBELAJARAN', $header_raw);
    $idx_tp = array_search('TUJUAN_PEMBELAJARAN', $header_raw);
    $idx_mt = array_search('MATERI_PEMBELAJARAN', $header_raw);
    if ($idx_tp === false || $idx_mt === false) {
        show_sweetalert_warning('Template Tidak Sesuai', 'Header kolom tidak sesuai template. Kolom wajib: NO, CAPAIAN_PEMBELAJARAN, TUJUAN_PEMBELAJARAN, MATERI_PEMBELAJARAN.', $self_url);
        exit;
    }

    $valid_items = array();
    $skipped_rows = array();
    for ($ri = 1; $ri < count($sheet_rows); $ri++) {
        $rw = $sheet_rows[$ri];
        $cp_v = ($idx_cp !== false && isset($rw[$idx_cp])) ? trim((string)$rw[$idx_cp]) : '';
        $tp_v = isset($rw[$idx_tp]) ? trim((string)$rw[$idx_tp]) : '';
        $mt_v = isset($rw[$idx_mt]) ? trim((string)$rw[$idx_mt]) : '';
        if ($cp_v === '' && $tp_v === '' && $mt_v === '') continue;
        if ($tp_v === '' || $mt_v === '') {
            $skipped_rows[] = ($ri + 1);
            continue;
        }
        $valid_items[] = array(
            'cp' => $cp_v,
            'indikator' => '',
            'tp' => $tp_v,
            'materi' => $mt_v,
            'strategi' => '',
            'keg_awal' => '',
            'keg_inti' => '',
            'keg_akhir' => '',
            'alat_media' => '',
            'sumber' => '',
            'alokasi' => '',
            'keterangan' => ''
        );
    }

    if (count($valid_items) == 0) {
        $msg_empty = 'Tidak ada baris valid yang dapat diimport. Pastikan kolom TUJUAN_PEMBELAJARAN dan MATERI_PEMBELAJARAN sudah diisi.';
        if (count($skipped_rows) > 0) {
            $msg_empty .= ' (Baris tidak lengkap: ' . implode(', ', $skipped_rows) . ')';
        }
        show_sweetalert_warning('Tidak Ada Data Valid', $msg_empty, $self_url);
        exit;
    }

    $hdr = kp_ensure_header($base_ctx, $user_id, $is_admin_edit);
    if (!$hdr['ok']) {
        show_sweetalert_warning('Tidak Dapat Mengimport', $hdr['msg'], $self_url);
        exit;
    }

    $id_k = (int)$hdr['id_kerangka'];
    $import_mode = (isset($_POST['import_mode']) && $_POST['import_mode'] === 'replace') ? 'replace' : 'append';
    $deleted_unused = 0;

    if ($import_mode === 'replace') {
        $q_old = mysql_query("SELECT d.id_detail,
                                     (SELECT COUNT(*) FROM rb_journal_list jl WHERE jl.id_kerangka_detail = d.id_detail) AS jml_use
                              FROM rb_kerangka_pembelajaran_detail d
                              WHERE d.id_kerangka = '$id_k'");
        if ($q_old) {
            while ($od = mysql_fetch_assoc($q_old)) {
                if ((int)$od['jml_use'] == 0) {
                    $od_id = (int)$od['id_detail'];
                    mysql_query("DELETE FROM rb_kerangka_pembelajaran_detail WHERE id_detail = '$od_id' AND id_kerangka = '$id_k'");
                    $deleted_unused++;
                }
            }
        }
    }

    $q_cnt = mysql_query("SELECT COUNT(*) AS jml FROM rb_kerangka_pembelajaran_detail WHERE id_kerangka = '$id_k'");
    $cnt_row = $q_cnt ? mysql_fetch_assoc($q_cnt) : array('jml' => 0);
    $next_seq = (int)$cnt_row['jml'] + 1;
    $now = date('Y-m-d H:i:s');
    $inserted = 0;

    foreach ($valid_items as $it) {
        $cp_esc = mysql_real_escape_string($it['cp']);
        $ind_esc = mysql_real_escape_string($it['indikator']);
        $tp_esc = mysql_real_escape_string($it['tp']);
        $materi_esc = mysql_real_escape_string($it['materi']);
        $str_esc = mysql_real_escape_string($it['strategi']);
        $ka_esc = mysql_real_escape_string($it['keg_awal']);
        $ki_esc = mysql_real_escape_string($it['keg_inti']);
        $kp_esc = mysql_real_escape_string($it['keg_akhir']);
        $am_esc = mysql_real_escape_string($it['alat_media']);
        $sb_esc = mysql_real_escape_string($it['sumber']);
        $alokasi_esc = mysql_real_escape_string($it['alokasi']);
        $ket_esc = mysql_real_escape_string($it['keterangan']);

        $ok_ins = mysql_query("INSERT INTO rb_kerangka_pembelajaran_detail
            (id_kerangka, urutan, capaian_pembelajaran, indikator, tujuan_pembelajaran, materi, strategi_pembelajaran, kegiatan_pendahuluan, kegiatan_inti, kegiatan_penutup, alat_media, sumber_belajar, alokasi_jam, keterangan, created_at, updated_at)
            VALUES ('$id_k', '$next_seq', '$cp_esc', '$ind_esc', '$tp_esc', '$materi_esc', '$str_esc', '$ka_esc', '$ki_esc', '$kp_esc', '$am_esc', '$sb_esc', '$alokasi_esc', '$ket_esc', '$now', '$now')");
        if ($ok_ins) {
            $inserted++;
            $next_seq++;
        }
    }

    kp_renumber_urutan($id_k);
    mysql_query("UPDATE rb_kerangka_pembelajaran SET updated_at = '$now' WHERE id_kerangka = '$id_k'");

    $summary_msg = "Berhasil mengimport $inserted pertemuan dari dokumen Word ke Draft Kerangka Pembelajaran.";
    if ($import_mode === 'replace' && $deleted_unused > 0) {
        $summary_msg .= " ($deleted_unused item lama yang belum dipakai agenda telah diganti.)";
    }
    if (count($skipped_rows) > 0) {
        $summary_msg .= " Blok pertemuan dilewati karena TP/Materi kosong ke-: " . implode(', ', $skipped_rows) . ".";
    }
    show_sweetalert_success('Import Berhasil!', $summary_msg, $self_url);
    exit;
}

// ==========================================
// PROSES HAPUS ITEM KERANGKA
// ==========================================
if (isset($_GET['hapus'])) {
    if (!$can_edit_items || !$kerangka) {
        show_sweetalert_warning('Akses Terbatas', 'Anda tidak memiliki izin menghapus item kerangka pembelajaran ini.', $self_url);
        exit;
    }

    $id_hapus = (int)$_GET['hapus'];
    $id_k = (int)$kerangka['id_kerangka'];

    $q_cek = mysql_query("SELECT id_detail FROM rb_kerangka_pembelajaran_detail WHERE id_detail = '$id_hapus' AND id_kerangka = '$id_k' LIMIT 1");
    if (!$q_cek || mysql_num_rows($q_cek) == 0) {
        show_sweetalert_warning('Tidak Ditemukan', 'Item kerangka tidak ditemukan.', $self_url);
        exit;
    }

    $q_used = mysql_query("SELECT COUNT(*) AS jml FROM rb_journal_list WHERE id_kerangka_detail = '$id_hapus'");
    $used_row = $q_used ? mysql_fetch_assoc($q_used) : array('jml' => 0);
    if ((int)$used_row['jml'] > 0) {
        show_sweetalert_warning('Tidak Dapat Dihapus', 'Item ini sudah digunakan pada ' . (int)$used_row['jml'] . ' agenda mengajar. Gunakan fitur Edit jika ingin memperbarui redaksi.', $self_url);
        exit;
    }

    mysql_query("DELETE FROM rb_kerangka_pembelajaran_detail WHERE id_detail = '$id_hapus' AND id_kerangka = '$id_k'");
    kp_renumber_urutan($id_k);
    mysql_query("UPDATE rb_kerangka_pembelajaran SET updated_at = '" . date('Y-m-d H:i:s') . "' WHERE id_kerangka = '$id_k'");
    show_sweetalert_success('Berhasil!', 'Item kerangka pembelajaran berhasil dihapus dan urutan pertemuan disesuaikan otomatis.', $self_url);
    exit;
}

// Pastikan urutan pertemuan yang tampil selalu berurutan (1, 2, 3, ...) tanpa duplikat
if ($kerangka && count($details) > 0) {
    $need_renumber = false;
    foreach ($details as $idx_d => $dt_cek) {
        if ((int)$dt_cek['urutan'] !== ($idx_d + 1)) {
            $need_renumber = true;
            break;
        }
    }
    if ($need_renumber) {
        kp_renumber_urutan($kerangka['id_kerangka']);
        foreach ($details as $idx_d => $dt_fix) {
            $details[$idx_d]['urutan'] = $idx_d + 1;
        }
    }
}

// Kumpulkan daftar CP unik untuk dropdown "Pakai CP sebelumnya"
$existing_cps = array();
$next_urutan = count($details) + 1;
foreach ($details as $dt) {
    $cp_trim = trim($dt['capaian_pembelajaran']);
    if ($cp_trim !== '' && !in_array($cp_trim, $existing_cps)) {
        $existing_cps[] = $cp_trim;
    }
}

// Mode edit?
$edit_item = null;
$expand_rpp = false;
if (isset($_GET['act']) && $_GET['act'] == 'edit' && isset($_GET['id_detail']) && $can_edit_items && $kerangka) {
    $id_ed = (int)$_GET['id_detail'];
    foreach ($details as $dt) {
        if ((int)$dt['id_detail'] === $id_ed) {
            $edit_item = $dt;
            if (
                trim($dt['indikator']) !== '' ||
                trim($dt['strategi_pembelajaran']) !== '' ||
                trim($dt['kegiatan_pendahuluan']) !== '' ||
                trim($dt['kegiatan_inti']) !== '' ||
                trim($dt['kegiatan_penutup']) !== '' ||
                trim($dt['alat_media']) !== '' ||
                trim($dt['sumber_belajar']) !== '' ||
                trim($dt['keterangan']) !== ''
            ) {
                $expand_rpp = true;
            }
            break;
        }
    }
}
?>

<style>
.kp-header-card {
    background: linear-gradient(135deg, #0f4c81 0%, #1e6ea8 100%);
    color: #fff;
    border-radius: 10px;
    padding: 18px 22px;
    margin-bottom: 18px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}
.kp-header-card h3 {
    margin: 0 0 6px 0;
    font-weight: 700;
    font-size: 20px;
}
.kp-header-meta {
    font-size: 13px;
    opacity: 0.95;
}
.kp-badge-pill {
    display: inline-block;
    background: rgba(255,255,255,0.2);
    border: 1px solid rgba(255,255,255,0.35);
    border-radius: 15px;
    padding: 3px 10px;
    font-size: 12px;
    font-weight: 600;
    margin-right: 6px;
    margin-bottom: 3px;
}
.kp-status-draft {
    background: #f39c12 !important;
    border-color: #e08e0b !important;
    color: #fff !important;
}
.kp-status-final {
    background: #00a65a !important;
    border-color: #008d4c !important;
    color: #fff !important;
}
.kp-info-table th {
    width: 190px;
    background-color: #f8f9fa;
}
.kp-rpp-toggle {
    background: #f4f6f9;
    border: 1px dashed #3c8dbc;
    color: #2c6ea0;
    padding: 9px 14px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    margin-top: 6px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.kp-rpp-toggle:hover {
    background: #ebf3fa;
}
.kp-rpp-panel {
    border: 1px solid #d2d6de;
    border-top: none;
    border-radius: 0 0 6px 6px;
    padding: 15px;
    background: #fcfdff;
}
.kp-section-label {
    font-weight: 700;
    color: #0f4c81;
    border-bottom: 2px solid #e6eef5;
    padding-bottom: 4px;
    margin-bottom: 10px;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.kp-header-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.kp-box-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
}
.kp-box-header::before,
.kp-box-header::after {
    display: none !important;
    content: none !important;
}
.kp-box-header .box-title {
    margin: 0;
    line-height: 1.35;
}
.kp-box-header-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    align-items: center;
}
.kp-box-header-actions form {
    margin: 0;
}
.kp-form-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
}
.kp-modal-dialog {
    width: 92%;
    max-width: 960px;
    margin: 20px auto;
}
.kp-modal-header-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
}
.kp-modal-header-bar::before,
.kp-modal-header-bar::after {
    display: none !important;
    content: none !important;
}
.kp-modal-header-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
@media (max-width: 767px) {
    .kp-header-card {
        padding: 14px 15px;
        margin-bottom: 12px;
    }
    .kp-header-card h3 {
        font-size: 16px;
        line-height: 1.3;
    }
    .kp-header-meta {
        font-size: 12px;
    }
    .kp-badge-pill {
        font-size: 11px;
        padding: 2px 8px;
    }
    .kp-header-actions {
        width: 100%;
    }
    .kp-header-actions .btn {
        flex: 1 1 auto;
        text-align: center;
        margin-right: 0 !important;
        padding: 6px 10px;
    }
    .kp-box-header {
        padding: 10px 12px;
    }
    .kp-box-header .box-title {
        font-size: 14.5px;
        width: 100%;
    }
    .kp-box-header-actions {
        width: 100%;
    }
    .kp-box-header-actions .btn,
    .kp-box-header-actions form {
        flex: 1 1 auto;
        text-align: center;
    }
    .kp-box-header-actions form .btn {
        width: 100%;
    }
    .kp-info-table,
    .kp-info-table tbody,
    .kp-info-table tr,
    .kp-info-table th,
    .kp-info-table td {
        display: block;
        width: 100% !important;
        box-sizing: border-box;
    }
    .kp-info-table tr {
        border: none;
    }
    .kp-info-table th {
        font-size: 11.5px;
        color: #475569;
        padding: 6px 10px 3px 10px !important;
        border-bottom: none !important;
        background-color: #f1f5f9 !important;
    }
    .kp-info-table td {
        padding: 5px 10px 8px 10px !important;
        word-break: break-word;
    }
    #form-import-kerangka .form-group {
        display: block;
        width: 100%;
        margin-right: 0 !important;
        margin-bottom: 8px !important;
    }
    #form-import-kerangka label {
        display: block;
        margin-bottom: 4px;
    }
    #form-import-kerangka input[type="file"],
    #form-import-kerangka select,
    #form-import-kerangka button[type="submit"] {
        width: 100%;
    }
    .kp-form-footer .btn {
        width: 100%;
    }
    .kp-form-footer .kp-footer-tip {
        width: 100%;
        margin-top: 2px !important;
        text-align: left;
    }
    .kp-list-table thead {
        display: none;
    }
    .kp-list-table,
    .kp-list-table tbody,
    .kp-list-table tr,
    .kp-list-table td {
        display: block;
        width: 100% !important;
        box-sizing: border-box;
    }
    .kp-list-table tr {
        background: #fff !important;
        border: 1px solid #d2d6de;
        border-radius: 8px;
        margin-bottom: 12px;
        overflow: hidden;
        box-shadow: 0 1px 4px rgba(0,0,0,0.05);
    }
    .kp-list-table td {
        border: none !important;
        border-bottom: 1px solid #f1f5f9 !important;
        padding: 8px 12px !important;
        text-align: left !important;
        word-break: break-word;
    }
    .kp-list-table td:last-child {
        border-bottom: none !important;
    }
    .kp-list-table td[data-label]::before {
        content: attr(data-label);
        display: block;
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-bottom: 3px;
    }
    .kp-list-table td.kp-td-pert {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0 !important;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .kp-list-table td.kp-td-pert::before {
        content: "Pertemuan Ke-";
        margin-bottom: 0;
        color: #0f4c81;
    }
    .kp-list-table td.kp-td-aksi {
        background: #f8fafc;
        white-space: normal !important;
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }
    .kp-list-table td.kp-td-aksi::before {
        display: none;
    }
    .kp-list-table td.kp-td-aksi .btn {
        flex: 1 1 auto;
        padding: 6px 10px;
    }
    .kp-modal-dialog {
        width: 96%;
        margin: 8px auto;
    }
    .kp-modal-body-iframe {
        height: 70vh !important;
    }
}
</style>

<div class="col-xs-12">
    <div class="kp-header-card">
        <div>
            <h3><i class="fa fa-list-alt"></i> Kerangka / Rencana Pembelajaran (RPP) 1 Semester</h3>
            <div class="kp-header-meta">
                <span class="kp-badge-pill"><i class="fa fa-book"></i> <?php echo htmlspecialchars($nama_mapel); ?></span>
                <span class="kp-badge-pill"><i class="fa fa-graduation-cap"></i> Tingkat <?php echo htmlspecialchars($tingkat); ?></span>
                <span class="kp-badge-pill"><i class="fa fa-calendar"></i> <?php echo htmlspecialchars($jadwal['nama_tahun']); ?></span>
                <?php if ($kp_status === 'final'): ?>
                    <span class="kp-badge-pill kp-status-final"><i class="fa fa-check-circle"></i> FINAL (TERBIT)</span>
                <?php elseif ($kp_status === 'draft'): ?>
                    <span class="kp-badge-pill kp-status-draft"><i class="fa fa-pencil"></i> DRAFT (<?php echo count($details); ?> Item)</span>
                <?php else: ?>
                    <span class="kp-badge-pill kp-status-draft"><i class="fa fa-clock-o"></i> BELUM DIISI</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="kp-header-actions">
            <?php if ($kerangka && count($details) > 0): ?>
                <a href="<?php echo $print_all_url; ?>" target="_blank" class="btn btn-info btn-sm" style="border-radius:5px;">
                    <i class="fa fa-print"></i> Cetak RPP
                </a>
            <?php endif; ?>
            <a href="<?php echo $agenda_url; ?>" class="btn btn-success btn-sm" style="border-radius:5px;">
                <i class="fa fa-book"></i> Agenda Mengajar
            </a>
            <a href="<?php echo $jadwal_url; ?>" class="btn btn-default btn-sm" style="border-radius:5px; color:#333;">
                <i class="fa fa-arrow-left"></i> Kembali ke Jadwal
            </a>
        </div>
    </div>
</div>

<!-- Ringkasan & Status Kepemilikan -->
<div class="col-xs-12">
    <div class="box box-primary" style="border-radius:8px;">
        <div class="box-header with-border kp-box-header">
            <h3 class="box-title"><i class="fa fa-info-circle text-primary"></i> Informasi Kerangka Bersama</h3>
            <?php if ($can_manage && $kerangka): ?>
                <div class="kp-box-header-actions">
                    <?php if ($kp_status === 'final'): ?>
                        <form method="POST" action="<?php echo $self_url; ?>" id="form-reopen-kerangka">
                            <input type="hidden" name="reopen_kerangka" value="1">
                            <button type="button" class="btn btn-warning btn-xs" onclick="if (typeof Swal !== 'undefined') { Swal.fire({ icon: 'question', title: 'Buka Kembali ke Draft?', text: 'Buka kembali kerangka ini ke mode Draft untuk melakukan revisi?', showCancelButton: true, confirmButtonColor: '#f39c12', cancelButtonColor: '#6c757d', confirmButtonText: 'Ya, Buka Draft', cancelButtonText: 'Batal' }).then(function(r){ if (r.isConfirmed) document.getElementById('form-reopen-kerangka').submit(); }); } else if (confirm('Buka kembali kerangka ini ke mode Draft untuk melakukan revisi?')) { document.getElementById('form-reopen-kerangka').submit(); }">
                                <i class="fa fa-unlock"></i> Buka Kembali ke Draft
                            </button>
                        </form>
                    <?php elseif (count($details) > 0): ?>
                        <form method="POST" action="<?php echo $self_url; ?>" id="form-publish-top">
                            <input type="hidden" name="publish_kerangka" value="1">
                            <button type="button" class="btn btn-success btn-xs btn-trigger-publish" data-count="<?php echo count($details); ?>">
                                <i class="fa fa-check-circle"></i> Selesaikan &amp; Terbitkan Kerangka
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="box-body">
            <?php if (!$kerangka): ?>
                <div class="alert alert-warning" style="border-radius:6px;">
                    <i class="fa fa-exclamation-triangle"></i>
                    Kerangka pembelajaran untuk mata pelajaran <b><?php echo htmlspecialchars($nama_mapel); ?></b> tingkat <b><?php echo htmlspecialchars($tingkat); ?></b> pada <b><?php echo htmlspecialchars($jadwal['nama_tahun']); ?></b> belum dibuat.
                    <?php if ($can_manage): ?>
                        <br>Anda dapat mencicil pengisian rencana pertemuan dalam status <b>Draft</b>. Setelah seluruh rencana 1 semester lengkap, klik <b>Selesaikan &amp; Terbitkan Kerangka</b> agar langsung menjadi acuan bersama di menu <b>Agenda Mengajar</b>.
                    <?php endif; ?>
                </div>
            <?php elseif ($kp_status === 'draft' && $can_manage): ?>
                <div class="alert alert-warning" style="border-radius:6px;">
                    <i class="fa fa-pencil-square-o"></i>
                    <b>Status: DRAFT (<?php echo count($details); ?> pertemuan/item tersimpan).</b>
                    Kerangka ini masih dalam tahap penyusunan oleh
                    <b><?php echo $is_creator ? 'Anda' : htmlspecialchars(!empty($kerangka['nama_pembuat']) ? $kerangka['nama_pembuat'] : $kerangka['nip_pembuat']); ?></b>.
                    Selama berstatus Draft, guru lain hanya dapat melihat (tidak dapat mengubah) agar tidak bentrok.
                    <?php if (count($details) > 0): ?>
                        Setelah semua materi 1 semester lengkap, klik <b>Selesaikan &amp; Terbitkan Kerangka</b>!
                    <?php endif; ?>
                </div>
            <?php elseif ($kp_status === 'final' && $can_manage): ?>
                <div class="alert alert-success" style="border-radius:6px;">
                    <i class="fa fa-check-circle"></i>
                    <b>Status: FINAL (TERBIT)</b> — Kerangka pembelajaran 1 semester ini sudah selesai dan aktif digunakan bersama oleh seluruh guru <b><?php echo htmlspecialchars($nama_mapel); ?></b> tingkat <b><?php echo htmlspecialchars($tingkat); ?></b> di menu <b>Agenda Mengajar</b>.
                    <?php if (!empty($kerangka['published_at'])): ?>
                        <br><small>Diterbitkan pada: <?php echo htmlspecialchars(date('d-m-Y H:i', strtotime($kerangka['published_at']))); ?></small>
                    <?php endif; ?>
                </div>
            <?php elseif ($kp_status === 'draft'): ?>
                <div class="alert alert-info" style="border-radius:6px;">
                    <i class="fa fa-hourglass-half"></i>
                    Kerangka pembelajaran untuk <b><?php echo htmlspecialchars($nama_mapel); ?> - Tingkat <?php echo htmlspecialchars($tingkat); ?></b> saat ini sedang disusun (<b>Draft</b>) oleh <b><?php echo htmlspecialchars(!empty($kerangka['nama_pembuat']) ? $kerangka['nama_pembuat'] : $kerangka['nip_pembuat']); ?></b>.
                    Setelah diterbitkan menjadi <b>Final</b>, seluruh materi akan otomatis tersedia di dropdown <b>Agenda Mengajar</b> Anda.
                </div>
            <?php else: ?>
                <div class="alert alert-info" style="border-radius:6px;">
                    <i class="fa fa-lock"></i>
                    Kerangka pembelajaran 1 semester untuk <b><?php echo htmlspecialchars($nama_mapel); ?> - Tingkat <?php echo htmlspecialchars($tingkat); ?></b> sudah disusun &amp; diterbitkan oleh <b><?php echo htmlspecialchars(!empty($kerangka['nama_pembuat']) ? $kerangka['nama_pembuat'] : $kerangka['nip_pembuat']); ?></b>.
                    Silakan langsung pilih rencana/materi ini saat mengisi menu <b>Agenda Mengajar</b>.
                </div>
            <?php endif; ?>

            <div>
                <table class="table table-bordered table-condensed kp-info-table" style="margin-bottom:0;">
                    <tr>
                        <th>Mata Pelajaran</th>
                        <td><b><?php echo htmlspecialchars($nama_mapel); ?></b></td>
                        <th style="width:190px; background:#f8f9fa;">Tingkat Kelas</th>
                        <td><span class="label label-primary">Kelas <?php echo htmlspecialchars($tingkat); ?></span></td>
                    </tr>
                    <tr>
                        <th>Semester / Tahun</th>
                        <td><?php echo htmlspecialchars($jadwal['nama_tahun']); ?></td>
                        <th style="background:#f8f9fa;">Guru Pembuat Kerangka</th>
                        <td>
                            <?php if ($kerangka): ?>
                                <b><?php echo htmlspecialchars(!empty($kerangka['nama_pembuat']) ? $kerangka['nama_pembuat'] : $kerangka['nip_pembuat']); ?></b>
                            <?php else: ?>
                                <span class="text-muted"><i>Belum ada (menunggu guru pertama)</i></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Guru Mapel Terkait</th>
                        <td>
                            <?php
                            if (count($shared_teachers) > 0) {
                                $t_badges = array();
                                foreach ($shared_teachers as $t_name) {
                                    $t_badges[] = "<span class='label label-default' style='margin-right:4px; display:inline-block; margin-bottom:2px;'>" . htmlspecialchars($t_name) . "</span>";
                                }
                                echo implode(' ', $t_badges);
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <th style="background:#f8f9fa;">Kelas yang Mengacu</th>
                        <td>
                            <?php
                            if (count($shared_classes) > 0) {
                                $c_badges = array();
                                foreach ($shared_classes as $c_name) {
                                    $c_badges[] = "<span class='label label-info' style='margin-right:4px; display:inline-block; margin-bottom:2px;'>" . htmlspecialchars($c_name) . "</span>";
                                }
                                echo implode(' ', $c_badges);
                            } else {
                                echo htmlspecialchars($jadwal['nama_kelas']);
                            }
                            ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Panel Download Template / Export / Import Excel (.xlsx) -->
<?php
$tpl_excel_base = "export_template_kerangka_excel.php?jdwl=" . urlencode($jdwl_id) . "&mode=template";
$export_excel_url = "export_template_kerangka_excel.php?jdwl=" . urlencode($jdwl_id) . "&mode=export";
?>
<?php if ($can_edit_items || ($kerangka && count($details) > 0)): ?>
<div class="col-xs-12">
    <div class="box box-info" style="border-radius:8px;">
        <div class="box-header with-border kp-box-header">
            <h3 class="box-title"><i class="fa fa-file-excel-o text-success"></i> Template Kerangka Pembelajaran (Excel .xlsx)</h3>
            <div class="kp-box-header-actions">
                <?php if ($can_edit_items): ?>
                    <a href="<?php echo $tpl_excel_base; ?>" id="btn-dl-excel-tpl" class="btn btn-primary btn-xs">
                        <i class="fa fa-download"></i> Unduh Template Excel (.xlsx)
                    </a>
                <?php endif; ?>
                <?php if ($kerangka && count($details) > 0): ?>
                    <a href="<?php echo $export_excel_url; ?>" class="btn btn-info btn-xs">
                        <i class="fa fa-file-excel-o"></i> Export Excel (.xlsx)
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($can_edit_items): ?>
        <div class="box-body">
            <form method="POST" action="<?php echo $self_url; ?>" enctype="multipart/form-data" class="form-inline" id="form-import-kerangka">
                <div class="form-group" style="margin-right:10px; margin-bottom:6px;">
                    <label style="margin-right:6px;"><i class="fa fa-upload"></i> File Excel (.xlsx):</label>
                    <input type="file" name="file_excel" accept=".xlsx" class="form-control input-sm" required style="padding:3px 6px;">
                </div>
                <div class="form-group" style="margin-right:10px; margin-bottom:6px;">
                    <select name="import_mode" class="form-control input-sm">
                        <option value="append">Tambahkan ke daftar yang ada</option>
                        <option value="replace">Ganti item draft (yang belum dipakai agenda)</option>
                    </select>
                </div>
                <button type="submit" name="import_kerangka" class="btn btn-success btn-sm" style="margin-bottom:6px;">
                    <i class="fa fa-upload"></i> Import Excel (.xlsx)
                </button>
            </form>
            <small class="text-muted" style="display:block; margin-top:4px;">
                <i class="fa fa-info-circle"></i> Unduh template <b>Excel (.xlsx)</b>, isi kolom <code>CAPAIAN_PEMBELAJARAN</code>, <code>TUJUAN_PEMBELAJARAN</code>, dan <code>MATERI_PEMBELAJARAN</code> (untuk lebih dari 1 materi dalam satu pertemuan, pisahkan dengan baris baru / Alt+Enter), lalu upload kembali di sini. Nomor pertemuan diurutkan otomatis (1, 2, 3, ...).
            </small>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Form Tambah / Edit (Hanya untuk Draft oleh Pembuat / Admin / Kurikulum) -->
<?php if ($can_edit_items): ?>
<div class="col-xs-12">
    <div class="box <?php echo $edit_item ? 'box-warning' : 'box-success'; ?>" style="border-radius:8px;">
        <div class="box-header with-border">
            <h3 class="box-title">
                <?php if ($edit_item): ?>
                    <i class="fa fa-pencil text-warning"></i> Edit Rencana Pertemuan Ke-<?php echo (int)$edit_item['urutan']; ?>
                <?php else: ?>
                    <i class="fa fa-plus-circle text-success"></i> Tambah Rencana Pertemuan (Format RPP Kurikulum Merdeka)
                <?php endif; ?>
            </h3>
        </div>
        <form method="POST" action="<?php echo $self_url; ?>">
            <?php if ($edit_item): ?>
                <input type="hidden" name="id_detail" value="<?php echo (int)$edit_item['id_detail']; ?>">
            <?php endif; ?>
            <?php
            $edit_materi_rows = array('');
            if ($edit_item && isset($edit_item['materi']) && trim($edit_item['materi']) !== '') {
                $split_m = preg_split("/\r\n|\r|\n/", trim($edit_item['materi']));
                $tmp_m = array();
                foreach ($split_m as $sm) {
                    $sm_t = trim($sm);
                    if ($sm_t !== '') {
                        $tmp_m[] = $sm_t;
                    }
                }
                if (count($tmp_m) > 0) {
                    $edit_materi_rows = $tmp_m;
                }
            }
            ?>
            <div class="box-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Capaian Pembelajaran (CP)</label>
                            <textarea name="capaian_pembelajaran" id="input_cp" class="form-control" rows="2"
                                      placeholder="Tulis Capaian Pembelajaran (CP) untuk pertemuan ini..."><?php echo $edit_item ? htmlspecialchars($edit_item['capaian_pembelajaran']) : ''; ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Tujuan Pembelajaran (TP) <span class="text-danger">*</span></label>
                            <textarea name="tujuan_pembelajaran" class="form-control" rows="3" required
                                      placeholder="Contoh: Setelah mengikuti pembelajaran, siswa diharapkan mampu memahami..."><?php echo $edit_item ? htmlspecialchars($edit_item['tujuan_pembelajaran']) : ''; ?></textarea>
                            <small class="text-muted">Otomatis muncul di pilihan Agenda Mengajar.</small>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                <label style="margin-bottom:0;">Materi Pembelajaran <span class="text-danger">*</span></label>
                                <button type="button" id="btn-tambah-materi" class="btn btn-primary btn-xs">
                                    <i class="fa fa-plus"></i> Tambah Materi
                                </button>
                            </div>
                            <div id="materi-list-container">
                                <?php foreach ($edit_materi_rows as $mi_idx => $mi_val): ?>
                                    <div class="input-group materi-row" style="margin-bottom:6px;">
                                        <span class="input-group-addon materi-num" style="min-width:34px; font-weight:bold; background:#f1f5f9;"><?php echo ($mi_idx + 1); ?></span>
                                        <input type="text" name="materi[]" class="form-control" placeholder="Tulis materi pembelajaran..."
                                               value="<?php echo htmlspecialchars($mi_val, ENT_QUOTES); ?>" <?php echo ($mi_idx === 0) ? 'required' : ''; ?>>
                                        <span class="input-group-btn">
                                            <button type="button" class="btn btn-danger btn-hapus-materi" title="Hapus materi" <?php echo (count($edit_materi_rows) <= 1) ? 'disabled' : ''; ?>>
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small class="text-muted">Otomatis terisi ke kolom Materi Agenda Mengajar. Klik <b>+ Tambah Materi</b> jika lebih dari satu.</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="box-footer kp-form-footer">
                <?php if ($edit_item): ?>
                    <button type="submit" name="update_kerangka" class="btn btn-warning">
                        <i class="fa fa-save"></i> Update Item
                    </button>
                    <a href="<?php echo $self_url; ?>" class="btn btn-default">
                        Batal Edit
                    </a>
                    <small class="text-muted kp-footer-tip">
                        <i class="fa fa-info-circle"></i> Perubahan berlaku untuk pemilihan agenda berikutnya; agenda yang sudah tercatat tidak berubah.
                    </small>
                <?php else: ?>
                    <button type="submit" name="simpan_kerangka" class="btn btn-success">
                        <i class="fa fa-save"></i> Simpan ke Draft Kerangka
                    </button>
                    <small class="text-muted kp-footer-tip">
                        <i class="fa fa-lightbulb-o"></i> Anda bisa menambah banyak pertemuan terlebih dahulu, lalu klik <b>Selesaikan &amp; Terbitkan</b> jika sudah lengkap.
                    </small>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Daftar Kerangka Pembelajaran -->
<div class="col-xs-12">
    <div class="box box-default" style="border-radius:8px;">
        <div class="box-header with-border kp-box-header">
            <h3 class="box-title">
                <i class="fa fa-table text-info"></i> Daftar Rencana Pembelajaran (<?php echo count($details); ?> Pertemuan/Item)
            </h3>
            <div class="kp-box-header-actions">
                <?php if (count($details) > 0): ?>
                    <button type="button" class="btn btn-info btn-sm" id="btn-open-preview-rpp" data-toggle="modal" data-target="#modalPreviewCP">
                        <i class="fa fa-eye"></i> Preview RPP
                    </button>
                <?php endif; ?>
                <?php if ($can_manage && $kerangka && $kp_status === 'draft' && count($details) > 0): ?>
                    <form method="POST" action="<?php echo $self_url; ?>" id="form-publish-bottom">
                        <input type="hidden" name="publish_kerangka" value="1">
                        <button type="button" class="btn btn-success btn-sm btn-trigger-publish" data-count="<?php echo count($details); ?>">
                            <i class="fa fa-check-circle"></i> Selesaikan &amp; Terbitkan Kerangka
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <div class="box-body">
            <div>
                <table class="table table-bordered table-striped table-hover kp-list-table">
                    <thead style="background-color:#f1f3f5;">
                        <tr>
                            <th style="width:60px; text-align:center;">Pert.</th>
                            <th style="width:25%;">Capaian Pembelajaran (CP)</th>
                            <th style="width:27%;">Tujuan Pembelajaran (TP)</th>
                            <th style="width:28%;">Materi</th>
                            <th style="width:85px; text-align:center;">Dipakai</th>
                            <th style="width:140px; text-align:center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($details) == 0): ?>
                            <tr>
                                <td colspan="6" style="text-align:center; color:#888; padding:20px;">
                                    Belum ada item kerangka pembelajaran.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($details as $dt): ?>
                                <?php
                                $jml_use = (int)$dt['jml_digunakan'];
                                $has_rpp_extra = (
                                    trim($dt['kegiatan_pendahuluan']) !== '' ||
                                    trim($dt['kegiatan_inti']) !== '' ||
                                    trim($dt['kegiatan_penutup']) !== '' ||
                                    trim($dt['alat_media']) !== '' ||
                                    trim($dt['sumber_belajar']) !== ''
                                );
                                $print_item_url = $print_all_url . "&id_detail=" . (int)$dt['id_detail'];
                                ?>
                                <tr>
                                    <td class="kp-td-pert" style="text-align:center; vertical-align:top;">
                                        <span class="badge bg-blue"><?php echo (int)$dt['urutan']; ?></span>
                                    </td>
                                    <td data-label="Capaian Pembelajaran (CP)" style="vertical-align:top;">
                                        <?php echo trim($dt['capaian_pembelajaran']) !== '' ? nl2br(htmlspecialchars($dt['capaian_pembelajaran'])) : '<span class="text-muted">-</span>'; ?>
                                        <?php if (trim($dt['indikator']) !== ''): ?>
                                            <div style="margin-top:5px; padding-top:4px; border-top:1px dotted #ccc;">
                                                <small><b>Indikator:</b><br><?php echo nl2br(htmlspecialchars($dt['indikator'])); ?></small>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Tujuan Pembelajaran (TP)" style="vertical-align:top;">
                                        <?php echo nl2br(htmlspecialchars($dt['tujuan_pembelajaran'])); ?>
                                    </td>
                                    <td data-label="Materi" style="vertical-align:top;">
                                        <?php echo nl2br(htmlspecialchars($dt['materi'])); ?>
                                        <?php if (trim($dt['strategi_pembelajaran']) !== ''): ?>
                                            <div style="margin-top:4px;">
                                                <span class="label label-info"><i class="fa fa-lightbulb-o"></i> <?php echo htmlspecialchars($dt['strategi_pembelajaran']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($has_rpp_extra): ?>
                                            <div style="margin-top:4px;">
                                                <span class="label label-success" style="font-weight:normal;"><i class="fa fa-check"></i> Format RPP Lengkap</span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (trim($dt['keterangan']) !== ''): ?>
                                            <div style="margin-top:4px;">
                                                <small class="text-muted"><i class="fa fa-sticky-note-o"></i> <?php echo htmlspecialchars($dt['keterangan']); ?></small>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Dipakai" style="text-align:center; vertical-align:top;">
                                        <?php if ($jml_use > 0): ?>
                                            <span class="label label-success"><?php echo $jml_use; ?> agenda</span>
                                        <?php else: ?>
                                            <span class="label label-default">0 agenda</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="kp-td-aksi" style="text-align:center; vertical-align:top; white-space:nowrap;">
                                        <a href="<?php echo $print_item_url; ?>" target="_blank"
                                           class="btn btn-info btn-xs" title="Lihat / Cetak RPP">
                                            <i class="fa fa-print"></i>
                                        </a>
                                        <?php if ($can_edit_items): ?>
                                            <a href="<?php echo $self_url . '&act=edit&id_detail=' . (int)$dt['id_detail']; ?>"
                                               class="btn btn-warning btn-xs" title="Edit Item">
                                                <i class="fa fa-pencil"></i> Edit
                                            </a>
                                            <?php if ($jml_use > 0): ?>
                                                <a href="javascript:void(0)"
                                                   onclick="Swal.fire('Tidak Dapat Dihapus', 'Item ini sudah digunakan pada <?php echo $jml_use; ?> agenda mengajar. Gunakan tombol Edit jika perlu memperbarui.', 'warning');"
                                                   class="btn btn-danger btn-xs" title="Sudah dipakai di agenda">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="<?php echo $self_url . '&hapus=' . (int)$dt['id_detail']; ?>"
                                                   onclick="return confirm('Yakin ingin menghapus item kerangka pembelajaran ini?');"
                                                   class="btn btn-danger btn-xs" title="Hapus Item">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview Format PDF (RPP) -->
<?php if (count($details) > 0):
    $preview_embed_url = $print_all_url . "&embed=1";
?>
<div class="modal fade" id="modalPreviewCP" tabindex="-1" role="dialog" aria-labelledby="modalPreviewCPLabel">
    <div class="modal-dialog kp-modal-dialog" role="document">
        <div class="modal-content" style="border-radius:8px; overflow:hidden; background:#323639;">
            <div class="modal-header kp-modal-header-bar" style="background:#323639; color:#fff; border-bottom:1px solid #4a4e52; padding:10px 14px;">
                <h4 class="modal-title" id="modalPreviewCPLabel" style="font-size:14px; font-weight:600; margin:0;">
                    <i class="fa fa-file-text-o"></i> Preview RPP — <?php echo htmlspecialchars($nama_mapel); ?> (Kelas <?php echo htmlspecialchars($tingkat); ?> &bull; <?php echo count($details); ?> Pertemuan)
                </h4>
                <div class="kp-modal-header-actions">
                    <button type="button" class="btn btn-primary btn-xs" id="btn-print-preview-iframe">
                        <i class="fa fa-print"></i> Cetak / Simpan PDF
                    </button>
                    <a href="<?php echo $print_all_url; ?>" target="_blank" class="btn btn-default btn-xs">
                        <i class="fa fa-external-link"></i> Tab Baru
                    </a>
                    <button type="button" class="btn btn-danger btn-xs" data-dismiss="modal" aria-label="Tutup">
                        <i class="fa fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="modal-body kp-modal-body-iframe" style="padding:0; background:#525659; height:76vh;">
                <iframe id="iframePreviewRPP" data-src="<?php echo $preview_embed_url; ?>" src="<?php echo $preview_embed_url; ?>" style="width:100%; height:100%; border:none; display:block; background:#525659;"></iframe>
            </div>
            <div class="modal-footer" style="background:#323639; border-top:1px solid #4a4e52; padding:8px 16px;">
                <button type="button" class="btn btn-default btn-xs" data-dismiss="modal">
                    <i class="fa fa-times"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
(function() {
    var btnOpenPrev = document.getElementById('btn-open-preview-rpp');
    var iframePrev = document.getElementById('iframePreviewRPP');
    var btnPrintIframe = document.getElementById('btn-print-preview-iframe');
    if (btnOpenPrev && iframePrev) {
        btnOpenPrev.addEventListener('click', function() {
            var srcUrl = iframePrev.getAttribute('data-src');
            if (srcUrl) {
                iframePrev.src = srcUrl + '&_t=' + Date.now();
            }
        });
    }
    if (btnPrintIframe && iframePrev) {
        btnPrintIframe.addEventListener('click', function() {
            if (iframePrev.contentWindow) {
                iframePrev.contentWindow.focus();
                iframePrev.contentWindow.print();
            }
        });
    }
    var materiContainer = document.getElementById('materi-list-container');
    var btnTambahMateri = document.getElementById('btn-tambah-materi');

    function updateMateriRowsState() {
        if (!materiContainer) return;
        var rows = materiContainer.querySelectorAll('.materi-row');
        for (var r = 0; r < rows.length; r++) {
            var numEl = rows[r].querySelector('.materi-num');
            var delBtn = rows[r].querySelector('.btn-hapus-materi');
            var inpEl = rows[r].querySelector('input[name="materi[]"]');
            if (numEl) numEl.textContent = (r + 1);
            if (delBtn) delBtn.disabled = (rows.length <= 1);
            if (inpEl) {
                if (r === 0) {
                    inpEl.setAttribute('required', 'required');
                } else {
                    inpEl.removeAttribute('required');
                }
            }
        }
    }

    if (btnTambahMateri && materiContainer) {
        btnTambahMateri.addEventListener('click', function() {
            var rowDiv = document.createElement('div');
            rowDiv.className = 'input-group materi-row';
            rowDiv.style.marginBottom = '6px';
            rowDiv.innerHTML = '<span class="input-group-addon materi-num" style="min-width:34px; font-weight:bold; background:#f1f5f9;"></span>'
                             + '<input type="text" name="materi[]" class="form-control" placeholder="Tulis materi pembelajaran...">'
                             + '<span class="input-group-btn">'
                             + '<button type="button" class="btn btn-danger btn-hapus-materi" title="Hapus materi"><i class="fa fa-trash"></i></button>'
                             + '</span>';
            materiContainer.appendChild(rowDiv);
            updateMateriRowsState();
            var newInput = rowDiv.querySelector('input[name="materi[]"]');
            if (newInput) newInput.focus();
        });

        materiContainer.addEventListener('click', function(e) {
            var delBtn = e.target.closest ? e.target.closest('.btn-hapus-materi') : null;
            if (!delBtn || delBtn.disabled) return;
            var row = delBtn.closest('.materi-row');
            if (row && materiContainer.querySelectorAll('.materi-row').length > 1) {
                row.parentNode.removeChild(row);
                updateMateriRowsState();
            }
        });
    }

    var publishBtns = document.querySelectorAll('.btn-trigger-publish');
    for (var i = 0; i < publishBtns.length; i++) {
        publishBtns[i].addEventListener('click', function() {
            var form = this.closest('form');
            var count = parseInt(this.getAttribute('data-count') || '0', 10);
            var isFew = (count < 4);
            var title = isFew ? 'Jumlah Pertemuan Masih Sedikit!' : 'Selesaikan & Terbitkan?';
            var html = isFew
                ? 'Saat ini baru terisi <b>' + count + ' pertemuan/item</b>.<br>Yakin ini sudah cukup untuk 1 semester? Setelah diterbitkan, tombol di Jadwal Mengajar akan hilang dan materi langsung tampil di Agenda Mengajar semua guru mapel tingkat ini.'
                : 'Kerangka berisi <b>' + count + ' pertemuan/item</b>.<br>Setelah diterbitkan, tombol di Jadwal Mengajar akan hilang dan materi langsung dipakai bersama di Agenda Mengajar.';

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: isFew ? 'warning' : 'question',
                    title: title,
                    html: html,
                    showCancelButton: true,
                    confirmButtonColor: '#00a65a',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: '<i class="fa fa-check"></i> Ya, Terbitkan Sekarang',
                    cancelButtonText: 'Kembali Lengkapi',
                    reverseButtons: true
                }).then(function(res) {
                    if (res.isConfirmed && form) {
                        form.submit();
                    }
                });
            } else {
                if (confirm(title + ' (' + count + ' item). Lanjutkan?')) {
                    if (form) form.submit();
                }
            }
        });
    }
})();
</script>
