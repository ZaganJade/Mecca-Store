<?php

namespace App\Modules\Customer\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Customer\Actions\DecideAgentStatus;
use App\Modules\Customer\Domain\AgentLevels;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Customer\Domain\AgentStatus;
use App\Modules\Customer\Domain\Exceptions\AgentRuleViolation;
use App\Modules\Customer\Http\Requests\AgentDecisionRequest;
use App\Modules\Customer\Http\Requests\AgentRulesRequest;
use App\Modules\Customer\Http\Resources\AgentProfileResource;
use App\Modules\Identity\Domain\Enums\UserRole;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin dan owner memeriksa data agen; hanya owner yang memutuskan (AKS-02).
 */
class AgentController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->validate(['status' => ['nullable', Rule::enum(AgentStatus::class)]])['status'] ?? null;

        $agents = AgentProfile::query()
            ->with(['user', 'agentLevel'])
            ->when($status, fn ($query, string $value) => $query->where('status', $value))
            ->latest('id')
            ->get();

        return Inertia::render('admin/customer/agents/index', [
            'agents' => AgentProfileResource::collection($agents)->resolve(),
            'filters' => ['status' => $status],
            'statuses' => collect(AgentStatus::cases())->map(fn (AgentStatus $s) => ['value' => $s->value, 'label' => $s->label()])->all(),
        ]);
    }

    public function show(Request $request, AgentProfile $agent, AgentLevels $levels): Response
    {
        return Inertia::render('admin/customer/agents/show', [
            'agent' => (new AgentProfileResource($agent->load(['user', 'agentLevel', 'statusHistories.actor'])))->resolve(),
            'levels' => $levels->all(),
            'can_decide' => $request->user()->role === UserRole::Owner,
        ]);
    }

    public function decide(AgentDecisionRequest $request, AgentProfile $agent, DecideAgentStatus $action): RedirectResponse
    {
        $data = $request->validated();

        try {
            $action->changeStatus(
                $agent,
                AgentStatus::from($data['status']),
                $request->user(),
                $data['reason'] ?? null,
                $data['level'] ?? null,
                isset($data['min_order_qty']) ? (int) $data['min_order_qty'] : null,
                isset($data['effective_from']) ? CarbonImmutable::parse($data['effective_from'], 'Asia/Jakarta')->startOfDay() : null,
            );
        } catch (AgentRuleViolation $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }

        return to_route('admin.agents.show', $agent)->with('success', 'Status agen diperbarui.');
    }

    public function updateRules(AgentRulesRequest $request, AgentProfile $agent, DecideAgentStatus $action): RedirectResponse
    {
        $data = $request->validated();

        try {
            $action->updateRules(
                $agent,
                $request->user(),
                $data['level'],
                (int) $data['min_order_qty'],
                CarbonImmutable::parse($data['effective_from'], 'Asia/Jakarta')->startOfDay(),
            );
        } catch (AgentRuleViolation $e) {
            return back()->withErrors(['decision' => $e->getMessage()]);
        }

        return to_route('admin.agents.show', $agent)->with('success', 'Aturan agen diperbarui.');
    }
}
