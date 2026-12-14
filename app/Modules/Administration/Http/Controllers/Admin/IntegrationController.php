<?php

namespace App\Modules\Administration\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Domain\IntegrationConfig;
use App\Support\JakartaTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Konfigurasi integrasi bersifat baca + catat rotasi (UC-023, SEC-07, DAT-37):
 * secret hanya di environment, UI menampilkan hint termask, bukan nilainya.
 */
final class IntegrationController extends Controller
{
    /**
     * provider => [label, driver config key|null, driver default, secret config key|null, secret env name|null].
     *
     * @var array<string, array{0: string, 1: string|null, 2: string, 3: string|null, 4: string|null}>
     */
    private const PROVIDERS = [
        'payment' => ['Payment gateway', null, 'mock', 'payment.mock_webhook_secret', 'PAYMENT_MOCK_WEBHOOK_SECRET'],
        'shipping' => ['Pengiriman & tracking', 'services.shipping.driver', 'mock', null, null],
        'email' => ['Email / OTP', 'mail.default', 'log', 'services.resend.key', 'RESEND_API_KEY'],
        'social' => ['Publikasi sosial (opsional)', null, 'manual', 'services.social_publisher.token', 'SOCIAL_PUBLISHER_TOKEN'],
        'evidence_scanner' => ['Pemindai bukti retur', 'services.evidence_scanner.driver', 'mock', null, null],
    ];

    public function index(): Response
    {
        $records = IntegrationConfig::query()->get()->keyBy('provider');

        return Inertia::render('admin/administration/integrations', [
            'environment' => app()->environment(),
            'integrations' => collect(self::PROVIDERS)->map(function (array $definition, string $provider) use ($records): array {
                [$label, $driverKey, $default, $secretKey, $secretEnv] = $definition;
                $record = $records->get($provider);
                $driver = $driverKey === null ? null : config($driverKey);

                return [
                    'provider' => $provider,
                    'label' => $label,
                    'driver' => is_string($driver) && $driver !== '' ? $driver : $default,
                    'secret_ref' => $secretEnv,
                    'secret_configured' => $secretKey !== null && filled(config($secretKey)),
                    'secret_hint' => $record?->secret_hint,
                    'rotated_at_display' => JakartaTime::format($record?->rotated_at),
                ];
            })->values()->all(),
        ]);
    }

    /**
     * Mencatat bahwa secret di environment sudah dirotasi: simpan hint termask + tanggal.
     */
    public function rotate(Request $request, string $provider, AuditLog $auditLog): RedirectResponse
    {
        abort_unless(isset(self::PROVIDERS[$provider]), 404);
        [, , , $secretKey, $secretEnv] = self::PROVIDERS[$provider];

        $secret = $secretKey === null ? null : config($secretKey);
        if (! is_string($secret) || $secret === '') {
            return back()->withErrors(['integration_'.$provider => 'Secret belum diisi di environment server. Isi '.($secretEnv ?? 'variabel env').' lalu catat rotasi.']);
        }

        /** @var User $owner */
        $owner = $request->user();
        $hint = strlen($secret) >= 12 ? '••••'.substr($secret, -4) : '••••';

        DB::transaction(function () use ($provider, $secretEnv, $hint, $owner, $request, $auditLog): void {
            $record = IntegrationConfig::query()->firstOrNew(['provider' => $provider]);
            $before = $record->exists ? ['secret_hint' => $record->secret_hint, 'rotated_at' => $record->rotated_at?->toIso8601String()] : null;

            $record->fill([
                'environment' => app()->environment(),
                'secret_ref' => $secretEnv,
                'secret_hint' => $hint,
                'rotated_at' => now(),
                'updated_by' => $owner->id,
            ])->save();

            $auditLog->record(
                actorId: $owner->id,
                actorRole: $owner->role->value,
                action: 'integration.secret_rotated',
                objectType: 'integration_config',
                objectId: $provider,
                before: $before,
                after: ['secret_hint' => $hint, 'rotated_at' => $record->rotated_at?->toIso8601String()],
                ipAddress: $request->ip(),
            );
        });

        return back()->with('success', 'Rotasi secret dicatat.');
    }
}
