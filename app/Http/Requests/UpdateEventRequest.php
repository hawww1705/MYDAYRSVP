<?php

namespace App\Http\Requests;

use App\Enums\AnimationTemplate;
use App\Enums\InvitationMode;
use App\Enums\PaxRule;
use App\Models\Event;
use App\Models\Theme;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Event|null $event */
        $event = $this->route('event');

        return $event !== null && ($this->user()?->can('update', $event) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $rawSlug = $this->input('slug') ?: $this->input('name', '');

        $this->merge([
            'slug' => Str::slug((string) $rawSlug),
            'is_published' => $this->boolean('is_published'),
            'allow_rsvp_without_code' => $this->boolean('allow_rsvp_without_code'),
            'wish_moderation' => $this->boolean('wish_moderation'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');

        return [
            'theme_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) use ($event): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $exists = Theme::query()
                        ->availableFor($event->organization_id)
                        ->where('id', $value)
                        ->exists();

                    if (! $exists) {
                        $fail('Tema undangan yang dipilih tidak tersedia untuk organisasi ini.');
                    }
                },
            ],
            'name' => ['required', 'string', 'max:255'],
            'groom_name' => ['nullable', 'string', 'max:255'],
            'bride_name' => ['nullable', 'string', 'max:255'],
            'couple_title' => ['nullable', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('events', 'slug')
                    ->where('organization_id', $event->organization_id)
                    ->ignore($event->id),
            ],
            'event_date' => ['required', 'date'],
            'ceremony_date' => ['nullable', 'date'],
            'reception_date' => ['nullable', 'date'],
            'venue' => ['nullable', 'string', 'max:255'],
            'venue_address' => ['nullable', 'string', 'max:500'],
            'maps_url' => ['nullable', 'url', 'max:500'],
            'rsvp_deadline' => ['nullable', 'date', 'before_or_equal:event_date'],
            'pax_rule' => ['required', Rule::enum(PaxRule::class)],
            'invitation_mode' => ['sometimes', 'required', Rule::enum(InvitationMode::class)],
            'animation_template' => ['sometimes', 'required', Rule::enum(AnimationTemplate::class)],
            'animation_settings' => ['nullable', 'array'],
            'allow_rsvp_without_code' => ['boolean'],
            'wish_moderation' => ['boolean'],
            'is_published' => ['boolean'],
            'theme_tokens' => ['nullable', 'array'],
            'theme_tokens.*' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama event wajib diisi.',
            'slug.required' => 'Slug event wajib diisi.',
            'slug.unique' => 'Slug event sudah digunakan pada organisasi ini.',
            'event_date.required' => 'Tanggal event wajib diisi.',
            'maps_url.url' => 'URL Google Maps harus berupa tautan yang valid.',
            'rsvp_deadline.before_or_equal' => 'Batas RSVP harus sebelum atau sama dengan tanggal event.',
            'pax_rule.required' => 'Aturan pax wajib dipilih.',
        ];
    }
}
