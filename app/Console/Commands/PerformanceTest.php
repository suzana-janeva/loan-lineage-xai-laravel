<?php

namespace App\Console\Commands;

use App\Models\PerformanceLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class PerformanceTest extends Command
{
    protected $signature = 'test:performance';

    protected $description = 'Run performance tests comparing full lineage vs simple loan storage';

    private string $apiBase;

    private array $payload = [
        'applicant_name'    => 'Test User',
        'age'               => 35,
        'income'            => 75000,
        'loan_amount'       => 20000,
        'credit_score'      => 720,
        'employment_status' => 'employed',
    ];

    public function handle(): void
    {
        $this->apiBase = env('INTERNAL_API_URL', 'http://127.0.0.1:8000/api');

        $this->info('');
        $this->info('  Loan Lineage XAI — Performance Test');
        $this->info('  =====================================');
        $this->info('');

        $results = [];

        // TEST 1 — Full lineage, 100 requests
        $results[] = $this->runTest('full_lineage_100', "{$this->apiBase}/loans", 100);

        // TEST 2 — Without lineage, 100 requests
        $results[] = $this->runTest('no_lineage_100', "{$this->apiBase}/loans/simple", 100);

        // TEST 3 — High load full lineage, 500 requests
        $results[] = $this->runTest('full_lineage_500', "{$this->apiBase}/loans", 500);

        // Save all results to DB
        foreach ($results as $result) {
            PerformanceLog::create($result);
        }

        // Print comparison table
        $this->printTable($results);
    }

    private function runTest(string $testType, string $url, int $requests): array
    {
        $label = match ($testType) {
            'full_lineage_100' => "TEST 1 — Full lineage       ({$requests} requests)",
            'no_lineage_100'   => "TEST 2 — Without lineage    ({$requests} requests)",
            'full_lineage_500' => "TEST 3 — High load lineage  ({$requests} requests)",
        };

        $this->info("  Running: {$label}");

        $storageBefore = $this->measureStorageBytes();
        $times         = [];

        $bar = $this->output->createProgressBar($requests);
        $bar->start();

        for ($i = 0; $i < $requests; $i++) {
            $start = microtime(true);

            Http::post($url, $this->payload);

            $times[] = (microtime(true) - $start) * 1000;
            $bar->advance();
        }

        $bar->finish();
        $this->info('');

        $storageAfter = $this->measureStorageBytes();
        $totalMs      = array_sum($times);
        $avgMs        = $totalMs / count($times);
        $storageDelta = max(0, $storageAfter - $storageBefore);

        return [
            'test_type'       => $testType,
            'total_requests'  => $requests,
            'total_time_ms'   => round($totalMs, 4),
            'average_time_ms' => round($avgMs, 4),
            'storage_bytes'   => $storageDelta,
        ];
    }

    private function measureStorageBytes(): int
    {
        $tables = ['loan_applications', 'transformations', 'predictions', 'feature_importance', 'performance_logs'];
        $placeholders = implode(',', array_fill(0, count($tables), '?'));

        $rows = DB::select("
            SELECT SUM(data_length + index_length) AS total_bytes
            FROM information_schema.TABLES
            WHERE table_schema = DATABASE()
            AND table_name IN ({$placeholders})
        ", $tables);

        return (int) ($rows[0]->total_bytes ?? 0);
    }

    private function printTable(array $results): void
    {
        $this->info('');
        $this->info('  ============================================================');
        $this->info('                   PERFORMANCE RESULTS');
        $this->info('  ============================================================');
        $this->info('');

        $headers = ['Test', 'Requests', 'Total (ms)', 'Avg/req (ms)', 'Storage (KB)'];

        $rows = array_map(fn($r) => [
            match ($r['test_type']) {
                'full_lineage_100' => 'Full lineage',
                'no_lineage_100'   => 'No lineage',
                'full_lineage_500' => 'High load (500)',
            },
            number_format($r['total_requests']),
            number_format($r['total_time_ms'], 2),
            number_format($r['average_time_ms'], 2),
            number_format($r['storage_bytes'] / 1024, 2),
        ], $results);

        $this->table($headers, $rows);

        // Overhead analysis
        $full = collect($results)->firstWhere('test_type', 'full_lineage_100');
        $simple = collect($results)->firstWhere('test_type', 'no_lineage_100');
        $high = collect($results)->firstWhere('test_type', 'full_lineage_500');

        if ($full && $simple) {
            $overhead = $full['average_time_ms'] - $simple['average_time_ms'];
            $pct      = $simple['average_time_ms'] > 0
                ? round(($overhead / $simple['average_time_ms']) * 100, 1)
                : 0;

            $this->info('');
            $this->line("  XAI lineage overhead per request : <fg=yellow>" . number_format($overhead, 2) . " ms</> ({$pct}% slower than simple)");
        }

        if ($full && $high) {
            $degradation = $high['average_time_ms'] - $full['average_time_ms'];
            $pct         = $full['average_time_ms'] > 0
                ? round(($degradation / $full['average_time_ms']) * 100, 1)
                : 0;
            $dir         = $degradation >= 0 ? '+' : '';

            $this->line("  Avg time degradation at 500 reqs : <fg=yellow>{$dir}" . number_format($degradation, 2) . " ms</> ({$dir}{$pct}% vs 100-req baseline)");
        }

        $this->info('');
        $this->info('  Results saved to performance_logs table.');
        $this->info('');
    }
}
