<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\SafetyFlag;
use App\Services\AdminAnalytics;
use App\Support\AdminNav;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AdminAnalytics $analytics): View|RedirectResponse|Response
    {
        $user = $request->user();

        if (! $user->hasPermission('dashboard.view')) {
            $home = AdminNav::home($user);

            return $home && $home !== '/admin' ? redirect($home) : response()->view('admin.denied', [], 403);
        }

        $canMoney = $user->hasPermission('payments.view');
        $canSafety = $user->hasPermission('safety.view');
        $canAnalytics = $user->hasPermission('analytics.view');

        return view('admin.dashboard', [
            'stats' => AdminApiController::totals(),
            'canMoney' => $canMoney,
            'canSafety' => $canSafety,
            'canAnalytics' => $canAnalytics,
            'signups' => $canAnalytics ? $analytics->signupsPerDay() : [],
            'sessionsDaily' => $canAnalytics ? $analytics->sessionsPerDay() : [],
            'revenueDaily' => $canAnalytics && $canMoney ? $analytics->revenuePerDay() : [],
            'byType' => $canAnalytics ? $analytics->sessionsByType() : [],
            'payments' => $canMoney ? Payment::with('user:id,email')->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get() : collect(),
            'flags' => $canSafety ? SafetyFlag::query()->orderByDesc('created_at')->orderByDesc('id')->limit(5)->get() : collect(),
        ]);
    }
}
