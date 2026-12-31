<?php
if (!function_exists('pkl_esc')) {
    function pkl_esc($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES);
    }
}

if ($_GET['act'] == '') { ?>

    <?php
    $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
    $tahun_terbaru = mysql_fetch_array($tahun);
    mysql_data_seek($tahun, 0);

    $tahun_dipilih = isset($_GET['tahun']) && $_GET['tahun'] != ''
        ? mysql_real_escape_string($_GET['tahun'])
        : $tahun_terbaru['id_tahun_akademik'];
    ?>

    <div class="col-xs-12">
        <div class="box">
            <div class="box-header">
                <h3 class="box-title">Kelompok PKL</h3>

                <?php if ($_SESSION['level'] != 'kepala') { ?>
                    <a class='pull-right btn btn-primary btn-sm' href='index.php?view=master_kelompok_pkl&act=tambah'>
                        Tambahkan Data
                    </a>
                <?php } ?>

                <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
                    <input type="hidden" name="view" value="master_kelompok_pkl">

                    <select name='tahun' style='padding:4px' onchange='this.form.submit()'>
                        <option value=''>- Pilih Tahun Akademik -</option>
                        <?php
                        while ($k = mysql_fetch_array($tahun)) {
                            $selected = ($tahun_dipilih == $k['id_tahun_akademik']) ? 'selected' : '';
                            echo "<option value='" . $k['id_tahun_akademik'] . "' $selected>" . pkl_esc($k['nama_tahun']) . "</option>";
                        }
                        ?>
                    </select>
                </form>
            </div>

            <div class="box-body">
                <?php
                if (isset($_GET['hapus'])) {
                    $hapus_id = (int) $_GET['hapus'];
                    mysql_query("DELETE FROM rb_kelompok_pkl WHERE id_kelompok_pkl='" . $hapus_id . "'");
                    echo "<script>document.location='index.php?view=master_kelompok_pkl';</script>";
                    exit;
                }

                // Ambil kelompok pada tahun terpilih (Parent + Child yang terkait) tanpa correlated subquery
                $tampil = mysql_query("SELECT k.*,
                    j.nama_jurusan,
                    g.nama_guru,
                    c.nama_kelas,
                    im.nama_perusahaan,
                    ta.nama_tahun,
                    COALESCE(ak_cnt.jumlah_siswa, 0) AS jumlah_siswa
                FROM rb_kelompok_pkl k
                LEFT JOIN rb_jurusan j ON k.id_jurusan = j.kode_jurusan
                LEFT JOIN industri_mitra im ON k.tempat_pkl = im.id_industri_mitra
                LEFT JOIN rb_guru g ON k.nip_guru_pembimbing = g.nip
                LEFT JOIN rb_kelas c ON k.kode_kelas = c.kode_kelas
                LEFT JOIN rb_tahun_akademik ta ON k.id_tahun_akademik = ta.id_tahun_akademik
                LEFT JOIN (
                    SELECT kelompok_id, COUNT(*) AS jumlah_siswa
                    FROM rb_anggota_kelompok_pkl
                    GROUP BY kelompok_id
                ) ak_cnt ON ak_cnt.kelompok_id = k.id_kelompok_pkl
                WHERE k.id_tahun_akademik = '$tahun_dipilih'
                ORDER BY k.id_kelompok_pkl DESC");

                $parents = array();
                $children_by_parent = array();
                $parent_ids = array();

                while ($r = mysql_fetch_array($tampil)) {
                    $parents[] = $r;
                    $parent_ids[] = (int) $r['id_kelompok_pkl'];
                }

                // Ambil SEMUA child (sub semester) milik parent-parent di atas meskipun beda tahun akademik (mis. Ganjil -> Genap)
                if (count($parent_ids) > 0) {
                    $in_parents = implode(',', $parent_ids);
                    $q_ch_all = mysql_query("SELECT k.*,
                        g.nama_guru,
                        im.nama_perusahaan,
                        ta.nama_tahun,
                        COALESCE(ak_cnt.jumlah_siswa, 0) AS jumlah_siswa
                    FROM rb_kelompok_pkl k
                    LEFT JOIN industri_mitra im ON k.tempat_pkl = im.id_industri_mitra
                    LEFT JOIN rb_guru g ON k.nip_guru_pembimbing = g.nip
                    LEFT JOIN rb_tahun_akademik ta ON k.id_tahun_akademik = ta.id_tahun_akademik
                    LEFT JOIN (
                        SELECT kelompok_id, COUNT(*) AS jumlah_siswa
                        FROM rb_anggota_kelompok_pkl
                        GROUP BY kelompok_id
                    ) ak_cnt ON ak_cnt.kelompok_id = k.id_kelompok_pkl
                    WHERE k.parent_kelompok_id IN (" . $in_parents . ")
                    ORDER BY k.id_tahun_akademik ASC, k.id_kelompok_pkl ASC");
                    if ($q_ch_all) {
                        while ($ch = mysql_fetch_array($q_ch_all)) {
                            $pid = (int) $ch['parent_kelompok_id'];
                            if (!isset($children_by_parent[$pid])) {
                                $children_by_parent[$pid] = array();
                            }
                            $children_by_parent[$pid][] = $ch;
                        }
                    }
                }
                ?>
                <div class="row" style="margin-bottom:10px;">
                    <div class="col-sm-6"></div>
                    <div class="col-sm-6 text-right">
                        <label style="font-weight:normal; margin-bottom:0;">
                            Search:
                            <input type="search" id="searchKelompokPkl" class="form-control input-sm" placeholder="Cari tempat PKL, instruktur, guru..." style="display:inline-block; width:240px; margin-left:6px;">
                        </label>
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="tableKelompokPkl" class="table table-bordered table-hover">
                        <thead>
                            <tr>
                                <th style='width:45px'>No</th>
                                <th>Tempat PKL / Struktur Semester</th>
                                <th style='width:95px'>Mulai</th>
                                <th style='width:95px'>Selesai</th>
                                <th>Instruktur</th>
                                <th>Guru Pembimbing</th>
                                <th>Tahun Ajaran</th>
                                <?php if ($_SESSION['level'] != 'kepala') { ?>
                                    <th style='width:80px' class='text-center'>Action</th>
                                <?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            if (count($parents) === 0) {
                                $colspan = ($_SESSION['level'] != 'kepala') ? 8 : 7;
                                echo "<tr><td colspan='$colspan' class='text-center text-muted'>Tidak ada data kelompok PKL pada tahun akademik ini.</td></tr>";
                            }
                            foreach ($parents as $r) {
                                $rid = (int) $r['id_kelompok_pkl'];
                                $has_children = isset($children_by_parent[$rid]) && count($children_by_parent[$rid]) > 0;
                                $is_child = !empty($r['parent_kelompok_id']);

                                $status_badge = '';
                                if ($has_children) {
                                    $status_badge .= " <span class='label label-success' title='Sudah dilanjutkan ke semester berikutnya'><i class='fa fa-arrow-circle-right'></i> Dilanjutkan</span>";
                                }
                                if ($is_child) {
                                    $status_badge .= " <span class='label label-info'><i class='fa fa-level-up fa-rotate-90'></i> Dilanjutkan</span>";
                                } elseif ($has_children) {
                                    $status_badge .= " <span class='label label-primary'>Parent</span>";
                                }

                                echo "<tr data-group-id='" . $rid . "' data-row-type='parent'>
                                    <td>$no</td>
                                    <td><strong>" . pkl_esc($r['nama_perusahaan']) . "</strong>" . $status_badge . "</td>
                                    <td>" . $r['mulai_pkl'] . "</td>
                                    <td>" . $r['selesai_pkl'] . "</td>
                                    <td>" . pkl_esc($r['nama_instruktur_pkl']) . "</td>
                                    <td>" . pkl_esc($r['nama_guru']) . "</td>
                                    <td>" . pkl_esc($r['nama_tahun']) . "</td>";

                                if ($_SESSION['level'] != 'kepala') {
                                    echo "<td class='text-center'>
                                        <a class='btn btn-success btn-xs' title='Edit Data' href='index.php?view=master_kelompok_pkl&act=edit&id=" . $rid . "'>
                                            <span class='glyphicon glyphicon-edit'></span>
                                        </a>
                                        <a class='btn btn-danger btn-xs' title='Delete Data' href='index.php?view=master_kelompok_pkl&hapus=" . $rid . "' onclick=\"return confirm('Yakin ingin menghapus data ini?')\">
                                            <span class='glyphicon glyphicon-remove'></span>
                                        </a>
                                    </td>";
                                }
                                echo "</tr>";

                                // Tampilkan baris Child (Sub Semester) tepat di bawah Parent dengan indentasi tree
                                if ($has_children) {
                                    foreach ($children_by_parent[$rid] as $ch) {
                                        $cid = (int) $ch['id_kelompok_pkl'];
                                        echo "<tr data-group-id='" . $rid . "' data-row-type='child' style='background:#f4f8ff;'>
                                            <td class='text-center text-muted'><i class='fa fa-level-up fa-rotate-90 text-primary'></i></td>
                                            <td style='padding-left:28px;'>
                                                <span style='color:#3c8dbc; margin-right:6px;'>&#8627;</span>
                                                " . pkl_esc($ch['nama_perusahaan']) . "
                                                <span class='label label-info' style='margin-left:4px;'><i class='fa fa-link'></i> Lanjutan</span>
                                            </td>
                                            <td>" . $ch['mulai_pkl'] . "</td>
                                            <td>" . $ch['selesai_pkl'] . "</td>
                                            <td>" . pkl_esc($ch['nama_instruktur_pkl']) . "</td>
                                            <td>" . pkl_esc($ch['nama_guru']) . "</td>
                                            <td>" . pkl_esc($ch['nama_tahun']) . "</td>";

                                        if ($_SESSION['level'] != 'kepala') {
                                            echo "<td class='text-center'>
                                                <a class='btn btn-success btn-xs' title='Edit Sub Semester' href='index.php?view=master_kelompok_pkl&act=edit&id=" . $cid . "'>
                                                    <span class='glyphicon glyphicon-edit'></span>
                                                </a>
                                                <a class='btn btn-danger btn-xs' title='Delete Sub Semester' href='index.php?view=master_kelompok_pkl&hapus=" . $cid . "' onclick=\"return confirm('Yakin ingin menghapus sub semester ini?')\">
                                                    <span class='glyphicon glyphicon-remove'></span>
                                                </a>
                                            </td>";
                                        }
                                        echo "</tr>";
                                    }
                                }

                                $no++;
                            }
                            ?>
                            <tr id="kelompokSearchEmpty" style="display:none;">
                                <td colspan="<?php echo ($_SESSION['level'] != 'kepala') ? 8 : 7; ?>" class="text-center text-muted">Data kelompok PKL tidak ditemukan.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <script>
                    (function () {
                        var input = document.getElementById('searchKelompokPkl');
                        var table = document.getElementById('tableKelompokPkl');
                        var emptyRow = document.getElementById('kelompokSearchEmpty');
                        if (!input || !table) return;

                        input.addEventListener('input', function () {
                            var q = this.value.toLowerCase().trim();
                            var rows = table.querySelectorAll('tbody tr[data-group-id]');
                            var groups = {};
                            var i, row, gid, text;

                            for (i = 0; i < rows.length; i++) {
                                row = rows[i];
                                gid = row.getAttribute('data-group-id');
                                if (!groups[gid]) {
                                    groups[gid] = { rows: [], matched: false };
                                }
                                groups[gid].rows.push(row);
                                text = (row.textContent || row.innerText || '').toLowerCase();
                                if (q === '' || text.indexOf(q) !== -1) {
                                    groups[gid].matched = true;
                                }
                            }

                            var visibleGroups = 0;
                            for (gid in groups) {
                                if (!groups.hasOwnProperty(gid)) continue;
                                var show = groups[gid].matched;
                                if (show) visibleGroups++;
                                for (i = 0; i < groups[gid].rows.length; i++) {
                                    groups[gid].rows[i].style.display = show ? '' : 'none';
                                }
                            }

                            if (emptyRow) {
                                emptyRow.style.display = (visibleGroups === 0 && rows.length > 0) ? '' : 'none';
                            }
                        });
                    })();
                </script>
            </div>
        </div>
    </div>

<?php
} elseif ($_GET['act'] == 'edit') {
    $current_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    $lanjut_error = '';
    $lanjut_success = isset($_GET['msg']) && $_GET['msg'] == 'lanjut_ok'
        ? 'Berhasil melanjutkan kelompok ke semester baru (Child / Sub Semester). Data absensi dan jurnal siswa tetap terhubung dengan kelompok induk.'
        : '';

    if (isset($_POST['update'])) {
        $upd_id = (int) $_POST['id'];
        $upd_tempat = mysql_real_escape_string($_POST['tempat_pkl']);
        $upd_mulai = mysql_real_escape_string($_POST['mulai_pkl']);
        $upd_selesai = mysql_real_escape_string($_POST['selesai_pkl']);
        $upd_instruktur = mysql_real_escape_string($_POST['nama_instruktur_pkl']);
        $upd_guru = mysql_real_escape_string($_POST['nip_guru_pembimbing']);
        $upd_tahun = mysql_real_escape_string($_POST['id_tahun_akademik']);

        mysql_query("UPDATE rb_kelompok_pkl SET
                tempat_pkl='" . $upd_tempat . "',
                mulai_pkl='" . $upd_mulai . "',
                selesai_pkl='" . $upd_selesai . "',
                nama_instruktur_pkl='" . $upd_instruktur . "',
                nip_guru_pembimbing='" . $upd_guru . "',
                id_tahun_akademik='" . $upd_tahun . "'
            WHERE id_kelompok_pkl='" . $upd_id . "'")
            or die(mysql_error());

        echo "<script>document.location='index.php?view=master_kelompok_pkl';</script>";
        exit;
    }

    // Proses tombol "Lanjutkan Kelompok Semester" (membuat child sub semester baru dengan parent_kelompok_id)
    if (isset($_POST['lanjutkan_kelompok'])) {
        $source_id = (int) $_POST['source_kelompok_id'];
        $target_tahun = (int) $_POST['target_tahun_akademik'];
        $mulai_baru = isset($_POST['lanjut_mulai_pkl']) ? trim($_POST['lanjut_mulai_pkl']) : '';
        $selesai_baru = isset($_POST['lanjut_selesai_pkl']) ? trim($_POST['lanjut_selesai_pkl']) : '';
        $instruktur_baru = isset($_POST['lanjut_instruktur_pkl']) ? trim($_POST['lanjut_instruktur_pkl']) : '';
        $guru_baru = isset($_POST['lanjut_nip_guru']) ? trim($_POST['lanjut_nip_guru']) : '';
        $konfirmasi = isset($_POST['konfirmasi_lanjut']) && $_POST['konfirmasi_lanjut'] == '1';
        $nisn_selected = isset($_POST['nisn']) && is_array($_POST['nisn']) ? $_POST['nisn'] : array();

        $clean_nisn = array();
        foreach ($nisn_selected as $n_val) {
            $n_trim = trim($n_val);
            if ($n_trim !== '' && !in_array($n_trim, $clean_nisn)) {
                $clean_nisn[] = $n_trim;
            }
        }

        $q_src = mysql_query("SELECT * FROM rb_kelompok_pkl WHERE id_kelompok_pkl='" . $source_id . "' LIMIT 1");
        $src_row = $q_src ? mysql_fetch_array($q_src) : false;

        if (!$src_row) {
            $lanjut_error = 'Kelompok induk tidak ditemukan.';
        } elseif (!$konfirmasi) {
            $lanjut_error = 'Centang kotak konfirmasi verifikasi terlebih dahulu sebelum melanjutkan kelompok.';
        } elseif ($target_tahun <= 0) {
            $lanjut_error = 'Pilih semester / tahun akademik tujuan.';
        } elseif ($target_tahun == (int) $src_row['id_tahun_akademik']) {
            $lanjut_error = 'Semester tujuan tidak boleh sama dengan semester asal kelompok ini.';
        } elseif ($mulai_baru === '' || $selesai_baru === '' || $selesai_baru <= $mulai_baru) {
            $lanjut_error = 'Tanggal selesai lanjutan harus lebih besar dari tanggal mulai.';
        } elseif (count($clean_nisn) === 0) {
            $lanjut_error = 'Pilih minimal 1 siswa yang melanjutkan PKL.';
        } else {
            $q_dup = mysql_query("SELECT 1 FROM rb_kelompok_pkl WHERE parent_kelompok_id='" . $source_id . "' AND id_tahun_akademik='" . $target_tahun . "' LIMIT 1");
            if ($q_dup && mysql_num_rows($q_dup) > 0) {
                $lanjut_error = 'Kelompok ini sudah pernah dilanjutkan ke semester tujuan tersebut.';
            } else {
                $valid_src_map = array();
                $q_src_mem = mysql_query("SELECT ak.nisn
                    FROM rb_anggota_kelompok_pkl ak
                    WHERE ak.kelompok_id='" . $source_id . "'");
                while ($m_row = mysql_fetch_array($q_src_mem)) {
                    $valid_src_map[$m_row['nisn']] = true;
                }
                if (count($valid_src_map) === 0 && !empty($src_row['tempat_pkl'])) {
                    $q_pt_mem = mysql_query("SELECT DISTINCT ak.nisn
                        FROM rb_anggota_kelompok_pkl ak
                        JOIN rb_kelompok_pkl kp ON ak.kelompok_id = kp.id_kelompok_pkl
                        WHERE kp.tempat_pkl='" . (int) $src_row['tempat_pkl'] . "'");
                    while ($pm_row = mysql_fetch_array($q_pt_mem)) {
                        $valid_src_map[$pm_row['nisn']] = true;
                    }
                }

                $invalid_found = false;
                foreach ($clean_nisn as $cn) {
                    if (!isset($valid_src_map[$cn])) {
                        $invalid_found = true;
                        break;
                    }
                }

                if ($invalid_found) {
                    $lanjut_error = 'Terdapat data siswa yang tidak berasal dari kelompok asal ini.';
                } else {
                    $conflict_names = array();
                    $escaped_list = array();
                    foreach ($clean_nisn as $cn) {
                        $escaped_list[] = "'" . mysql_real_escape_string($cn) . "'";
                    }
                    $in_sql = implode(',', $escaped_list);

                    $q_conf = mysql_query("SELECT COALESCE(s.nama, ak.nisn) AS nama, ak.nisn
                        FROM rb_anggota_kelompok_pkl ak
                        JOIN rb_kelompok_pkl kp ON ak.kelompok_id = kp.id_kelompok_pkl
                        LEFT JOIN rb_siswa s ON ak.nisn = s.nisn
                        WHERE kp.id_tahun_akademik = '" . $target_tahun . "'
                        AND ak.nisn IN (" . $in_sql . ")");
                    while ($cf = mysql_fetch_array($q_conf)) {
                        $conflict_names[] = $cf['nama'] . ' (' . $cf['nisn'] . ')';
                    }

                    if (count($conflict_names) > 0) {
                        $lanjut_error = 'Gagal melanjutkan: siswa berikut sudah terdaftar pada semester tujuan: ' . implode(', ', $conflict_names) . '.';
                    } else {
                        $ins_kode_kelas = ($src_row['kode_kelas'] !== null && $src_row['kode_kelas'] !== '')
                            ? "'" . mysql_real_escape_string($src_row['kode_kelas']) . "'"
                            : "NULL";
                        $ins_id_jurusan = ($src_row['id_jurusan'] !== null && $src_row['id_jurusan'] !== '')
                            ? "'" . mysql_real_escape_string($src_row['id_jurusan']) . "'"
                            : "NULL";
                        $ins_tempat = (int) $src_row['tempat_pkl'];
                        $ins_mulai = mysql_real_escape_string($mulai_baru);
                        $ins_selesai = mysql_real_escape_string($selesai_baru);
                        $ins_instruktur = mysql_real_escape_string($instruktur_baru !== '' ? $instruktur_baru : $src_row['nama_instruktur_pkl']);
                        $ins_guru = mysql_real_escape_string($guru_baru !== '' ? $guru_baru : $src_row['nip_guru_pembimbing']);
                        $created_at = date('Y-m-d');

                        $ok_insert = mysql_query("INSERT INTO rb_kelompok_pkl
                            (kode_kelas, id_jurusan, tempat_pkl, mulai_pkl, selesai_pkl, nama_instruktur_pkl, nip_guru_pembimbing, id_tahun_akademik, parent_kelompok_id, created_at)
                            VALUES
                            ($ins_kode_kelas, $ins_id_jurusan, '$ins_tempat', '$ins_mulai', '$ins_selesai', '$ins_instruktur', '$ins_guru', '$target_tahun', '$source_id', '$created_at')");

                        if (!$ok_insert) {
                            $lanjut_error = 'Gagal membuat sub semester baru: ' . mysql_error();
                        } else {
                            $new_kelompok_id = (int) mysql_insert_id();
                            // Batch multi-row INSERT agar jauh lebih cepat saat menyalin banyak siswa
                            $values_sql = array();
                            foreach ($clean_nisn as $cn) {
                                $esc_nisn = mysql_real_escape_string($cn);
                                $values_sql[] = "('$new_kelompok_id', '$esc_nisn', NOW(), NOW())";
                            }
                            $all_members_ok = mysql_query("INSERT INTO rb_anggota_kelompok_pkl (kelompok_id, nisn, created_at, updated_at) VALUES " . implode(', ', $values_sql));

                            if (!$all_members_ok) {
                                $lanjut_error = 'Kelompok berhasil dibuat namun sebagian anggota gagal disalin.';
                            } else {
                                echo "<script>document.location='index.php?view=master_kelompok_pkl&act=edit&id=" . $new_kelompok_id . "&msg=lanjut_ok';</script>";
                                exit;
                            }
                        }
                    }
                }
            }
        }
    }

    $edit = mysql_query("SELECT k.*, im.nama_perusahaan, ta.nama_tahun
        FROM rb_kelompok_pkl k
        LEFT JOIN industri_mitra im ON k.tempat_pkl = im.id_industri_mitra
        LEFT JOIN rb_tahun_akademik ta ON k.id_tahun_akademik = ta.id_tahun_akademik
        WHERE k.id_kelompok_pkl='" . $current_id . "'");
    $s = mysql_fetch_array($edit);

    // Info Parent (Induk) jika sedang membuka Child
    $parent_info = null;
    if (!empty($s['parent_kelompok_id'])) {
        $q_parent = mysql_query("SELECT k.id_kelompok_pkl, k.mulai_pkl, k.selesai_pkl, ta.nama_tahun, im.nama_perusahaan,
            (SELECT COUNT(*) FROM rb_anggota_kelompok_pkl ak WHERE ak.kelompok_id = k.id_kelompok_pkl) AS jml_siswa
            FROM rb_kelompok_pkl k
            LEFT JOIN rb_tahun_akademik ta ON k.id_tahun_akademik = ta.id_tahun_akademik
            LEFT JOIN industri_mitra im ON k.tempat_pkl = im.id_industri_mitra
            WHERE k.id_kelompok_pkl='" . (int) $s['parent_kelompok_id'] . "' LIMIT 1");
        if ($q_parent) {
            $parent_info = mysql_fetch_array($q_parent);
        }
    }

    // Daftar Child (Sub Semester) yang menginduk ke kelompok ini
    $children_rows = array();
    $already_targets = array();
    $q_children = mysql_query("SELECT k.*, ta.nama_tahun, g.nama_guru,
        COALESCE(ak_cnt.jml_siswa, 0) AS jml_siswa
        FROM rb_kelompok_pkl k
        LEFT JOIN rb_tahun_akademik ta ON k.id_tahun_akademik = ta.id_tahun_akademik
        LEFT JOIN rb_guru g ON k.nip_guru_pembimbing = g.nip
        LEFT JOIN (
            SELECT kelompok_id, COUNT(*) AS jml_siswa
            FROM rb_anggota_kelompok_pkl
            GROUP BY kelompok_id
        ) ak_cnt ON ak_cnt.kelompok_id = k.id_kelompok_pkl
        WHERE k.parent_kelompok_id='" . $current_id . "'
        ORDER BY k.id_tahun_akademik ASC, k.id_kelompok_pkl ASC");
    if ($q_children) {
        while ($ch = mysql_fetch_array($q_children)) {
            $children_rows[] = $ch;
            $already_targets[] = (int) $ch['id_tahun_akademik'];
        }
    }

    // Ambil anggota siswa dari rb_anggota_kelompok_pkl (kelompok ini; jika kosong, ambil siswa di PT yang sama)
    $source_members = array();
    $member_nisns = array();
    $q_members = mysql_query("SELECT ak.nisn, COALESCE(s.nama, ak.nisn) AS nama, kl.nama_kelas
        FROM rb_anggota_kelompok_pkl ak
        LEFT JOIN rb_siswa s ON ak.nisn = s.nisn
        LEFT JOIN rb_kelas kl ON s.kode_kelas = kl.kode_kelas
        WHERE ak.kelompok_id='" . $current_id . "'
        ORDER BY nama ASC");
    if ($q_members) {
        while ($mb = mysql_fetch_array($q_members)) {
            $source_members[] = $mb;
            $member_nisns[] = "'" . mysql_real_escape_string($mb['nisn']) . "'";
        }
    }
    if (count($source_members) === 0 && !empty($s['tempat_pkl'])) {
        $q_pt_members = mysql_query("SELECT ak.nisn, COALESCE(s.nama, ak.nisn) AS nama, kl.nama_kelas
            FROM rb_anggota_kelompok_pkl ak
            JOIN rb_kelompok_pkl kp ON ak.kelompok_id = kp.id_kelompok_pkl
            LEFT JOIN rb_siswa s ON ak.nisn = s.nisn
            LEFT JOIN rb_kelas kl ON s.kode_kelas = kl.kode_kelas
            WHERE kp.tempat_pkl='" . (int) $s['tempat_pkl'] . "'
            GROUP BY ak.nisn
            ORDER BY nama ASC");
        if ($q_pt_members) {
            while ($mb = mysql_fetch_array($q_pt_members)) {
                $source_members[] = $mb;
                $member_nisns[] = "'" . mysql_real_escape_string($mb['nisn']) . "'";
            }
        }
    }

    $hadir_map = array();
    $enrolled_map = array();
    if (count($member_nisns) > 0) {
        $in_m = implode(',', $member_nisns);
        $q_hadir = mysql_query("SELECT nisn, COUNT(*) AS jml FROM kehadiran_pkl WHERE id_kelompok_pkl='" . $current_id . "' AND nisn IN (" . $in_m . ") GROUP BY nisn");
        if ($q_hadir) {
            while ($hr = mysql_fetch_array($q_hadir)) {
                $hadir_map[$hr['nisn']] = (int) $hr['jml'];
            }
        }
        $q_enr = mysql_query("SELECT ak.nisn, kp.id_tahun_akademik, im.nama_perusahaan
            FROM rb_anggota_kelompok_pkl ak
            JOIN rb_kelompok_pkl kp ON ak.kelompok_id = kp.id_kelompok_pkl
            LEFT JOIN industri_mitra im ON kp.tempat_pkl = im.id_industri_mitra
            WHERE ak.nisn IN (" . $in_m . ")");
        if ($q_enr) {
            while ($er = mysql_fetch_array($q_enr)) {
                if (!isset($enrolled_map[$er['nisn']])) {
                    $enrolled_map[$er['nisn']] = array();
                }
                $enrolled_map[$er['nisn']][] = array(
                    'tahun' => (int) $er['id_tahun_akademik'],
                    'perusahaan' => $er['nama_perusahaan'] ? $er['nama_perusahaan'] : '-'
                );
            }
        }
    }

    $selesai_ts = !empty($s['selesai_pkl']) ? strtotime($s['selesai_pkl']) : time();
    $suggested_mulai = date('Y-m-d', strtotime('+1 day', $selesai_ts));
    $suggested_selesai = date('Y-m-d', strtotime('+3 months', $selesai_ts));

    $all_tahun = array();
    $q_ta = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
    while ($ta_row = mysql_fetch_array($q_ta)) {
        $all_tahun[] = $ta_row;
    }

    $all_guru = array();
    $q_gr = mysql_query("SELECT nip, nama_guru FROM rb_guru WHERE id_status_keaktifan = '1' ORDER BY nama_guru ASC");
    while ($gr_row = mysql_fetch_array($q_gr)) {
        $all_guru[] = $gr_row;
    }
?>

<div class='col-md-12'>
    <?php if ($lanjut_success !== '') { ?>
        <div class='alert alert-success alert-dismissible'>
            <button type='button' class='close' data-dismiss='alert'>&times;</button>
            <i class='fa fa-check-circle'></i> <?php echo pkl_esc($lanjut_success); ?>
        </div>
    <?php } ?>

    <?php if ($lanjut_error !== '') { ?>
        <div class='alert alert-danger alert-dismissible'>
            <button type='button' class='close' data-dismiss='alert'>&times;</button>
            <i class='fa fa-warning'></i> <?php echo pkl_esc($lanjut_error); ?>
        </div>
    <?php } ?>

    <div class='box box-info'>
        <div class='box-header with-border'>
            <h3 class='box-title'>
                Edit Data Kelompok PKL
                <?php if ($parent_info) { ?>
                    <span class='label label-info' style='margin-left:6px;'><i class='fa fa-link'></i> Child / Sub Semester</span>
                <?php } elseif (count($children_rows) > 0) { ?>
                    <span class='label label-primary' style='margin-left:6px;'>Parent</span>
                    <span class='label label-success' style='margin-left:4px;'><i class='fa fa-arrow-circle-right'></i> Dilanjutkan</span>
                <?php } ?>
            </h3>
            <?php if ($_SESSION['level'] != 'kepala') { ?>
                <button type='button' class='btn btn-warning btn-sm pull-right' data-toggle='modal' data-target='#modalLanjutkanSemester'>
                    <i class='fa fa-forward'></i> Lanjutkan Kelompok Semester
                </button>
            <?php } ?>
        </div>
        <div class='box-body'>
            <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                    <table class='table table-condensed table-bordered'>
                        <tbody>
                            <input type='hidden' name='id' value='<?php echo (int) $s['id_kelompok_pkl']; ?>'>

                            <tr>
                                <th style='width:220px'>Tempat PKL</th>
                                <td>
                                    <select class='form-control' name='tempat_pkl' required>
                                        <option value='' disabled>-- Pilih Perusahaan --</option>
                                        <?php
                                        $industri = mysql_query('SELECT * FROM industri_mitra ORDER BY nama_perusahaan ASC');
                                        while ($i = mysql_fetch_array($industri)) {
                                            $selected = ($i['id_industri_mitra'] == $s['tempat_pkl']) ? 'selected' : '';
                                            echo "<option value='" . $i['id_industri_mitra'] . "' $selected>" . pkl_esc($i['nama_perusahaan']) . "</option>";
                                        }
                                        ?>
                                    </select>
                                </td>
                            </tr>

                            <tr>
                                <th>Mulai PKL</th>
                                <td><input type='date' class='form-control' name='mulai_pkl' value='<?php echo $s['mulai_pkl']; ?>' required></td>
                            </tr>
                            <tr>
                                <th>Selesai PKL</th>
                                <td><input type='date' class='form-control' name='selesai_pkl' value='<?php echo $s['selesai_pkl']; ?>' required></td>
                            </tr>

                            <tr>
                                <th>Nama Instruktur</th>
                                <td><input type='text' class='form-control' name='nama_instruktur_pkl' value='<?php echo pkl_esc($s['nama_instruktur_pkl']); ?>' required></td>
                            </tr>

                            <tr>
                                <th>NIP Guru Pembimbing</th>
                                <td>
                                    <select class='form-control' name='nip_guru_pembimbing' required>
                                        <?php foreach ($all_guru as $g) {
                                            $selected = ($s['nip_guru_pembimbing'] == $g['nip']) ? 'selected' : '';
                                            echo "<option value='" . $g['nip'] . "' $selected>" . pkl_esc($g['nama_guru']) . " (" . $g['nip'] . ")</option>";
                                        } ?>
                                    </select>
                                </td>
                            </tr>

                            <tr>
                                <th>Tahun Ajaran</th>
                                <td>
                                    <select class='form-control' name='id_tahun_akademik' required>
                                        <option value=''>-- Pilih Tahun Ajaran --</option>
                                        <?php foreach ($all_tahun as $t) {
                                            $selected = ($s['id_tahun_akademik'] == $t['id_tahun_akademik']) ? 'selected' : '';
                                            echo "<option value='" . $t['id_tahun_akademik'] . "' $selected>" . pkl_esc($t['nama_tahun']) . "</option>";
                                        } ?>
                                    </select>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
        </div>
        <div class='box-footer'>
            <button type='submit' name='update' class='btn btn-info'>Update</button>
            <a href='index.php?view=master_kelompok_pkl'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
        </div>
        </form>
    </div>

    <!-- Box Struktur Parent & Child (Sub Semester) -->
    <div class='box box-warning'>
        <div class='box-header with-border'>
            <h3 class='box-title'><i class='fa fa-sitemap'></i> Struktur Parent &amp; Child (Sub Semester)</h3>
            <?php if ($_SESSION['level'] != 'kepala') { ?>
                <button type='button' class='btn btn-warning btn-xs pull-right' data-toggle='modal' data-target='#modalLanjutkanSemester'>
                    <i class='fa fa-plus'></i> Lanjutkan Kelompok Semester
                </button>
            <?php } ?>
        </div>
        <div class='box-body'>
            <div style='border:1px solid #d2d6de; border-radius:6px; padding:14px; background:#fafafa;'>
                <?php if ($parent_info) { ?>
                    <!-- Node Parent (di atas) -->
                    <div style='padding:10px 14px; background:#ffffff; border-left:4px solid #3c8dbc; border-radius:4px; margin-bottom:10px; box-shadow:0 1px 2px rgba(0,0,0,0.05);'>
                        <span class='label label-primary'><i class='fa fa-folder-open'></i> PARENT (INDUK)</span>
                        <span class='label label-success' style='margin-left:4px;'><i class='fa fa-arrow-circle-right'></i> Dilanjutkan</span>
                        <div style='margin-top:6px;'>
                            <strong><?php echo pkl_esc($parent_info['nama_perusahaan']); ?></strong>
                            &mdash; <?php echo pkl_esc($parent_info['nama_tahun']); ?>
                            <span class='text-muted'>(<?php echo $parent_info['mulai_pkl']; ?> s.d. <?php echo $parent_info['selesai_pkl']; ?> &middot; <?php echo (int) $parent_info['jml_siswa']; ?> siswa)</span>
                        </div>
                    </div>

                    <!-- Node Child (sedang dibuka) -->
                    <div style='margin-left:28px; padding:10px 14px; background:#eef5ff; border-left:4px solid #00c0ef; border-radius:4px; box-shadow:0 1px 2px rgba(0,0,0,0.05);'>
                        <span style='color:#3c8dbc; font-size:15px; margin-right:6px;'>&#8627;</span>
                        <span class='label label-info'><i class='fa fa-link'></i> CHILD (SEDANG DIBUKA)</span>
                        <div style='margin-top:6px;'>
                            <strong><?php echo pkl_esc($s['nama_perusahaan']); ?></strong>
                            &mdash; <?php echo pkl_esc($s['nama_tahun']); ?>
                            <span class='text-muted'>(<?php echo $s['mulai_pkl']; ?> s.d. <?php echo $s['selesai_pkl']; ?> &middot; <?php echo count($source_members); ?> siswa)</span>
                        </div>
                    </div>
                <?php } else { ?>
                    <!-- Node Parent (sedang dibuka) -->
                    <div style='padding:10px 14px; background:#ffffff; border-left:4px solid #3c8dbc; border-radius:4px; margin-bottom:<?php echo count($children_rows) > 0 ? '10px' : '0'; ?>; box-shadow:0 1px 2px rgba(0,0,0,0.05);'>
                        <span class='label label-primary'><i class='fa fa-folder-open'></i> PARENT (INDUK)</span>
                        <?php if (count($children_rows) > 0) { ?>
                            <span class='label label-success' style='margin-left:4px;'><i class='fa fa-arrow-circle-right'></i> Dilanjutkan (<?php echo count($children_rows); ?>)</span>
                        <?php } ?>
                        <div style='margin-top:6px;'>
                            <strong><?php echo pkl_esc($s['nama_perusahaan']); ?></strong>
                            &mdash; <?php echo pkl_esc($s['nama_tahun']); ?>
                            <span class='text-muted'>(<?php echo $s['mulai_pkl']; ?> s.d. <?php echo $s['selesai_pkl']; ?> &middot; <?php echo count($source_members); ?> siswa)</span>
                        </div>
                    </div>

                    <?php if (count($children_rows) > 0) {
                        foreach ($children_rows as $ch) { ?>
                            <div style='margin-left:28px; margin-top:8px; padding:10px 14px; background:#eef5ff; border-left:4px solid #00c0ef; border-radius:4px; box-shadow:0 1px 2px rgba(0,0,0,0.05);'>
                                <span style='color:#3c8dbc; font-size:15px; margin-right:6px;'>&#8627;</span>
                                <span class='label label-info'><i class='fa fa-link'></i> CHILD (SUB SEMESTER)</span>
                                <div style='margin-top:6px;'>
                                    <strong><?php echo pkl_esc($ch['nama_tahun']); ?></strong>
                                    &mdash; <?php echo $ch['mulai_pkl']; ?> s.d. <?php echo $ch['selesai_pkl']; ?>
                                    <span class='text-muted'>&middot; Instruktur: <?php echo pkl_esc($ch['nama_instruktur_pkl']); ?> &middot; <?php echo (int) $ch['jml_siswa']; ?> siswa</span>
                                </div>
                            </div>
                    <?php }
                    } else { ?>
                        <div class='text-muted' style='margin-left:28px; margin-top:8px; font-size:12.5px;'>
                            <span style='margin-right:4px;'>&#8627;</span> Belum ada child / sub semester lanjutan. Klik <strong>Lanjutkan Kelompok Semester</strong> untuk membuat sub semester baru.
                        </div>
                    <?php } ?>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lanjutkan Kelompok Semester -->
<div class='modal fade' id='modalLanjutkanSemester' tabindex='-1' role='dialog' aria-hidden='true'>
    <div class='modal-dialog modal-lg' role='document'>
        <div class='modal-content'>
            <form method='POST' id='formLanjutkanSemester' data-no-sweet='1' action=''>
                <input type='hidden' name='source_kelompok_id' value='<?php echo (int) $s['id_kelompok_pkl']; ?>'>
                <div class='modal-header' style='background:#f9fafc;'>
                    <button type='button' class='close' data-dismiss='modal'>&times;</button>
                    <h4 class='modal-title'>
                        <i class='fa fa-forward text-warning'></i>
                        <strong>Lanjutkan Kelompok Semester (Parent &rarr; Child)</strong>
                    </h4>
                    <small class='text-muted'>
                        Parent: <strong><?php echo pkl_esc($s['nama_perusahaan']); ?></strong>
                        (<?php echo pkl_esc($s['nama_tahun']); ?> &middot; <?php echo $s['mulai_pkl']; ?> s.d. <?php echo $s['selesai_pkl']; ?> &middot; <?php echo count($source_members); ?> siswa)
                    </small>
                </div>

                <div class='modal-body'>
                    <div id='lmsLanjutAlert' class='alert alert-danger' style='display:none;'></div>

                    <div class='panel panel-default'>
                        <div class='panel-heading'><strong>1. Semester Tujuan &amp; Periode Lanjutan</strong></div>
                        <div class='panel-body'>
                            <div class='row'>
                                <div class='col-md-6 form-group'>
                                    <label>Semester Tujuan <span class='text-danger'>*</span></label>
                                    <select class='form-control' name='target_tahun_akademik' id='lms_target_tahun' required>
                                        <option value=''>-- Pilih Semester Tujuan --</option>
                                        <?php foreach ($all_tahun as $t) {
                                            $tid = (int) $t['id_tahun_akademik'];
                                            $is_src = ($tid === (int) $s['id_tahun_akademik']);
                                            $is_done = in_array($tid, $already_targets);
                                            $disabled = ($is_src || $is_done) ? 'disabled' : '';
                                            $suffix = $is_src ? ' [Semester Asal]' : ($is_done ? ' [Sudah Dilanjutkan]' : '');
                                            echo "<option value='" . $tid . "' $disabled>" . pkl_esc($t['nama_tahun']) . " ($tid)$suffix</option>";
                                        } ?>
                                    </select>
                                    <small id='lmsTargetNote' class='text-warning'></small>
                                </div>
                                <div class='col-md-3 form-group'>
                                    <label>Tanggal Mulai <span class='text-danger'>*</span></label>
                                    <input type='date' class='form-control' name='lanjut_mulai_pkl' id='lms_mulai' value='<?php echo $suggested_mulai; ?>' required>
                                </div>
                                <div class='col-md-3 form-group'>
                                    <label>Tanggal Selesai <span class='text-danger'>*</span></label>
                                    <input type='date' class='form-control' name='lanjut_selesai_pkl' id='lms_selesai' value='<?php echo $suggested_selesai; ?>' required>
                                </div>
                            </div>
                            <div class='row'>
                                <div class='col-md-6 form-group' style='margin-bottom:0;'>
                                    <label>Nama Instruktur DU/DI</label>
                                    <input type='text' class='form-control' name='lanjut_instruktur_pkl' value='<?php echo pkl_esc($s['nama_instruktur_pkl']); ?>' required>
                                </div>
                                <div class='col-md-6 form-group' style='margin-bottom:0;'>
                                    <label>Guru Pembimbing</label>
                                    <select class='form-control' name='lanjut_nip_guru' required>
                                        <?php foreach ($all_guru as $g) {
                                            $sel = ($s['nip_guru_pembimbing'] == $g['nip']) ? 'selected' : '';
                                            echo "<option value='" . $g['nip'] . "' $sel>" . pkl_esc($g['nama_guru']) . " (" . $g['nip'] . ")</option>";
                                        } ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class='panel panel-default'>
                        <div class='panel-heading clearfix'>
                            <strong>2. Pilih Siswa yang Dilanjutkan (<?php echo count($source_members); ?> terdaftar)</strong>
                            <div class='pull-right'>
                                <span id='lmsCountBadge' class='label label-primary' style='margin-right:6px;'>0 dipilih</span>
                                <button type='button' id='lmsCheckAll' class='btn btn-xs btn-default'>Pilih Semua</button>
                                <button type='button' id='lmsUncheckAll' class='btn btn-xs btn-default'>Kosongkan</button>
                            </div>
                        </div>
                        <div class='panel-body' style='max-height:240px; overflow-y:auto;'>
                            <?php if (count($source_members) > 0) { ?>
                                <table class='table table-condensed table-hover' style='margin-bottom:0;'>
                                    <thead>
                                        <tr>
                                            <th style='width:32px'></th>
                                            <th>Nama Siswa</th>
                                            <th>NISN</th>
                                            <th>Kelas</th>
                                            <th>Absen</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($source_members as $mb) {
                                            $mb_nisn = $mb['nisn'];
                                            $mb_hadir = isset($hadir_map[$mb_nisn]) ? $hadir_map[$mb_nisn] : 0;
                                            $enr_safe = array();
                                            if (isset($enrolled_map[$mb_nisn])) {
                                                foreach ($enrolled_map[$mb_nisn] as $ep) {
                                                    $enr_safe[] = array(
                                                        'tahun' => (int) $ep['tahun'],
                                                        'perusahaan' => utf8_encode((string) $ep['perusahaan'])
                                                    );
                                                }
                                            }
                                            $mb_enr_json = json_encode($enr_safe);
                                            if ($mb_enr_json === false) {
                                                $mb_enr_json = '[]';
                                            }
                                        ?>
                                            <tr class='lms-member-row'>
                                                <td>
                                                    <input type='checkbox' class='lms-nisn-cb' name='nisn[]'
                                                        value='<?php echo pkl_esc($mb_nisn); ?>'
                                                        data-nama='<?php echo pkl_esc($mb['nama']); ?>'
                                                        data-enrollments='<?php echo pkl_esc($mb_enr_json); ?>'
                                                        checked>
                                                </td>
                                                <td><strong><?php echo pkl_esc($mb['nama']); ?></strong></td>
                                                <td><?php echo pkl_esc($mb_nisn); ?></td>
                                                <td><?php echo pkl_esc($mb['nama_kelas'] ? $mb['nama_kelas'] : '-'); ?></td>
                                                <td><?php echo $mb_hadir; ?></td>
                                                <td class='lms-status-cell'><span class='label label-success'>Siap Lanjut</span></td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            <?php } else { ?>
                                <div class='alert alert-warning' style='margin-bottom:0;'>
                                    <i class='fa fa-info-circle'></i> Belum ada siswa terdaftar pada PT <strong><?php echo pkl_esc($s['nama_perusahaan']); ?></strong> di tabel <code>rb_anggota_kelompok_pkl</code>.
                                </div>
                            <?php } ?>
                        </div>
                    </div>

                    <div class='well well-sm' style='background:#f0fdf4; border-color:#b7ebc6; margin-bottom:0;'>
                        <div style='margin-bottom:6px;'><strong><i class='fa fa-shield text-success'></i> Ringkasan Verifikasi:</strong></div>
                        <div id='lmsSummaryText' style='font-size:12.5px; margin-bottom:8px;'>Pilih semester tujuan untuk melihat ringkasan.</div>
                        <div class='checkbox' style='margin-bottom:0;'>
                            <label>
                                <input type='checkbox' name='konfirmasi_lanjut' id='lms_konfirmasi' value='1' required>
                                <strong>Saya memastikan perusahaan, semester tujuan, tanggal, dan daftar siswa terpilih sudah benar.</strong>
                            </label>
                        </div>
                    </div>
                </div>

                <div class='modal-footer'>
                    <button type='button' class='btn btn-default' data-dismiss='modal'>Batal</button>
                    <button type='submit' name='lanjutkan_kelompok' id='lmsBtnSubmit' class='btn btn-warning'>
                        <i class='fa fa-check'></i> Lanjutkan Kelompok
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var targetSel = document.getElementById('lms_target_tahun');
    var mulaiEl = document.getElementById('lms_mulai');
    var selesaiEl = document.getElementById('lms_selesai');
    var noteEl = document.getElementById('lmsTargetNote');
    var countBadge = document.getElementById('lmsCountBadge');
    var summaryEl = document.getElementById('lmsSummaryText');
    var confirmEl = document.getElementById('lms_konfirmasi');
    var submitBtn = document.getElementById('lmsBtnSubmit');
    var alertEl = document.getElementById('lmsLanjutAlert');
    var formEl = document.getElementById('formLanjutkanSemester');
    var btnAll = document.getElementById('lmsCheckAll');
    var btnNone = document.getElementById('lmsUncheckAll');

    function findRow(el) {
        while (el && el.tagName !== 'TR') {
            el = el.parentNode;
        }
        return el;
    }

    function showErr(msg) {
        if (!alertEl) return;
        if (msg) {
            alertEl.innerHTML = msg;
            alertEl.style.display = 'block';
        } else {
            alertEl.innerHTML = '';
            alertEl.style.display = 'none';
        }
    }

    function updateConflictsAndSummary() {
        var targetVal = targetSel && targetSel.value ? parseInt(targetSel.value, 10) : 0;
        var cbs = document.querySelectorAll('.lms-nisn-cb');
        var checkedNames = [];
        var conflictCount = 0;

        for (var i = 0; i < cbs.length; i++) {
            var cb = cbs[i];
            var row = findRow(cb);
            var statusCell = row ? row.querySelector('.lms-status-cell') : null;
            var enr = [];
            try {
                enr = JSON.parse(cb.getAttribute('data-enrollments') || '[]');
            } catch (e) {
                enr = [];
            }

            var conflict = null;
            if (targetVal) {
                for (var j = 0; j < enr.length; j++) {
                    if (parseInt(enr[j].tahun, 10) === targetVal) {
                        conflict = enr[j];
                        break;
                    }
                }
            }

            if (conflict) {
                conflictCount++;
                cb.checked = false;
                cb.disabled = true;
                if (row) row.className = 'lms-member-row danger';
                if (statusCell) statusCell.innerHTML = "<span class='label label-danger'>Sudah Terdaftar (" + conflict.perusahaan + ")</span>";
            } else {
                cb.disabled = false;
                if (row) row.className = 'lms-member-row';
                if (statusCell) statusCell.innerHTML = "<span class='label label-success'>Siap Lanjut</span>";
                if (cb.checked) checkedNames.push(cb.getAttribute('data-nama'));
            }
        }

        if (noteEl) {
            noteEl.innerHTML = conflictCount > 0
                ? conflictCount + ' siswa sudah terdaftar di semester tujuan & otomatis dilewati.'
                : '';
        }

        if (countBadge) {
            countBadge.innerHTML = checkedNames.length + ' dipilih';
            countBadge.className = checkedNames.length > 0 ? 'label label-primary' : 'label label-danger';
        }
        if (submitBtn) {
            submitBtn.innerHTML = "<i class='fa fa-check'></i> Lanjutkan Kelompok (" + checkedNames.length + " Siswa)";
        }

        if (summaryEl) {
            var targetLabel = (targetSel && targetSel.options[targetSel.selectedIndex])
                ? targetSel.options[targetSel.selectedIndex].text
                : '-';
            if (checkedNames.length === 0) {
                summaryEl.innerHTML = "<span class='text-danger'><strong>Belum ada siswa dipilih.</strong></span>";
            } else {
                summaryEl.innerHTML =
                    "<strong>Parent:</strong> <?php echo pkl_esc($s['nama_perusahaan']); ?><br>" +
                    "<strong>Child Semester:</strong> " + targetLabel + "<br>" +
                    "<strong>Periode:</strong> " + (mulaiEl.value || '-') + " s.d. " + (selesaiEl.value || '-') + "<br>" +
                    "<strong>Siswa (" + checkedNames.length + "):</strong> " + checkedNames.join(', ');
            }
        }
    }

    if (targetSel) targetSel.addEventListener('change', updateConflictsAndSummary);
    if (mulaiEl) mulaiEl.addEventListener('change', updateConflictsAndSummary);
    if (selesaiEl) selesaiEl.addEventListener('change', updateConflictsAndSummary);

    var cbsAll = document.querySelectorAll('.lms-nisn-cb');
    for (var k = 0; k < cbsAll.length; k++) {
        cbsAll[k].addEventListener('change', updateConflictsAndSummary);
    }

    if (btnAll) {
        btnAll.addEventListener('click', function () {
            var list = document.querySelectorAll('.lms-nisn-cb');
            for (var i = 0; i < list.length; i++) {
                if (!list[i].disabled) list[i].checked = true;
            }
            updateConflictsAndSummary();
        });
    }
    if (btnNone) {
        btnNone.addEventListener('click', function () {
            var list = document.querySelectorAll('.lms-nisn-cb');
            for (var i = 0; i < list.length; i++) list[i].checked = false;
            updateConflictsAndSummary();
        });
    }

    if (formEl) {
        var swalConfirmed = false;
        formEl.addEventListener('submit', function (e) {
            if (swalConfirmed) {
                return;
            }
            showErr('');
            var checked = document.querySelectorAll('.lms-nisn-cb:checked');
            if (!targetSel || !targetSel.value) {
                e.preventDefault();
                showErr('Pilih semester tujuan terlebih dahulu.');
                return;
            }
            if (!mulaiEl.value || !selesaiEl.value || selesaiEl.value <= mulaiEl.value) {
                e.preventDefault();
                showErr('Tanggal selesai harus lebih besar dari tanggal mulai.');
                return;
            }
            if (checked.length === 0) {
                e.preventDefault();
                showErr('Pilih minimal 1 siswa yang melanjutkan PKL.');
                return;
            }
            if (!confirmEl || !confirmEl.checked) {
                e.preventDefault();
                showErr('Centang kotak konfirmasi verifikasi terlebih dahulu.');
                return;
            }
            var tText = targetSel.options[targetSel.selectedIndex].text;
            var pesan = 'Lanjutkan ' + checked.length + ' siswa ke ' + tText + ' (' + mulaiEl.value + ' s.d. ' + selesaiEl.value + ')?';

            if (typeof Swal !== 'undefined') {
                e.preventDefault();
                Swal.fire({
                    title: 'Konfirmasi Lanjutkan Semester',
                    text: pesan,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#f39c12',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Lanjutkan',
                    cancelButtonText: 'Batal'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        // Pastikan name='lanjutkan_kelompok' tetap terkirim saat form.submit()
                        if (!formEl.querySelector('input[type="hidden"][name="lanjutkan_kelompok"]')) {
                            var hiddenBtn = document.createElement('input');
                            hiddenBtn.type = 'hidden';
                            hiddenBtn.name = 'lanjutkan_kelompok';
                            hiddenBtn.value = '1';
                            formEl.appendChild(hiddenBtn);
                        }
                        swalConfirmed = true;
                        Swal.fire({
                            title: 'Memproses...',
                            text: 'Mohon tunggu sebentar',
                            allowOutsideClick: false,
                            allowEscapeKey: false,
                            showConfirmButton: false,
                            didOpen: function () {
                                Swal.showLoading();
                            }
                        });
                        formEl.submit();
                    }
                });
            } else if (!confirm(pesan)) {
                e.preventDefault();
            }
        });
    }

    updateConflictsAndSummary();
})();
</script>

<?php
} elseif ($_GET['act'] == 'tambah') {

    if (isset($_POST['tambah'])) {
        $created_at = date('Y-m-d');

        mysql_query("INSERT INTO rb_kelompok_pkl
    (
        tempat_pkl,
        mulai_pkl,
        selesai_pkl,
        nama_instruktur_pkl,
        nip_guru_pembimbing,
        id_tahun_akademik,
        created_at
    )
    VALUES
    (
        '" . $_POST['tempat_pkl'] . "',
        '" . $_POST['mulai_pkl'] . "',
        '" . $_POST['selesai_pkl'] . "',
        '" . $_POST['nama_instruktur_pkl'] . "',
        '" . $_POST['nip_guru_pembimbing'] . "',
        '" . $_POST['id_tahun_akademik'] . "',
        '" . $created_at . "'
    )") or die(mysql_error());

        echo "<script>document.location = 'index.php?view=master_kelompok_pkl';</script>";
    }


    echo "<div class='col-md-12'>
    <div class='box box-info'>
        <div class='box-header with-border'>
            <h3 class='box-title'>Tambah Data Kelompok PKL</h3>
        </div>
        <div class='box-body'>
            <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <div class='col-md-12'>
                    <table class='table table-condensed table-bordered'>
                        <tbody>


                             <tr>
                                <th>Tempat PKL</th>
                                <td>
                                    <select class='form-control' name='tempat_pkl' required>
                                    <option value='' disabled selected>-- Pilih Perusahaan --</option>";

    $industri = mysql_query('SELECT * FROM industri_mitra ORDER BY nama_perusahaan ASC');
    while ($i = mysql_fetch_array($industri)) {
        echo "<option value='" . $i['id_industri_mitra'] . "'>" . pkl_esc($i['nama_perusahaan']) . "</option>";
    }

    echo "</select>
                                </td>
                                </tr>

                            <tr>
                                <th>Mulai PKL</th>
                                <td><input type='date' class='form-control' name='mulai_pkl' required></td>
                            </tr>
                            <tr>
                                <th>Selesai PKL</th>
                                <td><input type='date' class='form-control' name='selesai_pkl' required></td>
                            </tr>

                            <tr>
                                <th>Nama Instruktur</th>
                                <td><input type='text' class='form-control' name='nama_instruktur_pkl' required></td>
                            </tr>

                            <tr>
                                <th>NIP Guru Pembimbing</th>
                                <td>
                                    <select class='form-control' name='nip_guru_pembimbing' required>
                                        <option value='' disabled selected>-- Pilih Guru Pembimbing --</option>";

    $guru = mysql_query("SELECT * FROM rb_guru WHERE id_status_keaktifan = '1'");
    while ($g = mysql_fetch_array($guru)) {
        echo "<option value='" . $g['nip'] . "'>" . pkl_esc($g['nama_guru']) . " (" . $g['nip'] . ")</option>";
    }

    echo "
                                    </select>
                                </td>
                            </tr>

                            <tr>
                                <th>Tahun Ajaran</th>
                                <td>
                                    <select class='form-control' name='id_tahun_akademik' required>
                                        <option value='' disabled selected>-- Pilih Tahun Ajaran --</option>";

    $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
    while ($t = mysql_fetch_array($tahun)) {
        echo "<option value='" . $t['id_tahun_akademik'] . "'>" . pkl_esc($t['nama_tahun']) . "</option>";
    }

    echo "
                                    </select>
                                </td>
                            </tr>

                        </tbody>
                    </table>
                </div>
        </div>
        <div class='box-footer'>
            <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
            <a href='index.php?view=master_kelompok_pkl'>
                <button type='button' class='btn btn-default pull-right'>Cancel</button>
            </a>
        </div>
        </form>
    </div>
</div>";
}
?>
