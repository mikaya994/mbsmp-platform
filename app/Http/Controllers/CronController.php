<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * HTTP scheduler trigger for shared hosts without CLI cron jobs (InfinityFree etc.).
 * Call GET /cron/run?token=<CRON_TOKEN> from cron-job.org (or any web cron) every
 * few minutes. The route is permanently disabled when CRON_TOKEN is empty.
 */
class CronController extends Controller
{
    public function run(Request $request)
    {
        $expected = (string) config('app.cron_token');
        if ($expected === '') {
            abort(404);
        }

        $given = (string) $request->query('token', '');
        if ($given === '' || ! hash_equals($expected, $given)) {
            abort(403, 'Invalid cron token.');
        }

        $output = '';
        try {
            Artisan::call('subscriptions:check');
            $output = trim(Artisan::output());
        } catch (\Throwable $e) {
            report($e);
            $output = 'error: ' . $e->getMessage();
        }

        return response()->json([
            'ok' => true,
            'ran_at' => now()->toIso8601String(),
            'command' => 'subscriptions:check',
            'output' => $output,
        ])->header('Cache-Control', 'no-store');
    }
}
