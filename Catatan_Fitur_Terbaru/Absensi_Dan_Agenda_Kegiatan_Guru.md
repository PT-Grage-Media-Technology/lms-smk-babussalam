# Dokumentasi Fitur & Pembaruan Terkini: Agenda & Absensi Kegiatan Guru/Siswa

Dokumentasi ini mencatat daftar fitur baru, penataan ulang UI, penambahan tabel/kolom database, serta skema integrasi pada LMS SMK Diponegoro.

---

## 🚀 Ringkasan Fitur-Fitur Terbaru

### 1. Presensi Geolocation Guru ke Tabel Kegiatan (`rb_absensi_kegiatan_guru`)
- **Fungsi:** Menyimpan riwayat presensi kehadiran fisik guru saat berada di lokasi agenda kegiatan yang valid secara otomatis via GPS HP/perangkat.
- **Validasi Keamanan:** Jika koordinat guru berada di luar radius yang ditentukan, presensi otomatis **ditolak** oleh sistem dan tidak tersimpan ke database.
- **Scoping Pengguna:** Hanya memproses presensi jika guru terdaftar dalam agenda kegiatan (atau bertipe *Semua Guru*).

### 2. Prioritas Agenda Kegiatan pada Hari Libur / Tanggal Merah (`Rekap Absensi Guru`)
- **Konsep:** Agenda Kegiatan Guru memiliki **prioritas lebih tinggi** daripada status hari libur biasa (Sabtu, Minggu, atau Tanggal Merah Nasional).
- **Tampilan UI:** 
  - Jika pada hari libur terdapat agenda kegiatan, statusnya berubah dari tanggal merah (`-`) menjadi **Status Kegiatan**.
  - Ditampilkan dengan **simbol `H`** bertema warna **Biru Muda / Cyan** (`rgba(0,192,239,0.2)`).
  - Dilengkapi **Tooltip Interaktif** saat kursor diarahkan atau dipencet di layar sentuh untuk menampilkan nama kegiatannya.

### 3. Akses Role Kurikulum pada Absensi Kegiatan Siswa
- **Menu Baru:** Menambahkan menu **Absensi Kegiatan Siswa** pada sidebar Kurikulum (`menu-kurikulum.php`).
- **Penyaringan Wali Kelas Terpilih:** Pada tampilan Kurikulum, sistem secara spesifik **hanya menampilkan Wali Kelas yang terpilih/ditugaskan** pada masing-masing agenda kegiatan (tanpa duplikat).

### 4. Pencarian Interaktif dengan Tom Select
- **Integrasi Library:** Menggunakan **Tom Select** (`tom-select.complete.min.js`) pada pilihan Wali Kelas.
- **Pencarian Real-Time:** Memungkinkan Kurikulum atau pengambil absensi mengetikkan nama guru (misal: *Hasan*, *Rizqi*, *Iskandar*) atau nama kelas (misal: *X TKJ 1*, *XI TSM 3*) pada kotak pencarian untuk berpindah kelas secara cepat.

### 5. Opsi Pengaturan "Absensi Kegiatan Siswa?" pada Form Agenda
- **Form Tambah & Edit Agenda:** Menambahkan field dropdown baru tepat di **atas kolom Keterangan**:
  - `Ya (Perlu Menu Absensi Siswa oleh Wali Kelas)` *(Default)*
  - `Tidak (Tanpa Absensi Siswa)`
- **Perilaku Sistem:**
  - Jika diset **`Tidak`**, agenda tetap muncul x pada daftar utama dengan indikator badge `[ℹ️ Tidak Perlu Absen Siswa]`.
  - Ketika form absensi agenda tersebut dibuka, sistem secara otomatis menguncinya dalam mode **Read-Only (Terkunci)** dan memblokir penginputan data.

### 6. Perapihan & Pembersihan UI
- Menghilangkan badge redundan "Kegiatan Hari Ini" pada tabel absensi siswa.
- Merapikan tabel utama agenda menjadi 1 baris per agenda dengan 1 tombol aksi `Isi Absen` / `Lihat Absen`.
- Mengizinkan akses sistem via jaringan WiFi lokal (`http://192.168.80.64:8080`).

