<?php

namespace App\Modules\Customer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Customer\Contracts\AgentDirectory;
use App\Modules\Order\Contracts\CustomerOrderHistory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Landing pelanggan/agen setelah login (AC-1.4, UC-001): ringkasan pesanan dan
 * pintasan ke halaman akun. Data order dibaca lewat kontrak Order (AD-9).
 */
class AccountDashboardController extends Controller
{
    public function __invoke(Request $request, CustomerOrderHistory $orders, AgentDirectory $agents): Response
    {
        $user = $request->user();
        $agent = $agents->activeAgent($user->id);

        return Inertia::render('storefront/customer/dashboard', [
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'role_label' => $user->role->label(),
                'agent_level' => $agent?->levelLabel,
            ],
            'orders' => $orders->overview($user->id),
        ]);
    }
}
