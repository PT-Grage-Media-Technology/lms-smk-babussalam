<?php
session_start();
include "config/koneksi.php";
include "config/fungsi_indotgl.php";

// Mock session
$nip = '1819.111.13'; // NIP Pak Ade Gunawan
if (isset($_GET['nip'])) $nip = $_GET['nip'];
$id_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '20271';

echo "Testing Cron for NIP: $nip, Tahun: $id_tahun<br>";

$tanggal_cek = date('Y-m-d');
echo "Tanggal Cek: $tanggal_cek<br>";

// Dapatkan nama hari
$timestamp = strtotime($tanggal_cek);
$hari_inggris = date('l', $timestamp);
$hari_indonesia = '';
switch($hari_inggris) {
    case 'Monday': $hari_indonesia = 'Senin'; break;
    case 'Tuesday': $hari_indonesia = 'Selasa'; break;
    case 'Wednesday': $hari_indonesia = 'Rabu'; break;
    case 'Thursday': $hari_indonesia = 'Kamis'; break;
    case 'Friday': $hari_indonesia = 'Jumat'; break;
    case 'Saturday': $hari_indonesia = 'Sabtu'; break;
    case 'Sunday': $hari_indonesia = 'Minggu'; break;
}
echo "Hari: $hari_indonesia<br>";

$q_jadwal = mysql_query("SELECT a.kodejdwl, a.hari as hari_utama, b.hari as hari_sub 
                         FROM rb_jadwal_pelajaran a 
                         LEFT JOIN rb_jadwal_hari_pelajaran b ON a.kodejdwl = b.kodejdwl
                         WHERE a.nip='$nip' 
                         AND a.id_tahun_akademik='$id_tahun' 
                         AND a.aktif='Ya'
                         AND (a.hari='$hari_indonesia' OR b.hari='$hari_indonesia')");

echo "Error jadwal: " . mysql_error() . "<br>";
echo "Jumlah Jadwal Ditemukan: " . mysql_num_rows($q_jadwal) . "<br>";

$missed_count = 0;
while ($jadwal = mysql_fetch_array($q_jadwal)) {
    $kodejdwl = $jadwal['kodejdwl'];
    echo "Cek Jadwal: $kodejdwl (Hari Utama: $jadwal[hari_utama], Hari Sub: $jadwal[hari_sub])<br>";

    $q_jurnal = mysql_query("SELECT id_journal FROM rb_journal_list 
                             WHERE kodejdwl='$kodejdwl' AND tanggal='$tanggal_cek'");
    $ada_jurnal = mysql_num_rows($q_jurnal);
    echo "- Ada Jurnal: $ada_jurnal<br>";

    if ($ada_jurnal == 0) {
        $missed_count++;
    }
}

echo "Total Missed: $missed_count<br>";

// Cek agenda kegiatan kurikulum
$cekAgendaKeg = mysql_fetch_array(mysql_query("SELECT a.nama_kegiatan FROM rb_agenda_kegiatan_kurikulum a 
                                               LEFT JOIN rb_agenda_kegiatan_kurikulum_guru b ON a.id_agenda = b.id_agenda_kegiatan 
                                               WHERE a.tanggal='$tanggal_cek' 
                                               AND (a.tipe_guru='semua' OR b.nip='$nip') LIMIT 1"));
if ($cekAgendaKeg) {
    echo "Skipped: Guru has curriculum agenda: " . $cekAgendaKeg['nama_kegiatan'] . "<br>";
    $missed_count = 0; // Prevent penalty insertion below
}

if ($missed_count > 0) {
    $is_late = false;
    $today = date('Y-m-d');
    
    if ($tanggal_cek < $today) {
        $is_late = true;
    } else if ($tanggal_cek == $today) {
        if ((int)date('H') >= 16) {
            $is_late = true;
        }
    }

    echo "Is Late: " . ($is_late ? 'Yes' : 'No') . "<br>";

    if ($is_late) {
        $created_at_marker = $tanggal_cek . ' 16:00:00';
        $q_cek_penalti = mysql_query("SELECT id FROM rb_guru_poin_kinerja 
                                      WHERE nip='$nip' AND id_poin='3' 
                                      AND DATE(created_at)='$tanggal_cek'");
        echo "Error cek penalti: " . mysql_error() . "<br>";
        $sudah_ada = mysql_num_rows($q_cek_penalti);
        echo "Sudah Ada Penalti: $sudah_ada<br>";
        
        if ($sudah_ada == 0) {
            $q_insert = "INSERT INTO rb_guru_poin_kinerja 
                         (nip, id_poin, nilai_poin, id_tahun_akademik, id_journal, created_at) 
                         VALUES ('$nip', '3', '-5', '$id_tahun', 0, '$created_at_marker')";
            echo "Query Insert: $q_insert<br>";
            mysql_query($q_insert);
            echo "Error Insert: " . mysql_error() . "<br>";
        }
    }
}
?>
