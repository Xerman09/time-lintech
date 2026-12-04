<?php

declare(strict_types=1);

/**
 * Pure-PHP XLSX Template Builder & Reader (+ CSV Parser) for WorkSync Attendance Import.
 * Zero external composer dependencies — uses PHP's built-in ZipArchive and SimpleXML.
 */

function att_imp_xml_escape(string $s): string
{
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function att_imp_excel_date_serial(string $ymd): ?float
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($ymd), $m)) {
        return null;
    }
    $utc = gmmktime(0, 0, 0, (int)$m[2], (int)$m[3], (int)$m[1]);
    if ($utc === false) return null;
    $epoch = gmmktime(0, 0, 0, 12, 30, 1899);
    return round(($utc - $epoch) / 86400);
}

/**
 * Convert Excel serial date number (1900 date system) to YYYY-MM-DD (or YYYY-MM-DD HH:MM:SS if fractional time included).
 */
function att_imp_serial_to_date_or_datetime(float $serial, bool $includeTime = false): ?string
{
    if ($serial < 1 || $serial > 2958465) { // 1900-01-01 to 9999-12-31
        return null;
    }
    $days = (int)floor($serial + 1e-9);
    $frac = max(0.0, $serial - $days);
    $epoch = gmmktime(0, 0, 0, 12, 30, 1899);
    $ts = $epoch + ($days * 86400);
    $datePart = gmdate('Y-m-d', $ts);

    if (!$includeTime || $frac < 1e-6) {
        return $datePart;
    }

    $secOfDay = (int)round($frac * 86400);
    if ($secOfDay >= 86400) {
        $secOfDay -= 86400;
        $datePart = gmdate('Y-m-d', $ts + 86400);
    }
    $h = intdiv($secOfDay, 3600);
    $m = intdiv($secOfDay % 3600, 60);
    $s = $secOfDay % 60;
    return sprintf('%s %02d:%02d:%02d', $datePart, $h, $m, $s);
}

/**
 * Convert Excel fractional time (0 <= v < 1) to HH:MM:SS.
 */
function att_imp_serial_to_time(float $frac): ?string
{
    if ($frac < 0) return null;
    // If full date+time serial was placed into a time cell, extract the date+time
    if ($frac >= 1.0) {
        return att_imp_serial_to_date_or_datetime($frac, true);
    }
    $sec = (int)round($frac * 86400);
    if ($sec >= 86400) {
        $sec = 86399;
    }
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $s);
}

/**
 * Convert Excel column letters (e.g. "A", "G", "AA") to 0-based index.
 */
function att_imp_col_letters_to_index(string $letters): int
{
    $letters = strtoupper($letters);
    $idx = 0;
    $len = strlen($letters);
    for ($i = 0; $i < $len; $i++) {
        $idx = ($idx * 26) + (ord($letters[$i]) - ord('A') + 1);
    }
    return max(0, $idx - 1);
}

/**
 * Normalize a header cell to a canonical field key, or null if unrecognized.
 */
function att_imp_canonical_header(string $raw): ?string
{
    $norm = strtolower(trim($raw));
    $norm = preg_replace('/[\x{FEFF}\s_\-\/]+/u', ' ', $norm);
    $norm = trim((string)$norm);

    $map = [
        // Employee identifier
        'username'         => 'employee_key',
        'user name'        => 'employee_key',
        'user'             => 'employee_key',
        'user id'          => 'employee_key',
        'userid'           => 'employee_key',
        'employee'         => 'employee_key',
        'employee id'      => 'employee_key',
        'employee username'=> 'employee_key',
        'email'            => 'employee_key',
        // Work Date
        'work date'        => 'work_date',
        'workdate'         => 'work_date',
        'date'             => 'work_date',
        'shift date'       => 'work_date',
        // Time In
        'time in'          => 'time_in',
        'timein'           => 'time_in',
        'clock in'         => 'time_in',
        'in'               => 'time_in',
        // Break In
        'break in'         => 'break_in',
        'breakin'          => 'break_in',
        'break start'      => 'break_in',
        // Break Out
        'break out'        => 'break_out',
        'breakout'         => 'break_out',
        'break end'        => 'break_out',
        // Time Out
        'time out'         => 'time_out',
        'timeout'          => 'time_out',
        'clock out'        => 'time_out',
        'out'              => 'time_out',
        // Location / Notes
        'location'         => 'location',
        'notes'            => 'location',
        'location notes'   => 'location',
        'address'          => 'location',
        'time in address'  => 'location',
        'remarks'          => 'location',
    ];

    return $map[$norm] ?? null;
}

