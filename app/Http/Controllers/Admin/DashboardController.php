<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Admin dashboard (both admin types). Every figure is read from the database:
 *  - the three stat cards (clients / appointments per barangay, appointments this week),
 *  - the clickable week schedule,
 *  - paid vs free-use overview,
 *  - availability + occupancy for a chosen date (counts bookings, planned maintenance and blocked slots),
 *  - a "needs your attention" list tailored to the admin's focus area, and recent activity from the audit trail.
 *
 * "Counted" appointments are every status except cancelled / rescheduled.
 * Every query is guarded with Schema::hasTable()/hasColumn() so the page still renders on a fresh database.
 */
class DashboardController extends Controller
{
    /** Appointments that still count as real demand / occupy a slot. */
    private const COUNTED = ['pending', 'verified', 'payment_submitted', 'receipt_confirmed', 'form_submitted', 'scheduled', 'finished'];

    private const FACILITY_COLORS = ['var(--green-500)', 'var(--green-700)', 'var(--orange-500)', 'var(--ink-600)'];

    public function index(Request $request): View
    {
        $request->validate([
            'date' => ['nullable', 'date'],
            'week' => ['nullable', 'integer', 'between:-26,26'],
        ]);

        $asOf       = $request->filled('date') ? Carbon::parse($request->query('date'))->startOfDay() : Carbon::today();
        $weekOffset = (int) $request->query('week', 0);
        $weekStart  = Carbon::now()->startOfWeek()->addWeeks($weekOffset);
        $selected   = $weekOffset === 0 ? Carbon::today() : $weekStart->copy();

        $availability = $this->availability($asOf);

        return view('admin.dashboard', [
            'clientsPerBarangay'      => $this->clientsCard(),
            'appointmentsPerBarangay' => $this->appointmentsCard(),
            'appointmentsThisWeek'    => $this->appointmentsThisWeek(),
            'scheduleDays'            => $this->scheduleDays($weekStart, $selected),
            'scheduleAppointments'    => $this->scheduleFor($selected),
            'scheduleDate'            => $selected->toDateString(),
            'scheduleLabel'           => $selected->format('l, M j'),
            'weekOffset'              => $weekOffset,
            'weekLabel'               => $weekStart->format('M j') . ' – ' . $weekStart->copy()->endOfWeek()->format('M j'),
            'weekOverview'            => $this->weekOverview(),
            'availableHours'          => $availability['rows'],
            'hoursWindow'             => $availability['window'],
            'roomStatus'              => array_map(fn($u) => ['name' => $u['name'], 'percent' => $u['utilization']], $availability['rows']),
            'asOfDate'                => $asOf->toDateString(),
            'asOfLabel'               => $asOf->isToday() ? 'Today' : $asOf->format('M j'),
            'attention'               => $this->attention(),
            'recentActivity'          => $this->recentActivity(),
            'pendingReportsCount'     => $this->openReportsCount(),
            'scheduleUrl'             => route('admin.dashboard.schedule'),
        ]);
    }

    /** JSON for the day tabs: the schedule of one date, without reloading the page. */
    public function schedule(Request $request): JsonResponse
    {
        $request->validate(['date' => ['required', 'date']]);
        $date = Carbon::parse($request->query('date'))->startOfDay();

        return response()->json([
            'label' => $date->format('l, M j'),
            'rows'  => $this->scheduleFor($date),
        ]);
    }

    // ------------------------------------------------------------------ stat cards

    private function clientsCard(): array
    {
        $clients  = fn() => DB::table('users')->where('role', 'client');
        $hasCol   = Schema::hasColumn('users', 'barangay');

        $thisMonth = $clients()->where('created_at', '>=', Carbon::now()->startOfMonth())->count();
        $lastMonth = $clients()->whereBetween('created_at', [Carbon::now()->subMonth()->startOfMonth(), Carbon::now()->subMonth()->endOfMonth()])->count();

        return [
            'total'  => $clients()->count(),
            'new'    => $thisMonth,
            'trend'  => $this->pct($thisMonth, $lastMonth),
            'series' => $this->weeklySeries(fn($s, $e) => $clients()->whereBetween('created_at', [$s, $e])->count()),
            'top'    => $hasCol ? $this->topBarangays($clients(), 'barangay') : [],
            'ready'  => $hasCol,
        ];
    }

