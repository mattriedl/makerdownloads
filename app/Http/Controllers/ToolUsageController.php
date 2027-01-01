<?php

namespace App\Http\Controllers;

use App\Support\Tools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Called by the tool page before a download: checks the visitor's allowance, counts the download
 * and says how long to wait. The files themselves are made in the browser and never reach the server,
 * so this is a fair-use gate rather than a lock.
 */
class ToolUsageController extends Controller
{
    public function store(Request $request, string $tool): JsonResponse
    {
        $found = Tools::find($tool);
        abort_unless($found, 404);

        $user = $request->user();
        $allowance = Tools::allowance($user);
        $accountOnly = ($found['access'] ?? 'basic') === 'account' || $request->boolean('batch');

        if ($accountOnly && ! $user) {
            return response()->json(['allowed' => false, 'reason' => 'account'] + $allowance);
        }

        $key = Tools::usageKey($user, $request->ip());
        $used = (int) Cache::get($key, 0);
        if ($allowance['limit'] !== null && $used >= $allowance['limit']) {
            return response()->json(['allowed' => false, 'reason' => 'limit', 'used' => $used] + $allowance);
        }

        Cache::add($key, 0, now()->addDay());
        $used = (int) Cache::increment($key);

        return response()->json([
            'allowed' => true,
            'used' => $used,
            'remaining' => $allowance['limit'] === null ? null : max(0, $allowance['limit'] - $used),
        ] + $allowance);
    }

    /** Sign-in link from a tool page: guests go through login and come straight back. */
    public function signIn(string $tool)
    {
        abort_unless(Tools::find($tool), 404);

        return redirect()->route('tools.show', $tool);
    }
}
