<?php

namespace App\Exports;

use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use App\Support\SpreadsheetSafety;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * @implements WithMapping<Guest>
 */
class EventGuestLinksExport implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping, WithStyles
{
    public function __construct(
        private readonly Event $event,
        private readonly ?RsvpStatus $rsvpStatus = null,
    ) {}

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
            'Nomor WhatsApp',
            'Link Undangan',
            'Kategori',
            'Pax Alokasi',
            'Status Link',
            'Status RSVP',
        ];
    }

    /**
     * @param  Guest  $row
     * @return list<mixed>
     */
    public function map(mixed $row): array
    {
        $row->setRelation('event', $this->event);

        return [
            SpreadsheetSafety::escapeCell($row->name),
            SpreadsheetSafety::escapeCell($row->phone ?? '-'),
            SpreadsheetSafety::escapeCell($row->invitationUrl()),
            SpreadsheetSafety::escapeCell($row->category ?? '-'),
            $row->pax_allocated,
            $row->linkStatusLabel(),
            $row->rsvp_status->label(),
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
