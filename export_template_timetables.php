<?php
/**
 * Export Data Master & Jadwal Pelajaran LMS ke format XML aSc TimeTables.
 * - Tanpa parameter ?tahun=... : Export Master Data saja (Kelas, Mapel, Guru, Ruangan)
 * - Dengan parameter ?tahun=<id_tahun_akademik> : Export Master + Jadwal Lengkap (<groups>, <lessons>, & <cards>)
 *   (Default seluruh kelas pada semester tersebut)
 *
 * Dapat langsung di-import di aplikasi aSc TimeTables lewat:
 *   File -> New -> File -> Import -> aSc TimeTables XML
 * Kompatibel dengan PHP 5.6+ dan PHP 8.x.
 */

if (is_dir('/tmp')) {
    ini_set('session.save_path', '/tmp');
}
ini_set('session.cookie_lifetime', 31536000);
ini_set('session.gc_maxlifetime', 31536000);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$allowed = (
    isset($_SESSION['level']) &&
    $_SESSION['level'] !== 'kepala' &&
    (
        $_SESSION['level'] === 'superuser' ||
        (isset($_SESSION['is_kurikulum']) && $_SESSION['is_kurikulum'] == 'true') ||
        (isset($_SESSION['is_penjamin_mutu']) && $_SESSION['is_penjamin_mutu'] == 'true')
    )
);

if (!$allowed) {
    header('HTTP/1.1 403 Forbidden');
    die('Akses ditolak. Silakan login sebagai Admin / Kurikulum terlebih dahulu.');
}

ob_start();
require_once __DIR__ . '/config/koneksi.php';
ob_end_clean();

function tt_xml_esc($str)
{
    return htmlspecialchars(trim((string)$str), ENT_QUOTES, 'UTF-8');
}

function tt_short_hhmm($timeStr)
{
    $timeStr = trim((string)$timeStr);
    if ($timeStr === '') return '07:00';
    $timeStr = str_replace('.', ':', $timeStr);
    $p = explode(':', $timeStr);
    $h = isset($p[0]) ? str_pad((int)$p[0], 2, '0', STR_PAD_LEFT) : '07';
    $m = isset($p[1]) ? str_pad((int)$p[1], 2, '0', STR_PAD_LEFT) : '00';
    return $h . ':' . $m;
}

function tt_time_to_min($hhmm)
{
    $p = explode(':', $hhmm);
    return ((int)$p[0] * 60) + (isset($p[1]) ? (int)$p[1] : 0);
}

function tt_make_teacher_short($name, $fallbackCode)
{
    $clean = trim(preg_replace('/,.*$/', '', (string)$name));
    $clean = preg_replace('/\b(Prof|Dr|Drs|Dra|Ir|H|Hj|KH)\b\.?\s*/i', '', $clean);
    $clean = trim($clean);
    if ($clean === '') $clean = $fallbackCode;
    $words = preg_split('/\s+/', $clean);
    if (count($words) >= 2) {
        $short = $words[0] . ' ' . substr($words[1], 0, 1) . '.';
    } else {
        $short = $words[0];
    }
    if (strlen($short) > 16) {
        $short = substr($short, 0, 16);
    }
    return $short;
}

$tahunParam = isset($_GET['tahun']) ? trim($_GET['tahun']) : '';
$jmlHari = (isset($_GET['hari']) && (int)$_GET['hari'] === 6) ? 6 : 5;

// Ambil data master LMS
$classes = array();
$qKelas = mysql_query("SELECT kode_kelas, nama_kelas FROM rb_kelas ORDER BY nama_kelas ASC");
if ($qKelas) {
    while ($r = mysql_fetch_assoc($qKelas)) {
        if (trim($r['kode_kelas']) === '' || trim($r['kode_kelas']) === '0') continue;
        $classes[$r['kode_kelas']] = $r;
    }
}

$subjects = array();
$qMapel = mysql_query("SELECT kode_pelajaran, namamatapelajaran FROM rb_mata_pelajaran ORDER BY namamatapelajaran ASC");
if ($qMapel) {
    while ($r = mysql_fetch_assoc($qMapel)) {
        if (trim($r['kode_pelajaran']) === '' || trim($r['kode_pelajaran']) === '0') continue;
        $subjects[$r['kode_pelajaran']] = $r;
    }
}

