<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class GuestImportTemplateExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles
{
    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['nama', 'no_wa', 'pax', 'kategori'];
    }

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        return [
            ['Budi Santoso', '081234567890', 2, 'VIP'],
            ['Siti Aminah', '+6281398765432', 1, 'Keluarga'],
            ['Andi Wijaya', '', 3, 'Rekan Kerja'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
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
