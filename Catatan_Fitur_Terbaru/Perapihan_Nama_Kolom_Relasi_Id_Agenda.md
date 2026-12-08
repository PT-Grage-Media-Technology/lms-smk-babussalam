# Dokumentasi Fitur: Standardisasi & Perapihan Kolom Relasi Database `id_agenda`

Dokumentasi ini mencakup penataan ulang dan standardisasi nama kolom relasi (Foreign Key) pada database `diponegoro_db` dan seluruh modul PHP terkait, guna mengeliminasi ambiguitas penamaan kolom relasi `id_agenda` di berbagai tabel.

---

## 1. Latar Belakang & Perubahan Konsep

Sebelumnya, beberapa tabel relasi menggunakan nama kolom `id_agenda` secara generik, meskipun merujuk pada tabel master yang berbeda (seperti Agenda Kegiatan Kurikulum vs. Agenda Guru Piket). 

Untuk meningkatkan kejelasan arsitektur database (*Database Clean Architecture*), dilakukan standardisasi penamaan sebagai berikut:

| Nama Tabel | Tipe Tabel | Nama Kolom Baru | Keterangan |
| :--- | :--- | :--- | :--- |
| **`rb_agenda_kegiatan_kurikulum`** | Master | **`id_agenda`** | Primary Key master kegiatan sekolah / kurikulum (TETAP). |
| **`rb_agenda_kegiatan_kurikulum_guru`** | Relasi | **`id_agenda_kegiatan`** | Foreign Key yang menghubungkan guru peserta ke `rb_agenda_kegiatan_kurikulum`. |
| **`rb_absensi_kegiatan_siswa`** | Relasi | **`id_agenda_kegiatan_siswa`** | Foreign Key yang menghubungkan absensi kegiatan siswa ke `rb_agenda_kegiatan_kurikulum`. |
| **`rb_guru_poin_kinerja`** | Relasi | **`id_agenda_piket`** | Foreign Key yang menghubungkan poin kinerja piket guru ke `rb_agenda_guru_piket`. |

---

## 2. Perubahan Skema Database (`diponegoro_db`)

Perubahan struktur kolom pada MySQL database dieksekusi dengan perlakuan migrasi data:

```sql
-- 1. Rename kolom relasi pada tabel rb_agenda_kegiatan_kurikulum_guru
ALTER TABLE rb_agenda_kegiatan_kurikulum_guru 
CHANGE id_agenda id_agenda_kegiatan INT(11) NOT NULL;

-- 2. Rename kolom relasi pada tabel rb_absensi_kegiatan_siswa
ALTER TABLE rb_absensi_kegiatan_siswa 
CHANGE id_agenda id_agenda_kegiatan_siswa INT(11) NOT NULL;

-- 3. Migrasikan data poin agenda piket lama ke id_agenda_piket pada rb_guru_poin_kinerja
UPDATE rb_guru_poin_kinerja 
SET id_agenda_piket = id_agenda 
WHERE id_agenda_piket IS NULL AND id_agenda IS NOT NULL;

-- 4. Hapus kolom ambigu id_agenda & id_agenda_kegiatan pada rb_guru_poin_kinerja
ALTER TABLE rb_guru_poin_kinerja 
DROP COLUMN id_agenda, 
DROP COLUMN id_agenda_kegiatan;
```

---

## 3. Komponen & File Kode Program yang Diperbarui

Seluruh query SQL (`SELECT`, `INSERT`, `UPDATE`, `DELETE`, `JOIN`) pada kodingan PHP telah disesuaikan secara konsisten:

1. **`config/koneksi.php`**:
   - Memperbarui skema pendefinisian tabel baru dan logika *Self-healing Auto Migration* agar kolom `id_agenda_kegiatan`, `id_agenda_kegiatan_siswa`, serta `id_agenda_piket` dapat diperbarui otomatis di lingkungan deployment mana pun.

2. **`application/absensi_kegiatan_siswa.php`**:
   - Memperbarui skema pembuatan tabel lokal, query simpan absensi siswa (`INSERT`/`UPDATE` pada `id_agenda_kegiatan_siswa`), dan pencarian daftar agenda guru (`LEFT JOIN` pada `b.id_agenda_kegiatan`).

3. **`application/agenda_kegiatan_guru.php`**:
   - Memperbarui operasi penambahan (`INSERT`), pengeditan, dan penghapusan (`DELETE`) peserta guru agenda kurikulum pada kolom `id_agenda_kegiatan`.

4. **`application/guru_piket.php`**:
   - Memperbarui penambahan poin kinerja piket (`INSERT`) dan penghapusan poin piket (`DELETE` & `LEFT JOIN`) pada kolom `id_agenda_piket`.

5. **`menu-guru.php`**:
   - Memperbarui query pengecekan penampil menu sidebar *Absensi Kegiatan Siswa* (`LEFT JOIN rb_agenda_kegiatan_kurikulum_guru b ON a.id_agenda = b.id_agenda_kegiatan`).

6. **`config/fungsi_indotgl.php`**:
   - Memperbarui pencarian agenda kegiatan kurikulum untuk pengecualian sanksi penalti mengajar (`LEFT JOIN b.id_agenda_kegiatan`).

7. **`application/absensi_geolocation_handler.php`**:
   - Memperbarui penentuan radius GPS lokasi kegiatan guru (`LEFT JOIN b.id_agenda_kegiatan`).

8. **`application/absensi_siswa_detail.php`**:
   - Memperbarui validasi status agenda kegiatan guru pada rekap absensi harian (`LEFT JOIN b.id_agenda_kegiatan`).

9. **`application/home_guru.php`**:
   - Memperbarui banner pemberitahuan agenda kegiatan di Dashboard Guru (`LEFT JOIN b.id_agenda_kegiatan`).

10. **`debug_cron.php`**:
    - Memperbarui skrip simulasi cron penalti mengajar (`LEFT JOIN b.id_agenda_kegiatan`).

---

## 4. Pengujian & Verifikasi

- **Struktur Database**: Dipastikan melalui `DESCRIBE` pada seluruh tabel terkait.
- **Validasi Sintaks PHP**: Dipastikan lulus `php -l` dengan `0 errors`.
