<?php

namespace App\Modules\Promotion\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Promotion\Actions\CreateManualCampaign;
use App\Modules\Promotion\Domain\Campaign;
use App\Modules\Promotion\Domain\CampaignPublication;
use App\Modules\Promotion\Http\Resources\CampaignResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CampaignController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/promotion/campaigns', [
            'campaigns' => Campaign::query()
                ->with(['publications' => fn ($query) => $query->latest('id')->limit(5)])
                ->latest('id')
                ->paginate(20)
                ->through(fn (Campaign $campaign): array => (new CampaignResource($campaign))->resolve()),
            'request_key' => (string) Str::uuid(),
            'api_enabled' => CampaignPublication::apiEnabled(),
            'api_disabled_reason' => 'Publikasi API belum disetujui/dikonfigurasi owner. Gunakan tautan manual; tidak ada panggilan keluar.',
        ]);
    }

    public function store(Request $request, CreateManualCampaign $create): RedirectResponse
    {
        /** @var array{name: string, source: string, medium: string, destination_path: string, caption?: string|null, idempotency_key: string} $data */
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'source' => ['required', 'regex:/\A[a-zA-Z0-9][a-zA-Z0-9._-]{0,99}\z/'],
            'medium' => ['required', 'regex:/\A[a-zA-Z0-9][a-zA-Z0-9._-]{0,99}\z/'],
            'destination_path' => ['required', 'regex:/\A\/[a-zA-Z0-9\/_-]*\z/', 'max:255'],
            'caption' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'uuid'],
        ]);
        $create->handle($request->user(), $data);

        return to_route('admin.campaigns.index')->with('status', 'Tautan campaign manual siap digunakan.');
    }
}
