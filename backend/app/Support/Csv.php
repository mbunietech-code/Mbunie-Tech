<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    public static function download(string $name, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $header, escape: '');
            foreach ($rows as $row) {
                // Stop spreadsheet programs running a cell as a formula.
                fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, $row), escape: '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }
}
