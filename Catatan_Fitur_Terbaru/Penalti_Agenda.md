# Dokumentasi Fitur: Sanksi Otomatis Kelalaian Agenda Jurnal Mengajar

Fitur ini dibuat untuk memberikan poin kinerja negatif (-5) secara otomatis kepada guru yang membolos atau terlambat membuat Jurnal Mengajar (Agenda) di hari ia memiliki jadwal. Sistem tidak menggunakan server *Cron Job*, melainkan menggunakan metode *Trigger on Login/Dashboard*.

## 1. Lokasi Modifikasi File
Fitur ini memodifikasi 4 file utama:
1. **`config/fungsi_indotgl.php`**: Penambahan fungsi utama `cek_penalti_agenda_bulk($nip)`.
2. **`application/home_guru.php`**: Penambahan pemanggil fungsi (trigger) saat guru membuka halaman.
3. **`application/absensi_siswa.php`**: Penyesuaian batas toleransi pengisian poin manual dari jam 14.00 menjadi jam 16.00 (Jam 4 sore).
4. **`application/journal_guru.php`**: Penghapusan kode insert otomatis yang sebelumnya salah kaprah dan menjadi celah (bug) sistem.

---

## 2. Alur Logika Pengecekan (Step-by-Step)

### Tahap 1: Pemicu (Trigger) Aktif
- **Kapan berjalan?** Setiap kali guru mengakses akun dan membuka halaman *Home/Dashboard* (`home_guru.php`).
- **Batas Pengecekan:** Sistem akan mengecek kalender (melakukan looping) dari **tanggal 1 di bulan yang sedang berjalan** sampai dengan **tanggal hari ini**. 
  *(Contoh: Jika hari ini 15 Agustus, maka sistem mengecek dari tanggal 1 hingga 15 Agustus).*

### Tahap 2: Pencocokan Hari dan Jadwal
- Untuk setiap tanggal yang dicek, fungsi `cek_penalti_agenda()` di `fungsi_indotgl.php` akan mengonversi tanggal menjadi nama hari (Misal: Senin, Selasa).
- Sistem memfilter data dari tabel `rb_jadwal_pelajaran` untuk melihat apakah guru tersebut memiliki jadwal aktif di hari tersebut pada **Tahun Akademik yang Sedang Aktif**.

### Tahap 3: Inspeksi Jurnal
- Jika guru ternyata memiliki jadwal, sistem beralih mengecek tabel `rb_journal_list`.
- Sistem mencari: *"Apakah ada jurnal untuk `kodejdwl` ini pada tanggal ini?"*
- Jika **ADA**, proses pengecekan jadwal tersebut dilewati (guru patuh).
- Jika **TIDAK ADA**, maka dicatat sebagai potensi pelanggaran / kelalaian.

### Tahap 4: Verifikasi Batas Waktu Keterlambatan
Bagi potensi pelanggaran yang ditemukan, sistem mengevaluasi kedaluwarsanya:
- **Telat Hari H (Jam 4 Sore):** Jika tanggal jadwal adalah hari ini, sistem akan melihat jam server. Jika jam menunjukkan pukul **16:00 ke atas**, barulah guru divonis terlambat.
- **Telat Hari-hari Sebelumnya:** Jika tanggal jadwal adalah hari kemarin atau minggu lalu, guru tersebut mutlak divonis terlambat tanpa perlu melihat jam lagi.

### Tahap 5: Pemberian Penalti (Anti Ganda)
- Jika guru divonis terlambat, sistem mengecek ke tabel poin kinerja (`rb_guru_poin_kinerja`).
- Sistem menanamkan penanda khusus di kolom `created_at` menggunakan format `[Tanggal Jadwal] 16:00:00`.
- Jika penalti untuk tanggal tersebut belum ada, sistem mengeksekusi `INSERT` poin bernilai minus (contoh: **-5 Poin**). 
- **Keamanan:** Jika guru berulang kali mereload halaman, atau akhirnya mengisi absen seminggu kemudian, penanda unik ini mencegah sistem memberikan poin penalti yang berlipat ganda untuk jadwal yang sama di hari yang sama.

---
*Catatan awal dibuat pada: 01 Agustus 2026*
