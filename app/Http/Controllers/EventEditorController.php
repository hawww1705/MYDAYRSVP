<?php

namespace App\Http\Controllers;

use App\Enums\AnimationTemplate;
use App\Enums\InvitationMode;
use App\Enums\MediaCollection;
use App\Models\Event;
use App\Models\Media;
use App\Models\Theme;
use App\Services\MediaUploadService;
use App\Services\ThemePaletteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventEditorController extends Controller
{
    public function show(Request $request, Event $event, ThemePaletteService $paletteService): View
    {
        Gate::authorize('update', $event);

        $event->load(['theme', 'media']);

        $themes = Theme::query()
            ->availableFor($event->organization_id)
            ->orderByDesc('is_preset')
            ->orderBy('name')
            ->get();

        $mediaGrouped = [
            'cover' => $event->media->firstWhere('collection', MediaCollection::Cover),
            'groom' => $event->media->firstWhere('collection', MediaCollection::Groom),
            'bride' => $event->media->firstWhere('collection', MediaCollection::Bride),
            'qris' => $event->media->firstWhere('collection', MediaCollection::Qris),
            'gallery' => $event->media->where('collection', MediaCollection::Gallery)->values(),
            'backgrounds' => $event->media->where('collection', MediaCollection::Background)->keyBy('section_key'),
            'music' => $event->media->where('collection', MediaCollection::Music)->values(),
        ];

        $resolvedTokens = $event->resolvedThemeTokens();

        return view('events.editor', [
            'event' => $event,
            'content' => $event->resolvedContent(),
            'sections' => $event->resolvedSections(),
            'themes' => $themes,
            'invitationModes' => InvitationMode::cases(),
            'animationTemplates' => AnimationTemplate::frontendList(),
            'animationSettings' => $event->resolvedAnimationSettings(),
            'fonts' => Theme::availableFonts(),
            'resolvedTokens' => $resolvedTokens,
            'contrastReport' => $paletteService->evaluateContrast($resolvedTokens),
            'mediaGrouped' => $mediaGrouped,
            'activePanel' => $request->string('panel')->toString() ?: 'content',
        ]);
    }

    public function updateContent(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $validated = $request->validate([
            'groom_name' => ['nullable', 'string', 'max:255'],
            'bride_name' => ['nullable', 'string', 'max:255'],
            'couple_title' => ['nullable', 'string', 'max:255'],
            'monogram' => ['nullable', 'string', 'max:20'],
            'hashtag' => ['nullable', 'string', 'max:100'],
            'quote' => ['nullable', 'string', 'max:1000'],
            'quote_source' => ['nullable', 'string', 'max:255'],
            'groom_full_name' => ['nullable', 'string', 'max:255'],
            'groom_parents' => ['nullable', 'string', 'max:255'],
            'groom_instagram' => ['nullable', 'string', 'max:100'],
            'bride_full_name' => ['nullable', 'string', 'max:255'],
            'bride_parents' => ['nullable', 'string', 'max:255'],
            'bride_instagram' => ['nullable', 'string', 'max:100'],
            'closing_text' => ['nullable', 'string', 'max:1500'],
            'whatsapp_template' => ['nullable', 'string', 'max:2000'],
            'allow_rsvp_without_code' => ['boolean'],
            'wish_moderation' => ['boolean'],
            'is_published' => ['boolean'],
            'sessions' => ['nullable', 'array', 'max:10'],
            'sessions.*.title' => ['required_with:sessions.*', 'string', 'max:120'],
            'sessions.*.date' => ['nullable', 'string', 'max:30'],
            'sessions.*.start_time' => ['nullable', 'string', 'max:20'],
            'sessions.*.end_time' => ['nullable', 'string', 'max:20'],
            'sessions.*.venue' => ['nullable', 'string', 'max:255'],
            'sessions.*.address' => ['nullable', 'string', 'max:500'],
            'sessions.*.maps_url' => ['nullable', 'url', 'max:500'],
            'stories' => ['nullable', 'array', 'max:15'],
            'stories.*.title' => ['required_with:stories.*', 'string', 'max:120'],
            'stories.*.date' => ['nullable', 'string', 'max:50'],
            'stories.*.description' => ['nullable', 'string', 'max:1000'],
            'bank_accounts' => ['nullable', 'array', 'max:10'],
            'bank_accounts.*.bank' => ['required_with:bank_accounts.*', 'string', 'max:80'],
            'bank_accounts.*.account_number' => ['required_with:bank_accounts.*', 'string', 'max:60'],
            'bank_accounts.*.account_name' => ['required_with:bank_accounts.*', 'string', 'max:120'],
            'sections' => ['nullable', 'array'],
            'sections.*.key' => ['required_with:sections.*', 'string', 'max:40'],
            'sections.*.enabled' => ['nullable'],
        ]);

        $currentContent = is_array($event->content) ? $event->content : [];

        $sessions = collect($validated['sessions'] ?? [])
            ->filter(fn (array $s) => trim((string) ($s['title'] ?? '')) !== '')
            ->values()
            ->all();

        $stories = collect($validated['stories'] ?? [])
            ->filter(fn (array $s) => trim((string) ($s['title'] ?? '')) !== '')
            ->values()
            ->all();

        $bankAccounts = collect($validated['bank_accounts'] ?? [])
            ->filter(fn (array $b) => trim((string) ($b['bank'] ?? '')) !== '' && trim((string) ($b['account_number'] ?? '')) !== '')
            ->values()
            ->all();

        $mergedContent = array_merge($currentContent, [
            'monogram' => trim((string) ($validated['monogram'] ?? '')),
            'hashtag' => trim((string) ($validated['hashtag'] ?? '')),
            'quote' => trim((string) ($validated['quote'] ?? '')),
            'quote_source' => trim((string) ($validated['quote_source'] ?? '')),
            'groom_full_name' => trim((string) ($validated['groom_full_name'] ?? '')),
            'groom_parents' => trim((string) ($validated['groom_parents'] ?? '')),
            'groom_instagram' => ltrim(trim((string) ($validated['groom_instagram'] ?? '')), '@'),
            'bride_full_name' => trim((string) ($validated['bride_full_name'] ?? '')),
            'bride_parents' => trim((string) ($validated['bride_parents'] ?? '')),
            'bride_instagram' => ltrim(trim((string) ($validated['bride_instagram'] ?? '')), '@'),
            'closing_text' => trim((string) ($validated['closing_text'] ?? '')),
            'whatsapp_template' => trim((string) ($validated['whatsapp_template'] ?? '')) ?: Event::defaultWhatsappTemplate(),
            'sessions' => $sessions,
            'stories' => $stories,
            'bank_accounts' => $bankAccounts,
        ]);

        $sectionsInput = $validated['sections'] ?? null;
        $sectionsToSave = $event->sections;

        if (is_array($sectionsInput) && count($sectionsInput) > 0) {
            $validKeys = collect(Event::defaultSections())->pluck('key')->all();
            $sectionsToSave = [];
            foreach ($sectionsInput as $item) {
                $k = (string) ($item['key'] ?? '');
                if (in_array($k, $validKeys, true)) {
                    $sectionsToSave[] = [
                        'key' => $k,
                        'enabled' => filter_var($item['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    ];
                }
            }
        }

        $event->update([
            'groom_name' => $validated['groom_name'] ?? $event->groom_name,
            'bride_name' => $validated['bride_name'] ?? $event->bride_name,
            'couple_title' => $validated['couple_title'] ?? $event->couple_title,
            'allow_rsvp_without_code' => $request->boolean('allow_rsvp_without_code'),
            'wish_moderation' => $request->boolean('wish_moderation'),
            'is_published' => $request->boolean('is_published'),
            'content' => $mergedContent,
            'sections' => $sectionsToSave,
        ]);

        return redirect()
            ->route('events.editor.show', ['event' => $event, 'panel' => $request->string('panel')->toString() ?: 'content'])
            ->with('success', 'Konten dan pengaturan section undangan berhasil disimpan.');
    }

    public function updateTheme(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $validated = $request->validate([
            'theme_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($event): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $exists = Theme::query()
                        ->availableFor($event->organization_id)
                        ->where('id', $value)
                        ->exists();

                    if (! $exists) {
                        $fail('Tema tidak tersedia untuk organisasi ini.');
                    }
                },
            ],
            'invitation_mode' => ['nullable', Rule::enum(InvitationMode::class)],
            'animation_template' => ['nullable', Rule::enum(AnimationTemplate::class)],
            'animation_settings' => ['nullable', 'array'],
            'animation_settings.slide_transition' => ['nullable', Rule::in(['fade', 'slide', 'zoom'])],
            'animation_settings.auto_play_seconds' => ['nullable', 'integer', Rule::in([0, 5, 8, 12])],
            'animation_settings.bg_slideshow' => ['nullable', 'boolean'],
            'animation_settings.bg_slideshow_seconds' => ['nullable', 'integer', Rule::in([4, 5, 6, 8])],
            'animation_settings.text_effect' => ['nullable', Rule::in(['elegance', 'typewriter', 'zoom-pop', 'glide'])],
            'animation_settings.text_speed' => ['nullable', Rule::in(['fast', 'normal', 'slow'])],
            'theme_tokens' => ['nullable', 'array'],
            'theme_tokens.*' => ['nullable', 'string', 'max:150'],
        ]);

        $mode = $validated['invitation_mode'] ?? $event->invitationModeValue();
        $templateEnum = AnimationTemplate::tryFrom((string) ($validated['animation_template'] ?? $event->animationTemplateValue()))
            ?? $event->resolvedAnimationTemplate();

        // Di Mode Undangan Animasi, warna & font terkunci pada template sehingga hanya slideshow & efek teks yang disimpan.
        if ($mode === InvitationMode::Animated->value) {
            $themeId = null;
            $tokens = $templateEnum->defaultTokens();
        } else {
            $themeId = $validated['theme_id'] ?: null;
            $tokens = Theme::filterDesignTokens($validated['theme_tokens'] ?? null);
        }

        $animationSettings = array_key_exists('animation_settings', $validated)
            ? Event::sanitizeAnimationSettings($validated['animation_settings'])
            : $event->resolvedAnimationSettings();

        $event->update([
            'theme_id' => $themeId,
            'invitation_mode' => $mode,
            'animation_template' => $templateEnum->value,
            'animation_settings' => $animationSettings,
            'theme_tokens' => $tokens,
        ]);

        return redirect()
            ->route('events.editor.show', ['event' => $event, 'panel' => 'theme'])
            ->with('success', 'Tema & pengaturan animasi event berhasil diperbarui.');
    }

    public function uploadMedia(Request $request, Event $event, MediaUploadService $uploader): RedirectResponse
    {
        Gate::authorize('create', [Media::class, $event]);

        $collectionInput = $request->string('collection')->toString();
        $collection = MediaCollection::tryFrom($collectionInput);

        if ($collection === null) {
            return back()->withErrors(['collection' => 'Koleksi media tidak valid.']);
        }

        if ($collection === MediaCollection::Music) {
            $validated = $request->validate([
                'file' => ['required', 'file', 'mimes:mp3', 'max:'.MediaUploadService::MAX_AUDIO_KB],
                'title' => ['required', 'string', 'max:120'],
            ], [
                'file.required' => 'Pilih file MP3 untuk diunggah.',
                'file.mimes' => 'File musik harus berformat MP3.',
                'file.max' => 'Ukuran file musik maksimal 10 MB.',
                'title.required' => 'Judul lagu wajib diisi.',
            ]);

            $uploader->uploadMusic($event, $validated['file'], $validated['title']);

            return redirect()
                ->route('events.editor.show', ['event' => $event, 'panel' => 'music'])
                ->with('success', "Lagu \"{$validated['title']}\" berhasil diunggah.");
        }

        $uploadedFile = $request->file('file');
        $supportsVideo = in_array($collection, [MediaCollection::Cover, MediaCollection::Background], true);
        $isVideoUpload = $supportsVideo
            && $uploadedFile !== null
            && (
                in_array(strtolower($uploadedFile->getClientOriginalExtension()), ['mp4', 'webm'], true)
                || str_starts_with((string) $uploadedFile->getMimeType(), 'video/')
            );

        if ($isVideoUpload) {
            $validated = $request->validate([
                'file' => ['required', 'file', 'mimes:mp4,webm', 'max:'.MediaUploadService::MAX_VIDEO_KB],
                'section_key' => ['nullable', 'string', Rule::in(collect(Event::defaultSections())->pluck('key')->all())],
                'caption' => ['nullable', 'string', 'max:255'],
            ], [
                'file.required' => 'Pilih file video untuk diunggah.',
                'file.mimes' => 'Format video latar harus MP4 atau WebM.',
                'file.max' => 'Ukuran video latar maksimal 30 MB.',
            ]);

            $uploader->uploadVideo(
                $event,
                $validated['file'],
                $collection,
                $validated['section_key'] ?? null,
                null,
                $validated['caption'] ?? null,
            );

            return redirect()
                ->route('events.editor.show', ['event' => $event, 'panel' => 'media'])
                ->with('success', 'Video latar '.$collection->label().' berhasil diunggah.');
        }

        $allowedExtensions = $supportsVideo ? 'jpg,jpeg,png,webp,mp4,webm' : 'jpg,jpeg,png,webp';
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:'.$allowedExtensions, 'max:'.MediaUploadService::MAX_IMAGE_KB],
            'section_key' => ['nullable', 'string', Rule::in(collect(Event::defaultSections())->pluck('key')->all())],
            'caption' => ['nullable', 'string', 'max:255'],
        ], [
            'file.required' => 'Pilih file media untuk diunggah.',
            'file.mimes' => $supportsVideo
                ? 'Hanya file JPG, PNG, WebP, MP4, atau WebM yang diizinkan (SVG dilarang).'
                : 'Hanya file JPG, PNG, atau WebP yang diizinkan (SVG dilarang).',
            'file.max' => 'Ukuran gambar maksimal 15 MB (atau 30 MB untuk video MP4/WebM).',
        ]);

        $uploader->uploadImage(
            $event,
            $validated['file'],
            $collection,
            $validated['section_key'] ?? null,
            null,
            $validated['caption'] ?? null,
        );

        $panel = $collection === MediaCollection::Qris ? 'gift' : 'media';

        return redirect()
            ->route('events.editor.show', ['event' => $event, 'panel' => $panel])
            ->with('success', $collection->label().' berhasil diunggah & dioptimasi ke WebP.');
    }

    public function reorderMedia(Request $request, Event $event): JsonResponse
    {
        Gate::authorize('update', $event);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer'],
        ]);

        DB::transaction(function () use ($event, $validated): void {
            foreach ($validated['ids'] as $position => $mediaId) {
                Media::query()
                    ->where('event_id', $event->id)
                    ->where('id', $mediaId)
                    ->update(['sort_order' => $position + 1]);
            }
        });

        return response()->json(['message' => 'Urutan media berhasil diperbarui.']);
    }

    public function updateMedia(Request $request, Event $event, Media $media): RedirectResponse
    {
        Gate::authorize('update', $media);
        abort_if($media->event_id !== $event->id, 404);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $media->update([
            'title' => $validated['title'] ?? $media->title,
            'caption' => $validated['caption'] ?? $media->caption,
        ]);

        $panel = $media->collection === MediaCollection::Music ? 'music' : 'media';

        return redirect()
            ->route('events.editor.show', ['event' => $event, 'panel' => $panel])
            ->with('success', 'Detail media berhasil diperbarui.');
    }

    public function destroyMedia(Event $event, Media $media, MediaUploadService $uploader): RedirectResponse
    {
        Gate::authorize('delete', $media);
        abort_if($media->event_id !== $event->id, 404);

        $panel = $media->collection === MediaCollection::Music
            ? 'music'
            : ($media->collection === MediaCollection::Qris ? 'gift' : 'media');

        $uploader->deleteMedia($media);

        return redirect()
            ->route('events.editor.show', ['event' => $event, 'panel' => $panel])
            ->with('success', 'Media berhasil dihapus.');
    }
}
