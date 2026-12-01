<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Theme;
use App\Services\ThemePaletteService;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ThemeController extends Controller
{
    public function index(Request $request, ThemePaletteService $paletteService): View
    {
        Gate::authorize('viewAny', Theme::class);

        $organizationId = app(TenantContext::class)->resolveOrganizationId()
            ?? $request->user()?->organization_id;

        $themes = Theme::query()
            ->availableFor($organizationId)
            ->orderByDesc('is_preset')
            ->orderBy('name')
            ->get();

        return view('themes.index', [
            'themes' => $themes,
            'fonts' => Theme::availableFonts(),
            'baseTokens' => Theme::baseDesignTokens(),
            'paletteService' => $paletteService,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', Theme::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'tokens' => ['required', 'array'],
            'tokens.*' => ['required', 'string', 'max:150'],
        ], [
            'name.required' => 'Nama tema wajib diisi.',
        ]);

        $organizationId = app(TenantContext::class)->resolveOrganizationId()
            ?? $request->user()?->organization_id
            ?? Organization::query()->value('id');

        $allowedKeys = array_keys(Theme::baseDesignTokens());
        $tokens = Theme::baseDesignTokens();

        foreach ($validated['tokens'] as $key => $val) {
            if (in_array((string) $key, $allowedKeys, true) && trim((string) $val) !== '') {
                $tokens[(string) $key] = trim((string) $val);
            }
        }

        $baseSlug = Str::slug($validated['name']) ?: 'tema-kustom';
        $slug = $baseSlug;
        $counter = 1;
        while (Theme::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.(++$counter);
        }

        $theme = Theme::create([
            'organization_id' => $organizationId,
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? 'Tema kustom milik organisasi.',
            'default_tokens' => $tokens,
            'layout_view' => 'invitations.themes.classic',
            'is_active' => true,
            'is_preset' => false,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Tema \"{$theme->name}\" berhasil disimpan ke pustaka organisasi.",
                'theme' => $theme,
            ], 201);
        }

        return redirect()
            ->route('themes.index')
            ->with('success', "Tema \"{$theme->name}\" berhasil disimpan.");
    }

    public function duplicate(Request $request, Theme $theme): RedirectResponse
    {
        Gate::authorize('view', $theme);
        Gate::authorize('create', Theme::class);

        $organizationId = app(TenantContext::class)->resolveOrganizationId()
            ?? $request->user()?->organization_id
            ?? Organization::query()->value('id');

        $newName = $theme->name.' (Salinan)';
        $baseSlug = Str::slug($newName) ?: 'tema-salinan';
        $slug = $baseSlug;
        $counter = 1;
        while (Theme::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.(++$counter);
        }

        Theme::create([
            'organization_id' => $organizationId,
            'name' => $newName,
            'slug' => $slug,
            'description' => $theme->description,
            'default_tokens' => $theme->default_tokens,
            'layout_view' => $theme->layout_view,
            'is_active' => true,
            'is_preset' => false,
        ]);

        return redirect()
            ->route('themes.index')
            ->with('success', "Tema \"{$theme->name}\" berhasil diduplikasi ke organisasi.");
    }

    public function destroy(Theme $theme): RedirectResponse
    {
        Gate::authorize('delete', $theme);

        $name = $theme->name;
        $theme->delete();

        return redirect()
            ->route('themes.index')
            ->with('success', "Tema \"{$name}\" berhasil dihapus.");
    }
}
