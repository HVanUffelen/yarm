<?php

namespace Yarm\Yarm\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Yarm\Yarm\Services\NameAuthorityEnrichmentService;
use Yarm\Yarm\Services\ViafRequestBudget;

class ViafController extends Controller

{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            abort_unless(\Illuminate\Support\Facades\Gate::any([
                'create-ref', 'update-ref', 'update-only-own-ref', 'update-only-group-ref',
            ]), 403);
            return $next($request);
        });
        $this->middleware('throttle:20,1');
    }


    public static function getViafDataWithId(Request $request)
    {
        $id = $request->input('Id');

        return self::lookup(fn() => app(NameAuthorityEnrichmentService::class)->getViafCluster((string) $id));
    }

    public static function getViafData(Request $request)
    {
        $Name = $request->get('Name');

        return self::lookup(fn() => app(NameAuthorityEnrichmentService::class)->getViafAutosuggest((string) $Name));
    }

    private static function lookup(callable $operation)
    {
        $budget = app(ViafRequestBudget::class);
        $budget->clearDeferral();
        if (!config('yarm-viaf.lookups_enabled', true)) {
            $message = 'VIAF lookups are disabled for this application. Please contact an administrator.';
            return response()->json(['error'=>$message, 'message'=>$message, 'code'=>'viaf_disabled'], 403);
        }
        try {
            return response()->json($operation());
        } catch (\InvalidArgumentException) {
            return response()->json(['error' => 'Invalid VIAF identifier.'], 422);
        } catch (\Throwable) {
            if ($deferred = $budget->deferral()) {
                $reason = $deferred->getMessage();
                $unavailable = str_contains($reason, 'ledger') || str_contains($reason, 'persist');
                $summary = match (true) {
                    $unavailable => 'VIAF lookup is temporarily unavailable.',
                    str_contains($reason, 'rolling') => 'The shared 30-day VIAF request limit has been reached.',
                    str_contains($reason, 'daily') => 'The shared daily VIAF request limit has been reached.',
                    default => 'VIAF requests are temporarily paused by a shared limit or provider restriction.',
                };
                $retryAt = gmdate('Y-m-d\TH:i:s\Z', $deferred->retryAt);
                $seconds = max(1, $deferred->retryAt - \Carbon\CarbonImmutable::now('UTC')->timestamp);
                return response()->json([
                    'error'=>$summary,
                    'message'=>$summary.' Try again after '.gmdate('Y-m-d H:i', $deferred->retryAt)
                        .' UTC. This manual lookup was not queued; click the VIAF button again after that time.',
                    'code'=>$unavailable ? 'viaf_unavailable' : 'viaf_deferred',
                    'retry_at'=>$retryAt, 'retry_after'=>$seconds,
                ], $unavailable ? 503 : 429, ['Retry-After'=>(string)$seconds]);
            }
            return response()->json(['error' => 'VIAF lookup failed. Please try again later.'], 502);
        }
    }


}
