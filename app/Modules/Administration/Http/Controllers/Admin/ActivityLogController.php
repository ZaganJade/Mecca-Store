<?php

namespace App\Modules\Administration\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Domain\ActivityLog;
use App\Modules\Administration\Http\Resources\ActivityLogResource;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Penampil activity log untuk owner (FR-042, BRULE-26).
 *
 * Log bersifat append-only dan sudah dimasking saat ditulis (lihat DatabaseAuditLog),
 * jadi halaman ini hanya membaca. Filter: objek, pengguna, aksi, dan rentang tanggal.
 */
class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $data = $request->validate([
            'object_type' => ['nullable', 'string', 'max:100'],
            'object_id' => ['nullable', 'string', 'max:64'],
            'user_id' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $start = isset($data['from'])
            ? CarbonImmutable::parse($data['from'], 'Asia/Jakarta')->startOfDay()->utc()
            : null;
        $end = isset($data['to'])
            ? CarbonImmutable::parse($data['to'], 'Asia/Jakarta')->startOfDay()->addDay()->utc()
            : null;

        $logs = ActivityLog::query()
            ->with('actor')
            ->when($data['object_type'] ?? null, fn ($query, string $value) => $query->where('object_type', $value))
            ->when($data['object_id'] ?? null, fn ($query, string $value) => $query->where('object_id', $value))
            ->when($data['user_id'] ?? null, fn ($query, int $value) => $query->where('actor_id', $value))
            ->when($data['action'] ?? null, fn ($query, string $value) => $query->where('action', $value))
            ->when($start !== null, fn ($query) => $query->where('created_at', '>=', $start))
            ->when($end !== null, fn ($query) => $query->where('created_at', '<', $end))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (ActivityLog $log): array => (new ActivityLogResource($log))->resolve());

        return Inertia::render('admin/administration/activity-log', [
            'logs' => $logs,
            'filters' => [
                'object_type' => $data['object_type'] ?? '',
                'object_id' => $data['object_id'] ?? '',
                'user_id' => $data['user_id'] ?? null,
                'action' => $data['action'] ?? '',
                'from' => $data['from'] ?? null,
                'to' => $data['to'] ?? null,
            ],
            'objectTypes' => ActivityLog::query()
                ->select('object_type')
                ->distinct()
                ->orderBy('object_type')
                ->pluck('object_type')
                ->all(),
            'actions' => ActivityLog::query()
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action')
                ->all(),
            'users' => User::query()
                ->whereIn('id', ActivityLog::query()->select('actor_id')->whereNotNull('actor_id')->distinct())
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name])
                ->all(),
        ]);
    }
}
