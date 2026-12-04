<?php

declare(strict_types=1);

namespace App\Modules\Report\Infra;

final class CsvExporter
{
    public function export(array $headers, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, $headers, ';');
        foreach ($rows as $row) {
            $values = array_map(
                static fn (mixed $v): mixed => is_numeric($v) && str_contains((string) $v, '.') ? str_replace('.', ',', (string) $v) : $v,
                array_values($row),
            );
            fputcsv($handle, $values, ';');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF" . ($csv !== false ? $csv : '');
    }
}