<?php

namespace App\Modules\Promotion\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Promotion\Actions\CreateManualCampaign;
use App\Modules\Promotion\Domain\Campaign;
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
            'campaigns' => Campaign::query()->latest('id')->paginate(20)->through(
                fn (Campaign $campaign): array => (new CampaignResource($campaign))->resolve()
            ),
            'request_key' => (string) Str::uuid(),
            'api_enabled' => false,
            'api_disabled_reason' => 'Publikasi API belum disetujui/dikonfigurasi owner. Gunakan tautan manual; tidak ada panggilan keluar.',
        ]);
    }

    public function store(Request $request, CreateManualCampaign $create): RedirectResponse
    {
        $create->handle($request->user(), $request->only(['name', 'source', 'medium', 'destination_path', 'caption', 'idempotency_key']));

        return to_route('admin.campaigns.index')->with('status', 'Tautan campaign manual siap digunakan.');
    }
}
