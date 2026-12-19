<?php

declare(strict_types=1);

/**
 * Pure-PHP XLSX generator for WorkSync DTR Generator.
 * Produces a valid OpenXML (.xlsx) workbook matching the exact sample DTR spreadsheet layout,
 * complete with live Excel formulas, merged holiday cells, currency formatting, and styled headers.
 */

function dtr_xml_escape(string $s): string
{
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/**
 * Convert YYYY-MM-DD to Excel serial date number (1900 date system).
 */
function dtr_excel_date_serial(string $ymd): ?float
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($ymd), $m)) {
        return null;
    }
    $utc = gmmktime(0, 0, 0, (int)$m[2], (int)$m[3], (int)$m[1]);
    if ($utc === false) return null;
    // Excel epoch: 1899-12-30 (accounts for 1900 leap-year bug)
    $epoch = gmmktime(0, 0, 0, 12, 30, 1899);
    return round(($utc - $epoch) / 86400);
}

/**
 * Convert H:M:S or HH:MM:SS (or YYYY-MM-DD HH:MM:SS) to Excel time fraction (0..1).
 */
function dtr_excel_time_fraction(?string $val): ?float
{
    if ($val === null || trim($val) === '') return null;
    $s = trim($val);
    if (preg_match('/(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $s, $m)) {
        $sec = ((int)$m[1] * 3600) + ((int)$m[2] * 60) + (int)($m[3] ?? 0);
        return $sec / 86400.0;
    }
    return null;
}

/**
 * Convert seconds duration to Excel time fraction.
 */
function dtr_excel_duration_fraction(int $seconds): float
{
    return max(0, $seconds) / 86400.0;
}

/**
 * Build an .xlsx file in a temporary path and return the binary string.
 *
 * Expected $payload structure:
 * [
 *   'rows' => [
 *      [
 *        'type'            => 'work' | 'holiday',
 *        'username'        => 'sample',
 *        'work_date'       => '2026-11-16',
 *        'time_in'         => '09:01:06',
 *        'break_in'        => '14:01:54',
 *        'break_out'       => '15:58:35',
 *        'time_out'        => '17:01:49',
 *        'worked_sec'      => 21842,
 *        'worked_min'      => 364,
 *        'break_sec'       => 7001,
 *        'break_min'       => 116,
 *        'late_min'        => 1,
 *        'overbreak_min'   => 56,
 *        'holiday_label'   => 'THANKSGIVING DAY',
 *      ],
 *      ...
 *   ],
 *   'summary' => [
 *      'no_of_days'       => 21,
 *      'days_work'        => 11,
 *      'rate'             => 10000.00,
 *      'per_day'          => 476.19,
 *      'amount'           => 5238.10,
 *      'per_min_rate'     => 0.99,
 *      'total_late_min'   => 4,
 *      'total_overbreak'  => 94,
 *      'gross'            => 0.00,
 *      'gross_deductions' => 0.00,
 *      'ment_label'       => 'Ment 2 PD',
 *      'company_label'    => 'USINTELLIX',
 *      'deduction'        => 93.06,
 *      'share_label'      => 'Share',
 *      'share'            => 200.00,
 *      'payout_label'     => 'GCASH',
 *      'currency'         => '₱',
 *   ],
 *   'sheet_title' => 'DTR'
 * ]
 */
function dtr_build_xlsx_binary(array $payload): string
{
    if (!class_exists('ZipArchive')) {
        throw new Exception('PHP ZipArchive extension is required for Excel (.xlsx) export.');
    }

    $rows    = $payload['rows'] ?? [];
    $summary = $payload['summary'] ?? [];
    $currency = (string)($summary['currency'] ?? '₱');
    $sheetTitle = preg_replace('/[\[\]\:\*\?\/\\\\]/', '', (string)($payload['sheet_title'] ?? 'DTR'));
    $sheetTitle = mb_substr(trim($sheetTitle) ?: 'DTR', 0, 31);

    $noOfDays        = max(1, (float)($summary['no_of_days'] ?? 21));
    $daysWork        = (float)($summary['days_work'] ?? count($rows));
    $rate            = (float)($summary['rate'] ?? 0);
    $perMinRate      = (float)($summary['per_min_rate'] ?? 0);
    $totalLateMin    = array_key_exists('total_late_min', $summary)
        ? (int)$summary['total_late_min']
        : array_sum(array_map(static function ($r) {
            return (($r['type'] ?? 'work') === 'work') ? (int)($r['late_min'] ?? 0) : 0;
        }, $rows));
    $totalOverbreak  = (int)($summary['total_overbreak'] ?? 0);
    $gross           = (float)($summary['gross'] ?? 0);
    $grossDeductions = (float)($summary['gross_deductions'] ?? 0);
    $mentLabel       = (string)($summary['ment_label'] ?? 'Ment 2 PD');
    $companyLabel    = (string)($summary['company_label'] ?? 'NET PAY');
    $deduction       = (float)($summary['deduction'] ?? 0);
    $shareLabel      = (string)($summary['share_label'] ?? 'Share');
    $share           = (float)($summary['share'] ?? 0);
    $payoutLabel     = (string)($summary['payout_label'] ?? 'GCASH');

    $perDayVal = $noOfDays > 0 ? ($rate / $noOfDays) : 0.0;
    $amountVal = $perDayVal * $daysWork;
    $mentVal   = $gross - $grossDeductions;
    $compVal   = $amountVal - $mentVal;
    $payoutVal = $compVal - $deduction - $share;

    // Style indexes (defined in styles.xml below):
    // 0: default
    // 1: table header (bold, indigo-slate fill, centered, thin border)
    // 2: text cell (thin border)
    // 3: center integer cell (thin border)
    // 4: date cell (yyyy-mm-dd, centered, thin border)
    // 5: time cell (h:mm:ss, centered, thin border)
    // 6: duration H:M:S cell ([h]:mm:ss, centered, thin border)
    // 7: overbreak highlight cell (soft red text, centered, thin border)
    // 8: holiday merged banner cell (bold, soft amber fill, centered, thin border)
    // 9: summary header cell (bold, dark indigo/teal fill, white text, centered, thin border)
    // 10: currency cell (₱#,##0.00, right-aligned, thin border)
    // 11: currency bold highlight cell (₱#,##0.00, bold, soft emerald fill, right-aligned, thin border)
    // 12: summary label bold right-aligned (thin border, soft slate fill)
    // 13: number 2-decimal cell (#,##0.00, right-aligned, thin border)
    // 14: bold total label / value (soft slate fill, centered, thin border)
    // 15: subtle rate/min note (italic, soft rose text, centered)
    // 16: late highlight cell (bold amber text, centered, thin border)

    $cellMap = []; // [rowNum => [colLetters => xml]]
    $merges  = [];

    $setStr = function (int $r, string $col, string $val, int $s = 0) use (&$cellMap): void {
        $ref = $col . $r;
        $cellMap[$r][$col] = '<c r="' . $ref . '" t="inlineStr" s="' . $s . '"><is><t>' . dtr_xml_escape($val) . '</t></is></c>';
    };

    $setNum = function (int $r, string $col, $val, int $s = 0) use (&$cellMap): void {
        $ref = $col . $r;
        $cellMap[$r][$col] = '<c r="' . $ref . '" s="' . $s . '"><v>' . (string)$val . '</v></c>';
    };

    $setFormula = function (int $r, string $col, string $formula, $cachedVal, int $s = 0) use (&$cellMap): void {
        $ref = $col . $r;
        $cellMap[$r][$col] = '<c r="' . $ref . '" s="' . $s . '"><f>' . dtr_xml_escape($formula) . '</f><v>' . (string)$cachedVal . '</v></c>';
    };

    // Row 1: Main DTR headers (A1..M1)
    $headers = [
        'B' => 'Username',
        'C' => 'Work Date',
        'D' => 'Time In',
        'E' => 'Break In',
        'F' => 'Break Out',
        'G' => 'Time Out',
        'H' => 'Worked (H:M:S)',
        'I' => 'Worked (Minutes)',
        'J' => 'Break (H:M:S)',
        'K' => 'Break (Minutes)',
        'L' => 'Late (Minutes)',
        'M' => 'Overbreak',
    ];
    $setStr(1, 'A', '#', 1);
    foreach ($headers as $col => $label) {
        $setStr(1, $col, $label, 1);
    }

    // Row 2: Per-minute deduction rate note in M2
    $setStr(2, 'M', number_format($perMinRate, 2) . '/min', 15);

    // Rows 3..N: Attendance & Holiday rows
    $startRow = 3;
    $idx = 0;
    foreach ($rows as $row) {
        $idx++;
        $r = $startRow + $idx - 1;
        $setNum($r, 'A', $idx, 3);
        $setStr($r, 'B', (string)($row['username'] ?? ''), 2);

        $serial = dtr_excel_date_serial((string)($row['work_date'] ?? ''));
        if ($serial !== null) {
            $setNum($r, 'C', $serial, 4);
        } else {
            $setStr($r, 'C', (string)($row['work_date'] ?? ''), 2);
        }

        if (($row['type'] ?? 'work') === 'holiday') {
            $holLabel = strtoupper(trim((string)($row['holiday_label'] ?? 'HOLIDAY')));
            $setStr($r, 'D', $holLabel, 8);
            foreach (['E', 'F', 'G', 'H', 'I', 'J', 'K'] as $mc) {
                $setStr($r, $mc, '', 8);
            }
            $merges[] = "D{$r}:K{$r}";
        } else {
            $ti = dtr_excel_time_fraction($row['time_in'] ?? null);
            $bi = dtr_excel_time_fraction($row['break_in'] ?? null);
            $bo = dtr_excel_time_fraction($row['break_out'] ?? null);
            $to = dtr_excel_time_fraction($row['time_out'] ?? null);

            if ($ti !== null) $setNum($r, 'D', $ti, 5); else $setStr($r, 'D', '', 5);
            if ($bi !== null) $setNum($r, 'E', $bi, 5); else $setStr($r, 'E', '', 5);
            if ($bo !== null) $setNum($r, 'F', $bo, 5); else $setStr($r, 'F', '', 5);
            if ($to !== null) $setNum($r, 'G', $to, 5); else $setStr($r, 'G', '', 5);

            $workedSec = (int)($row['worked_sec'] ?? 0);
            $workedMin = (int)($row['worked_min'] ?? intdiv($workedSec, 60));
            $breakSec  = (int)($row['break_sec'] ?? 0);
            $breakMin  = (int)($row['break_min'] ?? intdiv($breakSec, 60));
            $lateMin   = (int)($row['late_min'] ?? 0);
            $obMin     = (int)($row['overbreak_min'] ?? 0);

            $setNum($r, 'H', dtr_excel_duration_fraction($workedSec), 6);
            $setNum($r, 'I', $workedMin, 3);
            $setNum($r, 'J', dtr_excel_duration_fraction($breakSec), 6);
            $setNum($r, 'K', $breakMin, 3);

            if ($lateMin > 0) {
                $setStr($r, 'L', $lateMin . 'mins', 16);
            }
            if ($obMin > 0) {
                $setStr($r, 'M', $obMin . 'mins', 7);
            }
        }
    }

    // Total late & overbreak row directly below data rows (matches Row 14 in sample when 11 rows exist)
    $totalRow = max($startRow + count($rows), 4);
    $setStr($totalRow, 'K', 'total', 14);
    $setStr($totalRow, 'L', $totalLateMin . 'mins', 14);
    $setStr($totalRow, 'M', $totalOverbreak . 'mins', 14);

    // Right Summary Block (Columns N..R, Rows 3..12)
    $setStr(3, 'N', 'NO of DAYs', 9);
    $setStr(3, 'O', 'DAYS WORK', 9);
    $setStr(3, 'P', 'RATE', 9);
    $setStr(3, 'Q', 'PER DAY', 9);
    $setStr(3, 'R', 'AMOUNT', 9);

    $setNum(4, 'N', $noOfDays, 3);
    $setNum(4, 'O', $daysWork, 3);
    $setNum(4, 'P', $rate, 10);
    $setFormula(4, 'Q', 'P4/N4', round($perDayVal, 6), 10);
    $setFormula(4, 'R', 'Q4*O4', round($amountVal, 6), 10);

    $setStr(5, 'Q', 'Gross', 12);
    if ($gross != 0.0) $setNum(5, 'R', $gross, 10); else $setStr(5, 'R', '', 10);

    $setStr(6, 'Q', 'deductions', 12);
    if ($grossDeductions != 0.0) $setNum(6, 'R', $grossDeductions, 10); else $setStr(6, 'R', '', 10);

    $setStr(7, 'Q', $mentLabel, 12);
    $setFormula(7, 'R', 'R5-R6', round($mentVal, 6), 10);

    $setStr(9, 'Q', $companyLabel, 12);
    $setFormula(9, 'R', 'R4-R7', round($compVal, 6), 10);

    $setStr(10, 'Q', 'Deduction', 12);
    $setNum(10, 'R', round($deduction, 2), 13);

    $setStr(11, 'Q', $shareLabel, 12);
    $setNum(11, 'R', round($share, 2), 13);

    $setStr(12, 'Q', $payoutLabel, 9);
    $setFormula(12, 'R', 'R9-R10-R11', round($payoutVal, 6), 11);

    // Order rows & columns deterministically (A..R)
    $colOrder = ['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R'];
    ksort($cellMap);

    $sheetRowsXml = '';
    foreach ($cellMap as $rNum => $cols) {
        $sheetRowsXml .= '<row r="' . $rNum . '">';
        foreach ($colOrder as $cKey) {
            if (isset($cols[$cKey])) {
                $sheetRowsXml .= $cols[$cKey];
            }
        }
        $sheetRowsXml .= '</row>';
    }

    $mergeXml = '';
    if (!empty($merges)) {
        $mergeXml = '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $mRef) {
            $mergeXml .= '<mergeCell ref="' . $mRef . '"/>';
        }
        $mergeXml .= '</mergeCells>';
    }

    $currEsc = dtr_xml_escape($currency);
    $currFmt = '&quot;' . $currEsc . '&quot;#,##0.00';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
        '<numFmts count="4">' .
            '<numFmt numFmtId="164" formatCode="yyyy-mm-dd"/>' .
            '<numFmt numFmtId="165" formatCode="h:mm:ss"/>' .
            '<numFmt numFmtId="166" formatCode="[h]:mm:ss"/>' .
            '<numFmt numFmtId="167" formatCode="' . $currFmt . '"/>' .
        '</numFmts>' .
        '<fonts count="6">' .
            '<font><sz val="10"/><name val="Calibri"/><color rgb="FF1E293B"/></font>' . // 0: normal
            '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF0F172A"/></font>' . // 1: bold dark
            '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>' . // 2: bold white
            '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFDC2626"/></font>' . // 3: bold red
            '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF92400E"/></font>' . // 4: bold amber
            '<font><i/><sz val="9"/><name val="Calibri"/><color rgb="FFBE123C"/></font>' . // 5: italic rose
        '</fonts>' .
        '<fills count="7">' .
            '<fill><patternFill patternType="none"/></fill>' . // 0
            '<fill><patternFill patternType="gray125"/></fill>' . // 1
            '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>' . // 2: slate header
            '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>' . // 3: amber holiday
            '<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>' . // 4: dark summary header
            '<fill><patternFill patternType="solid"><fgColor rgb="FFD1FAE5"/></patternFill></fill>' . // 5: emerald net pay
            '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>' . // 6: soft slate label
        '</fills>' .
        '<borders count="2">' .
            '<border><left/><right/><top/><bottom/><diagonal/></border>' . // 0: none
            '<border>' .
                '<left style="thin"><color rgb="FFCBD5E1"/></left>' .
                '<right style="thin"><color rgb="FFCBD5E1"/></right>' .
                '<top style="thin"><color rgb="FFCBD5E1"/></top>' .
                '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>' .
            '</border>' . // 1: thin slate border
        '</borders>' .
        '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
        '<cellXfs count="17">' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' . // 0: default
            '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 1: table header
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' . // 2: text
            '<xf numFmtId="1" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 3: int center
            '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 4: date
            '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 5: time
            '<xf numFmtId="166" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 6: duration
            '<xf numFmtId="0" fontId="3" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 7: overbreak
            '<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 8: holiday merged
            '<xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 9: summary header
            '<xf numFmtId="167" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' . // 10: currency
            '<xf numFmtId="167" fontId="1" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' . // 11: currency net highlight
            '<xf numFmtId="0" fontId="1" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' . // 12: summary label
            '<xf numFmtId="4" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' . // 13: decimal 2
            '<xf numFmtId="0" fontId="1" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 14: bold total
            '<xf numFmtId="0" fontId="5" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 15: rate/min note
            '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 16: late highlight
        '</cellXfs>' .
        '</styleSheet>';

    $colsXml = '<cols>' .
        '<col min="1" max="1" width="5" customWidth="1"/>' .
        '<col min="2" max="2" width="16" customWidth="1"/>' .
        '<col min="3" max="3" width="13" customWidth="1"/>' .
        '<col min="4" max="7" width="11" customWidth="1"/>' .
        '<col min="8" max="8" width="15" customWidth="1"/>' .
        '<col min="9" max="9" width="16" customWidth="1"/>' .
        '<col min="10" max="10" width="14" customWidth="1"/>' .
        '<col min="11" max="11" width="15" customWidth="1"/>' .
        '<col min="12" max="12" width="14" customWidth="1"/>' .
        '<col min="13" max="13" width="12" customWidth="1"/>' .
        '<col min="14" max="15" width="12" customWidth="1"/>' .
        '<col min="16" max="18" width="14" customWidth="1"/>' .
    '</cols>';

    $worksheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            $colsXml .
            '<sheetData>' . $sheetRowsXml . '</sheetData>' .
            $mergeXml .
        '</worksheet>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
            '<sheets><sheet name="' . dtr_xml_escape($sheetTitle) . '" sheetId="1" r:id="rId1"/></sheets>' .
        '</workbook>';

    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' .
        '</Relationships>';

    $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
        '</Relationships>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
            '<Default Extension="xml" ContentType="application/xml"/>' .
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
            '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
        '</Types>';

    $tmpFile = tempnam(sys_get_temp_dir(), 'dtr_xlsx_');
    if ($tmpFile === false) {
        throw new Exception('Failed to allocate temporary file for XLSX generation.');
    }

    $zip = new ZipArchive();
    if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        @unlink($tmpFile);
        throw new Exception('Failed to initialize XLSX archive.');
    }

    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rootRels);
    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
    $zip->addFromString('xl/styles.xml', $stylesXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $worksheetXml);
    $zip->close();

    $binary = file_get_contents($tmpFile);
    @unlink($tmpFile);

    if ($binary === false) {
        throw new Exception('Failed to read generated XLSX binary.');
    }

    return $binary;
}