### 7. Alur Wajib Absensi Siswa Sebelum Presensi Guru Terhitung
- **Ketentuan Utama:** Ketika guru (Wali Kelas) login di lokasi yang valid (dalam radius), presensi guru **tidak langsung terhitung/tercatat sebagai `H`**.
- **Notifikasi Popup SweetAlert:** Menampilkan peringatan interaktif: *"Absensi Siswa Diperlukan! Presensi Anda BELUM terhitung sampai Anda menyimpan absensi siswa."* lengkap dengan tombol navigasi instan *"Isi Absensi Siswa Sekarang"*.
- **Pencatatan Otomatis:** Setelah Wali Kelas menyimpan data absensi siswa di menu `absensi_kegiatan_siswa`, sistem secara otomatis mencatat kehadiran fisik guru ke `rb_rekap_absen_guru` dan `rb_absensi_kegiatan_guru`.
- **Ketentuan Tampilan Rekap Guru:** Sebelum guru melakukan check-in / login dan menyimpan absensi siswa, status pada Rekap Absensi Guru tetap tampil **`-` (Belum Check-In)** dan baru berubah menjadi **`H` (Sudah Check-In)** setelah proses check-in tuntas.

---

## 🔄 Alur Lengkap: Input Agenda Kurikulum ➔ Tampilan Rekap Absensi Guru

```mermaid
sequenceDiagram
    autonumber
    actor Kurikulum as Tim Kurikulum / Admin
    participant AgendaPage as application/agenda_kegiatan_guru.php
    participant DB as Database (MySQL)
    actor Guru as Guru / Wali Kelas
    participant CheckIn as application/absensi_geolocation_handler.php
    participant RekapPage as application/absensi_siswa_detail.php (index.php?view=rekapguru)

    Note over Kurikulum, DB: Tahap 1: Pembuatan Agenda Kegiatan
    Kurikulum->>AgendaPage: Input Nama Kegiatan, Tanggal, Jam, Sasaran Guru (Semua / Tertentu), Koordinat GPS
    AgendaPage->>DB: INSERT INTO rb_agenda_kegiatan_kurikulum & rb_agenda_kegiatan_kurikulum_guru

    Note over DB, RekapPage: Tahap 2: Rendering Otomatis di Rekap Absensi Guru
    RekapPage->>DB: Query SELECT * FROM rb_agenda_kegiatan_kurikulum pada rentang tanggal
    alt Ada Agenda Kegiatan pada Tanggal Tersebut
        RekapPage->>DB: DELETE sanksi Auto-Alpa & minus poin dari rb_rekap_absen_guru & rb_guru_poin_kinerja
        RekapPage->>DB: Cek status check-in di rb_rekap_absen_guru & rb_absensi_kegiatan_guru
        alt Guru Belum Check-In GPS
            RekapPage-->>RekapPage: Render Cell Warna Biru Cyan dengan Simbol '-' (Belum Check-In)
        else Guru Sudah Check-In GPS
            RekapPage-->>RekapPage: Render Cell Warna Biru Cyan dengan Simbol 'H' (Sudah Check-In)
        end
    end

    Note over Guru, DB: Tahap 3: Check-In Presensi Guru / Wali Kelas (Hari H)
    Guru->>CheckIn: Buka sistem / Check-In GPS di lokasi kegiatan
    CheckIn->>DB: Validasi Radius GPS & Simpan ke rb_absensi_kegiatan_guru & rb_rekap_absen_guru (status=1)
    RekapPage-->>RekapPage: Status di Rekap Absensi Guru berubah dari '-' menjadi 'H' (Biru Cyan)
```

### Langkah demi Langkah Alur Kerja Sistem:

