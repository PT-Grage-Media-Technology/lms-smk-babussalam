<?php
if ($_GET['act'] == '') { 
    // Handle Delete
    if (isset($_GET['hapus'])) {
        $id_hapus = (int)$_GET['hapus'];
        mysql_query("DELETE FROM rb_agenda_kegiatan_kurikulum_guru WHERE id_agenda_kegiatan = '$id_hapus'");
        mysql_query("DELETE FROM rb_agenda_kegiatan_kurikulum WHERE id_agenda = '$id_hapus'");
        echo "<script>document.location='index.php?view=agenda_kegiatan_guru';</script>";
        exit;
    }
?>
    <style>
    .card-agenda-master-header {
        background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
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
    .card-agenda-master-header h3 {
        margin: 0 0 5px 0;
        font-weight: 700;
        font-size: 22px;
    }
    .box-modern-agenda {
        border-radius: 10px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        border: none;
        background: #fff;
        margin-bottom: 25px;
    }
    .box-modern-agenda .box-header {
        border-bottom: 1px solid #f0f0f0;
        padding: 15px 20px;
        background: #fafafa;
        border-top-left-radius: 10px;
        border-top-right-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .badge-tgl-agenda {
        background: #eef2f7;
        color: #2c3e50;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        display: inline-block;
    }
    .btn-action-master {
        border-radius: 5px !important;
        font-weight: 600 !important;
        margin: 2px !important;
        padding: 4px 10px !important;
    }
    .sub-hari-row {
        background-color: #f8f9fa !important;
    }
    .sub-hari-row td {
        border-top: 1px dashed #e0e0e0 !important;
        padding: 6px 10px !important;
        vertical-align: middle !important;
    }
    @media (max-width: 768px) {
        .table-responsive {
            border: 0;
            margin-bottom: 15px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .card-agenda-master-header {
            padding: 15px;
        }
    }
    </style>

    <div class="col-xs-12">
      <!-- Hero Header -->
      <div class="card-agenda-master-header">
        <div>
          <h3><i class="fa fa-calendar-check-o text-warning"></i> Master Agenda Kegiatan Guru</h3>
          <p style="margin:0; opacity:0.9; font-size:13px;">Kelola daftar agenda kegiatan, rapat, upacara, dan penugasan guru secara terpusat.</p>
        </div>
        <div>
          <a class='btn btn-warning btn-sm' href='index.php?view=agenda_kegiatan_guru&act=tambah' style="border-radius:6px; font-weight:bold; box-shadow:0 2px 5px rgba(0,0,0,0.15);">
            <i class="fa fa-plus-circle"></i> Tambahkan Agenda Baru
          </a>
        </div>
      </div>

      <div class="box box-modern-agenda">
        <div class="box-header">
          <h3 class="box-title" style="font-weight:bold; color:#333;"><i class="fa fa-list text-primary"></i> Daftar Agenda Kegiatan</h3>
        </div><!-- /.box-header -->

        <div class="box-body" style="padding: 18px;">
          <div class="table-responsive">
            <table id="example1" class="table table-bordered table-striped table-hover" style="vertical-align:middle;">
              <thead>
                <tr style="background-color: #f1f3f5; color:#333;">
                  <th style='width:40px; text-align:center;'>No</th>
                  <th>Nama Kegiatan</th>
                  <th style='width:90px; text-align:center;'>Hari</th>
                  <th>Waktu Pelaksanaan</th>
                  <th style='width:280px;'>Daftar Guru Terpilih</th>
                  <th>Keterangan</th>
                  <th style='width:180px; text-align:center;'>Aksi & Presensi</th>
                </tr>
              </thead>
              <tbody>
            <?php 
              // Eager load semua guru per agenda sekaligus (1 single query) untuk optimasi kecepatan
              $agenda_guru_map = array();
              $q_all_ag_guru = mysql_query("SELECT a.id_agenda_kegiatan, b.nip, b.nama_guru, GROUP_CONCAT(k.nama_kelas SEPARATOR ', ') as nama_kelas 
                                             FROM rb_agenda_kegiatan_kurikulum_guru a 
                                             JOIN rb_guru b ON a.nip = b.nip 
                                             LEFT JOIN rb_kelas k ON b.nip = k.nip AND k.aktif = 'Ya' 
                                             WHERE b.id_jenis_ptk = '2' 
                                             GROUP BY a.id_agenda_kegiatan, b.nip 
                                             ORDER BY b.nama_guru ASC");
              while ($ag = mysql_fetch_assoc($q_all_ag_guru)) {
                  $agenda_guru_map[$ag['id_agenda_kegiatan']][] = $ag;
              }

              $tampil = mysql_query("SELECT * FROM rb_agenda_kegiatan_kurikulum ORDER BY id_agenda DESC");
              $no = 1;
              $nama_hari_indo = array('Sunday'=>'Minggu', 'Monday'=>'Senin', 'Tuesday'=>'Selasa', 'Wednesday'=>'Rabu', 'Thursday'=>'Kamis', 'Friday'=>'Jumat', 'Saturday'=>'Sabtu');

              while ($r = mysql_fetch_array($tampil)) {
                  // Ambil daftar nama guru yang ditugaskan dari map
                  $daftar_guru = '-';
                  if ($r['tipe_guru'] == 'semua') {
                      $daftar_guru = '<span class="label label-info" style="font-size:11px; padding:5px 10px; border-radius:4px;"><i class="fa fa-users"></i> Semua Guru</span>';
                  } else {
                      $gurus = array();
                      if (isset($agenda_guru_map[$r['id_agenda']])) {
                          foreach ($agenda_guru_map[$r['id_agenda']] as $g) {
                              $info_wk = !empty($g['nama_kelas']) ? " <span class='label label-success' style='font-size:10px; padding:2px 5px;'>Wali Kelas: " . htmlspecialchars($g['nama_kelas']) . "</span>" : "";
                              $gurus[] = "<span class='label label-default' style='display:inline-block; font-size:11px; padding:4px 8px; color:#333; background-color:#f4f4f4; border:1px solid #d2d6de; border-radius:3px; font-weight:normal; margin:2px;'><i class='fa fa-user text-muted'></i> " . htmlspecialchars($g['nama_guru']) . $info_wk . "</span>";
                          }
                      }
                      if (!empty($gurus)) {
                          $daftar_guru = "<div style='display:flex; flex-wrap:wrap; gap:4px; max-height:130px; overflow-y:auto; padding:5px; background:#fafafa; border:1px solid #eee; border-radius:6px;'>" . implode(" ", $gurus) . "</div>";
                      } else {
                          $daftar_guru = '<span class="label label-warning" style="font-size:11px; padding:4px 8px;">Belum ada guru terpilih</span>';
                      }
                  }

                  $tgl_m_str = date('d-m-Y H:i', strtotime($r['tanggal']));
                  $tgl_s_str = (!empty($r['tanggal_selesai']) && $r['tanggal_selesai'] != '0000-00-00 00:00:00') ? date('d-m-Y H:i', strtotime($r['tanggal_selesai'])) : $tgl_m_str;
                  $tgl_display = ($tgl_m_str != $tgl_s_str) ? "$tgl_m_str s/d $tgl_s_str" : $tgl_m_str;

                  $tgl_start_clean = date('Y-m-d', strtotime($r['tanggal']));
                  $tgl_end_clean   = (!empty($r['tanggal_selesai']) && $r['tanggal_selesai'] != '0000-00-00 00:00:00') ? date('Y-m-d', strtotime($r['tanggal_selesai'])) : $tgl_start_clean;

                  $start_day = isset($nama_hari_indo[date('l', strtotime($tgl_start_clean))]) ? $nama_hari_indo[date('l', strtotime($tgl_start_clean))] : $r['hari'];
                  $end_day   = isset($nama_hari_indo[date('l', strtotime($tgl_end_clean))]) ? $nama_hari_indo[date('l', strtotime($tgl_end_clean))] : '';
                  $hari_display = ($tgl_start_clean != $tgl_end_clean && !empty($end_day) && $start_day != $end_day) ? "$start_day s/d $end_day" : $start_day;

                  echo "<tr>
                          <td style='text-align:center;'>$no</td>
                          <td><b style='color:#1e3c72; font-size:14px;'>" . htmlspecialchars($r['nama_kegiatan']) . "</b></td>
                          <td style='text-align:center;'><span class='label label-primary' style='font-size:11px; border-radius:4px;'>$hari_display</span></td>
                          <td><div class='badge-tgl-agenda'><i class='fa fa-clock-o text-primary'></i> " . $tgl_display . "</div></td>
                          <td>" . $daftar_guru . "</td>
                          <td><small style='color:#555;'>" . htmlspecialchars($r['keterangan']) . "</small></td>
                          <td style='text-align:center;'>
                            <div style='display:flex; flex-wrap:wrap; justify-content:center; gap:3px;'>
                              <a class='btn btn-warning btn-xs btn-action-master' title='Presensi & Absen Manual Guru (Kurikulum)' href='index.php?view=absen_manual_kegiatan_guru&id_agenda=" . $r['id_agenda'] . "'><i class='fa fa-user-plus'></i> Absen Guru</a>
                              <a class='btn btn-success btn-xs btn-action-master' title='Edit Data Agenda' href='index.php?view=agenda_kegiatan_guru&act=edit&id=" . $r['id_agenda'] . "'><i class='fa fa-edit'></i> Edit</a>
                              <a class='btn btn-danger btn-xs btn-action-master' title='Delete Data Agenda' href='index.php?view=agenda_kegiatan_guru&hapus=" . $r['id_agenda'] . "' onclick='return confirm(\"Yakin ingin menghapus agenda kegiatan ini?\")'><i class='fa fa-trash'></i> Hapus</a>
                            </div>
                          </td>
                        </tr>";
                  $no++;
              }
            ?>
              </tbody>
            </table>
          </div>
        </div><!-- /.box-body -->
      </div><!-- /.box -->
    </div>

<?php
} elseif ($_GET['act'] == 'edit') {
    $id_edit = (int)$_GET['id'];
    
    // Handle Save Edit
    if (isset($_POST['update'])) {
        $nama_kegiatan   = mysql_real_escape_string($_POST['nama_kegiatan']);
        $tgl_m_raw       = trim(str_replace('/', '-', $_POST['tanggal_date'])) . ' ' . trim($_POST['tanggal_time']);
        $tgl_s_raw       = !empty($_POST['tanggal_selesai_date']) ? (trim(str_replace('/', '-', $_POST['tanggal_selesai_date'])) . ' ' . trim($_POST['tanggal_selesai_time'])) : $tgl_m_raw;
        $tanggal         = date('Y-m-d H:i:s', strtotime($tgl_m_raw));
        $tanggal_selesai = date('Y-m-d H:i:s', strtotime($tgl_s_raw));

        if (strtotime($tanggal_selesai) < strtotime($tanggal)) {
            show_sweetalert_error('Validasi Gagal!', 'Waktu Selesai tidak boleh lebih awal dari Waktu Mulai.');
        }
        $tipe_guru       = 'tertentu';
        $is_absensi_siswa= isset($_POST['is_absensi_siswa']) ? mysql_real_escape_string($_POST['is_absensi_siswa']) : 'Ya';
        $keterangan      = mysql_real_escape_string($_POST['keterangan']);
        $latitude        = mysql_real_escape_string($_POST['latitude']);
        $longitude       = mysql_real_escape_string($_POST['longitude']);
        $radius          = intval($_POST['radius']);
        
        // Hitung nama hari dari tanggal
        $hari_inggris = date('l', strtotime($tanggal));
        $nama_hari_indo = array('Sunday'=>'Minggu', 'Monday'=>'Senin', 'Tuesday'=>'Selasa', 'Wednesday'=>'Rabu', 'Thursday'=>'Kamis', 'Friday'=>'Jumat', 'Saturday'=>'Sabtu');
        $hari = $nama_hari_indo[$hari_inggris];
        
        $update = mysql_query("UPDATE rb_agenda_kegiatan_kurikulum SET 
                                nama_kegiatan = '$nama_kegiatan',
                                tanggal = '$tanggal',
                                tanggal_selesai = '$tanggal_selesai',
                                hari = '$hari',
                                tipe_guru = '$tipe_guru',
                                is_absensi_siswa = '$is_absensi_siswa',
                                keterangan = '$keterangan',
                                latitude = '$latitude',
                                longitude = '$longitude',
                                radius = '$radius'
                               WHERE id_agenda = '$id_edit'");
        
        if ($update) {
            // Hapus daftar guru lama
            mysql_query("DELETE FROM rb_agenda_kegiatan_kurikulum_guru WHERE id_agenda_kegiatan = '$id_edit'");
            
            // Insert daftar guru baru jika tipe_guru = tertentu
            if ($tipe_guru == 'tertentu' && isset($_POST['nip_guru']) && is_array($_POST['nip_guru'])) {
                foreach ($_POST['nip_guru'] as $nip) {
                    $nip = mysql_real_escape_string($nip);
                    mysql_query("INSERT INTO rb_agenda_kegiatan_kurikulum_guru (id_agenda_kegiatan, nip) VALUES ('$id_edit', '$nip')");
                }
            }
            
            // Hapus penalti alpa & minus poin lama jika ada untuk rentang tanggal agenda ini
            $tgl_m_clean = date('Y-m-d', strtotime($tanggal));
            $tgl_s_clean = date('Y-m-d', strtotime($tanggal_selesai));
            $poin_m_clean = mysql_fetch_array(mysql_query("SELECT id_poin FROM rb_master_poin_kinerja WHERE tipe_input='Sistem' AND nama_kegiatan LIKE '%Pembelajaran%' LIMIT 1"));
            $id_poin_clean = $poin_m_clean ? $poin_m_clean['id_poin'] : 3;

            if (isset($_POST['nip_guru']) && is_array($_POST['nip_guru'])) {
                foreach ($_POST['nip_guru'] as $nip_clean) {
                    $nip_clean = mysql_real_escape_string($nip_clean);
                    mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE nip = '$nip_clean' AND id_poin = '$id_poin_clean' AND DATE(created_at) BETWEEN '$tgl_m_clean' AND '$tgl_s_clean'");
                    mysql_query("DELETE FROM rb_rekap_absen_guru WHERE nip = '$nip_clean' AND keterangan LIKE 'Auto:%' AND tanggal BETWEEN '$tgl_m_clean' AND '$tgl_s_clean'");
                }
            }

            // === AUTO-PRESENSI GURU PADA AGENDA LAMPAU (OPSI 1) ===
            $is_auto_hadir = isset($_POST['is_auto_hadir']) ? $_POST['is_auto_hadir'] : 'Tidak';
            $today_str     = date('Y-m-d');
            if ($is_auto_hadir == 'Ya' && $tgl_m_clean < $today_str && isset($_POST['nip_guru']) && is_array($_POST['nip_guru'])) {
                $nips_to_hadir = array();
                foreach ($_POST['nip_guru'] as $nip_item) {
                    $nips_to_hadir[] = mysql_real_escape_string($nip_item);
                }

                $cur_tgl = $tgl_m_clean;
                while ($cur_tgl <= $tgl_s_clean && $cur_tgl < $today_str) {
                    foreach ($nips_to_hadir as $nip_h) {
                        mysql_query("DELETE FROM rb_rekap_absen_guru WHERE nip = '$nip_h' AND tanggal = '$cur_tgl' AND keterangan LIKE 'Auto:%'");
                        if ($id_poin_clean) {
                            mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE nip = '$nip_h' AND id_poin = '$id_poin_clean' AND DATE(created_at) = '$cur_tgl'");
                        }

                        $cek_rk = mysql_query("SELECT id_absensi FROM rb_rekap_absen_guru WHERE nip = '$nip_h' AND tanggal = '$cur_tgl'");
                        if ($cek_rk && mysql_num_rows($cek_rk) > 0) {
                            mysql_query("UPDATE rb_rekap_absen_guru SET kode_kehadiran = 'Hadir', keterangan = 'Hadir Agenda Kegiatan (Disetujui Waka)', status = '1', waktu_input = NOW() WHERE nip = '$nip_h' AND tanggal = '$cur_tgl'");
                        } else {
                            mysql_query("INSERT INTO rb_rekap_absen_guru (nip, kode_kehadiran, foto_bukti, keterangan, tanggal, waktu_input, status) VALUES ('$nip_h', 'Hadir', '', 'Hadir Agenda Kegiatan (Disetujui Waka)', '$cur_tgl', NOW(), '1')");
                        }
                    }
                    $cur_tgl = date('Y-m-d', strtotime('+1 day', strtotime($cur_tgl)));
                }
            }

            
            echo "<script>document.location='index.php?view=agenda_kegiatan_guru';</script>";
            exit;
        } else {
            echo "<div class='alert alert-danger'>Gagal menyimpan perubahan: " . mysql_error() . "</div>";
        }
    }

    // Load data
    $edit = mysql_query("SELECT * FROM rb_agenda_kegiatan_kurikulum WHERE id_agenda = '$id_edit'");
    $s = mysql_fetch_array($edit);
    
    // Load guru terpilih
    $selected_gurus = array();
    $q_selected = mysql_query("SELECT nip FROM rb_agenda_kegiatan_kurikulum_guru WHERE id_agenda_kegiatan = '$id_edit'");
    while ($sg = mysql_fetch_array($q_selected)) {
        $selected_gurus[] = $sg['nip'];
    }
?>
    <div class='col-md-12'>
      <div class='box box-info'>
        <div class='box-header with-border'>
          <h3 class='box-title'>Edit Agenda Kegiatan Guru</h3>
        </div>
        <form method='POST' class='form-horizontal' action='' id='form-agenda-edit' data-no-sweet="true">
          <div class='box-body'>
            <div class='col-md-12'>
              <input type="hidden" name="update" value="1">
              <div class="alert alert-info" style="background-color: #00c0ef !important; border-color: #00acd6 !important; color: #fff !important; margin-bottom: 15px; border-radius: 3px;">
                <h4><i class="icon fa fa-info"></i> Informasi</h4>
                Guru yang dipilih di sini akan secara otomatis dianggap hadir di rekap absensi gurunya dan juga tidak akan terkena poin minus jika dia tidak mengisi agenda mengajar.
              </div>
              <table class='table table-condensed table-bordered'>
                <tbody>
                  <tr>
                    <th width='200px'>Nama Kegiatan</th> 
                    <td><input type='text' class='form-control' name='nama_kegiatan' value='<?php echo htmlspecialchars($s['nama_kegiatan']); ?>' required></td>
                  </tr>
<?php
  $val_tgl_m_date = !empty($s['tanggal']) ? date('Y-m-d', strtotime($s['tanggal'])) : date('Y-m-d');
  $val_tgl_m_time = !empty($s['tanggal']) ? date('H:i', strtotime($s['tanggal'])) : '08:00';
  $val_tgl_s_date = (!empty($s['tanggal_selesai']) && $s['tanggal_selesai'] != '0000-00-00 00:00:00') ? date('Y-m-d', strtotime($s['tanggal_selesai'])) : $val_tgl_m_date;
  $val_tgl_s_time = (!empty($s['tanggal_selesai']) && $s['tanggal_selesai'] != '0000-00-00 00:00:00') ? date('H:i', strtotime($s['tanggal_selesai'])) : '16:00';
?>
                  <tr>
                    <th>Waktu Mulai</th> 
                    <td>
                      <div style='display:flex;gap:8px;align-items:center;'>
                        <input type='date' class='form-control' name='tanggal_date' value='<?php echo $val_tgl_m_date; ?>' required style='flex:1.5'>
                        <input type='time' class='form-control' name='tanggal_time' value='<?php echo $val_tgl_m_time; ?>' required style='flex:1'>
                      </div>
                    </td>
                  </tr>
                  <tr>
                    <th>Waktu Selesai</th> 
                    <td>
                      <div style='display:flex;gap:8px;align-items:center;'>
                        <input type='date' class='form-control' name='tanggal_selesai_date' value='<?php echo $val_tgl_s_date; ?>' required style='flex:1.5'>
                        <input type='time' class='form-control' name='tanggal_selesai_time' value='<?php echo $val_tgl_s_time; ?>' required style='flex:1'>
                      </div>
                    </td>
                  </tr>
                  <tr id="container_guru">
                    <th>Pilih Guru-Guru</th>
                    <td>
                      <div class="guru-selection-wrapper" style="border: 1px solid #00c0ef; border-radius: 6px; background: #fafafa; padding: 12px; margin-bottom: 5px;">
                        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid #e0e0e0;">
                          <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 11px; font-weight: bold; color: #444; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fa fa-sliders"></i> Mode Seleksi:</span>
                            <div class="btn-group btn-group-sm" role="group">
                              <button type="button" class="btn btn-warning active mode-btn-walas" onclick="switchFilterMode('walas')" style="font-weight: bold; padding: 3px 12px; border-radius: 3px 0 0 3px;"><i class="fa fa-user-secret"></i> Wali Kelas</button>
                              <button type="button" class="btn btn-default mode-btn-pengajar" onclick="switchFilterMode('pengajar')" style="font-weight: bold; padding: 3px 12px; background: #fff; border-radius: 0 3px 3px 0;"><i class="fa fa-graduation-cap"></i> Guru Pengajar</button>
                            </div>
                          </div>
                          <div>
                            <span class="label label-info guru-selected-count" style="font-size: 11px; padding: 5px 10px; border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); display: inline-block; background-color: #00c0ef !important;"><i class="fa fa-check-circle"></i> <span class="count-num">0</span> Guru Terpilih</span>
                          </div>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 6px; margin-bottom: 10px;">
                          <div style="display: flex; flex-wrap: wrap; gap: 5px; align-items: center;">
                            <button type="button" class="btn btn-xs btn-warning btn-all-mode" onclick="onClickAllMode()" title="Centang Semua Wali Kelas"><i class="fa fa-users"></i> Semua Walas</button>
                            <button type="button" class="btn btn-xs btn-success btn-t10-mode" onclick="onClickTingkatMode('X')" title="Hanya Tingkat 10"><i class="fa fa-user"></i> Walas 10 (X)</button>
                            <button type="button" class="btn btn-xs btn-success btn-t11-mode" onclick="onClickTingkatMode('XI')" title="Hanya Tingkat 11"><i class="fa fa-user"></i> Walas 11 (XI)</button>
                            <button type="button" class="btn btn-xs btn-success btn-t12-mode" onclick="onClickTingkatMode('XII')" title="Hanya Tingkat 12"><i class="fa fa-user"></i> Walas 12 (XII)</button>
                            
                            <select class="form-control input-sm select-kelas-spesifik" style="width: auto; display: none; height: 26px; padding: 2px 6px; font-size: 11px; border-color: #00c0ef; border-radius: 3px;" onchange="checkGuruKelas(this.value); this.value='';">
                              <option value="">-- Per Kelas Spesifik --</option>
                              <?php
                                $q_opt_kelas = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas WHERE aktif='Ya' ORDER BY nama_kelas ASC");
                                while ($rk = mysql_fetch_assoc($q_opt_kelas)) {
                                    echo "<option value='" . $rk['kode_kelas'] . "'>" . htmlspecialchars($rk['nama_kelas']) . "</option>";
                                }
                              ?>
                            </select>
                          </div>

                          <div style="display: flex; gap: 5px;">
                            <button type="button" class="btn btn-xs btn-primary" onclick="checkAllGuru(true)"><i class="fa fa-check-square-o"></i> Pilih Semua</button>
                            <button type="button" class="btn btn-xs btn-danger" onclick="checkAllGuru(false)"><i class="fa fa-minus-square-o"></i> Clear</button>
                          </div>
                        </div>

                        <div class="input-group input-group-sm" style="margin-bottom: 8px;">
                          <span class="input-group-addon" style="background: #fff; border-color: #00c0ef; color: #00c0ef;"><i class="fa fa-search"></i></span>
                          <input type="text" id="search_guru" class="form-control search-guru-input" placeholder="Cari nama guru..." style="border-color: #00c0ef;">
                        </div>

                        <div class="checkbox-container" style="max-height: 250px; overflow-y: auto; border: 1px solid #ccc; padding: 10px; border-radius: 4px; background-color: #fff;">
                        <?php
                          $q_guru = mysql_query("SELECT g.nip, g.nama_guru, 
                                                 GROUP_CONCAT(DISTINCT k_wk.nama_kelas SEPARATOR ', ') as nama_kelas_wk,
                                                 GROUP_CONCAT(DISTINCT k_all.kode_kelas SEPARATOR ',') as list_kode_kelas,
                                                 GROUP_CONCAT(DISTINCT k_all.nama_kelas SEPARATOR '||') as list_nama_kelas 
                                                 FROM rb_guru g 
                                                 LEFT JOIN rb_kelas k_wk ON g.nip = k_wk.nip AND k_wk.aktif = 'Ya'
                                                 LEFT JOIN (
                                                     SELECT nip, kode_kelas FROM rb_jadwal_pelajaran
                                                     UNION
                                                     SELECT nip, kode_kelas FROM rb_kelas WHERE aktif = 'Ya'
                                                 ) AS j_k ON g.nip = j_k.nip 
                                                 LEFT JOIN rb_kelas k_all ON j_k.kode_kelas = k_all.kode_kelas AND k_all.aktif = 'Ya'
                                                 WHERE g.id_status_keaktifan = '1' AND g.id_jenis_ptk = '2' 
                                                 GROUP BY g.nip 
                                                 ORDER BY g.nama_guru ASC");
                          while ($g = mysql_fetch_array($q_guru)) {
                              $checked = in_array($g['nip'], $selected_gurus) ? 'checked' : '';
                              $info_wk = !empty($g['nama_kelas_wk']) ? " <span class='label label-success' style='font-size:10px;'>Wali Kelas: " . htmlspecialchars($g['nama_kelas_wk']) . "</span>" : "";
                              
                              $tingkat_arr = array();
                              if (!empty($g['list_nama_kelas'])) {
                                  $arr_k = explode('||', $g['list_nama_kelas']);
                                  foreach ($arr_k as $nk) {
                                      $nk = trim($nk);
                                      if (substr($nk, 0, 4) == 'XII ' || $nk == 'XII') {
                                          $tingkat_arr['XII'] = true;
                                      } elseif (substr($nk, 0, 3) == 'XI ' || $nk == 'XI') {
                                          $tingkat_arr['XI'] = true;
                                      } elseif (substr($nk, 0, 2) == 'X ' || $nk == 'X') {
                                          $tingkat_arr['X'] = true;
                                      }
                                  }
                              }
                              $data_tingkat = implode(',', array_keys($tingkat_arr));
                              $data_kelas   = !empty($g['list_kode_kelas']) ? $g['list_kode_kelas'] : '';

                              // Tentukan status & tingkat Wali Kelas
                              $walas_tingkat_arr = array();
                              if (!empty($g['nama_kelas_wk'])) {
                                  $arr_wk = explode(',', $g['nama_kelas_wk']);
                                  foreach ($arr_wk as $nw) {
                                      $nw = trim($nw);
                                      if (substr($nw, 0, 4) == 'XII ' || $nw == 'XII') {
                                          $walas_tingkat_arr['XII'] = true;
                                      } elseif (substr($nw, 0, 3) == 'XI ' || $nw == 'XI') {
                                          $walas_tingkat_arr['XI'] = true;
                                      } elseif (substr($nw, 0, 2) == 'X ' || $nw == 'X') {
                                          $walas_tingkat_arr['X'] = true;
                                      }
                                  }
                              }
                              $is_walas           = !empty($walas_tingkat_arr) ? '1' : '0';
                              $data_walas_tingkat = implode(',', array_keys($walas_tingkat_arr));

                              echo "<div class='guru-item' style='margin-bottom: 5px;'>
                                      <label style='font-weight: normal; cursor: pointer;'>
                                        <input type='checkbox' name='nip_guru[]' class='guru-checkbox' value='" . $g['nip'] . "' data-tingkat='" . $data_tingkat . "' data-kelas='" . $data_kelas . "' data-is-walas='" . $is_walas . "' data-walas-tingkat='" . $data_walas_tingkat . "' $checked> 
                                        [" . $g['nip'] . "] " . htmlspecialchars($g['nama_guru']) . $info_wk . "
                                      </label>
                                    </div>";
                          }
                        ?>
                        </div>
                      </div>
                    </td>
                  </tr>
                  <tr>
                    <th>Absensi Kegiatan Siswa?</th> 
                    <td>
                      <select name='is_absensi_siswa' class='form-control' required style='border-color: #00c0ef;'>
                        <option value='Ya' <?php echo (!isset($s['is_absensi_siswa']) || $s['is_absensi_siswa'] == 'Ya') ? 'selected' : ''; ?>>Ya (Perlu Menu Absensi Siswa oleh Wali Kelas)</option>
                        <option value='Tidak' <?php echo (isset($s['is_absensi_siswa']) && $s['is_absensi_siswa'] == 'Tidak') ? 'selected' : ''; ?>>Tidak (Tanpa Absensi Siswa)</option>
                      </select>
                      <small class='text-muted'><i class='fa fa-info-circle'></i> Pilih <b>Ya</b> jika agenda ini memerlukan pengisian absensi siswa oleh Wali Kelas di menu Absensi Kegiatan Siswa.</small>
                    </td>
                  </tr>
                  <tr id="container_auto_hadir" style="display:none;">
                    <th>Hadirkan Langsung Guru pada Agenda Lampau?</th>
                    <td>
                      <select name="is_auto_hadir" id="is_auto_hadir_select" class="form-control" style="border-color: #00c0ef;">
                        <option value="Tidak" selected>Tidak (Wajibkan Guru Absen Mandiri / Tetap Alpa jika Lampau)</option>
                        <option value="Ya">Ya (Otomatis Ubah Rekap Absen & Hapus Alpa/Minus Poin untuk Guru Terpilih)</option>
                      </select>
                      <small class="text-muted"><i class="fa fa-info-circle"></i> Opsi ini muncul karena tanggal kegiatan berada pada <b>tanggal yang telah berlalu/lampau</b>. Jika memilih <b>Ya</b>, guru-guru terpilih di atas akan otomatis dicatat <b>Hadir</b> di Rekap Absensi Guru pada tanggal tersebut dan poin minus auto-alpa dicabut.</small>
                    </td>
                  </tr>
                  <tr>
                    <th>Keterangan</th> 
                    <td><textarea class='form-control' name='keterangan' rows='3'><?php echo htmlspecialchars($s['keterangan']); ?></textarea></td>
                  </tr>
                  <?php
                    $iden_sek = mysql_fetch_array(mysql_query("SELECT latitude, longitude, radius FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1"));
                    $edit_lat = ($s['latitude'] != '') ? $s['latitude'] : $iden_sek['latitude'];
                    $edit_lng = ($s['longitude'] != '') ? $s['longitude'] : $iden_sek['longitude'];
                    $edit_rad = ($s['radius'] != '') ? $s['radius'] : ($iden_sek['radius'] != '' ? $iden_sek['radius'] : 100);
                  ?>
                  <tr>
                    <th>Pilih Lokasi di Peta</th>
                    <td>
                      <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
                      <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
                      <div style="margin-bottom: 10px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                        <div class="input-group input-group-sm" style="width: 320px;">
                          <input type="text" id="search_place_edit" class="form-control" placeholder="Cari lokasi (cth: Hotel Borobudur, Jakarta)...">
                          <span class="input-group-btn">
                            <button type="button" class="btn btn-info btn-flat" id="btn_search_edit">
                              <i class="fa fa-search"></i> Cari
                            </button>
                          </span>
                        </div>
                        <button type="button" class="btn btn-sm btn-default" id="btn-edit-agenda-loc">
                          <i class="fa fa-crosshairs"></i> Lokasi Saya
                        </button>
                        <span style="color: #666; font-size: 12px;">
                          <i class="fa fa-info-circle"></i> Cari tempat atau klik/geser marker pada peta.
                        </span>
                      </div>
                      <div id="map-agenda-edit-picker" style="height: 320px; width: 100%; border-radius: 4px; border: 1px solid #ccc; background: #e5e3df;"></div>
                    </td>
                  </tr>
                  <tr>
                    <th>Latitude Kegiatan (GPS)</th> 
                    <td><input type='text' class='form-control' name='latitude' id='edit_agenda_lat' value='<?php echo htmlspecialchars($edit_lat); ?>' placeholder="Kosongkan jika sama dengan lokasi sekolah"></td>
                  </tr>
                  <tr>
                    <th>Longitude Kegiatan (GPS)</th> 
                    <td><input type='text' class='form-control' name='longitude' id='edit_agenda_lng' value='<?php echo htmlspecialchars($edit_lng); ?>' placeholder="Kosongkan jika sama dengan lokasi sekolah"></td>
                  </tr>
                  <tr>
                    <th>Radius Absensi (Meter)</th> 
                    <td><input type='number' class='form-control' name='radius' id='edit_agenda_rad' value='<?php echo htmlspecialchars($edit_rad); ?>' placeholder="Radius dalam meter"></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class='box-footer'>
            <button type='submit' name='update' class='btn btn-info'>Simpan Perubahan</button>
            <a href='index.php?view=agenda_kegiatan_guru' class='btn btn-default pull-right'>Batal</a>
          </div>
        </form>
      </div>
    </div>

    <script type="text/javascript">
      $(document).ready(function() {
        var defaultLat = parseFloat($('#edit_agenda_lat').val()) || -6.2088;
        var defaultLng = parseFloat($('#edit_agenda_lng').val()) || 106.8456;
        var defaultRadius = parseInt($('#edit_agenda_rad').val()) || 100;

        var map = L.map('map-agenda-edit-picker').setView([defaultLat, defaultLng], 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
          maxZoom: 19,
          attribution: '© OpenStreetMap'
        }).addTo(map);

        var marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);
        var circle = L.circle([defaultLat, defaultLng], {
          color: '#00c0ef',
          fillColor: '#00c0ef',
          fillOpacity: 0.25,
          radius: defaultRadius
        }).addTo(map);

        function updateCoords(lat, lng) {
          $('#edit_agenda_lat').val(lat.toFixed(6));
          $('#edit_agenda_lng').val(lng.toFixed(6));
          marker.setLatLng([lat, lng]);
          circle.setLatLng([lat, lng]);
        }

        map.on('click', function(e) {
          updateCoords(e.latlng.lat, e.latlng.lng);
        });

        marker.on('dragend', function(e) {
          var latlng = marker.getLatLng();
          updateCoords(latlng.lat, latlng.lng);
        });

        $('#edit_agenda_lat, #edit_agenda_lng').on('input change', function() {
          var lat = parseFloat($('#edit_agenda_lat').val());
          var lng = parseFloat($('#edit_agenda_lng').val());
          if (!isNaN(lat) && !isNaN(lng)) {
            map.setView([lat, lng], map.getZoom());
            marker.setLatLng([lat, lng]);
            circle.setLatLng([lat, lng]);
          }
        });

        $('#edit_agenda_rad').on('input change', function() {
          var r = parseInt($(this).val()) || 0;
          circle.setRadius(r);
        });

        function searchLocationEdit(query) {
          if (!query || query.trim() === '') return;
          var btn = $('#btn_search_edit');
          btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
          $.ajax({
            url: 'https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(query),
            type: 'GET',
            dataType: 'json',
            success: function(res) {
              btn.prop('disabled', false).html('<i class="fa fa-search"></i> Cari');
              if (res && res.length > 0) {
                var lat = parseFloat(res[0].lat);
                var lon = parseFloat(res[0].lon);
                map.setView([lat, lon], 16);
                updateCoords(lat, lon);
              } else {
                if (typeof Swal !== 'undefined') {
                  Swal.fire('Lokasi Tidak Ditemukan', 'Lokasi ' + query + ' tidak ditemukan. Coba ketik nama tempat yang lebih spesifik.', 'warning');
                } else {
                  alert('Lokasi ' + query + ' tidak ditemukan. Coba ketik nama tempat yang lebih spesifik.');
                }
              }
            },
            error: function() {
              btn.prop('disabled', false).html('<i class="fa fa-search"></i> Cari');
              if (typeof Swal !== 'undefined') {
                Swal.fire('Gagal', 'Gagal mencari lokasi.', 'error');
              } else {
                alert('Gagal mencari lokasi.');
              }
            }
          });
        }

        $('#btn_search_edit').on('click', function() {
          searchLocationEdit($('#search_place_edit').val());
        });

        $('#search_place_edit').on('keypress', function(e) {
          if (e.which === 13) {
            e.preventDefault();
            searchLocationEdit($(this).val());
          }
        });

        $('#btn-edit-agenda-loc').on('click', function() {
          if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(pos) {
              var lat = pos.coords.latitude;
              var lng = pos.coords.longitude;
              map.setView([lat, lng], 17);
              updateCoords(lat, lng);
            }, function() {
              if (typeof Swal !== 'undefined') {
                Swal.fire('Akses GPS Gagal', 'Gagal mengambil lokasi Anda. Pastikan izin GPS diaktifkan.', 'warning');
              } else {
                alert('Gagal mengambil lokasi Anda. Pastikan izin GPS diaktifkan.');
              }
            });
          }
        });

        setTimeout(function() {
          map.invalidateSize();
        }, 400);
      });
    </script>

    <script type="text/javascript">
      var currentFilterMode = 'walas';

      function updateGuruCount() {
          var count = $('.guru-checkbox:checked').length;
          $('.guru-selected-count .count-num').text(count);
      }

      function switchFilterMode(mode) {
          checkAllGuru(false);
          currentFilterMode = mode;
          if (mode === 'pengajar') {
              $('.select-kelas-spesifik').show();
              $('.mode-btn-pengajar').addClass('btn-warning active').removeClass('btn-default').css('background', '');
              $('.mode-btn-walas').removeClass('btn-warning active').addClass('btn-default').css('background', '#fff');
              
              $('.btn-all-mode').html('<i class="fa fa-users"></i> Semua Pengajar').attr('title', 'Centang Semua Guru Pengajar');
              $('.btn-t10-mode').html('<i class="fa fa-user"></i> Pengajar 10 (X)').attr('title', 'Hanya Guru Pengajar Tingkat 10');
              $('.btn-t11-mode').html('<i class="fa fa-user"></i> Pengajar 11 (XI)').attr('title', 'Hanya Guru Pengajar Tingkat 11');
              $('.btn-t12-mode').html('<i class="fa fa-user"></i> Pengajar 12 (XII)').attr('title', 'Hanya Guru Pengajar Tingkat 12');
          } else {
              $('.select-kelas-spesifik').hide();
              $('.mode-btn-walas').addClass('btn-warning active').removeClass('btn-default').css('background', '');
              $('.mode-btn-pengajar').removeClass('btn-warning active').addClass('btn-default').css('background', '#fff');
              
              $('.btn-all-mode').html('<i class="fa fa-users"></i> Semua Walas').attr('title', 'Centang Semua Wali Kelas');
              $('.btn-t10-mode').html('<i class="fa fa-user"></i> Walas 10 (X)').attr('title', 'Hanya Wali Kelas Tingkat 10');
              $('.btn-t11-mode').html('<i class="fa fa-user"></i> Walas 11 (XI)').attr('title', 'Hanya Wali Kelas Tingkat 11');
              $('.btn-t12-mode').html('<i class="fa fa-user"></i> Walas 12 (XII)').attr('title', 'Hanya Wali Kelas Tingkat 12');
          }
      }

      function onClickAllMode() {
          checkAllGuru(false);
          if (currentFilterMode === 'pengajar') {
              checkSemuaPengajar();
          } else {
              checkSemuaWalas();
          }
          updateGuruCount();
      }

      function onClickTingkatMode(tingkat) {
          checkAllGuru(false);
          if (currentFilterMode === 'pengajar') {
              checkGuruTingkat(tingkat);
          } else {
              checkWalasTingkat(tingkat);
          }
          updateGuruCount();
      }

      function checkAllGuru(status) {
          $('.guru-checkbox:visible').prop('checked', status);
          updateGuruCount();
      }

      function checkSemuaWalas() {
          $('.guru-checkbox').each(function() {
              var isW = $(this).attr('data-is-walas') || '0';
              if (isW === '1') {
                  $(this).prop('checked', true);
              }
          });
      }

      function checkSemuaPengajar() {
          $('.guru-checkbox').each(function() {
              var t = $(this).attr('data-tingkat') || '';
              var k = $(this).attr('data-kelas') || '';
              if (t !== '' || k !== '') {
                  $(this).prop('checked', true);
              }
          });
      }

      function checkWalasTingkat(tingkat) {
          $('.guru-checkbox').each(function() {
              var wt = $(this).attr('data-walas-tingkat') || '';
              var wtArr = wt.split(',');
              if (wtArr.indexOf(tingkat) !== -1) {
                  $(this).prop('checked', true);
              }
          });
      }

      function checkGuruTingkat(tingkat) {
          $('.guru-checkbox').each(function() {
              var t = $(this).attr('data-tingkat') || '';
              var tArr = t.split(',');
              if (tArr.indexOf(tingkat) !== -1) {
                  $(this).prop('checked', true);
              }
          });
      }

      function checkGuruKelas(kodeKelas) {
          if (!kodeKelas) return;
          checkAllGuru(false);
          $('.guru-checkbox').each(function() {
              var k = $(this).attr('data-kelas') || '';
              var kArr = k.split(',');
              if (kArr.indexOf(kodeKelas) !== -1) {
                  $(this).prop('checked', true);
              }
          });
          updateGuruCount();
      }

      function checkPastDate() {
          var inputDateStr = $('input[name="tanggal_date"]').val();
          if (!inputDateStr) return;
          
          var parts = inputDateStr.split('-');
          if (parts.length !== 3) return;
          
          var selYear = parseInt(parts[0], 10);
          var selMonth = parseInt(parts[1], 10) - 1;
          var selDay = parseInt(parts[2], 10);
          var selectedDate = new Date(selYear, selMonth, selDay);
          
          var today = new Date();
          today.setHours(0,0,0,0);
          
          if (selectedDate < today) {
              $('#container_auto_hadir').show();
          } else {
              $('#container_auto_hadir').hide();
              $('#is_auto_hadir_select').val('Tidak');
          }
      }

      $(document).ready(function() {
          updateGuruCount();
          $(document).on('change', '.guru-checkbox', function() {
              updateGuruCount();
          });

          checkPastDate();
          $('input[name="tanggal_date"]').on('change keyup input', function() {
              checkPastDate();
          });

          $('#search_guru').on('keyup', function() {
              var value = $(this).val().toLowerCase();
              $('.guru-item').filter(function() {
                  $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
              });
          });

          $('#form-agenda-edit').on('submit', function(e) {
              var form = this;
              if (!form.hasConfirmed) {
                  e.preventDefault();
                  Swal.fire({
                      title: 'Konfirmasi Penyimpanan',
                      text: 'Guru yang dipilih di sini akan secara otomatis dianggap hadir di rekap absensi gurunya dan juga tidak akan terkena poin minus jika dia tidak mengisi agenda mengajar. Yakin ingin menyimpan agenda kegiatan ini?',
                      icon: 'warning',
                      showCancelButton: true,
                      confirmButtonColor: '#3085d6',
                      cancelButtonColor: '#d33',
                      confirmButtonText: 'Ya, Simpan!',
                      cancelButtonText: 'Batal'
                  }).then((result) => {
                      if (result.isConfirmed) {
                          // Tampilkan loading screen manual
                          Swal.fire({
                              title: 'Memproses...',
                              text: 'Mohon tunggu sebentar',
                              allowOutsideClick: false,
                              allowEscapeKey: false,
                              showConfirmButton: false,
                              didOpen: function() {
                                  Swal.showLoading();
                              }
                          });
                          form.hasConfirmed = true;
                          form.submit();
                      }
                  });
              }
          });
      });
    </script>

<?php
} elseif ($_GET['act'] == 'tambah') {
    // Handle Save Add
    if (isset($_POST['tambah'])) {
        $nama_kegiatan   = mysql_real_escape_string($_POST['nama_kegiatan']);
        $tgl_m_raw       = trim(str_replace('/', '-', $_POST['tanggal_date'])) . ' ' . trim($_POST['tanggal_time']);
        $tgl_s_raw       = !empty($_POST['tanggal_selesai_date']) ? (trim(str_replace('/', '-', $_POST['tanggal_selesai_date'])) . ' ' . trim($_POST['tanggal_selesai_time'])) : $tgl_m_raw;
        $tanggal         = date('Y-m-d H:i:s', strtotime($tgl_m_raw));
        $tanggal_selesai = date('Y-m-d H:i:s', strtotime($tgl_s_raw));

        if (strtotime($tanggal_selesai) < strtotime($tanggal)) {
            show_sweetalert_error('Validasi Gagal!', 'Waktu Selesai tidak boleh lebih awal dari Waktu Mulai.');
        }
        $tipe_guru       = 'tertentu';
        $is_absensi_siswa= isset($_POST['is_absensi_siswa']) ? mysql_real_escape_string($_POST['is_absensi_siswa']) : 'Ya';
        $keterangan      = mysql_real_escape_string($_POST['keterangan']);
        $latitude        = mysql_real_escape_string($_POST['latitude']);
        $longitude       = mysql_real_escape_string($_POST['longitude']);
        $radius          = intval($_POST['radius']);
        $user_input      = mysql_real_escape_string($_SESSION['id']);
        
        // Hitung nama hari dari tanggal
        $hari_inggris = date('l', strtotime($tanggal));
        $nama_hari_indo = array('Sunday'=>'Minggu', 'Monday'=>'Senin', 'Tuesday'=>'Selasa', 'Wednesday'=>'Rabu', 'Thursday'=>'Kamis', 'Friday'=>'Jumat', 'Saturday'=>'Sabtu');
        $hari = $nama_hari_indo[$hari_inggris];
        
        $insert = mysql_query("INSERT INTO rb_agenda_kegiatan_kurikulum (nama_kegiatan, tanggal, tanggal_selesai, hari, tipe_guru, is_absensi_siswa, keterangan, latitude, longitude, radius, waktu_input, user_input) 
                               VALUES ('$nama_kegiatan', '$tanggal', '$tanggal_selesai', '$hari', '$tipe_guru', '$is_absensi_siswa', '$keterangan', '$latitude', '$longitude', '$radius', NOW(), '$user_input')");
        
        if ($insert) {
            $id_new = mysql_insert_id();
            
            // Insert daftar guru jika tipe_guru = tertentu
            if ($tipe_guru == 'tertentu' && isset($_POST['nip_guru']) && is_array($_POST['nip_guru'])) {
                foreach ($_POST['nip_guru'] as $nip) {
                    $nip = mysql_real_escape_string($nip);
                    mysql_query("INSERT INTO rb_agenda_kegiatan_kurikulum_guru (id_agenda_kegiatan, nip) VALUES ('$id_new', '$nip')");
                }
            }
            
            // Hapus penalti alpa & minus poin lama jika ada untuk rentang tanggal agenda ini
            $tgl_m_clean = date('Y-m-d', strtotime($tanggal));
            $tgl_s_clean = date('Y-m-d', strtotime($tanggal_selesai));
            $poin_m_clean = mysql_fetch_array(mysql_query("SELECT id_poin FROM rb_master_poin_kinerja WHERE tipe_input='Sistem' AND nama_kegiatan LIKE '%Pembelajaran%' LIMIT 1"));
            $id_poin_clean = $poin_m_clean ? $poin_m_clean['id_poin'] : 3;

            if (isset($_POST['nip_guru']) && is_array($_POST['nip_guru'])) {
                foreach ($_POST['nip_guru'] as $nip_clean) {
                    $nip_clean = mysql_real_escape_string($nip_clean);
                    mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE nip = '$nip_clean' AND id_poin = '$id_poin_clean' AND DATE(created_at) BETWEEN '$tgl_m_clean' AND '$tgl_s_clean'");
                    mysql_query("DELETE FROM rb_rekap_absen_guru WHERE nip = '$nip_clean' AND keterangan LIKE 'Auto:%' AND tanggal BETWEEN '$tgl_m_clean' AND '$tgl_s_clean'");
                }
            }

            // === AUTO-PRESENSI GURU PADA AGENDA LAMPAU (OPSI 1) ===
            $is_auto_hadir = isset($_POST['is_auto_hadir']) ? $_POST['is_auto_hadir'] : 'Tidak';
            $today_str     = date('Y-m-d');
            if ($is_auto_hadir == 'Ya' && $tgl_m_clean < $today_str && isset($_POST['nip_guru']) && is_array($_POST['nip_guru'])) {
                $nips_to_hadir = array();
                foreach ($_POST['nip_guru'] as $nip_item) {
                    $nips_to_hadir[] = mysql_real_escape_string($nip_item);
                }

                $cur_tgl = $tgl_m_clean;
                while ($cur_tgl <= $tgl_s_clean && $cur_tgl < $today_str) {
                    foreach ($nips_to_hadir as $nip_h) {
                        mysql_query("DELETE FROM rb_rekap_absen_guru WHERE nip = '$nip_h' AND tanggal = '$cur_tgl' AND keterangan LIKE 'Auto:%'");
                        if ($id_poin_clean) {
                            mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE nip = '$nip_h' AND id_poin = '$id_poin_clean' AND DATE(created_at) = '$cur_tgl'");
                        }

                        $cek_rk = mysql_query("SELECT id_absensi FROM rb_rekap_absen_guru WHERE nip = '$nip_h' AND tanggal = '$cur_tgl'");
                        if ($cek_rk && mysql_num_rows($cek_rk) > 0) {
                            mysql_query("UPDATE rb_rekap_absen_guru SET kode_kehadiran = 'Hadir', keterangan = 'Hadir Agenda Kegiatan (Disetujui Waka)', status = '1', waktu_input = NOW() WHERE nip = '$nip_h' AND tanggal = '$cur_tgl'");
                        } else {
                            mysql_query("INSERT INTO rb_rekap_absen_guru (nip, kode_kehadiran, foto_bukti, keterangan, tanggal, waktu_input, status) VALUES ('$nip_h', 'Hadir', '', 'Hadir Agenda Kegiatan (Disetujui Waka)', '$cur_tgl', NOW(), '1')");
                        }
                    }
                    $cur_tgl = date('Y-m-d', strtotime('+1 day', strtotime($cur_tgl)));
                }
            }

            
            echo "<script>document.location='index.php?view=agenda_kegiatan_guru';</script>";
            exit;
        } else {
            echo "<div class='alert alert-danger'>Gagal menambahkan agenda kegiatan: " . mysql_error() . "</div>";
        }
    }
?>
    <div class='col-md-12'>
      <div class='box box-info'>
        <div class='box-header with-border'>
          <h3 class='box-title'>Tambah Agenda Kegiatan Guru</h3>
        </div>
        <form method='POST' class='form-horizontal' action='' id='form-agenda-tambah' data-no-sweet="true">
          <div class='box-body'>
            <div class='col-md-12'>
              <input type="hidden" name="tambah" value="1">
              <div class="alert alert-info" style="background-color: #00c0ef !important; border-color: #00acd6 !important; color: #fff !important; margin-bottom: 15px; border-radius: 3px;">
                <h4><i class="icon fa fa-info"></i> Informasi</h4>
                Guru yang dipilih di sini akan secara otomatis dianggap hadir di rekap absensi gurunya dan juga tidak akan terkena poin minus jika dia tidak mengisi agenda mengajar.
              </div>
              <table class='table table-condensed table-bordered'>
                <tbody>
                  <tr>
                    <th width='200px'>Nama Kegiatan</th> 
                    <td><input type='text' class='form-control' name='nama_kegiatan' required placeholder="Misal: Rapat Pleno, MGMP Sekolah, dll."></td>
                  </tr>
                  <tr>
                    <th>Waktu Mulai</th> 
                    <td>
                      <div style='display:flex;gap:8px;align-items:center;'>
                        <input type='date' class='form-control' name='tanggal_date' required value='<?php echo date('Y-m-d'); ?>' style='flex:1.5'>
                        <input type='time' class='form-control' name='tanggal_time' required value='08:00' style='flex:1'>
                      </div>
                    </td>
                  </tr>
                  <tr>
                    <th>Waktu Selesai</th> 
                    <td>
                      <div style='display:flex;gap:8px;align-items:center;'>
                        <input type='date' class='form-control' name='tanggal_selesai_date' required value='<?php echo date('Y-m-d'); ?>' style='flex:1.5'>
                        <input type='time' class='form-control' name='tanggal_selesai_time' required value='16:00' style='flex:1'>
                      </div>
                    </td>
                  </tr>
                  <tr id="container_guru">
                    <th>Pilih Guru-Guru</th>
                    <td>
                      <div class="guru-selection-wrapper" style="border: 1px solid #00c0ef; border-radius: 6px; background: #fafafa; padding: 12px; margin-bottom: 5px;">
                        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid #e0e0e0;">
                          <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 11px; font-weight: bold; color: #444; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fa fa-sliders"></i> Mode Seleksi:</span>
                            <div class="btn-group btn-group-sm" role="group">
                              <button type="button" class="btn btn-warning active mode-btn-walas" onclick="switchFilterMode('walas')" style="font-weight: bold; padding: 3px 12px; border-radius: 3px 0 0 3px;"><i class="fa fa-user-secret"></i> Wali Kelas</button>
                              <button type="button" class="btn btn-default mode-btn-pengajar" onclick="switchFilterMode('pengajar')" style="font-weight: bold; padding: 3px 12px; background: #fff; border-radius: 0 3px 3px 0;"><i class="fa fa-graduation-cap"></i> Guru Pengajar</button>
                            </div>
                          </div>
                          <div>
                            <span class="label label-info guru-selected-count" style="font-size: 11px; padding: 5px 10px; border-radius: 12px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); display: inline-block; background-color: #00c0ef !important;"><i class="fa fa-check-circle"></i> <span class="count-num">0</span> Guru Terpilih</span>
                          </div>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 6px; margin-bottom: 10px;">
                          <div style="display: flex; flex-wrap: wrap; gap: 5px; align-items: center;">
                            <button type="button" class="btn btn-xs btn-warning btn-all-mode" onclick="onClickAllMode()" title="Centang Semua Wali Kelas"><i class="fa fa-users"></i> Semua Walas</button>
                            <button type="button" class="btn btn-xs btn-success btn-t10-mode" onclick="onClickTingkatMode('X')" title="Hanya Tingkat 10"><i class="fa fa-user"></i> Walas 10 (X)</button>
                            <button type="button" class="btn btn-xs btn-success btn-t11-mode" onclick="onClickTingkatMode('XI')" title="Hanya Tingkat 11"><i class="fa fa-user"></i> Walas 11 (XI)</button>
                            <button type="button" class="btn btn-xs btn-success btn-t12-mode" onclick="onClickTingkatMode('XII')" title="Hanya Tingkat 12"><i class="fa fa-user"></i> Walas 12 (XII)</button>
                            
                            <select class="form-control input-sm select-kelas-spesifik" style="width: auto; display: none; height: 26px; padding: 2px 6px; font-size: 11px; border-color: #00c0ef; border-radius: 3px;" onchange="checkGuruKelas(this.value); this.value='';">
                              <option value="">-- Per Kelas Spesifik --</option>
                              <?php
                                $q_opt_kelas = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas WHERE aktif='Ya' ORDER BY nama_kelas ASC");
                                while ($rk = mysql_fetch_assoc($q_opt_kelas)) {
                                    echo "<option value='" . $rk['kode_kelas'] . "'>" . htmlspecialchars($rk['nama_kelas']) . "</option>";
                                }
                              ?>
                            </select>
                          </div>

                          <div style="display: flex; gap: 5px;">
                            <button type="button" class="btn btn-xs btn-primary" onclick="checkAllGuru(true)"><i class="fa fa-check-square-o"></i> Pilih Semua</button>
                            <button type="button" class="btn btn-xs btn-danger" onclick="checkAllGuru(false)"><i class="fa fa-minus-square-o"></i> Clear</button>
                          </div>
                        </div>

                        <div class="input-group input-group-sm" style="margin-bottom: 8px;">
                          <span class="input-group-addon" style="background: #fff; border-color: #00c0ef; color: #00c0ef;"><i class="fa fa-search"></i></span>
                          <input type="text" id="search_guru" class="form-control search-guru-input" placeholder="Cari nama guru..." style="border-color: #00c0ef;">
                        </div>

                        <div class="checkbox-container" style="max-height: 250px; overflow-y: auto; border: 1px solid #ccc; padding: 10px; border-radius: 4px; background-color: #fff;">
                        <?php
                          $q_guru = mysql_query("SELECT g.nip, g.nama_guru, 
                                                 GROUP_CONCAT(DISTINCT k_wk.nama_kelas SEPARATOR ', ') as nama_kelas_wk,
                                                 GROUP_CONCAT(DISTINCT k_all.kode_kelas SEPARATOR ',') as list_kode_kelas,
                                                 GROUP_CONCAT(DISTINCT k_all.nama_kelas SEPARATOR '||') as list_nama_kelas 
                                                 FROM rb_guru g 
                                                 LEFT JOIN rb_kelas k_wk ON g.nip = k_wk.nip AND k_wk.aktif = 'Ya'
                                                 LEFT JOIN (
                                                     SELECT nip, kode_kelas FROM rb_jadwal_pelajaran
                                                     UNION
                                                     SELECT nip, kode_kelas FROM rb_kelas WHERE aktif = 'Ya'
                                                 ) AS j_k ON g.nip = j_k.nip 
                                                 LEFT JOIN rb_kelas k_all ON j_k.kode_kelas = k_all.kode_kelas AND k_all.aktif = 'Ya'
                                                 WHERE g.id_status_keaktifan = '1' AND g.id_jenis_ptk = '2' 
                                                 GROUP BY g.nip 
                                                 ORDER BY g.nama_guru ASC");
                          while ($g = mysql_fetch_array($q_guru)) {
                              $info_wk = !empty($g['nama_kelas_wk']) ? " <span class='label label-success' style='font-size:10px;'>Wali Kelas: " . htmlspecialchars($g['nama_kelas_wk']) . "</span>" : "";
                              
                              $tingkat_arr = array();
                              if (!empty($g['list_nama_kelas'])) {
                                  $arr_k = explode('||', $g['list_nama_kelas']);
                                  foreach ($arr_k as $nk) {
                                      $nk = trim($nk);
                                      if (substr($nk, 0, 4) == 'XII ' || $nk == 'XII') {
                                          $tingkat_arr['XII'] = true;
                                      } elseif (substr($nk, 0, 3) == 'XI ' || $nk == 'XI') {
                                          $tingkat_arr['XI'] = true;
                                      } elseif (substr($nk, 0, 2) == 'X ' || $nk == 'X') {
                                          $tingkat_arr['X'] = true;
                                      }
                                  }
                              }
                              $data_tingkat = implode(',', array_keys($tingkat_arr));
                              $data_kelas   = !empty($g['list_kode_kelas']) ? $g['list_kode_kelas'] : '';

                              // Tentukan status & tingkat Wali Kelas
                              $walas_tingkat_arr = array();
                              if (!empty($g['nama_kelas_wk'])) {
                                  $arr_wk = explode(',', $g['nama_kelas_wk']);
                                  foreach ($arr_wk as $nw) {
                                      $nw = trim($nw);
                                      if (substr($nw, 0, 4) == 'XII ' || $nw == 'XII') {
                                          $walas_tingkat_arr['XII'] = true;
                                      } elseif (substr($nw, 0, 3) == 'XI ' || $nw == 'XI') {
                                          $walas_tingkat_arr['XI'] = true;
                                      } elseif (substr($nw, 0, 2) == 'X ' || $nw == 'X') {
                                          $walas_tingkat_arr['X'] = true;
                                      }
                                  }
                              }
                              $is_walas           = !empty($walas_tingkat_arr) ? '1' : '0';
                              $data_walas_tingkat = implode(',', array_keys($walas_tingkat_arr));

                              echo "<div class='guru-item' style='margin-bottom: 5px;'>
                                      <label style='font-weight: normal; cursor: pointer;'>
                                        <input type='checkbox' name='nip_guru[]' class='guru-checkbox' value='" . $g['nip'] . "' data-tingkat='" . $data_tingkat . "' data-kelas='" . $data_kelas . "' data-is-walas='" . $is_walas . "' data-walas-tingkat='" . $data_walas_tingkat . "'> 
                                        [" . $g['nip'] . "] " . htmlspecialchars($g['nama_guru']) . $info_wk . "
                                      </label>
                                    </div>";
                          }
                        ?>
                        </div>
                      </div>
                    </td>
                  </tr>
                  <tr>
                    <th>Absensi Kegiatan Siswa?</th> 
                    <td>
                      <select name='is_absensi_siswa' class='form-control' required style='border-color: #00c0ef;'>
                        <option value='Ya' selected>Ya (Perlu Menu Absensi Siswa oleh Wali Kelas)</option>
                        <option value='Tidak'>Tidak (Tanpa Absensi Siswa)</option>
                      </select>
                      <small class='text-muted'><i class='fa fa-info-circle'></i> Pilih <b>Ya</b> jika agenda ini memerlukan pengisian absensi siswa oleh Wali Kelas di menu Absensi Kegiatan Siswa.</small>
                    </td>
                  </tr>
                  <tr id="container_auto_hadir" style="display:none;">
                    <th>Hadirkan Langsung Guru pada Agenda Lampau?</th>
                    <td>
                      <select name="is_auto_hadir" id="is_auto_hadir_select" class="form-control" style="border-color: #00c0ef;">
                        <option value="Tidak" selected>Tidak (Wajibkan Guru Absen Mandiri / Tetap Alpa jika Lampau)</option>
                        <option value="Ya">Ya (Otomatis Ubah Rekap Absen & Hapus Alpa/Minus Poin untuk Guru Terpilih)</option>
                      </select>
                      <small class="text-muted"><i class="fa fa-info-circle"></i> Opsi ini muncul karena tanggal kegiatan berada pada <b>tanggal yang telah berlalu/lampau</b>. Jika memilih <b>Ya</b>, guru-guru terpilih di atas akan otomatis dicatat <b>Hadir</b> di Rekap Absensi Guru pada tanggal tersebut dan poin minus auto-alpa dicabut.</small>
                    </td>
                  </tr>
                  <tr>
                    <th>Keterangan</th> 
                    <td><textarea class='form-control' name='keterangan' rows='3' placeholder="Keterangan tambahan mengenai kegiatan..."></textarea></td>
                  </tr>
                  <?php
                    $iden_sek = mysql_fetch_array(mysql_query("SELECT latitude, longitude, radius FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1"));
                    $def_lat = isset($iden_sek['latitude']) && $iden_sek['latitude'] != '' ? $iden_sek['latitude'] : '-6.2088';
                    $def_lng = isset($iden_sek['longitude']) && $iden_sek['longitude'] != '' ? $iden_sek['longitude'] : '106.8456';
                    $def_rad = isset($iden_sek['radius']) && $iden_sek['radius'] != '' ? $iden_sek['radius'] : 100;
                  ?>
                  <tr>
                    <th>Pilih Lokasi di Peta</th>
                    <td>
                      <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
                      <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
                      <div style="margin-bottom: 10px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                        <div class="input-group input-group-sm" style="width: 320px;">
                          <input type="text" id="search_place_add" class="form-control" placeholder="Cari lokasi (cth: Hotel Borobudur, Jakarta)...">
                          <span class="input-group-btn">
                            <button type="button" class="btn btn-info btn-flat" id="btn_search_add">
                              <i class="fa fa-search"></i> Cari
                            </button>
                          </span>
                        </div>
                        <button type="button" class="btn btn-sm btn-default" id="btn-add-agenda-loc">
                          <i class="fa fa-crosshairs"></i> Lokasi Saya
                        </button>
                        <span style="color: #666; font-size: 12px;">
                          <i class="fa fa-info-circle"></i> Cari tempat atau klik/geser marker pada peta.
                        </span>
                      </div>
                      <div id="map-agenda-tambah-picker" style="height: 320px; width: 100%; border-radius: 4px; border: 1px solid #ccc; background: #e5e3df;"></div>
                    </td>
                  </tr>
                  <tr>
                    <th>Latitude Kegiatan (GPS)</th> 
                    <td><input type='text' class='form-control' name='latitude' id='add_agenda_lat' value='<?php echo htmlspecialchars($def_lat); ?>' placeholder="Misal: -6.2088 (Default lokasi sekolah)"></td>
                  </tr>
                  <tr>
                    <th>Longitude Kegiatan (GPS)</th> 
                    <td><input type='text' class='form-control' name='longitude' id='add_agenda_lng' value='<?php echo htmlspecialchars($def_lng); ?>' placeholder="Misal: 106.8456 (Default lokasi sekolah)"></td>
                  </tr>
                  <tr>
                    <th>Radius Absensi (Meter)</th> 
                    <td><input type='number' class='form-control' name='radius' id='add_agenda_rad' value='<?php echo htmlspecialchars($def_rad); ?>' placeholder="100"></td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class='box-footer'>
            <button type='submit' name='tambah' class='btn btn-info'>Tambahkan</button>
            <a href='index.php?view=agenda_kegiatan_guru' class='btn btn-default pull-right'>Batal</a>
          </div>
        </form>
      </div>
    </div>

    <script type="text/javascript">
      $(document).ready(function() {
        var defaultLat = parseFloat($('#add_agenda_lat').val()) || -6.2088;
        var defaultLng = parseFloat($('#add_agenda_lng').val()) || 106.8456;
        var defaultRadius = parseInt($('#add_agenda_rad').val()) || 100;

        var map = L.map('map-agenda-tambah-picker').setView([defaultLat, defaultLng], 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
          maxZoom: 19,
          attribution: '© OpenStreetMap'
        }).addTo(map);

        var marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);
        var circle = L.circle([defaultLat, defaultLng], {
          color: '#00c0ef',
          fillColor: '#00c0ef',
          fillOpacity: 0.25,
          radius: defaultRadius
        }).addTo(map);

        function updateCoords(lat, lng) {
          $('#add_agenda_lat').val(lat.toFixed(6));
          $('#add_agenda_lng').val(lng.toFixed(6));
          marker.setLatLng([lat, lng]);
          circle.setLatLng([lat, lng]);
        }

        map.on('click', function(e) {
          updateCoords(e.latlng.lat, e.latlng.lng);
        });

        marker.on('dragend', function(e) {
          var latlng = marker.getLatLng();
          updateCoords(latlng.lat, latlng.lng);
        });

        $('#add_agenda_lat, #add_agenda_lng').on('input change', function() {
          var lat = parseFloat($('#add_agenda_lat').val());
          var lng = parseFloat($('#add_agenda_lng').val());
          if (!isNaN(lat) && !isNaN(lng)) {
            map.setView([lat, lng], map.getZoom());
            marker.setLatLng([lat, lng]);
            circle.setLatLng([lat, lng]);
          }
        });

        $('#add_agenda_rad').on('input change', function() {
          var r = parseInt($(this).val()) || 0;
          circle.setRadius(r);
        });

        function searchLocationAdd(query) {
          if (!query || query.trim() === '') return;
          var btn = $('#btn_search_add');
          btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
          $.ajax({
            url: 'https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(query),
            type: 'GET',
            dataType: 'json',
            success: function(res) {
              btn.prop('disabled', false).html('<i class="fa fa-search"></i> Cari');
              if (res && res.length > 0) {
                var lat = parseFloat(res[0].lat);
                var lon = parseFloat(res[0].lon);
                map.setView([lat, lon], 16);
                updateCoords(lat, lon);
              } else {
                if (typeof Swal !== 'undefined') {
                  Swal.fire('Lokasi Tidak Ditemukan', 'Lokasi ' + query + ' tidak ditemukan. Coba ketik nama tempat yang lebih spesifik.', 'warning');
                } else {
                  alert('Lokasi ' + query + ' tidak ditemukan. Coba ketik nama tempat yang lebih spesifik.');
                }
              }
            },
            error: function() {
              btn.prop('disabled', false).html('<i class="fa fa-search"></i> Cari');
              if (typeof Swal !== 'undefined') {
                Swal.fire('Gagal', 'Gagal mencari lokasi.', 'error');
              } else {
                alert('Gagal mencari lokasi.');
              }
            }
          });
        }

        $('#btn_search_add').on('click', function() {
          searchLocationAdd($('#search_place_add').val());
        });

        $('#search_place_add').on('keypress', function(e) {
          if (e.which === 13) {
            e.preventDefault();
            searchLocationAdd($(this).val());
          }
        });

        $('#btn-add-agenda-loc').on('click', function() {
          if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(pos) {
              var lat = pos.coords.latitude;
              var lng = pos.coords.longitude;
              map.setView([lat, lng], 17);
              updateCoords(lat, lng);
            }, function() {
              if (typeof Swal !== 'undefined') {
                Swal.fire('Akses GPS Gagal', 'Gagal mengambil lokasi Anda. Pastikan izin GPS diaktifkan.', 'warning');
              } else {
                alert('Gagal mengambil lokasi Anda. Pastikan izin GPS diaktifkan.');
              }
            });
          }
        });

        setTimeout(function() {
          map.invalidateSize();
        }, 400);
      });
    </script>

    <script type="text/javascript">
      var currentFilterMode = 'walas';

      function updateGuruCount() {
          var count = $('.guru-checkbox:checked').length;
          $('.guru-selected-count .count-num').text(count);
      }

      function switchFilterMode(mode) {
          checkAllGuru(false);
          currentFilterMode = mode;
          if (mode === 'pengajar') {
              $('.select-kelas-spesifik').show();
              $('.mode-btn-pengajar').addClass('btn-warning active').removeClass('btn-default').css('background', '');
              $('.mode-btn-walas').removeClass('btn-warning active').addClass('btn-default').css('background', '#fff');
              
              $('.btn-all-mode').html('<i class="fa fa-users"></i> Semua Pengajar').attr('title', 'Centang Semua Guru Pengajar');
              $('.btn-t10-mode').html('<i class="fa fa-user"></i> Pengajar 10 (X)').attr('title', 'Hanya Guru Pengajar Tingkat 10');
              $('.btn-t11-mode').html('<i class="fa fa-user"></i> Pengajar 11 (XI)').attr('title', 'Hanya Guru Pengajar Tingkat 11');
              $('.btn-t12-mode').html('<i class="fa fa-user"></i> Pengajar 12 (XII)').attr('title', 'Hanya Guru Pengajar Tingkat 12');
          } else {
              $('.select-kelas-spesifik').hide();
              $('.mode-btn-walas').addClass('btn-warning active').removeClass('btn-default').css('background', '');
              $('.mode-btn-pengajar').removeClass('btn-warning active').addClass('btn-default').css('background', '#fff');
              
              $('.btn-all-mode').html('<i class="fa fa-users"></i> Semua Walas').attr('title', 'Centang Semua Wali Kelas');
              $('.btn-t10-mode').html('<i class="fa fa-user"></i> Walas 10 (X)').attr('title', 'Hanya Wali Kelas Tingkat 10');
              $('.btn-t11-mode').html('<i class="fa fa-user"></i> Walas 11 (XI)').attr('title', 'Hanya Wali Kelas Tingkat 11');
              $('.btn-t12-mode').html('<i class="fa fa-user"></i> Walas 12 (XII)').attr('title', 'Hanya Wali Kelas Tingkat 12');
          }
      }

      function onClickAllMode() {
          checkAllGuru(false);
          if (currentFilterMode === 'pengajar') {
              checkSemuaPengajar();
          } else {
              checkSemuaWalas();
          }
          updateGuruCount();
      }

      function onClickTingkatMode(tingkat) {
          checkAllGuru(false);
          if (currentFilterMode === 'pengajar') {
              checkGuruTingkat(tingkat);
          } else {
              checkWalasTingkat(tingkat);
          }
          updateGuruCount();
      }

      function checkAllGuru(status) {
          $('.guru-checkbox:visible').prop('checked', status);
          updateGuruCount();
      }

      function checkSemuaWalas() {
          $('.guru-checkbox').each(function() {
              var isW = $(this).attr('data-is-walas') || '0';
              if (isW === '1') {
                  $(this).prop('checked', true);
              }
          });
      }

      function checkSemuaPengajar() {
          $('.guru-checkbox').each(function() {
              var t = $(this).attr('data-tingkat') || '';
              var k = $(this).attr('data-kelas') || '';
              if (t !== '' || k !== '') {
                  $(this).prop('checked', true);
              }
          });
      }

      function checkWalasTingkat(tingkat) {
          $('.guru-checkbox').each(function() {
              var wt = $(this).attr('data-walas-tingkat') || '';
              var wtArr = wt.split(',');
              if (wtArr.indexOf(tingkat) !== -1) {
                  $(this).prop('checked', true);
              }
          });
      }

      function checkGuruTingkat(tingkat) {
          $('.guru-checkbox').each(function() {
              var t = $(this).attr('data-tingkat') || '';
              var tArr = t.split(',');
              if (tArr.indexOf(tingkat) !== -1) {
                  $(this).prop('checked', true);
              }
          });
      }

      function checkGuruKelas(kodeKelas) {
          if (!kodeKelas) return;
          checkAllGuru(false);
          $('.guru-checkbox').each(function() {
              var k = $(this).attr('data-kelas') || '';
              var kArr = k.split(',');
              if (kArr.indexOf(kodeKelas) !== -1) {
                  $(this).prop('checked', true);
              }
          });
          updateGuruCount();
      }

      function checkPastDate() {
          var inputDateStr = $('input[name="tanggal_date"]').val();
          if (!inputDateStr) return;
          
          var parts = inputDateStr.split('-');
          if (parts.length !== 3) return;
          
          var selYear = parseInt(parts[0], 10);
          var selMonth = parseInt(parts[1], 10) - 1;
          var selDay = parseInt(parts[2], 10);
          var selectedDate = new Date(selYear, selMonth, selDay);
          
          var today = new Date();
          today.setHours(0,0,0,0);
          
          if (selectedDate < today) {
              $('#container_auto_hadir').show();
          } else {
              $('#container_auto_hadir').hide();
              $('#is_auto_hadir_select').val('Tidak');
          }
      }

      $(document).ready(function() {
          updateGuruCount();
          $(document).on('change', '.guru-checkbox', function() {
              updateGuruCount();
          });

          checkPastDate();
          $('input[name="tanggal_date"]').on('change keyup input', function() {
              checkPastDate();
          });

          $('#search_guru').on('keyup', function() {
              var value = $(this).val().toLowerCase();
              $('.guru-item').filter(function() {
                  $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
              });
          });

          $('#form-agenda-tambah, #form-agenda-edit').on('submit', function(e) {
              var form = this;

              // Validasi Waktu Mulai vs Waktu Selesai
              var dateStart = $('input[name="tanggal_date"]').val();
              var timeStart = $('input[name="tanggal_time"]').val();
              var dateEnd = $('input[name="tanggal_selesai_date"]').val();
              var timeEnd = $('input[name="tanggal_selesai_time"]').val();

              if (dateStart && timeStart && dateEnd && timeEnd) {
                  var startDateTime = new Date(dateStart + 'T' + timeStart);
                  var endDateTime = new Date(dateEnd + 'T' + timeEnd);

                  if (endDateTime < startDateTime) {
                      e.preventDefault();
                      Swal.fire('Validasi Gagal!', 'Waktu Selesai tidak boleh lebih awal dari Waktu Mulai.', 'error');
                      return false;
                  }
              }

              if (!form.hasConfirmed) {
                  e.preventDefault();
                  Swal.fire({
                      title: 'Konfirmasi Penyimpanan',
                      text: 'Guru yang dipilih di sini akan secara otomatis dianggap hadir di rekap absensi gurunya dan tidak akan terkena penalti alpa. Yakin ingin menyimpan agenda kegiatan ini?',
                      icon: 'warning',
                      showCancelButton: true,
                      confirmButtonColor: '#3085d6',
                      cancelButtonColor: '#d33',
                      confirmButtonText: 'Ya, Simpan!',
                      cancelButtonText: 'Batal'
                  }).then((result) => {
                      if (result.isConfirmed) {
                          // Tampilkan loading screen manual
                          Swal.fire({
                              title: 'Memproses...',
                              text: 'Mohon tunggu sebentar',
                              allowOutsideClick: false,
                              allowEscapeKey: false,
                              showConfirmButton: false,
                              didOpen: function() {
                                  Swal.showLoading();
                              }
                          });
                          form.hasConfirmed = true;
                          form.submit();
                      }
                  });
              }
          });
      });
    </script>
<?php
}
?>
