<?php

namespace App\Http\Controllers;

use App\Jobs\RunApiTestsJob;
use App\Models\TestRun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TestRunController extends Controller
{
    public function store(Request $request)
    {
        set_time_limit(300);

        $data = $request->validate([
            'username' => 'required|string',
            'token'    => 'required|string',
            'endpoint' => 'nullable|string',

            'testGroups' => 'nullable|array',
            'flags'      => 'nullable|array',

            'casinoGameCode' => 'nullable|string',
            'liveGameCode'   => 'nullable|string',
            'crossGameCode'  => 'nullable|string',
            'launchAlias'    => 'nullable|string',

            'betPrimary'   => 'nullable',
            'betSecondary' => 'nullable',
            'winPrimary'   => 'nullable',

            'remoteBonusCodePrimary'   => 'nullable|string',
            'bonusInstanceCodePrimary' => 'nullable|string',
            'bonusTemplatePrimary'     => 'nullable|string',

            'remoteBonusCodeSecondary'   => 'nullable|string',
            'bonusInstanceCodeSecondary' => 'nullable|string',
            'bonusTemplateSecondary'     => 'nullable|string',

            'jackpot' => 'nullable|string',
        ]);

        // Create the DB row immediately, status=running
        $run = TestRun::create([
            'username' => $data['username'],
            'token_used' => $data['token'],
            'phpunit_exit' => null,
            'project_code' => null,
            'report_url' => null,
            'status' => 'running',
            'error_message' => null,
            'started_at' => now(),
            'finished_at' => null,
        ]);

        Log::info('TestRunController - TestRun CREATED', [
            'run_id' => $run->id,
            'time'   => now()->toDateTimeString(),
        ]);

        // Run in background
        RunApiTestsJob::dispatch($run->id, $data);

        // Return immediately so UI can start polling
        return response()->json([
            'id' => $run->id,
            'status' => $run->status,
        ], 202);
    }

    public function index()
    {
        return TestRun::orderByDesc('id')->limit(50)->get();
    }

    public function show(TestRun $testRun)
    {
        return $testRun;
    }
}