    private function appointmentsCard(): array
    {
        if (!Schema::hasTable('appointments')) {
            return ['total' => 0, 'new' => 0, 'trend' => 0, 'series' => [], 'top' => [], 'ready' => false];
        }

        $appts  = fn() => DB::table('appointments')->whereIn('status', self::COUNTED);
        $hasCol = Schema::hasColumn('appointments', 'barangay');

        $thisMonth = $appts()->where('created_at', '>=', Carbon::now()->startOfMonth())->count();
        $lastMonth = $appts()->whereBetween('created_at', [Carbon::now()->subMonth()->startOfMonth(), Carbon::now()->subMonth()->endOfMonth()])->count();

        return [
            'total'  => $appts()->count(),
            'new'    => $thisMonth,
            'trend'  => $this->pct($thisMonth, $lastMonth),
            'series' => $this->weeklySeries(fn($s, $e) => $appts()->whereBetween('created_at', [$s, $e])->count()),
            'top'    => $hasCol ? $this->topBarangays($appts(), 'barangay') : [],
            'ready'  => $hasCol,
        ];
    }

    private function appointmentsThisWeek(): array
    {
        if (!Schema::hasTable('appointments')) {
            return ['total' => 0, 'trend' => 0, 'series' => array_fill(0, 7, 0)];
        }

        $start = Carbon::now()->startOfWeek();
        $end   = Carbon::now()->endOfWeek();

        $perDay = DB::table('appointments')->whereIn('status', self::COUNTED)
            ->whereBetween('event_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('event_date as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd')->all();

        $series = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $series[] = (int) ($perDay[$d->toDateString()] ?? 0);
        }

        $prev = DB::table('appointments')->whereIn('status', self::COUNTED)
            ->whereBetween('event_date', [$start->copy()->subWeek()->toDateString(), $end->copy()->subWeek()->toDateString()])->count();

        $total = array_sum($series);

        return ['total' => $total, 'trend' => $this->pct($total, $prev), 'series' => $this->toSparkline($series)];
    }

    // ------------------------------------------------------------------ schedule (week tabs)

    private function scheduleDays(Carbon $weekStart, Carbon $selected): array
    {
        $counts = Schema::hasTable('appointments')
            ? DB::table('appointments')->whereIn('status', self::COUNTED)
                ->whereBetween('event_date', [$weekStart->toDateString(), $weekStart->copy()->endOfWeek()->toDateString()])
                ->selectRaw('event_date as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd')->all()
            : [];

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $weekStart->copy()->addDays($i);
            $days[] = [
                'label'       => $date->format('D'),
                'date'        => $date->toDateString(),
                'count'       => (int) ($counts[$date->toDateString()] ?? 0),
                'is_selected' => $date->isSameDay($selected),
                'is_today'    => $date->isToday(),
            ];
        }

