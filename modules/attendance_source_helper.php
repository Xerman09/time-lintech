<?php

declare(strict_types=1);

/**
 * Shared helpers for tagging and resolving where attendance was captured:
 *   - 'web'              => Web Portal (no GPS coordinates)
 *   - 'web_geotag'       => Web Portal with GPS Geotag
 *   - 'face_recognition' => Face Recognition Kiosk
 */

const ATTENDANCE_SOURCE_LABELS = [
    'web'              => 'Web',
    'web_geotag'       => 'Web (Geotag)',
    'face_recognition' => 'Face Recognition',
];

function ensureAttendanceSourceColumn(mysqli $conn): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $chk = $conn->query("SHOW COLUMNS FROM `attendance_shift` LIKE 'attendance_source'");
        if ($chk && $chk->num_rows === 0) {
            $conn->query("ALTER TABLE `attendance_shift` ADD COLUMN `attendance_source` VARCHAR(32) NULL DEFAULT NULL AFTER `time_in_address`");
        }
    } catch (\Throwable $ignored) {
    }
}

function normalizeAttendanceSource(?string $raw): ?string
{
    $v = strtolower(trim((string)$raw));
    if ($v === 'face_recognition' || $v === 'face' || $v === 'kiosk' || $v === 'face_kiosk') {
        return 'face_recognition';
    }
    if ($v === 'web_geotag' || $v === 'geotag' || $v === 'gps') {
        return 'web_geotag';
    }
    if ($v === 'web' || $v === 'manual' || $v === 'import') {
        return 'web';
    }
    return null;
}

/**
 * Resolves canonical source key + display label for an attendance_shift row.
 * Falls back cleanly for legacy rows created before `attendance_source` existed.
 *
 * @return array{source: ?string, label: string}
 */
function resolveAttendanceSource(array $row): array
{
    $explicit = normalizeAttendanceSource($row['attendance_source'] ?? null);
    if ($explicit !== null) {
        return [
            'source' => $explicit,
            'label'  => ATTENDANCE_SOURCE_LABELS[$explicit],
        ];
    }

    $addr = trim((string)($row['time_in_address'] ?? ''));
    if ($addr !== '' && stripos($addr, 'Face Kiosk') === 0) {
        return [
            'source' => 'face_recognition',
            'label'  => ATTENDANCE_SOURCE_LABELS['face_recognition'],
        ];
    }

    $hasCoords = isset($row['time_in_lat'], $row['time_in_lng'])
        && $row['time_in_lat'] !== null && $row['time_in_lat'] !== ''
        && $row['time_in_lng'] !== null && $row['time_in_lng'] !== '';
    if ($hasCoords) {
        return [
            'source' => 'web_geotag',
            'label'  => ATTENDANCE_SOURCE_LABELS['web_geotag'],
        ];
    }

    if (!empty($row['time_in']) || !empty($row['break_in']) || !empty($row['break_out']) || !empty($row['time_out'])) {
        return [
            'source' => 'web',
            'label'  => ATTENDANCE_SOURCE_LABELS['web'],
        ];
    }

    return [
        'source' => null,
        'label'  => '—',
    ];
}

function attendanceSourceSqlExpr(string $alias = 'a'): string
{
    $p = $alias !== '' ? ($alias . '.') : '';
    return "CASE
        WHEN NULLIF(TRIM({$p}attendance_source), '') IS NOT NULL THEN LOWER(TRIM({$p}attendance_source))
        WHEN {$p}time_in_address LIKE 'Face Kiosk%' THEN 'face_recognition'
        WHEN {$p}time_in_lat IS NOT NULL AND {$p}time_in_lng IS NOT NULL THEN 'web_geotag'
        WHEN {$p}time_in IS NOT NULL OR {$p}break_in IS NOT NULL OR {$p}break_out IS NOT NULL OR {$p}time_out IS NOT NULL THEN 'web'
        ELSE NULL
    END";
}
