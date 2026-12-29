<?php
/**
 * Generator PDF A4 Landscape murni PHP (tanpa dependency eksternal).
 * Kompatibel penuh dengan PHP 5.6 sampai PHP 8.x.
 * Menggunakan font built-in Helvetica / Helvetica-Bold (PDF 1.4).
 */
class KokuSimplePDF {
    var $pageW = 841.89; // A4 Landscape width in pt
    var $pageH = 595.28; // A4 Landscape height in pt
    var $marginL = 28;
    var $marginR = 28;
    var $marginT = 28;
    var $marginB = 28;
    var $pages = array();
    var $curPage = -1;
    var $y = 28;

    function addPage() {
        $this->pages[] = '';
        $this->curPage = count($this->pages) - 1;
        $this->y = $this->marginT;
    }

    function contentW() {
        return $this->pageW - $this->marginL - $this->marginR;
    }

    function pdfY($topY) {
        return $this->pageH - $topY;
    }

    function out($cmd) {
        $this->pages[$this->curPage] .= $cmd . "\n";
    }

    function cleanText($str) {
        $str = (string)$str;
        $str = str_replace(array("\r\n", "\r"), "\n", $str);
        if (function_exists('iconv')) {
            $conv = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $str);
            if ($conv !== false) $str = $conv;
        }
        $str = preg_replace('/[^\x20-\x7E\xA0-\xFF\n]/', ' ', $str);
        return $str;
    }

    function escapeStr($str) {
        $str = str_replace('\\', '\\\\', $str);
        $str = str_replace('(', '\\(', $str);
        $str = str_replace(')', '\\)', $str);
        return $str;
    }

    function estTextW($str, $size) {
        // Perkiraan lebar karakter rata-rata Helvetica (~0.52 * fontSize)
        return strlen($str) * $size * 0.50;
    }

    function wrapLines($text, $maxW, $size) {
        $text = $this->cleanText($text);
        $paragraphs = explode("\n", $text);
        $lines = array();
        $usableW = max(10, $maxW);
        foreach ($paragraphs as $para) {
            $para = trim($para);
            if ($para === '') {
                $lines[] = '';
                continue;
            }
            $words = preg_split('/\s+/', $para);
            $cur = '';
            foreach ($words as $w) {
                $test = ($cur === '') ? $w : ($cur . ' ' . $w);
                if ($this->estTextW($test, $size) <= $usableW) {
                    $cur = $test;
                } else {
                    if ($cur !== '') $lines[] = $cur;
                    // Jika satu kata lebih panjang dari kolom, potong per karakter
                    if ($this->estTextW($w, $size) > $usableW) {
                        $maxChars = max(1, (int)floor($usableW / ($size * 0.50)));
                        while (strlen($w) > $maxChars) {
                            $lines[] = substr($w, 0, $maxChars);
                            $w = substr($w, $maxChars);
                        }
                        $cur = $w;
                    } else {
                        $cur = $w;
                    }
                }
            }
            if ($cur !== '') $lines[] = $cur;
        }
        return empty($lines) ? array('') : $lines;
    }

    function setFillRGB($r, $g, $b) {
        $this->out(sprintf('%.3f %.3f %.3f rg', $r / 255, $g / 255, $b / 255));
    }

    function setStrokeRGB($r, $g, $b) {
        $this->out(sprintf('%.3f %.3f %.3f RG', $r / 255, $g / 255, $b / 255));
    }

    function rect($x, $topY, $w, $h, $fillRGB = null, $stroke = true) {
        $by = $this->pdfY($topY + $h);
        if ($fillRGB !== null) {
            $this->setFillRGB($fillRGB[0], $fillRGB[1], $fillRGB[2]);
            $this->out(sprintf('%.2f %.2f %.2f %.2f re f', $x, $by, $w, $h));
        }
        if ($stroke) {
            $this->setStrokeRGB(60, 60, 60);
            $this->out('0.5 w');
            $this->out(sprintf('%.2f %.2f %.2f %.2f re S', $x, $by, $w, $h));
        }
    }

    function line($x1, $y1, $x2, $y2, $width = 1.0) {
        $this->setStrokeRGB(0, 0, 0);
        $this->out(sprintf('%.2f w %.2f %.2f m %.2f %.2f l S', $width, $x1, $this->pdfY($y1), $x2, $this->pdfY($y2)));
    }

    function drawText($x, $topY, $str, $size = 9, $bold = false, $colorRGB = array(17, 17, 17)) {
        $str = $this->escapeStr($this->cleanText($str));
        $font = $bold ? 'F2' : 'F1';
        $this->setFillRGB($colorRGB[0], $colorRGB[1], $colorRGB[2]);
        $this->out(sprintf('BT /%s %.2f Tf %.2f %.2f Td (%s) Tj ET', $font, $size, $x, $this->pdfY($topY), $str));
    }

    function drawCell($x, $topY, $w, $h, $text, $size = 7.5, $bold = false, $align = 'L', $fillRGB = null, $valign = 'T') {
        $this->rect($x, $topY, $w, $h, $fillRGB, true);
        $padX = 3.5;
        $lineH = $size * 1.28;
        $lines = $this->wrapLines($text, $w - ($padX * 2), $size);
        $totalTextH = count($lines) * $lineH;

        if ($valign === 'M') {
            $curTopY = $topY + max(0, ($h - $totalTextH) / 2) + $size;
        } else {
            $curTopY = $topY + 3.0 + $size;
        }

        foreach ($lines as $ln) {
            if ($curTopY > $topY + $h - 1.0) break;
            $tw = $this->estTextW($ln, $size);
            if ($align === 'C') {
                $tx = $x + max($padX, ($w - $tw) / 2);
            } elseif ($align === 'R') {
                $tx = $x + max($padX, $w - $padX - $tw);
            } else {
                $tx = $x + $padX;
            }
            $this->drawText($tx, $curTopY, $ln, $size, $bold);
            $curTopY += $lineH;
        }
    }

    function measureRowHeight($cells, $widths, $size = 7.5, $minH = 15) {
        $lineH = $size * 1.28;
        $maxLines = 1;
        foreach ($cells as $i => $cell) {
            $txt = is_array($cell) ? $cell['text'] : $cell;
            $lines = $this->wrapLines($txt, $widths[$i] - 7, $size);
            if (count($lines) > $maxLines) $maxLines = count($lines);
        }
        return max($minH, ($maxLines * $lineH) + 6);
    }

    function drawHeader($namaSekolah, $judul, $alamat = '') {
        $cx = $this->marginL;
        $cw = $this->contentW();
        $t1 = strtoupper($this->cleanText($namaSekolah));
        $t2 = strtoupper($this->cleanText($judul));
        $this->drawText($cx + max(0, ($cw - $this->estTextW($t1, 13)) / 2), $this->y + 12, $t1, 13, true);
        $this->y += 16;
        $this->drawText($cx + max(0, ($cw - $this->estTextW($t2, 10.5)) / 2), $this->y + 10, $t2, 10.5, false);
        $this->y += 14;
        if (trim($alamat) !== '') {
            $t3 = $this->cleanText($alamat);
            $this->drawText($cx + max(0, ($cw - $this->estTextW($t3, 8)) / 2), $this->y + 8, $t3, 8, false, array(80, 80, 80));
            $this->y += 11;
        }
        $this->line($this->marginL, $this->y + 3, $this->pageW - $this->marginR, $this->y + 3, 1.4);
        $this->y += 12;
    }

    function drawMeta($rows) {
        $cw = $this->contentW();
        $colW = $cw / 2;
        foreach ($rows as $r) {
            $this->drawText($this->marginL, $this->y + 8, $r[0], 8.5, true);
            $this->drawText($this->marginL + 92, $this->y + 8, ': ' . $r[1], 8.5, false);
            $this->drawText($this->marginL + $colW, $this->y + 8, $r[2], 8.5, true);
            $this->drawText($this->marginL + $colW + 96, $this->y + 8, ': ' . $r[3], 8.5, false);
            $this->y += 13;
        }
        $this->y += 6;
    }

    function drawSignature($title, $nama, $nip) {
        if ($this->y + 72 > $this->pageH - $this->marginB) {
            $this->addPage();
        }
        $this->y += 16;
        $sx = $this->pageW - $this->marginR - 200;
        $this->drawText($sx + max(0, (200 - $this->estTextW($title, 8.5)) / 2), $this->y + 8, $title, 8.5, false);
        $this->y += 44;
        $this->drawText($sx + max(0, (200 - $this->estTextW($nama, 8.5)) / 2), $this->y + 8, $nama, 8.5, true);
        $this->y += 11;
        $nipTxt = 'NIP. ' . $nip;
        $this->drawText($sx + max(0, (200 - $this->estTextW($nipTxt, 8)) / 2), $this->y + 8, $nipTxt, 8, false);
    }

    function outputDownload($filename) {
        $objects = array();
        // 1: Catalog, 2: Pages, 3: Font F1 (Helvetica), 4: Font F2 (Helvetica-Bold)
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";

        $kids = array();
        $nextId = 5;
        foreach ($this->pages as $content) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $kids[] = $pageId . ' 0 R';
            $objects[$contentId] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>",
                $this->pageW, $this->pageH, $contentId
            );
        }
        $objects[2] = "<< /Type /Pages /Count " . count($kids) . " /Kids [ " . implode(' ', $kids) . " ] >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = array();
        foreach ($objects as $id => $obj) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $obj . "\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $maxId = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($maxId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxId; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", isset($offsets[$i]) ? $offsets[$i] : 0);
        }
        $pdf .= "trailer\n<< /Size " . ($maxId + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefPos . "\n%%EOF";

        if (ob_get_length()) @ob_clean();
        $safe = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $safe . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $pdf;
        exit;
    }
}