/**
 * Determine if an Excel cell's numFmtId/formatCode represents a date or time.
 */
function att_imp_classify_numfmt(int $numFmtId, array $customFmts): string
{
    // Standard built-in Excel date/time numFmtIds
    if (in_array($numFmtId, [14, 15, 16, 17, 22], true)) return 'date';
    if (in_array($numFmtId, [18, 19, 20, 21, 45, 46, 47], true)) return 'time';

    if (isset($customFmts[$numFmtId])) {
        $code = strtolower($customFmts[$numFmtId]);
        // Strip quoted literals and color/locale brackets
        $code = preg_replace('/"[^"]*"/', '', $code);
        $code = preg_replace('/\[[^\]]*\]/', '', (string)$code);
        $hasDate = (bool)preg_match('/[yd]/', (string)$code);
        $hasTime = (bool)preg_match('/[hs]/', (string)$code);
        if ($hasDate && $hasTime) return 'datetime';
        if ($hasDate) return 'date';
        if ($hasTime) return 'time';
    }

    return 'general';
}

/**
 * Parse an .xlsx file into a list of associative row arrays:
 * [
 *   ['row_num' => 2, 'employee_key' => '...', 'work_date' => '...', 'time_in' => '...', ...],
 *   ...
 * ]
 */
function att_imp_parse_xlsx(string $filePath): array
{
    if (!class_exists('ZipArchive')) {
        throw new Exception('PHP ZipArchive extension is required to read .xlsx files.');
    }

    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        throw new Exception('Could not open the uploaded .xlsx file. Make sure it is a valid Excel workbook.');
    }

    try {
        // 1. Read sharedStrings.xml if present
        $sharedStrings = [];
        $ssXmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXmlStr !== false) {
            $ssXml = @simplexml_load_string($ssXmlStr);
            if ($ssXml !== false) {
                $ssXml->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                foreach ($ssXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } else {
                        $buf = '';
                        foreach ($si->r as $run) {
                            $buf .= (string)$run->t;
                        }
                        $sharedStrings[] = $buf;
                    }
                }
            }
        }

        // 2. Read styles.xml for cellXf -> numFmtId and custom numFmts
        $xfNumFmts  = [];
        $customFmts = [];
        $stXmlStr = $zip->getFromName('xl/styles.xml');
        if ($stXmlStr !== false) {
            $stXml = @simplexml_load_string($stXmlStr);
            if ($stXml !== false) {
                if (isset($stXml->numFmts->numFmt)) {
                    foreach ($stXml->numFmts->numFmt as $nf) {
                        $customFmts[(int)$nf['numFmtId']] = (string)$nf['formatCode'];
                    }
                }
                if (isset($stXml->cellXfs->xf)) {
                    $xfIdx = 0;
                    foreach ($stXml->cellXfs->xf as $xf) {
                        $xfNumFmts[$xfIdx] = (int)($xf['numFmtId'] ?? 0);
                        $xfIdx++;
                    }
                }
            }
        }

        // 3. Locate first worksheet path via workbook.xml + workbook.xml.rels
        $sheetPath = 'xl/worksheets/sheet1.xml';
        $wbStr   = $zip->getFromName('xl/workbook.xml');
        $relsStr = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wbStr !== false && $relsStr !== false) {
            $wbXml   = @simplexml_load_string($wbStr);
            $relsXml = @simplexml_load_string($relsStr);
            if ($wbXml !== false && $relsXml !== false && isset($wbXml->sheets->sheet[0])) {
                $firstSheet = $wbXml->sheets->sheet[0];
                $rAttrs = $firstSheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rId = (string)($rAttrs['id'] ?? '');
                if ($rId !== '') {
                    foreach ($relsXml->Relationship as $rel) {
                        if ((string)$rel['Id'] === $rId) {
                            $target = ltrim((string)$rel['Target'], '/');
                            if (stripos($target, 'xl/') !== 0) {
                                $target = 'xl/' . $target;
                            }
                            if ($zip->locateName($target) !== false) {
                                $sheetPath = $target;
                            }
                            break;
                        }
                    }
                }
            }
        }

        $sheetStr = $zip->getFromName($sheetPath);
        if ($sheetStr === false) {
            throw new Exception('Could not locate the primary worksheet inside the Excel file.');
        }

        $sheetXml = @simplexml_load_string($sheetStr);
        if ($sheetXml === false || !isset($sheetXml->sheetData)) {
            throw new Exception('The Excel worksheet XML appears corrupted or unreadable.');
        }

        $rawRows = [];
        foreach ($sheetXml->sheetData->row as $rowEl) {
            $rowNum = (int)($rowEl['r'] ?? (count($rawRows) + 1));
            $rowCells = [];
            $colCursor = 0;

            foreach ($rowEl->c as $cell) {
                $ref = (string)($cell['r'] ?? '');
                if (preg_match('/^([A-Z]+)\d+$/i', $ref, $cm)) {
                    $colIdx = att_imp_col_letters_to_index($cm[1]);
                } else {
                    $colIdx = $colCursor;
                }
                $colCursor = $colIdx + 1;

                $type  = (string)($cell['t'] ?? '');
                $style = isset($cell['s']) ? (int)$cell['s'] : 0;
                $val   = '';

                if ($type === 's') {
                    $sIdx = (int)($cell->v ?? -1);
                    $val = $sharedStrings[$sIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $val = (string)$cell->is->t;
                    } elseif (isset($cell->is->r)) {
                        $buf = '';
                        foreach ($cell->is->r as $run) {
                            $buf .= (string)$run->t;
                        }
                        $val = $buf;
                    }
                } elseif ($type === 'str' || $type === 'b') {
                    $val = (string)($cell->v ?? '');
                } else {
                    $rawV = isset($cell->v) ? trim((string)$cell->v) : '';
                    if ($rawV !== '' && is_numeric($rawV)) {
                        $numFmtId = $xfNumFmts[$style] ?? 0;
                        $kind = att_imp_classify_numfmt($numFmtId, $customFmts);
                        $fVal = (float)$rawV;
                        if ($kind === 'datetime') {
                            $val = att_imp_serial_to_date_or_datetime($fVal, true) ?? $rawV;
                        } elseif ($kind === 'date') {
                            $val = att_imp_serial_to_date_or_datetime($fVal, false) ?? $rawV;
                        } elseif ($kind === 'time') {
                            $val = att_imp_serial_to_time($fVal) ?? $rawV;
                        } else {
                            // Keep raw numeric string; column-aware conversion handles unformatted date/time serials later
                            $val = $rawV;
                        }
                    } else {
                        $val = $rawV;
                    }
                }

                $rowCells[$colIdx] = trim($val);
            }

            // Skip completely blank rows
            $hasAny = false;
            foreach ($rowCells as $v) {
                if ($v !== '') {
                    $hasAny = true;
                    break;
                }
            }
            if ($hasAny) {
                $rawRows[] = ['row_num' => $rowNum, 'cells' => $rowCells];
            }
        }

        return att_imp_map_raw_rows($rawRows);
    } finally {
        $zip->close();
    }
}

