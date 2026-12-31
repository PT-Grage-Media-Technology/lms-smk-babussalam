<?php
/**
 * Parser & Auto-Matcher untuk file Export XML dari aSc TimeTables.
 * Kompatibel dengan PHP 5.6+ dan PHP 8.x.
 */

if (!function_exists('tt_normalize_time')) {
    function tt_normalize_time($timeStr)
    {
        $timeStr = trim((string)$timeStr);
        if ($timeStr === '') {
            return '00:00:00';
        }
        $timeStr = str_replace('.', ':', $timeStr);
        $parts = explode(':', $timeStr);
        $h = isset($parts[0]) ? str_pad((int)$parts[0], 2, '0', STR_PAD_LEFT) : '00';
        $m = isset($parts[1]) ? str_pad((int)$parts[1], 2, '0', STR_PAD_LEFT) : '00';
        $s = isset($parts[2]) ? str_pad((int)$parts[2], 2, '0', STR_PAD_LEFT) : '00';
        return $h . ':' . $m . ':' . $s;
    }
}

if (!function_exists('tt_normalize_day')) {
    function tt_normalize_day($rawName, $bitIndex = -1)
    {
        $fallbackDays = array('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu');
        $clean = strtolower(trim((string)$rawName));
        $clean = str_replace(array("'", '`', '.', ' '), '', $clean);

        $map = array(
            'senin' => 'Senin', 'sen' => 'Senin', 'monday' => 'Senin', 'mon' => 'Senin', 'mo' => 'Senin',
            'selasa' => 'Selasa', 'sel' => 'Selasa', 'tuesday' => 'Selasa', 'tue' => 'Selasa', 'tu' => 'Selasa',
            'rabu' => 'Rabu', 'rab' => 'Rabu', 'wednesday' => 'Rabu', 'wed' => 'Rabu', 'we' => 'Rabu',
            'kamis' => 'Kamis', 'kam' => 'Kamis', 'thursday' => 'Kamis', 'thu' => 'Kamis', 'th' => 'Kamis',
            'jumat' => 'Jumat', 'jum' => 'Jumat', 'friday' => 'Jumat', 'fri' => 'Jumat', 'fr' => 'Jumat',
            'sabtu' => 'Sabtu', 'sab' => 'Sabtu', 'saturday' => 'Sabtu', 'sat' => 'Sabtu', 'sa' => 'Sabtu',
            'minggu' => 'Minggu', 'min' => 'Minggu', 'ahad' => 'Minggu', 'sunday' => 'Minggu', 'sun' => 'Minggu', 'su' => 'Minggu'
        );

        if (isset($map[$clean])) {
            return $map[$clean];
        }

        foreach ($map as $key => $val) {
            if (strlen($key) >= 3 && strpos($clean, $key) === 0) {
                return $val;
            }
        }

        if ($bitIndex >= 0 && isset($fallbackDays[$bitIndex])) {
            return $fallbackDays[$bitIndex];
        }

        return 'Senin';
    }
}

if (!function_exists('tt_split_ids')) {
    function tt_split_ids($str)
    {
        $str = trim((string)$str);
        if ($str === '') {
            return array();
        }
        $parts = explode(',', $str);
        $out = array();
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p !== '') {
                $out[] = $p;
            }
        }
        return $out;
    }
}

