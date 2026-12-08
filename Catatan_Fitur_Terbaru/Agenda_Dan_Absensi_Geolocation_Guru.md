# Dokumentasi Fitur: Agenda Kegiatan Guru, Absensi Geolocation & Validasi Poin Penalti

Dokumentasi ini mencakup seluruh fitur terbaru yang dikembangkan pada modul Agenda Kegiatan Guru dan Absensi Geolocation (GPS), meliputi Peta Interaktif Leaflet, Pencarian Lokasi Tempat, Rentang Waktu Multi-Hari & Jam-Menit, serta Penerapan Standar Validasi 7 Poin & Revalidasi Poin Penalti.

---

## 1. Absensi Geolocation (GPS) & Leaflet Map Picker

Fitur ini memvalidasi kehadiran guru berbasis lokasi koordinat GPS secara otomatis. Guru hanya dapat melakukan absensi jika berada di dalam radius yang diizinkan (lokasi sekolah atau lokasi kegiatan luar sekolah).

### A. Lokasi File & Komponen utama
1. **`application/absensi_geolocation_handler.php`** *(File Baru)*:
   - AJAX Endpoint backend yang menerima koordinat GPS (`latitude` & `longitude`) dari browser guru.
   - Menghitung jarak mengggunakan **Rumus Haversine**:
     ```php
     $earth_radius = 6371000; // meter
     $dLat = deg2rad($lat2 - $lat1);
     $dLon = deg2rad($lon2 - $lon1);
     $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
     $c = 2 * atan2(sqrt($a), sqrt(1-$a));
     $distance = $earth_radius * $c; // Jarak dalam meter
     ```
   - Memvalidasi jarak terhadap radius yang ditentukan dan mencatat status `hadir` pada `rb_rekap_absen_guru`.

2. **`application/master_identitas.php` & `application/agenda_kegiatan_guru.php`**:
   - Peta Interaktif **Leaflet OpenStreetMap** dengan pin *Draggable Marker*.
   - Visualisasi lingkaran radius transparan (*Circle Radius Preview*).
   - Tombol *"Gunakan Lokasi Saya"* (*Current Location*).
   - **Kotak Pencarian Tempat (Nominatim Geocoding API)**: Memungkinkan pengguna mencari nama tempat (contoh: `SMK Diponegoro`, `Hotel Borobudur Jakarta`) dan peta akan *auto-zoom* menggeser marker ke lokasi tersebut.

3. **`application/master_guru.php`**:
   - Kolom **Absen Geo** dengan sakelar AJAX Badge (**Aktif** / **Non-aktif**) untuk mengaktifkan kewajiban absensi GPS harian sekolah per guru.

4. **`index.php`**:
   - Skrip perizinan GPS browser, pengunci sesi `$_SESSION['geo_checked_today']`, serta UI dialog modal SweetAlert2.

---

## 2. Rentang Waktu (Multi-Day) & Presisi Jam-Menit Agenda Guru

Memperbarui modul Agenda Kegiatan Guru agar mendukung rentang waktu multi-hari (*Multi-Day Date Range*) serta waktu mulai dan waktu selesai secara presisi menggunakan Jam dan Menit (`datetime-local`).

### A. Perubahan Skema Database & Form Input
- **Kolom `DATETIME`**: Kolom `tanggal` dan `tanggal_selesai` pada `rb_agenda_kegiatan_kurikulum` diubah menjadi `DATETIME`.
- **Form Input `<input type="datetime-local">`**: Mendukung pemilihan Tanggal, Jam, dan Menit (contoh: `01-09-2026 08:30 s/d 03-09-2026 16:30`).

### B. Aturan Absensi Harian Agenda Multi-Hari (Multi-Day Rule)
1. **Wajib Login / Check-In Per-Hari**: Guru peserta agenda tetap diwajibkan melakukan login & check-in GPS pada **setiap hari pelaksanaan kegiatan**.
2. **Sebelum Check-In**: Status kehadiran di Rekap Absensi Guru pada hari tersebut tetap tampil **`-` (strip/dash)**.
3. **Setelah Check-In**: Setelah check-in GPS valid, status kehadiran hari tersebut diperbarui menjadi **`K` (Kegiatan)** dengan warna latar belakang **Cyan** (`rgba(0, 192, 239, 0.2)`).

---

## 3. Standar Validasi 7 Poin & Revalidasi Poin Penalti

Sistem menerapkan 7 Standar Validasi resmi untuk pengoperasian Agenda Kegiatan Guru dan revalidasi poin penalti:

### A. Ringkasan Standar Validasi 7 Poin
1. **Guru Terdaftar dalam Agenda Kegiatan**:
   Mendapatkan pengecualian penuh dari poin penalti alpa mengajar di kelas pada tanggal kegiatan tersebut.
