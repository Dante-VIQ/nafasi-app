<?php
// app/Services/Health/HealthCheckService.php

namespace App\Services\Health;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use App\Models\InteractionOutcome;
use App\Models\Tenant;

class HealthCheckService
{
    /**
     * Run all health checks.
     */
    public function runAll(): array
    {
        return [
            'database'       => $this->checkDatabase(),
            'tenants'        => $this->checkTenants(),
            'ml_service'     => $this->checkMlService(),
            'queue'          => $this->checkQueue(),
            'storage'        => $this->checkStorage(),
            'error_rate'     => $this->checkErrorRate(),
            'response_time'  => $this->checkResponseTime(),
        ];
    }

    /**
     * Check central database connectivity.
     */
    protected function checkDatabase(): array
    {
        try {
            $start = microtime(true);
            DB::connection('mysql')->select('SELECT 1');
            $latency = round((microtime(true) - $start) * 1000, 2);

            return [
                'status'  => 'healthy',
                'latency' => $latency . ' ms',
            ];
        } catch (\Exception $e) {
            return ['status' => 'unhealthy', 'error' => $e->getMessage()];
        }
    }

    /**
     * Check tenant databases.
     */
    protected function checkTenants(): array
    {
        $healthy = 0;
        $unhealthy = 0;
        $errors = [];

        foreach (Tenant::where('status', 'active')->get() as $tenant) {
            try {
                tenancy()->initialize($tenant);
                DB::connection('tenant')->select('SELECT 1');
                $healthy++;
            } catch (\Exception $e) {
                $unhealthy++;
                $errors[] = $tenant->id . ': ' . $e->getMessage();
            } finally {
                tenancy()->end();
            }
        }

        return [
            'status'    => $unhealthy === 0 ? 'healthy' : 'degraded',
            'healthy'   => $healthy,
            'unhealthy' => $unhealthy,
            'errors'    => $errors,
        ];
    }

    /**
     * Check ML service health.
     */
    protected function checkMlService(): array
    {
        try {
            $ml = new \App\Services\ML\MlServiceClient();
            return [
                'status' => $ml->isHealthy() ? 'healthy' : 'degraded',
            ];
        } catch (\Exception $e) {
            return ['status' => 'unavailable'];
        }
    }

    /**
     * Check queue health.
     */
    protected function checkQueue(): array
    {
        try {
            $jobs = DB::table('jobs')->count();
            $failedJobs = DB::table('failed_jobs')->count();

            return [
                'status'      => $failedJobs > 10 ? 'degraded' : 'healthy',
                'pending'     => $jobs,
                'failed'      => $failedJobs,
            ];
        } catch (\Exception $e) {
            return ['status' => 'unhealthy'];
        }
    }

    /**
     * Check storage usage.
     */
    protected function checkStorage(): array
    {
        try {
            $freeSpace = disk_free_space(storage_path());
            $totalSpace = disk_total_space(storage_path());
            $usedPercent = round((1 - ($freeSpace / $totalSpace)) * 100, 1);

            return [
                'status'       => $usedPercent > 90 ? 'warning' : 'healthy',
                'used_percent' => $usedPercent,
                'free_gb'      => round($freeSpace / 1024 / 1024 / 1024, 1),
                'total_gb'     => round($totalSpace / 1024 / 1024 / 1024, 1),
            ];
        } catch (\Exception $e) {
            return ['status' => 'unknown'];
        }
    }

    /**
     * Check error rate in last hour.
     */
    protected function checkErrorRate(): array
    {
        $errors = InteractionOutcome::where('created_at', '>=', now()->subHour())
            ->where('confidence', 0)
            ->count();

        $total = InteractionOutcome::where('created_at', '>=', now()->subHour())->count();

        $rate = $total > 0 ? round(($errors / $total) * 100, 1) : 0;

        return [
            'status'     => $rate > 20 ? 'warning' : 'healthy',
            'error_rate' => $rate . '%',
            'errors'     => $errors,
            'total'      => $total,
        ];
    }

    /**
     * Measure average response time from cache.
     */
    protected function checkResponseTime(): array
    {
        $responseTimes = Cache::get('response_times', []);

        if (empty($responseTimes)) {
            return ['status' => 'unknown', 'average' => null];
        }

        $avg = round(array_sum($responseTimes) / count($responseTimes), 2);

        return [
            'status'  => $avg > 1000 ? 'warning' : 'healthy',
            'average' => $avg . ' ms',
            'samples' => count($responseTimes),
        ];
    }
}