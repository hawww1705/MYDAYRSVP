<?php

namespace App\Http\Requests;

use App\Enums\PaxRule;
use App\Enums\RsvpStatus;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OverrideGuestStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Guest|null $guest */
        $guest = $this->route('guest');

        return $guest !== null && ($this->user()?->can('overrideStatus', $guest) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');
        /** @var Guest $guest */
        $guest = $this->route('guest');

        $isAttending = $this->input('rsvp_status') === RsvpStatus::Attending->value;
        $maxPax = $event->pax_rule === PaxRule::MaxAllocation ? $guest->pax_allocated : 1000;

        return [
            'rsvp_status' => ['required', Rule::enum(RsvpStatus::class)],
            'pax_confirmed' => $isAttending
                ? ['required', 'integer', 'min:1', "max:{$maxPax}"]
                : ['nullable', 'integer', 'min:0', 'max:1000'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        /** @var Guest $guest */
        $guest = $this->route('guest');

        return [
            'rsvp_status.required' => 'Status RSVP wajib dipilih.',
            'pax_confirmed.required' => 'Jumlah pax hadir wajib diisi saat status Hadir.',
            'pax_confirmed.min' => 'Jumlah pax hadir minimal 1.',
            'pax_confirmed.max' => "Jumlah pax hadir maksimal {$guest->pax_allocated} sesuai aturan alokasi event.",
        ];
    }
}
