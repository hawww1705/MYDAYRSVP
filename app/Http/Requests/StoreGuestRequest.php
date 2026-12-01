<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\Guest;
use App\Services\PhoneNumberNormalizer;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Event|null $event */
        $event = $this->route('event');

        return $event !== null && ($this->user()?->can('create', [Guest::class, $event]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $raw = trim((string) $this->input('phone', ''));
        if ($raw === '') {
            $this->merge(['phone' => null]);

            return;
        }

        $normalizer = app(PhoneNumberNormalizer::class);
        $normalized = $normalizer->normalize($raw);

        if ($normalized !== null) {
            $this->merge(['phone' => $normalized]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');
        $normalizer = app(PhoneNumberNormalizer::class);

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail) use ($normalizer): void {
                    if ($value === null || trim((string) $value) === '') {
                        return;
                    }

                    $result = $normalizer->normalizeWithResult($value);
                    if (! $result['valid']) {
                        $fail($result['reason'] ?? 'Nomor WhatsApp tidak valid.');
                    }
                },
                Rule::unique('guests', 'phone')->where('event_id', $event->id),
            ],
            'pax_allocated' => ['required', 'integer', 'min:1', 'max:1000'],
            'category' => ['nullable', 'string', 'max:100'],
            'guest_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama tamu wajib diisi.',
            'phone.unique' => 'Nomor WhatsApp sudah terdaftar pada event ini.',
            'pax_allocated.required' => 'Alokasi pax wajib diisi.',
            'pax_allocated.min' => 'Alokasi pax minimal 1.',
        ];
    }
}