/**
 * Parse a .csv file into the same canonical row array as att_imp_parse_xlsx().
 */
function att_imp_parse_csv(string $filePath): array
{
    $content = @file_get_contents($filePath);
    if ($content === false) {
        throw new Exception('Failed to read uploaded CSV file.');
    }

    // Strip UTF-8 BOM
    if (strncmp($content, "\xEF\xBB\xBF", 3) === 0) {
        $content = substr($content, 3);
    }

    // Detect delimiter from first non-empty line
    $firstLine = '';
    foreach (preg_split('/\r\n|\r|\n/', $content) as $line) {
        if (trim($line) !== '') {
            $firstLine = $line;
            break;
        }
    }
    $delimiter = ',';
    $semiCount = substr_count($firstLine, ';');
    $tabCount  = substr_count($firstLine, "\t");
    $commaCount = substr_count($firstLine, ',');
    if ($tabCount > $commaCount && $tabCount >= $semiCount) {
        $delimiter = "\t";
    } elseif ($semiCount > $commaCount) {
        $delimiter = ';';
    }

    $fp = fopen('php://temp', 'r+');
    fwrite($fp, $content);
    rewind($fp);

    $rawRows = [];
    $rowNum = 0;
    while (($cols = fgetcsv($fp, 0, $delimiter, '"', '\\')) !== false) {
        $rowNum++;
        $cells = [];
        $hasAny = false;
        foreach ($cols as $idx => $v) {
            $clean = trim((string)$v);
            $cells[$idx] = $clean;
            if ($clean !== '') $hasAny = true;
        }
        if ($hasAny) {
            $rawRows[] = ['row_num' => $rowNum, 'cells' => $cells];
        }
    }
    fclose($fp);

    return att_imp_map_raw_rows($rawRows);
}

