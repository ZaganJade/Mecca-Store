<?php

namespace App\Modules\Administration\Listeners;

use App\Modules\Administration\Contracts\JobFailureReference;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/** Store diagnostic metadata separately from Laravel's internal failed-job payload. */
final class RecordQueueJobFailure
{
    /**
     * Laravel calls this hook before serializing the command. Only the explicit
     * reference is added; the failure listener never deserializes a command.
     *
     * @param  array<string, mixed>  $payload
     * @return array{mecca_failure_reference?: array{type: string, id: int}}
     */
    public static function attachReference(?string $connection, ?string $queue, array $payload): array
    {
        $job = $payload['data']['command'] ?? null;
        $reference = $job instanceof JobFailureReference ? $job->failureReference() : null;

        return $reference === null ? [] : ['mecca_failure_reference' => $reference];
    }

    public function handle(JobFailed $event): void
    {
        if (config("queue.connections.{$event->connectionName}.driver") !== 'database') {
            return;
        }

        $uuid = $event->job->uuid();

        if (! is_string($uuid) || ! Str::isUuid($uuid)) {
            return;
        }

        $reference = $event->job->payload()['mecca_failure_reference'] ?? null;
        $type = is_array($reference) ? ($reference['type'] ?? null) : null;
        $id = is_array($reference) ? ($reference['id'] ?? null) : null;
        $validReference = is_string($type) && preg_match('/\A[a-z][a-z0-9_-]{0,39}\z/', $type) === 1
            && is_int($id) && $id > 0;
        $queue = $event->job->getQueue();

        $failure = [
            'correlation_id' => $uuid,
            'job_name' => self::className($event->job->resolveName(), 'UnknownJob'),
            'queue' => preg_match('/\A[A-Za-z0-9_.:-]{1,100}\z/', $queue) === 1 ? $queue : 'unknown',
            'object_type' => $validReference ? $type : null,
            'object_id' => $validReference ? $id : null,
            'attempts' => $event->job->attempts(),
            'error_type' => self::className($event->exception::class, 'UnknownError'),
        ];

        try {
            DB::table('queue_job_failures')->upsert([
                [...$failure, 'failed_at' => now()->utc()],
            ], ['correlation_id']);
        } catch (Throwable) {
            // The warning is best-effort too: Laravel's native failure listeners still need to run.
            rescue(
                fn () => Log::warning('Metadata kegagalan job tidak tersimpan.', $failure),
                report: false,
            );
        }
    }

    private static function className(mixed $name, string $fallback): string
    {
        return is_string($name) && strlen($name) <= 255
            && preg_match('~\A[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*\z~', $name) === 1
            ? $name
            : $fallback;
    }
}
