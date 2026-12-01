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

        // padrão Excel pt-BR: ';' como separador e vírgula decimal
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

        // BOM UTF-8: sem ele o Excel no Windows lê como ANSI e quebra os acentos
        return "\xEF\xBB\xBF" . ($csv !== false ? $csv : '');
    }
}