1. **Input Agenda oleh Kurikulum (`index.php?view=agenda_kegiatan_guru`)**:
   - Tim Kurikulum/Admin membuka menu **Agenda Kegiatan Guru**.
   - Mengisi nama kegiatan (misal: *Upacara 17 Agustus*), rentang tanggal & jam, sasaran (*Semua Guru* atau *Guru Tertentu*), serta koordinat GPS lokasi kegiatan.
   - Data disimpan ke tabel `rb_agenda_kegiatan_kurikulum` (dan `rb_agenda_kegiatan_kurikulum_guru` jika sasaran guru tertentu).

2. **Deteksi Otomatis & Proteksi Alpa pada Rekap (`index.php?view=rekapguru`)**:
   - Saat halaman **Rekap Absensi Guru** dibuka, sistem memeriksa apakah ada agenda kegiatan yang aktif pada setiap tanggal di bulan berjalan.
   - **Pembersihan Auto-Alpa**: Jika pada tanggal tersebut ada agenda kegiatan, sistem secara otomatis menghapus record sanksi auto-alpa (`DELETE FROM rb_rekap_absen_guru WHERE keterangan LIKE 'Auto:%'`) dan pemotongan poin kinerja pada hari tersebut.
   - **Pewarnaan Cell**: Tanggal kegiatan di-highlight dengan warna **Biru Cyan** (`rgba(0,192,239,0.2)`).

3. **Status Check-In pada Rekap**:
   - **Sebelum Check-In**: Tampil simbol **`-`** dengan tooltip *`Kegiatan: [Nama Kegiatan] (Belum Check-In)`*. Guru bebas dari sanksi alpa mengajar.
   - **Setelah Check-In**: Setelah guru melakukan presensi via GPS/lokasi, data tersimpan di `rb_absensi_kegiatan_guru` & `rb_rekap_absen_guru`. Tampilan pada rekap berubah menjadi huruf **`H`** dengan tooltip *`Kegiatan: [Nama Kegiatan] (Sudah Check-In)`*.



---

## 🗄️ Struktur Database & Skema Perubahan

### 1. Tabel Baru: `rb_absensi_kegiatan_guru`
```sql
CREATE TABLE IF NOT EXISTS `rb_absensi_kegiatan_guru` (
  `id_absensi_kegiatan_guru` int(11) NOT NULL AUTO_INCREMENT,
  `id_agenda_kegiatan` int(11) NOT NULL,
  `nip` varchar(30) NOT NULL,
  `kode_kehadiran` varchar(10) NOT NULL DEFAULT 'H',
  `tanggal` date NOT NULL,
  `waktu_input` datetime NOT NULL,
  `user_input` varchar(50) NOT NULL,
  `koordinat` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_absensi_kegiatan_guru`),
  KEY `id_agenda_kegiatan` (`id_agenda_kegiatan`),
  KEY `nip` (`nip`),
  KEY `tanggal` (`tanggal`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
```

### 2. Kolom Baru: `is_absensi_siswa` pada `rb_agenda_kegiatan_kurikulum`
```sql
ALTER TABLE rb_agenda_kegiatan_kurikulum 
ADD COLUMN is_absensi_siswa ENUM('Ya','Tidak') NOT NULL DEFAULT 'Ya';
```

---

## 📂 File Kode Program Terkait

1. **`config/koneksi.php`**: Menyimpan skema DDL & auto-migration.
2. **`menu-kurikulum.php`**: Penambahan menu Absensi Kegiatan Siswa untuk role Kurikulum.
3. **`application/absensi_geolocation_handler.php`**: Menyimpan presensi fisik GPS guru ke `rb_absensi_kegiatan_guru`.
4. **`application/absensi_siswa_detail.php`**: Rekap absensi guru, simbol `H` biru muda untuk kegiatan di hari libur, dan tooltip interaktif.
5. **`application/agenda_kegiatan_guru.php`**: Inputan `is_absensi_siswa` di atas kolom Keterangan pada form Tambah & Edit agenda.
6. **`application/absensi_kegiatan_siswa.php`**: Tampilan daftar agenda ringkas, integrasi Tom Select search guru/kelas, scoping Kurikulum & Wali Kelas, serta mode Read-Only jika `is_absensi_siswa = 'Tidak'`.
