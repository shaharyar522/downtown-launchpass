<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $statusCounts = Registration::selectRaw('registration_status, COUNT(*) as total')
            ->groupBy('registration_status')->pluck('total', 'registration_status');

        $total = (int) $statusCounts->sum();
        $mightNotVisit = Registration::where('might_not_visit', true)->count();

        $stats = [
            'total' => $total,
            'expected_visitors' => Registration::where('might_not_visit', false)->where('registration_status', '!=', 'cancelled')->count(),
            'might_not_visit' => $mightNotVisit,
            'vouchers' => Voucher::count(),
            'vouchers_sent' => Registration::where('customer_email_status', 'sent')->whereHas('voucher')->count(),
            'pending' => (int) ($statusCounts['new'] ?? 0) + (int) ($statusCounts['contacted'] ?? 0),
            'confirmed' => (int) ($statusCounts['confirmed'] ?? 0),
            'cancelled' => (int) ($statusCounts['cancelled'] ?? 0),
            'email_failed' => Registration::where('customer_email_status', 'failed')->count(),
        ];

        // Registrations by day (last 30 days, restaurant timezone).
        $tz = setting('timezone');
        $start = now($tz)->subDays(29)->startOfDay();
        $byDay = [];
        for ($d = $start->copy(); $d->lte(now($tz)); $d->addDay()) {
            $byDay[$d->format('Y-m-d')] = 0;
        }
        Registration::where('created_at', '>=', $start->copy()->utc())->pluck('created_at')
            ->each(function (Carbon $created) use (&$byDay, $tz) {
                $key = $created->copy()->setTimezone($tz)->format('Y-m-d');
                if (isset($byDay[$key])) {
                    $byDay[$key]++;
                }
            });

        // Registrations by chosen time (label snapshot keeps history even if slots change).
        $bySlot = Registration::selectRaw('visiting_time_label, might_not_visit, MIN(visiting_time_slot_id) as slot_id, COUNT(*) as total')
            ->groupBy('visiting_time_label', 'might_not_visit')
            ->get()
            ->sortBy(fn ($r) => $r->might_not_visit ? PHP_INT_MAX : ($r->slot_id ?? PHP_INT_MAX - 1))
            ->values();

        $statuses = config('launchpass.statuses');

        return view('admin.dashboard', [
            'stats' => $stats,
            'charts' => [
                'days' => [
                    'labels' => array_map(fn ($d) => Carbon::parse($d)->format('j M'), array_keys($byDay)),
                    'data' => array_values($byDay),
                ],
                'slots' => [
                    'labels' => $bySlot->pluck('visiting_time_label')->all(),
                    'data' => $bySlot->pluck('total')->map(fn ($v) => (int) $v)->all(),
                ],
                'statuses' => [
                    'labels' => array_values($statuses),
                    'data' => array_map(fn ($k) => (int) ($statusCounts[$k] ?? 0), array_keys($statuses)),
                ],
            ],
            'recent' => Registration::with('voucher')->latest('id')->limit(8)->get(),
        ]);
    }
}