2. **Guru Belum Didaftarkan (Lalu Didaftarkan Kemudian)**:
   Jika Kurikulum menambahkan nama guru ke agenda secara susulan, sistem **otomatis melakukan revalidasi** dan membatalkan/menghapus poin penalti alpa mengajar pada tanggal tersebut.
3. **Perlindungan Poin Pelanggaran Lain (Non-Pembelajaran)**:
   Proses revalidasi **HANYA MENGHAPUS** poin penalti kelalaian agenda mengajar (`id_poin` khusus sistem pembelajaran). Poin pelanggaran lain (kedisiplinan, keterlambatan biasa, atau inputan manual) **TETAP AMAN DAN TIDAK AKAN HILANG**.
   - *Contoh*: Penalti mengajar `-5` -> **DIHAPUS**. Pelanggaran kedisiplinan `-2` -> **TETAP UTUH**.
4. **Validasi Kehadiran Berdasarkan Radius Lokasi**:
   Guru hanya dapat absen kegiatan jika berada di dalam radius lokasi kegiatan. Jika di luar radius, absensi ditolak dan menampilkan alert warning: `Lokasi Tidak Valid! Anda berada di luar radius...`.
5. **Ketentuan Berlaku Khusus Guru Peserta**:
   Pengecualian sanksi dan validasi radius hanya berlaku untuk guru yang terdaftar sebagai peserta agenda. Guru lain tetap mengikuti absensi normal.
6. **Revalidasi Poin Penalti Berbasis Triggers**:
   Revalidasi dipicu saat Admin menyimpan/mengubah agenda (`agenda_kegiatan_guru.php`) dan saat guru/admin membuka dashboard (`fungsi_indotgl.php` & `absensi_siswa_detail.php`).
7. **Kesimpulan Aturan Validasi**:
   - **Guru Terdaftar**: Bebas sanksi mengajar -> Wajib absensi GPS di lokasi kegiatan dalam radius.
   - **Guru Tidak Terdaftar**: Absensi normal -> Kena penalti minus jika tidak mengajar.
   - **Guru Ditambahkan Belakangan**: Revalidasi otomatis -> Sanksi mengajar dibatalkan -> Poin pelanggaran lain tetap utuh.

---

### B. Query Pembersihan Instan Saat Save/Edit Agenda (`application/agenda_kegiatan_guru.php`)
```php
$tgl_m_clean = date('Y-m-d', strtotime($tanggal));
$tgl_s_clean = date('Y-m-d', strtotime($tanggal_selesai));
$poin_m_clean = mysql_fetch_array(mysql_query("SELECT id_poin FROM rb_master_poin_kinerja WHERE tipe_input='Sistem' AND nama_kegiatan LIKE '%Pembelajaran%' LIMIT 1"));
$id_poin_clean = $poin_m_clean ? $poin_m_clean['id_poin'] : 3;

if ($tipe_guru == 'semua') {
    mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE id_poin = '$id_poin_clean' AND DATE(created_at) BETWEEN '$tgl_m_clean' AND '$tgl_s_clean'");
    mysql_query("DELETE FROM rb_rekap_absen_guru WHERE keterangan LIKE 'Auto:%' AND tanggal BETWEEN '$tgl_m_clean' AND '$tgl_s_clean'");
} elseif (isset($_POST['nip_guru']) && is_array($_POST['nip_guru'])) {
    foreach ($_POST['nip_guru'] as $nip_clean) {
        $nip_clean = mysql_real_escape_string($nip_clean);
        mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE nip = '$nip_clean' AND id_poin = '$id_poin_clean' AND DATE(created_at) BETWEEN '$tgl_m_clean' AND '$tgl_s_clean'");
        mysql_query("DELETE FROM rb_rekap_absen_guru WHERE nip = '$nip_clean' AND keterangan LIKE 'Auto:%' AND tanggal BETWEEN '$tgl_m_clean' AND '$tgl_s_clean'");
    }
}
```

### C. Query Pembersihan Pada Dashboard & Rekap (`config/fungsi_indotgl.php` & `absensi_siswa_detail.php`)
```php
if (isset($agenda_kegiatan_dates[$tanggal_cek])) {
    mysql_query("DELETE FROM rb_guru_poin_kinerja WHERE nip='$nip' AND id_poin='$id_poin' AND DATE(created_at)='$tanggal_cek'");
    mysql_query("DELETE FROM rb_rekap_absen_guru WHERE nip='$nip' AND tanggal='$tanggal_cek' AND keterangan LIKE 'Auto:%'");
    continue;
}
```

---
*Dokumentasi Diperbarui pada: 01 September 2026*