/**
 * Build an .xlsx workbook summarizing a list of saved DTR History records.
 */
function dtr_build_history_list_xlsx_binary(array $rows): string
{
    if (!class_exists('ZipArchive')) {
        throw new Exception('PHP ZipArchive extension is required for Excel (.xlsx) export.');
    }

    $colLetters = ['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O'];
    $headers = [
        'ID', 'Employee Name', 'Username', 'Department',
        'Date From', 'Date To', 'Rows', 'Days Worked',
        'Rate', 'Late (Min)', 'Overbreak (Min)', 'Deduction',
        'Net Payout', 'Generated By', 'Saved On'
    ];

    $cellStr = static function (string $ref, string $val, int $style = 0): string {
        return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>' . dtr_xml_escape($val) . '</t></is></c>';
    };
    $cellNum = static function (string $ref, float $val, int $style = 0): string {
        return '<c r="' . $ref . '" s="' . $style . '"><v>' . $val . '</v></c>';
    };

    $sheetRowsXml = '';
    // Header row
    $sheetRowsXml .= '<row r="1" ht="24" customHeight="1">';
    foreach ($headers as $i => $h) {
        $sheetRowsXml .= $cellStr($colLetters[$i] . '1', $h, 1);
    }
    $sheetRowsXml .= '</row>';

    $rowNum = 1;
    $sumDays = 0.0;
    $sumLate = 0;
    $sumOb   = 0;
    $sumDed  = 0.0;
    $sumNet  = 0.0;

    foreach ($rows as $r) {
        $rowNum++;
        $days = (float)($r['days_work'] ?? 0);
        $rate = (float)($r['rate'] ?? 0);
        $late = (int)($r['total_late_min'] ?? 0);
        $ob   = (int)($r['total_overbreak_min'] ?? 0);
        $ded  = (float)($r['deduction'] ?? 0);
        $net  = (float)($r['net_payout'] ?? 0);

        $sumDays += $days;
        $sumLate += $late;
        $sumOb   += $ob;
        $sumDed  += $ded;
        $sumNet  += $net;

        $savedOn = (string)($r['updated_at'] ?: ($r['created_at'] ?? ''));

        $sheetRowsXml .= '<row r="' . $rowNum . '" ht="20" customHeight="1">';
        $sheetRowsXml .= $cellNum('A' . $rowNum, (float)($r['id'] ?? 0), 2);
        $sheetRowsXml .= $cellStr('B' . $rowNum, (string)($r['employee_name'] ?? ''), 0);
        $sheetRowsXml .= $cellStr('C' . $rowNum, (string)($r['username'] ?? ''), 0);
        $sheetRowsXml .= $cellStr('D' . $rowNum, (string)($r['dept_name'] ?? ''), 0);
        $sheetRowsXml .= $cellStr('E' . $rowNum, (string)($r['date_from'] ?? ''), 2);
        $sheetRowsXml .= $cellStr('F' . $rowNum, (string)($r['date_to'] ?? ''), 2);
        $sheetRowsXml .= $cellNum('G' . $rowNum, (float)($r['rows_count'] ?? 0), 2);
        $sheetRowsXml .= $cellNum('H' . $rowNum, $days, 3);
        $sheetRowsXml .= $cellNum('I' . $rowNum, $rate, 3);
        $sheetRowsXml .= $cellNum('J' . $rowNum, (float)$late, 2);
        $sheetRowsXml .= $cellNum('K' . $rowNum, (float)$ob, 2);
        $sheetRowsXml .= $cellNum('L' . $rowNum, $ded, 3);
        $sheetRowsXml .= $cellNum('M' . $rowNum, $net, 4);
        $sheetRowsXml .= $cellStr('N' . $rowNum, (string)($r['generated_by'] ?? ''), 0);
        $sheetRowsXml .= $cellStr('O' . $rowNum, $savedOn, 2);
        $sheetRowsXml .= '</row>';
    }

    if (count($rows) > 0) {
        $totRow = $rowNum + 1;
        $sheetRowsXml .= '<row r="' . $totRow . '" ht="22" customHeight="1">';
        $sheetRowsXml .= $cellStr('A' . $totRow, '', 5);
        $sheetRowsXml .= $cellStr('B' . $totRow, 'TOTAL (' . count($rows) . ' DTRs)', 5);
        $sheetRowsXml .= $cellStr('C' . $totRow, '', 5);
        $sheetRowsXml .= $cellStr('D' . $totRow, '', 5);
        $sheetRowsXml .= $cellStr('E' . $totRow, '', 5);
        $sheetRowsXml .= $cellStr('F' . $totRow, '', 5);
        $sheetRowsXml .= $cellStr('G' . $totRow, '', 5);
        $sheetRowsXml .= $cellNum('H' . $totRow, round($sumDays, 2), 6);
        $sheetRowsXml .= $cellStr('I' . $totRow, '', 5);
        $sheetRowsXml .= $cellNum('J' . $totRow, (float)$sumLate, 5);
        $sheetRowsXml .= $cellNum('K' . $totRow, (float)$sumOb, 5);
        $sheetRowsXml .= $cellNum('L' . $totRow, round($sumDed, 2), 6);
        $sheetRowsXml .= $cellNum('M' . $totRow, round($sumNet, 2), 6);
        $sheetRowsXml .= $cellStr('N' . $totRow, '', 5);
        $sheetRowsXml .= $cellStr('O' . $totRow, '', 5);
        $sheetRowsXml .= '</row>';
    }

    $colWidths = [8, 26, 16, 22, 13, 13, 8, 12, 14, 12, 15, 14, 15, 15, 20];
    $colsXml = '<cols>';
    foreach ($colWidths as $i => $w) {
        $n = $i + 1;
        $colsXml .= '<col min="' . $n . '" max="' . $n . '" width="' . $w . '" customWidth="1"/>';
    }
    $colsXml .= '</cols>';

    $worksheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' .
            $colsXml .
            '<sheetData>' . $sheetRowsXml . '</sheetData>' .
        '</worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>' .
            '<fonts count="3">' .
                '<font><sz val="10"/><name val="Calibri"/></font>' .
                '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' .
                '<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>' .
            '</fonts>' .
            '<fills count="4">' .
                '<fill><patternFill patternType="none"/></fill>' .
                '<fill><patternFill patternType="gray125"/></fill>' .
                '<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>' .
                '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>' .
            '</fills>' .
            '<borders count="2">' .
                '<border><left/><right/><top/><bottom/><diagonal/></border>' .
                '<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>' .
            '</borders>' .
            '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
            '<cellXfs count="7">' .
                '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1"/>' .
                '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>' .
                '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1"><alignment horizontal="center"/></xf>' .
                '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right"/></xf>' .
                '<xf numFmtId="164" fontId="2" fillId="0" borderId="1" applyFont="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right"/></xf>' .
                '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" applyFont="1" applyFill="1" applyBorder="1"/>' .
                '<xf numFmtId="164" fontId="2" fillId="3" borderId="1" applyFont="1" applyFill="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right"/></xf>' .
            '</cellXfs>' .
        '</styleSheet>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
            '<sheets><sheet name="DTR History" sheetId="1" r:id="rId1"/></sheets>' .
        '</workbook>';

    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' .
        '</Relationships>';

    $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
        '</Relationships>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
            '<Default Extension="xml" ContentType="application/xml"/>' .
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
            '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
        '</Types>';

    $tmpFile = tempnam(sys_get_temp_dir(), 'dtr_hist_xlsx_');
    if ($tmpFile === false) {
        throw new Exception('Failed to allocate temporary file for XLSX generation.');
    }

    $zip = new ZipArchive();
    if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        @unlink($tmpFile);
        throw new Exception('Failed to initialize XLSX archive.');
    }

    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rootRels);
    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
    $zip->addFromString('xl/styles.xml', $stylesXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $worksheetXml);
    $zip->close();

    $binary = file_get_contents($tmpFile);
    @unlink($tmpFile);

    if ($binary === false) {
        throw new Exception('Failed to read generated XLSX binary.');
    }

    return $binary;
}
