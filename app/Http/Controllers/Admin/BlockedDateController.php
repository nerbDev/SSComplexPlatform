<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Client\ReservationController;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\BlockedDate;
use App\Models\Facility;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class BlockedDateController extends Controller
{
    public function index(Request $request): View
    {
        $showPast = $request->query('show') === 'past';

        $blocks = $showPast
            ? BlockedDate::whereDate('date', '<', today())->orderByDesc('date')->limit(100)->get()
            : BlockedDate::upcoming()->get();

        return view('admin.blocked-dates.index', [
            'blocks'     => $blocks,
            'facilities' => Facility::orderBy('name')->get(['id', 'name']),
            'showPast'   => $showPast,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, creating: true);

        $start = Carbon::parse($data['date']);
        $end   = !empty($data['end_date']) ? Carbon::parse($data['end_date']) : $start->copy();

        if ($start->diffInDays($end) > 60) {
            return back()->withErrors(['end_date' => 'A single block can cover at most 61 days.'])->withInput();
        }

        $first = null;
        $days  = 0;

        DB::transaction(function () use ($data, $start, $end, &$first, &$days) {
            for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                $row = BlockedDate::create([
                    'date'       => $d->toDateString(),
                    'unit'       => $data['unit'] ?? null,
                    'start_time' => $data['start_time'] ?? null,
                    'end_time'   => $data['end_time'] ?? null,
                    'reason'     => $data['reason'],
                    'created_by' => Auth::id(),
                ]);
                $first ??= $row;
                $days++;
            }
        });

        AuditLog::record('blocked_date.created', $first, "Blocked {$days} day(s) from {$start->toDateString()} for " . ($first->unitLabel()) . ' (' . $first->timeLabel() . '): ' . $data['reason']);

        $affected = $this->affectedAppointments($start, $end, $data['unit'] ?? null, $data['start_time'] ?? null, $data['end_time'] ?? null);
        $warning  = $affected > 0 ? " Note: {$affected} existing appointment(s) already fall inside this block. Review them in Appointments." : '';

        return back()->with('status', "You've successfully blocked {$days} day(s).{$warning}");
    }

    public function update(Request $request, BlockedDate $blockedDate): RedirectResponse
    {
        $data = $this->validated($request);

        $blockedDate->update([
            'date'       => $data['date'],
            'unit'       => $data['unit'] ?? null,
            'start_time' => $data['start_time'] ?? null,
            'end_time'   => $data['end_time'] ?? null,
            'reason'     => $data['reason'],
        ]);

        AuditLog::record('blocked_date.updated', $blockedDate, "Updated block on {$blockedDate->date->toDateString()} ({$blockedDate->timeLabel()})");

        $date = Carbon::parse($data['date']);
        $affected = $this->affectedAppointments($date, $date, $data['unit'] ?? null, $data['start_time'] ?? null, $data['end_time'] ?? null);
        $warning  = $affected > 0 ? " Note: {$affected} existing appointment(s) fall inside it." : '';

        return back()->with('status', "You've successfully edited the blocked date.{$warning}");
    }

    public function destroy(BlockedDate $blockedDate): RedirectResponse
    {
        $label = $blockedDate->date->format('M j, Y') . ' (' . $blockedDate->timeLabel() . ')';
        AuditLog::record('blocked_date.deleted', $blockedDate, "Removed block on {$label}");
        $blockedDate->delete();

        return back()->with('status', "You've successfully removed the block on {$label}.");
    }

    private function validated(Request $request, bool $creating = false): array
    {
        $rules = [
            'date'       => ['required', 'date', 'after_or_equal:today'],
            'unit'       => ['nullable', 'string', 'exists:facilities,name'],
            'start_time' => ['nullable', 'required_with:end_time', 'date_format:H:i'],
            'end_time'   => ['nullable', 'required_with:start_time', 'date_format:H:i', 'after:start_time'],
            'reason'     => ['required', 'string', 'max:255'],
        ];

        if ($creating) {
            $rules['end_date'] = ['nullable', 'date', 'after_or_equal:date'];
        }

        return Validator::make($request->all(), $rules, [
            'end_time.after' => 'The end time must be later than the start time.',
        ])->validate();
    }

    /** How many live appointments already sit inside the block being created/edited. */
    private function affectedAppointments(Carbon $from, Carbon $to, ?string $unit, ?string $start, ?string $end): int
    {
        $q = Appointment::whereBetween('event_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('status', ReservationController::ACTIVE_STATUSES);

        if ($unit) {
            $q->whereHas('facility', fn ($f) => $f->where('name', $unit));
        }
        if ($start && $end) {
            $q->where('start_time', '<', $end)->where('end_time', '>', $start);
        }

        return $q->count();
    }
}