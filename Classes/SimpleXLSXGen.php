<?php
/*
 * SimpleXLSXGen v0.5 (compatible PHP 5.3 – PHP 7)
 * Author: Shuchkin
 * Source: https://github.com/shuchkin/simplexlsxgen
 */

class SimpleXLSXGen {

    public $rows = array();
    public $name = 'sheet1';

    public static function fromArray($array) {
        $xlsx = new self();
        $xlsx->rows = $array;
        return $xlsx;
    }

    public function setSheetName($name) {
        $this->name = $name;
        return $this;
    }

    public function saveAs($filename) {
        file_put_contents($filename, $this->generate());
    }

    public function downloadAs($filename) {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $this->generate();
        exit();
    }

    private function generate() {

        $temp = sys_get_temp_dir() . '/xlsxgen_' . md5(time() . rand());

        mkdir($temp);
        mkdir($temp . "/_rels");
        mkdir($temp . "/xl");
        mkdir($temp . "/xl/_rels");
        mkdir($temp . "/xl/worksheets");

        // [Content_Types].xml
        $this->zipWrite($temp . '/[Content_Types].xml', $this->contentTypesXML());

        // _rels/.rels
        $this->zipWrite($temp . '/_rels/.rels', $this->rootRelsXML());

        // xl/workbook.xml
        $this->zipWrite($temp . '/xl/workbook.xml', $this->workbookXML());

        // xl/_rels/workbook.xml.rels
        $this->zipWrite($temp . '/xl/_rels/workbook.xml.rels', $this->workbookRelsXML());

        // xl/worksheets/sheet1.xml
        $this->zipWrite($temp . '/xl/worksheets/sheet1.xml', $this->sheetXML());

        // Zip final
        $zipname = tempnam(sys_get_temp_dir(), "xlsx_");
        $zip = new ZipArchive();
        $zip->open($zipname, ZipArchive::CREATE);

        $this->folderToZip($temp, $zip, strlen($temp . '/'));
        $zip->close();

        $data = file_get_contents($zipname);

        // Cleanup
        $this->deleteDirectory($temp);
        @unlink($zipname);

        return $data;
    }

    private function sheetXML() {

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        $rownum = 1;

        foreach ($this->rows as $row) {
            $xml .= '<row r="' . $rownum . '">';
            $col = 0;

            foreach ($row as $cell) {
                $colLetters = $this->columnLetter($col + 1);
                $xml .= '<c r="' . $colLetters . $rownum . '" t="inlineStr"><is><t>'
                . htmlspecialchars($cell) .
                '</t></is></c>';
                $col++;
            }

            $xml .= '</row>';
            $rownum++;
        }

        $xml .= '</sheetData></worksheet>';
        return $xml;
    }

    private function workbookXML() {
        return '<?xml version="1.0" encoding="UTF-8"?>
        <workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"
        xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
            <sheets>
                <sheet name="' . htmlspecialchars($this->name) . '" sheetId="1" r:id="rId1"/>
            </sheets>
        </workbook>';
    }

    private function rootRelsXML() {
        return '<?xml version="1.0" encoding="UTF-8"?>
        <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
            <Relationship Id="rId1"
            Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument"
            Target="xl/workbook.xml"/>
        </Relationships>';
    }

    private function workbookRelsXML() {
        return '<?xml version="1.0" encoding="UTF-8"?>
        <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
            <Relationship Id="rId1"
            Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"
            Target="worksheets/sheet1.xml"/>
        </Relationships>';
    }

    private function contentTypesXML() {
        return '<?xml version="1.0" encoding="UTF-8"?>
        <Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
            <Default Extension="xml" ContentType="application/xml"/>
            <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
            <Override PartName="/xl/workbook.xml"
            ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
            <Override PartName="/xl/worksheets/sheet1.xml"
            ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
        </Types>';
    }

    private function columnLetter($c) {
        $s = '';
        while ($c > 0) {
            $r = ($c - 1) % 26;
            $s = chr(65 + $r) . $s;
            $c = intval(($c - $r) / 26);
        }
        return $s;
    }

    private function zipWrite($file, $content) {
        file_put_contents($file, $content);
    }

    private function folderToZip($folder, &$zip, $rootLen) {
        $handle = opendir($folder);
        while ($f = readdir($handle)) {
            if ($f != '.' && $f != '..') {
                $path = $folder . '/' . $f;
                $local = substr($path, $rootLen);

                if (is_dir($path)) {
                    $zip->addEmptyDir($local);
                    $this->folderToZip($path, $zip, $rootLen);
                } else {
                    $zip->addFile($path, $local);
                }
            }
        }
    }

    private function deleteDirectory($dir) {
        if (!is_dir($dir)) return;

        $files = scandir($dir);
        foreach ($files as $file) {
            if ($file != "." && $file != "..") {
                $path = $dir . '/' . $file;
                if (is_dir($path)) $this->deleteDirectory($path);
                else @unlink($path);
            }
        }
        @rmdir($dir);
    }
}

?>
