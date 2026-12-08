<?php

namespace App\Services;

use App\Models\OfficerReport;
use Exception;
use ZipArchive;

class NominatifExcelExporter
{
    /**
     * Generate Daftar Nominatif Perjadin (.xlsx) matching the official BPS "honor petugas" layout.
     *
     * @param string $outputPath
     * @param array<string, mixed> $meta
     * @param array<int, array<string, mixed>> $rows
     */
    public function export(string $outputPath, array $meta, array $rows): void
    {
        $zip = new ZipArchive();
        if ($zip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new Exception('Tidak dapat membuat berkas Excel Daftar Nominatif.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
  <Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>
</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
  <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>
</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <fileVersion appName="xl" lastEdited="6" lowestEdited="5" rupBuild="14420"/>
  <workbookPr/>
  <bookViews>
    <workbookView xWindow="0" yWindow="0" windowWidth="28800" windowHeight="11415"/>
  </bookViews>
  <sheets>
    <sheet name="honor petugas" sheetId="1" r:id="rId1"/>
  </sheets>
  <calcPr calcId="152511" fullCalcOnLoad="1"/>
</workbook>');

        // Style IDs:
        // 0: default regular 10pt
        // 1: title bold 11pt
        // 2: table header bold centered wrapped + thin border + light gray fill
        // 3: table sub-header (1)-(8) centered + thin border
        // 4: data text left + thin border
        // 5: data text center + thin border
        // 6: data number (#,##0) right + thin border
        // 7: data integer (0) center + thin border
        // 8: total label bold centered + thin border
        // 9: total number bold (#,##0) right + thin border
        // 10: total integer bold (0) center + thin border
        // 11: terbilang italic bold left
        // 12: metadata bold
        // 13: signature bold
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <numFmts count="1">
    <numFmt numFmtId="164" formatCode="#,##0"/>
  </numFmts>
  <fonts count="4">
    <font><sz val="10"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><name val="Calibri"/></font>
    <font><b/><i/><sz val="10"/><name val="Calibri"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FF000000"/></left>
      <right style="thin"><color rgb="FF000000"/></right>
      <top style="thin"><color rgb="FF000000"/></top>
      <bottom style="thin"><color rgb="FF000000"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="14">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="1" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="164" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="1" fontId="2" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>
  </cellXfs>
  <cellStyles count="1">
    <cellStyle name="Normal" xfId="0" builtinId="0"/>
  </cellStyles>
  <dxfs count="0"/>
  <tableStyles count="0" defaultTableStyle="TableStyleMedium2" defaultPivotStyle="PivotStyleLight16"/>
</styleSheet>');

        $sharedStrings = [];
        $sharedIndex = [];
        $sharedStringRefs = 0;
        $addString = static function (string $text) use (&$sharedStrings, &$sharedIndex, &$sharedStringRefs): int {
            $utf8 = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
            $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $utf8);
            $safe = $cleaned !== null ? $cleaned : '';
            $sharedStringRefs++;
            if (isset($sharedIndex[$safe])) {
                return $sharedIndex[$safe];
            }
            $idx = count($sharedStrings);
            $sharedStrings[] = $safe;
            $sharedIndex[$safe] = $idx;
            return $idx;
        };

        $sheetRows = [];
        $merges = [];

        $setStringCell = static function (int $row, string $col, string $val, int $style = 0) use (&$sheetRows, $addString): void {
            $idx = $addString($val);
            $sheetRows[$row][$col] = '<c r="' . $col . $row . '" t="s" s="' . $style . '"><v>' . $idx . '</v></c>';
        };
        $setEmptyCell = static function (int $row, string $col, int $style = 0) use (&$sheetRows): void {
            $sheetRows[$row][$col] = '<c r="' . $col . $row . '" s="' . $style . '"/>';
        };
        $setNumericCell = static function (int $row, string $col, int|float $val, int $style = 6) use (&$sheetRows): void {
            $sheetRows[$row][$col] = '<c r="' . $col . $row . '" s="' . $style . '"><v>' . (int) round((float) $val) . '</v></c>';
        };
        $setFormulaCell = static function (int $row, string $col, string $formula, int|float $cachedValue, int $style = 6) use (&$sheetRows): void {
            $safeFormula = htmlspecialchars($formula, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $sheetRows[$row][$col] = '<c r="' . $col . $row . '" s="' . $style . '"><f>' . $safeFormula . '</f><v>' . (int) round((float) $cachedValue) . '</v></c>';
        };

        // Row 1 & 2: Title & Basis ST
        $setStringCell(1, 'B', (string) ($meta['title_text'] ?? 'Daftar Penerima Perjalanan Dinas'), 1);
        $merges[] = 'B1:L1';
        $setStringCell(2, 'B', (string) ($meta['st_text'] ?? ''), 0);
        $merges[] = 'B2:L2';

        // Rows 3-11: Metadata block
        $metaRows = [
            3 => ['Program', (string) ($meta['program_text'] ?? '')],
            4 => ['Kegiatan', (string) ($meta['kegiatan_text'] ?? '')],
            5 => ['KRO', (string) ($meta['kro_text'] ?? '')],
            6 => ['RO', (string) ($meta['ro_text'] ?? '')],
            7 => ['Komponen', (string) ($meta['komponen_text'] ?? '')],
            8 => ['Sub Komponen', (string) ($meta['sub_komponen_text'] ?? '')],
            9 => ['Akun', (string) ($meta['akun_text'] ?? '')],
            10 => ['Bulan', (string) ($meta['bulan_text'] ?? '')],
            11 => ['Kabupaten/Kota', (string) ($meta['kabupaten_text'] ?? 'Kolaka Utara')],
        ];
        foreach ($metaRows as $r => [$label, $val]) {
            $setStringCell($r, 'B', $label, 0);
            $setStringCell($r, 'C', ':', 0);
            $setStringCell($r, 'D', $val, 0);
        }

        // Row 12: MAK & No
        $makDisplay = trim((string) ($meta['mak_code'] ?? ''));
        $noDisplay = trim((string) ($meta['nomor_daftar'] ?? ''));
        $setStringCell(12, 'I', 'MAK : ' . $makDisplay, 12);
        $setStringCell(12, 'K', 'No : ' . $noDisplay, 12);

        // Rows 13-15: Table Header
        $headerGridCols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];
        foreach ([13, 14, 15] as $hr) {
            foreach ($headerGridCols as $hc) {
                $setEmptyCell($hr, $hc, 2);
            }
        }
        $setStringCell(13, 'A', 'No.', 2);
        $setStringCell(13, 'B', 'N A M A', 2);
        $setStringCell(13, 'E', 'Translok', 2);
        $setStringCell(14, 'E', 'per O-P', 2);
        $setStringCell(15, 'E', '(Rp.)', 2);
        $setStringCell(13, 'F', "Banyaknya\nO-P", 2);
        $setStringCell(13, 'G', 'Jumlah', 2);
        $setStringCell(14, 'G', 'Bruto', 2);
        $setStringCell(15, 'G', '(Rp.)', 2);
        $setStringCell(13, 'H', 'Potongan PPh', 2);
        $setStringCell(14, 'H', 'Pasal 21', 2);
        $setStringCell(15, 'H', '(Rp.)', 2);
        $setStringCell(13, 'I', 'Jumlah yang', 2);
        $setStringCell(14, 'I', 'diterima', 2);
        $setStringCell(15, 'I', '(Rp.)', 2);
        $setStringCell(13, 'K', 'No. Rekening', 2);

        $merges[] = 'A13:A15';
        $merges[] = 'B13:D15';
        $merges[] = 'F13:F15';
        $merges[] = 'I13:J13';
        $merges[] = 'I14:J14';
        $merges[] = 'I15:J15';
        $merges[] = 'K13:L15';

        // Row 16: Column numbers (1)-(8)
        $subHeaders = [
            'A' => '(1)',
            'B' => '(2)',
            'E' => '(3)',
            'F' => '(4)',
            'G' => '(5)',
            'H' => '(6)',
            'I' => '(7)',
            'K' => '(8)',
        ];
        foreach ($headerGridCols as $hc) {
            if (isset($subHeaders[$hc])) {
                $setStringCell(16, $hc, $subHeaders[$hc], 3);
            } else {
                $setEmptyCell(16, $hc, 3);
            }
        }
        $merges[] = 'B16:D16';
        $merges[] = 'I16:J16';
        $merges[] = 'K16:L16';

        // Data rows starting at row 18
        $firstDataRow = 18;
        $totalQty = 0;
        $totalBruto = 0;
        $totalPph = 0;
        $totalNet = 0;

        foreach (array_values($rows) as $idx => $item) {
            $r = $firstDataRow + $idx;
            $rate = max(0, (int) round((float) ($item['rate'] ?? 0)));
            $qty = max(1, (int) round((float) ($item['qty'] ?? 1)));
            $pph = max(0, (int) round((float) ($item['pph'] ?? 0)));
            $bruto = $rate * $qty;
            $net = max(0, $bruto - $pph);

            $totalQty += $qty;
            $totalBruto += $bruto;
            $totalPph += $pph;
            $totalNet += $net;

            $setNumericCell($r, 'A', $idx + 1, 5);
            $setStringCell($r, 'B', (string) ($item['name'] ?? '-'), 4);
            $setEmptyCell($r, 'C', 4);
            $setEmptyCell($r, 'D', 4);
            $merges[] = "B{$r}:D{$r}";

            $setNumericCell($r, 'E', $rate, 6);
            $setNumericCell($r, 'F', $qty, 7);
            $setFormulaCell($r, 'G', "E{$r}*F{$r}", $bruto, 6);
            $setNumericCell($r, 'H', $pph, 6);
            $setFormulaCell($r, 'I', "E{$r}*F{$r}-H{$r}", $net, 6);
            $setEmptyCell($r, 'J', 6);
            $merges[] = "I{$r}:J{$r}";

            $setStringCell($r, 'K', trim((string) ($item['bank_name'] ?? '')), 5);
            $setStringCell($r, 'L', trim((string) ($item['bank_account'] ?? '')), 4);
        }

        $lastDataRow = $firstDataRow + max(0, count($rows) - 1);
        $sumRow = $firstDataRow + count($rows) + 1;

        // Summary Row (JUMLAH)
        foreach ($headerGridCols as $hc) {
            $setEmptyCell($sumRow, $hc, 8);
        }
        $setStringCell($sumRow, 'B', 'JUMLAH', 8);
        $merges[] = "B{$sumRow}:D{$sumRow}";
        if (count($rows) > 0) {
            $setFormulaCell($sumRow, 'F', "SUM(F{$firstDataRow}:F{$lastDataRow})", $totalQty, 10);
            $setFormulaCell($sumRow, 'G', "SUM(G{$firstDataRow}:G{$lastDataRow})", $totalBruto, 9);
            $setFormulaCell($sumRow, 'H', "SUM(H{$firstDataRow}:H{$lastDataRow})", $totalPph, 9);
            $setFormulaCell($sumRow, 'I', "SUM(I{$firstDataRow}:I{$lastDataRow})", $totalNet, 9);
        } else {
            $setNumericCell($sumRow, 'F', 0, 10);
            $setNumericCell($sumRow, 'G', 0, 9);
            $setNumericCell($sumRow, 'H', 0, 9);
            $setNumericCell($sumRow, 'I', 0, 9);
        }
        $setEmptyCell($sumRow, 'J', 9);
        $merges[] = "I{$sumRow}:J{$sumRow}";

        // Terbilang Row
        $terbilangRow = $sumRow + 1;
        $terbilangText = '(' . OfficerReport::terbilang($totalNet) . ' Rupiah)';
        $setStringCell($terbilangRow, 'G', $terbilangText, 11);
        $merges[] = "G{$terbilangRow}:L{$terbilangRow}";

        // Signature Block
        $sigRow = $terbilangRow + 2;
        $setStringCell($sigRow, 'K', (string) ($meta['signing_place_date'] ?? 'Lasusua, ' . now()->locale('id')->translatedFormat('j F Y')), 0);
        $merges[] = "K{$sigRow}:L{$sigRow}";

        $setStringCell($sigRow + 1, 'B', 'Lunas pada tanggal', 0);
        $setStringCell($sigRow + 1, 'G', 'Setuju Dibayar', 0);
        $merges[] = 'K' . ($sigRow + 1) . ':L' . ($sigRow + 1);

        $setStringCell($sigRow + 2, 'B', 'Bendahara Pengeluaran,', 0);
        $setStringCell($sigRow + 2, 'G', 'Pejabat Pembuat Komitmen', 0);
        $setStringCell($sigRow + 2, 'K', 'Pembuat Daftar', 0);
        $merges[] = 'K' . ($sigRow + 2) . ':L' . ($sigRow + 2);

        $setStringCell($sigRow + 3, 'B', 'BPS Kabupaten Kolaka Utara', 0);
        $setStringCell($sigRow + 3, 'G', 'BPS Kabupaten Kolaka Utara', 0);
        $merges[] = 'K' . ($sigRow + 3) . ':L' . ($sigRow + 3);

        $nameRow = $sigRow + 7;
        $nipRow = $sigRow + 8;

        $setStringCell($nameRow, 'B', (string) ($meta['treasurer_name'] ?? 'Nasrullah, A.Md.Stat.'), 13);
        $setStringCell($nipRow, 'B', 'NIP. ' . trim((string) ($meta['treasurer_nip'] ?? '199406092022031007')), 0);

        $setStringCell($nameRow, 'G', (string) ($meta['ppk_name'] ?? 'Hidayatullah, SE'), 13);
        $setStringCell($nipRow, 'G', 'NIP ' . trim((string) ($meta['ppk_nip'] ?? '198510292011011009')), 0);

        $setStringCell($nameRow, 'K', (string) ($meta['maker_name'] ?? ''), 13);
        $merges[] = "K{$nameRow}:L{$nameRow}";
        $makerNip = trim((string) ($meta['maker_nip'] ?? ''));
        $setStringCell($nipRow, 'K', $makerNip !== '' ? 'NIP ' . $makerNip : '', 0);
        $merges[] = "K{$nipRow}:L{$nipRow}";

        $ssXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . $sharedStringRefs . '" uniqueCount="' . count($sharedStrings) . '">';
        foreach ($sharedStrings as $str) {
            $ssXml .= '<si><t xml:space="preserve">' . htmlspecialchars($str, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</t></si>';
        }
        $ssXml .= '</sst>';
        $zip->addFromString('xl/sharedStrings.xml', $ssXml);

        // Column widths A..L (1..12) without spacer column between Jumlah yang diterima & No. Rekening
        $colWidths = [
            1 => 5,
            2 => 15,
            3 => 3,
            4 => 22,
            5 => 14,
            6 => 12,
            7 => 15,
            8 => 14,
            9 => 10,
            10 => 10,
            11 => 9,
            12 => 21,
        ];
        $colsXml = '<cols>';
        foreach ($colWidths as $colIdx => $w) {
            $colsXml .= '<col min="' . $colIdx . '" max="' . $colIdx . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $colOrder = ['A' => 1, 'B' => 2, 'C' => 3, 'D' => 4, 'E' => 5, 'F' => 6, 'G' => 7, 'H' => 8, 'I' => 9, 'J' => 10, 'K' => 11, 'L' => 12];
        ksort($sheetRows);
        $rowsXml = '';
        foreach ($sheetRows as $rNum => $cells) {
            uksort($cells, static fn ($a, $b) => ($colOrder[$a] ?? 99) <=> ($colOrder[$b] ?? 99));
            $htAttr = ($rNum === 13 || $rNum === 14 || $rNum === 15) ? ' ht="18" customHeight="1"' : '';
            $rowsXml .= '<row r="' . $rNum . '"' . $htAttr . '>' . implode('', $cells) . '</row>';
        }

        $mergeXml = '';
        if (!empty($merges)) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $ref) {
                $mergeXml .= '<mergeCell ref="' . $ref . '"/>';
            }
            $mergeXml .= '</mergeCells>';
        }

        $maxRow = !empty($sheetRows) ? max(array_keys($sheetRows)) : 1;
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <dimension ref="A1:L' . $maxRow . '"/>
  <sheetViews>
    <sheetView tabSelected="1" workbookViewId="0"/>
  </sheetViews>
  <sheetFormatPr defaultRowHeight="15"/>
  ' . $colsXml . '
  <sheetData>' . $rowsXml . '</sheetData>
  ' . $mergeXml . '
  <pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>
</worksheet>';

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();
    }
}