        return $days;
    }

    private function scheduleFor(Carbon $date): array
    {
        if (!Schema::hasTable('appointments') || !Schema::hasTable('facilities')) {
            return [];
        }

        return DB::table('appointments')
            ->join('users', 'users.id', '=', 'appointments.user_id')
            ->join('facilities', 'facilities.id', '=', 'appointments.facility_id')
            ->whereDate('appointments.event_date', $date->toDateString())
            ->whereIn('appointments.status', self::COUNTED)
            ->orderBy('appointments.start_time')
            ->limit(25)
            ->get(['appointments.activity_title', 'appointments.status', 'appointments.start_time', 'appointments.end_time',
                'facilities.name as facility_name', 'users.first_name', 'users.last_name'])
            ->map(function ($row) {
                $name     = trim($row->first_name . ' ' . $row->last_name);
                $initials = collect(explode(' ', $name))->filter()->map(fn($p) => strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');

                return [
                    'time'         => Carbon::parse($row->start_time)->format('g:i A') . ' – ' . Carbon::parse($row->end_time)->format('g:i A'),
                    'client_name'  => $name ?: 'Unnamed client',
                    'initials'     => $initials ?: '—',
                    'activity'     => $row->activity_title,
                    'unit'         => $row->facility_name,
                    'status'       => ucfirst(str_replace('_', ' ', $row->status)),
                    'status_class' => $this->statusPillClass($row->status),
                ];
            })->all();
    }

    /** The dashboard has three pill styles: confirmed (green), pending (orange), completed (grey). */
    private function statusPillClass(string $status): string
    {
        return match ($status) {
            'verified', 'payment_submitted', 'receipt_confirmed', 'form_submitted', 'scheduled' => 'confirmed',
            'finished'                                                                         => 'completed',
            default                                                                            => 'pending',
        };
    }

    private function weekOverview(): array
    {
        if (!Schema::hasTable('appointments')) {
            return ['total' => 0, 'paid' => 0, 'free_use' => 0, 'paid_pct' => 0, 'free_use_pct' => 0];
        }

        $tracks = DB::table('appointments')->whereIn('status', self::COUNTED)
            ->whereBetween('event_date', [Carbon::now()->startOfWeek()->toDateString(), Carbon::now()->endOfWeek()->toDateString()])
            ->selectRaw('track, COUNT(*) as c')->groupBy('track')->pluck('c', 'track')->all();

        $paid    = (int) ($tracks['paid'] ?? 0);
        $free    = (int) ($tracks['free_use'] ?? 0);
        $total   = $paid + $free;

        return [
            'total'        => $total,
            'paid'         => $paid,
            'free_use'     => $free,
            'paid_pct'     => $total ? round($paid / $total * 100) : 0,
            'free_use_pct' => $total ? round($free / $total * 100) : 0,
        ];
    }

    // ------------------------------------------------------------------ availability / occupancy

    /**
     * For each active facility on $date: hours taken by bookings, extra hours lost to planned maintenance
     * or blocked slots, and what is left of the operating day. Overlaps are merged so nothing is counted twice.
     *
     * The operating day comes from config('ssc.operating_hours') — the SAME setting the reservation form
     * enforces, so the dashboard's maximum and the hours clients can actually book always agree.
     *
     * @return array{rows: array, window: array}
     */
    private function availability(Carbon $date): array
    {
        [$open, $close] = $this->operatingMinutes();
        $window = max(1, $close - $open);

        $windowInfo = ['label' => $this->clock($open) . ' – ' . $this->clock($close), 'has_outside' => false];

        if (!Schema::hasTable('facilities')) {
            return ['rows' => [], 'window' => $windowInfo];
        }

        $events = Schema::hasTable('appointments')
            ? DB::table('appointments')->whereDate('event_date', $date->toDateString())->whereIn('status', self::COUNTED)
                ->get(['facility_id', 'start_time', 'end_time'])->groupBy('facility_id')
            : collect();

        $maintenance = Schema::hasTable('maintenance_schedules')
            ? DB::table('maintenance_schedules')->whereDate('scheduled_date', $date->toDateString())->whereIn('status', ['scheduled', 'in_progress'])
                ->get(['facility_id', 'start_time', 'end_time'])->groupBy('facility_id')
            : collect();

        $blocks = Schema::hasTable('unavailable_slots')
            ? DB::table('unavailable_slots')->whereDate('date', $date->toDateString())->get()
            : collect();

        $rows = DB::table('facilities')->where('is_active', true)->orderBy('name')->get()->values()
            ->map(function ($f, $i) use ($events, $maintenance, $blocks, $open, $close, $window) {
                $eventIv = $events->get($f->id, collect())->map(fn($e) => $this->interval($e, $open, $close))->all();

                $otherIv = $maintenance->get($f->id, collect())->map(fn($m) => $this->interval($m, $open, $close))->all();
                foreach ($blocks as $b) {
                    if ($b->unit !== null && $b->unit !== $f->name) {
                        continue;
                    }
                    $otherIv[] = $this->interval($b, $open, $close);
                }

                $booked       = $this->mergedMinutes($eventIv, $open, $close);
                $all          = $this->mergedMinutes(array_merge($eventIv, $otherIv), $open, $close);
                $blockedExtra = $all - $booked;
                $available    = $window - $all;

                // bookings that sit outside the operating day (e.g. made before the hours were set)
                $outside = max(0, $this->mergedMinutes($eventIv, 0, 24 * 60) - $booked);

                return [
                    'name'            => $f->name,
                    'capacity'        => (int) $f->capacity,
                    'color'           => self::FACILITY_COLORS[$i % count(self::FACILITY_COLORS)],
                    'booked_hours'    => round($booked / 60, 1),
                    'blocked_hours'   => round($blockedExtra / 60, 1),
                    'after_hours'     => round($outside / 60, 1),
                    'available_hours' => round($available / 60, 1),
                    'utilization'     => min(100, (int) round($all / $window * 100)),
                    'status'          => $available > 0 ? 'Open' : 'Full',
                ];
            })->all();

        $windowInfo['has_outside'] = collect($rows)->contains(fn($r) => $r['after_hours'] > 0);

        return ['rows' => $rows, 'window' => $windowInfo];
    }

    /** Operating day in minutes from midnight: [open, close]. Default 7:00 AM – 11:00 PM. */
    private function operatingMinutes(): array
    {
        $open  = max(0, min(23, (int) config('ssc.operating_hours.open', 7)));
        $close = max(1, min(24, (int) config('ssc.operating_hours.close', 23)));

        if ($close <= $open) {
            [$open, $close] = [7, 23];
        }

        return [$open * 60, $close * 60];
    }

    private function clock(int $minutes): string
    {
        $minutes = $minutes % (24 * 60);

        return Carbon::createFromTime(intdiv($minutes, 60), $minutes % 60)->format('g:i A');
    }

    /** [start, end] in minutes for any row with start_time/end_time; a missing time means "the whole window". */
    private function interval(object $row, int $open, int $close): array
    {
        $start = $row->start_time ?? null;
        $end   = $row->end_time ?? null;

        if ($start === null || $end === null) {
            return [$open, $close];
        }

        return [$this->minutes($start), $this->minutes($end)];
    }

    private function mergedMinutes(array $intervals, int $lo, int $hi): int
    {
        $clamped = [];
        foreach ($intervals as [$s, $e]) {
            $s = max($s, $lo);
            $e = min($e, $hi);
            if ($e > $s) {
                $clamped[] = [$s, $e];
            }
        }

        usort($clamped, fn($a, $b) => $a[0] <=> $b[0]);

        $total = 0; $curS = null; $curE = null;
        foreach ($clamped as [$s, $e]) {
            if ($curS === null) { $curS = $s; $curE = $e; continue; }
            if ($s <= $curE) { $curE = max($curE, $e); }
            else { $total += $curE - $curS; $curS = $s; $curE = $e; }
        }

        return $total + ($curS !== null ? $curE - $curS : 0);
    }

    private function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }

    // ------------------------------------------------------------------ attention + activity

    /** Things waiting on an admin. Shared items first, then the ones for the admin's focus area. */
    private function attention(): array
    {
        $items = [];
        $has   = fn(string $t) => Schema::hasTable($t);

        if ($has('appointments')) {
            $items[] = ['label' => 'Ready to schedule', 'hint' => 'Payment or approval form confirmed', 'count' => DB::table('appointments')->whereIn('status', ['receipt_confirmed', 'form_submitted'])->count(),
                'url' => route('admin.appointments.index'), 'tone' => 'warn'];

            if ($has('staff_assignments')) {
                $unstaffed = DB::table('appointments')->where('status', 'scheduled')
                    ->whereBetween('event_date', [Carbon::today()->toDateString(), Carbon::now()->endOfWeek()->toDateString()])
                    ->whereNotExists(fn($q) => $q->select(DB::raw(1))->from('staff_assignments as sa')
                        ->whereColumn('sa.appointment_id', 'appointments.id')->where('sa.status', 'assigned'))
                    ->count();

                $items[] = ['label' => 'Scheduled events without staff', 'hint' => 'Today through Sunday', 'count' => $unstaffed, 'url' => route('admin.appointments.scheduled'), 'tone' => 'warn'];
            }
        }

        $type = auth()->user()->admin_type ?? null;

        if ($type === 'operation_building') {
            if ($has('refunds')) {
                $items[] = ['label' => 'Refunds awaiting a decision', 'hint' => 'Pending approval', 'count' => DB::table('refunds')->where('status', 'pending')->count(), 'url' => route('admin.ob.refunds.index', ['status' => 'pending']), 'tone' => 'warn'];
                $items[] = ['label' => 'Approved refunds to release', 'hint' => 'Paid back on-site', 'count' => DB::table('refunds')->where('status', 'approved')->count(), 'url' => route('admin.ob.refunds.index', ['status' => 'approved']), 'tone' => 'info'];
            }
            if ($has('incident_reports')) {
                $items[] = ['label' => 'Damage reports to review', 'hint' => 'Open or under review', 'count' => DB::table('incident_reports')->whereIn('status', ['open', 'under_review'])->count(), 'url' => route('admin.ob.damaged-items.index'), 'tone' => 'warn'];
            }
        }

        if ($type === 'sports_activity') {
            if ($has('maintenance_reports')) {
                $items[] = ['label' => 'Open facility issues', 'hint' => DB::table('maintenance_reports')->whereIn('status', ['open', 'in_progress'])->where('severity', 'high')->count() . ' high severity', 'count' => DB::table('maintenance_reports')->whereIn('status', ['open', 'in_progress'])->count(), 'url' => route('admin.sa.maintenance.index', ['tab' => 'issues']), 'tone' => 'warn'];
            }
            if ($has('maintenance_schedules')) {
                $items[] = ['label' => 'Overdue maintenance', 'hint' => 'Scheduled date has passed', 'count' => DB::table('maintenance_schedules')->where('status', 'scheduled')->whereDate('scheduled_date', '<', Carbon::today()->toDateString())->count(), 'url' => route('admin.sa.maintenance.index'), 'tone' => 'warn'];
            }
        }

        return $items;
    }

    private function recentActivity(): array
    {
        if (!Schema::hasTable('audit_logs')) {
            return [];
        }

        return DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->orderByDesc('audit_logs.created_at')->orderByDesc('audit_logs.id')->limit(8)
            ->get(['audit_logs.action', 'audit_logs.description', 'audit_logs.created_at', 'users.first_name', 'users.last_name'])
            ->map(fn($l) => [
                'who'  => trim(($l->first_name ?? '') . ' ' . ($l->last_name ?? '')) ?: 'System',
                'text' => $l->description ?: ucfirst(str_replace(['.', '_'], ' ', $l->action)),
                'when' => Carbon::parse($l->created_at)->diffForHumans(),
            ])->all();
    }

    /** Staff-filed issues + incidents still open — shown as the sidebar "Reports" badge. */
    private function openReportsCount(): int
    {
        $n = 0;

        if (Schema::hasTable('maintenance_reports')) {
            $n += DB::table('maintenance_reports')->whereIn('status', ['open', 'in_progress'])->count();
        }
        if (Schema::hasTable('incident_reports')) {
            $n += DB::table('incident_reports')->whereIn('status', ['open', 'under_review'])->count();
        }

        return $n;
    }

    // ------------------------------------------------------------------ helpers

    /** Top three barangays (for the stat cards) with a bar width relative to the largest. */
    private function topBarangays($query, string $column): array
    {
        $rows = (clone $query)->whereNotNull($column)->where($column, '!=', '')
            ->select($column . ' as name', DB::raw('COUNT(*) as c'))->groupBy($column)->orderByDesc('c')->limit(3)->get();

        $max = $rows->max('c') ?: 1;

        return $rows->map(fn($r) => ['name' => $r->name, 'count' => (int) $r->c, 'pct' => (int) round($r->c / $max * 100)])->all();
    }

    /** Eight weekly buckets, oldest first, scaled 0–100 for the sparkline. */
    private function weeklySeries(callable $count): array
    {
        $values = [];
        for ($i = 7; $i >= 0; $i--) {
            $start = Carbon::now()->startOfWeek()->subWeeks($i);
            $values[] = (int) $count($start, $start->copy()->endOfWeek());
        }

        return $this->toSparkline($values);
    }

    private function pct(int $current, int $previous): int
    {
        if ($previous > 0) {
            return (int) round((($current - $previous) / $previous) * 100);
        }

        return $current > 0 ? 100 : 0;
    }

    private function toSparkline(array $values): array
    {
        if (empty($values)) {
            return [];
        }

        $max = max($values) ?: 1;

        return array_map(fn($v) => (int) round(($v / $max) * 100), $values);
    }
}