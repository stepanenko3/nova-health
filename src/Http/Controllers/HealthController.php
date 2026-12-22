<?php

namespace Stepanenko3\NovaHealth\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Spatie\Health\Commands\RunHealthChecksCommand;
use Spatie\Health\ResultStores\ResultStore;

class HealthController
{
    /**
     * The latest stored results. With ?fresh (the Refresh button), or when nothing has been
     * stored yet (health:check is not scheduled), the checks run first. Running them here
     * stores the results but sends no notifications: that stays the scheduled command's job.
     */
    public function __invoke(Request $request, ResultStore $resultStore): JsonResponse
    {
        $results = $request->boolean('fresh') ? null : $resultStore->latestResults();

        if ($results === null) {
            Artisan::call(RunHealthChecksCommand::class, ['--no-notification' => true]);

            $results = $resultStore->latestResults();
        }

        $json = $results?->toJson() ?? json_encode(['finishedAt' => null, 'checkResults' => []]);

        return JsonResponse::fromJsonString($json, headers: ['Cache-Control' => 'no-store']);
    }
}
