<?php
include "config/koneksi.php";

$nisn = '0097943500';
echo "Checking all rb_nilai_pengetahuan entries for NISN: $nisn\n";

$query = "
SELECT 
    np.id_nilai_pengetahuan,
    np.kodejdwl,
    jp.id_tahun_akademik,
    ta.nama_tahun,
    mp.namamatapelajaran,
    np.nilai_akhir
FROM rb_nilai_pengetahuan AS np
LEFT JOIN rb_jadwal_pelajaran AS jp ON np.kodejdwl = jp.kodejdwl
LEFT JOIN rb_mata_pelajaran AS mp ON jp.kode_pelajaran = mp.kode_pelajaran
LEFT JOIN rb_tahun_akademik AS ta ON jp.id_tahun_akademik = ta.id_tahun_akademik
WHERE np.nisn = '$nisn'
ORDER BY jp.id_tahun_akademik ASC, mp.namamatapelajaran ASC
";

$res = mysql_query($query);
if (!$res) {
    die("Error: " . mysql_error());
}

while ($row = mysql_fetch_assoc($res)) {
    printf("ID: %-5d | Jdwl: %-4d | Thn: %-5d | Tahun Nama: %-25s | Mapel: %-30s | Nilai: %d\n", 
        $row['id_nilai_pengetahuan'],
        $row['kodejdwl'],
        $row['id_tahun_akademik'],
        $row['nama_tahun'],
        $row['namamatapelajaran'],
        $row['nilai_akhir']
    );
}
?>