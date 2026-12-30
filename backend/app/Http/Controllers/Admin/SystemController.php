<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\Audit;
use Illuminate\Foundation\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Santé technique : battement du cron, file de tâches, tâches échouées, version déployée. */
class SystemController extends Controller
{
    /** Minutes depuis le dernier passage de schedule:run, ou null s'il n'est jamais passé. */
    public static function heartbeatMinutes(): ?int
    {
        $at = Cache::get('cap7:heartbeat');

        return $at ? (int) floor(Carbon::parse($at)->diffInMinutes(now(), true)) : null;
    }

    public function show(): JsonResponse
    {
        $minutes = self::heartbeatMinutes();
        $oldest = DB::table('jobs')->min('created_at');
        $revisionFile = base_path('REVISION');

        return response()->json([
            'heartbeat' => [
                'last_at' => Cache::get('cap7:heartbeat'),
                'minutes_ago' => $minutes,
                'stale' => $minutes === null || $minutes > (int) config('cap7.admin.heartbeat_stale_minutes'),
            ],
            'queue' => [
                'pending' => DB::table('jobs')->count(),
                'oldest_minutes' => $oldest ? (int) floor((now()->getTimestamp() - (int) $oldest) / 60) : null,
                'failed' => DB::table('failed_jobs')->count(),
            ],
            'failed_jobs' => DB::table('failed_jobs')->orderByDesc('id')->limit(50)->get()->map(fn ($j) => [
                'uuid' => $j->uuid,
                'queue' => $j->queue,
                'name' => json_decode($j->payload, true)['displayName'] ?? null,
                // Première ligne de l'exception seulement : jamais de trace complète ni de données personnelles.
                'error' => mb_strimwidth(strtok((string) $j->exception, "\n") ?: '', 0, 300, '…'),
                'failed_at' => $j->failed_at,
            ]),
            'version' => [
                'revision' => is_file($revisionFile) ? trim((string) file_get_contents($revisionFile)) : null,
                'deployed_at' => is_file($revisionFile) ? Carbon::createFromTimestamp(filemtime($revisionFile))->toIso8601String() : null,
                'env' => app()->environment(),
                'php' => PHP_VERSION,
                'laravel' => Application::VERSION,
            ],
            'content' => [
                'sessions' => DB::table('exam_sessions')->count(),
                'questions' => DB::table('questions')->count(),
                'version' => (int) DB::table('exam_sessions')->max('content_version'),
                'last_import' => DB::table('exam_sessions')->max('updated_at'),
            ],
        ]);
    }

    public function retry(string $uuid, Audit $audit): JsonResponse
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);
        Artisan::call('queue:retry', ['id' => [$uuid]]);
        $audit->log('job.retried', 'failed_job', $uuid);

        return response()->json(['retried' => true]);
    }

    public function forget(string $uuid, Audit $audit): JsonResponse
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);
        Artisan::call('queue:forget', ['id' => $uuid]);
        $audit->log('job.deleted', 'failed_job', $uuid);

        return response()->json(null, 204);
    }
}
