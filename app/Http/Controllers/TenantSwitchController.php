<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TenantSwitchController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin() ?? false, 403);

        $validated = $request->validate([
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
        ]);

        $organizationId = $validated['organization_id'] ?? null;

        if ($organizationId !== null) {
            $organization = Organization::findOrFail((int) $organizationId);
            $request->session()->put('active_organization_id', $organization->id);
            $message = "Konteks EO diubah ke {$organization->name}.";
        } else {
            $request->session()->forget('active_organization_id');
            $message = 'Menampilkan data semua EO.';
        }

        return redirect()->route('dashboard')->with('success', $message);
    }
}
