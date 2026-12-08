<?php
include 'config/koneksi.php';
include 'application/arsip/proses_kenaikan_kelas.php';

// Find a Grade XII student for testing
$q = mysql_query("
    SELECT s.nisn, s.status_siswa, s.kode_kelas, k.nama_kelas 
    FROM rb_siswa s 
    JOIN rb_kelas k ON s.kode_kelas = k.kode_kelas 
    WHERE k.nama_kelas LIKE '%XII%' OR k.nama_kelas LIKE '%12%' 
    LIMIT 1
");

$student = mysql_fetch_assoc($q);
if (!$student) {
    die("❌ Tidak ditemukan siswa kelas XII untuk testing!\n");
}

$nisn = $student['nisn'];
$original_status = $student['status_siswa'];
$original_class = $student['kode_kelas'];
echo "Testing Student: {$nisn} (Class: {$student['nama_kelas']}, Original Status: {$original_status})\n";

// Backup existing archive if any
$q_backup = mysql_query("SELECT * FROM rb_riwayat_kelas_siswa WHERE nisn = '$nisn'");
$existing_archive = mysql_fetch_assoc($q_backup);

// Clear any existing archive for clean test
if ($existing_archive) {
    mysql_query("DELETE FROM rb_riwayat_kelas_siswa WHERE nisn = '$nisn'");
    mysql_query("DELETE FROM rb_arsip_rapot WHERE nisn = '$nisn'");
}

try {
    // 1. Simulate graduation update
    $status = 'Lulus';
    
    // Check Grade XII validation logic
    $q_check_class = mysql_query("
        SELECT k.nama_kelas 
        FROM rb_siswa s 
        JOIN rb_kelas k ON s.kode_kelas = k.kode_kelas 
        WHERE s.nisn = '$nisn'
    ");
    $class_info = mysql_fetch_array($q_check_class);
    
    if ($class_info && (stripos($class_info['nama_kelas'], 'XII') !== false || stripos($class_info['nama_kelas'], '12') !== false)) {
        echo "✅ Validasi kelas XII sukses: {$class_info['nama_kelas']}\n";
        
        // Update in rb_siswa
        $up = mysql_query("UPDATE rb_siswa SET status_siswa='Lulus' WHERE nisn='$nisn'");
        if (!$up) {
            throw new Exception("Gagal update status_siswa: " . mysql_error());
        }
        echo "✅ rb_siswa status updated to Lulus\n";
        
        // Archive
        $archived = arsipkan_siswa($nisn, 'System', 'Lulus');
        if (!$archived) {
            throw new Exception("Gagal mengarsipkan siswa");
        }
        echo "✅ arsipkan_siswa() executed successfully\n";
        
        // Verify in DB
        $q_verify_siswa = mysql_query("SELECT status_siswa FROM rb_siswa WHERE nisn = '$nisn'");
        $siswa_ver = mysql_fetch_assoc($q_verify_siswa);
        
        $q_verify_archive = mysql_query("SELECT status FROM rb_riwayat_kelas_siswa WHERE nisn = '$nisn'");
        $archive_ver = mysql_fetch_assoc($q_verify_archive);
        
        if ($siswa_ver['status_siswa'] === 'Lulus' && $archive_ver['status'] === 'Lulus') {
            echo "🎉 SUCCESS: Siswa status is Lulus, and Archive status is Lulus!\n";
        } else {
            throw new Exception("Verifikasi gagal! Siswa Status: {$siswa_ver['status_siswa']}, Archive Status: {$archive_ver['status']}");
        }
        
        // Test idempotency: call again
        echo "Testing Idempotency...\n";
        $archived_again = arsipkan_siswa($nisn, 'System', 'Lulus');
        if ($archived_again) {
            echo "✅ Idempotency test passed (returned true and updated existing record)\n";
        } else {
            throw new Exception("Idempotency test failed!");
        }
        
    } else {
        throw new Exception("Validasi gagal! Siswa tidak terdeteksi sebagai kelas XII");
    }
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
} finally {
    // Restore original state
    mysql_query("UPDATE rb_siswa SET status_siswa='$original_status' WHERE nisn='$nisn'");
    
    // Clear test archives
    mysql_query("DELETE FROM rb_riwayat_kelas_siswa WHERE nisn = '$nisn'");
    mysql_query("DELETE FROM rb_arsip_rapot WHERE nisn = '$nisn'");
    
    // Restore original archive if it existed
    if ($existing_archive) {
        $q_restore = "INSERT INTO rb_riwayat_kelas_siswa 
                      (nisn, id_tahun_akademik, kode_kelas, kode_jurusan, tingkat, nip_wali_kelas, status, tanggal_proses, user_akses) 
                      VALUES 
                      ('{$existing_archive['nisn']}', '{$existing_archive['id_tahun_akademik']}', '{$existing_archive['kode_kelas']}', '{$existing_archive['kode_jurusan']}', '{$existing_archive['tingkat']}', '{$existing_archive['nip_wali_kelas']}', '{$existing_archive['status']}', '{$existing_archive['tanggal_proses']}', '{$existing_archive['user_akses']}')";
        mysql_query($q_restore);
        echo "ℹ️ Original archive record restored.\n";
    }
    echo "ℹ️ Database state cleaned up.\n";
}
?>
