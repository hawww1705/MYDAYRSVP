<?php

namespace App\Exports;

use App\Support\SpreadsheetSafety;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ImportFailedRowsExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles
{
    /**
     * @param  list<array<string, mixed>>  $failedRows
     */
    public function __construct(
        private readonly array $failedRows,
    ) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['baris', 'nama', 'no_hp', 'pax', 'kategori', 'alasan_gagal'];
    }

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        return array_map(fn (array $row): array => [
            $row['row'] ?? '-',
            SpreadsheetSafety::escapeCell((string) ($row['name'] ?? '')),
            SpreadsheetSafety::escapeCell((string) ($row['raw_phone'] ?? '')),
            SpreadsheetSafety::escapeCell((string) ($row['pax'] ?? '')),
            SpreadsheetSafety::escapeCell((string) ($row['category'] ?? '')),
            SpreadsheetSafety::escapeCell((string) ($row['reason'] ?? 'Data tidak valid.')),
        ], $this->failedRows);
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'C' => NumberFormat::FORMAT_TEXT,
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
