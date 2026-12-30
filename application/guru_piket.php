<?php if ($_GET['act'] == '') { ?>
<div class="col-xs-12">
    <div class="box">
        <div class="box-header">
            <!-- <a class='btn btn-primary pull-right' href='index.php?view=absensiguru&act=tambah'
      title='Tambah Jadwal'>Tambah Jadwal</a> -->

            <?php
            // Ambil tahun akademik yang terbaru
            $tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
            $tahun_terbaru = mysql_fetch_array($tahun); // Ambil tahun terbaru
            mysql_data_seek($tahun, 0); // Kembali ke awal data query untuk loop
            
            // Jika pengguna belum memilih tahun, gunakan tahun terbaru
            $tahun_dipilih = isset($_GET['tahun']) ? $_GET['tahun'] : $tahun_terbaru['id_tahun_akademik'];

            // Ambil nama tahun akademik yang dipilih
            $nama_tahun_dipilih = '';
            while ($k = mysql_fetch_array($tahun)) {
                if ($tahun_dipilih == $k['id_tahun_akademik']) {
                    $nama_tahun_dipilih = $k['nama_tahun'];
                }
            }
            mysql_data_seek($tahun, 0); // Kembali ke awal untuk loop dropdown
            
            // Mendapatkan bulan dan tanggal yang dipilih atau default ke bulan dan tanggal hari ini
            $bulan_dipilih = isset($_GET['bulan']) ? $_GET['bulan'] : date('n');  // Default ke bulan sekarang
            $tanggal_dipilih = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('j');  // Default ke tanggal hari ini
            
            ?>

            <!-- Menampilkan form dan h3 -->
            <h3 class="box-title">
                Guru Yang berhalangan hadir
            </h3>

            <form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
                <!-- Tambahkan hidden input untuk menyimpan parameter view -->
                <input type="hidden" name="view" value="absensiguru">

                <!-- Dropdown untuk memilih Tahun Akademik -->
                <select name='tahun' style='padding:4px' onchange='this.form.submit()'>
                    <option value=''>- Pilih Tahun Akademik -</option>
                    <?php
                    while ($k = mysql_fetch_array($tahun)) {
                        $selected = ($tahun_dipilih == $k['id_tahun_akademik']) ? 'selected' : '';
                        echo "<option value='{$k['id_tahun_akademik']}' $selected>{$k['nama_tahun']}</option>";
                    }
                    ?>
                </select>

                <!-- Dropdown untuk memilih Bulan -->
                <select name='bulan' style='padding:4px' onchange='this.form.submit()'>
                    <option value=''>- Pilih Bulan -</option>
                    <option value='1' <?php echo ($bulan_dipilih == 1) ? 'selected' : ''; ?>>Januari</option>
                    <option value='2' <?php echo ($bulan_dipilih == 2) ? 'selected' : ''; ?>>Februari</option>
                    <option value='3' <?php echo ($bulan_dipilih == 3) ? 'selected' : ''; ?>>Maret</option>
                    <option value='4' <?php echo ($bulan_dipilih == 4) ? 'selected' : ''; ?>>April</option>
                    <option value='5' <?php echo ($bulan_dipilih == 5) ? 'selected' : ''; ?>>Mei</option>
                    <option value='6' <?php echo ($bulan_dipilih == 6) ? 'selected' : ''; ?>>Juni</option>
                    <option value='7' <?php echo ($bulan_dipilih == 7) ? 'selected' : ''; ?>>Juli</option>
                    <option value='8' <?php echo ($bulan_dipilih == 8) ? 'selected' : ''; ?>>Agustus</option>
                    <option value='9' <?php echo ($bulan_dipilih == 9) ? 'selected' : ''; ?>>September</option>
                    <option value='10' <?php echo ($bulan_dipilih == 10) ? 'selected' : ''; ?>>Oktober</option>
                    <option value='11' <?php echo ($bulan_dipilih == 11) ? 'selected' : ''; ?>>November</option>
                    <option value='12' <?php echo ($bulan_dipilih == 12) ? 'selected' : ''; ?>>Desember</option>
                </select>

                <!-- Dropdown untuk memilih Tanggal -->
                <select name='tanggal' style='padding:4px' onchange='this.form.submit()'>
                    <option value=''>- Pilih Tanggal -</option>
                    <?php
                    for ($i = 1; $i <= 31; $i++) {
                        $selected = ($tanggal_dipilih == $i) ? 'selected' : '';
                        echo "<option value='$i' $selected>$i</option>";
                    }
                    ?>
                </select>
            </form>

        </div><!-- /.box-header -->
        <div class="box-body">
            <div class="table-responsive">

                <table id="example" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th style='width:20px'>No</th>
                            <th>Nip</th>
                            <th>Guru</th>
                            <th>Kehadiran</th>
                            <th>Tanggal</th>
                            <th>Action</th>

                        </tr>
                    </thead>
                    <tbody>
                        <?php

                        $tampil = mysql_query("SELECT * FROM rb_rekap_absen_guru a JOIN rb_guru b ON a.nip=b.nip   WHERE DAY(a.tanggal) = '$tanggal_dipilih' AND MONTH(a.tanggal) = '$bulan_dipilih'");


                        $no = 1;
                        if (mysql_num_rows($tampil) > 0) { // Memeriksa apakah ada data
                            while ($r = mysql_fetch_array($tampil)) {
                                echo "<tr><td>$no</td>
                                <td>$r[nip]</td>
                                <td>$r[nama_guru]</td>
                                <td>$r[kode_kehadiran]</td>
                                <td>" . tgl_indo($r['tanggal']) . "</td>
                                <td>
                                  <a href='index.php?view=absensiguru&act=detail&id_absen=$r[id_absensi]&nip=$r[nip]&bulan=$bulan_dipilih&tanggal=$tanggal_dipilih' class='btn btn-info' title='detail'><i class='fa fa-eye'></i></a>
                                </td>";

                                echo "</tr>";
                                $no++;
                            }
                        } else {
                            echo "<tr><td colspan='6' style='text-align:center;'>Tidak ada data</td></tr>"; // Menampilkan pesan jika tidak ada data
                        }
                        ?>
                    <tbody>
                </table>
            </div>
        </div><!-- /.box-body -->

    </div>
</div>
<?php
} elseif ($_GET['act'] == 'detail') {
    cek_session_guru();
    
    if(isset($_GET['hapus'])){
        mysql_query("UPDATE rb_journal_list SET pengganti=NULL WHERE id_journal='$_GET[id]'");
        echo "<script>window.history.back();</script>";

        // echo "UPDATE rb_journal_list SET pengganti=NULL WHERE id_journal=$_GET[id]";
    }
    // Ambil data sesuai NIP
    $m = mysql_query("SELECT * FROM rb_rekap_absen_guru a JOIN rb_guru b ON a.nip=b.nip WHERE a.nip=$_GET[nip] AND DAY(a.tanggal) = '$_GET[tanggal]' AND MONTH(a.tanggal) = '$_GET[bulan]'");
    $cek_absen = mysql_query("SELECT * FROM rb_rekap_absen_guru WHERE id_absensi = '$_GET[id_absen]' AND status=1 AND DAY(tanggal) = '$_GET[tanggal]' AND MONTH(tanggal) = '$_GET[bulan]'");
    $sudah_disetujui = mysql_num_rows($cek_absen) > 0;
    // Tampilkan data yang diambil
    // var_dump($cek_absen);
    if ($data = mysql_fetch_array($m)) {
        // var_dump($data);
        echo "<div class='col-md-12'>
              <div class='box box-info'>
                <div class='box-header with-border'>
                  <h3 class='box-title'>detail</b></h3>";
    echo "  </div>
              <div class='box-body'>";
           
              echo "
              <div style='display: flex; align-items: center;'>
                  <div style='text-align: left; flex: 1;'>
                      <img src='bukti_tidak_hadir/" . $data['foto_bukti'] . "' style='max-width: 40%; height: auto;'>
                      <h2>Identitas Guru</h2>
                      <div style='margin-top: 20px;'>
                          <table class='table table-bordered' width='30%'>
            <tr>
                <td>NIP: {$data['nip']}</td>
            </tr>
            <tr>
                <td>Nama Guru: {$data['nama_guru']}</td>
            </tr>
            <tr>
                <td>Kehadiran: {$data['kode_kehadiran']}</td>
            </tr>
            <tr>
                <td>Tanggal: " . tgl_indo($data['tanggal']) . "</td>
            </tr>
          </table>
            ";
                if(!$sudah_disetujui){

                    echo"<a href='index.php?view=absensiguru&act=setujui&id_absen=$_GET[id_absen]&nip=$_GET[nip]&bulan=$_GET[bulan]&tanggal=$_GET[tanggal]' class='btn btn-success' title='Setujui'><i class='fa fa-check'></i></a>
                    <a href='' class='btn btn-danger' title='Hapus' onclick='return confirm(\"Apakah Anda yakin ingin menghapus?\")'><i class='fa fa-times'></i></a>
                    ";
                }
                echo"
                      </div>
                  </div>
              </div>";
              
    echo"</div>";

    echo" <div class='box-body'>
            <div class='table-responsive'>

                <table id='example' class='table table-bordered table-striped'>
                    <thead>
                        <tr>
                            <th style='width:20px'>No</th>
                            <th>Nip</th>
                            <th>Guru</th>
                            <th>Guru Pengganti</th>
                            <th>Mapel</th>
                            <th>Tanggal</th>
                            <th>Action</th>

                        </tr>
                    </thead>
                    <tbody>";
                    

                        $tampil = mysql_query("SELECT * FROM rb_journal_list a JOIN rb_guru b ON a.users=b.nip JOIN rb_jadwal_pelajaran c ON c.kodejdwl = a.kodejdwl JOIN rb_mata_pelajaran d ON c.kode_pelajaran=d.kode_pelajaran JOIN rb_tahun_akademik e ON e.id_tahun_akademik = c.id_tahun_akademik JOIN rb_jadwal_pelajaran f ON a.kodejdwl=f.kodejdwl WHERE a.users=$_GET[nip] AND MONTH(a.tanggal)=$_GET[bulan] AND DAY(a.tanggal)=$_GET[tanggal]");
                        $guru_pengganti = mysql_query("SELECT * FROM rb_journal_list a JOIN rb_guru b ON a.pengganti=b.nip ");

                        $no = 1;
                        if (mysql_num_rows($tampil) > 0 && $cek_absen) { // Memeriksa apakah ada data dan sudah disetujui
                            while ($r = mysql_fetch_array($tampil)) {
                                // var_dump($r);
                                echo "<tr><td>$no</td>";
                                echo "<td>{$r['users']}</td>";
                                echo"<td>$r[nama_guru]</td>";
                                if (!empty($r['pengganti'])) { // Memeriksa apakah kolom pengganti tidak kosong
                                    if ($row = mysql_fetch_array($guru_pengganti)) {
                                        echo"<td>$row[nama_guru]</td>";
                                    }
                                }else{
                                    echo "<td text-align='center'> -- </td>";

                                }
                               
                                
                               
                     

                                echo"<td>$r[namamatapelajaran]</td>
                                <td>" . tgl_indo($r['tanggal']) . "</td>
                                <td>$r[kode_kehadiran] </td>
                                <td>
                                  <a href='index.php?view=absensiswa&act=tampilabsen&id=$r[kode_kelas]&kd=$r[kode_pelajaran]&idjr=$r[kodejdwl]&tgl=$r[tanggal]&jam=$r[jam_ke]' class='btn btn-success' title='detail'><i class='fa fa-eye'></i>Buka Absensi</a>";
                                
                                  if(!$r['pengganti']){
                                    echo"<a href='index.php?view=absensiguru&act=gantikan&id=$r[id_journal]&jdwl=$r[kodejdwl]&nip=$r[users]&bulan=$_GET[bulan]&tanggal=$_GET[tanggal]' class='btn btn-success' title='detail'><i class='fa fa-eye'></i>Gantikan Mengajar</a>";
                                  }

                                  if($r['pengganti']){
                                      echo"<a href='index.php?view=absensiguru&act=detail&id=$r[id_journal]&jdwl=$r[kodejdwl]&nip=$r[users]&bulan=$_GET[bulan]&tanggal=$_GET[tanggal]&hapus=$r[pengganti]' name='hapus' class='btn btn-danger' title='Hapus' onclick='return confirm(\"Apakah Anda yakin ingin menghapus?\")'><i class='fa fa-times'></i>Hapus Pengganti</a>";
                                  }
                                      
                                echo"</td>";

                                echo "</tr>"; 
                                $no++;
                            }
                        } else {
                            echo "<tr><td colspan='6' style='text-align:center;'>Tidak ada data</td></tr>"; // Menampilkan pesan jika tidak ada data
                        }
                      
                   echo"</tbody>
                </table>
            </div>
        </div><!-- /.box-body -->

    </div>
</div>";
    } else {
        echo "Data tidak ditemukan.";
    }

}elseif ($_GET['act'] == 'setujui') {
    // ambil data tujuan belajar mengajar
    $tujuan_belajar = mysql_query("SELECT * FROM rb_journal_list a JOIN rb_rekap_absen_guru b ON a.users=b.nip WHERE a.users='$_GET[nip]' AND DAY(a.tanggal) = DAY(b.tanggal) AND MONTH(a.tanggal) = MONTH(b.tanggal) AND DAY(a.tanggal) = '$_GET[tanggal]' AND MONTH(a.tanggal) = '$_GET[bulan]'");
    
    if ($tujuan_belajar) {
        $result = mysql_fetch_array($tujuan_belajar);
        if ($result) {
            // echo "NIP: " . $result['users'] . "<br>";
            // echo "Nama: " . $result['kodejdwl'] . "<br>";
            // echo "Tanggal: " . tgl_indo($result['tanggal']) . "<br>";

            $kodejdwl = $result['kodejdwl'];
            $nip = $result['users'];
            $kode_kehadiran = $result['kode_kehadiran'];
            $jam_ke = $result['jam_ke'];
            $tanggal = $result['tanggal'];
            $status = 1;
            $updateStatus = mysql_query("UPDATE rb_rekap_absen_guru SET status='$status' WHERE id_absensi='$_GET[id_absen]'");

          if($updateStatus){
            echo "<script>document.location='index.php?view=absensiguru&act=detail&id_absen=$_GET[id_absen]&nip=$_GET[nip]&bulan=$_GET[bulan]&tanggal=$_GET[tanggal]';</script>";
          }

        } else {
            echo "no data"; // Menampilkan pesan jika tidak ada data
        }
    } else {
        echo "Query error: " . mysql_error(); // Menampilkan pesan kesalahan jika query gagal
    }

}elseif ($_GET['act'] == 'gantikan') {
    // ambil data tujuan belajar mengajar
    $tujuan_belajar = mysql_query("UPDATE rb_journal_list SET pengganti=$_SESSION[id] WHERE id_journal=$_GET[id]");
    
    $nip = $_GET['nip'];
    $bulan=$_GET['bulan'];
    $tanggal=$_GET['tanggal'];

    if ($tujuan_belajar) {
        // echo"document.location='index.php?view=absensiguru&act=detail&nip=$nip&bulan=$bulan&tanggal=$tanggal'";
            echo "<script>window.history.back();</script>";
          }else{
            echo "no p"; // Menampilkan pesan jika tidak ada data
          } 
}elseif ($_GET['act'] == 'agenda') {
  cek_session_guru();

  // Simpan Agenda Piket
  if (isset($_POST['simpan_agenda'])) {
    $target_dir = "files/";
    $target_file = "";

    // Upload lampiran if exists
    if (isset($_FILES['lampiran']) && $_FILES['lampiran']['size'] > 0) {
      if (is_video_or_audio_file($_FILES['lampiran']['name'], $_FILES['lampiran']['tmp_name'])) {
        show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan!');
      }
      $file_name = date("YmdHis") . '-' . basename($_FILES['lampiran']['name']);
      $target_file = $target_dir . $file_name;

      if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
      }

      $allowed_mimes = array(
        'image/jpeg', 
        'image/jpg', 
        'image/png', 
        'image/gif', 
        'image/webp'
      );
      $file_mime = mime_content_type($_FILES['lampiran']['tmp_name']);

      if (!in_array($file_mime, $allowed_mimes)) {
        echo "<script>alert('Tipe file tidak diizinkan! Hanya boleh foto/gambar.'); window.history.back();</script>";
        exit;
      }

      if ($_FILES['lampiran']['size'] > 2 * 1024 * 1024) {
        echo "<script>alert('Ukuran file maksimal 2MB!'); window.history.back();</script>";
        exit;
      }

      if (!move_uploaded_file($_FILES['lampiran']['tmp_name'], $target_file)) {
        echo "<script>alert('Gagal mengunggah file.'); window.history.back();</script>";
        exit;
      }
    }

    $tanggal = mysql_real_escape_string($_POST['tanggal']);
    $kegiatan = mysql_real_escape_string($_POST['kegiatan']);

    // Simpan ke rb_agenda_guru_piket
    $query_agenda = "INSERT INTO rb_agenda_guru_piket (nip, tanggal, kegiatan, lampiran, waktu_input) 
                     VALUES ('$_SESSION[id]', '$tanggal', '$kegiatan', '$target_file', NOW())";
    
    if (mysql_query($query_agenda)) {
      $id_agenda = mysql_insert_id();

      // Cari tahun akademik aktif
      $tahun_paling_baru = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik WHERE aktif = 'Ya' ORDER BY id_tahun_akademik DESC"));
      $id_tahun = isset($tahun_paling_baru['id_tahun_akademik']) ? $tahun_paling_baru['id_tahun_akademik'] : 0;

      // Cari nilai poin dari master (Piket Harian)
      $poin_master = mysql_fetch_array(mysql_query("SELECT * FROM rb_master_poin_kinerja WHERE id_poin = 2"));
      $nilai_poin = isset($poin_master['poin']) ? $poin_master['poin'] : 4;

      // Masukkan ke rb_guru_poin_kinerja
      mysql_query("INSERT INTO rb_guru_poin_kinerja (nip, id_poin, nilai_poin, id_tahun_akademik, id_agenda_piket, created_at) 
                   VALUES ('$_SESSION[id]', 2, $nilai_poin, '$id_tahun', $id_agenda, NOW())");
      echo "<script>alert('Agenda Piket berhasil disimpan!'); document.location='index.php?view=absensiguru&act=agenda';</script>";
    } else {
      echo "<script>alert('Gagal menyimpan agenda: " . mysql_error() . "'); window.history.back();</script>";
    }
  }

  // Hapus Agenda Piket
  if (isset($_GET['hapus_agenda'])) {
    $id_agenda = (int)$_GET['hapus_agenda'];
    
    // Ambil data file untuk dihapus
    $agenda = mysql_fetch_array(mysql_query("SELECT * FROM rb_agenda_guru_piket WHERE id_agenda = '$id_agenda' AND nip = '$_SESSION[id]'"));
    if ($agenda) {
      if (!empty($agenda['lampiran']) && file_exists($agenda['lampiran'])) {
        unlink($agenda['lampiran']);
      }
      
      // Hapus data agenda
      mysql_query("DELETE FROM rb_agenda_guru_piket WHERE id_agenda = '$id_agenda'");
      // Hapus data poin
      mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE id_agenda_piket = '$id_agenda'");
      
      echo "<script>alert('Agenda Piket berhasil dihapus!'); document.location='index.php?view=absensiguru&act=agenda';</script>";
    }
  }

  // Render Layout
  echo "
  <div class='col-xs-12 col-md-4'>
    <div class='box box-info'>
      <div class='box-header with-border'>
        <h3 class='box-title'>Tambah Agenda Piket</h3>
      </div>
      <div class='box-body'>
        <form method='POST' action='' enctype='multipart/form-data'>
          <div class='form-group'>
            <label>Tanggal</label>
            <input type='text' class='datepicker form-control' name='tanggal' value='" . date('Y-m-d') . "' data-date-format='yyyy-mm-dd' required>
          </div>
          <div class='form-group'>
            <label>Kegiatan / Catatan Piket</label>
            <textarea class='form-control' name='kegiatan' rows='4' placeholder='Tulis kegiatan atau laporan selama piket...' required></textarea>
          </div>
          <div class='form-group'>
            <label>Lampiran Bukti (Opsional)</label>
            <input type='file' name='lampiran' accept='image/*'>
            <p class='help-block'>Mendukung Foto/Gambar. Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></p>
          </div>
          <button type='submit' name='simpan_agenda' class='btn btn-info btn-block'>Simpan Agenda</button>
        </form>
      </div>
    </div>
  </div>

  <div class='col-xs-12 col-md-8'>
    <div class='box box-primary'>
      <div class='box-header with-border'>
        <h3 class='box-title'>Riwayat Agenda Piket Anda</h3>
      </div>
      <div class='box-body'>
        <div class='table-responsive'>
          <table class='table table-bordered table-striped'>
            <thead>
              <tr>
                <th style='width: 20px;'>No</th>
                <th>Tanggal</th>
                <th>Kegiatan</th>
                <th>Poin Diperoleh</th>
                <th>Bukti</th>
                <th style='width: 80px;'>Aksi</th>
              </tr>
            </thead>
            <tbody>";

            $q_agenda = mysql_query("SELECT a.*, p.nilai_poin 
                                     FROM rb_agenda_guru_piket a 
                                     LEFT JOIN rb_guru_poin_kinerja p ON a.id_agenda = p.id_agenda_piket 
                                     WHERE a.nip = '$_SESSION[id]' 
                                     ORDER BY a.tanggal DESC")
                                     or die(mysql_error());;
            $no = 1;
            if ($q_agenda && mysql_num_rows($q_agenda) > 0) {
              while ($r = mysql_fetch_array($q_agenda)) {
                
                $file_link = "";
                if (!empty($r['lampiran']) && file_exists($r['lampiran'])) {
                  $file_link = "<a href='{$r['lampiran']}' target='_blank' class='btn btn-xs btn-default'><span class='glyphicon glyphicon-file'></span> File</a>";
                } else {
                  $file_link = "<span class='text-muted'>Tidak ada</span>";
                }
                echo "<tr>
                        <td>$no</td>
                        <td>" . tgl_indo($r['tanggal']) . "</td>
                        <td>" . nl2br(htmlspecialchars($r['kegiatan'])) . "</td>
                        <td><span class='label label-success'>+ " . ($r['nilai_poin'] ? $r['nilai_poin'] : 0) . " Poin</span></td>
                        <td>$file_link</td>
                        <td>
                          <a href='index.php?view=absensiguru&act=agenda&hapus_agenda={$r['id_agenda']}' class='btn btn-danger btn-xs' onclick='return confirm(\"Yakin ingin menghapus agenda piket ini?\")'><span class='glyphicon glyphicon-remove'></span> Hapus</a>
                        </td>
                      </tr>";
                $no++;
              }
            } else {
              $nip_dbg = isset($_SESSION['id']) ? $_SESSION['id'] : 'Kosong';
              $err_dbg = mysql_error();
              echo "<tr><td colspan='6' style='text-align:center;'>Belum ada data agenda piket. (Debug - NIP: $nip_dbg, Error SQL: $err_dbg)</td></tr>";
            }

  echo "    </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>";
}

              