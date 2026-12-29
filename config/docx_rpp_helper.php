<?php
/**
 * Helper pure-PHP untuk generate dan parse file Word (.docx)
 * format Rencana Pelaksanaan Pembelajaran (RPP) Kurikulum Merdeka.
 * Kompatibel dengan PHP 5.6+ tanpa dependency Composer.
 */

if (!function_exists('rpp_xml_escape')) {
    function rpp_xml_escape($str) {
        $s = (string)$str;
        // Hapus karakter kontrol ilegal di XML 1.0
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
        // Pastikan UTF-8 valid
        if (function_exists('mb_check_encoding') && !mb_check_encoding($s, 'UTF-8')) {
            $s = utf8_encode($s);
        }
        return htmlspecialchars($s, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }
}

if (!function_exists('rpp_w_para')) {
    function rpp_w_para($text, $opts = array()) {
        $bold = !empty($opts['bold']);
        $italic = !empty($opts['italic']);
        $size = isset($opts['size']) ? ((int)$opts['size'] * 2) : 22; // half-points (22 = 11pt)
        $color = isset($opts['color']) ? $opts['color'] : '000000';
        $align = isset($opts['align']) ? $opts['align'] : 'left';
        $space_before = isset($opts['before']) ? (int)$opts['before'] : 0;
        $space_after = isset($opts['after']) ? (int)$opts['after'] : 40;
        $line = isset($opts['line']) ? (int)$opts['line'] : 260;

        $pPr = '<w:pPr>'
             . '<w:spacing w:before="' . $space_before . '" w:after="' . $space_after . '" w:line="' . $line . '" w:lineRule="auto"/>'
             . '<w:jc w:val="' . $align . '"/>'
             . '</w:pPr>';

        $rPr = '<w:rPr>'
             . '<w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman"/>'
             . ($bold ? '<w:b/><w:bCs/>' : '')
             . ($italic ? '<w:i/><w:iCs/>' : '')
             . '<w:color w:val="' . $color . '"/>'
             . '<w:sz w:val="' . $size . '"/><w:szCs w:val="' . $size . '"/>'
             . '</w:rPr>';

        $lines = preg_split("/\r\n|\r|\n/", (string)$text);
        $runs = '';
        foreach ($lines as $idx => $ln) {
            if ($idx > 0) {
                $runs .= '<w:r>' . $rPr . '<w:br/></w:r>';
            }
            $runs .= '<w:r>' . $rPr . '<w:t xml:space="preserve">' . rpp_xml_escape($ln) . '</w:t></w:r>';
        }
        return '<w:p>' . $pPr . $runs . '</w:p>';
    }
}

if (!function_exists('rpp_w_cell')) {
    function rpp_w_cell($content_xml, $width_dxa, $opts = array()) {
        $bg = isset($opts['bg']) ? $opts['bg'] : '';
        $valign = isset($opts['valign']) ? $opts['valign'] : 'top';
        $pad_top = isset($opts['pad_top']) ? (int)$opts['pad_top'] : 80;
        $pad_bot = isset($opts['pad_bot']) ? (int)$opts['pad_bot'] : 80;
        $pad_left = isset($opts['pad_left']) ? (int)$opts['pad_left'] : 110;
        $pad_right = isset($opts['pad_right']) ? (int)$opts['pad_right'] : 110;

        $shd = ($bg !== '') ? '<w:shd w:val="clear" w:color="auto" w:fill="' . $bg . '"/>' : '';
        return '<w:tc>'
             . '<w:tcPr>'
             . '<w:tcW w:w="' . (int)$width_dxa . '" w:type="dxa"/>'
             . $shd
             . '<w:tcMar>'
             . '<w:top w:w="' . $pad_top . '" w:type="dxa"/>'
             . '<w:left w:w="' . $pad_left . '" w:type="dxa"/>'
             . '<w:bottom w:w="' . $pad_bot . '" w:type="dxa"/>'
             . '<w:right w:w="' . $pad_right . '" w:type="dxa"/>'
             . '</w:tcMar>'
             . '<w:vAlign w:val="' . $valign . '"/>'
             . '</w:tcPr>'
             . $content_xml
             . '</w:tc>';
    }
}

if (!function_exists('rpp_w_table')) {
    function rpp_w_table($rows_xml, $col_widths, $border_color = '000000', $border_sz = 6) {
        $total_w = 0;
        $grid = '';
        foreach ($col_widths as $w) {
            $total_w += (int)$w;
            $grid .= '<w:gridCol w:w="' . (int)$w . '"/>';
        }
        $b_attr = 'w:val="single" w:sz="' . (int)$border_sz . '" w:space="0" w:color="' . $border_color . '"';
        $tblPr = '<w:tblPr>'
               . '<w:tblW w:w="' . $total_w . '" w:type="dxa"/>'
               . '<w:tblLayout w:type="fixed"/>'
               . '<w:tblBorders>'
               . '<w:top ' . $b_attr . '/>'
               . '<w:left ' . $b_attr . '/>'
               . '<w:bottom ' . $b_attr . '/>'
               . '<w:right ' . $b_attr . '/>'
               . '<w:insideH ' . $b_attr . '/>'
               . '<w:insideV ' . $b_attr . '/>'
               . '</w:tblBorders>'
               . '</w:tblPr>';
        return '<w:tbl>' . $tblPr . '<w:tblGrid>' . $grid . '</w:tblGrid>' . $rows_xml . '</w:tbl>';
    }
}

if (!function_exists('rpp_w_page_break')) {
    function rpp_w_page_break() {
        return '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
    }
}

if (!function_exists('generate_rpp_docx')) {
    /**
     * Membuat file .docx RPP dari daftar item pertemuan dan mengembalikan path file temporary.
     */
    function generate_rpp_docx($meta, $items, $is_template = true) {
        $tmp_file = tempnam(sys_get_temp_dir(), 'rpp_docx_');
        if ($tmp_file === false) {
            return false;
        }

        $nama_sekolah = isset($meta['nama_sekolah']) ? $meta['nama_sekolah'] : '';
        $nama_mapel = isset($meta['nama_mapel']) ? $meta['nama_mapel'] : '';
        $tingkat = isset($meta['tingkat']) ? $meta['tingkat'] : '';
        $semester_label = isset($meta['semester_label']) ? $meta['semester_label'] : '';
        $nama_tahun = isset($meta['nama_tahun']) ? $meta['nama_tahun'] : '';
        $kepsek_nama = isset($meta['kepsek_nama']) ? $meta['kepsek_nama'] : '';
        $guru_nama = isset($meta['guru_nama']) ? $meta['guru_nama'] : '';
        $guru_nip = isset($meta['guru_nip']) ? $meta['guru_nip'] : '';

        // Lebar total halaman A4 dengan margin kiri/kanan ~1.8cm = ~9800 dxa
        $w_lbl = 3100;
        $w_val = 6700;
        $w_cols = array($w_lbl, $w_val);

        $body = '';

        // Kotak petunjuk singkat di halaman awal khusus mode template
        if ($is_template) {
            $petunjuk_xml = rpp_w_para('PETUNJUK PENGISIAN TEMPLATE WORD (.docx) — RPP 1 SEMESTER', array('bold' => true, 'size' => 11, 'color' => '0F4C81', 'after' => 60))
                . rpp_w_para("1. Isi rencana tiap pertemuan langsung pada tabel di bawah ini (jangan ubah teks nama kolom sebelah kiri).\n2. Kolom wajib diisi: B. Tujuan Pembelajaran (TP) * dan C. Materi Pembelajaran *. Kolom lainnya opsional.\n3. Untuk menambah pertemuan baru, cukup copy-paste 1 blok RPP (judul + 2 tabel) ke halaman berikutnya. Blok yang dibiarkan kosong otomatis dilewati saat import.\n4. Setelah selesai diisi, simpan file (.docx) lalu upload kembali pada tombol Import Word di halaman Kerangka Pembelajaran.\n5. Nomor pertemuan akan diurutkan otomatis oleh sistem (1, 2, 3, ...) sesuai urutan blok di dokumen.", array('size' => 10, 'color' => '333333', 'after' => 20, 'line' => 240));
            $body .= rpp_w_table('<w:tr>' . rpp_w_cell($petunjuk_xml, $w_lbl + $w_val, array('bg' => 'EEF4FA', 'pad_top' => 100, 'pad_bot' => 100, 'pad_left' => 140, 'pad_right' => 140)) . '</w:tr>', array($w_lbl + $w_val), '0F4C81', 8);
            $body .= rpp_w_para('', array('after' => 120));
        }

        foreach ($items as $idx => $item) {
            if ($idx > 0) {
                $body .= rpp_w_page_break();
            }

            $pert_no = isset($item['urutan']) && (int)$item['urutan'] > 0 ? (int)$item['urutan'] : ($idx + 1);
            $alokasi = isset($item['alokasi_jam']) ? $item['alokasi_jam'] : '';
            $cp = isset($item['capaian_pembelajaran']) ? $item['capaian_pembelajaran'] : '';
            $indikator = isset($item['indikator']) ? $item['indikator'] : '';
            $tp = isset($item['tujuan_pembelajaran']) ? $item['tujuan_pembelajaran'] : '';
            $materi = isset($item['materi']) ? $item['materi'] : '';
            $strategi = isset($item['strategi_pembelajaran']) ? $item['strategi_pembelajaran'] : '';
            $keg_awal = isset($item['kegiatan_pendahuluan']) ? $item['kegiatan_pendahuluan'] : '';
            $keg_inti = isset($item['kegiatan_inti']) ? $item['kegiatan_inti'] : '';
            $keg_akhir = isset($item['kegiatan_penutup']) ? $item['kegiatan_penutup'] : '';
            $alat_media = isset($item['alat_media']) ? $item['alat_media'] : '';
            $sumber = isset($item['sumber_belajar']) ? $item['sumber_belajar'] : '';
            $keterangan = isset($item['keterangan']) ? $item['keterangan'] : '';

            $body .= rpp_w_para('RENCANA PELAKSANAAN PEMBELAJARAN (RPP)', array('bold' => true, 'size' => 14, 'align' => 'center', 'before' => 60, 'after' => 160));

            // Tabel 1: Identitas Pertemuan
            $hdr_rows_data = array(
                array('NAMA SEKOLAH', $nama_sekolah),
                array('MATA PELAJARAN', $nama_mapel),
                array('TINGKAT / SEMESTER', 'Kelas ' . $tingkat . ' / ' . $semester_label . ' (' . $nama_tahun . ')'),
                array('PERTEMUAN KE', (string)$pert_no),
                array('ALOKASI WAKTU', $alokasi),
                array('CAPAIAN PEMBELAJARAN (CP)', $cp)
            );
            $hdr_rows_xml = '';
            foreach ($hdr_rows_data as $pair) {
                $hdr_rows_xml .= '<w:tr>'
                    . rpp_w_cell(rpp_w_para($pair[0], array('bold' => true, 'size' => 10, 'after' => 0)), $w_lbl, array('bg' => 'F5F7FA', 'pad_top' => 60, 'pad_bot' => 60))
                    . rpp_w_cell(rpp_w_para($pair[1], array('size' => 11, 'after' => 0)), $w_val, array('pad_top' => 60, 'pad_bot' => 60))
                    . '</w:tr>';
            }
            $body .= rpp_w_table($hdr_rows_xml, $w_cols, '000000', 8);
            $body .= rpp_w_para('', array('after' => 120));

            // Tabel 2: Komponen RPP (A - G)
            $content_rows_data = array(
                array('A. Indikator', $indikator, false),
                array('B. Tujuan Pembelajaran (TP) *', $tp, true),
                array('C. Materi Pembelajaran *', $materi, true),
                array('D. Strategi / Model Pembelajaran', $strategi, false),
                array('E1. Kegiatan Pendahuluan', $keg_awal, false),
                array('E2. Kegiatan Inti', $keg_inti, false),
                array('E3. Kegiatan Penutup', $keg_akhir, false),
                array('F. Alat dan Media Pembelajaran', $alat_media, false),
                array('G. Sumber Pembelajaran', $sumber, false),
                array('Catatan / Keterangan', $keterangan, false)
            );
            $cnt_rows_xml = '';
            foreach ($content_rows_data as $row_def) {
                $is_req = $row_def[2];
                $lbl_bg = $is_req ? 'EAF2FB' : 'F5F7FA';
                $lbl_color = $is_req ? '0F4C81' : '000000';
                $min_after = ($row_def[0] === 'E2. Kegiatan Inti') ? 220 : 120;
                $cnt_rows_xml .= '<w:tr>'
                    . rpp_w_cell(rpp_w_para($row_def[0], array('bold' => true, 'size' => 10, 'color' => $lbl_color, 'after' => 0)), $w_lbl, array('bg' => $lbl_bg))
                    . rpp_w_cell(rpp_w_para($row_def[1], array('size' => 11, 'after' => $is_template ? $min_after : 20, 'align' => 'both')), $w_val)
                    . '</w:tr>';
            }
            $body .= rpp_w_table($cnt_rows_xml, $w_cols, '000000', 6);
        }

        // Tanda tangan di akhir dokumen (dalam paragraf biasa agar tidak ikut ter-parse sebagai pertemuan)
        if (!$is_template) {
            $body .= rpp_w_para('', array('after' => 240));
            $ttd_xml = '<w:tr>'
                . rpp_w_cell(rpp_w_para("Mengetahui,\nKepala " . $nama_sekolah . "\n\n\n\n" . ($kepsek_nama !== '' ? $kepsek_nama : '......................................'), array('size' => 11, 'after' => 0)), 4900, array('pad_top' => 40, 'pad_bot' => 40))
                . rpp_w_cell(rpp_w_para("Guru Pengampu / Penyusun Kerangka\n\n\n\n\n" . $guru_nama . ($guru_nip !== '' ? "\nNIP: " . $guru_nip : ''), array('size' => 11, 'after' => 0)), 4900, array('pad_top' => 40, 'pad_bot' => 40))
                . '</w:tr>';
            $body .= rpp_w_table($ttd_xml, array(4900, 4900), 'FFFFFF', 0);
        }

        // Page setup A4 portrait
        $sectPr = '<w:sectPr>'
                . '<w:pgSz w:w="11906" w:h="16838"/>'
                . '<w:pgMar w:top="1020" w:right="1050" w:bottom="1020" w:left="1050" w:header="708" w:footer="708" w:gutter="0"/>'
                . '</w:sectPr>';

        $document_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<w:body>' . $body . $sectPr . '</w:body>'
            . '</w:document>';

        $content_types_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '</Types>';

        $rels_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';

        $doc_rels_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $styles_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults><w:rPrDefault><w:rPr>'
            . '<w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman"/>'
            . '<w:sz w:val="22"/><w:szCs w:val="22"/>'
            . '</w:rPr></w:rPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
            . '</w:styles>';

        $zip = new ZipArchive();
        if ($zip->open($tmp_file, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp_file);
            return false;
        }
        $zip->addFromString('[Content_Types].xml', $content_types_xml);
        $zip->addFromString('_rels/.rels', $rels_xml);
        $zip->addFromString('word/_rels/document.xml.rels', $doc_rels_xml);
        $zip->addFromString('word/styles.xml', $styles_xml);
        $zip->addFromString('word/document.xml', $document_xml);
        $zip->close();

        return $tmp_file;
    }
}

if (!function_exists('rpp_extract_cell_text')) {
    function rpp_extract_cell_text($tcNode, $xpath) {
        $pNodes = $xpath->query('.//w:p', $tcNode);
        $paragraphs = array();
        foreach ($pNodes as $p) {
            $pText = '';
            $nodes = $xpath->query('.//w:t | .//w:br | .//w:tab', $p);
            foreach ($nodes as $nd) {
                if ($nd->localName === 't') {
                    $pText .= $nd->nodeValue;
                } elseif ($nd->localName === 'br') {
                    $pText .= "\n";
                } elseif ($nd->localName === 'tab') {
                    $pText .= ' ';
                }
            }
            $paragraphs[] = rtrim($pText);
        }
        return trim(implode("\n", $paragraphs));
    }
}

if (!function_exists('rpp_empty_item')) {
    function rpp_empty_item() {
        return array(
            'alokasi' => '',
            'cp' => '',
            'indikator' => '',
            'tp' => '',
            'materi' => '',
            'strategi' => '',
            'keg_awal' => '',
            'keg_inti' => '',
            'keg_akhir' => '',
            'alat_media' => '',
            'sumber' => '',
            'keterangan' => ''
        );
    }
}

if (!function_exists('rpp_map_label_to_field')) {
    function rpp_map_label_to_field($label_raw) {
        $h = strtolower(trim(preg_replace('/\s+/', ' ', (string)$label_raw)));
        if ($h === '') return '';
        if (strpos($h, 'alokasi') !== false) return 'alokasi';
        if (strpos($h, 'capaian') !== false || preg_match('/\bcp\b/', $h) || strpos($h, 'standar kompetensi') !== false) return 'cp';
        if (strpos($h, 'indikator') !== false) return 'indikator';
        if (strpos($h, 'tujuan pembelajaran') !== false || preg_match('/\btp\b/', $h)) return 'tp';
        if (strpos($h, 'materi pembelajaran') !== false || strpos($h, 'c. materi') !== false || $h === 'materi') return 'materi';
        if (strpos($h, 'strategi') !== false || strpos($h, 'model pembelajaran') !== false) return 'strategi';
        if (strpos($h, 'pendahuluan') !== false) return 'keg_awal';
        if (strpos($h, 'kegiatan inti') !== false || preg_match('/^e2\./', $h)) return 'keg_inti';
        if (strpos($h, 'penutup') !== false) return 'keg_akhir';
        if (strpos($h, 'alat') !== false || strpos($h, 'media') !== false) return 'alat_media';
        if (strpos($h, 'sumber') !== false) return 'sumber';
        if (strpos($h, 'catatan') !== false || strpos($h, 'keterangan') !== false) return 'keterangan';
        if (strpos($h, 'pertemuan ke') !== false) return '__new_header__';
        return '';
    }
}

if (!function_exists('parse_rpp_docx')) {
    /**
     * Membaca file .docx RPP dan mengembalikan daftar pertemuan yang ditemukan.
     * Return array('ok' => bool, 'error' => string, 'valid_items' => array, 'skipped' => array)
     */
    function parse_rpp_docx($filepath) {
        $zip = new ZipArchive();
        if ($zip->open($filepath) !== true) {
            return array('ok' => false, 'error' => 'File Word (.docx) tidak valid atau rusak.', 'valid_items' => array(), 'skipped' => array());
        }

        $xml_str = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml_str === false || $xml_str === '') {
            return array('ok' => false, 'error' => 'Isi dokumen (word/document.xml) tidak ditemukan.', 'valid_items' => array(), 'skipped' => array());
        }

        $dom = new DOMDocument();
        $prev_err = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml_str);
        libxml_clear_errors();
        libxml_use_internal_errors($prev_err);

        if (!$loaded) {
            return array('ok' => false, 'error' => 'Format XML dalam dokumen Word tidak dapat dibaca.', 'valid_items' => array(), 'skipped' => array());
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $tables = $xpath->query('/w:document/w:body/w:tbl');
        if (!$tables || $tables->length == 0) {
            return array('ok' => false, 'error' => 'Tidak ditemukan tabel format RPP di dalam dokumen Word. Pastikan Anda menggunakan file dari tombol "Unduh Template (.docx)".', 'valid_items' => array(), 'skipped' => array());
        }

        $meetings = array();
        $current = null;
        $found_template_field = false;

        foreach ($tables as $tbl) {
            $rows = $xpath->query('./w:tr', $tbl);
            if (!$rows || $rows->length == 0) continue;

            // Petakan isi tabel ini
            $is_header_table = false;
            $is_content_table = false;
            $tbl_fields = array();

            foreach ($rows as $tr) {
                $tcs = $xpath->query('./w:tc', $tr);
                if (!$tcs || $tcs->length < 2) continue;

                $lbl = rpp_extract_cell_text($tcs->item(0), $xpath);
                $val = rpp_extract_cell_text($tcs->item(1), $xpath);
                $field = rpp_map_label_to_field($lbl);

                if ($field === '__new_header__') {
                    $is_header_table = true;
                } elseif ($field !== '') {
                    $found_template_field = true;
                    $tbl_fields[$field] = $val;
                    if (in_array($field, array('alokasi', 'cp'))) {
                        $is_header_table = true;
                    }
                    if (in_array($field, array('indikator', 'tp', 'materi', 'strategi', 'keg_awal', 'keg_inti', 'keg_akhir', 'alat_media', 'sumber', 'keterangan'))) {
                        $is_content_table = true;
                    }
                }
            }

            // Lewati tabel petunjuk / tabel tanda tangan / tabel tak dikenal
            if (!$is_header_table && !$is_content_table) {
                continue;
            }

            // Mulai pertemuan baru bila bertemu tabel header baru (atau tabel konten tanpa header yang masih kosong)
            if ($is_header_table && !$is_content_table) {
                if ($current !== null) {
                    $meetings[] = $current;
                }
                $current = rpp_empty_item();
            } elseif ($current === null) {
                $current = rpp_empty_item();
            } elseif ($is_content_table && ($current['tp'] !== '' || $current['materi'] !== '') && (isset($tbl_fields['tp']) || isset($tbl_fields['materi']))) {
                // Jika bertemu tabel konten kedua berturut-turut tanpa tabel header di antaranya
                $meetings[] = $current;
                $current = rpp_empty_item();
            }

            foreach ($tbl_fields as $fk => $fv) {
                $current[$fk] = $fv;
            }

            // Jika tabel ini sudah berisi konten lengkap dan tidak ada header berikutnya, tetap biarkan terbuka
            // sampai ketemu header baru atau akhir loop
        }

        if ($current !== null) {
            $meetings[] = $current;
        }

        if (!$found_template_field) {
            return array('ok' => false, 'error' => 'Format tabel tidak dikenali. Pastikan Anda menggunakan template resmi dari tombol "Unduh Template (.docx)".', 'valid_items' => array(), 'skipped' => array());
        }

        $valid_items = array();
        $skipped = array();
        foreach ($meetings as $m_idx => $m) {
            $has_any = false;
            foreach ($m as $v) {
                if (trim($v) !== '') {
                    $has_any = true;
                    break;
                }
            }
            if (!$has_any) {
                continue; // blok pertemuan kosong -> lewati
            }
            if (trim($m['tp']) === '' || trim($m['materi']) === '') {
                $skipped[] = $m_idx + 1;
                continue;
            }
            $valid_items[] = $m;
        }

        return array(
            'ok' => true,
            'error' => '',
            'valid_items' => $valid_items,
            'skipped' => $skipped
        );
    }
}

