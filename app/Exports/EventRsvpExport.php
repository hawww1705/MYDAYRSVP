<?php

namespace App\Exports;

use App\Enums\RsvpStatus;
use App\Exports\Sheets\EventGuestsSheet;
use App\Exports\Sheets\EventSummarySheet;
use App\Exports\Sheets\EventWishesSheet;
use App\Models\Event;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class EventRsvpExport implements Export, WithMultipleSheets
{
    public function __construct(
        private readonly Event $event,
        private readonly ?RsvpStatus $rsvpStatus = null,
    ) {}

    /**
     * @return array<int, Export>
     */
    public function sheets(): array
    {
        return [
            new EventSummarySheet($this->event, $this->rsvpStatus),
            new EventGuestsSheet($this->event, $this->rsvpStatus),
            new EventWishesSheet($this->event),
        ];
    }
}
