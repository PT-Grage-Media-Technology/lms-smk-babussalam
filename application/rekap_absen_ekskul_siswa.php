<?php
/**
 * Rekap Absen Ekskul per Siswa (per Agenda)
 * Menampilkan riwayat kehadiran siswa berdasarkan agenda pertemuan ekskul
 * Dengan tombol Print dan Export Excel
 */

$nisn = isset($_GET['nisn']) ? mysql_real_escape_string($_GET['nisn']) : '';
$id_ekskul = isset($_GET['id_ekskul']) ? mysql_real_escape_string($_GET['id_ekskul']) : '';

if (empty($nisn) || empty($id_ekskul)) {
    echo "<div class='col-xs-12'><div class='alert alert-danger'>Parameter NISN atau Ekskul tidak ditemukan.</div></div>";
    return;
}

// Ambil data siswa
$qSiswa = mysql_query("SELECT s.*, jk.jenis_kelamin 
                        FROM rb_siswa s
                        LEFT JOIN rb_jenis_kelamin jk ON s.id_jenis_kelamin = jk.id_jenis_kelamin
                        WHERE s.nisn = '$nisn'") or die(mysql_error());
$siswa = mysql_fetch_array($qSiswa);

if (!$siswa) {
    echo "<div class='col-xs-12'><div class='alert alert-danger'>Data siswa tidak ditemukan.</div></div>";
    return;
}

// Ambil nama ekskul
$qEkskul = mysql_fetch_array(mysql_query("SELECT nama_ekstrakulikuler FROM rb_ekstrakulikuler WHERE id_ekstrakulikuler='$id_ekskul'"));
$namaEkskul = $qEkskul['nama_ekstrakulikuler'];

// Ambil NIP pembina dari session
$nip_pembina = mysql_real_escape_string($_SESSION['id']);

// Ambil data jadwal ekskul pembina ini
$qJadwal = mysql_query("SELECT id_jadwal_ekskul FROM rb_jadwal_ekstrakulikuler 
                         WHERE id_pembina='$nip_pembina' AND id_ekstrakulikuler='$id_ekskul'
                         ORDER BY id_jadwal_ekskul DESC LIMIT 1");
$jadwal = mysql_fetch_array($qJadwal);
$id_jadwal = $jadwal ? $jadwal['id_jadwal_ekskul'] : 0;

// Ambil semua agenda ekskul (untuk pembina ini dan ekskul ini)
$qAgenda = mysql_query("SELECT ag.*, ab.kode_kehadiran
                         FROM rb_agenda_ekstrakulikuler ag
                         LEFT JOIN rb_absen_ekstrakulikuler ab 
                            ON ag.id_agenda_ekstrakulikuler = ab.id_agenda_ekstrakulikuler
                            AND ab.nisn = '$nisn'
                         WHERE ag.id_ekstrakulikuler = '$id_ekskul'
                         AND ag.nip_pembina = '$nip_pembina'
                         ORDER BY ag.tanggal ASC, ag.pertemuan ASC") or die(mysql_error());

// Daftar hari Indonesia
$hariList = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];

// Daftar bulan Indonesia
$bulanList = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni',
              '07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];

function tgl_indo_ekskul($tanggal) {
    global $hariList, $bulanList;
    $hari = $hariList[date('l', strtotime($tanggal))];
    $tgl = date('d', strtotime($tanggal));
    $bln = $bulanList[date('m', strtotime($tanggal))];
    $thn = date('Y', strtotime($tanggal));
    return "$hari, $tgl $bln $thn";
}
?>

<style>
    .table-responsive { overflow-x: auto; }
    .info-siswa th { width: 180px; }
    .badge-hadir { background: #00a65a; }
    .badge-sakit { background: #f39c12; }
    .badge-izin { background: #00c0ef; }
    .badge-alpa { background: #dd4b39; }
    .badge-belum { background: #d2d6de; color: #333; }
    @media print {
        .no-print { display: none !important; }
        .content-wrapper { margin-left: 0 !important; }
        .main-sidebar { display: none !important; }
        .main-header { display: none !important; }
        .main-footer { display: none !important; }
        .box { border: none !important; }
    }
</style>

<div class="col-md-12">
    <div class="box box-info">
        <div class="box-header with-border">
            <h3 class="box-title">Rekap Absen Ekskul per Agenda - <strong><?php echo $siswa['nama']; ?></strong></h3>
            <div class="pull-right no-print">
                <a href="index.php?view=master_anggota_ekstrakulikuler" class="btn btn-default btn-sm">
                    <i class="fa fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
        <div class="box-body">
            <!-- Info Siswa -->
            <div class="col-md-6">
                <table class="table table-condensed info-siswa">
                    <tr><th>Nama Siswa</th><td>: <?php echo $siswa['nama']; ?></td></tr>
                    <tr><th>NISN</th><td>: <?php echo $siswa['nisn']; ?></td></tr>
                    <tr><th>Kelas</th><td>: <?php echo $siswa['kode_kelas']; ?></td></tr>
                    <tr><th>Jenis Kelamin</th><td>: <?php echo $siswa['jenis_kelamin']; ?></td></tr>
                    <tr><th>Ekstrakurikuler</th><td>: <?php echo $namaEkskul; ?></td></tr>
                </table>
            </div>

            <!-- Tombol Aksi -->
            <div class="col-md-12 no-print" style="margin-bottom: 15px;">
                <button type="button" class="btn btn-success" onclick="window.print()">
                    <i class="fa fa-print"></i> Print
                </button>
                <a href="export_rekap_absen_ekskul_siswa.php?nisn=<?php echo $nisn; ?>&id_ekskul=<?php echo $id_ekskul; ?>" class="btn btn-primary">
                    <i class="fa fa-file-excel-o"></i> Export Excel
                </a>
            </div>

            <!-- Tabel Rekap per Agenda -->
            <div class="col-md-12">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr style="background: #3c8dbc; color: #fff;">
                                <th style="width:50px; text-align:center;">No</th>
                                <th>Hari dan Tanggal</th>
                                <th style="width:120px; text-align:center;">Pertemuan Ke</th>
                                <th>Materi</th>
                                <th style="width:140px; text-align:center;">Status Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            $totalH = $totalS = $totalI = $totalA = 0;

                            if (mysql_num_rows($qAgenda) > 0) {
                                while ($ag = mysql_fetch_array($qAgenda)) {
                                    $tglIndo = tgl_indo_ekskul($ag['tanggal']);
                                    $kode = $ag['kode_kehadiran'];

                                    // Hitung total
                                    if ($kode == 'H') $totalH++;
                                    elseif ($kode == 'S') $totalS++;
                                    elseif ($kode == 'I') $totalI++;
                                    elseif ($kode == 'A') $totalA++;

                                    // Badge warna
                                    switch ($kode) {
                                        case 'H': $badge = "<span class='badge badge-hadir'>Hadir</span>"; break;
                                        case 'S': $badge = "<span class='badge badge-sakit'>Sakit</span>"; break;
                                        case 'I': $badge = "<span class='badge badge-izin'>Izin</span>"; break;
                                        case 'A': $badge = "<span class='badge badge-alpa'>Alpa</span>"; break;
                                        default:  $badge = "<span class='badge badge-belum'>Belum Absen</span>"; break;
                                    }

                                    echo "<tr>
                                            <td style='text-align:center;'>$no</td>
                                            <td>$tglIndo</td>
                                            <td style='text-align:center;'>Pertemuan {$ag['pertemuan']}</td>
                                            <td>{$ag['materi']}</td>
                                            <td style='text-align:center;'>$badge</td>
                                          </tr>";
                                    $no++;
                                }
                            } else {
                                echo "<tr><td colspan='5' style='text-align:center;'>Belum ada data agenda/absensi untuk siswa ini.</td></tr>";
                            }
                            ?>
                        </tbody>
                        <?php if ($no > 1) { ?>
                        <tfoot>
                            <tr style="font-weight: bold; background: #f5f5f5;">
                                <td colspan="4" style="text-align: right;">Total Kehadiran:</td>
                                <td style="text-align: center;">
                                    <span class="badge badge-hadir">H: <?php echo $totalH; ?></span>
                                    <span class="badge badge-sakit">S: <?php echo $totalS; ?></span>
                                    <span class="badge badge-izin">I: <?php echo $totalI; ?></span>
                                    <span class="badge badge-alpa">A: <?php echo $totalA; ?></span>
                                </td>
                            </tr>
                        </tfoot>
                        <?php } ?>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>
