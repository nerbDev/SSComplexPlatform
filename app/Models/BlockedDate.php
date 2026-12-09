<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BlockedDate extends Model
{
    protected $table = 'unavailable_slots';

    protected $fillable = ['date', 'unit', 'start_time', 'end_time', 'reason', 'created_by'];

    protected $casts = ['date' => 'date'];

    public function scopeUpcoming(Builder $q): Builder
    {
        return $q->whereDate('date', '>=', today())->orderBy('date')->orderBy('start_time');
    }

    /** Blocks that apply to one facility (by name) on one date: all-facility blocks + that facility's own. */
    public function scopeForFacilityOnDate(Builder $q, string $facilityName, $date): Builder
    {
        return $q->whereDate('date', $date)
            ->where(fn ($w) => $w->whereNull('unit')->orWhere('unit', $facilityName));
    }

    public function isWholeDay(): bool
    {
        return is_null($this->start_time) && is_null($this->end_time);
    }

    public function startHm(): ?string
    {
        return $this->start_time ? substr($this->start_time, 0, 5) : null;
    }

    public function endHm(): ?string
    {
        return $this->end_time ? substr($this->end_time, 0, 5) : null;
    }

    public function timeLabel(): string
    {
        if ($this->isWholeDay()) {
            return 'Whole day';
        }
        return Carbon::parse($this->start_time)->format('g:i A') . ' – ' . Carbon::parse($this->end_time)->format('g:i A');
    }

    public function unitLabel(): string
    {
        return $this->unit ?: 'All facilities';
    }

    /** First block that clashes with the requested slot, or null. */
    public static function conflictFor(string $facilityName, $date, string $start, string $end): ?self
    {
        return static::forFacilityOnDate($facilityName, $date)->get()->first(
            fn (self $b) => $b->isWholeDay() || ($start < $b->endHm() && $end > $b->startHm())
        );
    }
}