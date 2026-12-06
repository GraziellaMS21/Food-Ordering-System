<?php

namespace App\Core;

class CsvExporter
{
    /**
     * Sanitize a cell value to prevent CSV formula injection in spreadsheet apps.
     */
    public static function sanitizeCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    /**
     * Stream a single-table CSV download with UTF-8 BOM for Excel compatibility.
     *
     * @param string $filename Download filename (e.g. meal_deal_orders_2026-12-06.csv)
     * @param array $headers Column headers
     * @param iterable<array> $rows Data rows
     */
    public static function download(string $filename, array $headers, iterable $rows): void
    {
        self::sendHeaders($filename);

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

        if (!empty($headers)) {
            fputcsv($out, array_map([self::class, 'sanitizeCell'], $headers));
        }

        foreach ($rows as $row) {
            fputcsv($out, array_map([self::class, 'sanitizeCell'], $row));
        }

        fclose($out);
        exit;
    }

    /**
     * Stream a multi-section CSV report with UTF-8 BOM.
     *
     * @param string $filename
     * @param array<int, array<int, mixed>> $lines Raw rows (including section titles, headers, and blank lines)
     */
    public static function downloadLines(string $filename, array $lines): void
    {
        self::sendHeaders($filename);

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

        foreach ($lines as $line) {
            fputcsv($out, array_map([self::class, 'sanitizeCell'], $line));
        }

        fclose($out);
        exit;
    }

    private static function sendHeaders(string $filename): void
    {
        $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) ?: 'export.csv';
        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
            header('Pragma: no-cache');
            header('Expires: 0');
        }
    }
}
