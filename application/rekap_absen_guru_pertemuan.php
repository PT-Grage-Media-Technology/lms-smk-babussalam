
<div class="col-xs-12">
  <div class="box">
    <div class="box-header">
      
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
    Rekap Absen Guru Per Pertemuan - <?php echo $nama_tahun_dipilih; ?>
</h3>

<form style='margin-right:5px; margin-top:0px' class='pull-right' action='' method='GET'>
    <!-- Tambahkan hidden input untuk menyimpan parameter view -->
    <input type="hidden" name="view" value="rekap_absen_pertemuan">
    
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
        <!-- <table id="example1" class="table table-bordered table-striped">
          <thead>
            <tr>
              <th style='width:20px'>No</th>
              <th>Nip</th>rb_guru
              <th>Nama Guru</th>rb_guru
              <th>hari</th>rbj_ournal_list
              <th>tanggal</th>rbj_ournal_list
              <th>jam</th>rbj_journal_list
              <th>Kode Kelas</th>rb_jadwal_pelajaran
              <th>Kode Mapel</th>rb_jadwal_pelajaran
              <th>Tujuan Pembelajaran</th>
            </tr>
          </thead>
          <tbody>
        
          </tbody>
        </table> -->
        
        <table id="example1" class="table table-bordered table-striped">
          <thead>
            <tr>
              <th style='width:20px'>No</th>
              <th>Nip</th>
              <th>Nama Guru</th>
              <th>Hari</th>
              <th>Tanggal</th>
              <th style='width:60px'>Jam ke</th>
              <th style='width:60px'>Sampai Jam ke</th>
              <th>Kelas</th>
              <th>Nama Mapel</th>
              <th>Kehadiran</th>
            </tr>
          </thead>
          <tbody>

            <?php
            if ($_SESSION['is_kurikulum']) {
              // Mengambil tanggal yang dipilih dari GET
              // Ambil tanggal dan bulan yang dipilih dari GET
              $tanggal_dipilih = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('d');
              $bulan_dipilih = isset($_GET['bulan']) ? $_GET['bulan'] : date('n');


              $tampil = mysql_query("SELECT jl.*, 
                     a.kode_kelas, 
                     b.nama_kelas, 
                     c.namamatapelajaran, 
                     c.kode_pelajaran, 
                     d.nama_guru,
                     COALESCE(ag.kode_kehadiran, '-') AS kode_kehadiran
              FROM rb_journal_list jl 
              JOIN rb_jadwal_pelajaran a ON jl.kodejdwl = a.kodejdwl
              JOIN rb_kelas b ON a.kode_kelas = b.kode_kelas 
              JOIN rb_mata_pelajaran c ON a.kode_pelajaran = c.kode_pelajaran 
              JOIN rb_guru d ON IFNULL(jl.pengganti, jl.users) = d.nip
              LEFT JOIN rb_absensi_guru ag 
                     ON ag.nip = IFNULL(jl.pengganti, jl.users)
                    AND ag.tanggal = jl.tanggal 
                    AND ag.jam_ke = jl.jam_ke
                    AND ag.kodejdwl = jl.kodejdwl
              WHERE DAY(jl.tanggal) = '$tanggal_dipilih' 
                AND MONTH(jl.tanggal) = '$bulan_dipilih'
              ORDER BY jl.waktu_input DESC
          ");
          


                // var_dump($tampil);


              // $kehadiran = mysqli_query("SELECT * FROM rb_absensi_guru")
            
              // var_dump(mysql_fetch_array($tampil));
              $no = 1;
              while ($r = mysql_fetch_array($tampil)) {
                echo "<tr>
                        <td>$no</td>";
                        if (!empty($r['pengganti'])) { // Memeriksa apakah kolom pengganti tidak kosong
                          echo "<td>{$r['pengganti']}</td>";
                        } else {
                          echo "<td>{$r['users']}</td>";
                        }
                        echo"<td>$r[nama_guru]</td>
                        <td>$r[hari]</td>
                        <td>" . tgl_indo($r['tanggal']) . "</td>
                        <td>$r[jam_ke]</td>
                           <td>$r[sampai_jam_ke]</td>
                        <td>$r[nama_kelas]</td>
                        <td>$r[namamatapelajaran]</td>";

                        $pemberitahuan = mysql_query("SELECT * FROM rb_pemberitahuan_guru 
                                                      WHERE nip_guru='" . (!empty($r['pengganti']) ? $r['pengganti'] : $r['users']) . "' 
                                                      AND is_read=0 
                                                      AND kode_kelas='$r[kode_kelas]' 
                                                      AND kode_mapel='$r[kode_pelajaran]' 
                                                      AND id_tujuan_pembelajaran='$r[kodejdwl]' 
                                                      AND tanggal_absen='$r[tanggal]' 
                                                      AND jam_ke='$r[jam_ke]'");

                        $pe = mysql_fetch_array($pemberitahuan);
                        echo"
                        <td>"; 
                            if (isset($r['status_pelaksanaan']) && $r['status_pelaksanaan'] === 'tidak_terlaksana') {
                                $ket_adm = !empty($r['keterangan_tidak_mengajar']) ? htmlspecialchars($r['keterangan_tidak_mengajar']) : 'Tidak Mengajar';
                                $alasan_adm = !empty($r['alasan_tidak_mengajar']) ? "<br><small><em>" . nl2br(htmlspecialchars($r['alasan_tidak_mengajar'])) . "</em></small>" : "";
                                echo "<span class='label label-danger'>Tidak Terlaksana ($ket_adm)</span>$alasan_adm";
                            } elseif (isset($r['kode_kehadiran'])) {
                                echo "$r[kode_kehadiran]";
                            } else {

                                echo "-";

                            }
                            echo"
                        </td>

                      </tr>";
                $no++;
                
                if (isset($_POST['peringatkan']) && $_POST['users'] == $r['users'] &&
                    $_POST['kodejdwl'] == $r['kodejdwl'] && $_POST['jam_ke'] == $r['jam_ke']) {
                   // Mendapatkan NIP pengguna
                   $nip = mysql_real_escape_string($_POST['users']); // Menyantisisasi input
                   
                   $pesan = 'Segera Absen Muridnya';
                   $tanggal = date('Y-m-d H:i:s');
               
                   $insertResult = mysql_query("INSERT INTO rb_pemberitahuan_guru VALUES (null, '$nip', '$pesan', 0, '$r[kode_kelas]', '$r[kode_pelajaran]', '$r[kodejdwl]', '$r[tanggal]', '$r[jam_ke]', '$tanggal')");

                   echo "<script>document.location='index.php?view=aktivitaspembelajaran';</script>";
                }
                
                // if (isset($_POST['peringatkan']) && $_POST['users'] == $r['users']) {
                //    // Mendapatkan NIP pengguna
                //    $nip = mysql_real_escape_string($_POST['users']); // Menyantisisasi input
                   
                //    $pesan = 'tes aja';
                //    $tanggal = date('Y-m-d H:i:s');
               
                //    $insertResult = mysql_query("INSERT INTO rb_pemberitahuan_guru VALUES (null, '$nip', '$pesan', 0, '$r[kode_kelas]', '$r[kode_pelajaran]', '$r[kodejdwl]', '$r[tanggal]', '$r[jam_ke]', '$tanggal')");
                //    if ($insertResult) {
                //      echo "<script>alert('Pemberitahuan berhasil dikirim.');</script>";
                //    } else {
                //      echo "<script>alert('Gagal mengirim pemberitahuan: " . mysql_error() . "');</script>";
                //    }
                // }

              }

            } else {
              // Mengambil tanggal yang dipilih dari GET
              // Ambil tanggal dan bulan yang dipilih dari GET
              $tanggal_dipilih = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('d');
              $bulan_dipilih = isset($_GET['bulan']) ? $_GET['bulan'] : date('n');


              // Ubah query untuk memfilter berdasarkan tanggal yang dipilih dan ambil data kelas
              $tampil = mysql_query("SELECT jl.*, a.kode_kelas, b.nama_kelas, c.namamatapelajaran, c.kode_pelajaran, d.nama_guru 
              FROM rb_journal_list jl 
              JOIN rb_jadwal_pelajaran a ON jl.kodejdwl = a.kodejdwl
              JOIN rb_kelas b ON a.kode_kelas = b.kode_kelas 
              JOIN rb_mata_pelajaran c ON a.kode_pelajaran = c.kode_pelajaran 
              JOIN rb_guru d ON jl.users = d.nip
              WHERE DAY(jl.tanggal) = '$tanggal_dipilih' 
              AND MONTH(jl.tanggal) = '$bulan_dipilih'
              AND jl.users = '{$_SESSION['id']}'
              ORDER BY jl.waktu_input DESC;
              ");

              // var_dump(mysql_fetch_array($tampil));
              $no = 1;
              while ($r = mysql_fetch_array($tampil)) {
                echo "<tr>
                        <td>$no</td>
                        <td>$r[users]</td>
                        <td>$r[nama_guru]</td>
                        <td>$r[hari]</td>
                        <td>" . tgl_indo($r['tanggal']) . "</td>
                        <td>$r[jam_ke]</td>
                        <td>$r[sampai_jam_ke]</td>
                        <td>$r[kode_kelas]</td>
                        <td>$r[namamatapelajaran]</td>";

                        // $pemberitahuan = mysql_query("SELECT * FROM rb_pemberitahuan_guru 
                        //                               WHERE nip_guru='$r[users]' 
                        //                               AND is_read=1 
                        //                               AND kode_kelas='$r[kode_kelas]' 
                        //                               AND kode_mapel='$r[kode_pelajaran]' 
                        //                               AND id_tujuan_pembelajaran='$r[kodejdwl]' 
                        //                               AND tanggal_absen='$r[tanggal]' 
                        //                               AND jam_ke='$r[jam_ke]'");

                        $pemberitahuan = mysql_query("SELECT * FROM rb_absensi_guru 
                                                      WHERE nip='$r[users]' 
                                                      AND kodejdwl='$r[kodejdwl]' 
                                                      AND jam_ke='$r[jam_ke]' 
                                                      AND tanggal='$r[tanggal]'");

                        $coba = "SELECT * FROM rb_absensi_guru 
                                                      WHERE nip='$r[users]' 
                                                      AND kodejdwl='$r[kodejdwl]' 
                                                      AND jam_ke='$r[jam_ke]' 
                                                      AND tanggal='$r[tanggal]'";
                        

                        $pe = mysql_fetch_array($pemberitahuan);
                        echo"
                        <td>"; 
                            if (isset($r['status_pelaksanaan']) && $r['status_pelaksanaan'] === 'tidak_terlaksana') {
                                $ket_rg = !empty($r['keterangan_tidak_mengajar']) ? htmlspecialchars($r['keterangan_tidak_mengajar']) : 'Tidak Mengajar';
                                $alasan_rg = !empty($r['alasan_tidak_mengajar']) ? "<br><small><em>" . nl2br(htmlspecialchars($r['alasan_tidak_mengajar'])) . "</em></small>" : "";
                                echo "<span class='label label-danger'>Tidak Terlaksana ($ket_rg)</span>$alasan_rg";
                            } elseif (mysql_num_rows($pemberitahuan) > 0) {
                                echo "$pe[kode_kehadiran]";
                            } else {
                                echo "Anda Belom Mengisi kehadiran";
                            }
                            echo"
                        </td>

                        <td>
                            <center>
                              <a class='btn btn-warning btn-xs' href='index.php?view=journalguru&act=lihat&id=$r[kodejdwl]'>Detail Tujuan Pembelajaran Guru</a>
                              <a class='btn btn-primary btn-xs' href='index.php?view=absensiswa&act=tampilabsen&id=$r[kode_kelas]&kd=$r[kode_pelajaran]&idjr=$r[kodejdwl]&tgl=$r[tanggal]&jam=$r[jam_ke]'>Absensi</a>
                            </center>
                        </td>
                      </tr>";
                $no++;
              }
              // Check if form is submitted
            
            }

            // // Gunakan kodejdwl_terakhir di sini
            // $d = mysql_fetch_array(mysql_query("SELECT a.kode_kelas, b.nama_kelas, c.namamatapelajaran, c.kode_pelajaran, d.nama_guru 
            // FROM `rb_jadwal_pelajaran` a 
            // JOIN rb_kelas b ON a.kode_kelas=b.kode_kelas 
            // JOIN rb_mata_pelajaran c ON a.kode_pelajaran=c.kode_pelajaran 
            // JOIN rb_guru d ON a.nip=d.nip 
            // WHERE a.kodejdwl='$kodejdwl_terakhir'")); // Ganti $r[kodejdwl] dengan $kodejdwl_terakhir
            // var_dump($d); // Hapus var_dump jika tidak diperlukan
            // if ($d === false) {
            //     echo "Error: " . mysql_error(); // Menampilkan pesan kesalahan
            // }
            ?>
          </tbody>
          
        </table>

      </div><!-- /.table-responsive -->
    </div><!-- /.box-body -->
  </div>
</div>

<script>
function submitFormWithAlert() {
    // Pesan konfirmasi
    const confirmSubmit = confirm("Apakah Anda yakin ingin mengirimkan peringatan?");
    if (confirmSubmit) {
        // Jika konfirmasi "OK", form akan disubmit
        document.getElementById('pemberitahuan').submit();
        return true;
    }
    // Jika konfirmasi "Cancel", form tidak akan disubmit
    return false;
}
</script>
