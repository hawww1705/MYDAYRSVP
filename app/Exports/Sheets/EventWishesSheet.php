<?php

namespace App\Exports\Sheets;

use App\Models\Event;
use App\Models\Wish;
use App\Support\SpreadsheetSafety;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * @implements WithMapping<Wish>
 */
class EventWishesSheet implements FromQuery, ShouldAutoSize, WithEvents, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(
        private readonly Event $event,
    ) {}

    public function title(): string
    {
        return 'Ucapan';
    }

    /**
     * @return Builder<Wish>
     */
    public function query(): Builder
    {
        return Wish::query()
            ->where('organization_id', $this->event->organization_id)
            ->where('event_id', $this->event->id)
            ->orderByDesc('is_pinned')
            ->orderBy('id');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nama Pengirim',
            'Ucapan & Doa',
            'Status Tampil',
            'Waktu Kirim',
        ];
    }

    /**
     * @param  Wish  $row
     * @return list<mixed>
     */
    public function map(mixed $row): array
    {
        return [
            SpreadsheetSafety::escapeCell($row->sender_name),
            SpreadsheetSafety::escapeCell($row->message),
            $row->is_visible ? 'Tampil' : 'Disembunyikan',
            $row->created_at?->format('Y-m-d H:i:s') ?? '-',
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4338CA']],
            ],
        ];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $highestRow = max(1, $sheet->getHighestRow());
                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:D{$highestRow}");
            },
        ];
    }
}
