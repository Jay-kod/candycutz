<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Shared\Enums\AppointmentStatus;
use App\Domain\System\Services\SalonCalculationEngine;
use App\Models\Barber;
use App\Models\BarberService;
use App\Models\Service;
use App\Models\Testimonial;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class GetBarberAnalytics
{
    /**
     * @return array<string, mixed>
     */
    public function execute(Barber $barber, string $range = '7d'): array
    {
        $normalizedRange = in_array($range, ['7d', '30d', 'month', 'all'], true) ? $range : '7d';
        $today = today()->startOfDay();
        $periodStart = match ($normalizedRange) {
            '30d' => $today->copy()->subDays(29),
            'month' => $today->copy()->startOfMonth(),
            'all' => null,
            default => $today->copy()->subDays(6),
        };
        $sinceDate = $periodStart?->toDateString();

        $expr = SalonCalculationEngine::PRICE_EXPR;
        $deduct = 'COALESCE(rr.refunded_naira, pr.pay_refunded_naira, 0)';
        $netExpr = "(CASE WHEN ({$expr} - {$deduct}) > 0 THEN ({$expr} - {$deduct}) ELSE 0 END)";

        $completedStatus = AppointmentStatus::completed->value;
        $pendingStatus = AppointmentStatus::pending->value;
        $confirmedStatus = AppointmentStatus::confirmed->value;
        $checkedInStatus = AppointmentStatus::checked_in->value;
        $inProgressStatus = AppointmentStatus::in_progress->value;
        $cancelledStatus = AppointmentStatus::cancelled->value;
        $noShowStatus = AppointmentStatus::no_show->value;

        // 1. KPIs & Status Breakdown
        $statsRow = $this->baseScopedAppointments($barber, $sinceDate)
            ->selectRaw("
                SUM(CASE WHEN a.status = '{$completedStatus}' THEN {$expr} ELSE 0 END) as completed_gross_rev,
                SUM(CASE WHEN a.status = '{$completedStatus}' THEN {$netExpr} ELSE 0 END) as completed_net_rev,
                SUM(CASE WHEN a.status = '{$completedStatus}' THEN {$deduct} ELSE 0 END) as refunded_rev,
                COUNT(*) as total_count,
                COUNT(CASE WHEN a.status = '{$completedStatus}' THEN 1 END) as completed_count,
                COUNT(CASE WHEN a.status = '{$pendingStatus}' THEN 1 END) as pending_count,
                COUNT(CASE WHEN a.status = '{$confirmedStatus}' THEN 1 END) as confirmed_count,
                COUNT(CASE WHEN a.status = '{$checkedInStatus}' THEN 1 END) as checked_in_count,
                COUNT(CASE WHEN a.status = '{$inProgressStatus}' THEN 1 END) as in_progress_count,
                COUNT(CASE WHEN a.status = '{$cancelledStatus}' THEN 1 END) as cancelled_count,
                COUNT(CASE WHEN a.status = '{$noShowStatus}' THEN 1 END) as no_show_count
            ")
            ->first();

        $grossRevenue = round((float) ($statsRow->completed_gross_rev ?? 0), 2);
        $totalRevenue = round((float) ($statsRow->completed_net_rev ?? 0), 2);
        $refundedRevenue = round((float) ($statsRow->refunded_rev ?? 0), 2);
        $totalAppointments = (int) ($statsRow->total_count ?? 0);
        $completedCount = (int) ($statsRow->completed_count ?? 0);
        $completionRate = $totalAppointments > 0 ? (int) round(($completedCount / $totalAppointments) * 100) : 0;

        $statusBreakdown = [
            'completed' => $completedCount,
            'pending' => (int) ($statsRow->pending_count ?? 0),
            'confirmed' => (int) ($statsRow->confirmed_count ?? 0),
            'checked_in' => (int) ($statsRow->checked_in_count ?? 0),
            'in_progress' => (int) ($statsRow->in_progress_count ?? 0),
            'cancelled' => (int) ($statsRow->cancelled_count ?? 0),
            'no_show' => (int) ($statsRow->no_show_count ?? 0),
        ];

        // 2. Daily Grouping for Revenue Trends & Busiest Days
        $dailyRows = $this->baseScopedAppointments($barber, $sinceDate)
            ->whereNotNull('a.appointment_date')
            ->selectRaw("
                DATE(a.appointment_date) as day_date,
                SUM(CASE WHEN a.status = '{$completedStatus}' THEN {$netExpr} ELSE 0 END) as completed_revenue,
                COUNT(*) as total_count
            ")
            ->groupBy('day_date')
            ->get();

        $dailyMap = [];
        $weekdayCounts = [];
        foreach ($dailyRows as $row) {
            $dayDate = (string) ($row->day_date ?? '');
            if ($dayDate === '') {
                continue;
            }
            $rev = round((float) ($row->completed_revenue ?? 0), 2);
            $cnt = (int) ($row->total_count ?? 0);
            $dailyMap[$dayDate] = ['revenue' => $rev, 'count' => $cnt];

            $weekday = Carbon::parse($dayDate)->format('l');
            $weekdayCounts[$weekday] = ($weekdayCounts[$weekday] ?? 0) + $cnt;
        }

        $revenueTrends = $this->buildRevenueTrends($normalizedRange, $periodStart, $today, $dailyMap);

        arsort($weekdayCounts);
        $busiestDays = [];
        foreach ($weekdayCounts as $day => $count) {
            if ($count > 0) {
                $busiestDays[] = ['day' => $day, 'count' => $count];
            }
        }

        // 3. Top Services
        $topServices = $this->baseScopedAppointments($barber, $sinceDate, innerJoinServices: true)
            ->selectRaw("
                s.id,
                s.name,
                COUNT(a.id) as bookings,
                SUM(CASE WHEN a.status = '{$completedStatus}' THEN {$netExpr} ELSE 0 END) as revenue
            ")
            ->groupBy('s.id', 's.name')
            ->orderByDesc('bookings')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'count' => (int) $row->bookings,
                'bookings' => (int) $row->bookings,
                'revenue' => round((float) ($row->revenue ?? 0), 2),
            ])
            ->all();

        // 4. Barber Rating & Reviews Count
        $serviceIds = Service::query()
            ->where('barber_id', $barber->id)
            ->orWhereIn('id', BarberService::query()->where('barber_id', $barber->id)->select('service_id'))
            ->pluck('id');

        $reviewRow = Testimonial::query()
            ->where(function ($q) use ($barber, $serviceIds): void {
                $q->where('barber_id', $barber->id);
                if ($serviceIds->isNotEmpty()) {
                    $q->orWhereIn('service_id', $serviceIds);
                }
            })
            ->selectRaw('COUNT(*) as reviews_count, AVG(rating) as avg_rating')
            ->first();

        $reviewsCount = (int) ($reviewRow?->getAttribute('reviews_count') ?? 0);
        $rawAvg = $reviewRow?->getAttribute('avg_rating');
        $avgRating = $reviewsCount > 0 && $rawAvg !== null
            ? round((float) $rawAvg, 1)
            : round((float) ($barber->rating ?? 0), 1);

        return [
            'range' => $normalizedRange,
            'performance_metrics' => [
                'total_revenue' => $totalRevenue,
                'gross_revenue' => $grossRevenue,
                'refunded_revenue' => $refundedRevenue,
                'clients_served' => $completedCount,
                'total_appointments' => $totalAppointments,
                'completion_rate' => $completionRate,
                'avg_rating' => $avgRating,
                'average_rating' => $avgRating,
                'reviews_count' => $reviewsCount,
            ],
            'revenue_trends' => $revenueTrends,
            'status_breakdown' => $statusBreakdown,
            'top_services' => $topServices,
            'busiest_days' => $busiestDays,
            'completed_count' => $completedCount,
            'revenue' => $totalRevenue,
        ];
    }

    private function baseScopedAppointments(Barber $barber, ?string $sinceDate, bool $innerJoinServices = false): Builder
    {
        $completedRefundSub = DB::table('refund_requests')
            ->selectRaw('appointment_id, SUM(refund_amount_minor) / 100.0 as refunded_naira')
            ->where('status', 'completed')
            ->groupBy('appointment_id');

        $paymentRefundSub = DB::table('payments')
            ->selectRaw('appointment_id, SUM(COALESCE(refunded_minor, 0)) / 100.0 as pay_refunded_naira')
            ->where('refunded_minor', '>', 0)
            ->groupBy('appointment_id');

        $query = DB::table('appointments as a');

        if ($innerJoinServices) {
            $query->join('services as s', 'a.service_id', '=', 's.id');
        } else {
            $query->leftJoin('services as s', 'a.service_id', '=', 's.id');
        }

        $query
            ->leftJoinSub($completedRefundSub, 'rr', fn ($join) => $join->on('a.id', '=', 'rr.appointment_id'))
            ->leftJoinSub($paymentRefundSub, 'pr', fn ($join) => $join->on('a.id', '=', 'pr.appointment_id'))
            ->where('a.barber_id', $barber->id)
            ->whereNull('a.deleted_at')
            ->where('a.status', '!=', AppointmentStatus::draft->value);

        if ($sinceDate !== null) {
            $query->whereDate('a.appointment_date', '>=', $sinceDate);
        }

        return $query;
    }

    /**
     * @param  array<string, array{revenue: float, count: int}>  $dailyMap
     * @return array<int, array<string, mixed>>
     */
    private function buildRevenueTrends(string $range, ?Carbon $periodStart, Carbon $today, array $dailyMap): array
    {
        if ($range === 'all') {
            $monthlyBuckets = [];
            foreach ($dailyMap as $dayDate => $metrics) {
                $ym = substr($dayDate, 0, 7);
                if (! isset($monthlyBuckets[$ym])) {
                    $monthlyBuckets[$ym] = ['revenue' => 0.0, 'count' => 0];
                }
                $monthlyBuckets[$ym]['revenue'] += $metrics['revenue'];
                $monthlyBuckets[$ym]['count'] += $metrics['count'];
            }

            if ($monthlyBuckets === []) {
                $trends = [];
                for ($m = 5; $m >= 0; $m--) {
                    $mObj = $today->copy()->subMonths($m);
                    $trends[] = [
                        'ym' => $mObj->format('Y-m'),
                        'month' => $mObj->format('M Y'),
                        'revenue' => 0.0,
                        'count' => 0,
                    ];
                }

                return $trends;
            }

            ksort($monthlyBuckets);
            $trends = [];
            foreach ($monthlyBuckets as $ym => $metrics) {
                $parsed = Carbon::createFromFormat('Y-m', $ym);
                $trends[] = [
                    'ym' => $ym,
                    'month' => $parsed ? $parsed->format('M Y') : $ym,
                    'revenue' => round($metrics['revenue'], 2),
                    'count' => $metrics['count'],
                ];
            }

            return $trends;
        }

        $trends = [];
        $cursor = ($periodStart ?? $today->copy()->subDays(6))->copy();
        while ($cursor->lte($today)) {
            $key = $cursor->toDateString();
            $entry = $dailyMap[$key] ?? ['revenue' => 0.0, 'count' => 0];
            $trends[] = [
                'date' => $key,
                'month' => $range === '7d' ? $cursor->format('D') : $cursor->format('M j'),
                'revenue' => $entry['revenue'],
                'count' => $entry['count'],
            ];
            $cursor->addDay();
        }

        return $trends;
    }
}