/**
 * Locate header row and map subsequent raw rows to canonical keys.
 */
function att_imp_map_raw_rows(array $rawRows): array
{
    if (empty($rawRows)) {
        throw new Exception('The uploaded file contains no data rows.');
    }

    $headerIdx = -1;
    $colMap    = []; // [colIndex => canonicalKey]

    // Search the first 5 non-empty rows for a valid header row
    $maxScan = min(5, count($rawRows));
    for ($i = 0; $i < $maxScan; $i++) {
        $candidateMap = [];
        foreach ($rawRows[$i]['cells'] as $cIdx => $text) {
            $canon = att_imp_canonical_header($text);
            if ($canon !== null && !in_array($canon, $candidateMap, true)) {
                $candidateMap[$cIdx] = $canon;
            }
        }
        if (in_array('employee_key', $candidateMap, true) && in_array('work_date', $candidateMap, true)) {
            $headerIdx = $i;
            $colMap    = $candidateMap;
            break;
        }
    }

    if ($headerIdx === -1) {
        throw new Exception(
            'Could not find required header columns. Please use the provided template with at least "Username" and "Work Date" columns.'
        );
    }

    $mapped = [];
    $total = count($rawRows);
    for ($i = $headerIdx + 1; $i < $total; $i++) {
        $entry = [
            'row_num'      => $rawRows[$i]['row_num'],
            'employee_key' => '',
            'work_date'    => '',
            'time_in'      => '',
            'break_in'     => '',
            'break_out'    => '',
            'time_out'     => '',
            'location'     => '',
        ];
        foreach ($colMap as $cIdx => $key) {
            $entry[$key] = trim((string)($rawRows[$i]['cells'][$cIdx] ?? ''));
        }

        // Skip rows where all mapped template fields are blank
        if (
            $entry['employee_key'] === '' &&
            $entry['work_date'] === '' &&
            $entry['time_in'] === '' &&
            $entry['time_out'] === ''
        ) {
            continue;
        }

        $mapped[] = $entry;
    }

    return $mapped;
}

/**
 * Build a ready-to-use Attendance Import Template (.xlsx) binary string.
 * Sheet 1: "Attendance Import" (columns + 2 formatted sample rows)
 * Sheet 2: "Instructions & Employees" (format guide + active branch employee username directory)
 */
