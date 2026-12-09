<?php

namespace App\Modules\Administration\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Domain\QueueJobFailure;
use App\Modules\Administration\Http\Resources\QueueJobFailureResource;
use App\Modules\Identity\Contracts\IdentityAbilities;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class QueueJobFailureController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(IdentityAbilities::OWNER_ONLY);

        $failures = QueueJobFailure::query()
            ->orderByDesc('failed_at')
            ->orderByDesc('correlation_id')
            ->paginate(25)
            ->through(fn (QueueJobFailure $failure): array => (new QueueJobFailureResource($failure))->resolve());

        return Inertia::render('admin/administration/job-failures', ['failures' => $failures]);
    }
}
