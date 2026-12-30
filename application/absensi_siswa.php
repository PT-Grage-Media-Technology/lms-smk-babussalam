<?php if ($_GET['act'] == '') { ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">
          <?php if (isset($_GET['kelas']) and isset($_GET['tahun'])) {
            echo "Absensi siswa";
          } else {
            echo "Absensi Siswa Pada Tahun " . date('Y');
          } ?>
        </h3>
        <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
          <input type="hidden" name='view' value='absensiswa'>
          <select name='tahun' style='padding:4px'>
            <?php
            echo "<option value=''>- Pilih Tahun Akademik -</option>";
            $tahun = mysql_query("SELECT * FROM rb_tahun_akademik");
            while ($k = mysql_fetch_array($tahun)) {
              if ($_GET['tahun'] == $k['id_tahun_akademik']) {
                echo "<option value='$k[id_tahun_akademik]' selected>$k[nama_tahun]</option>";
              } else {
                echo "<option value='$k[id_tahun_akademik]'>$k[nama_tahun]</option>";
              }
            }
            ?>
          </select>
          <select name='kelas' style='padding:4px'>
            <?php
            echo "<option value=''>- Pilih Kelas -</option>";
            $kelas = mysql_query("SELECT * FROM rb_kelas");
            while ($k = mysql_fetch_array($kelas)) {
              if ($_GET['kelas'] == $k['kode_kelas']) {
                echo "<option value='$k[kode_kelas]' selected>$k[kode_kelas] - $k[nama_kelas]</option>";
              } else {
                echo "<option value='$k[kode_kelas]'>$k[kode_kelas] - $k[nama_kelas]</option>";
              }
            }
            ?>
          </select>
          <input type="submit" style='margin-top:-4px' class='btn btn-success btn-sm' value='Lihat'>
        </form>

      </div><!-- /.box-header -->
      <div class="box-body">
        <div class="table-responsive">
          <table id="example" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style='width:20px'>No</th>
                <th>Jadwal Pelajaran</th>
                <th>Kelas</th>
                <th>Guru</th>
                <th>Hari</th>
                <th>Mulai</th>
                <th>Selesai</th>
                <th>Ruangan</th>
                <th>Semester</th>
                <?php if ($_SESSION['level'] != 'kepala') { ?>
                  <th>Action</th>
                <?php } ?>
              </tr>
            </thead>
            <tbody>
              <?php
              if (isset($_GET['kelas']) and isset($_GET['tahun'])) {
                $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, b.kode_kurikulum, c.nama_guru, d.nama_ruangan 
                FROM rb_jadwal_pelajaran a 
                JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                JOIN rb_guru c ON a.nip=c.nip 
                JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                WHERE a.kode_kelas='$_GET[kelas]' 
                AND a.id_tahun_akademik='$_GET[tahun]' 
                AND b.kode_kurikulum='$kurikulum[kode_kurikulum]' 
                ORDER BY a.hari DESC");

                if ($tampil) {
                  $sikap_sudah_per_cp = array();
  $kd_jdwl_cp = isset($_GET['idjr']) ? (int)$_GET['idjr'] : 0;
  $id_kd_cur_cp = (!empty($j['id_kerangka_detail'])) ? (int)$j['id_kerangka_detail'] : 0;
  if ($kd_jdwl_cp > 0 && $id_kd_cur_cp > 0) {
    $tgl_cur_cp_esc = isset($_GET['tgl']) ? mysql_real_escape_string($_GET['tgl']) : '';
    $q_sk_cp = mysql_query("SELECT TRIM(a.nisn) AS nisn_k, a.nilai_sikap
                            FROM rb_absensi_siswa a
                            JOIN rb_journal_list jl ON a.kodejdwl = jl.kodejdwl AND a.tanggal = jl.tanggal
                            WHERE jl.kodejdwl = '$kd_jdwl_cp'
                              AND jl.id_kerangka_detail = '$id_kd_cur_cp'
                              AND a.tanggal != '$tgl_cur_cp_esc'
                              AND a.nilai_sikap IS NOT NULL
                              AND a.nilai_sikap != ''
                              AND a.nilai_sikap != 0
                            ORDER BY a.tanggal DESC, a.id_absensi_siswa DESC");
    if ($q_sk_cp) {
      while ($rsk = mysql_fetch_assoc($q_sk_cp)) {
        $nk = trim(str_replace(array("\r", "\n"), '', (string)$rsk['nisn_k']));
        if ($nk !== '' && !isset($sikap_sudah_per_cp[$nk])) {
          $sikap_sudah_per_cp[$nk] = $rsk['nilai_sikap'];
        }
      }
    }
  }

  $aspek_keterampilan_list = array();
  if ($quiz_lock_pengetahuan && !empty($j['aspek_keterampilan'])) {
    $ak_dec = json_decode($j['aspek_keterampilan'], true);
    if (is_array($ak_dec)) {
      foreach ($ak_dec as $ak_v) {
        $ak_t = trim((string)$ak_v);
        if ($ak_t !== '') $aspek_keterampilan_list[] = $ak_t;
      }
    }
  }
  $has_aspek_ket = (count($aspek_keterampilan_list) > 0);
  $nka_saved_map = array();
  $id_journal_nka = isset($j['id_journal']) ? (int)$j['id_journal'] : 0;
  if ($has_aspek_ket && $id_journal_nka > 0) {
    $q_nka = mysql_query("SELECT TRIM(nisn) AS nisn_k, aspek_index, nilai FROM rb_nilai_keterampilan_aspek WHERE id_journal='$id_journal_nka'");
    if ($q_nka) {
      while ($rnka = mysql_fetch_assoc($q_nka)) {
        $nk_n = trim(str_replace(array("\r", "\n"), '', (string)$rnka['nisn_k']));
        $nka_saved_map[$nk_n][(int)$rnka['aspek_index']] = $rnka['nilai'];
      }
    }
  }
  $aspek_ket_th = '';
  if ($has_aspek_ket) {
    foreach ($aspek_keterampilan_list as $ak_lbl) {
      $aspek_ket_th .= "<th style='min-width:95px; text-align:center;'>" . htmlspecialchars($ak_lbl) . "</th>";
    }
  }

  $no = 1;
                  while ($r = mysql_fetch_array($tampil)) {
                    echo "<tr><td>$no</td>
                                    <td>$r[namamatapelajaran]</td>
                                    <td>$r[nama_kelas]</td>
                                    <td>$r[nama_guru]</td>
                                    <td>$r[hari]</td>
                                    <td>$r[jam_mulai]</td>
                                    <td>$r[jam_selesai]</td>
                                    <td>$r[nama_ruangan]</td>
                                    <td>$r[id_tahun_akademik]</td>";
                    if ($_SESSION['level'] != 'kepala') {
                      echo "<td style='width:70px !important'><center>
                                      <a class='btn btn-success btn-xs' title='Tampil List Absensi' href='index.php?view=absensiswa&act=tampilabsen&id=$r[kode_kelas]&kd=$r[kode_pelajaran]&jdwl=$r[kodejdwl]'><span class='glyphicon glyphicon-th'></span> Tampilkan</a>
                                    </center></td>";
                    }
                    echo "</tr>";
                    $no++;
                  }
                }
              }


              ?>
            </tbody>
          </table>
        </div>
      </div><!-- /.box-body -->
      <?php
      if ($_GET['kelas'] == '' and $_GET['tahun'] == '') {
        echo "<center style='padding:60px; color:red'>Silahkan Memilih Tahun akademik dan Kelas Terlebih dahulu...</center>";
      }
      ?>
    </div>
  </div>
<?php
} elseif ($_GET['act'] == 'tampilabsen') {
  if ($_GET['gettgl']) {
    $filtertgl = $_GET['gettgl'];
    $exp = explode('-', $_GET['gettgl']);
    $tglc = $exp[2];
    $blnc = $exp[1];
    $thn = $exp[0];
  } else {
    if (isset($_POST['tgl'])) {
      $tgl = $_POST['tgl'];
    } else {
      $tgl = date("d");
    }
    if (isset($_POST['bln'])) {
      $bln = $_POST['bln'];
    } else {
      $bln = date("m");
    }
    if (isset($_POST['thn'])) {
      $thn = $_POST['thn'];
    } else {
      $thn = date("Y");
    }
    $lebartgl = strlen($tgl);
    $lebarbln = strlen($bln);

    switch ($lebartgl) {
      case 1: {
          $tglc = "0" . $tgl;
          break;
        }
      case 2: {
          $tglc = $tgl;
          break;
        }
    }

    switch ($lebarbln) {
      case 1: {
          $blnc = "0" . $bln;
          break;
        }
      case 2: {
          $blnc = $bln;
          break;
        }
    }

    $filtertgl = $thn . "-" . $blnc . "-" . $tglc;
  }
  $is_readonly = (isset($_GET['readonly']) && ($_GET['readonly'] == '1' || $_GET['readonly'] == 'true')) || ($_SESSION['level'] == 'kepala');

  $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='" . mysql_real_escape_string($_GET['id']) . "'"));
  $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran where kode_pelajaran='" . mysql_real_escape_string($_GET['kd']) . "'"));
  if (empty($m) && !empty($_GET['idjr'])) {
    $m = mysql_fetch_array(mysql_query("SELECT b.* FROM rb_jadwal_pelajaran a JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran WHERE a.kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "'"));
  }

  $j = null;
  if (!empty($_GET['id_journal'])) {
    $j = mysql_fetch_array(mysql_query("SELECT * FROM rb_journal_list WHERE id_journal='" . mysql_real_escape_string($_GET['id_journal']) . "'"));
  }
  if (empty($j)) {
    $j = mysql_fetch_array(mysql_query("SELECT * FROM rb_journal_list where kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "' AND tanggal='" . mysql_real_escape_string($_GET['tgl']) . "' AND jam_ke='" . mysql_real_escape_string($_GET['jam']) . "'"));
  }
  if (empty($j) && !empty($_GET['idjr']) && !empty($_GET['tgl'])) {
    $j = mysql_fetch_array(mysql_query("SELECT * FROM rb_journal_list where kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "' AND tanggal='" . mysql_real_escape_string($_GET['tgl']) . "' LIMIT 1"));
  }

  $nip_guru = !empty($j['pengganti']) ? $j['pengganti'] : (!empty($j['users']) ? $j['users'] : '');
  if (empty($nip_guru) && !empty($_GET['idjr'])) {
    $jdwl_guru = mysql_fetch_array(mysql_query("SELECT nip FROM rb_jadwal_pelajaran WHERE kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "'"));
    if (!empty($jdwl_guru['nip'])) {
      $nip_guru = $jdwl_guru['nip'];
    }
  }

  $nama_guru = '-';
  if (!empty($nip_guru)) {
    $guru_row = mysql_fetch_array(mysql_query("SELECT nama_guru FROM rb_guru WHERE nip='" . mysql_real_escape_string($nip_guru) . "'"));
    if (!empty($guru_row['nama_guru'])) {
      $nama_guru = $guru_row['nama_guru'];
      if (!empty($j['pengganti'])) {
        $nama_guru .= " <span class='label label-warning' style='margin-left:5px;'>Guru Pengganti</span>";
      }
    } else {
      $nama_guru = $nip_guru;
    }
  }
  $idtopic = mysql_fetch_array(mysql_query("SELECT * FROM rb_forum_topic WHERE judul_topic='$j[materi]'"));
  $jawaban_refleksi = mysql_fetch_array(mysql_query("SELECT * FROM rb_pertanyaan_penilaian_jawab WHERE status='refleksi' AND kodejdwl='$_GET[idjr]'"));
  // echo"SELECT * FROM rb_pertanyaan_penilaian_jawab WHERE status=refleksi AND kodejdwl='$_GET[idjr]'";
  // var_dump($jawaban_refleksi);
  $ex = explode('-', $filtertgl);
  $tahun = $ex[0];
  $bulane = $ex[1];
  $tanggal = $ex[2];
  if (substr($tanggal, 0, 1) == '0') {
    $tgle = substr($tanggal, 1, 1);
  } else {
    $tgle = substr($tanggal, 0, 2);
  }
  if (substr($bulane, 0, 1) == '0') {
    $blnee = substr($bulane, 1, 1);
  } else {
    $blnee = substr($bulane, 0, 2);
  }

  // Optimasi Cek Nilai Kosong (1 Query Agregat)
  $keterampilan_set = false;
  $pengetahuan_set = false;
  $sikap_set = false;
  $is_import = '';

  if (!empty($j['id_parent_journal'])) {
    $tujuan_pembelajaran_esc = mysql_real_escape_string($j['tujuan_pembelajaran']);
    $kodejdwl_esc = mysql_real_escape_string($_GET['idjr']);
    $check_nilai_q = mysql_query("
      SELECT 
        SUM(CASE WHEN a.nilai_keterampilan IS NOT NULL AND a.nilai_keterampilan != '' AND a.nilai_keterampilan != 0 THEN 1 ELSE 0 END) AS has_keterampilan,
        SUM(CASE WHEN a.nilai_pengetahuan IS NOT NULL AND a.nilai_pengetahuan != '' AND a.nilai_pengetahuan != 0 THEN 1 ELSE 0 END) AS has_pengetahuan,
        SUM(CASE WHEN a.nilai_sikap IS NOT NULL AND a.nilai_sikap != '' AND a.nilai_sikap != 0 THEN 1 ELSE 0 END) AS has_sikap
      FROM rb_absensi_siswa a
      JOIN rb_journal_list jl ON a.kodejdwl = jl.kodejdwl AND a.tanggal = jl.tanggal
      WHERE jl.kodejdwl = '$kodejdwl_esc' AND jl.tujuan_pembelajaran = '$tujuan_pembelajaran_esc'
    ");
    if ($check_nilai_q && $res_nilai = mysql_fetch_assoc($check_nilai_q)) {
      $keterampilan_set = ($res_nilai['has_keterampilan'] > 0);
      $pengetahuan_set  = ($res_nilai['has_pengetahuan'] > 0);
      $sikap_set        = false; // dikunci per-siswa per-CP lewat $sikap_sudah_per_cp
    }
  }


  // ===== ATURAN KUNCI NILAI BERDASARKAN PILIHAN QUIZ DI AGENDA MENGAJAR =====
  $quiz_jenis_nilai = isset($j['jenis_nilai_quiz']) ? strtolower(trim((string)$j['jenis_nilai_quiz'])) : '';
  $quiz_no_instrumen = (isset($j['has_quiz']) && (int)$j['has_quiz'] === 0 && $quiz_jenis_nilai === '');
  $quiz_lock_keterampilan = ($quiz_jenis_nilai === 'pengetahuan');
  $quiz_lock_pengetahuan  = ($quiz_jenis_nilai === 'keterampilan');

  if ($quiz_no_instrumen) {
    $pengetahuan_set = true;
    $keterampilan_set = true;
  } elseif ($quiz_lock_keterampilan || $quiz_lock_pengetahuan) {
    $kodejdwl_q_esc = mysql_real_escape_string($_GET['idjr']);
    $tgl_q_esc = mysql_real_escape_string($_GET['tgl']);
    $sudah_pengetahuan_tgl = false;
    $q_sikap_cek = mysql_query("SELECT
                                  SUM(CASE WHEN nilai_sikap IS NOT NULL AND nilai_sikap != '' AND nilai_sikap != 0 THEN 1 ELSE 0 END) AS has_sikap,
                                  SUM(CASE WHEN nilai_pengetahuan IS NOT NULL AND nilai_pengetahuan != '' AND nilai_pengetahuan != 0 THEN 1 ELSE 0 END) AS has_pengetahuan
                                FROM rb_absensi_siswa
                                WHERE kodejdwl = '$kodejdwl_q_esc' AND tanggal = '$tgl_q_esc'");
    if ($q_sikap_cek && ($rs_cek = mysql_fetch_assoc($q_sikap_cek))) {
      $sikap_set = false; // diatur per-siswa per-CP di bawah agar siswa yang belum dinilai tetap bisa diisi
      $sudah_pengetahuan_tgl = ($rs_cek['has_pengetahuan'] > 0);
    }
    if ($quiz_no_instrumen) {
    echo "<div class='col-md-12' style='margin-top:8px;'>
            <div class='alert alert-info' style='padding:8px 12px; margin-bottom:10px; font-size:13px;'>
              <i class='fa fa-info-circle'></i> Pertemuan ini tidak menggunakan Instrumen Penilaian / Quiz. Kolom <b>Nilai Pengetahuan</b> dan <b>Nilai Keterampilan</b> disembunyikan.
            </div>
          </div>";
  } elseif ($quiz_lock_keterampilan) {
      $keterampilan_set = true;
      $pengetahuan_set = $sudah_pengetahuan_tgl;
    }
    if ($quiz_lock_pengetahuan) {
      $pengetahuan_set = true;
      $sikap_set = true;
      $keterampilan_set = false;
    }
  }

  echo "
<div class='col-md-12'>
    <div class='box box-info'>
        <div class='box-header with-border'>
            <h3 class='box-title'>Data Absensi Siswa Pada : <b style='color:red'>" . tgl_indo("$_GET[tgl]") . "</b>" .
            ($is_readonly ? " <span class='label label-info' style='font-size:12px; margin-left:8px;'><i class='fa fa-eye'></i> Mode Read Only</span>" : "") . "
            </h3>";
  if ($is_readonly) {
    $kembali_url = "index.php?view=aktivitaspembelajaran&tab=umum&tahun=" . urlencode($_GET['tahun']);
    echo "<a href='$kembali_url' onclick=\"if(history.length>1){history.back();return false;}\" class='btn btn-default btn-sm pull-right'>
            <i class='fa fa-arrow-left'></i> Kembali
          </a>";
  }
  echo "</div>
        <div class='box-body mb-3'>";

  if ($quiz_no_instrumen) {
    echo "<div class='col-md-12' style='margin-top:8px;'>
            <div class='alert alert-info' style='padding:8px 12px; margin-bottom:10px; font-size:13px;'>
              <i class='fa fa-info-circle'></i> Pertemuan ini tidak menggunakan Instrumen Penilaian / Quiz. Kolom <b>Nilai Pengetahuan</b> dan <b>Nilai Keterampilan</b> disembunyikan.
            </div>
          </div>";
  } elseif ($quiz_lock_keterampilan) {
    echo "<div class='col-md-12' style='margin-top:8px;'>
            <div class='alert alert-info' style='padding:8px 12px; margin-bottom:10px; font-size:13px;'>
              <i class='fa fa-lock'></i> Pertemuan ini menggunakan Quiz <b>Nilai Pengetahuan</b>. Kolom <b>Nilai Keterampilan</b> dikunci (tidak dapat diisi)." .
              (!$sikap_set ? " <b>Nilai Sikap</b> masih dapat diisi karena belum dinilai." : " <b>Nilai Sikap</b> sudah dinilai sehingga ikut dikunci.") . "
            </div>
          </div>";
  } elseif ($quiz_lock_pengetahuan) {
    echo "<div class='col-md-12' style='margin-top:8px;'>
            <div class='alert alert-info' style='padding:8px 12px; margin-bottom:10px; font-size:13px;'>
              <i class='fa fa-lock'></i> Pertemuan ini menggunakan Quiz <b>Nilai Keterampilan</b>. Kolom <b>Nilai Pengetahuan</b> dikunci (tidak dapat diisi)." .
              (!$sikap_set ? " <b>Nilai Sikap</b> masih dapat diisi karena belum dinilai." : " <b>Nilai Sikap</b> sudah dinilai sehingga ikut dikunci.") . "
            </div>
          </div>";
  }

  $cek_sudah_absen = mysql_num_rows(mysql_query("SELECT id_absensi_siswa FROM rb_absensi_siswa WHERE kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "' AND tanggal='" . mysql_real_escape_string($_GET['tgl']) . "' LIMIT 1"));

  if ($is_readonly && $cek_sudah_absen == 0) {
    echo "<div class='col-md-12' style='margin-top:10px;'>
            <div class='alert alert-warning'>
              <i class='fa fa-info-circle'></i> <b>Perhatian:</b> Guru yang bersangkutan belum melakukan penginputan absensi untuk jadwal pembelajaran ini.
            </div>
          </div>";
  }

  $materi_list = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', isset($j['materi']) ? (string)$j['materi'] : '')), 'strlen');
  $materi_tampil = htmlspecialchars(implode(', ', $materi_list));

  echo "    <div class='col-md-12'>
                <div class='table-responsive'>
                    <table class='table table-condensed table-hover'>
                        <tbody>
                            <input type='hidden' name='id' value='$s[kode_kelas]'>
                            <tr>
                                <th width='150px' scope='row'>Nama Guru</th>
                                <td>$nama_guru</td>
                            </tr>
                            <tr>
                                <th width='150px' scope='row'>Kode Kelas</th>
                                <td>$d[kode_kelas]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Nama Kelas</th>
                                <td>$d[nama_kelas]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Mata Pelajaran</th>
                                <td>$m[namamatapelajaran]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Tujuan Pembelajaran</th>
                                <td>$j[tujuan_pembelajaran]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Materi</th>
                                <td>$materi_tampil</td>
                            </tr>
                            <tr>
                                <th scope='row'>";
  if ($j['id_parent_journal'] === null) {
    echo "Menu Utama";
  } else {
    echo "Sub Menu";
  }
  echo "   
                                </th>
                            </tr>
                        </tbody>
                    </table>
                     <div class='action-btn-group' style='display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-top: 10px; margin-bottom: 15px;'>" . (!$quiz_no_instrumen ? "
                       <a class='btn btn-success' title='Tugas dan Remedial' href='index.php?view=remedial&tab=jawaban_quiz&jdwl=$j[kodejdwl]&id_journal=$j[id_journal]'>
                         <span class='glyphicon glyphicon-th'></span> Tugas dan Remedial
                       </a>" : "") . "

                       <a class='btn btn-success' title='Refleksi' href='index.php?view=forum&act=detailtopic&jdwl=$j[kodejdwl]&idtopic=$idtopic[id_forum_topic]&id_jawaban=$jawaban_refleksi[id_pertanyaan_penilaian]&id_journal=$_GET[id_journal]'>
                         <span class='glyphicon glyphicon-star'></span> Refleksi
                       </a>

                       <a class='btn btn-success' title='Rekap SRL' href='index.php?view=rekapsrl&id=$_GET[id]&idjr=$_GET[idjr]'>
                         <span class='glyphicon glyphicon-list-alt'></span> Rekap SRL
                       </a>";

if (!$is_readonly && !empty($_GET['id_journal'])) {
    $id_j_ref_cek = (int)$_GET['id_journal'];
    $q_ref_btn = mysql_query("SELECT id_refleksi FROM rb_refleksi_mengajar_guru WHERE id_journal='$id_j_ref_cek' LIMIT 1");
    $sudah_ref_guru = ($q_ref_btn && mysql_num_rows($q_ref_btn) > 0);
    $thn_ref_param = !empty($_GET['tahun']) ? '&tahun=' . urlencode($_GET['tahun']) : '';
    echo "<a class='btn " . ($sudah_ref_guru ? "btn-info" : "btn-primary") . "' title='Refleksi Guru Setelah Pembelajaran' href='index.php?view=refleksimengajar&act=isi&id_journal=$id_j_ref_cek&jdwl=$j[kodejdwl]$thn_ref_param'>
            <i class='fa " . ($sudah_ref_guru ? "fa-check-square-o" : "fa-book") . "'></i> " . ($sudah_ref_guru ? "Refleksi Guru (Terisi)" : "Refleksi Guru") . "
          </a>";
}
echo " ";

if (!$is_readonly && !($keterampilan_set && $sikap_set && $pengetahuan_set && $j['id_parent_journal'] != null)) {
    echo "<button type='button' class='btn btn-success' data-toggle='modal' data-target='#importModal'>
            <span class='glyphicon glyphicon-import'></span> Import Excel
          </button>";
}

if ($cek_sudah_absen > 0) {
    echo "<a href='absensi/export_nilai_absen.php?kodejdwl={$_GET['idjr']}&kode_kelas={$_GET['id']}&tgl={$_GET['tgl']}&jam={$_GET['jam']}' class='btn btn-success'><span class='glyphicon glyphicon-export'></span> Export Data</a>";
} else {
    echo "<a href='javascript:void(0)' onclick='alertBelumSimpanAbsen()' class='btn btn-success'><span class='glyphicon glyphicon-export'></span> Export Data</a>";
}

// Cek ketersediaan foto dokumentasi guru dari rb_journal_list.file
$foto_doc_raw   = isset($j['file']) ? trim((string)$j['file']) : '';
$foto_doc_rel   = '';
$foto_doc_ada   = false;
$allowed_img_ex = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'jfif', 'bmp', 'heic', 'avif');

if ($foto_doc_raw !== '') {
    $foto_doc_rel = str_replace('\\', '/', ltrim($foto_doc_raw, '/'));
    if (stripos($foto_doc_rel, 'files/') !== 0) {
        $foto_doc_rel = 'files/' . $foto_doc_rel;
    }
    $foto_doc_ext = strtolower(pathinfo($foto_doc_rel, PATHINFO_EXTENSION));
    $foto_doc_abs = __DIR__ . '/../' . $foto_doc_rel;
    if (in_array($foto_doc_ext, $allowed_img_ex, true) && is_file($foto_doc_abs)) {
        $foto_doc_ada = true;
    }
}

echo "<button type='button' class='btn btn-info' data-toggle='modal' data-target='#modalFotoDokumentasiGuru'>
        <span class='glyphicon glyphicon-picture'></span> Lihat Foto
      </button>";
echo "</div>";

// Modal Lihat Foto Dokumentasi Guru
$foto_doc_src_safe = htmlspecialchars($foto_doc_rel, ENT_QUOTES, 'UTF-8');
echo "<!-- Modal Lihat Foto Dokumentasi -->
<div class='modal fade' id='modalFotoDokumentasiGuru' tabindex='-1' role='dialog' aria-labelledby='modalFotoDokumentasiLabel' aria-hidden='true'>
  <div class='modal-dialog modal-md' role='document'>
    <div class='modal-content'>
      <div class='modal-header'>
        <button type='button' class='close' data-dismiss='modal' aria-label='Tutup'>
          <span aria-hidden='true'>&times;</span>
        </button>
        <h4 class='modal-title' id='modalFotoDokumentasiLabel'><i class='fa fa-camera text-info'></i> Foto Dokumentasi Kegiatan Guru</h4>
      </div>
      <div class='modal-body text-center'>";
if ($foto_doc_ada) {
    echo "<div style='background:#0f172a; padding:10px; border-radius:6px;'>
            <img src='{$foto_doc_src_safe}' alt='Foto Dokumentasi Kegiatan' style='max-width:100%; max-height:65vh; border-radius:4px;'>
          </div>";
} else {
    echo "<div style='padding:35px 15px; color:#64748b;'>
            <i class='fa fa-picture-o fa-3x' style='opacity:0.45; margin-bottom:12px; display:block;'></i>
            <h4 style='margin:0 0 6px 0; color:#334155; font-weight:600;'>Tidak ada foto yang diupload</h4>
            <p style='margin:0; font-size:13px;'>Belum ada foto dokumentasi kegiatan yang diunggah guru pada pertemuan ini.</p>
          </div>";
}
echo "</div>
      <div class='modal-footer'>";
if ($foto_doc_ada) {
    echo "<a href='{$foto_doc_src_safe}' target='_blank' class='btn btn-primary'><i class='fa fa-external-link'></i> Buka Ukuran Penuh</a>
          <a href='{$foto_doc_src_safe}' download class='btn btn-success'><i class='fa fa-download'></i> Unduh Foto</a>";
}
echo "  <button type='button' class='btn btn-default' data-dismiss='modal'>Tutup</button>
      </div>
    </div>
  </div>
</div>";
echo "<script>
function alertBelumSimpanAbsen() {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'warning',
            title: 'Perhatian',
            text: 'Data absensi belum disimpan! Silahkan simpan absensi terlebih dahulu sebelum melakukan export data.',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'OK'
        });
    } else {
        alert('Data absensi belum disimpan! Silahkan simpan absensi terlebih dahulu sebelum melakukan export data.');
    }
}
</script>";
                echo "<!-- Modal Import -->
<div class='modal fade' id='importModal' tabindex='-1' role='dialog' aria-labelledby='importModalLabel' aria-hidden='true'>
  <div class='modal-dialog' role='document'>
    <form id='formImportExcelAbsen' action='absensi/import_absen.php?kodejdwl=$_GET[idjr]&kode_kelas=$_GET[id]&tgl=$_GET[tgl]&jam=$_GET[jam]&id_journal=$_GET[id_journal]&pelajaran=$_GET[kd]&tahun=$_GET[tahun]' method='POST' enctype='multipart/form-data'>
      <div class='modal-content'>
        <div class='modal-header'>
          <h5 class='modal-title' id='importModalLabel'>Import Data Excel</h5>
          <button type='button' class='close' data-dismiss='modal' aria-label='Tutup'>
            <span aria-hidden='true'>&times;</span>
          </button>
        </div>
        <div class='modal-body'>
          <div class='form-group'>
            <label>Pilih File Excel (.xlsx)</label>
            <input type='file' id='inputExcelAbsen' name='excel_file' class='form-control' accept='.xlsx' required>
            <small class='help-block text-muted' style='margin-top:6px; margin-bottom:0;'>
              <i class='fa fa-info-circle'></i> Gunakan file dari tombol <b>Unduh Format</b>. Sistem akan memeriksa kesesuaian format otomatis sebelum tombol Import aktif.
            </small>
          </div>
          <div id='importValidationStatus' style='display:none; margin-top:10px;'></div>
        </div>
        <div class='modal-footer'>
          <a href='absensi/format_import_absen.php?kodejdwl=$_GET[idjr]&kode_kelas=$_GET[id]&id_journal=$_GET[id_journal]' class='btn btn-success'>Unduh Format</a>

          <button type='submit' id='btnSubmitImportAbsen' class='btn btn-primary' disabled>Import</button>
          <button type='button' class='btn btn-secondary' data-dismiss='modal'>Batal</button>
        </div>
      </div>
    </form>
  </div>
</div>
<script>
(function() {
  function initImportValidation() {
    var inputFile = document.getElementById('inputExcelAbsen');
    var btnSubmit = document.getElementById('btnSubmitImportAbsen');
    var statusBox = document.getElementById('importValidationStatus');
    if (!inputFile || !btnSubmit || !statusBox) return;

    var validateUrl = 'absensi/import_absen.php?validate_only=1&kodejdwl=" . urlencode($_GET['idjr']) . "&kode_kelas=" . urlencode($_GET['id']) . "&tgl=" . urlencode($_GET['tgl']) . "&jam=" . urlencode($_GET['jam']) . "&id_journal=" . urlencode($_GET['id_journal']) . "&pelajaran=" . urlencode($_GET['kd']) . "&tahun=" . urlencode($_GET['tahun']) . "';

    function setStatus(type, htmlMsg) {
      statusBox.style.display = 'block';
      var cls = type === 'success' ? 'alert alert-success' : (type === 'danger' ? 'alert alert-danger' : 'alert alert-info');
      statusBox.className = cls;
      statusBox.style.padding = '10px 12px';
      statusBox.style.fontSize = '12px';
      statusBox.style.marginBottom = '0';
      statusBox.innerHTML = htmlMsg;
    }

    function escapeHtml(str) {
      return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\"/g, '&quot;');
    }

    inputFile.onchange = function() {
      btnSubmit.disabled = true;
      var file = inputFile.files && inputFile.files[0];
      if (!file) {
        statusBox.style.display = 'none';
        return;
      }

      var fileName = file.name.toLowerCase();
      if (!fileName.endsWith('.xlsx')) {
        setStatus('danger', '<i class=\"fa fa-times-circle\"></i> <b>Format file ditolak!</b> Hanya file Excel <b>.xlsx</b> dari tombol Unduh Format yang diperbolehkan.');
        return;
      }

      setStatus('info', '<i class=\"fa fa-spinner fa-spin\"></i> Memeriksa kesesuaian format template Excel...');

      var formData = new FormData();
      formData.append('excel_file', file);

      fetch(validateUrl, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
      })
      .then(function(res) { return res.json(); })
      .then(function(data) {
        if (data && data.valid === true) {
          btnSubmit.disabled = false;
          setStatus('success', '<i class=\"fa fa-check-circle\"></i> <b>' + escapeHtml(data.message) + '</b>');
        } else {
          btnSubmit.disabled = true;
          var msg = (data && data.message) ? escapeHtml(data.message) : 'Format file tidak sesuai template resmi.';
          if (data && Array.isArray(data.details) && data.details.length > 0) {
            msg += '<ul style=\"margin:6px 0 0 18px; padding:0;\">';
            for (var i = 0; i < data.details.length; i++) {
              msg += '<li>' + escapeHtml(data.details[i]) + '</li>';
            }
            msg += '</ul>';
          }
          setStatus('danger', '<i class=\"fa fa-times-circle\"></i> <b>Format Tidak Sesuai!</b><br>' + msg);
        }
      })
      .catch(function() {
        btnSubmit.disabled = true;
        setStatus('danger', '<i class=\"fa fa-exclamation-triangle\"></i> Gagal memeriksa file. Pastikan file adalah template .xlsx yang valid.');
      });
    };

    // Reset saat modal ditutup
    if (window.jQuery) {
      window.jQuery('#importModal').off('hidden.bs.modal.importval').on('hidden.bs.modal.importval', function() {
        inputFile.value = '';
        btnSubmit.disabled = true;
        statusBox.style.display = 'none';
      });
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initImportValidation);
  } else {
    initImportValidation();
  }
  window.addEventListener('load', initImportValidation);
})();
</script>";
               
               echo"</div>
            </div>
            <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <input type='hidden' name='tgla' value='$tglc'>
                <input type='hidden' name='blna' value='$blnc'>
                <input type='hidden' name='thna' value='$thn'>
                <input type='hidden' name='kelas' value='$_GET[id]'>
                <input type='hidden' name='pelajaran' value='$_GET[kd]'>
                <input type='hidden' name='jdwl' value='$_GET[idjr]'>
                <input type='hidden' name='kodejdwl' value='$_GET[idjr]'>";
  $aspek_keterampilan_list = array();
  if ($quiz_lock_pengetahuan && !empty($j['aspek_keterampilan'])) {
    $ak_dec = json_decode($j['aspek_keterampilan'], true);
    if (is_array($ak_dec)) {
      foreach ($ak_dec as $ak_v) {
        $ak_t = trim((string)$ak_v);
        if ($ak_t !== '') $aspek_keterampilan_list[] = $ak_t;
      }
    }
  }
  $has_aspek_ket = (count($aspek_keterampilan_list) > 0);
  $nka_saved_map = array();
  $id_journal_nka = isset($j['id_journal']) ? (int)$j['id_journal'] : 0;
  if ($has_aspek_ket && $id_journal_nka > 0) {
    $q_nka = mysql_query("SELECT TRIM(nisn) AS nisn_k, aspek_index, nilai FROM rb_nilai_keterampilan_aspek WHERE id_journal='$id_journal_nka'");
    if ($q_nka) {
      while ($rnka = mysql_fetch_assoc($q_nka)) {
        $nk_n = trim(str_replace(array("\r", "\n"), '', (string)$rnka['nisn_k']));
        $nka_saved_map[$nk_n][(int)$rnka['aspek_index']] = $rnka['nilai'];
      }
    }
  }
  $aspek_ket_th = '';
  if ($has_aspek_ket) {
    foreach ($aspek_keterampilan_list as $ak_lbl) {
      $aspek_ket_th .= "<th style='min-width:95px; text-align:center;'>" . htmlspecialchars($ak_lbl) . "</th>";
    }
  }

  echo "
          <div class='col-md-12'>
  <div class='table-responsive'>
    <table class='table table-condensed table-bordered table-striped'>
      <thead>
        <tr style='position: sticky; top: 0; background: #fff; z-index: 10;'>
          <th>No</th>
          <th>NIPD</th>
          <th>NISN</th>
          <th>JK</th>
          <th style='position: sticky; left: 0; background: #fff; z-index: 12;'>Nama Siswa</th>
          <th style='position: sticky; left: 150px; background: #fff; z-index: 11;' width='120px'>Kehadiran</th>
          <th " . ($pengetahuan_set ? 'hidden' : '') . ">Nilai Pengetahuan</th>
          $aspek_ket_th
          <th " . ($keterampilan_set ? 'hidden' : '') . " style='text-align:center;'>Nilai Keterampilan</th>
          <th " . ($sikap_set ? 'hidden' : '') . ">Nilai Sikap</th>
          <th " . (($j['id_parent_journal'] || $has_aspek_ket) ? 'hidden' : '') . ">Total</th>
        </tr>
      </thead>
      <tbody>
";

  $sikap_sudah_per_cp = array();
  $kd_jdwl_cp = isset($_GET['idjr']) ? (int)$_GET['idjr'] : 0;
  $id_kd_cur_cp = (!empty($j['id_kerangka_detail'])) ? (int)$j['id_kerangka_detail'] : 0;
  if ($kd_jdwl_cp > 0 && $id_kd_cur_cp > 0) {
    $tgl_cur_cp_esc = isset($_GET['tgl']) ? mysql_real_escape_string($_GET['tgl']) : '';
    $q_sk_cp = mysql_query("SELECT TRIM(a.nisn) AS nisn_k, a.nilai_sikap
                            FROM rb_absensi_siswa a
                            JOIN rb_journal_list jl ON a.kodejdwl = jl.kodejdwl AND a.tanggal = jl.tanggal
                            WHERE jl.kodejdwl = '$kd_jdwl_cp'
                              AND jl.id_kerangka_detail = '$id_kd_cur_cp'
                              AND a.tanggal != '$tgl_cur_cp_esc'
                              AND a.nilai_sikap IS NOT NULL
                              AND a.nilai_sikap != ''
                              AND a.nilai_sikap != 0
                            ORDER BY a.tanggal DESC, a.id_absensi_siswa DESC");
    if ($q_sk_cp) {
      while ($rsk = mysql_fetch_assoc($q_sk_cp)) {
        $nk = trim(str_replace(array("\r", "\n"), '', (string)$rsk['nisn_k']));
        if ($nk !== '' && !isset($sikap_sudah_per_cp[$nk])) {
          $sikap_sudah_per_cp[$nk] = $rsk['nilai_sikap'];
        }
      }
    }
  }

  $aspek_keterampilan_list = array();
  if ($quiz_lock_pengetahuan && !empty($j['aspek_keterampilan'])) {
    $ak_dec = json_decode($j['aspek_keterampilan'], true);
    if (is_array($ak_dec)) {
      foreach ($ak_dec as $ak_v) {
        $ak_t = trim((string)$ak_v);
        if ($ak_t !== '') $aspek_keterampilan_list[] = $ak_t;
      }
    }
  }
  $has_aspek_ket = (count($aspek_keterampilan_list) > 0);
  $nka_saved_map = array();
  $id_journal_nka = isset($j['id_journal']) ? (int)$j['id_journal'] : 0;
  if ($has_aspek_ket && $id_journal_nka > 0) {
    $q_nka = mysql_query("SELECT TRIM(nisn) AS nisn_k, aspek_index, nilai FROM rb_nilai_keterampilan_aspek WHERE id_journal='$id_journal_nka'");
    if ($q_nka) {
      while ($rnka = mysql_fetch_assoc($q_nka)) {
        $nk_n = trim(str_replace(array("\r", "\n"), '', (string)$rnka['nisn_k']));
        $nka_saved_map[$nk_n][(int)$rnka['aspek_index']] = $rnka['nilai'];
      }
    }
  }
  $aspek_ket_th = '';
  if ($has_aspek_ket) {
    foreach ($aspek_keterampilan_list as $ak_lbl) {
      $aspek_ket_th .= "<th style='min-width:95px; text-align:center;'>" . htmlspecialchars($ak_lbl) . "</th>";
    }
  }

  $no = 1;
  $tugas = mysql_query("SELECT * FROM rb_elearning WHERE 
                      kodejdwl='$_GET[idjr]' AND 
                      DATE(tanggal_tugas)='$_GET[tgl]' AND
                      id_kategori_elearning = 2");

  $data_tugas = mysql_fetch_array($tugas);
  $jumlah_data = mysql_num_rows($tugas);

  // Optimasi 1: Fetch master data kehadiran 1x di luar loop
  $arr_kehadiran = array();
  $kehadiran_q = mysql_query("SELECT * FROM rb_kehadiran");
  if ($kehadiran_q) {
    while ($k_item = mysql_fetch_array($kehadiran_q)) {
      $arr_kehadiran[] = $k_item;
    }
  }

  // Optimasi 2: Fetch data absensi kelas ini 1x di luar loop
  $absensi_map = array();
  $get_all_absen = mysql_query("SELECT * FROM rb_absensi_siswa 
                                  WHERE kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "' 
                                  AND tanggal='" . mysql_real_escape_string($_GET['tgl']) . "'");
  if ($get_all_absen) {
    while ($row_absen = mysql_fetch_array($get_all_absen)) {
      $absensi_map[$row_absen['nisn']] = $row_absen;
    }
  }

  $tampil = mysql_query("SELECT * FROM rb_siswa a 
                        JOIN rb_jenis_kelamin b ON a.id_jenis_kelamin=b.id_jenis_kelamin 
                        WHERE a.kode_kelas='$_GET[id]' 
                        AND status_siswa='Aktif' 
                        ORDER BY a.nama ASC");

  while ($r = mysql_fetch_array($tampil)) {

    $a = isset($absensi_map[$r['nisn']]) ? $absensi_map[$r['nisn']] : array();

    echo "<tr>
          <td>$no</td>
          <td>$r[nipd]</td>
          <td>$r[nisn]
            <input type='number' value='$r[nisn]' name='nisn[$no]' style='width:50px;' hidden>
          </td>
           <td>" . ($r['id_jenis_kelamin'] == 1 ? 'L' : 'P') . "</td>
          <td style='position: sticky; left: 0; background: #fff; z-index: 9;'>$r[nama]</td>
          <td style='position: sticky; left: 150px; background: #fff; z-index: 8;'>
            <select style='width:100px;' name='kehadiran[$no]' id='" . (isset($a['kode_kehadiran']) ? $a['kode_kehadiran'] : '') . "' class='form-control' " . ($is_readonly ? 'disabled' : '') . ">";

    if ($is_readonly && (!isset($a['kode_kehadiran']) || $a['kode_kehadiran'] == '')) {
      echo "<option value='' selected>- Belum Absen -</option>";
    }

    foreach ($arr_kehadiran as $k) {
      echo "<option value='$k[kode_kehadiran]' " . (isset($a['kode_kehadiran']) && $a['kode_kehadiran'] == $k['kode_kehadiran'] ? 'selected' : '') . ">$k[nama_kehadiran]</option>";
    }

    echo "</select></td>";

    $val_pengetahuan = isset($a['nilai_pengetahuan']) ? $a['nilai_pengetahuan'] : '';
    $val_keterampilan = isset($a['nilai_keterampilan']) ? $a['nilai_keterampilan'] : '';
    $val_sikap = isset($a['nilai_sikap']) ? $a['nilai_sikap'] : '';

    $readonly_attr = $is_readonly ? 'readonly disabled' : '';

    if ($pengetahuan_set) {
      echo "<td hidden><input type='number' value='$val_pengetahuan' name='nilai_pengetahuan[$no]' style='width:50px;' $readonly_attr></td>";
    } else {
      echo "<td><input type='number' min='0' max='100' value='$val_pengetahuan' name='nilai_pengetahuan[$no]' style='width:55px;' $readonly_attr></td>";
    }

    if ($has_aspek_ket) {
      $nisn_nka_k = trim(str_replace(array("\r", "\n"), '', (string)$r['nisn']));
      foreach ($aspek_keterampilan_list as $ak_idx => $ak_lbl) {
        $ak_val = isset($nka_saved_map[$nisn_nka_k][$ak_idx]) ? htmlspecialchars((string)$nka_saved_map[$nisn_nka_k][$ak_idx], ENT_QUOTES) : '';
        echo "<td style='text-align:center;'><input type='number' min='0' max='100' class='ket-aspek-input' data-row='$no' value='$ak_val' name='keterampilan_aspek[$no][$ak_idx]' style='width:55px;' $readonly_attr></td>";
      }
      echo "<td style='text-align:center;'><input type='number' id='ket_avg_$no' value='$val_keterampilan' name='nilai_keterampilan[$no]' style='width:60px; background:#f1f5f9; font-weight:700; text-align:center; cursor:not-allowed;' readonly></td>";
    } elseif ($keterampilan_set) {
      echo "<td hidden><input type='number' value='$val_keterampilan' name='nilai_keterampilan[$no]' style='width:50px;' $readonly_attr></td>";
    } else {
      echo "<td><input type='number' min='0' max='100' value='$val_keterampilan' name='nilai_keterampilan[$no]' style='width:55px;' $readonly_attr></td>";
    }

    $nisn_sk_key = trim(str_replace(array("\r", "\n"), '', (string)$r['nisn']));
    if ($sikap_set) {
      echo "<td hidden><input type='number' value='$val_sikap' name='nilai_sikap[$no]' style='width:50px;' $readonly_attr></td>";
    } elseif (isset($sikap_sudah_per_cp[$nisn_sk_key])) {
      $locked_sikap_val = htmlspecialchars($sikap_sudah_per_cp[$nisn_sk_key], ENT_QUOTES);
      echo "<td style='text-align:center; vertical-align:middle;'>
              <span class='label label-success' style='font-size:12px; padding:4px 8px;' title='Nilai Sikap sudah diisi pada Capaian Pembelajaran (CP) ini'><i class='fa fa-lock'></i> $locked_sikap_val</span>
              <input type='hidden' name='nilai_sikap[$no]' value='$locked_sikap_val'>
            </td>";
    } else {
      echo "<td><input type='number' min='0' max='100' value='$val_sikap' name='nilai_sikap[$no]' style='width:55px;' $readonly_attr></td>";
    }

    if (!$j['id_parent_journal'] && !$has_aspek_ket) {
      echo "<td>" . (isset($a['total']) && $a['total'] !== '' ? $a['total'] : 0) . "</td>";
    }

    echo "</tr>";
    $no++;
  }

  echo "</tbody></table></div></div>";
  if ($has_aspek_ket) {
    echo "<script>
    (function(){
      document.addEventListener('input', function(e){
        var el = e.target;
        if (!el || !el.classList || !el.classList.contains('ket-aspek-input')) return;
        var row = el.getAttribute('data-row');
        if (!row) return;
        var inputs = document.querySelectorAll('.ket-aspek-input[data-row=\"' + row + '\"]');
        var sum = 0, cnt = 0;
        for (var i = 0; i < inputs.length; i++) {
          var v = parseFloat(inputs[i].value);
          if (!isNaN(v)) {
            if (v < 0) v = 0;
            if (v > 100) v = 100;
            sum += v;
            cnt++;
          }
        }
        var out = document.getElementById('ket_avg_' + row);
        if (out) out.value = cnt > 0 ? Math.round(sum / cnt) : '';
      });
    })();
    </script>";
  }


  if ($_SESSION['level'] != 'kepala' && !$is_readonly) {
    $tglAbsen = $_GET['tgl'];
    $isDisabled = (strtotime(date('Y-m-d')) > strtotime($tglAbsen)) ? 'hidden' : '';
    echo "
      <div class='box-footer'>
        <button type='submit' name='simpann' class='btn btn-info pull-right' >Simpan Absensi</button>
      </div>
    ";
  }

  echo "
    </form>
  </div>
  <script>
  (function(){
    document.addEventListener('input', function(e) {
      var el = e.target;
      if (!el || el.tagName !== 'INPUT' || el.type !== 'number') return;
      var nm = el.name || '';
      if (nm.indexOf('nilai_sikap[') === 0 || nm.indexOf('nilai_pengetahuan[') === 0 || nm.indexOf('nilai_keterampilan[') === 0 || nm.indexOf('keterampilan_aspek[') === 0) {
        if (el.value === '') return;
        var v = parseFloat(el.value);
        if (!isNaN(v)) {
          if (v > 100) el.value = 100;
          if (v < 0) el.value = 0;
        }
      }
    });
    function showSavingSwal() {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          title: 'Menyimpan Data...',
          text: 'Mohon tunggu sebentar, absensi & nilai sedang disimpan.',
          allowOutsideClick: false,
          allowEscapeKey: false,
          showConfirmButton: false,
          didOpen: function() {
            Swal.showLoading();
          }
        });
      }
    }
    var savingLock = false;
    document.addEventListener('click', function(e) {
      var t = e.target && e.target.closest ? e.target.closest('button[name=\"simpann\"], input[name=\"simpann\"]') : null;
      if (!t || savingLock) return;
      var form = t.form;
      if (!form || typeof Swal === 'undefined') return;
      e.preventDefault();
      savingLock = true;
      showSavingSwal();
      if (!form.querySelector('input[type=\"hidden\"][name=\"simpann\"]')) {
        var h = document.createElement('input');
        h.type = 'hidden';
        h.name = 'simpann';
        h.value = '1';
        form.appendChild(h);
      }
      setTimeout(function() {
        HTMLFormElement.prototype.submit.call(form);
      }, 100);
    });
  })();
  </script>";

  if (isset($_POST['simpann']) && !$is_readonly) {
    $jml_data = count($_POST['nisn']);
    // $jml_data = count($_POST['nilai_sikap']);
    $nisn = $_POST['nisn'];
    $a = $_POST['kehadiran'];
    $nilai_sikapInput = $_POST['nilai_sikap'];
    $nilai_keterampilanInput = $_POST['nilai_keterampilan'];
    $nilai_pengetahuanInput = $_POST['nilai_pengetahuan'];
    // $tgl = $_POST['tgla'] . '-' . $_POST['blna'] . '-' . $_POST['thna'];
    // $tgl = $_POST['thna'] . '-' . $_POST['blna'] . '-' . $_POST['tgla'];
    $tgl = $_GET['tgl'];
    $nip = $_SESSION['id'];
    $kodejdwl = $_POST['jdwl'];
    $kdhadir = 'Hadir';
    $jam_ke = $_GET['jam'];

    // Jika $_GET['tahun'] ada, gunakan itu; jika tidak, ambil tahun akademik terbaru dari DB
    if (isset($_GET['tahun']) && !empty($_GET['tahun'])) {
      $tahun_akademik = $_GET['tahun'];
      //     var_dump('test', $tahun_akademik);
      // exit;

    } else {
      $tahun_akademik_fetch = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
      $tahun_akademik = $tahun_akademik_fetch['id_tahun_akademik'];

      //     var_dump('test1', $tahun_akademik);
      // exit;
    }

    $guruInserted = false;

    // var_dump('test', $_POST);
    // exit;
    if ($j['id_parent_journal']) {
      $dataParentQuery = mysql_query("SELECT * FROM rb_journal_list WHERE id_journal='$j[id_parent_journal]'");
      echo "SELECT * FROM rb_journal_list WHERE id_journal='$j[id_parent_journal]";
      $dataParent = mysql_fetch_array($dataParentQuery);
    }

    for ($i = 1; $i <= $jml_data; $i++) {
      $cek = mysql_query("SELECT * FROM rb_absensi_siswa WHERE kodejdwl='$kodejdwl' AND nisn='" . $nisn[$i] . "' AND tanggal='$tgl'");
      $total = mysql_num_rows($cek);
      $existing_abs_row = ($total >= 1) ? mysql_fetch_assoc($cek) : null;

      // Kunci nilai sesuai pilihan Jenis Penilaian pada Agenda Mengajar (server-side enforcement)
      $nilai_sikap_val = isset($nilai_sikapInput[$i]) ? trim((string)$nilai_sikapInput[$i]) : '';
      $nilai_pengetahuan_val = isset($nilai_pengetahuanInput[$i]) ? trim((string)$nilai_pengetahuanInput[$i]) : '';
      $nilai_keterampilan_val = isset($nilai_keterampilanInput[$i]) ? trim((string)$nilai_keterampilanInput[$i]) : '';
      if ($has_aspek_ket && isset($_POST['keterampilan_aspek'][$i]) && is_array($_POST['keterampilan_aspek'][$i]) && $id_journal_nka > 0) {
        $ak_sum = 0;
        $ak_cnt = 0;
        $nisn_ak_esc = mysql_real_escape_string(trim(str_replace(array("\r", "\n"), '', (string)$nisn[$i])));
        $tgl_ak_esc = mysql_real_escape_string($_GET['tgl']);
        $jdwl_ak_int = (int)$_GET['idjr'];
        foreach ($aspek_keterampilan_list as $ak_idx => $ak_lbl) {
          $raw_ak = isset($_POST['keterampilan_aspek'][$i][$ak_idx]) ? trim((string)$_POST['keterampilan_aspek'][$i][$ak_idx]) : '';
          $ak_lbl_esc = mysql_real_escape_string($ak_lbl);
          if ($raw_ak !== '' && is_numeric($raw_ak)) {
            $ak_num = (float)$raw_ak;
            if ($ak_num < 0) $ak_num = 0;
            if ($ak_num > 100) $ak_num = 100;
            $ak_sum += $ak_num;
            $ak_cnt++;
            mysql_query("INSERT INTO rb_nilai_keterampilan_aspek (id_journal, kodejdwl, tanggal, nisn, aspek_index, nama_aspek, nilai, updated_at)
                         VALUES ('$id_journal_nka', '$jdwl_ak_int', '$tgl_ak_esc', '$nisn_ak_esc', '$ak_idx', '$ak_lbl_esc', '$ak_num', NOW())
                         ON DUPLICATE KEY UPDATE nama_aspek='$ak_lbl_esc', nilai='$ak_num', updated_at=NOW()");
          }
        }
        if ($ak_cnt > 0) {
          $nilai_keterampilan_val = (string)round($ak_sum / $ak_cnt);
        }
      }

      if ($quiz_no_instrumen) {
    echo "<div class='col-md-12' style='margin-top:8px;'>
            <div class='alert alert-info' style='padding:8px 12px; margin-bottom:10px; font-size:13px;'>
              <i class='fa fa-info-circle'></i> Pertemuan ini tidak menggunakan Instrumen Penilaian / Quiz. Kolom <b>Nilai Pengetahuan</b> dan <b>Nilai Keterampilan</b> disembunyikan.
            </div>
          </div>";
  } elseif ($quiz_lock_keterampilan) {
        $nilai_keterampilan_val = ($existing_abs_row && isset($existing_abs_row['nilai_keterampilan'])) ? (string)$existing_abs_row['nilai_keterampilan'] : '';
        if ($sikap_set && $existing_abs_row) {
          $nilai_sikap_val = (string)$existing_abs_row['nilai_sikap'];
        }
      } elseif ($quiz_lock_pengetahuan) {
        $nilai_pengetahuan_val = ($existing_abs_row && isset($existing_abs_row['nilai_pengetahuan'])) ? (string)$existing_abs_row['nilai_pengetahuan'] : '';
        if ($sikap_set && $existing_abs_row) {
          $nilai_sikap_val = (string)$existing_abs_row['nilai_sikap'];
        }
      }

      $nilai_sikapInsert = ($nilai_sikap_val !== '' && is_numeric($nilai_sikap_val)) ? (float)$nilai_sikap_val : 0;
      $nilai_pengetahuanInsert = ($nilai_pengetahuan_val !== '' && is_numeric($nilai_pengetahuan_val)) ? (float)$nilai_pengetahuan_val : 0;
      $nilai_keterampilanInsert = ($nilai_keterampilan_val !== '' && is_numeric($nilai_keterampilan_val)) ? (float)$nilai_keterampilan_val : 0;

      if ($quiz_lock_keterampilan || $quiz_lock_pengetahuan) {
        // Rata-rata hanya dari komponen yang aktif/terisi agar nilai tidak terpotong nol oleh kolom yang dikunci
        $parts_q = array();
        if ($quiz_lock_keterampilan && $nilai_pengetahuan_val !== '' && is_numeric($nilai_pengetahuan_val)) $parts_q[] = $nilai_pengetahuanInsert;
        if ($quiz_lock_pengetahuan && $nilai_keterampilan_val !== '' && is_numeric($nilai_keterampilan_val)) $parts_q[] = $nilai_keterampilanInsert;
        if ($nilai_sikap_val !== '' && is_numeric($nilai_sikap_val) && $nilai_sikapInsert > 0) $parts_q[] = $nilai_sikapInsert;
        $total_nilai[$i] = (count($parts_q) > 0) ? (array_sum($parts_q) / count($parts_q)) : 0;
      } else {
        $total_nilai[$i] = ($nilai_sikapInsert + $nilai_pengetahuanInsert + $nilai_keterampilanInsert) / 3;
      }
      $nilaiJadi = round($total_nilai[$i]);

      // ini adalah rata rata


      if ($total >= 1) {
        // Update data jika sudah ada di tabel
        $updateAbsensiSiswa = mysql_query(
          "UPDATE rb_absensi_siswa 
            SET kode_kehadiran='" . mysql_real_escape_string($a[$i]) . "', 
                nilai_sikap='" . mysql_real_escape_string($nilai_sikap_val) . "',
                nilai_pengetahuan='" . mysql_real_escape_string($nilai_pengetahuan_val) . "',
                nilai_keterampilan='" . mysql_real_escape_string($nilai_keterampilan_val) . "', 
                total='" . mysql_real_escape_string(round($total_nilai[$i])) . "',
                id_tahun_akademik='" . mysql_real_escape_string($tahun_akademik) . "' 
              WHERE nisn='" . $nisn[$i] . "' 
              AND kodejdwl='" . $kodejdwl . "'
              AND tanggal='" . $tgl . "'"
        );

        if ($j['id_parent_journal']) {
          // Cari data dari rb_absensi_siswa
          $querySelect = "SELECT * FROM rb_absensi_siswa 
                          WHERE nisn='" . mysql_real_escape_string($nisn[$i]) . "' 
                          AND kodejdwl='" . mysql_real_escape_string($kodejdwl) . "' 
                          AND tanggal='" . mysql_real_escape_string($dataParent['tanggal']) . "'";
          $result = mysql_query($querySelect);
          $dataParent = mysql_fetch_assoc($result);

          if ($dataParent) {
            // Membuat query awal
            $updateQuery = "UPDATE rb_absensi_siswa SET ";
            $queryParts = "";

            // Ambil nilai dari parent terlebih dahulu
            $nilai_sikap_parent = isset($dataParent['nilai_sikap']) ? $dataParent['nilai_sikap'] : 0;
            $nilai_pengetahuan_parent = isset($dataParent['nilai_pengetahuan']) ? $dataParent['nilai_pengetahuan'] : 0;
            $nilai_keterampilan_parent = isset($dataParent['nilai_keterampilan']) ? $dataParent['nilai_keterampilan'] : 0;

            // Tambahkan nilai dari input dengan nilai parent
            if (isset($nilai_sikapInsert) && $nilai_sikapInsert !== null && $nilai_sikapInsert !== 0 && $nilai_sikapInsert !== "") {
              $nilai_sikap = $nilai_sikap_parent + $nilai_sikapInsert; // Penjumlahan
              $queryParts .= "nilai_sikap='" . mysql_real_escape_string($nilai_sikap) . "', ";
            } else {
              $nilai_sikap = $nilai_sikap_parent;
            }

            if (isset($nilai_pengetahuanInsert) && $nilai_pengetahuanInsert !== null && $nilai_pengetahuanInsert !== 0 && $nilai_pengetahuanInsert !== "") {
              $nilai_pengetahuan = $nilai_pengetahuan_parent + $nilai_pengetahuanInsert; // Penjumlahan
              $queryParts .= "nilai_pengetahuan='" . mysql_real_escape_string($nilai_pengetahuan) . "', ";
            } else {
              $nilai_pengetahuan = $nilai_pengetahuan_parent;
            }

            if (isset($nilai_keterampilanInsert) && $nilai_keterampilanInsert !== null && $nilai_keterampilanInsert !== 0 && $nilai_keterampilanInsert !== "") {
              $nilai_keterampilan = $nilai_keterampilan_parent + $nilai_keterampilanInsert; // Penjumlahan
              $queryParts .= "nilai_keterampilan='" . mysql_real_escape_string($nilai_keterampilan) . "', ";
            } else {
              $nilai_keterampilan = $nilai_keterampilan_parent;
            }

            // Hitung total berdasarkan nilai yang tersedia
            $total = round(($nilai_sikap + $nilai_pengetahuan + $nilai_keterampilan) / 3);
            $queryParts .= "total='" . mysql_real_escape_string($total) . "', ";

            // Menghapus koma terakhir
            $queryParts = rtrim($queryParts, ', ');

            // Jika ada bagian query yang ditambahkan, jalankan query
            if (!empty($queryParts)) {
              $updateQuery .= $queryParts . " 
                                  WHERE nisn='" . mysql_real_escape_string($nisn[$i]) . "' 
                                  AND kodejdwl='" . mysql_real_escape_string($kodejdwl) . "' 
                                  AND tanggal='" . mysql_real_escape_string($dataParent['tanggal']) . "'";

              // Jalankan query
              $updateAbsensiSiswaParent = mysql_query($updateQuery);

              // Cek keberhasilan query
              if ($updateAbsensiSiswaParent) {
                echo "Update berhasil.";
              } else {
                echo "Update gagal: " . mysql_error();
              }
            } else {
              echo "Tidak ada data yang perlu diupdate.";
            }
          } else {
            echo "Data parent tidak ditemukan.";
          }
        }





        if ($updateAbsensiSiswa && !$guruInserted) {
          $insertAbsensiGuru = mysql_query("INSERT INTO rb_absensi_guru VALUES(NULL, '$kodejdwl', '$nip', '$kdhadir','$jam_ke', '$tgl', NOW())");
          $guruInserted = true;
          $updatePemberitahuan = mysql_query("UPDATE rb_pemberitahuan_guru SET is_read = 1 WHERE id_journal = '$_GET[id_journal]'");

          // === AUTO INSERT POIN KINERJA PEMBELAJARAN ===
          $poinPembelajaran = mysql_fetch_array(mysql_query("SELECT * FROM rb_master_poin_kinerja WHERE tipe_input='Sistem' AND nama_kegiatan LIKE '%Pembelajaran%' LIMIT 1"));
          if ($poinPembelajaran) {
            $taAktif = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik WHERE aktif='Ya' OR aktif='Y' LIMIT 1"));
            if (!$taAktif) { $taAktif = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1")); }
            $idTA = $taAktif['id_tahun_akademik'];
            $id_journal_val = isset($_GET['id_journal']) ? mysql_real_escape_string($_GET['id_journal']) : '';
            
            // Validasi: Poin HANYA diberikan jika agenda (id_journal) terdaftar di rb_journal_list
            $cekAgendaValid = false;
            if (!empty($id_journal_val)) {
              $qCekAgenda = mysql_query("SELECT id_journal FROM rb_journal_list WHERE id_journal='$id_journal_val' LIMIT 1");
              if ($qCekAgenda && mysql_num_rows($qCekAgenda) > 0) {
                $cekAgendaValid = true;
              }
            }

            if ($cekAgendaValid) {
              $cekPoin = mysql_num_rows(mysql_query("SELECT id FROM rb_guru_poin_kinerja WHERE nip='$nip' AND id_poin='$poinPembelajaran[id_poin]' AND id_journal='$id_journal_val'"));
              if ($cekPoin == 0) {
                $nilai_poin_insert = $poinPembelajaran['poin'];
                if ($tgl < date('Y-m-d') || ($tgl == date('Y-m-d') && (int)date('H') >= JAM_BATAS_PENALTI)) {
                    $nilai_poin_insert = -abs($nilai_poin_insert);
                }
                mysql_query("INSERT INTO rb_guru_poin_kinerja (nip, id_poin, nilai_poin, id_tahun_akademik, id_journal, status_approval, created_at) VALUES ('$nip','$poinPembelajaran[id_poin]','$nilai_poin_insert','$idTA', '$id_journal_val', 'Approved', NOW())");
              }
            }
          }
          // === END AUTO INSERT POIN ===
        }
      } else {
        // Insert data jika belum ada di tabel

        if ($j['id_parent_journal']) {
          // Cari data dari rb_absensi_siswa
          $querySelect = "SELECT * FROM rb_absensi_siswa 
                            WHERE nisn='" . mysql_real_escape_string($nisn[$i]) . "' 
                            AND kodejdwl='" . mysql_real_escape_string($kodejdwl) . "' 
                            AND tanggal='" . mysql_real_escape_string($dataParent['tanggal']) . "'";
          $result = mysql_query($querySelect);
          $dataParent = mysql_fetch_assoc($result);

          if ($dataParent) {
            // Membuat query awal
            $updateQuery = "UPDATE rb_absensi_siswa SET ";
            $queryParts = "";

            // Ambil nilai dari parent terlebih dahulu
            $nilai_sikap_parent = isset($dataParent['nilai_sikap']) ? $dataParent['nilai_sikap'] : 0;
            $nilai_pengetahuan_parent = isset($dataParent['nilai_pengetahuan']) ? $dataParent['nilai_pengetahuan'] : 0;
            $nilai_keterampilan_parent = isset($dataParent['nilai_keterampilan']) ? $dataParent['nilai_keterampilan'] : 0;

            // Tambahkan nilai dari input dengan nilai parent
            if (isset($nilai_sikapInsert) && $nilai_sikapInsert !== null && $nilai_sikapInsert !== 0 && $nilai_sikapInsert !== "") {
              $nilai_sikap = $nilai_sikap_parent + $nilai_sikapInsert; // Penjumlahan
              $queryParts .= "nilai_sikap='" . mysql_real_escape_string($nilai_sikap) . "', ";
            } else {
              $nilai_sikap = $nilai_sikap_parent;
            }

            if (isset($nilai_pengetahuanInsert) && $nilai_pengetahuanInsert !== null && $nilai_pengetahuanInsert !== 0 && $nilai_pengetahuanInsert !== "") {
              $nilai_pengetahuan = $nilai_pengetahuan_parent + $nilai_pengetahuanInsert; // Penjumlahan
              $queryParts .= "nilai_pengetahuan='" . mysql_real_escape_string($nilai_pengetahuan) . "', ";
            } else {
              $nilai_pengetahuan = $nilai_pengetahuan_parent;
            }

            if (isset($nilai_keterampilanInsert) && $nilai_keterampilanInsert !== null && $nilai_keterampilanInsert !== 0 && $nilai_keterampilanInsert !== "") {
              $nilai_keterampilan = $nilai_keterampilan_parent + $nilai_keterampilanInsert; // Penjumlahan
              $queryParts .= "nilai_keterampilan='" . mysql_real_escape_string($nilai_keterampilan) . "', ";
            } else {
              $nilai_keterampilan = $nilai_keterampilan_parent;
            }

            // Hitung total berdasarkan nilai yang tersedia
            $total = round(($nilai_sikap + $nilai_pengetahuan + $nilai_keterampilan) / 3);
            $queryParts .= "total='" . mysql_real_escape_string($total) . "', ";

            // Menghapus koma terakhir
            $queryParts = rtrim($queryParts, ', ');

            // Jika ada bagian query yang ditambahkan, jalankan query
            if (!empty($queryParts)) {
              $updateQuery .= $queryParts . " 
                                    WHERE nisn='" . mysql_real_escape_string($nisn[$i]) . "' 
                                    AND kodejdwl='" . mysql_real_escape_string($kodejdwl) . "' 
                                    AND tanggal='" . mysql_real_escape_string($dataParent['tanggal']) . "'";

              // Jalankan query
              $updateAbsensiSiswaParent = mysql_query($updateQuery);

              // Cek keberhasilan query
              if ($updateAbsensiSiswaParent) {
                echo "Update berhasil.";
              } else {
                echo "Update gagal: " . mysql_error();
              }
            } else {
              echo "Tidak ada data yang perlu diupdate.";
            }
          } else {
            echo "Data parent tidak ditemukan.";
          }
        }


        $insertAbsensiSiswa = mysql_query("
        INSERT INTO rb_absensi_siswa 
            VALUES (
                NULL, 
                '$kodejdwl', 
                '$nisn[$i]', 
                '$a[$i]', 
                '$nilai_sikapInsert', 
                '$nilai_pengetahuanInsert', 
                '$nilai_keterampilanInsert', 
                '$nilaiJadi', 
                '$tgl', 
                '$tahun_akademik ', 
                '$tgl " . date('H:i:s') . "'
            )
    ") or die("MySQL Error: " . mysql_error());

        //   echo " INSERT INTO rb_absensi_siswa 
        //   VALUES (
        //     NULL, 
        //     '$kodejdwl', 
        //     '$nisn[$i]', 
        //     '$a[$i]', 
        //     '$nilai_sikapInsert', 
        //     '$nilai_pengetahuanInsert', 
        //     '$nilai_keterampilanInsert', 
        //     '$nilaiJadi', 
        //     '$tgl', 
        //     '$tahun_akademik ', 
        //     '$tgl " . date('H:i:s') . "'
        // )";
        // exit;


        // echo "<pre>";
        // print_r($insertAbsensiSiswa);
        // echo "</pre>";
        // exit;

        if ($insertAbsensiSiswa && !$guruInserted) {
          $insertAbsensiGuru = mysql_query("INSERT INTO rb_absensi_guru VALUES(NULL, '$kodejdwl', '$nip', '$kdhadir','$jam_ke', '$tgl', NOW())");
          $guruInserted = true;
          $updatePemberitahuan = mysql_query("UPDATE rb_pemberitahuan_guru SET is_read = 1 WHERE id_journal = '$_GET[id_journal]'");

          // === AUTO INSERT POIN KINERJA PEMBELAJARAN ===
          $poinPembelajaran = mysql_fetch_array(mysql_query("SELECT * FROM rb_master_poin_kinerja WHERE tipe_input='Sistem' AND nama_kegiatan LIKE '%Pembelajaran%' LIMIT 1"));
          if ($poinPembelajaran) {
            $taAktif = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik WHERE aktif='Ya' OR aktif='Y' LIMIT 1"));
            if (!$taAktif) { $taAktif = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1")); }
            $idTA = $taAktif['id_tahun_akademik'];
            $id_journal_val = isset($_GET['id_journal']) ? mysql_real_escape_string($_GET['id_journal']) : '';
            if (!empty($id_journal_val)) {
              $cekPoin = mysql_num_rows(mysql_query("SELECT id FROM rb_guru_poin_kinerja WHERE nip='$nip' AND id_poin='$poinPembelajaran[id_poin]' AND id_journal='$id_journal_val'"));
            } else {
              $cekPoin = mysql_num_rows(mysql_query("SELECT id FROM rb_guru_poin_kinerja WHERE nip='$nip' AND id_poin='$poinPembelajaran[id_poin]' AND DATE(created_at)='$tgl'"));
            }
            if ($cekPoin == 0) {
              $nilai_poin_insert = $poinPembelajaran['poin'];
              if ($tgl < date('Y-m-d') || ($tgl == date('Y-m-d') && (int)date('H') >= JAM_BATAS_PENALTI)) {
                  $nilai_poin_insert = -abs($nilai_poin_insert);
              }
              mysql_query("INSERT INTO rb_guru_poin_kinerja (nip, id_poin, nilai_poin, id_tahun_akademik, id_journal, status_approval, created_at) VALUES ('$nip','$poinPembelajaran[id_poin]','$nilai_poin_insert','$idTA', '$id_journal_val', 'Approved', NOW())");
            }
          }
          // === END AUTO INSERT POIN ===
        }
      }

      // Proses pengiriman SMS jika ada ketidakhadiran
      if ($a[$i] != 'H') {
        $cs = mysql_fetch_array(mysql_query("SELECT * FROM rb_siswa a JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas WHERE a.nisn='" . $nisn[$i] . "'"));
        $statush = ($a[$i] == 'A') ? 'Alpa' : (($a[$i] == 'S') ? 'Sakit' : 'Izin');
        $isi_pesan = "Diberitahukan kepada Yth Bpk/Ibk, Bahwa anak anda $cs[nama], $cs[nama_kelas] absensi Hari ini Tanggal $tgl : $statush";

        if ($cs['no_telpon_ayah'] != '') {
          mysql_query("INSERT INTO rb_sms VALUES(NULL, '$cs[no_telpon_ayah]', '$isi_pesan')");
        } elseif ($cs['no_telpon_ibu'] != '') {
          mysql_query("INSERT INTO rb_sms VALUES(NULL, '$cs[no_telpon_ibu]', '$isi_pesan')");
        }
      }
    }

    // Redirect setelah semua proses selesai
    // $kelas = $_POST['kelas'];
    // $kd = $_POST['kelas']; // Jika $_GET['tahun'] ada, gunakan itu; jika tidak, ambil tahun akademik terbaru dari DB
    // if (isset($_GET['tahun']) && !empty($_GET['tahun'])) {
    //   $tahun_akademik = $_GET['tahun'];
    // } else {
    //   $tahun_akademik_row = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
    //   $tahun_akademik = $tahun_akademik_row['id_tahun_akademik'];
    // }
    // var_dump($tahun_akademik);
    // echo "index.php?view=rekapsrl&id=" . $_POST['kelas'] . "&kd=" . $_POST['pelajaran'] . "&idjr=" . $_POST['jdwl'] . "&tgl=" . $_GET['tgl'] . "&jam=" . $_GET['jam'] . "&tahun=" . $tahun_akademik . "&id_journal=" . $_GET['id_journal'] . "&absen=" . 'true' . "'";
    // exit;
    $redir_srl_url = "index.php?view=rekapsrl&id=" . $_POST['kelas'] . "&kd=" . $_POST['pelajaran'] . "&idjr=" . $_POST['jdwl'] . "&tgl=" . $_GET['tgl'] . "&jam=" . $_GET['jam'] . "&tahun=" . $tahun_akademik . "&id_journal=" . $_GET['id_journal'] . "&absen=true";
    echo "<script>
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'success',
          title: 'Berhasil!',
          text: 'Data absensi & nilai berhasil disimpan.',
          confirmButtonColor: '#00a65a',
          confirmButtonText: 'OK',
          timer: 1800,
          timerProgressBar: true
        }).then(function() {
          document.location = " . json_encode($redir_srl_url) . ";
        });
      } else {
        document.location = " . json_encode($redir_srl_url) . ";
      }
    </script>";
    // echo "<script>document.location='index.php?view=absensiswa&act=tampilabsen&id=" . $_POST['kelas'] . "&kd=" . $_POST['pelajaran'] . "&idjr=" . $_POST['jdwl'] . "&tgl=" . $_GET['tgl'] . "&jam=" . $_GET['jam'] . "';</script>";
  }
} elseif ($_GET['act'] == 'tampilabsen_pertemuan') {
  if ($_GET['gettgl']) {
    $filtertgl = $_GET['gettgl'];
    $exp = explode('-', $_GET['gettgl']);
    $tglc = $exp[2];
    $blnc = $exp[1];
    $thn = $exp[0];
  } else {
    if (isset($_POST['tgl'])) {
      $tgl = $_POST['tgl'];
    } else {
      $tgl = date("d");
    }
    if (isset($_POST['bln'])) {
      $bln = $_POST['bln'];
    } else {
      $bln = date("m");
    }
    if (isset($_POST['thn'])) {
      $thn = $_POST['thn'];
    } else {
      $thn = date("Y");
    }
    $lebartgl = strlen($tgl);
    $lebarbln = strlen($bln);

    switch ($lebartgl) {
      case 1: {
          $tglc = "0" . $tgl;
          break;
        }
      case 2: {
          $tglc = $tgl;
          break;
        }
    }

    switch ($lebarbln) {
      case 1: {
          $blnc = "0" . $bln;
          break;
        }
      case 2: {
          $blnc = $bln;
          break;
        }
    }

    $filtertgl = $thn . "-" . $blnc . "-" . $tglc;
  }
  $is_readonly = (isset($_GET['readonly']) && ($_GET['readonly'] == '1' || $_GET['readonly'] == 'true')) || ($_SESSION['level'] == 'kepala');

  $d = mysql_fetch_array(mysql_query("SELECT * FROM rb_kelas where kode_kelas='" . mysql_real_escape_string($_GET['id']) . "'"));
  $m = mysql_fetch_array(mysql_query("SELECT * FROM rb_mata_pelajaran where kode_pelajaran='" . mysql_real_escape_string($_GET['kd']) . "'"));
  if (empty($m) && !empty($_GET['idjr'])) {
    $m = mysql_fetch_array(mysql_query("SELECT b.* FROM rb_jadwal_pelajaran a JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran WHERE a.kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "'"));
  }

  $j = null;
  if (!empty($_GET['id_journal'])) {
    $j = mysql_fetch_array(mysql_query("SELECT * FROM rb_journal_list WHERE id_journal='" . mysql_real_escape_string($_GET['id_journal']) . "'"));
  }
  if (empty($j)) {
    $j = mysql_fetch_array(mysql_query("SELECT * FROM rb_journal_list where kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "' AND tanggal='" . mysql_real_escape_string($_GET['tgl']) . "' AND jam_ke='" . mysql_real_escape_string($_GET['jam']) . "'"));
  }
  if (empty($j) && !empty($_GET['idjr']) && !empty($_GET['tgl'])) {
    $j = mysql_fetch_array(mysql_query("SELECT * FROM rb_journal_list where kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "' AND tanggal='" . mysql_real_escape_string($_GET['tgl']) . "' LIMIT 1"));
  }

  $nip_guru = !empty($j['pengganti']) ? $j['pengganti'] : (!empty($j['users']) ? $j['users'] : '');
  if (empty($nip_guru) && !empty($_GET['idjr'])) {
    $jdwl_guru = mysql_fetch_array(mysql_query("SELECT nip FROM rb_jadwal_pelajaran WHERE kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "'"));
    if (!empty($jdwl_guru['nip'])) {
      $nip_guru = $jdwl_guru['nip'];
    }
  }

  $nama_guru = '-';
  if (!empty($nip_guru)) {
    $guru_row = mysql_fetch_array(mysql_query("SELECT nama_guru FROM rb_guru WHERE nip='" . mysql_real_escape_string($nip_guru) . "'"));
    if (!empty($guru_row['nama_guru'])) {
      $nama_guru = $guru_row['nama_guru'];
      if (!empty($j['pengganti'])) {
        $nama_guru .= " <span class='label label-warning' style='margin-left:5px;'>Guru Pengganti</span>";
      }
    } else {
      $nama_guru = $nip_guru;
    }
  }
  $idtopic = mysql_fetch_array(mysql_query("SELECT * FROM rb_forum_topic WHERE judul_topic='$j[materi]'"));
  $jawaban_refleksi = mysql_fetch_array(mysql_query("SELECT * FROM rb_pertanyaan_penilaian_jawab WHERE status='refleksi' AND kodejdwl='$_GET[idjr]'"));
  // echo"SELECT * FROM rb_pertanyaan_penilaian_jawab WHERE status=refleksi AND kodejdwl='$_GET[idjr]'";
  // var_dump($jawaban_refleksi);
  $ex = explode('-', $filtertgl);
  $tahun = $ex[0];
  $bulane = $ex[1];
  $tanggal = $ex[2];
  if (substr($tanggal, 0, 1) == '0') {
    $tgle = substr($tanggal, 1, 1);
  } else {
    $tgle = substr($tanggal, 0, 2);
  }
  if (substr($bulane, 0, 1) == '0') {
    $blnee = substr($bulane, 1, 1);
  } else {
    $blnee = substr($bulane, 0, 2);
  }

  // cek nilai
  $tujuan_pembelajaran = mysql_real_escape_string($j['tujuan_pembelajaran']);

  $jadwal = mysql_query("SELECT * FROM rb_journal_list WHERE tujuan_pembelajaran = '$tujuan_pembelajaran'");

  $total_data = 0;
  $keterampilan_kosong = 0;
  $pengetahuan_kosong = 0;
  $sikap_kosong = 0;

  while ($row = mysql_fetch_assoc($jadwal)) {

    $kodejdwl = $row['kodejdwl'];
    $tanggal = $row['tanggal'];

    $absensi = mysql_query("SELECT * FROM rb_absensi_siswa WHERE kodejdwl = '$kodejdwl' AND tanggal = '$tanggal'");

    // echo "$row[tanggal] : $row[kodejdwl], ";

    while ($absen = mysql_fetch_assoc($absensi)) {
      $total_data++;

      // echo "$absen[nisn] : $absen[nilai_keterampilan], ";

      // Hitung data nilai_keterampilan yang 0, NULL, atau ''
      // echo "nilai_keterampilan kosong atau $absen[nilai_keterampilan]\n";
      if (empty($absen['nilai_keterampilan']) || $absen['nilai_keterampilan'] == 0) {
        $keterampilan_kosong++;
      }

      // Cek nilai_pengetahuan
      // echo "nilai_pengetahuan kosong atau $absen[nilai_pengetahuan]\]\n";
      if (empty($absen['nilai_pengetahuan']) || $absen['nilai_pengetahuan'] == 0) {
        $pengetahuan_kosong++;
      }

      // Cek nilai_sikap
      // echo "nilai_sikap kosong atau $absen[nilai_sikap]\n";
      if (empty($absen['nilai_sikap']) || $absen['nilai_sikap'] == 0) {
        $sikap_kosong++;
      }
      echo "\n";
    }
  }

  $keterampilan_set = false;
  $pengetahuan_set = false;
  $sikap_set = false;

  // Setelah looping selesai
  if ($keterampilan_kosong != $total_data && $j['id_parent_journal']) {
    $keterampilan_set = true;
  }

  if ($pengetahuan_kosong != $total_data && $j['id_parent_journal']) {
    $pengetahuan_set = true;
  }

  if ($sikap_kosong != $total_data && $j['id_parent_journal']) {
    $sikap_set = true;
  }

  $quiz_jenis_nilai = isset($j['jenis_nilai_quiz']) ? strtolower(trim((string)$j['jenis_nilai_quiz'])) : '';
  $quiz_lock_keterampilan = ($quiz_jenis_nilai === 'pengetahuan');
  $quiz_lock_pengetahuan  = ($quiz_jenis_nilai === 'keterampilan');
  if ($quiz_lock_keterampilan || $quiz_lock_pengetahuan) {
    $kodejdwl_qp_esc = mysql_real_escape_string($_GET['idjr']);
    $tgl_qp_esc = mysql_real_escape_string($_GET['tgl']);
    $q_sikap_cekp = mysql_query("SELECT SUM(CASE WHEN nilai_sikap IS NOT NULL AND nilai_sikap != '' AND nilai_sikap != 0 THEN 1 ELSE 0 END) AS has_sikap
                                 FROM rb_absensi_siswa
                                 WHERE kodejdwl = '$kodejdwl_qp_esc' AND tanggal = '$tgl_qp_esc'");
    if ($q_sikap_cekp && ($rs_cekp = mysql_fetch_assoc($q_sikap_cekp))) {
      $sikap_set = ($rs_cekp['has_sikap'] > 0);
    }
    if ($quiz_no_instrumen) {
    echo "<div class='col-md-12' style='margin-top:8px;'>
            <div class='alert alert-info' style='padding:8px 12px; margin-bottom:10px; font-size:13px;'>
              <i class='fa fa-info-circle'></i> Pertemuan ini tidak menggunakan Instrumen Penilaian / Quiz. Kolom <b>Nilai Pengetahuan</b> dan <b>Nilai Keterampilan</b> disembunyikan.
            </div>
          </div>";
  } elseif ($quiz_lock_keterampilan) { $keterampilan_set = true; $pengetahuan_set = false; }
    if ($quiz_lock_pengetahuan)  { $pengetahuan_set = true;  $keterampilan_set = false; }
  }


  $materi_list_p = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', isset($j['materi']) ? (string)$j['materi'] : '')), 'strlen');
  $materi_tampil_p = htmlspecialchars(implode(', ', $materi_list_p));
  echo "
<div class='col-md-12'>
    <div class='box box-info'>
        <div class='box-header with-border'>
            <h3 class='box-title'>Data Absensi Siswa Pada : <b style='color:red'>" . tgl_indo("$_GET[tgl]") . "</b></h3>
        </div>
        <div class='box-body mb-3'>
            <div class='col-md-12'>
                <div class='table-responsive'>
                    <table class='table table-condensed table-hover'>
                        <tbody>
                            <input type='hidden' name='id' value='$s[kode_kelas]'>
                            <tr>
                                <th width='150px' scope='row'>Nama Guru</th>
                                <td>$nama_guru</td>
                            </tr>
                            <tr>
                                <th width='150px' scope='row'>Kode Kelas</th>
                                <td>$d[kode_kelas]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Nama Kelas</th>
                                <td>$d[nama_kelas]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Mata Pelajaran</th>
                                <td>$m[namamatapelajaran]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Tujuan Pembelajaran</th>
                                <td>$j[tujuan_pembelajaran]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Materi</th>
                                <td>$materi_tampil_p</td>
                            </tr>
                            <tr>
                                <th scope='row'>";
  if ($j['id_parent_journal'] === null) {
    echo "Menu Utama";
  } else {
    echo "Sub Menu";
  }
  echo "   
                                </th>
                            </tr>
                        </tbody>
                    </table>
                     
                </div>
            </div>
            <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                <input type='hidden' name='tgla' value='$tglc'>
                <input type='hidden' name='blna' value='$blnc'>
                <input type='hidden' name='thna' value='$thn'>
                <input type='hidden' name='kelas' value='$_GET[id]'>
                <input type='hidden' name='pelajaran' value='$_GET[kd]'>
                <input type='hidden' name='jdwl' value='$_GET[idjr]'>
                <input type='hidden' name='kodejdwl' value='$_GET[idjr]'>
                <div class='col-md-12'>
                    <div class='table-responsive'>
                        <table class='table table-condensed table-bordered table-striped'>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>NIPD</th>
                                    <th>NISN</th>
                                    <th>Nama Siswa</th>
                                    <th>Jenis Kelamin</th>
                                    <th width='120px'>Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody>";

  $sikap_sudah_per_cp = array();
  $kd_jdwl_cp = isset($_GET['idjr']) ? (int)$_GET['idjr'] : 0;
  $id_kd_cur_cp = (!empty($j['id_kerangka_detail'])) ? (int)$j['id_kerangka_detail'] : 0;
  if ($kd_jdwl_cp > 0 && $id_kd_cur_cp > 0) {
    $tgl_cur_cp_esc = isset($_GET['tgl']) ? mysql_real_escape_string($_GET['tgl']) : '';
    $q_sk_cp = mysql_query("SELECT TRIM(a.nisn) AS nisn_k, a.nilai_sikap
                            FROM rb_absensi_siswa a
                            JOIN rb_journal_list jl ON a.kodejdwl = jl.kodejdwl AND a.tanggal = jl.tanggal
                            WHERE jl.kodejdwl = '$kd_jdwl_cp'
                              AND jl.id_kerangka_detail = '$id_kd_cur_cp'
                              AND a.tanggal != '$tgl_cur_cp_esc'
                              AND a.nilai_sikap IS NOT NULL
                              AND a.nilai_sikap != ''
                              AND a.nilai_sikap != 0
                            ORDER BY a.tanggal DESC, a.id_absensi_siswa DESC");
    if ($q_sk_cp) {
      while ($rsk = mysql_fetch_assoc($q_sk_cp)) {
        $nk = trim(str_replace(array("\r", "\n"), '', (string)$rsk['nisn_k']));
        if ($nk !== '' && !isset($sikap_sudah_per_cp[$nk])) {
          $sikap_sudah_per_cp[$nk] = $rsk['nilai_sikap'];
        }
      }
    }
  }

  $aspek_keterampilan_list = array();
  if ($quiz_lock_pengetahuan && !empty($j['aspek_keterampilan'])) {
    $ak_dec = json_decode($j['aspek_keterampilan'], true);
    if (is_array($ak_dec)) {
      foreach ($ak_dec as $ak_v) {
        $ak_t = trim((string)$ak_v);
        if ($ak_t !== '') $aspek_keterampilan_list[] = $ak_t;
      }
    }
  }
  $has_aspek_ket = (count($aspek_keterampilan_list) > 0);
  $nka_saved_map = array();
  $id_journal_nka = isset($j['id_journal']) ? (int)$j['id_journal'] : 0;
  if ($has_aspek_ket && $id_journal_nka > 0) {
    $q_nka = mysql_query("SELECT TRIM(nisn) AS nisn_k, aspek_index, nilai FROM rb_nilai_keterampilan_aspek WHERE id_journal='$id_journal_nka'");
    if ($q_nka) {
      while ($rnka = mysql_fetch_assoc($q_nka)) {
        $nk_n = trim(str_replace(array("\r", "\n"), '', (string)$rnka['nisn_k']));
        $nka_saved_map[$nk_n][(int)$rnka['aspek_index']] = $rnka['nilai'];
      }
    }
  }
  $aspek_ket_th = '';
  if ($has_aspek_ket) {
    foreach ($aspek_keterampilan_list as $ak_lbl) {
      $aspek_ket_th .= "<th style='min-width:95px; text-align:center;'>" . htmlspecialchars($ak_lbl) . "</th>";
    }
  }

  $no = 1;
  $tugas = mysql_query("SELECT * FROM rb_elearning WHERE 
                        kodejdwl='$_GET[idjr]' AND 
                        DATE(tanggal_tugas)='$_GET[tgl]' AND
                        id_kategori_elearning = 2");

  $data_tugas = mysql_fetch_array($tugas);
  $jumlah_data = mysql_num_rows($tugas);


  $tampil = mysql_query("SELECT * FROM rb_siswa a JOIN rb_jenis_kelamin b ON 
                          a.id_jenis_kelamin=b.id_jenis_kelamin 
                          where a.kode_kelas='$_GET[id]' AND status_siswa = 'Aktif' ORDER BY a.id_siswa");

  // while ($r = mysql_fetch_array($tampil)) {

  //   $nilai = mysql_fetch_array(mysql_query("SELECT nilai FROM rb_elearning_jawab WHERE id_elearning='$data_tugas[id_elearning]' AND nisn='$r[nisn]'"));

  //   $a = mysql_fetch_array(mysql_query("SELECT * FROM rb_absensi_siswa 
  //                                       where kodejdwl='$_GET[idjr]' AND 
  //                                       tanggal='$_GET[tgl]' AND nisn='$r[nisn]'"));

  // echo "<tr bgcolor=$warna>
  //                             <td>$no</td>
  //                             <td>$r[nipd]</td>
  //                             <td>$r[nisn]</td>
  //                             <td>$r[nama]</td>
  //                             <td>$r[jenis_kelamin]</td>
  //                             <td>";



  // else {
  //   if (strtotime(date('Y-m-d')) > strtotime($_GET['tgl'])) {
  //     echo "nilai sikap<input type='number' value='{$a['nilai']}' name='nilai[$no]' style='width:50px;' disabled>";
  //   } else {
  //     echo "nilai sikap<input type='number' value='{$a['nilai']}' name='nilai[$no]' style='width:50px;'>";
  //   }
  // }

  // // Query untuk mendapatkan semua data predikat
  // $predikatQuery = mysql_query("SELECT * FROM rb_kriteria_nilai");

  // // Ambil nilai sesuai nomor siswa
  // $nilaiSiswa = isset($a['nilai']) ? $a['nilai'] : 0; // Pastikan nilai ada
  // // var_dump($nilaiSiswa); // Memeriksa nilai siswa

  // // Variabel untuk menyimpan kode nilai yang cocok
  // $kode_nilai = '';

  // // Loop melalui semua hasil data predikat
  // while ($predikatData = mysql_fetch_array($predikatQuery)) {
  //   // var_dump($predikatData); // Memeriksa data predikat

  //   // Cek apakah nilai siswa berada dalam rentang predikat
  //   if ($nilaiSiswa >= $predikatData['nilai_bawah'] && $nilaiSiswa <= $predikatData['nilai_atas']) {
  //     $kode_nilai = $predikatData['kode_nilai'];
  //     break; // Hentikan loop setelah menemukan predikat yang sesuai
  //   }
  // }

  // Output kode predikat yang cocok, jika ada
  // if ($kode_nilai && $nilaiSiswa) {
  //   echo "<td>$kode_nilai</td>";
  // } else {
  //   echo "<td>Tidak ada predikat yang sesuai</td>";
  // }

  while ($r = mysql_fetch_array($tampil)) {

    // $nilai_pengetahuan = mysql_fetch_array(mysql_query("SELECT nilai_pengetahuan FROM rb_elearning_jawab WHERE id_elearning='$data_tugas[id_elearning]' AND nisn='$r[nisn]' AND jenis_nilai='pengetahuan'"));
    // $nilai_keterampilan = mysql_fetch_array(mysql_query("SELECT nilai_keterampilan FROM rb_elearning_jawab WHERE id_elearning='$data_tugas[id_elearning]' AND nisn='$r[nisn]' AND jenis_nilai='keterampilan'"));
    // $nilai_sikap = mysql_fetch_array(mysql_query("SELECT nilai_sikap FROM rb_elearning_jawab WHERE id_elearning='$data_tugas[id_elearning]' AND nisn='$r[nisn]' AND jenis_nilai='sikap'"));

    // echo "Total data: $total_data\n";
    // echo "Nilai keterampilan kosong: $keterampilan_kosong\n";
    // echo "Nilai pengetahuan kosong: $pengetahuan_kosong\n";
    // echo "Nilai sikap kosong: $sikap_kosong\n";


    // Ambil data
    //   while ($row = mysql_fetch_assoc($jadwal)) {
    //     // Menampilkan data per baris
    //     echo "<pre>";
    //     print_r($row);
    //     echo "</pre>";
    // };

    $a = mysql_fetch_array(mysql_query("SELECT * FROM rb_absensi_siswa 
                                    WHERE kodejdwl='" . mysql_real_escape_string($_GET['idjr']) . "' 
                                    AND DATE(waktu_input)='" . mysql_real_escape_string($_GET['tgl']) . "' 
                                    AND nisn='" . mysql_real_escape_string($r['nisn']) . "'"));
    // var_dump($a);
    // exit;
    echo "<tr>
              <td>$no</td>
              <td>$r[nipd]</td>
              <td>
              $r[nisn]
              <input type='number' value='$r[nisn]' name='nisn[$no]' style='width:50px;' hidden>
              </td>
              <td>$r[nama]</td>
              <td>$r[jenis_kelamin]</td>";

    // // Nilai Pengetahuan
    // if ($pengetahuan_set) {
    //   echo "<td hidden>5<input type='number' value='$a[nilai_pengetahuan]' name='nilai_pengetahuan[$no]' style='width:50px;'></td>";
    // } else {
    //   if (strtotime(date('Y-m-d')) > strtotime($_GET['tgl'])) {
    //       echo "<td><input type='number' value='$a[nilai_pengetahuan]' name='nilai_pengetahuan[$no]' style='width:50px;'></td>";
    //   } else {
    //       echo "<td><input type='number' value='$a[nilai_pengetahuan]' name='nilai_pengetahuan[$no]' style='width:50px;'></td>";
    //   }
    // }

    // // Nilai Keterampilan
    // if ($keterampilan_set) {
    //   echo "<td hidden><input type='number' value='$a[nilai_keterampilan]' name='nilai_keterampilan[$no]' style='width:50px;'></td>";
    // } else {
    //   if (strtotime(date('Y-m-d')) > strtotime($_GET['tgl'])) {
    //       echo "<td><input type='number' value='$a[nilai_keterampilan]' name='nilai_keterampilan[$no]' style='width:50px;'></td>";
    //   } else {
    //       echo "<td><input type='number' value='$a[nilai_keterampilan]' name='nilai_keterampilan[$no]' style='width:50px;'></td>";
    //   }
    // }

    // // Nilai Sikap
    // if ($sikap_set) {
    //   echo "<td hidden>5<input type='number' value='$a[nilai_sikap]' name='nilai_sikap[$no]' style='width:50px;'></td>";
    // } else {
    //   if (strtotime(date('Y-m-d')) > strtotime($_GET['tgl'])) {
    //       echo "<td><input type='number' value='$a[nilai_sikap]' name='nilai_sikap[$no]' style='width:50px;'></td>";
    //     } else {
    //       echo "<td><input type='number' value='$a[nilai_sikap]' name='nilai_sikap[$no]' style='width:50px;'></td>";
    //     }
    //   }

    //   if(!$j['id_parent_journal']){
    //     echo "<td>" . (isset($a['total']) && $a['total'] !== '' ? $a['total'] : 0) . "</td>";
    //   }

    // Kehadiran
    // echo "<td><select style='width:100px;' name='kehadiran[$no]' class='form-control' " . (strtotime(date('Y-m-d')) > strtotime($_GET['tgl']) ? "disabled" : "") . ">";


    echo "<td><select style='width:100px;' name='kehadiran[$no]' id='$a[kode_kehadiran]' class='form-control' disabled>";

    $kehadiran = mysql_query("SELECT * FROM rb_kehadiran");
    while ($k = mysql_fetch_array($kehadiran)) {
      echo "<option value='$k[kode_kehadiran]' " . ($a['kode_kehadiran'] == $k['kode_kehadiran'] ? "selected" : "") . ">$k[nama_kehadiran]</option>";
    }

    echo "</select></td>";
    echo "</tr>";
    $no++;
  }


  if ($_SESSION['level'] != 'kepala') {
    $tglAbsen = $_GET['tgl'];
    $isDisabled = (strtotime(date('Y-m-d')) > strtotime($tglAbsen)) ? 'hidden' : '';
    echo "
       </tbody>
    </table>
    </div>
    </div>

        ";
  }
  //   <div class='box-footer'>
  //   <button type='submit' name='simpann' class='btn btn-info pull-right' >Simpan Absensi</button>
  // </div>
  echo "
    </form>
  </div>
  <script>
  (function(){
    document.addEventListener('input', function(e) {
      var el = e.target;
      if (!el || el.tagName !== 'INPUT' || el.type !== 'number') return;
      var nm = el.name || '';
      if (nm.indexOf('nilai_sikap[') === 0 || nm.indexOf('nilai_pengetahuan[') === 0 || nm.indexOf('nilai_keterampilan[') === 0 || nm.indexOf('keterampilan_aspek[') === 0) {
        if (el.value === '') return;
        var v = parseFloat(el.value);
        if (!isNaN(v)) {
          if (v > 100) el.value = 100;
          if (v < 0) el.value = 0;
        }
      }
    });
    function showSavingSwal() {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          title: 'Menyimpan Data...',
          text: 'Mohon tunggu sebentar, absensi & nilai sedang disimpan.',
          allowOutsideClick: false,
          allowEscapeKey: false,
          showConfirmButton: false,
          didOpen: function() {
            Swal.showLoading();
          }
        });
      }
    }
    var savingLock = false;
    document.addEventListener('click', function(e) {
      var t = e.target && e.target.closest ? e.target.closest('button[name=\"simpann\"], input[name=\"simpann\"]') : null;
      if (!t || savingLock) return;
      var form = t.form;
      if (!form || typeof Swal === 'undefined') return;
      e.preventDefault();
      savingLock = true;
      showSavingSwal();
      if (!form.querySelector('input[type=\"hidden\"][name=\"simpann\"]')) {
        var h = document.createElement('input');
        h.type = 'hidden';
        h.name = 'simpann';
        h.value = '1';
        form.appendChild(h);
      }
      setTimeout(function() {
        HTMLFormElement.prototype.submit.call(form);
      }, 100);
    });
  })();
  </script>";

  if (isset($_POST['simpann'])) {
    $jml_data = count($_POST['nisn']);
    // $jml_data = count($_POST['nilai_sikap']);
    $nisn = $_POST['nisn'];
    $a = $_POST['kehadiran'];
    $nilai_sikapInput = $_POST['nilai_sikap'];
    $nilai_keterampilanInput = $_POST['nilai_keterampilan'];
    $nilai_pengetahuanInput = $_POST['nilai_pengetahuan'];
    // $tgl = $_POST['tgla'] . '-' . $_POST['blna'] . '-' . $_POST['thna'];
    // $tgl = $_POST['thna'] . '-' . $_POST['blna'] . '-' . $_POST['tgla'];
    $tgl = $_GET['tgl'];
    $nip = $_SESSION['id'];
    $kodejdwl = $_POST['jdwl'];
    $kdhadir = 'Hadir';
    $jam_ke = $_GET['jam'];

    // Jika $_GET['tahun'] ada, gunakan itu; jika tidak, ambil tahun akademik terbaru dari DB
    if (isset($_GET['tahun']) && !empty($_GET['tahun'])) {
      $tahun_akademik = $_GET['tahun'];
    } else {
      $tahun_akademik = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"))['tahun_akademik'];
    }

    $guruInserted = false;

    var_dump('test', $tahun_akademik);
    exit;
    if ($j['id_parent_journal']) {
      $dataParentQuery = mysql_query("SELECT * FROM rb_journal_list WHERE id_journal='$j[id_parent_journal]'");
      // echo "SELECT * FROM rb_journal_list WHERE id_journal='$j[id_parent_journal]";
      $dataParent = mysql_fetch_array($dataParentQuery);
    }

    for ($i = 1; $i <= $jml_data; $i++) {
      $cek = mysql_query("SELECT * FROM rb_absensi_siswa WHERE kodejdwl='$kodejdwl' AND nisn='" . $nisn[$i] . "' AND tanggal='$tgl'");
      $total = mysql_num_rows($cek);
      $existing_abs_row = ($total >= 1) ? mysql_fetch_assoc($cek) : null;

      // Kunci nilai sesuai pilihan Jenis Penilaian pada Agenda Mengajar (server-side enforcement)
      $nilai_sikap_val = isset($nilai_sikapInput[$i]) ? trim((string)$nilai_sikapInput[$i]) : '';
      $nilai_pengetahuan_val = isset($nilai_pengetahuanInput[$i]) ? trim((string)$nilai_pengetahuanInput[$i]) : '';
      $nilai_keterampilan_val = isset($nilai_keterampilanInput[$i]) ? trim((string)$nilai_keterampilanInput[$i]) : '';
      if ($has_aspek_ket && isset($_POST['keterampilan_aspek'][$i]) && is_array($_POST['keterampilan_aspek'][$i]) && $id_journal_nka > 0) {
        $ak_sum = 0;
        $ak_cnt = 0;
        $nisn_ak_esc = mysql_real_escape_string(trim(str_replace(array("\r", "\n"), '', (string)$nisn[$i])));
        $tgl_ak_esc = mysql_real_escape_string($_GET['tgl']);
        $jdwl_ak_int = (int)$_GET['idjr'];
        foreach ($aspek_keterampilan_list as $ak_idx => $ak_lbl) {
          $raw_ak = isset($_POST['keterampilan_aspek'][$i][$ak_idx]) ? trim((string)$_POST['keterampilan_aspek'][$i][$ak_idx]) : '';
          $ak_lbl_esc = mysql_real_escape_string($ak_lbl);
          if ($raw_ak !== '' && is_numeric($raw_ak)) {
            $ak_num = (float)$raw_ak;
            if ($ak_num < 0) $ak_num = 0;
            if ($ak_num > 100) $ak_num = 100;
            $ak_sum += $ak_num;
            $ak_cnt++;
            mysql_query("INSERT INTO rb_nilai_keterampilan_aspek (id_journal, kodejdwl, tanggal, nisn, aspek_index, nama_aspek, nilai, updated_at)
                         VALUES ('$id_journal_nka', '$jdwl_ak_int', '$tgl_ak_esc', '$nisn_ak_esc', '$ak_idx', '$ak_lbl_esc', '$ak_num', NOW())
                         ON DUPLICATE KEY UPDATE nama_aspek='$ak_lbl_esc', nilai='$ak_num', updated_at=NOW()");
          }
        }
        if ($ak_cnt > 0) {
          $nilai_keterampilan_val = (string)round($ak_sum / $ak_cnt);
        }
      }

      if ($quiz_no_instrumen) {
    echo "<div class='col-md-12' style='margin-top:8px;'>
            <div class='alert alert-info' style='padding:8px 12px; margin-bottom:10px; font-size:13px;'>
              <i class='fa fa-info-circle'></i> Pertemuan ini tidak menggunakan Instrumen Penilaian / Quiz. Kolom <b>Nilai Pengetahuan</b> dan <b>Nilai Keterampilan</b> disembunyikan.
            </div>
          </div>";
  } elseif ($quiz_lock_keterampilan) {
        $nilai_keterampilan_val = ($existing_abs_row && isset($existing_abs_row['nilai_keterampilan'])) ? (string)$existing_abs_row['nilai_keterampilan'] : '';
        if ($sikap_set && $existing_abs_row) {
          $nilai_sikap_val = (string)$existing_abs_row['nilai_sikap'];
        }
      } elseif ($quiz_lock_pengetahuan) {
        $nilai_pengetahuan_val = ($existing_abs_row && isset($existing_abs_row['nilai_pengetahuan'])) ? (string)$existing_abs_row['nilai_pengetahuan'] : '';
        if ($sikap_set && $existing_abs_row) {
          $nilai_sikap_val = (string)$existing_abs_row['nilai_sikap'];
        }
      }

      $nilai_sikapInsert = ($nilai_sikap_val !== '' && is_numeric($nilai_sikap_val)) ? (float)$nilai_sikap_val : 0;
      $nilai_pengetahuanInsert = ($nilai_pengetahuan_val !== '' && is_numeric($nilai_pengetahuan_val)) ? (float)$nilai_pengetahuan_val : 0;
      $nilai_keterampilanInsert = ($nilai_keterampilan_val !== '' && is_numeric($nilai_keterampilan_val)) ? (float)$nilai_keterampilan_val : 0;

      if ($quiz_lock_keterampilan || $quiz_lock_pengetahuan) {
        // Rata-rata hanya dari komponen yang aktif/terisi agar nilai tidak terpotong nol oleh kolom yang dikunci
        $parts_q = array();
        if ($quiz_lock_keterampilan && $nilai_pengetahuan_val !== '' && is_numeric($nilai_pengetahuan_val)) $parts_q[] = $nilai_pengetahuanInsert;
        if ($quiz_lock_pengetahuan && $nilai_keterampilan_val !== '' && is_numeric($nilai_keterampilan_val)) $parts_q[] = $nilai_keterampilanInsert;
        if ($nilai_sikap_val !== '' && is_numeric($nilai_sikap_val) && $nilai_sikapInsert > 0) $parts_q[] = $nilai_sikapInsert;
        $total_nilai[$i] = (count($parts_q) > 0) ? (array_sum($parts_q) / count($parts_q)) : 0;
      } else {
        $total_nilai[$i] = ($nilai_sikapInsert + $nilai_pengetahuanInsert + $nilai_keterampilanInsert) / 3;
      }
      $nilaiJadi = round($total_nilai[$i]);

      // ini adalah rata rata


      if ($total >= 1) {
        // Update data jika sudah ada di tabel
        $updateAbsensiSiswa = mysql_query(
          "UPDATE rb_absensi_siswa 
            SET kode_kehadiran='" . mysql_real_escape_string($a[$i]) . "', 
                nilai_sikap='" . mysql_real_escape_string($nilai_sikap_val) . "',
                nilai_pengetahuan='" . mysql_real_escape_string($nilai_pengetahuan_val) . "',
                nilai_keterampilan='" . mysql_real_escape_string($nilai_keterampilan_val) . "', 
                total='" . mysql_real_escape_string(round($total_nilai[$i])) . "',
                id_tahun_akademik='" . mysql_real_escape_string($tahun_akademik) . "' 
              WHERE nisn='" . $nisn[$i] . "' 
              AND kodejdwl='" . $kodejdwl . "'
              AND tanggal='" . $tgl . "'"
        );

        if ($j['id_parent_journal']) {
          // Cari data dari rb_absensi_siswa
          $querySelect = "SELECT * FROM rb_absensi_siswa 
                          WHERE nisn='" . mysql_real_escape_string($nisn[$i]) . "' 
                          AND kodejdwl='" . mysql_real_escape_string($kodejdwl) . "' 
                          AND tanggal='" . mysql_real_escape_string($dataParent['tanggal']) . "'";
          $result = mysql_query($querySelect);
          $dataParent = mysql_fetch_assoc($result);

          if ($dataParent) {
            // Membuat query awal
            $updateQuery = "UPDATE rb_absensi_siswa SET ";
            $queryParts = "";

            // Ambil nilai dari parent terlebih dahulu
            $nilai_sikap_parent = isset($dataParent['nilai_sikap']) ? $dataParent['nilai_sikap'] : 0;
            $nilai_pengetahuan_parent = isset($dataParent['nilai_pengetahuan']) ? $dataParent['nilai_pengetahuan'] : 0;
            $nilai_keterampilan_parent = isset($dataParent['nilai_keterampilan']) ? $dataParent['nilai_keterampilan'] : 0;

            // Tambahkan nilai dari input dengan nilai parent
            if (isset($nilai_sikapInsert) && $nilai_sikapInsert !== null && $nilai_sikapInsert !== 0 && $nilai_sikapInsert !== "") {
              $nilai_sikap = $nilai_sikap_parent + $nilai_sikapInsert; // Penjumlahan
              $queryParts .= "nilai_sikap='" . mysql_real_escape_string($nilai_sikap) . "', ";
            } else {
              $nilai_sikap = $nilai_sikap_parent;
            }

            if (isset($nilai_pengetahuanInsert) && $nilai_pengetahuanInsert !== null && $nilai_pengetahuanInsert !== 0 && $nilai_pengetahuanInsert !== "") {
              $nilai_pengetahuan = $nilai_pengetahuan_parent + $nilai_pengetahuanInsert; // Penjumlahan
              $queryParts .= "nilai_pengetahuan='" . mysql_real_escape_string($nilai_pengetahuan) . "', ";
            } else {
              $nilai_pengetahuan = $nilai_pengetahuan_parent;
            }

            if (isset($nilai_keterampilanInsert) && $nilai_keterampilanInsert !== null && $nilai_keterampilanInsert !== 0 && $nilai_keterampilanInsert !== "") {
              $nilai_keterampilan = $nilai_keterampilan_parent + $nilai_keterampilanInsert; // Penjumlahan
              $queryParts .= "nilai_keterampilan='" . mysql_real_escape_string($nilai_keterampilan) . "', ";
            } else {
              $nilai_keterampilan = $nilai_keterampilan_parent;
            }

            // Hitung total berdasarkan nilai yang tersedia
            $total = round(($nilai_sikap + $nilai_pengetahuan + $nilai_keterampilan) / 3);
            $queryParts .= "total='" . mysql_real_escape_string($total) . "', ";

            // Menghapus koma terakhir
            $queryParts = rtrim($queryParts, ', ');

            // Jika ada bagian query yang ditambahkan, jalankan query
            if (!empty($queryParts)) {
              $updateQuery .= $queryParts . " 
                                  WHERE nisn='" . mysql_real_escape_string($nisn[$i]) . "' 
                                  AND kodejdwl='" . mysql_real_escape_string($kodejdwl) . "' 
                                  AND tanggal='" . mysql_real_escape_string($dataParent['tanggal']) . "'";

              // Jalankan query
              $updateAbsensiSiswaParent = mysql_query($updateQuery);

              // Cek keberhasilan query
              if ($updateAbsensiSiswaParent) {
                echo "Update berhasil.";
              } else {
                echo "Update gagal: " . mysql_error();
              }
            } else {
              echo "Tidak ada data yang perlu diupdate.";
            }
          } else {
            echo "Data parent tidak ditemukan.";
          }
        }





        if ($updateAbsensiSiswa && !$guruInserted) {
          $insertAbsensiGuru = mysql_query("INSERT INTO rb_absensi_guru VALUES(NULL, '$kodejdwl', '$nip', '$kdhadir','$jam_ke', '$tgl', NOW())");
          $guruInserted = true;
          $updatePemberitahuan = mysql_query("UPDATE rb_pemberitahuan_guru SET is_read = 1 WHERE id_journal = '$_GET[id_journal]'");

          // === AUTO INSERT POIN KINERJA PEMBELAJARAN ===
          $poinPembelajaran = mysql_fetch_array(mysql_query("SELECT * FROM rb_master_poin_kinerja WHERE tipe_input='Sistem' AND nama_kegiatan LIKE '%Pembelajaran%' LIMIT 1"));
          if ($poinPembelajaran) {
            $taAktif = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik WHERE aktif='Ya' OR aktif='Y' LIMIT 1"));
            if (!$taAktif) { $taAktif = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1")); }
            $idTA = $taAktif['id_tahun_akademik'];
            $id_journal_val = isset($_GET['id_journal']) ? mysql_real_escape_string($_GET['id_journal']) : '';
            if (!empty($id_journal_val)) {
              $cekPoin = mysql_num_rows(mysql_query("SELECT id FROM rb_guru_poin_kinerja WHERE nip='$nip' AND id_poin='$poinPembelajaran[id_poin]' AND id_journal='$id_journal_val'"));
            } else {
              $cekPoin = mysql_num_rows(mysql_query("SELECT id FROM rb_guru_poin_kinerja WHERE nip='$nip' AND id_poin='$poinPembelajaran[id_poin]' AND DATE(created_at)='$tgl'"));
            }
            if ($cekPoin == 0) {
              $nilai_poin_insert = $poinPembelajaran['poin'];
              if ($tgl < date('Y-m-d') || ($tgl == date('Y-m-d') && (int)date('H') >= JAM_BATAS_PENALTI)) {
                  $nilai_poin_insert = -abs($nilai_poin_insert);
              }
              mysql_query("INSERT INTO rb_guru_poin_kinerja (nip, id_poin, nilai_poin, id_tahun_akademik, id_journal, status_approval, created_at) VALUES ('$nip','$poinPembelajaran[id_poin]','$nilai_poin_insert','$idTA', '$id_journal_val', 'Approved', NOW())");
            }
          }
          // === END AUTO INSERT POIN ===
        }
      } else {
        // Insert data jika belum ada di tabel

        if ($j['id_parent_journal']) {
          // Cari data dari rb_absensi_siswa
          $querySelect = "SELECT * FROM rb_absensi_siswa 
                            WHERE nisn='" . mysql_real_escape_string($nisn[$i]) . "' 
                            AND kodejdwl='" . mysql_real_escape_string($kodejdwl) . "' 
                            AND tanggal='" . mysql_real_escape_string($dataParent['tanggal']) . "'";
          $result = mysql_query($querySelect);
          $dataParent = mysql_fetch_assoc($result);

          if ($dataParent) {
            // Membuat query awal
            $updateQuery = "UPDATE rb_absensi_siswa SET ";
            $queryParts = "";

            // Ambil nilai dari parent terlebih dahulu
            $nilai_sikap_parent = isset($dataParent['nilai_sikap']) ? $dataParent['nilai_sikap'] : 0;
            $nilai_pengetahuan_parent = isset($dataParent['nilai_pengetahuan']) ? $dataParent['nilai_pengetahuan'] : 0;
            $nilai_keterampilan_parent = isset($dataParent['nilai_keterampilan']) ? $dataParent['nilai_keterampilan'] : 0;

            // Tambahkan nilai dari input dengan nilai parent
            if (isset($nilai_sikapInsert) && $nilai_sikapInsert !== null && $nilai_sikapInsert !== 0 && $nilai_sikapInsert !== "") {
              $nilai_sikap = $nilai_sikap_parent + $nilai_sikapInsert; // Penjumlahan
              $queryParts .= "nilai_sikap='" . mysql_real_escape_string($nilai_sikap) . "', ";
            } else {
              $nilai_sikap = $nilai_sikap_parent;
            }

            if (isset($nilai_pengetahuanInsert) && $nilai_pengetahuanInsert !== null && $nilai_pengetahuanInsert !== 0 && $nilai_pengetahuanInsert !== "") {
              $nilai_pengetahuan = $nilai_pengetahuan_parent + $nilai_pengetahuanInsert; // Penjumlahan
              $queryParts .= "nilai_pengetahuan='" . mysql_real_escape_string($nilai_pengetahuan) . "', ";
            } else {
              $nilai_pengetahuan = $nilai_pengetahuan_parent;
            }

            if (isset($nilai_keterampilanInsert) && $nilai_keterampilanInsert !== null && $nilai_keterampilanInsert !== 0 && $nilai_keterampilanInsert !== "") {
              $nilai_keterampilan = $nilai_keterampilan_parent + $nilai_keterampilanInsert; // Penjumlahan
              $queryParts .= "nilai_keterampilan='" . mysql_real_escape_string($nilai_keterampilan) . "', ";
            } else {
              $nilai_keterampilan = $nilai_keterampilan_parent;
            }

            // Hitung total berdasarkan nilai yang tersedia
            $total = round(($nilai_sikap + $nilai_pengetahuan + $nilai_keterampilan) / 3);
            $queryParts .= "total='" . mysql_real_escape_string($total) . "', ";

            // Menghapus koma terakhir
            $queryParts = rtrim($queryParts, ', ');

            // Jika ada bagian query yang ditambahkan, jalankan query
            if (!empty($queryParts)) {
              $updateQuery .= $queryParts . " 
                                    WHERE nisn='" . mysql_real_escape_string($nisn[$i]) . "' 
                                    AND kodejdwl='" . mysql_real_escape_string($kodejdwl) . "' 
                                    AND tanggal='" . mysql_real_escape_string($dataParent['tanggal']) . "'";

              // Jalankan query
              $updateAbsensiSiswaParent = mysql_query($updateQuery);

              // Cek keberhasilan query
              if ($updateAbsensiSiswaParent) {
                echo "Update berhasil.";
              } else {
                echo "Update gagal: " . mysql_error();
              }
            } else {
              echo "Tidak ada data yang perlu diupdate.";
            }
          } else {
            echo "Data parent tidak ditemukan.";
          }
        }


        $insertAbsensiSiswa = mysql_query("
        INSERT INTO rb_absensi_siswa 
            VALUES (
                NULL, 
                '$kodejdwl', 
                '$nisn[$i]', 
                '$a[$i]', 
                '$nilai_sikapInsert', 
                '$nilai_pengetahuanInsert', 
                '$nilai_keterampilanInsert', 
                '$nilaiJadi', 
                '$tgl', 
                '$tahun_akademik ', 
                '$tgl " . date('H:i:s') . "'
            )
    ") or die("MySQL Error: " . mysql_error());

        //   echo " INSERT INTO rb_absensi_siswa 
        //   VALUES (
        //     NULL, 
        //     '$kodejdwl', 
        //     '$nisn[$i]', 
        //     '$a[$i]', 
        //     '$nilai_sikapInsert', 
        //     '$nilai_pengetahuanInsert', 
        //     '$nilai_keterampilanInsert', 
        //     '$nilaiJadi', 
        //     '$tgl', 
        //     '$tahun_akademik ', 
        //     '$tgl " . date('H:i:s') . "'
        // )";
        // exit;


        // echo "<pre>";
        // print_r($insertAbsensiSiswa);
        // echo "</pre>";
        // exit;

        if ($insertAbsensiSiswa && !$guruInserted) {
          $insertAbsensiGuru = mysql_query("INSERT INTO rb_absensi_guru VALUES(NULL, '$kodejdwl', '$nip', '$kdhadir','$jam_ke', '$tgl', NOW())");
          $guruInserted = true;
          $updatePemberitahuan = mysql_query("UPDATE rb_pemberitahuan_guru SET is_read = 1 WHERE id_journal = '$_GET[id_journal]'");

          // === AUTO INSERT POIN KINERJA PEMBELAJARAN ===
          $poinPembelajaran = mysql_fetch_array(mysql_query("SELECT * FROM rb_master_poin_kinerja WHERE tipe_input='Sistem' AND nama_kegiatan LIKE '%Pembelajaran%' LIMIT 1"));
          if ($poinPembelajaran) {
            $taAktif = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik WHERE aktif='Ya' OR aktif='Y' LIMIT 1"));
            if (!$taAktif) { $taAktif = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1")); }
            $idTA = $taAktif['id_tahun_akademik'];
            $id_journal_val = isset($_GET['id_journal']) ? mysql_real_escape_string($_GET['id_journal']) : '';
            
            // Validasi: Poin HANYA diberikan jika agenda (id_journal) terdaftar di rb_journal_list
            $cekAgendaValid = false;
            if (!empty($id_journal_val)) {
              $qCekAgenda = mysql_query("SELECT id_journal FROM rb_journal_list WHERE id_journal='$id_journal_val' LIMIT 1");
              if ($qCekAgenda && mysql_num_rows($qCekAgenda) > 0) {
                $cekAgendaValid = true;
              }
            }

            if ($cekAgendaValid) {
              $cekPoin = mysql_num_rows(mysql_query("SELECT id FROM rb_guru_poin_kinerja WHERE nip='$nip' AND id_poin='$poinPembelajaran[id_poin]' AND id_journal='$id_journal_val'"));
              if ($cekPoin == 0) {
                $nilai_poin_insert = $poinPembelajaran['poin'];
                if ($tgl < date('Y-m-d') || ($tgl == date('Y-m-d') && (int)date('H') >= JAM_BATAS_PENALTI)) {
                    $nilai_poin_insert = -abs($nilai_poin_insert);
                }
                mysql_query("INSERT INTO rb_guru_poin_kinerja (nip, id_poin, nilai_poin, id_tahun_akademik, id_journal, status_approval, created_at) VALUES ('$nip','$poinPembelajaran[id_poin]','$nilai_poin_insert','$idTA', '$id_journal_val', 'Approved', NOW())");
              }
            }
          }
          // === END AUTO INSERT POIN ===
        }
      }

      // Proses pengiriman SMS jika ada ketidakhadiran
      if ($a[$i] != 'H') {
        $cs = mysql_fetch_array(mysql_query("SELECT * FROM rb_siswa a JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas WHERE a.nisn='" . $nisn[$i] . "'"));
        $statush = ($a[$i] == 'A') ? 'Alpa' : (($a[$i] == 'S') ? 'Sakit' : 'Izin');
        $isi_pesan = "Diberitahukan kepada Yth Bpk/Ibk, Bahwa anak anda $cs[nama], $cs[nama_kelas] absensi Hari ini Tanggal $tgl : $statush";

        if ($cs['no_telpon_ayah'] != '') {
          mysql_query("INSERT INTO rb_sms VALUES(NULL, '$cs[no_telpon_ayah]', '$isi_pesan')");
        } elseif ($cs['no_telpon_ibu'] != '') {
          mysql_query("INSERT INTO rb_sms VALUES(NULL, '$cs[no_telpon_ibu]', '$isi_pesan')");
        }
      }
    }

    // Redirect setelah semua proses selesai
    // $kelas = $_POST['kelas'];
    // $kd = $_POST['kelas'];
    $redir_srl_url = "index.php?view=rekapsrl&id=" . $_POST['kelas'] . "&kd=" . $_POST['pelajaran'] . "&idjr=" . $_POST['jdwl'] . "&tgl=" . $_GET['tgl'] . "&jam=" . $_GET['jam'] . "&tahun=" . $tahun_akademik . "&id_journal=" . $_GET['id_journal'] . "&absen=true";
    echo "<script>
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'success',
          title: 'Berhasil!',
          text: 'Data absensi & nilai berhasil disimpan.',
          confirmButtonColor: '#00a65a',
          confirmButtonText: 'OK',
          timer: 1800,
          timerProgressBar: true
        }).then(function() {
          document.location = " . json_encode($redir_srl_url) . ";
        });
      } else {
        document.location = " . json_encode($redir_srl_url) . ";
      }
    </script>";
    // echo "<script>document.location='index.php?view=absensiswa&act=tampilabsen&id=" . $_POST['kelas'] . "&kd=" . $_POST['pelajaran'] . "&idjr=" . $_POST['jdwl'] . "&tgl=" . $_GET['tgl'] . "&jam=" . $_GET['jam'] . "';</script>";
  }
} elseif ($_GET['act'] == 'detailabsenguru') { ?>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">
          <?php if (isset($_GET['tahun'])) {
            echo "Absensi Siswa";
          } else {
            echo "Absensi Siswa Pada " . date('Y');
          } ?>
        </h3>
        <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
          <input type="hidden" name='view' value='absensiswa'>
          <input type="hidden" name='act' value='detailabsenguru'>
          <select name='tahun' style='padding:4px'>
            <?php
            echo "<option value=''>- Pilih Tahun Akademik -</option>";
            $tahun = mysql_query("SELECT * FROM rb_tahun_akademik");
            while ($k = mysql_fetch_array($tahun)) {
              if ($_GET['tahun'] == $k['id_tahun_akademik']) {
                echo "<option value='$k[id_tahun_akademik]' selected>$k[nama_tahun]</option>";
              } else {
                echo "<option value='$k[id_tahun_akademik]'>$k[nama_tahun]</option>";
              }
            }
            ?>
          </select>
          <input type="submit" style='margin-top:-4px' class='btn btn-success btn-sm' value='Lihat'>
        </form>
      </div><!-- /.box-header -->

      <div class="box-body">
        <!-- Tambahkan wrapper table-responsive -->
        <div class="table-responsive">
          <table id="example1" class="table table-bordered table-striped">
            <thead>
              <tr>
                <th style='width:20px'>No</th>
                <th>Jadwal Pelajaran</th>
                <th>Kelas</th>
                <th>Guru</th>
                <th>Hari</th>
                <th>Mulai</th>
                <th>Selesai</th>
                <th>Ruangan</th>
                <th>Semester</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php
              if (isset($_GET['tahun'])) {
                $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, c.nama_guru, d.nama_ruangan FROM rb_jadwal_pelajaran a 
                  JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                  JOIN rb_guru c ON a.nip=c.nip 
                  JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                  JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas $a
                  where a.nip='$_SESSION[id]' AND a.id_tahun_akademik='$_GET[tahun]' ORDER BY a.hari DESC");
              } else {
                $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, c.nama_guru, d.nama_ruangan FROM rb_jadwal_pelajaran a 
                  JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                  JOIN rb_guru c ON a.nip=c.nip
                  JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                  JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                  where a.nip='$_SESSION[id]' AND a.id_tahun_akademik LIKE '" . date('Y') . "%' ORDER BY a.hari DESC");
              }
              $sikap_sudah_per_cp = array();
  $kd_jdwl_cp = isset($_GET['idjr']) ? (int)$_GET['idjr'] : 0;
  $id_kd_cur_cp = (!empty($j['id_kerangka_detail'])) ? (int)$j['id_kerangka_detail'] : 0;
  if ($kd_jdwl_cp > 0 && $id_kd_cur_cp > 0) {
    $tgl_cur_cp_esc = isset($_GET['tgl']) ? mysql_real_escape_string($_GET['tgl']) : '';
    $q_sk_cp = mysql_query("SELECT TRIM(a.nisn) AS nisn_k, a.nilai_sikap
                            FROM rb_absensi_siswa a
                            JOIN rb_journal_list jl ON a.kodejdwl = jl.kodejdwl AND a.tanggal = jl.tanggal
                            WHERE jl.kodejdwl = '$kd_jdwl_cp'
                              AND jl.id_kerangka_detail = '$id_kd_cur_cp'
                              AND a.tanggal != '$tgl_cur_cp_esc'
                              AND a.nilai_sikap IS NOT NULL
                              AND a.nilai_sikap != ''
                              AND a.nilai_sikap != 0
                            ORDER BY a.tanggal DESC, a.id_absensi_siswa DESC");
    if ($q_sk_cp) {
      while ($rsk = mysql_fetch_assoc($q_sk_cp)) {
        $nk = trim(str_replace(array("\r", "\n"), '', (string)$rsk['nisn_k']));
        if ($nk !== '' && !isset($sikap_sudah_per_cp[$nk])) {
          $sikap_sudah_per_cp[$nk] = $rsk['nilai_sikap'];
        }
      }
    }
  }

  $aspek_keterampilan_list = array();
  if ($quiz_lock_pengetahuan && !empty($j['aspek_keterampilan'])) {
    $ak_dec = json_decode($j['aspek_keterampilan'], true);
    if (is_array($ak_dec)) {
      foreach ($ak_dec as $ak_v) {
        $ak_t = trim((string)$ak_v);
        if ($ak_t !== '') $aspek_keterampilan_list[] = $ak_t;
      }
    }
  }
  $has_aspek_ket = (count($aspek_keterampilan_list) > 0);
  $nka_saved_map = array();
  $id_journal_nka = isset($j['id_journal']) ? (int)$j['id_journal'] : 0;
  if ($has_aspek_ket && $id_journal_nka > 0) {
    $q_nka = mysql_query("SELECT TRIM(nisn) AS nisn_k, aspek_index, nilai FROM rb_nilai_keterampilan_aspek WHERE id_journal='$id_journal_nka'");
    if ($q_nka) {
      while ($rnka = mysql_fetch_assoc($q_nka)) {
        $nk_n = trim(str_replace(array("\r", "\n"), '', (string)$rnka['nisn_k']));
        $nka_saved_map[$nk_n][(int)$rnka['aspek_index']] = $rnka['nilai'];
      }
    }
  }
  $aspek_ket_th = '';
  if ($has_aspek_ket) {
    foreach ($aspek_keterampilan_list as $ak_lbl) {
      $aspek_ket_th .= "<th style='min-width:95px; text-align:center;'>" . htmlspecialchars($ak_lbl) . "</th>";
    }
  }

  $no = 1;
              while ($r = mysql_fetch_array($tampil)) {
                echo "<tr><td>$no</td>
                  <td>$r[namamatapelajaran]</td>
                  <td>$r[nama_kelas]</td>
                  <td>$r[nama_guru]</td>
                  <td>$r[hari]</td>
                  <td>$r[jam_mulai]</td>
                  <td>$r[jam_selesai]</td>
                  <td>$r[nama_ruangan]</td>
                  <td>$r[id_tahun_akademik]</td>
                  <td><a class='btn btn-success btn-xs' title='Tampil List Absensi' href='index.php?view=absensiswa&act=tampilabsen&id=$r[kode_kelas]&kd=$r[kode_pelajaran]'>
                  <span class='glyphicon glyphicon-th'></span> Tampilk Absensi</a></td>
                </tr>";
                $no++;
              }
              ?>
            </tbody>
          </table>
        </div><!-- /.table-responsive -->
      </div><!-- /.box-body -->
    </div>
  </div>

<?php
} elseif ($_GET['act'] == 'detailabsensiswa') {
  echo "<div class='col-xs-12'>  
              <div class='box'>
                <div class='box-header'>
                  <h3 class='box-title'>Data Absensi Siswa untuk Mata Pelajaran yang di Ampu</h3>
                </div>
                <div class='box-body'>
                <b class='semester'>SEMESTER 1</b>
                <table class='table table-bordered table-striped'>
                      <tr>
                        <th style='width:40px'>No</th>
                        <th>Kode Pelajaran</th>
                        <th>Nama Pelajaran</th>
                        <th>Kelas</th>
                        <th>Hari</th>
                        <th>Jam Mulai</th>
                        <th>Jam Selesai</th>
                        <th>Action</th>
                      </tr>";
  $tampil = mysql_query("SELECT * FROM rb_jadwal_pelajaran a 
                                            JOIN rb_mata_pelajaran b ON a.kodepelajaran=b.kodepelajaran
                                              JOIN rb_guru c ON a.nip=c.nip 
                                                JOIN rb_kelas d ON a.kodekelas=d.kodekelas where a.kodekelas='$iden[kodekelas]' AND a.semester='1' ORDER BY a.hari DESC");
  $sikap_sudah_per_cp = array();
  $kd_jdwl_cp = isset($_GET['idjr']) ? (int)$_GET['idjr'] : 0;
  $id_kd_cur_cp = (!empty($j['id_kerangka_detail'])) ? (int)$j['id_kerangka_detail'] : 0;
  if ($kd_jdwl_cp > 0 && $id_kd_cur_cp > 0) {
    $tgl_cur_cp_esc = isset($_GET['tgl']) ? mysql_real_escape_string($_GET['tgl']) : '';
    $q_sk_cp = mysql_query("SELECT TRIM(a.nisn) AS nisn_k, a.nilai_sikap
                            FROM rb_absensi_siswa a
                            JOIN rb_journal_list jl ON a.kodejdwl = jl.kodejdwl AND a.tanggal = jl.tanggal
                            WHERE jl.kodejdwl = '$kd_jdwl_cp'
                              AND jl.id_kerangka_detail = '$id_kd_cur_cp'
                              AND a.tanggal != '$tgl_cur_cp_esc'
                              AND a.nilai_sikap IS NOT NULL
                              AND a.nilai_sikap != ''
                              AND a.nilai_sikap != 0
                            ORDER BY a.tanggal DESC, a.id_absensi_siswa DESC");
    if ($q_sk_cp) {
      while ($rsk = mysql_fetch_assoc($q_sk_cp)) {
        $nk = trim(str_replace(array("\r", "\n"), '', (string)$rsk['nisn_k']));
        if ($nk !== '' && !isset($sikap_sudah_per_cp[$nk])) {
          $sikap_sudah_per_cp[$nk] = $rsk['nilai_sikap'];
        }
      }
    }
  }

  $aspek_keterampilan_list = array();
  if ($quiz_lock_pengetahuan && !empty($j['aspek_keterampilan'])) {
    $ak_dec = json_decode($j['aspek_keterampilan'], true);
    if (is_array($ak_dec)) {
      foreach ($ak_dec as $ak_v) {
        $ak_t = trim((string)$ak_v);
        if ($ak_t !== '') $aspek_keterampilan_list[] = $ak_t;
      }
    }
  }
  $has_aspek_ket = (count($aspek_keterampilan_list) > 0);
  $nka_saved_map = array();
  $id_journal_nka = isset($j['id_journal']) ? (int)$j['id_journal'] : 0;
  if ($has_aspek_ket && $id_journal_nka > 0) {
    $q_nka = mysql_query("SELECT TRIM(nisn) AS nisn_k, aspek_index, nilai FROM rb_nilai_keterampilan_aspek WHERE id_journal='$id_journal_nka'");
    if ($q_nka) {
      while ($rnka = mysql_fetch_assoc($q_nka)) {
        $nk_n = trim(str_replace(array("\r", "\n"), '', (string)$rnka['nisn_k']));
        $nka_saved_map[$nk_n][(int)$rnka['aspek_index']] = $rnka['nilai'];
      }
    }
  }
  $aspek_ket_th = '';
  if ($has_aspek_ket) {
    foreach ($aspek_keterampilan_list as $ak_lbl) {
      $aspek_ket_th .= "<th style='min-width:95px; text-align:center;'>" . htmlspecialchars($ak_lbl) . "</th>";
    }
  }

  $no = 1;
  while ($r = mysql_fetch_array($tampil)) {
    echo "<tr><td>$no</td>
                              <td>$r[kodepelajaran]</td>
                              <td>$r[namamatapelajaran]</td>
                              <td>$r[kelas]</td>
                              <td>$r[hari]</td>
                              <td>$r[jam_mulai] WIB</td>
                              <td>$r[jam_selesai] WIB</td>
                              <td style='width:70px !important'><center>
                                <a class='btn btn-success btn-xs' title='Tampil List Absensi' href='index.php?view=absensiswa&act=tampilabsen&id=$r[kodekelas]&kd=$r[kodepelajaran]'><span class='glyphicon glyphicon-th'></span> Tampilkan Absensi</a>
                              </center></td>";
    echo "</tr>";
    $no++;
  }

  echo "</table><br>
                  
                  <b class='semester'>SEMESTER 2</b>
                  <table class='table table-bordered table-striped'>
                      <tr>
                        <th style='width:40px'>No</th>
                        <th>Kode Pelajaran</th>
                        <th>Nama Pelajaran</th>
                        <th>Kelas</th>
                        <th>Hari</th>
                        <th>Jam Mulai</th>
                        <th>Jam Selesai</th>
                        <th>Action</th>
                      </tr>";
  $tampil = mysql_query("SELECT * FROM rb_jadwal_pelajaran a 
                                            JOIN rb_mata_pelajaran b ON a.kodepelajaran=b.kodepelajaran
                                              JOIN rb_guru c ON a.nip=c.nip 
                                                JOIN rb_kelas d ON a.kodekelas=d.kodekelas where a.kodekelas='$iden[kodekelas]' AND a.semester='2' ORDER BY a.hari DESC");
  $sikap_sudah_per_cp = array();
  $kd_jdwl_cp = isset($_GET['idjr']) ? (int)$_GET['idjr'] : 0;
  $id_kd_cur_cp = (!empty($j['id_kerangka_detail'])) ? (int)$j['id_kerangka_detail'] : 0;
  if ($kd_jdwl_cp > 0 && $id_kd_cur_cp > 0) {
    $tgl_cur_cp_esc = isset($_GET['tgl']) ? mysql_real_escape_string($_GET['tgl']) : '';
    $q_sk_cp = mysql_query("SELECT TRIM(a.nisn) AS nisn_k, a.nilai_sikap
                            FROM rb_absensi_siswa a
                            JOIN rb_journal_list jl ON a.kodejdwl = jl.kodejdwl AND a.tanggal = jl.tanggal
                            WHERE jl.kodejdwl = '$kd_jdwl_cp'
                              AND jl.id_kerangka_detail = '$id_kd_cur_cp'
                              AND a.tanggal != '$tgl_cur_cp_esc'
                              AND a.nilai_sikap IS NOT NULL
                              AND a.nilai_sikap != ''
                              AND a.nilai_sikap != 0
                            ORDER BY a.tanggal DESC, a.id_absensi_siswa DESC");
    if ($q_sk_cp) {
      while ($rsk = mysql_fetch_assoc($q_sk_cp)) {
        $nk = trim(str_replace(array("\r", "\n"), '', (string)$rsk['nisn_k']));
        if ($nk !== '' && !isset($sikap_sudah_per_cp[$nk])) {
          $sikap_sudah_per_cp[$nk] = $rsk['nilai_sikap'];
        }
      }
    }
  }

  $aspek_keterampilan_list = array();
  if ($quiz_lock_pengetahuan && !empty($j['aspek_keterampilan'])) {
    $ak_dec = json_decode($j['aspek_keterampilan'], true);
    if (is_array($ak_dec)) {
      foreach ($ak_dec as $ak_v) {
        $ak_t = trim((string)$ak_v);
        if ($ak_t !== '') $aspek_keterampilan_list[] = $ak_t;
      }
    }
  }
  $has_aspek_ket = (count($aspek_keterampilan_list) > 0);
  $nka_saved_map = array();
  $id_journal_nka = isset($j['id_journal']) ? (int)$j['id_journal'] : 0;
  if ($has_aspek_ket && $id_journal_nka > 0) {
    $q_nka = mysql_query("SELECT TRIM(nisn) AS nisn_k, aspek_index, nilai FROM rb_nilai_keterampilan_aspek WHERE id_journal='$id_journal_nka'");
    if ($q_nka) {
      while ($rnka = mysql_fetch_assoc($q_nka)) {
        $nk_n = trim(str_replace(array("\r", "\n"), '', (string)$rnka['nisn_k']));
        $nka_saved_map[$nk_n][(int)$rnka['aspek_index']] = $rnka['nilai'];
      }
    }
  }
  $aspek_ket_th = '';
  if ($has_aspek_ket) {
    foreach ($aspek_keterampilan_list as $ak_lbl) {
      $aspek_ket_th .= "<th style='min-width:95px; text-align:center;'>" . htmlspecialchars($ak_lbl) . "</th>";
    }
  }

  $no = 1;
  while ($r = mysql_fetch_array($tampil)) {

    echo "<tr><td>$no</td>
                              <td>$r[kodepelajaran]</td>
                              <td>$r[namamatapelajaran]</td>
                              <td>$r[kelas]</td>
                              <td>$r[hari]</td>
                              <td>$r[jam_mulai] WIB</td>
                              <td>$r[jam_selesai] WIB</td>
                              <td style='width:70px !important'><center>
                                <a class='btn btn-success btn-xs' title='Tampil List Absensi' href='index.php?view=absensiswa&act=tampilabsen&id=$r[kodekelas]&kd=$r[kodepelajaran]'><span class='glyphicon glyphicon-th'></span> Tampilkan Absensi</a>
                              </center></td>";
    echo "</tr>";
    $no++;
  }

  echo "</table>
                    </div>
                  </div>";
}


?>
<?php
// if (isset($_GET['id_pemberitahuan'])) {
//   $id_pemberitahuan = $_GET['id_pemberitahuan'];
//   // Menjalankan query update
//   $update = mysql_query("UPDATE rb_pemberitahuan_guru SET is_read = 1 WHERE id_pemberitahuan_guru = '$id_pemberitahuan'");
// } else {
//   echo "";
// }
?>

<style>
  .table-responsive {
    overflow-x: auto;
    /* Hanya aktifkan scroll horizontal jika diperlukan */
  }

  @media (min-width: 768px) {
    .table-responsive {
      overflow-x: visible;
      /* Nonaktifkan scroll horizontal di desktop */
    }
  }
</style>