$teachers = array();
$qGuru = mysql_query("SELECT gr.nip, gr.nama_guru
                      FROM rb_guru gr
                      LEFT JOIN rb_jenis_ptk jp ON gr.id_jenis_ptk = jp.id_jenis_ptk
                      WHERE jp.id_jenis_ptk = 2 AND gr.id_status_keaktifan = '1'
                      GROUP BY gr.nip
                      ORDER BY gr.nama_guru ASC");
if ($qGuru) {
    while ($r = mysql_fetch_assoc($qGuru)) {
        if (trim($r['nip']) === '' || trim($r['nip']) === '0') continue;
        $teachers[$r['nip']] = $r;
    }
}

$classrooms = array();
$qRuang = mysql_query("SELECT a.kode_ruangan, a.nama_ruangan, b.nama_gedung
                       FROM rb_ruangan a
                       LEFT JOIN rb_gedung b ON a.kode_gedung = b.kode_gedung
                       ORDER BY b.nama_gedung ASC, a.nama_ruangan ASC");
if ($qRuang) {
    while ($r = mysql_fetch_assoc($qRuang)) {
        if (trim($r['kode_ruangan']) === '' || trim($r['kode_ruangan']) === '0') continue;
        $classrooms[$r['kode_ruangan']] = $r;
    }
}

// Ambil jadwal aktual jika parameter ?tahun=... diisi (default: seluruh kelas pada semester tersebut)
$scheduleRows = array();
$namaTahunFile = '';
if ($tahunParam !== '') {
    $tahunEsc = mysql_real_escape_string($tahunParam);
    $qTa = mysql_query("SELECT id_tahun_akademik, nama_tahun FROM rb_tahun_akademik WHERE id_tahun_akademik = '$tahunEsc' LIMIT 1");
    if ($qTa && mysql_num_rows($qTa) > 0) {
        $rTa = mysql_fetch_assoc($qTa);
        $namaTahunFile = preg_replace('/[^a-zA-Z0-9_-]/', '_', $rTa['id_tahun_akademik']);
    } else {
        $namaTahunFile = preg_replace('/[^a-zA-Z0-9_-]/', '_', $tahunParam);
    }

    $qJdwl = mysql_query("SELECT jp.kodejdwl, jp.kode_kelas, jp.kode_pelajaran, jp.nip,
                                 jhp.hari, jhp.jam_mulai, jhp.jam_selesai, jhp.kode_ruangan,
                                 g.nama_guru, k.nama_kelas, m.namamatapelajaran, r.nama_ruangan
                          FROM rb_jadwal_pelajaran jp
                          INNER JOIN rb_jadwal_hari_pelajaran jhp ON jp.kodejdwl = jhp.kodejdwl
                          LEFT JOIN rb_guru g ON jp.nip = g.nip
                          LEFT JOIN rb_kelas k ON jp.kode_kelas = k.kode_kelas
                          LEFT JOIN rb_mata_pelajaran m ON jp.kode_pelajaran = m.kode_pelajaran
                          LEFT JOIN rb_ruangan r ON jhp.kode_ruangan = r.kode_ruangan
                          WHERE jp.id_tahun_akademik = '$tahunEsc'
                            AND jp.kode_kelas != '' AND jp.kode_kelas != '0'
                            AND jp.kode_pelajaran != '' AND jp.kode_pelajaran != '0'
                            AND (jp.aktif = 'Ya' OR jp.aktif = 'Y' OR jp.aktif = '' OR jp.aktif IS NULL)
                          ORDER BY jp.kode_kelas ASC, jhp.hari ASC, jhp.jam_mulai ASC");
    if ($qJdwl) {
        while ($row = mysql_fetch_assoc($qJdwl)) {
            $hariClean = ucfirst(strtolower(trim((string)$row['hari'])));
            if ($hariClean === "Jum'at") $hariClean = 'Jumat';
            if ($hariClean === '') continue;

            if ($hariClean === 'Sabtu' && $jmlHari < 6) {
                $jmlHari = 6;
            } elseif ($hariClean === 'Minggu' && $jmlHari < 7) {
                $jmlHari = 7;
            }

            if ($row['kode_kelas'] !== '' && $row['kode_kelas'] !== '0' && !isset($classes[$row['kode_kelas']])) {
                $classes[$row['kode_kelas']] = array(
                    'kode_kelas' => $row['kode_kelas'],
                    'nama_kelas' => !empty($row['nama_kelas']) ? $row['nama_kelas'] : $row['kode_kelas']
                );
            }
            if ($row['kode_pelajaran'] !== '' && $row['kode_pelajaran'] !== '0' && !isset($subjects[$row['kode_pelajaran']])) {
                $subjects[$row['kode_pelajaran']] = array(
                    'kode_pelajaran' => $row['kode_pelajaran'],
                    'namamatapelajaran' => !empty($row['namamatapelajaran']) ? $row['namamatapelajaran'] : $row['kode_pelajaran']
                );
            }
            if ($row['nip'] !== '' && $row['nip'] !== '0' && !isset($teachers[$row['nip']])) {
                $teachers[$row['nip']] = array(
                    'nip' => $row['nip'],
                    'nama_guru' => !empty($row['nama_guru']) ? $row['nama_guru'] : $row['nip']
                );
            }
            if (!empty($row['kode_ruangan']) && $row['kode_ruangan'] !== '0' && !isset($classrooms[$row['kode_ruangan']])) {
                $classrooms[$row['kode_ruangan']] = array(
                    'kode_ruangan' => $row['kode_ruangan'],
                    'nama_ruangan' => !empty($row['nama_ruangan']) ? $row['nama_ruangan'] : $row['kode_ruangan']
                );
            }

            $jm = tt_short_hhmm($row['jam_mulai']);
            $js = tt_short_hhmm($row['jam_selesai']);
            if (tt_time_to_min($js) <= tt_time_to_min($jm)) {
                $endMin = tt_time_to_min($jm) + 45;
                $js = str_pad((int)floor($endMin / 60), 2, '0', STR_PAD_LEFT) . ':' . str_pad($endMin % 60, 2, '0', STR_PAD_LEFT);
            }

            $row['hari_clean'] = $hariClean;
            $row['jm'] = $jm;
            $row['js'] = $js;
            $scheduleRows[] = $row;
        }
    }
}

// Bangun daftar Periods (12 JP standar 07:00 - 17:00, atau otomatis dari jadwal DB jika <= 14 slot bersih)
$defaultPeriods = array(
    array(1, '07:00', '07:45'),
    array(2, '07:45', '08:30'),
    array(3, '08:30', '09:15'),
    array(4, '09:30', '10:15'),
    array(5, '10:15', '11:00'),
    array(6, '11:00', '11:45'),
    array(7, '12:30', '13:15'),
    array(8, '13:15', '14:00'),
    array(9, '14:00', '14:45'),
    array(10, '14:45', '15:30'),
    array(11, '15:30', '16:15'),
    array(12, '16:15', '17:00')
);

$periods = $defaultPeriods;
if (!empty($scheduleRows)) {
    $timePoints = array();
    foreach ($scheduleRows as $sr) {
        $timePoints[$sr['jm']] = tt_time_to_min($sr['jm']);
        $timePoints[$sr['js']] = tt_time_to_min($sr['js']);
    }
    asort($timePoints);
    $sortedTimes = array_keys($timePoints);

    $atomicPeriods = array();
    $pIdx = 1;
    for ($i = 0; $i < count($sortedTimes) - 1; $i++) {
        $tA = $sortedTimes[$i];
        $tB = $sortedTimes[$i + 1];
        $mA = $timePoints[$tA];
        $mB = $timePoints[$tB];
        $covered = false;
        foreach ($scheduleRows as $sr) {
            if (tt_time_to_min($sr['jm']) <= $mA && tt_time_to_min($sr['js']) >= $mB) {
                $covered = true;
                break;
            }
        }
        if ($covered) {
            $atomicPeriods[] = array($pIdx++, $tA, $tB);
        }
    }

    if (count($atomicPeriods) >= 1 && count($atomicPeriods) <= 14) {
        $periods = $atomicPeriods;
    }
}

$maxPeriodNum = $periods[count($periods) - 1][0];

$dayNames = array(
    array('Senin', 'Sen'),
    array('Selasa', 'Sel'),
    array('Rabu', 'Rab'),
    array('Kamis', 'Kam'),
    array('Jumat', 'Jum'),
    array('Sabtu', 'Sab'),
    array('Minggu', 'Min')
);

$dayIndexMap = array(
    'Senin' => 0, 'Selasa' => 1, 'Rabu' => 2, 'Kamis' => 3,
    'Jumat' => 4, 'Sabtu' => 5, 'Minggu' => 6
);

if ($tahunParam !== '') {
    $filename = 'jadwal_lms_' . $namaTahunFile . '_timetables_' . date('Ymd') . '.xml';
} else {
    $filename = 'template_master_lms_timetables_' . $jmlHari . 'hari_' . date('Ymd') . '.xml';
}

header('Content-Type: application/xml; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate');

echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo "<timetable ascttversion=\"2020.9.1\" importtype=\"database\">\n";

// 1. Periods
echo "  <periods options=\"canadd,export:silent\" columns=\"period,name,short,starttime,endtime\">\n";
foreach ($periods as $p) {
    echo "    <period period=\"{$p[0]}\" name=\"{$p[0]}\" short=\"{$p[0]}\" starttime=\"{$p[1]}\" endtime=\"{$p[2]}\"/>\n";
}
echo "  </periods>\n";

// 2. Daysdefs, Weeksdefs, Termsdefs (wajib agar <lessons> & <cards> terbaca lengkap di aSc TimeTables)
echo "  <daysdefs options=\"canadd,export:silent\" columns=\"id,days,name,short\">\n";
$anyDayMasks = array();
for ($i = 0; $i < $jmlHari; $i++) {
    $anyDayMasks[] = str_repeat('0', $i) . '1' . str_repeat('0', $jmlHari - $i - 1);
}
echo "    <daysdef id=\"D_ANY\" days=\"" . implode(',', $anyDayMasks) . "\" name=\"Hari apa saja\" short=\"X\"/>\n";
for ($i = 0; $i < $jmlHari; $i++) {
    $mask = $anyDayMasks[$i];
    $dId = 'D' . ($i + 1);
    $dName = $dayNames[$i][0];
    $dShort = $dayNames[$i][1];
    echo "    <daysdef id=\"{$dId}\" days=\"{$mask}\" name=\"{$dName}\" short=\"{$dShort}\"/>\n";
}
echo "  </daysdefs>\n";

echo "  <weeksdefs options=\"canadd,export:silent\" columns=\"id,weeks,name,short\">\n";
echo "    <weeksdef id=\"W_ALL\" weeks=\"1\" name=\"Semua Minggu\" short=\"X\"/>\n";
echo "  </weeksdefs>\n";

echo "  <termsdefs options=\"canadd,export:silent\" columns=\"id,terms,name,short\">\n";
echo "    <termsdef id=\"TERM_ALL\" terms=\"1\" name=\"Semua Semester\" short=\"X\"/>\n";
echo "  </termsdefs>\n";

// 3. Subjects (gunakan nama mapel di short agar tampil nama mapel di grid aSc TimeTables, bukan kode)
echo "  <subjects options=\"canadd,export:silent\" columns=\"id,name,short\">\n";
foreach ($subjects as $s) {
    $id = tt_xml_esc($s['kode_pelajaran']);
    $name = tt_xml_esc($s['namamatapelajaran']);
    echo "    <subject id=\"S_{$id}\" name=\"{$name}\" short=\"{$name}\"/>\n";
}
echo "  </subjects>\n";

// 4. Teachers
echo "  <teachers options=\"canadd,export:silent\" columns=\"id,name,short\">\n";
foreach ($teachers as $t) {
    $nip = tt_xml_esc($t['nip']);
    $name = tt_xml_esc($t['nama_guru']);
    $short = tt_xml_esc(tt_make_teacher_short($t['nama_guru'], $t['nip']));
    echo "    <teacher id=\"T_{$nip}\" name=\"{$name}\" short=\"{$short}\"/>\n";
}
echo "  </teachers>\n";

// 5. Classrooms (gunakan nama ruangan agar mudah dibaca, bukan kode)
echo "  <classrooms options=\"canadd,export:silent\" columns=\"id,name,short\">\n";
foreach ($classrooms as $r) {
    $id = tt_xml_esc($r['kode_ruangan']);
    $name = tt_xml_esc($r['nama_ruangan']);
    echo "    <classroom id=\"R_{$id}\" name=\"{$name}\" short=\"{$name}\"/>\n";
}
echo "  </classrooms>\n";

// 6. Classes
echo "  <classes options=\"canadd,export:silent\" columns=\"id,name,short\">\n";
foreach ($classes as $c) {
    $id = tt_xml_esc($c['kode_kelas']);
    $name = tt_xml_esc($c['nama_kelas']);
    echo "    <class id=\"C_{$id}\" name=\"{$name}\" short=\"{$name}\"/>\n";
}
echo "  </classes>\n";

// 7. Groups (Entire class untuk setiap kelas — wajib agar lesson & card menempel ke kelas di aSc TimeTables)
echo "  <groups options=\"canadd,export:silent\" columns=\"id,classid,name,entireclass,divisiontag\">\n";
foreach ($classes as $c) {
    $id = tt_xml_esc($c['kode_kelas']);
    echo "    <group id=\"G_{$id}\" classid=\"C_{$id}\" name=\"Seluruh kelas\" entireclass=\"1\" divisiontag=\"0\"/>\n";
}
echo "  </groups>\n";

// 8. Lessons & Cards (jika export per tahun akademik)
if (!empty($scheduleRows)) {
    $lessonsXml = array();
    $cardsXml = array();
    $lessonCounter = 1;

    foreach ($scheduleRows as $sr) {
        if (!isset($dayIndexMap[$sr['hari_clean']])) continue;
        $dIdx = $dayIndexMap[$sr['hari_clean']];
        if ($dIdx >= $jmlHari) continue;

        $dayMask = str_repeat('0', $dIdx) . '1' . str_repeat('0', $jmlHari - $dIdx - 1);

        $startMin = tt_time_to_min($sr['jm']);
        $endMin = tt_time_to_min($sr['js']);

        $pStart = $periods[0][0];
        $bestStartDiff = 999999;
        foreach ($periods as $p) {
            $diff = abs(tt_time_to_min($p[1]) - $startMin);
            if ($diff < $bestStartDiff) {
                $bestStartDiff = $diff;
                $pStart = $p[0];
            }
        }

        $pEnd = $pStart;
        $bestEndDiff = 999999;
        foreach ($periods as $p) {
            if ($p[0] < $pStart) continue;
            $diff = abs(tt_time_to_min($p[2]) - $endMin);
            if ($diff < $bestEndDiff) {
                $bestEndDiff = $diff;
                $pEnd = $p[0];
            }
        }

        if ($pEnd > $maxPeriodNum) $pEnd = $maxPeriodNum;
        $ppc = max(1, ($pEnd - $pStart) + 1);
        $lessonId = 'L_' . $lessonCounter++;
        $kcEsc = tt_xml_esc($sr['kode_kelas']);
        $classId = 'C_' . $kcEsc;
        $groupId = 'G_' . $kcEsc;
        $subjId = 'S_' . tt_xml_esc($sr['kode_pelajaran']);
        $teachId = ($sr['nip'] !== '' && $sr['nip'] !== '0') ? ('T_' . tt_xml_esc($sr['nip'])) : '';
        $roomId = (!empty($sr['kode_ruangan']) && $sr['kode_ruangan'] !== '0') ? ('R_' . tt_xml_esc($sr['kode_ruangan'])) : '';

        $dayDefId = 'D' . ($dIdx + 1);
        $lessonsXml[] = "    <lesson id=\"{$lessonId}\" classids=\"{$classId}\" groupids=\"{$groupId}\" subjectid=\"{$subjId}\" teacherids=\"{$teachId}\" classroomids=\"{$roomId}\" periodspercard=\"{$ppc}\" periodsperweek=\"{$ppc}.0\" daysdefid=\"{$dayDefId}\" weeksdefid=\"W_ALL\" termsdefid=\"TERM_ALL\"/>";
        $cardsXml[] = "    <card lessonid=\"{$lessonId}\" classroomids=\"{$roomId}\" period=\"{$pStart}\" weeks=\"1\" terms=\"1\" days=\"{$dayMask}\"/>";
    }

    if (!empty($lessonsXml)) {
        echo "  <lessons options=\"canadd,export:silent\" columns=\"id,classids,groupids,subjectid,teacherids,classroomids,periodspercard,periodsperweek,daysdefid,weeksdefid,termsdefid\">\n";
        echo implode("\n", $lessonsXml) . "\n";
        echo "  </lessons>\n";

        echo "  <cards options=\"canadd,export:silent\" columns=\"lessonid,classroomids,period,weeks,terms,days\">\n";
        echo implode("\n", $cardsXml) . "\n";
        echo "  </cards>\n";
    }
}

echo "</timetable>\n";
exit;
