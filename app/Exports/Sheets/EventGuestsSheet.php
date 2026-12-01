<?php

namespace App\Exports\Sheets;

use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Support\SpreadsheetSafety;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * @implements WithMapping<Guest>
 */
class EventGuestsSheet implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithEvents, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(
        private readonly Event $event,
        private readonly ?RsvpStatus $rsvpStatus = null,
    ) {}

    public function title(): string
    {
        return 'Daftar Tamu';
    }

    /**
     * @return Builder<Guest>
     */
    public function query(): Builder
    {
        return Guest::query()
            ->where('organization_id', $this->event->organization_id)
            ->where('event_id', $this->event->id)
            ->when($this->rsvpStatus !== null, fn (Builder $query) => $query->where('rsvp_status', $this->rsvpStatus))
            ->orderBy('name')
            ->orderBy('id');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nama',
            'No. WA',
            'Kategori',
            'Pax Alokasi',
            'Status',
            'Pax Konfirmasi',
            'Waktu Respons',
            'Status Link',
        ];
    }

    /**
     * @param  Guest  $row
     * @return list<mixed>
     */
    public function map(mixed $row): array
    {
        return [
            SpreadsheetSafety::escapeCell($row->name),
            SpreadsheetSafety::escapeCell($row->phone ?? '-'),
            SpreadsheetSafety::escapeCell($row->category ?? '-'),
            $row->pax_allocated,
            $row->rsvp_status->label(),
            $row->pax_confirmed,
            $row->responded_at?->format('Y-m-d H:i:s') ?? '-',
            $row->linkStatusLabel(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
            'D' => NumberFormat::FORMAT_NUMBER,
            'F' => NumberFormat::FORMAT_NUMBER,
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
                $sheet->setAutoFilter("A1:H{$highestRow}");

                if ($highestRow >= 2) {
                    $range = "E2:E{$highestRow}";

                    $condAttending = new Conditional;
                    $condAttending->setConditionType(Conditional::CONDITION_CELLIS)
                        ->setOperatorType(Conditional::OPERATOR_EQUAL)
                        ->addCondition('"Hadir"');
                    $condAttending->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DCFCE7');
                    $condAttending->getStyle()->getFont()->setColor(new Color('166534'))->setBold(true);

                    $condDeclined = new Conditional;
                    $condDeclined->setConditionType(Conditional::CONDITION_CELLIS)
                        ->setOperatorType(Conditional::OPERATOR_EQUAL)
                        ->addCondition('"Tidak Hadir"');
                    $condDeclined->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFE4E6');
                    $condDeclined->getStyle()->getFont()->setColor(new Color('9F1239'))->setBold(true);

                    $condPending = new Conditional;
                    $condPending->setConditionType(Conditional::CONDITION_CELLIS)
                        ->setOperatorType(Conditional::OPERATOR_EQUAL)
                        ->addCondition('"Menunggu"');
                    $condPending->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7');
                    $condPending->getStyle()->getFont()->setColor(new Color('92400E'))->setBold(true);

                    $sheet->getStyle($range)->setConditionalStyles([$condAttending, $condDeclined, $condPending]);
                }
            },
        ];
    }
}
