<?php
$poin_ku = mysql_fetch_array(mysql_query("SELECT SUM(nilai_poin) as total_poin FROM rb_guru_poin_kinerja WHERE nip = '$_SESSION[id]'"));
$total_poin = isset($poin_ku['total_poin']) ? (int)$poin_ku['total_poin'] : 0;

// Ambil tahun akademik yang terbaru
$tahun = mysql_query("SELECT * FROM rb_tahun_akademik ORDER BY id_tahun_akademik DESC");
$tahun_terbaru = mysql_fetch_array($tahun);
mysql_data_seek($tahun, 0);

$tahun_dipilih = isset($_GET['tahun']) ? $_GET['tahun'] : $tahun_terbaru['id_tahun_akademik'];

$nama_tahun_dipilih = '';
while ($k = mysql_fetch_array($tahun)) {
    if ($tahun_dipilih == $k['id_tahun_akademik']) {
        $nama_tahun_dipilih = $k['nama_tahun'];
    }
}
mysql_data_seek($tahun, 0);

// Cek penalti agenda untuk bulan ini berjalan
if (function_exists('cek_penalti_agenda_bulk')) {
    cek_penalti_agenda_bulk($_SESSION['id'], $tahun_dipilih);
}
?>

<style>
.guru-hero-card {
    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
    color: #fff;
    border-radius: 12px;
    padding: 20px 25px;
    margin-bottom: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
}
.guru-hero-info h3 {
    margin: 0 0 5px 0;
    font-weight: 700;
    font-size: 22px;
}
.guru-hero-info p {
    margin: 0;
    opacity: 0.9;
    font-size: 14px;
}
.guru-badge-poin {
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(5px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    border-radius: 10px;
    padding: 10px 20px;
    text-align: center;
    min-width: 140px;
}
.guru-badge-poin .poin-num {
    font-size: 26px;
    font-weight: 800;
    line-height: 1.1;
    color: #ffd700;
}
.guru-badge-poin .poin-label {
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.box-modern {
    border-radius: 10px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    border: none;
    background: #fff;
    margin-bottom: 25px;
}
.box-modern .box-header {
    border-bottom: 1px solid #f0f0f0;
    padding: 15px 20px;
    background: #fafafa;
    border-top-left-radius: 10px;
    border-top-right-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}
.box-modern .box-title {
    font-weight: 700;
    font-size: 16px;
    color: #333;
    margin: 0;
}
.sub-hari-row {
    background-color: #f8f9fa !important;
}
.sub-hari-badge {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
    background-color: #e9ecef;
    color: #495057;
}
.btn-action-group .btn {
    margin-bottom: 3px;
    border-radius: 5px;
    font-weight: 600;
}
</style>

<!-- Banner Poin Kinerja Guru Modern -->
<div class="col-xs-12">
    <div class="guru-hero-card">
        <div class="guru-hero-info">
            <h3><i class="fa fa-star" style="color: #ffd700;"></i> Poin Kinerja Guru</h3>
            <p>Selamat datang di Panel LMS. Pantau terus poin kehadiran dan kinerja pengajaran Anda secara real-time.</p>
        </div>
        <div class="guru-badge-poin">
            <div class="poin-num"><?php echo $total_poin; ?></div>
            <div class="poin-label">Total Poin Saat Ini</div>
        </div>
    </div>
</div>

<?php
// Cek apakah guru terdaftar di Agenda Kegiatan hari ini dan sudah absen
$tgl_today_banner = date('Y-m-d');
$q_ag_home = mysql_query("SELECT a.nama_kegiatan FROM rb_agenda_kegiatan_kurikulum a 
                          LEFT JOIN rb_agenda_kegiatan_kurikulum_guru b ON a.id_agenda = b.id_agenda_kegiatan 
                          WHERE '$tgl_today_banner' BETWEEN a.tanggal AND COALESCE(NULLIF(a.tanggal_selesai, '0000-00-00'), a.tanggal) 
                          AND (a.tipe_guru='semua' OR b.nip='$_SESSION[id]') LIMIT 1");
if ($q_ag_home && mysql_num_rows($q_ag_home) > 0) {
    $ag_info = mysql_fetch_assoc($q_ag_home);
    $cek_absen_home = mysql_query("SELECT id_absensi FROM rb_rekap_absen_guru WHERE nip='$_SESSION[id]' AND tanggal='$tgl_today_banner'");
    if ($cek_absen_home && mysql_num_rows($cek_absen_home) > 0) {
        echo "<div class='col-xs-12'>
            <div class='alert alert-success alert-dismissible' style='border-radius:8px;'>
                <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
                <h4><i class='icon fa fa-check-circle'></i> Status Absensi Kegiatan</h4>
                Selamat! Anda telah terdaftar dan <strong>berhasil melakukan absensi</strong> untuk kegiatan: <strong>" . htmlspecialchars($ag_info['nama_kegiatan']) . "</strong>.
            </div>
        </div>";
    } else if (isset($_SESSION['geo_location_valid_today']) && $_SESSION['geo_location_valid_today'] == $tgl_today_banner) {
        echo "<div class='col-xs-12'>
            <div class='alert alert-warning alert-dismissible' style='border-radius:8px;'>
                <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
                <h4><i class='icon fa fa-warning'></i> Presensi Kehadiran Guru Pending!</h4>
                Lokasi GPS Anda sudah valid di area kegiatan <strong>" . htmlspecialchars($ag_info['nama_kegiatan']) . "</strong>.<br>
                Harap <strong>lakukan Absensi Kegiatan Siswa</strong> terlebih dahulu agar presensi kehadiran Anda terhitung!
                <div style='margin-top: 10px;'>
                    <a href='index.php?view=absensi_kegiatan_siswa' class='btn btn-default btn-xs' style='color:#333; font-weight:bold;'><i class='fa fa-pencil-square-o'></i> Isi Absensi Siswa Sekarang</a>
                </div>
            </div>
        </div>";
    }
}
?>

<!-- BOX 1: Jadwal Piket Mingguan Anda -->
<div class="col-xs-12">
    <div class="box box-modern">
        <div class="box-header">
            <h3 class="box-title"><i class="fa fa-calendar-check-o text-primary"></i> Jadwal Piket Mingguan Anda</h3>
            <form class='form-inline pull-right' action='' method='GET' style="margin:0;">
                <input type="hidden" name="view" value="jadwalguru">
                <select name='tahun' class="form-control input-sm" style='border-radius:5px;' onchange='this.form.submit()'>
                    <option value=''>- Pilih Tahun Akademik -</option>
                    <?php
                    while ($k = mysql_fetch_array($tahun)) {
                        $selected = ($tahun_dipilih == $k['id_tahun_akademik']) ? 'selected' : '';
                        echo "<option value='{$k['id_tahun_akademik']}' $selected>{$k['nama_tahun']}</option>";
                    }
                    mysql_data_seek($tahun, 0); // reset pointer
                    ?>
                </select>
            </form>
        </div>
        <div class="box-body" style="padding: 15px;">
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead style="background-color: #f1f3f5;">
                        <tr>
                            <th style='width:30px; text-align:center;'>No</th>
                            <th>NIP</th>
                            <th>Hari</th>
                            <th>Guru Piket</th>
                            <th style='width:120px; text-align:center;'>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $tampil_piket = mysql_query("SELECT * FROM rb_jadwal_guru_piket a 
                       JOIN rb_guru b ON a.nip=b.nip 
                       WHERE a.nip = '$_SESSION[id]'");

                        $no = 1;
                        if (mysql_num_rows($tampil_piket) > 0) {
                            while ($r = mysql_fetch_array($tampil_piket)) {
                                echo "<tr>
                                <td style='text-align:center;'>$no</td>
                                <td><code>$r[nip]</code></td>
                                <td><span class='label label-info'>$r[hari]</span></td>
                                <td><b>$r[nama_guru]</b></td>
                                <td style='text-align:center;'>
                                    <a href='index.php?view=absensiguru&act=agenda' class='btn btn-info btn-xs' style='border-radius:4px;'><i class='glyphicon glyphicon-edit'></i> Isi Agenda</a>
                                </td>
                                </tr>";
                                $no++;
                            }
                        } else {
                            echo "<tr><td colspan='5' style='text-align:center; color:#999;'>Tidak ada jadwal piket</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- BOX 2: Jadwal Mengajar Anda -->
<div class="col-xs-12">
    <div class="box box-modern">
        <div class="box-header">
            <h3 class="box-title"><i class="fa fa-book text-success"></i> Jadwal Mengajar Anda (<?php echo htmlspecialchars($nama_tahun_dipilih); ?>)</h3>
            <form class='form-inline pull-right' action='' method='GET' style="margin:0;">
                <input type="hidden" name="view" value="jadwalguru">
                <select name='tahun' class="form-control input-sm" style='border-radius:5px;' onchange='this.form.submit()'>
                    <option value=''>- Pilih Tahun Akademik -</option>
                    <?php
                    while ($k = mysql_fetch_array($tahun)) {
                        $selected = ($tahun_dipilih == $k['id_tahun_akademik']) ? 'selected' : '';
                        echo "<option value='{$k['id_tahun_akademik']}' $selected>{$k['nama_tahun']}</option>";
                    }
                    mysql_data_seek($tahun, 0); // reset pointer
                    ?>
                </select>
            </form>
        </div>
        <div class="box-body" style="padding: 15px;">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead style="background-color: #f1f3f5;">
                        <tr>
                            <th style='width:30px; text-align:center;'>No</th>
                            <th>Mata Pelajaran</th>
                            <th>Kelas</th>
                            <th>Guru Pengampu</th>
                            <th>Tahun</th>
                            <th style='width:80px; text-align:center;'>KKTP</th>
                            <th style='width:320px; text-align:center;'>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $tampil = mysql_query("SELECT a.*, e.nama_kelas, b.namamatapelajaran, b.kode_pelajaran, c.nama_guru, t.nama_tahun 
                        FROM rb_jadwal_pelajaran a 
                        JOIN rb_mata_pelajaran b ON a.kode_pelajaran=b.kode_pelajaran
                        JOIN rb_guru c ON a.nip=c.nip 
                        JOIN rb_tahun_akademik t ON a.id_tahun_akademik=t.id_tahun_akademik 
                        JOIN rb_kelas e ON a.kode_kelas=e.kode_kelas 
                        WHERE a.nip='$_SESSION[id]' AND a.id_tahun_akademik='$tahun_dipilih' 
                        ORDER BY a.hari DESC");

                    $no = 1;
                    while ($r = mysql_fetch_array($tampil)) {
                        // Gunakan LEFT JOIN agar jadwal tetap muncul meski kode_ruangan kosong / 0
                        $jadwal_hari = mysql_query("SELECT a.*, d.nama_ruangan FROM rb_jadwal_hari_pelajaran a
                                                    LEFT JOIN rb_ruangan d ON a.kode_ruangan=d.kode_ruangan
                                                    WHERE a.kodejdwl='$r[kodejdwl]'");

                        echo "<tr style='background-color:#ffffff;'>
                        <td style='text-align:center;'>$no</td>
                        <td><b>$r[namamatapelajaran]</b></td>
                        <td><span class='label label-default'>$r[nama_kelas]</span></td>
                        <td>$r[nama_guru]</td>
                        <td>$r[nama_tahun]</td>
                        <td style='text-align:center;'>
                            <form method='POST' action='' class='kktp-inline-form' style='margin:0;'>
                                <input type='hidden' name='kodejdwl' value='$r[kodejdwl]'>
                                <input style='width:55px; text-align:center; border:1px solid #ccc; border-radius:4px; padding:2px;' name='kktp' type='number' value='$r[kktp]' onchange='submitFormWithAlert(this)'/>   
                            </form>
                        </td>
                        <td class='btn-action-group' style='text-align:center;'>
                            <a class='btn btn-success btn-xs' href='index.php?view=journalguru&act=lihat&id=$r[kodejdwl]&tahun=$r[id_tahun_akademik]&kode_kelas=$r[kode_kelas]'>
                               <i class='fa fa-book'></i> Agenda Mengajar
                            </a>";
                        $bulanNow = date('m');
                        $tahunNow = date('Y');
                        echo " <a class='btn btn-info btn-xs' href='index.php?view=rekapabsensiswa_hari_mengajar&act=tampilabsen&id={$r['kode_kelas']}&jdwl={$r['kodejdwl']}&tahun={$r['id_tahun_akademik']}&kode_kelas={$r['kode_kelas']}&kd={$r['kode_pelajaran']}&bulan=$bulanNow&tahun=$tahunNow'>
                            <i class='fa fa-clock-o'></i> Rekap Jam Mengajar
                        </a>";
                        echo " <a class='btn btn-primary btn-xs' href='index.php?view=raport&act=siswa&jdwl=$r[kodejdwl]&kd=$r[kode_pelajaran]&id=$r[kode_kelas]&tahun=$r[id_tahun_akademik]'>
                            <i class='fa fa-calculator'></i> Nilai Raport
                        </a>
                        </td>
                        </tr>";

                        if ($jadwal_hari && mysql_num_rows($jadwal_hari) > 0) {
                            while ($j = mysql_fetch_array($jadwal_hari)) {
                                $nama_ruangan_view = !empty($j['nama_ruangan']) ? $j['nama_ruangan'] : '-';
                                echo "<tr class='sub-hari-row'>
                                    <td style='text-align:center; color:#999;'><i class='fa fa-level-up fa-rotate-90'></i></td>
                                    <td><span class='label label-primary'>$j[hari]</span></td>
                                    <td colspan='2'><small><b>Mulai:</b> $j[jam_mulai] &nbsp;|&nbsp; <b>Selesai:</b> $j[jam_selesai]</small></td>
                                    <td colspan='3'><small><b>Ruangan:</b> $nama_ruangan_view</small></td>
                                </tr>";
                            }
                        }
                        $no++;
                    }
                    ?>
                    </tbody>
                </table>
            </div>
            
            <?php
            if (isset($_POST['kktp'])) {
                $coba = mysql_query("UPDATE rb_jadwal_pelajaran SET kktp='{$_POST['kktp']}' WHERE kodejdwl='{$_POST['kodejdwl']}'");
                echo "<script>history.back();</script>";
            }
            ?>
        </div>
    </div>
</div>

<script>
function submitFormWithAlert(selectElement) {
    const selectedValue = selectElement.value;
    if (selectedValue) {
        const confirmSubmit = confirm(`Apakah Anda yakin ingin memberikan KKTP ${selectedValue}?`);
        if (confirmSubmit) {
            selectElement.form.submit();
        }
    }
}
</script>