if (!function_exists('tt_parse_asc_xml')) {
    /**
     * Parse konten XML hasil export aSc TimeTables.
     *
     * @param string $xmlContent
     * @param bool   $mergeConsecutive Gabungkan jam pelajaran berurutan pada mapel/kelas/guru/hari/ruang yang sama
     * @return array
     */
    function tt_parse_asc_xml($xmlContent, $mergeConsecutive = true)
    {
        $result = array(
            'ok' => false,
            'error' => '',
            'warnings' => array(),
            'periods' => array(),
            'days' => array(),
            'classes' => array(),
            'subjects' => array(),
            'teachers' => array(),
            'classrooms' => array(),
            'slots' => array()
        );

        if (trim((string)$xmlContent) === '') {
            $result['error'] = 'File XML kosong.';
            return $result;
        }

        // Tangani encoding Windows-1252 / ISO-8859-1 yang kadang dipakai aSc TimeTables
        if (stripos($xmlContent, 'windows-1252') !== false || stripos($xmlContent, 'iso-8859-1') !== false) {
            if (function_exists('mb_convert_encoding')) {
                $xmlContent = preg_replace('/encoding=["\'][^"\']+["\']/i', 'encoding="UTF-8"', $xmlContent, 1);
                $xmlContent = mb_convert_encoding($xmlContent, 'UTF-8', 'Windows-1252, ISO-8859-1, UTF-8');
            }
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $xml = simplexml_load_string($xmlContent);
        $xmlErrors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if ($xml === false) {
            $errMsg = 'Format XML tidak valid.';
            if (!empty($xmlErrors)) {
                $errMsg .= ' (' . trim($xmlErrors[0]->message) . ' baris ' . $xmlErrors[0]->line . ')';
            }
            $result['error'] = $errMsg;
            return $result;
        }

        // 1. Periods (Jam Pelajaran)
        if (isset($xml->periods->period)) {
            foreach ($xml->periods->period as $p) {
                $num = (int)$p['period'];
                if ($num <= 0) {
                    $num = (int)$p['name'];
                }
                if ($num <= 0) {
                    continue;
                }
                $result['periods'][$num] = array(
                    'period' => $num,
                    'name' => (string)$p['name'],
                    'short' => (string)$p['short'],
                    'starttime' => tt_normalize_time((string)$p['starttime']),
                    'endtime' => tt_normalize_time((string)$p['endtime'])
                );
            }
            ksort($result['periods']);
        }

        // 2. Daysdefs (Definisi Hari)
        $dayByBitIndex = array();
        if (isset($xml->daysdefs->daysdef)) {
            foreach ($xml->daysdefs->daysdef as $d) {
                $daysMask = trim((string)$d['days']);
                // Hanya ambil definisi 1 hari (tepat satu angka '1' dan tidak mengandung koma)
                if ($daysMask !== '' && strpos($daysMask, ',') === false && substr_count($daysMask, '1') === 1) {
                    $pos = strpos($daysMask, '1');
                    if ($pos !== false) {
                        $dayName = tt_normalize_day((string)$d['name'], $pos);
                        $dayByBitIndex[$pos] = $dayName;
                        $result['days'][$daysMask] = $dayName;
                    }
                }
            }
        }
        // Fallback jika daysdefs tidak standar
        $defaultDays = array('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu');
        for ($i = 0; $i < 7; $i++) {
            if (!isset($dayByBitIndex[$i])) {
                $dayByBitIndex[$i] = $defaultDays[$i];
            }
        }

        // 3. Classes (Kelas)
        if (isset($xml->classes->class)) {
            foreach ($xml->classes->class as $c) {
                $id = (string)$c['id'];
                if ($id === '') continue;
                $result['classes'][$id] = array(
                    'id' => $id,
                    'name' => trim((string)$c['name']),
                    'short' => trim((string)$c['short'])
                );
            }
        }

        // 4. Subjects (Mata Pelajaran)
        if (isset($xml->subjects->subject)) {
            foreach ($xml->subjects->subject as $s) {
                $id = (string)$s['id'];
                if ($id === '') continue;
                $result['subjects'][$id] = array(
                    'id' => $id,
                    'name' => trim((string)$s['name']),
                    'short' => trim((string)$s['short'])
                );
            }
        }

        // 5. Teachers (Guru)
        if (isset($xml->teachers->teacher)) {
            foreach ($xml->teachers->teacher as $t) {
                $id = (string)$t['id'];
                if ($id === '') continue;
                $result['teachers'][$id] = array(
                    'id' => $id,
                    'name' => trim((string)$t['name']),
                    'short' => trim((string)$t['short'])
                );
            }
        }

        // 6. Classrooms (Ruangan)
        if (isset($xml->classrooms->classroom)) {
            foreach ($xml->classrooms->classroom as $r) {
                $id = (string)$r['id'];
                if ($id === '') continue;
                $result['classrooms'][$id] = array(
                    'id' => $id,
                    'name' => trim((string)$r['name']),
                    'short' => trim((string)$r['short'])
                );
            }
        }

        // 7. Lessons
        $lessons = array();
        if (isset($xml->lessons->lesson)) {
            foreach ($xml->lessons->lesson as $l) {
                $id = (string)$l['id'];
                if ($id === '') continue;
                $ppc = (int)$l['periodspercard'];
                if ($ppc <= 0) {
                    $ppc = 1;
                }
                $lessons[$id] = array(
                    'id' => $id,
                    'classids' => tt_split_ids((string)$l['classids']),
                    'subjectid' => trim((string)$l['subjectid']),
                    'teacherids' => tt_split_ids((string)$l['teacherids']),
                    'classroomids' => tt_split_ids((string)$l['classroomids']),
                    'periodspercard' => $ppc
                );
            }
        }

        // 8. Cards (Penempatan Jadwal Aktual)
        $rawSlots = array();
        if (!isset($xml->cards->card) || count($xml->cards->card) === 0) {
            $result['error'] = 'Tidak ditemukan data jadwal (<cards>) di dalam file XML. Pastikan jadwal sudah di-generate di aSc TimeTables sebelum di-export ke XML.';
            return $result;
        }

        foreach ($xml->cards->card as $card) {
            $lessonId = (string)$card['lessonid'];
            if (!isset($lessons[$lessonId])) {
                continue;
            }
            $lesson = $lessons[$lessonId];

            $periodStart = (int)$card['period'];
            $duration = $lesson['periodspercard'];
            $periodEnd = $periodStart + $duration - 1;

            // Tentukan jam mulai & selesai
            $jamMulai = isset($result['periods'][$periodStart]) ? $result['periods'][$periodStart]['starttime'] : '07:00:00';
            if (isset($result['periods'][$periodEnd])) {
                $jamSelesai = $result['periods'][$periodEnd]['endtime'];
            } elseif (isset($result['periods'][$periodStart])) {
                $jamSelesai = $result['periods'][$periodStart]['endtime'];
            } else {
                $jamSelesai = '07:45:00';
            }

            // Tentukan hari dari bitmask days (bisa 1 hari atau lebih)
            $daysMask = trim((string)$card['days']);
            $hariList = array();
            if ($daysMask !== '') {
                $len = strlen($daysMask);
                for ($i = 0; $i < $len; $i++) {
                    if ($daysMask[$i] === '1') {
                        $hariList[] = isset($dayByBitIndex[$i]) ? $dayByBitIndex[$i] : tt_normalize_day('', $i);
                    }
                }
            }
            if (empty($hariList)) {
                continue;
            }

            // Tentukan ruangan (prioritas dari card, fallback ke lesson)
            $cardRooms = tt_split_ids((string)$card['classroomids']);
            if (empty($cardRooms)) {
                $cardRooms = $lesson['classroomids'];
            }
            $classroomId = !empty($cardRooms) ? $cardRooms[0] : '';

            // Tentukan guru utama (jika team teaching lebih dari 1 guru, ambil guru pertama)
            $teacherId = !empty($lesson['teacherids']) ? $lesson['teacherids'][0] : '';
            $subjectId = $lesson['subjectid'];

            // Expand untuk setiap kelas dan setiap hari
            foreach ($lesson['classids'] as $classId) {
                foreach ($hariList as $hari) {
                    $rawSlots[] = array(
                        'class_id' => $classId,
                        'subject_id' => $subjectId,
                        'teacher_id' => $teacherId,
                        'classroom_id' => $classroomId,
                        'hari' => $hari,
                        'period_start' => $periodStart,
                        'period_end' => $periodEnd,
                        'jam_mulai' => $jamMulai,
                        'jam_selesai' => $jamSelesai
                    );
                }
            }
        }

        if (empty($rawSlots)) {
            $result['error'] = 'Tidak ada slot jadwal yang berhasil diekstrak dari file XML.';
            return $result;
        }

        // Urutkan agar rapi & siap digabung jika jam berurutan
        $dayOrder = array(
            'Senin' => 1, 'Selasa' => 2, 'Rabu' => 3,
            'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6, 'Minggu' => 7
        );
        usort($rawSlots, function ($a, $b) use ($dayOrder) {
            if ($a['class_id'] !== $b['class_id']) return strcmp($a['class_id'], $b['class_id']);
            if ($a['subject_id'] !== $b['subject_id']) return strcmp($a['subject_id'], $b['subject_id']);
            if ($a['teacher_id'] !== $b['teacher_id']) return strcmp($a['teacher_id'], $b['teacher_id']);
            $da = isset($dayOrder[$a['hari']]) ? $dayOrder[$a['hari']] : 9;
            $db = isset($dayOrder[$b['hari']]) ? $dayOrder[$b['hari']] : 9;
            if ($da !== $db) return $da - $db;
            if ($a['period_start'] !== $b['period_start']) return $a['period_start'] - $b['period_start'];
            return strcmp($a['jam_mulai'], $b['jam_mulai']);
        });

        // Deduplikasi slot identik & opsional gabung jam berurutan
        $finalSlots = array();
        foreach ($rawSlots as $slot) {
            $merged = false;
            $count = count($finalSlots);
            if ($count > 0) {
                $lastIdx = $count - 1;
                $last = $finalSlots[$lastIdx];
                $sameGroup = (
                    $last['class_id'] === $slot['class_id'] &&
                    $last['subject_id'] === $slot['subject_id'] &&
                    $last['teacher_id'] === $slot['teacher_id'] &&
                    $last['hari'] === $slot['hari'] &&
                    $last['classroom_id'] === $slot['classroom_id']
                );

                if ($sameGroup) {
                    // Identik persis -> skip duplikat
                    if ($last['period_start'] === $slot['period_start'] && $last['period_end'] === $slot['period_end']) {
                        $merged = true;
                    } elseif ($mergeConsecutive && ($slot['period_start'] <= $last['period_end'] + 1 || $slot['jam_mulai'] === $last['jam_selesai'])) {
                        // Gabungkan rentang jam berurutan
                        if ($slot['period_end'] > $last['period_end']) {
                            $finalSlots[$lastIdx]['period_end'] = $slot['period_end'];
                            $finalSlots[$lastIdx]['jam_selesai'] = $slot['jam_selesai'];
                        }
                        $merged = true;
                    }
                }
            }

            if (!$merged) {
                $finalSlots[] = $slot;
            }
        }

        $result['slots'] = $finalSlots;
        $result['ok'] = true;
        return $result;
    }
}

if (!function_exists('tt_clean_string')) {
    function tt_clean_string($str, $stripTitles = false)
    {
        $s = strtolower(trim((string)$str));
        if ($stripTitles) {
            // Hapus gelar akademik umum di Indonesia agar pencocokan nama guru lebih akurat
            $titles = array(
                '/\b(prof|dr|drs|dra|ir|h|hj|kh|ust|ustadz|ustadzah|bpk|ibu)\.?\b/i',
                '/\b(s\.?pd\.?i?|s\.?kom|s\.?ag|s\.?si|s\.?e|s\.?t|s\.?sos|s\.?h|s\.?psi|s\.?sn|s\.?tr\.?\w*|s\.?or|s\.?fil|s\.?hum|m\.?pd\.?i?|m\.?kom|m\.?m|m\.?si|m\.?t|m\.?ag|m\.?sc|a\.?md\.?\w*|gr)\b/i'
            );
            $s = preg_replace($titles, ' ', $s);
        }
        $s = preg_replace('/[^a-z0-9\s]/', ' ', $s);
        $s = preg_replace('/\s+/', ' ', $s);
        return trim($s);
    }
}

if (!function_exists('tt_auto_match')) {
    /**
     * Mencocokkan satu item dari TimeTables ke daftar master data LMS.
     *
     * @param array  $ttItem      ['id' => ..., 'name' => ..., 'short' => ...]
     * @param array  $lmsList     Array of associative rows from LMS DB
     * @param string $codeKey     Nama kolom primary/kode di LMS (misal 'kode_kelas', 'nip')
     * @param string $nameKey     Nama kolom nama di LMS (misal 'nama_kelas', 'nama_guru')
     * @param bool   $stripTitles True untuk guru agar gelar diabaikan saat pencocokan
     * @return array              ['matched_key' => string, 'score' => int, 'method' => string]
     */
    function tt_auto_match($ttItem, $lmsList, $codeKey, $nameKey, $stripTitles = false)
    {
        $ttName = isset($ttItem['name']) ? trim((string)$ttItem['name']) : '';
        $ttShort = isset($ttItem['short']) ? trim((string)$ttItem['short']) : '';
        $ttNameLower = strtolower($ttName);
        $ttShortLower = strtolower($ttShort);
        $ttCleanName = tt_clean_string($ttName, $stripTitles);
        $ttCleanShort = tt_clean_string($ttShort, $stripTitles);

        $bestKey = '';
        $bestScore = 0;
        $bestMethod = 'none';

        foreach ($lmsList as $row) {
            $lmsCode = isset($row[$codeKey]) ? trim((string)$row[$codeKey]) : '';
            $lmsName = isset($row[$nameKey]) ? trim((string)$row[$nameKey]) : '';
            if ($lmsCode === '') continue;

            $lmsCodeLower = strtolower($lmsCode);
            $lmsNameLower = strtolower($lmsName);

            // 1. Exact match kode
            if ($ttShortLower !== '' && $ttShortLower === $lmsCodeLower) {
                return array('matched_key' => $lmsCode, 'score' => 100, 'method' => 'exact_code');
            }
            if ($ttNameLower !== '' && $ttNameLower === $lmsCodeLower) {
                return array('matched_key' => $lmsCode, 'score' => 100, 'method' => 'exact_code');
            }

            // 2. Exact match nama
            if ($ttNameLower !== '' && $ttNameLower === $lmsNameLower) {
                return array('matched_key' => $lmsCode, 'score' => 100, 'method' => 'exact_name');
            }
            if ($ttShortLower !== '' && $ttShortLower === $lmsNameLower) {
                return array('matched_key' => $lmsCode, 'score' => 98, 'method' => 'exact_short');
            }

            // 3. Normalized match
            $lmsCleanName = tt_clean_string($lmsName, $stripTitles);
            $lmsCleanCode = tt_clean_string($lmsCode, false);

            if ($ttCleanName !== '' && $ttCleanName === $lmsCleanName) {
                if (95 > $bestScore) {
                    $bestKey = $lmsCode;
                    $bestScore = 95;
                    $bestMethod = 'clean_name';
                }
                continue;
            }

            if ($ttCleanShort !== '' && ($ttCleanShort === $lmsCleanCode || $ttCleanShort === $lmsCleanName)) {
                if (92 > $bestScore) {
                    $bestKey = $lmsCode;
                    $bestScore = 92;
                    $bestMethod = 'clean_short';
                }
                continue;
            }

            // 4. Containment & similarity match
            if ($ttCleanName !== '' && $lmsCleanName !== '') {
                $pct = 0;
                similar_text($ttCleanName, $lmsCleanName, $pct);

                // Bonus kecil jika salah satu mengandung yang lain (panjang minimal 4 karakter)
                if (strlen($ttCleanName) >= 4 && strlen($lmsCleanName) >= 4) {
                    if (strpos($lmsCleanName, $ttCleanName) !== false || strpos($ttCleanName, $lmsCleanName) !== false) {
                        $pct = max($pct, 82);
                    }
                }

                if ($pct >= 72 && $pct > $bestScore) {
                    $bestKey = $lmsCode;
                    $bestScore = (int)round($pct);
                    $bestMethod = 'similar';
                }
            }
        }

        return array(
            'matched_key' => $bestKey,
            'score' => $bestScore,
            'method' => $bestMethod
        );
    }
}
