<?php

namespace App\Modules\Customer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Customer\Actions\SubmitAgentApplication;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Customer\Domain\Exceptions\AgentRuleViolation;
use App\Modules\Customer\Http\Requests\AgentApplicationRequest;
use App\Modules\Customer\Http\Resources\AgentProfileResource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengajuan agen oleh pelanggan (UC-018 trigger).
 */
class AgentApplicationController extends Controller
{
    public function show(Request $request): Response
    {
        $profile = AgentProfile::query()->with('agentLevel')->where('user_id', $request->user()->id)->first();

        return Inertia::render('storefront/customer/agent-application', [
            'application' => $profile !== null ? (new AgentProfileResource($profile))->resolve() : null,
        ]);
    }

    public function store(AgentApplicationRequest $request, SubmitAgentApplication $action): RedirectResponse
    {
        try {
            $action->handle($request->user(), [
                'business_name' => $request->string('business_name')->toString(),
                'phone' => $request->string('phone')->toString(),
                'city' => $request->string('city')->toString(),
                'sales_channel' => $request->filled('sales_channel') ? $request->string('sales_channel')->toString() : null,
            ]);
        } catch (AgentRuleViolation $e) {
            return back()->withErrors(['application' => $e->getMessage()]);
        }

        return to_route('agent-application.show')->with('success', 'Pengajuan agen terkirim.');
    }
}
