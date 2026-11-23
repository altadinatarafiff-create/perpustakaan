<?php
/**
 * Penulis berkas XLSX sederhana tanpa library eksternal.
 * Hanya butuh ekstensi zip yang tersedia di XAMPP.
 *
 * Pemakaian:
 *   skaju_kirim_xlsx('nama.xlsx', [
 *       [['v' => 'Judul', 's' => 1]],
 *       ['Bulan', 'Jumlah'],
 *       ['Nov 2026', 27],
 *   ], ['sheet' => 'Statistik', 'widths' => ['A' => 30, 'B' => 16]]);
 */

function skaju_xlsx_tersedia(): bool
{
    return class_exists('ZipArchive');
}

function skaju_xlsx_kolom(int $index): string
{
    $nama = '';
    $index++;
    while ($index > 0) {
        $sisa = ($index - 1) % 26;
        $nama = chr(65 + $sisa) . $nama;
        $index = intdiv($index - 1, 26);
    }
    return $nama;
}

function skaju_xlsx_teks(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/**
 * @param array $rows Baris; tiap sel skalar, atau ['v' => nilai, 's' => indeks gaya].
 *                    Gaya: 0 biasa, 1 tebal, 2 persen.
 * @param array $opsi 'sheet' => nama sheet, 'widths' => ['A' => 32, ...]
 */
function skaju_kirim_xlsx(string $filename, array $rows, array $opsi = []): void
{
    if (!skaju_xlsx_tersedia()) {
        skaju_kirim_csv(preg_replace('/\.xlsx$/i', '.csv', $filename), $rows);
        return;
    }

    $sheetName = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', (string)($opsi['sheet'] ?? 'Sheet1'));
    $sheetName = substr(trim($sheetName) !== '' ? trim($sheetName) : 'Sheet1', 0, 31);

    $xmlRows = [];
    foreach ($rows as $r => $row) {
        $rowNum = $r + 1;
        $cells = [];
        foreach (array_values($row) as $c => $cell) {
            $col = skaju_xlsx_kolom($c) . $rowNum;
            $style = 0;
            if (is_array($cell)) {
                $style = (int)($cell['s'] ?? 0);
                $cell = $cell['v'] ?? '';
            }
            $sAttr = $style > 0 ? ' s="' . $style . '"' : '';

            if ($cell === null || $cell === '') {
                if ($style > 0) {
                    $cells[] = '<c r="' . $col . '"' . $sAttr . '/>';
                }
                continue;
            }

            if (is_int($cell) || is_float($cell)) {
                $cells[] = '<c r="' . $col . '"' . $sAttr . '><v>' . $cell . '</v></c>';
            } else {
                $cells[] = '<c r="' . $col . '"' . $sAttr . ' t="inlineStr"><is><t xml:space="preserve">'
                    . skaju_xlsx_teks((string)$cell) . '</t></is></c>';
            }
        }
        if ($cells) {
            $xmlRows[] = '<row r="' . $rowNum . '">' . implode('', $cells) . '</row>';
        }
    }

    $colsXml = '';
    foreach (($opsi['widths'] ?? []) as $letter => $width) {
        $n = 0;
        foreach (str_split(strtoupper((string)$letter)) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        $colsXml .= '<col min="' . $n . '" max="' . $n . '" width="' . (float)$width . '" customWidth="1"/>';
    }

    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . ($colsXml ? '<cols>' . $colsXml . '</cols>' : '')
        . '<sheetData>' . implode('', $xmlRows) . '</sheetData>'
        . '</worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2">'
        . '<font><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
        . '</fonts>'
        . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="3">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
        . '<xf numFmtId="9" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
        . '</cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    $files = [
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . skaju_xlsx_teks($sheetName) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>',
        'xl/styles.xml' => $stylesXml,
        'xl/worksheets/sheet1.xml' => $sheetXml,
    ];

    $tmp = tempnam(sys_get_temp_dir(), 'skaju-xlsx-');
    if ($tmp === false) {
        http_response_code(500);
        echo 'Gagal menyiapkan berkas unduhan.';
        exit;
    }

    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        @unlink($tmp);
        http_response_code(500);
        echo 'Gagal menyiapkan berkas unduhan.';
        exit;
    }
    foreach ($files as $name => $content) {
        $zip->addFromString($name, $content);
    }
    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    readfile($tmp);
    @unlink($tmp);
    exit;
}

/**
 * Cadangan bila ekstensi zip tidak tersedia.
 */
function skaju_kirim_csv(string $filename, array $rows): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    foreach ($rows as $row) {
        $sel = [];
        foreach ($row as $cell) {
            $sel[] = is_array($cell) ? ($cell['v'] ?? '') : $cell;
        }
        fputcsv($out, $sel);
    }
    fclose($out);
    exit;
}
