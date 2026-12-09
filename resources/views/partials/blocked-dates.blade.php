@php
    $limit     = $limit     ?? 6;
    $compact   = $compact   ?? false;
    $title     = $title     ?? 'Blocked Dates';
    $manageUrl = $manageUrl ?? null;
    $__blocked = \App\Models\BlockedDate::upcoming()->limit($limit)->get();
@endphp

@once
<style>
    .bd-wrap{min-width:0;}
    .bd-wrap .bd-head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;}
    .bd-wrap .bd-title{font-size:14.5px;font-weight:800;}
    .bd-wrap.bd-compact .bd-title{font-size:13px;}
    .bd-link{font-size:12.5px;font-weight:700;color:var(--green-700,#146245);white-space:nowrap;}
    .bd-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:8px;}
    .bd-item{display:flex;gap:12px;align-items:flex-start;padding:10px 12px;border-radius:12px;
        background:rgba(253,236,224,.75);border:1px solid rgba(239,141,61,.3);min-width:0;}
    .bd-date{flex-shrink:0;width:46px;text-align:center;border-radius:10px;padding:5px 0;background:#fff;border:1px solid rgba(239,141,61,.35);}
    .bd-date .m{display:block;font-size:10px;font-weight:800;color:#a85b1f;text-transform:uppercase;}
    .bd-date .d{display:block;font-size:17px;font-weight:800;color:var(--ink-900,#0e1c17);line-height:1.1;}
    .bd-info{min-width:0;font-size:12.5px;color:var(--ink-900,#0e1c17);}
    .bd-info .t{font-weight:800;}
    .bd-info .u{color:var(--ink-600,#34443d);font-weight:600;}
    .bd-info .r{color:var(--ink-600,#34443d);margin-top:2px;overflow-wrap:anywhere;}
    .bd-none{font-size:12.5px;font-weight:600;color:var(--ink-600,#34443d);padding:6px 0;}
</style>
@endonce

<div class="{{ $compact ? 'bd-wrap bd-compact' : 'card bd-wrap' }}" @if($compact) style="margin-bottom:14px;" @endif>
    <div class="bd-head">
        <span class="bd-title">⛔ {{ $title }}</span>
        @if($manageUrl)<a class="bd-link" href="{{ $manageUrl }}">Manage →</a>@endif
    </div>

    @if($__blocked->isEmpty())
        <div class="bd-none">No upcoming blocked dates. All dates are open.</div>
    @else
        <div class="bd-list">
            @foreach($__blocked as $b)
                <div class="bd-item">
                    <div class="bd-date"><span class="m">{{ $b->date->format('M') }}</span><span class="d">{{ $b->date->format('j') }}</span></div>
                    <div class="bd-info">
                        <div class="t">{{ $b->date->format('l') }} · {{ $b->timeLabel() }}</div>
                        <div class="u">{{ $b->unitLabel() }}</div>
                        @if($b->reason)<div class="r">{{ $b->reason }}</div>@endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>