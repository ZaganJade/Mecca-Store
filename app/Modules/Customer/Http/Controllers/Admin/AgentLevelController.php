<?php

namespace App\Modules\Customer\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Customer\Actions\UpdateAgentLevel;
use App\Modules\Customer\Domain\AgentLevel;
use App\Modules\Customer\Http\Requests\AgentLevelRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Owner mengelola level agen dan price list default per level (AC-11.4).
 */
class AgentLevelController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/customer/agent-levels', [
            'levels' => AgentLevel::query()->orderBy('discount_bps')->get()
                ->map(fn (AgentLevel $level) => ['id' => $level->id, ...$level->toRule()])
                ->values(),
        ]);
    }

    public function update(AgentLevelRequest $request, AgentLevel $level, UpdateAgentLevel $action): RedirectResponse
    {
        $action->handle($level, [
            'label' => $request->string('label')->toString(),
            'discount_bps' => $request->integer('discount_bps'),
            'min_order_qty' => $request->integer('min_order_qty'),
            'stock_visibility' => $request->string('stock_visibility')->toString(),
        ], $request->user());

        return to_route('admin.agent-levels.index')->with('success', "Level {$level->label} diperbarui.");
    }
}