function att_imp_build_template_xlsx(array $employees, string $branchName = 'WorkSync'): string
{
    if (!class_exists('ZipArchive')) {
        throw new Exception('PHP ZipArchive extension is required for Excel (.xlsx) template export.');
    }

    $sampleUser1 = !empty($employees[0]['username']) ? (string)$employees[0]['username'] : 'jdoe';
    $sampleUser2 = !empty($employees[1]['username']) ? (string)$employees[1]['username'] : $sampleUser1;
    $today       = date('Y-m-d');
    $yesterday   = date('Y-m-d', strtotime('-1 day'));

    // --- Sheet 1: Attendance Import ---
    $s1Rows = '';
    $s1RowXml = function (int $r, array $cells): string {
        $out = '<row r="' . $r . '">';
        foreach ($cells as $col => $meta) {
            $ref = $col . $r;
            $s   = $meta['s'] ?? 0;
            if (($meta['type'] ?? 'str') === 'num') {
                $out .= '<c r="' . $ref . '" s="' . $s . '"><v>' . $meta['v'] . '</v></c>';
            } else {
                $out .= '<c r="' . $ref . '" t="inlineStr" s="' . $s . '"><is><t>' . att_imp_xml_escape((string)$meta['v']) . '</t></is></c>';
            }
        }
        $out .= '</row>';
        return $out;
    };

    // Row 1: Headers
    $s1Rows .= $s1RowXml(1, [
        'A' => ['v' => 'Username',         's' => 1],
        'B' => ['v' => 'Work Date',        's' => 1],
        'C' => ['v' => 'Time In',          's' => 1],
        'D' => ['v' => 'Break In',         's' => 1],
        'E' => ['v' => 'Break Out',        's' => 1],
        'F' => ['v' => 'Time Out',         's' => 1],
        'G' => ['v' => 'Location / Notes', 's' => 1],
    ]);

    // Row 2 & 3: Sample rows (editable/replaceable)
    $ser1 = att_imp_excel_date_serial($yesterday);
    $ser2 = att_imp_excel_date_serial($today);

    $s1Rows .= $s1RowXml(2, [
        'A' => ['v' => $sampleUser1, 's' => 2],
        'B' => $ser1 !== null ? ['type' => 'num', 'v' => $ser1, 's' => 3] : ['v' => $yesterday, 's' => 2],
        'C' => ['v' => '09:00:00', 's' => 4],
        'D' => ['v' => '12:00:00', 's' => 4],
        'E' => ['v' => '13:00:00', 's' => 4],
        'F' => ['v' => '18:00:00', 's' => 4],
        'G' => ['v' => 'Office HQ (Sample — replace or delete)', 's' => 2],
    ]);

    $s1Rows .= $s1RowXml(3, [
        'A' => ['v' => $sampleUser2, 's' => 2],
        'B' => $ser2 !== null ? ['type' => 'num', 'v' => $ser2, 's' => 3] : ['v' => $today, 's' => 2],
        'C' => ['v' => '08:55:00', 's' => 4],
        'D' => ['v' => '12:15:00', 's' => 4],
        'E' => ['v' => '13:10:00', 's' => 4],
        'F' => ['v' => '17:58:00', 's' => 4],
        'G' => ['v' => 'Remote / WFH (Sample — replace or delete)', 's' => 2],
    ]);

    $sheet1Xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' .
            '<cols>' .
                '<col min="1" max="1" width="22" customWidth="1"/>' .
                '<col min="2" max="2" width="15" customWidth="1"/>' .
                '<col min="3" max="6" width="14" customWidth="1"/>' .
                '<col min="7" max="7" width="38" customWidth="1"/>' .
            '</cols>' .
            '<sheetData>' . $s1Rows . '</sheetData>' .
        '</worksheet>';

    // --- Sheet 2: Instructions & Employees ---
    $s2Rows = '';
    $s2Rows .= $s2Row = $s1RowXml(1, [
        'A' => ['v' => 'WorkSync Attendance Import — Quick Guide (' . $branchName . ')', 's' => 5],
    ]);

    $guideLines = [
        ['Field', 'Required?', 'Accepted Format & Notes'],
        ['Username', 'Required', 'Employee username (also accepts User ID or Email). Copy exact usernames from the directory below.'],
        ['Work Date', 'Required', 'YYYY-MM-DD (e.g. 2026-12-01) or standard Excel Date cell.'],
        ['Time In', 'Required', 'HH:MM or HH:MM:SS (24-hour, e.g. 09:00 or 09:00:00), 12-hour (9:00 AM), or full YYYY-MM-DD HH:MM:SS.'],
        ['Break In', 'Optional', 'Same time formats as Time In. Leave blank if no break was logged.'],
        ['Break Out', 'Optional', 'Must be >= Break In. Cannot be filled if Break In is blank.'],
        ['Time Out', 'Optional', 'Same time formats as Time In. Overnight shifts (Time Out earlier than Time In) auto-roll to next day.'],
        ['Location / Notes', 'Optional', 'Optional address or remark stored on the attendance log (max 500 chars).'],
    ];

    $rNum = 2;
    foreach ($guideLines as $idx => $g) {
        $st = $idx === 0 ? 1 : 2;
        $s2Rows .= $s1RowXml($rNum, [
            'A' => ['v' => $g[0], 's' => $idx === 0 ? 1 : 6],
            'B' => ['v' => $g[1], 's' => $st],
            'C' => ['v' => $g[2], 's' => $st],
        ]);
        $rNum++;
    }

    $rNum++; // blank spacer row
    $s2Rows .= $s1RowXml($rNum, [
        'A' => ['v' => 'Branch Employee Reference Directory (Copy Username into Sheet 1)', 's' => 5],
    ]);
    $rNum++;
    $s2Rows .= $s1RowXml($rNum, [
        'A' => ['v' => 'Username',      's' => 1],
        'B' => ['v' => 'Employee Name', 's' => 1],
        'C' => ['v' => 'User ID',       's' => 1],
        'D' => ['v' => 'Department',    's' => 1],
    ]);
    $rNum++;

    foreach ($employees as $emp) {
        $s2Rows .= $s1RowXml($rNum, [
            'A' => ['v' => (string)($emp['username'] ?? ''),  's' => 6],
            'B' => ['v' => (string)($emp['full_name'] ?? ''), 's' => 2],
            'C' => ['v' => (string)($emp['user_id'] ?? ''),   's' => 4],
            'D' => ['v' => (string)($emp['dept_name'] ?? ''), 's' => 2],
        ]);
        $rNum++;
    }

    $sheet2Xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<cols>' .
                '<col min="1" max="1" width="24" customWidth="1"/>' .
                '<col min="2" max="2" width="26" customWidth="1"/>' .
                '<col min="3" max="3" width="68" customWidth="1"/>' .
                '<col min="4" max="4" width="24" customWidth="1"/>' .
            '</cols>' .
            '<sheetData>' . $s2Rows . '</sheetData>' .
        '</worksheet>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
        '<numFmts count="1">' .
            '<numFmt numFmtId="164" formatCode="yyyy-mm-dd"/>' .
        '</numFmts>' .
        '<fonts count="4">' .
            '<font><sz val="10"/><name val="Calibri"/><color rgb="FF1E293B"/></font>' . // 0: normal
            '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>' . // 1: bold white
            '<font><b/><sz val="11"/><name val="Calibri"/><color rgb="FF312E81"/></font>' . // 2: section title
            '<font><b/><sz val="10"/><name val="Calibri"/><color rgb="FF0F172A"/></font>' . // 3: bold dark
        '</fonts>' .
        '<fills count="4">' .
            '<fill><patternFill patternType="none"/></fill>' .
            '<fill><patternFill patternType="gray125"/></fill>' .
            '<fill><patternFill patternType="solid"><fgColor rgb="FF4338CA"/></patternFill></fill>' . // 2: indigo header
            '<fill><patternFill patternType="solid"><fgColor rgb="FFEEF2FF"/></patternFill></fill>' . // 3: soft indigo banner
        '</fills>' .
        '<borders count="2">' .
            '<border><left/><right/><top/><bottom/><diagonal/></border>' .
            '<border>' .
                '<left style="thin"><color rgb="FFCBD5E1"/></left>' .
                '<right style="thin"><color rgb="FFCBD5E1"/></right>' .
                '<top style="thin"><color rgb="FFCBD5E1"/></top>' .
                '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>' .
            '</border>' .
        '</borders>' .
        '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
        '<cellXfs count="7">' .
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' . // 0: default
            '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 1: header
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' . // 2: text
            '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 3: date
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' . // 4: centered text/time
            '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' . // 5: section banner
            '<xf numFmtId="0" fontId="3" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' . // 6: bold left
        '</cellXfs>' .
        '</styleSheet>';

    $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
            '<sheets>' .
                '<sheet name="Attendance Import" sheetId="1" r:id="rId1"/>' .
                '<sheet name="Instructions &amp; Employees" sheetId="2" r:id="rId2"/>' .
            '</sheets>' .
        '</workbook>';

    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" .
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>' .
            '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' .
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
            '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
        '</Types>';

    $tmpFile = tempnam(sys_get_temp_dir(), 'att_tpl_');
    if ($tmpFile === false) {
        throw new Exception('Failed to allocate temporary file for template export.');
    }

    $zip = new ZipArchive();
    if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        @unlink($tmpFile);
        throw new Exception('Failed to initialize XLSX template archive.');
    }

    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rootRels);
    $zip->addFromString('xl/workbook.xml', $workbookXml);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
    $zip->addFromString('xl/styles.xml', $stylesXml);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1Xml);
    $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2Xml);
    $zip->close();

    $binary = file_get_contents($tmpFile);
    @unlink($tmpFile);

    if ($binary === false) {
        throw new Exception('Failed to read generated XLSX template.');
    }

    return $binary;
}
