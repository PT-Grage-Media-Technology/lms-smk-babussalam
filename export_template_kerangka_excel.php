<?php
ob_start();
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
@session_start();

if (empty($_SESSION['level'])) {
    http_response_code(403);
    die('Akses ditolak. Silakan login terlebih dahulu.');
}

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/Classes/SimpleXLSXGen.php';

$jdwl = isset($_GET['jdwl']) ? (int)$_GET['jdwl'] : 0;
$mode = (isset($_GET['mode']) && $_GET['mode'] === 'export') ? 'export' : 'template';

$rows = array(
    array('NO', 'CAPAIAN_PEMBELAJARAN', 'TUJUAN_PEMBELAJARAN', 'MATERI_PEMBELAJARAN')
);

$filename_suffix = 'Kerangka';

if ($jdwl > 0) {
    $q_ctx = mysql_query("SELECT jp.kode_pelajaran, jp.id_tahun_akademik, mp.namamatapelajaran, kl.nama_kelas
                          FROM rb_jadwal_pelajaran jp
                          LEFT JOIN rb_mata_pelajaran mp ON jp.kode_pelajaran = mp.kode_pelajaran
                          LEFT JOIN rb_kelas kl ON jp.kode_kelas = kl.kode_kelas
                          WHERE jp.kodejdwl = '$jdwl' LIMIT 1");
    $ctx = $q_ctx ? mysql_fetch_assoc($q_ctx) : null;
    if ($ctx && !empty($ctx['namamatapelajaran'])) {
        $clean_mp = preg_replace('/[^a-zA-Z0-9]+/', '_', trim($ctx['namamatapelajaran']));
        $clean_kl = preg_replace('/[^a-zA-Z0-9]+/', '_', trim($ctx['nama_kelas']));
        $filename_suffix = trim($clean_mp . '_' . $clean_kl, '_');
    }

    if ($mode === 'export' && $ctx) {
        $kd_esc = mysql_real_escape_string($ctx['kode_pelajaran']);
        $thn_esc = mysql_real_escape_string($ctx['id_tahun_akademik']);
        $tingkat = '';
        if (preg_match('/^(XII|XI|X)\b/i', trim((string)$ctx['nama_kelas']), $m)) {
            $tingkat = strtoupper($m[1]);
        }
        $tkt_esc = mysql_real_escape_string($tingkat);
        $q_k = mysql_query("SELECT id_kerangka FROM rb_kerangka_pembelajaran
                            WHERE kode_pelajaran='$kd_esc' AND id_tahun_akademik='$thn_esc'
                              AND (tingkat='$tkt_esc' OR tingkat='' OR tingkat IS NULL)
                            ORDER BY id_kerangka DESC LIMIT 1");
        if ($q_k && ($rk = mysql_fetch_assoc($q_k))) {
            $id_k = (int)$rk['id_kerangka'];
            $q_det = mysql_query("SELECT capaian_pembelajaran, tujuan_pembelajaran, materi
                                  FROM rb_kerangka_pembelajaran_detail
                                  WHERE id_kerangka='$id_k'
                                  ORDER BY urutan ASC, id_detail ASC");
            $no = 1;
            if ($q_det) {
                while ($d = mysql_fetch_assoc($q_det)) {
                    $rows[] = array(
                        $no++,
                        (string)$d['capaian_pembelajaran'],
                        (string)$d['tujuan_pembelajaran'],
                        (string)$d['materi']
                    );
                }
            }
        }
    }
}

if (count($rows) === 1) {
    $rows[] = array(
        1,
        'Contoh: Peserta didik mampu memahami konsep dasar mata pelajaran.',
        'Contoh: Menjelaskan pengertian dan ruang lingkup materi pertemuan pertama.',
        "Materi 1\nMateri 2"
    );
    $rows[] = array(
        2,
        'Contoh: Peserta didik mampu menerapkan konsep dalam praktik sederhana.',
        'Contoh: Mempraktikkan langkah kerja sesuai prosedur.',
        'Materi Praktik 1'
    );
}

$filename = ($mode === 'export' ? 'Export_Kerangka_' : 'Template_Kerangka_') . $filename_suffix . '.xlsx';

while (ob_get_level() > 0) {
    @ob_end_clean();
}

SimpleXLSXGen::fromArray($rows)
    ->setSheetName('Kerangka_Pembelajaran')
    ->downloadAs($filename);
exit;

