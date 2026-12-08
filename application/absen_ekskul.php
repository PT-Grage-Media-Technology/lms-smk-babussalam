<?php
$id_agenda = isset($_GET['id_agenda']) ? $_GET['id_agenda'] : '';

// Ambil data agenda
$agenda = mysql_fetch_array(mysql_query("SELECT a.*, b.nama_ekstrakulikuler, c.nama_guru, d.id_jadwal_ekstrakulikuler, d.id_ekstrakulikuler as jadwal_id_ekskul
                                         FROM rb_agenda_ekstrakulikuler a 
                                         JOIN rb_ekstrakulikuler b ON a.id_ekstrakulikuler=b.id_ekstrakulikuler
                                         JOIN rb_guru c ON a.nip_pembina=c.nip
                                         JOIN rb_jadwal_ekstrakulikuler d ON a.id_jadwal_ekstrakulikuler=d.id_jadwal_ekstrakulikuler
                                         WHERE a.id_agenda_ekstrakulikuler='$id_agenda'"));

if (!$agenda) {
    echo "<div class='col-xs-12'><div class='alert alert-danger'>Data agenda tidak ditemukan.</div></div>";
    return;
}

// Pengecekan akses
if ($_SESSION['id'] != $agenda['nip_pembina'] && $_SESSION['level'] != 'kepala' && $_SESSION['level'] != 'superuser' && $_SESSION['level'] != 'admin') {
    echo "<script>
            alert('Anda tidak memiliki akses ke halaman ini.');
            history.back();
          </script>";
    exit;
}

// Ambil tahun akademik aktif
$tahun_akademik_fetch = mysql_fetch_array(mysql_query("SELECT * FROM rb_tahun_akademik WHERE aktif='Ya' ORDER BY id_tahun_akademik DESC LIMIT 1"));
$tahun_akademik = $tahun_akademik_fetch['id_tahun_akademik'];

// Proses simpan absensi
if (isset($_POST['simpan_absen'])) {
    $jml_data = count($_POST['nisn']);
    $nisn_arr = $_POST['nisn'];
    $kehadiran_arr = $_POST['kehadiran'];

    for ($i = 1; $i <= $jml_data; $i++) {
        $nisn_val = mysql_real_escape_string($nisn_arr[$i]);
        $kehadiran_val = mysql_real_escape_string($kehadiran_arr[$i]);

        // Cek apakah sudah ada data absensi untuk siswa ini pada agenda ini
        $cek = mysql_query("SELECT * FROM rb_absen_ekstrakulikuler 
                            WHERE id_jadwal_ekstrakulikuler='" . mysql_real_escape_string($agenda['id_jadwal_ekstrakulikuler']) . "' 
                            AND id_agenda_ekstrakulikuler='" . mysql_real_escape_string($id_agenda) . "' 
                            AND nisn='$nisn_val'
                            AND tanggal='" . mysql_real_escape_string($agenda['tanggal']) . "'");
        $total = mysql_num_rows($cek);

        if ($total >= 1) {
            // Update
            mysql_query("UPDATE rb_absen_ekstrakulikuler 
                         SET kode_kehadiran='$kehadiran_val'
                         WHERE id_jadwal_ekstrakulikuler='" . mysql_real_escape_string($agenda['id_jadwal_ekstrakulikuler']) . "'
                         AND id_agenda_ekstrakulikuler='" . mysql_real_escape_string($id_agenda) . "'
                         AND nisn='$nisn_val'
                         AND tanggal='" . mysql_real_escape_string($agenda['tanggal']) . "'");
        } else {
            // Insert
            mysql_query("INSERT INTO rb_absen_ekstrakulikuler 
                            (id_jadwal_ekstrakulikuler, id_agenda_ekstrakulikuler, nisn, kode_kehadiran, tanggal, id_tahun_akademik, created_at, updated_at)
                         VALUES 
                            ('" . mysql_real_escape_string($agenda['id_jadwal_ekstrakulikuler']) . "',
                             '" . mysql_real_escape_string($id_agenda) . "',
                             '$nisn_val',
                             '$kehadiran_val',
                             '" . mysql_real_escape_string($agenda['tanggal']) . "',
                             '" . mysql_real_escape_string($tahun_akademik) . "',
                             NOW(),
                             NOW())") or die("MySQL Error: " . mysql_error());
        }
    }

    echo "<script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: 'Data absensi berhasil disimpan!',
            confirmButtonColor: '#00a65a',
            confirmButtonText: 'OK'
        }).then(function() {
            document.location='index.php?view=absen_ekskul&id_agenda=$id_agenda';
        });
    });
    </script>";
}

// ==================== TAMPILAN ====================
echo "
<div class='col-md-12'>
    <div class='box box-info'>
        <div class='box-header with-border'>
            <h3 class='box-title'>Data Absensi Ekstrakurikuler Pada : <b style='color:red'>" . tgl_indo($agenda['tanggal']) . "</b></h3>
        </div>
        <div class='box-body mb-3'>
            <div class='col-md-12'>
                <div class='table-responsive'>
                    <table class='table table-condensed table-hover'>
                        <tbody>
                            <tr>
                                <th width='150px' scope='row'>Ekstrakurikuler</th>
                                <td>$agenda[nama_ekstrakulikuler]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Pembina</th>
                                <td>$agenda[nama_guru]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Tujuan Pembelajaran</th>
                                <td>$agenda[tujuan_pembelajaran]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Materi</th>
                                <td>$agenda[materi]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Pertemuan Ke-</th>
                                <td>$agenda[pertemuan]</td>
                            </tr>
                            <tr>
                                <th scope='row'>Jam</th>
                                <td>" . substr($agenda['jam_mulai'], 0, 5) . " - " . substr($agenda['jam_selesai'], 0, 5) . " WIB</td>
                            </tr>
                        </tbody>
                    </table>
                    <a href='index.php?view=agenda_ekskul&id=$agenda[id_jadwal_ekstrakulikuler]' class='btn btn-default btn-sm'><span class='glyphicon glyphicon-arrow-left'></span> Kembali ke Agenda</a>
                </div>
            </div>
        </div>
        <form id='formAbsenEkskul' method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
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
        </tr>
      </thead>
      <tbody>
";

$no = 1;

// Ambil anggota ekstrakulikuler berdasarkan id_ekstrakulikuler, join dengan rb_siswa
$tampil = mysql_query("SELECT s.*, jk.jenis_kelamin 
                       FROM rb_anggota_ekstrakulikuler ae 
                       JOIN rb_siswa s ON ae.nisn=s.nisn
                       JOIN rb_jenis_kelamin jk ON s.id_jenis_kelamin=jk.id_jenis_kelamin
                       WHERE ae.id_ekstrakulikuler='" . mysql_real_escape_string($agenda['id_ekstrakulikuler']) . "'
                       AND s.status_siswa='Aktif'
                       ORDER BY s.nama ASC");

if (!$tampil || mysql_num_rows($tampil) == 0) {
    echo "<tr><td colspan='6' style='text-align:center;'>Tidak ada anggota terdaftar untuk ekstrakurikuler ini.</td></tr>";
} else {
    while ($r = mysql_fetch_array($tampil)) {
        // Cek data absen yang sudah ada
        $a = mysql_fetch_array(mysql_query("SELECT * FROM rb_absen_ekstrakulikuler 
                                            WHERE id_jadwal_ekstrakulikuler='" . mysql_real_escape_string($agenda['id_jadwal_ekstrakulikuler']) . "' 
                                            AND id_agenda_ekstrakulikuler='" . mysql_real_escape_string($id_agenda) . "' 
                                            AND nisn='" . mysql_real_escape_string($r['nisn']) . "'
                                            AND tanggal='" . mysql_real_escape_string($agenda['tanggal']) . "'"));

        echo "<tr>
                <td>$no</td>
                <td>$r[nipd]</td>
                <td>$r[nisn]
                    <input type='hidden' value='$r[nisn]' name='nisn[$no]'>
                </td>
                <td>" . ($r['id_jenis_kelamin'] == 1 ? 'L' : 'P') . "</td>
                <td style='position: sticky; left: 0; background: #fff; z-index: 9;'>$r[nama]</td>
                <td style='position: sticky; left: 150px; background: #fff; z-index: 8;'>
                    <select style='width:100px;' name='kehadiran[$no]' class='form-control'>";

        // Opsi kehadiran: H, S, I, A
        $kehadiran_options = array(
            'H' => 'Hadir',
            'S' => 'Sakit',
            'I' => 'Izin',
            'A' => 'Alpha'
        );

        foreach ($kehadiran_options as $kode => $nama) {
            $selected = (isset($a['kode_kehadiran']) && $a['kode_kehadiran'] == $kode) ? 'selected' : '';
            echo "<option value='$kode' $selected>$nama</option>";
        }

        echo "      </select>
                </td>
              </tr>";
        $no++;
    }
}

echo "</tbody></table></div></div>";

// Tombol simpan (hanya jika bukan kepala sekolah)
if ($_SESSION['level'] != 'kepala') {
    echo "
        <div class='box-footer'>
            <button type='button' id='btnSimpanAbsen' class='btn btn-info pull-right'>Simpan Absensi</button>
        </div>";
}

echo "
    </form>
  </div>
</div>";
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
var checkJquery2 = setInterval(function() {
    if (window.Swal) {
        clearInterval(checkJquery2);
        var btn = document.getElementById('btnSimpanAbsen');
        if (btn) {
            btn.addEventListener('click', function() {
                Swal.fire({
                    title: 'Konfirmasi',
                    text: 'Apakah Anda yakin ingin menyimpan data absensi?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#00c0ef',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Ya, Simpan!',
                    cancelButtonText: 'Batal'
                }).then(function(result) {
                    if (result.isConfirmed) {
                        // Tambahkan hidden input agar PHP tahu tombol diklik
                        var hiddenInput = document.createElement('input');
                        hiddenInput.type = 'hidden';
                        hiddenInput.name = 'simpan_absen';
                        hiddenInput.value = '1';
                        document.getElementById('formAbsenEkskul').appendChild(hiddenInput);
                        document.getElementById('formAbsenEkskul').submit();
                    }
                });
            });
        }
    }
}, 100);
</script>
