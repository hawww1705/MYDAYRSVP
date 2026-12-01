<?php

namespace App\Exports\Sheets;

use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Support\SpreadsheetSafety;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EventSummarySheet implements FromArray, ShouldAutoSize, WithEvents, WithStyles, WithTitle
{
    public function __construct(
        private readonly Event $event,
        private readonly ?RsvpStatus $rsvpStatus = null,
    ) {}

    public function title(): string
    {
        return 'Ringkasan';
    }

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        $guestCount = Guest::query()
            ->where('organization_id', $this->event->organization_id)
            ->where('event_id', $this->event->id)
            ->when($this->rsvpStatus !== null, fn ($q) => $q->where('rsvp_status', $this->rsvpStatus))
            ->count();

        $hasRows = $guestCount > 0;
        $lastRow = $guestCount + 1;

        return [
            ['Ringkasan RSVP Acara', ''],
            ['Nama Acara', SpreadsheetSafety::escapeCell($this->event->name)],
            ['Tanggal Acara', $this->event->event_date?->translatedFormat('d F Y, H:i') ?? '-'],
            ['Lokasi', SpreadsheetSafety::escapeCell($this->event->venue ?? '-')],
            ['Diekspor Pada', now()->format('Y-m-d H:i:s')],
            ['', ''],
            ['Metrik RSVP', 'Jumlah'],
            ['Total Tamu', $hasRows ? "=COUNTA('Daftar Tamu'!A2:A{$lastRow})" : 0],
            ['Hadir', $hasRows ? "=COUNTIF('Daftar Tamu'!E2:E{$lastRow},\"Hadir\")" : 0],
            ['Tidak Hadir', $hasRows ? "=COUNTIF('Daftar Tamu'!E2:E{$lastRow},\"Tidak Hadir\")" : 0],
            ['Belum Menjawab', $hasRows ? "=COUNTIF('Daftar Tamu'!E2:E{$lastRow},\"Menunggu\")" : 0],
            ['Total Pax Alokasi', $hasRows ? "=SUM('Daftar Tamu'!D2:D{$lastRow})" : 0],
            ['Total Pax Terkonfirmasi', $hasRows ? "=SUMIF('Daftar Tamu'!E2:E{$lastRow},\"Hadir\",'Daftar Tamu'!F2:F{$lastRow})" : 0],
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '312E81']],
            ],
            7 => [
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
                $sheet->mergeCells('A1:B1');
                $sheet->getStyle('B8:B13')->getFont()->setBold(true);
            },
        ];
    }
}
