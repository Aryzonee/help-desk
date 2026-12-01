<?php

declare(strict_types=1);

namespace App\Modules\Report\Infra;

/**
 * Serviço de exportação CSV (RFC 4180).
 */
final class CsvExporter
{
    /** @param list<array<string, mixed>> $rows */
    public function export(array $headers, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, $headers, ';');
        foreach ($rows as $row) {
            fputcsv($handle, array_values($row), ';');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv !== false ? $csv : '';
    }
}