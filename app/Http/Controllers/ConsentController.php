<?php

namespace App\Http\Controllers;

use App\Models\ConsentLog;
use App\Models\Download;
use App\Support\Consent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Records a choice made in the cookie banner (sent by resources/js/consent.js). */
class ConsentController extends Controller
{
    public function store(Request $request): Response
    {
        $data = $request->validate([
            'id' => ['required', 'uuid'],
            'version' => ['required', 'integer', 'min:1', 'max:1000'],
            'method' => ['required', 'in:accept_all,reject_all,custom,opt_out'],
            'choices' => ['required', 'array'],
            'choices.*' => ['boolean'],
            'region' => ['nullable', 'in:optin,optout'],
        ]);

        $choices = [];
        foreach (array_keys(Consent::CATEGORIES) as $category) {
            $choices[$category] = (bool) ($data['choices'][$category] ?? false);
        }
        $country = strtoupper((string) $request->header('CF-IPCountry'));

        ConsentLog::create([
            'consent_id' => $data['id'],
            'user_id' => $request->user()?->id,
            'version' => $data['version'],
            'choices' => $choices,
            'method' => $data['method'],
            'region' => $data['region'] ?? null,
            'country' => preg_match('/^[A-Z]{2}$/', $country) ? $country : null,
            'gpc' => $request->header('Sec-GPC') === '1',
            'ip_hash' => Download::hashIp($request->ip()),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);

        return response()->noContent();
    }
}
