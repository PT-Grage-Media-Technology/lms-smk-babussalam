<?php 
if (function_exists('cek_penalti_agenda_bulk') && isset($_SESSION['id'])) {
    $tahun_terbaru_arr = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
    $id_ta_aktif = $tahun_terbaru_arr ? $tahun_terbaru_arr['id_tahun_akademik'] : '20261';
    cek_penalti_agenda_bulk($_SESSION['id'], $id_ta_aktif);
}
if ($_GET['act'] == '') { ?>
  <style>
    @media (max-width: 767px) {
      .pk-table { border: 0 !important; background: transparent !important; }
      .pk-table thead { display: none; }
      .pk-table tbody { display: block; width: 100%; }
      .pk-table tr {
        display: block;
        background: #fff !important;
        border: 1px solid #dce4ec;
        border-radius: 8px;
        padding: 10px 12px;
        margin-bottom: 10px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
      }
      .pk-table td {
        display: block;
        width: 100% !important;
        border: 0 !important;
        padding: 2px 0 !important;
        text-align: left !important;
      }
      .pk-table td.pk-no, .pk-table td.pk-aksi { display: none; }
      .pk-table td[data-label]::before {
        content: attr(data-label) ": ";
        font-weight: 600;
        color: #6b7b86;
        font-size: 11px;
        text-transform: uppercase;
      }
      .pk-table td center { text-align: left !important; }
    }
  </style>
  <div class="col-xs-12">
    <div class="box">
      <div class="box-header">
        <h3 class="box-title">Data Input Poin Kinerja</h3>
        <a class='pull-right btn btn-primary btn-sm' href='index.php?view=inputpoinkinerja&act=tambah'>Input Kegiatan Baru</a>
      </div>
      <div class="box-body">
        <div class="table-responsive">
          <table id="example1" class="table table-bordered table-striped pk-table">
            <thead>
              <tr>
                <th style='width:40px'>No</th>
                <th>Tanggal Input</th>
                <th>Nama Kegiatan</th>
                <th>Nilai Poin</th>
                <th>Tahun Akademik</th>
                <th>Tipe Input</th>
                <th>Status</th>
                <th style='width:70px'>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $nip = $_SESSION['id'];
              $tampil = mysql_query("SELECT a.*, b.nama_kegiatan, b.tipe_input, c.nama_tahun 
                                     FROM rb_guru_poin_kinerja a 
                                     JOIN rb_master_poin_kinerja b ON a.id_poin = b.id_poin 
                                     JOIN rb_tahun_akademik c ON a.id_tahun_akademik = c.id_tahun_akademik 
                                     WHERE a.nip = '$nip' ORDER BY a.id DESC");
              $no = 1;
              while ($r = mysql_fetch_array($tampil)) {
                // Tentukan badge status
                $status_label = '';
                if ($r['status_approval'] == 'Pending') {
                    $status_label = "<span class='label label-warning'>Menunggu Persetujuan</span>";
                } elseif ($r['status_approval'] == 'Approved') {
                    $status_label = "<span class='label label-success'>Disetujui</span>";
                } elseif ($r['status_approval'] == 'Rejected') {
                    $status_label = "<span class='label label-danger'>Ditolak</span>";
                } else {
                    $status_label = "<span class='label label-success'>Disetujui</span>";
                }

                echo "<tr>
                        <td class='pk-no'>$no</td>
                        <td data-label='Tanggal'>" . date('d M Y H:i', strtotime($r['created_at'])) . "</td>
                        <td data-label='Kegiatan'><b>$r[nama_kegiatan]</b></td>
                        <td data-label='Poin'><b>$r[nilai_poin]</b></td>
                        <td data-label='Tahun'>$r[nama_tahun]</td>
                        <td data-label='Tipe'>$r[tipe_input]</td>
                        <td data-label='Status'><center>$status_label</center></td>
                        <td class='pk-aksi'><center>
                          -
                        </center></td>
                      </tr>";
                $no++;
              }
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

<?php 
} elseif ($_GET['act'] == 'tambah') {
  if (isset($_POST['tambah'])) {
    $nip = $_SESSION['id'];
    $id_poin = $_POST['id_poin'];
    $nilai_poin = $_POST['nilai_poin'];
    
    // Ambil tahun akademik yang terakhir (paling besar) tanpa peduli status aktif
    $ta = mysql_fetch_array(mysql_query("SELECT id_tahun_akademik FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC LIMIT 1"));
    $id_tahun_akademik = $ta['id_tahun_akademik'];

    // Cek tipe input kegiatan untuk menentukan status approval
    $cek_tipe = mysql_fetch_array(mysql_query("SELECT tipe_input FROM rb_master_poin_kinerja WHERE id_poin='$id_poin'"));
    $status_approval = ($cek_tipe['tipe_input'] == 'Manual') ? 'Pending' : 'Approved';

    // Auto-migrate column if it doesn't exist
    @mysql_query("ALTER TABLE rb_guru_poin_kinerja ADD status_approval ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Approved'");

    $insert = mysql_query("INSERT INTO rb_guru_poin_kinerja (nip, id_poin, nilai_poin, id_tahun_akademik, status_approval) VALUES ('$nip', '$id_poin', '$nilai_poin', '$id_tahun_akademik', '$status_approval')");
    if ($insert) {
        show_sweetalert_success('Berhasil!', 'Data poin kinerja berhasil disimpan.', 'index.php?view=inputpoinkinerja');
    } else {
        show_sweetalert_error('Gagal!', 'Gagal menyimpan data: ' . mysql_error());
    }
  }
?>
  <div class="col-md-12">
    <div class="box box-info">
      <div class="box-header with-border">
        <h3 class="box-title">Input Kegiatan Kinerja</h3>
      </div>
      <div class="box-body">
        <form method="POST" class="form-horizontal" action="" enctype="multipart/form-data">
          <div class="col-md-12">
            <table class="table table-condensed table-bordered">
              <tbody>
                <tr>
                  <th width="120px" scope="row">Pilih Kegiatan</th>
                  <td>
                    <select class="form-control" name="id_poin" id="id_poin" onchange="updatePoin()" required>
                      <option value="">- Pilih Kegiatan -</option>
                      <?php
                      $keg = mysql_query("SELECT * FROM rb_master_poin_kinerja WHERE tipe_input != 'Sistem' ORDER BY nama_kegiatan ASC");
                      while ($k = mysql_fetch_array($keg)) {
                        echo "<option value='$k[id_poin]' data-poin='$k[poin]' data-tipe='$k[tipe_input]'>$k[nama_kegiatan]</option>";
                      }
                      ?>
                    </select>
                  </td>
                </tr>
                <tr>
                  <th scope="row">Nilai Poin</th>
                  <td>
                    <input type="number" class="form-control" name="nilai_poin" id="nilai_poin" required readonly style="background-color:#eee;">
                    <small id="poin_info" class="text-muted" style="display:none;"></small>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="box-footer">
            <button type="submit" name="tambah" class="btn btn-info">Simpan</button>
            <a href="index.php?view=inputpoinkinerja"><button type="button" class="btn btn-default pull-right">Cancel</button></a>
          </div>
        </form>
      </div>
    </div>
  </div>
  
  <script>
  function updatePoin() {
    var sel = document.getElementById('id_poin');
    var inputPoin = document.getElementById('nilai_poin');
    var poinInfo = document.getElementById('poin_info');
    
    if(sel.selectedIndex <= 0) {
      inputPoin.value = '';
      inputPoin.readOnly = true;
      inputPoin.style.backgroundColor = '#eee';
      poinInfo.style.display = 'none';
      return;
    }
    
    var opt = sel.options[sel.selectedIndex];
    var poin = opt.getAttribute('data-poin');
    var tipe = opt.getAttribute('data-tipe');
    
    // Untuk semua tipe (Manual dan non-Sistem), poin di-lock sesuai master
    inputPoin.value = poin;
    inputPoin.readOnly = true;
    inputPoin.style.backgroundColor = '#eee';
    
    if(tipe == 'Manual') {
      poinInfo.innerHTML = '<i class="fa fa-info-circle"></i> Poin kegiatan manual dikunci sesuai nilai master. Kegiatan ini memerlukan persetujuan kurikulum.';
      poinInfo.style.display = 'block';
      poinInfo.style.color = '#e08e0b';
    } else {
      poinInfo.innerHTML = '<i class="fa fa-check-circle"></i> Poin otomatis sesuai sistem.';
      poinInfo.style.display = 'block';
      poinInfo.style.color = '#3c763d';
    }
  }
  </script>

<?php 
} elseif ($_GET['act'] == 'hapus') {
  $nip = $_SESSION['id'];
  mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE id='$_GET[id]' AND nip='$nip'");
  echo "<script>document.location='index.php?view=inputpoinkinerja';</script>";
}
?>
