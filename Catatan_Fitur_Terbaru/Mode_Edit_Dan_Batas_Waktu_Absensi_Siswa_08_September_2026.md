# Dokumentasi Fitur: Mode Edit & Pembatasan Waktu Absensi Kegiatan Siswa

**Tanggal Dibuat:** 08 September 2026  
**Modul Terkait:** `application/absensi_kegiatan_siswa.php`, `application/absensi_geolocation_handler.php`, `config/fungsi_indotgl.php`

---

## 1. Ringkasan Fitur & Perubahan Perilaku Sistem

Dokumentasi ini mencatat pengembangan terbaru pada modul **Absensi Kegiatan Siswa** yang diselesaikan pada tanggal **08 September 2026**, meliputi alur konfirmasi pengeditan data, batas waktu penginputan/pengeditan, serta optimisasi query database.

---

## 2. Rincian Fitur Utama

### A. Tampilan Default Read-Only (Form Terkunci)
- **Perilaku Awal:** Ketika guru atau tim kurikulum membuka form absensi agenda yang **sudah pernah disimpan**, sistem secara otomatis menampilkannya dalam mode **Read-Only (Terkunci)**.
- **Tujuan Security & UI:** Mencegah pengubahan atau pembaruan status kehadiran siswa secara tidak sengaja (*accidental edit*).
- **Elemen UI:** Elemen `<select name="kehadiran[]">` pada tabel siswa diberi atribut `disabled="disabled"`.

---

### B. Tombol "Edit Absen Siswa" & Pop-up SweetAlert
- **Posisi Tombol:** Tombol **Edit Absen Siswa** (`#btnBukaEditAbsen`) ditempatkan di bagian kanan bawah tabel siswa (`box-footer`).
- **Konfirmasi Interaktif:** Klik pada tombol ini tidak langsung mengubah data, melainkan memunculkan dialog konfirmasi SweetAlert2:
  - **Judul:** *"Edit Data Absensi Siswa?"*
  - **Pesan:** *"Apakah Anda yakin ingin membuka mode edit untuk mengubah data kehadiran siswa pada agenda ini?"*
- **Aksi URL:** Jika disetujui, halaman dialihkan ke `index.php?view=absensi_kegiatan_siswa&id_agenda=...&kode_kelas=...&mode=edit` di mana seluruh dropdown pilihan kehadiran dapat diubah.

---

### C. Pembatasan Jam Pengeditan (Maksimal Pukul 16:00 WIB)
- **Aturan Batas Waktu:** Pengeditan dan pembaruan data absensi kegiatan siswa **hanya diizinkan sebelum pukul 16:00 WIB** pada hari H kegiatan.
- **Proteksi Tampilan (Client-Side):**
  - Jika waktu sistem menunjukkan pukul 16:00 WIB atau lebih, tombol pengeditan berubah menjadi `Edit Absen Siswa (Waktu Berakhir)` (`#btnEditExpired`).
  - Mengklik tombol tersebut akan menampilkan pop-up peringatan SweetAlert: *"Batas Waktu Edit Berakhir! Pengeditan absensi siswa hanya dapat dilakukan sebelum jam 16:00 WIB."*
- **Proteksi Backend (Server-Side Guard):**
  - Pada skrip `application/absensi_kegiatan_siswa.php`, dilakukan validasi jam server `$current_hour_post = (int)date('H')`.
  - Jika permintaan `POST` penyimpanan dieksekusi pada/setelah jam 16:00 WIB untuk data yang sudah ada, server memblokir query `UPDATE` dan memunculkan notifikasi peringatan.

---

### D. Optimisasi Query & Anti-Duplikasi Update
- **Memory Mapping (`$existing_map`):** Seluruh data absensi siswa pada agenda tersebut di-fetch dalam 1 kali query ke dalam array memori PHP.
- **Selective UPDATE:** Query `UPDATE` ke database `rb_absensi_kegiatan_siswa` **hanya dijalankan jika status kehadiran siswa benar-benar berubah** (misal dari Hadir menjadi Sakit/Izin/Alpha). Jika status kehadiran tetap sama, query `UPDATE` dilewati untuk meringankan beban server.

---

### E. Alur Wajib Absensi Siswa & Pencatatan Presensi Guru
- **Syarat Terhitung:** Presensi fisik Geolocation guru pada agenda tidak langsung terhitung `H` sampai absensi kegiatan siswa berhasil disimpan.
- **Pencatatan Otomatis:** Setelah absensi siswa disimpan, sistem secara otomatis menerbitkan record presensi guru ke tabel `rb_rekap_absen_guru` dan `rb_absensi_kegiatan_guru`.

---

## 3. Ringkasan File Kode yang Diperbarui

1. **`application/absensi_kegiatan_siswa.php`**: Penambahan logika `$is_allow_edit_time`, server-side POST guard jam 16:00, Read-Only default view, tombol `#btnBukaEditAbsen` & `#btnEditExpired`, SweetAlert dialog, serta selective UPDATE batching.
2. **`config/fungsi_indotgl.php`**: Penyesuaian batas toleransi jam pengisian agenda penalti dari jam 7 pagi menjadi jam 16:00 WIB.
