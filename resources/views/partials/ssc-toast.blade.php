{{--
    SSC quick message ("toast").

    Shows the Subic LGU logo with "SSC says" and the message beneath it. It peeks in from the top,
    stays a few seconds (pauses while hovered), then slides back up. Click it to dismiss.

    Server side: flash a message and redirect, and this partial shows it automatically.
        ->with('status', '...')   green  (success)
        ->with('error',  '...')   orange (something went wrong)
        ->with('focus_status', '...') and ->with('auth_error', '...') are picked up too.

    Browser side (modals / AJAX, no page reload):
        sscToast('You've successfully deleted the poster.');
        sscToast('Something went wrong.', 'error');

    Include it ONCE per page, right before the closing </body> (after @stack('scripts') is fine too).
--}}
@php
    $sscToastType = 'success';
    $sscToastMsg  = session('error') ?? session('auth_error');

    if ($sscToastMsg) {
        $sscToastType = 'error';
    } else {
        $sscToastMsg = session('status') ?? session('focus_status');
    }

    $sscToastMsg = is_string($sscToastMsg) ? $sscToastMsg : null;
@endphp

<style>
    .ssc-toast{
        position:fixed;
        top:calc(env(safe-area-inset-top, 0px) + 14px);
        left:50%;
        transform:translateX(-50%);
        width:min(92vw, 340px);
        z-index:100000;
        pointer-events:none;
        font-family:'Manrope','Inter',-apple-system,BlinkMacSystemFont,sans-serif;
    }
    .ssc-toast__card{
        --accent:#1fae74;
        position:relative;
        overflow:hidden;
        pointer-events:auto;
        cursor:pointer;
        display:flex;
        flex-direction:column;
        align-items:center;
        gap:5px;
        padding:16px 20px 20px;
        text-align:center;
        color:#0e1c17;
        background:rgba(255,255,255,.95);
        backdrop-filter:blur(18px) saturate(160%);
        -webkit-backdrop-filter:blur(18px) saturate(160%);
        border:1px solid rgba(255,255,255,.75);
        border-radius:20px;
        box-shadow:0 24px 50px -16px rgba(7,35,26,.55), 0 0 0 1px rgba(7,35,26,.06);

        /* hidden (peeking above the screen) */
        transform:translateY(calc(-100% - 40px));
        opacity:0;
        visibility:hidden;
        transition:transform .4s cubic-bezier(.5,0,.75,0), opacity .3s ease .1s, visibility 0s linear .4s;
    }
    .ssc-toast__card.is-error{--accent:#ef8d3d;}
    .ssc-toast__card.is-in{
        transform:translateY(0);
        opacity:1;
        visibility:visible;
        transition:transform .6s cubic-bezier(.34,1.4,.5,1), opacity .25s ease, visibility 0s;
    }

    .ssc-toast__logo{height:46px;width:auto;max-width:100%;object-fit:contain;display:block;}
    .ssc-toast__says{
        font-size:10.5px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;
        color:var(--accent);
    }
    .ssc-toast__msg{font-size:14.5px;font-weight:700;line-height:1.4;overflow-wrap:anywhere;}

    .ssc-toast__bar{
        position:absolute;left:0;right:0;bottom:0;height:4px;
        background:var(--accent);
        transform-origin:left center;
        animation:sscToastBar 3600ms linear forwards;
        animation-play-state:paused;
    }
    .ssc-toast__card.is-in .ssc-toast__bar{animation-play-state:running;}
    .ssc-toast__card.is-paused .ssc-toast__bar{animation-play-state:paused;}
    @keyframes sscToastBar{from{transform:scaleX(1);}to{transform:scaleX(0);}}

    @media (prefers-reduced-motion: reduce){
        .ssc-toast__card,
        .ssc-toast__card.is-in{transform:none;transition:opacity .2s ease, visibility 0s;}
    }
</style>

<div class="ssc-toast" id="sscToast" role="status" aria-live="polite" aria-atomic="true">
    <div class="ssc-toast__card" id="sscToastCard">
        <img class="ssc-toast__logo" src="{{ asset('images/logo/subic_lgu.png') }}" alt="">
        <div class="ssc-toast__says">SSC says</div>
        <div class="ssc-toast__msg" id="sscToastMsg"></div>
        <span class="ssc-toast__bar" id="sscToastBar"></span>
    </div>
</div>

<script>
    (function () {
        var card = document.getElementById('sscToastCard');
        var msg  = document.getElementById('sscToastMsg');
        var bar  = document.getElementById('sscToastBar');
        if (!card || !msg || !bar) return;

        var timer = null, remaining = 0, startedAt = 0;

        function hide() {
            clearTimeout(timer);
            card.classList.remove('is-in', 'is-paused');
        }

        function arm(ms) {
            remaining = ms;
            startedAt = Date.now();
            clearTimeout(timer);
            timer = setTimeout(hide, ms);
        }

        window.sscToast = function (message, type) {
            if (!message) return;

            var duration = type === 'error' ? 5200 : 3600;

            msg.textContent = message;
            card.classList.toggle('is-error', type === 'error');
            card.classList.remove('is-paused');

            // restart the countdown bar
            bar.style.animation = 'none';
            void bar.offsetWidth;
            bar.style.animation = '';
            bar.style.animationDuration = duration + 'ms';

            // double rAF so the "peek in" transition always plays, even for back-to-back toasts
            requestAnimationFrame(function () {
                requestAnimationFrame(function () { card.classList.add('is-in'); });
            });

            arm(duration);
        };

        card.addEventListener('mouseenter', function () {
            if (!card.classList.contains('is-in')) return;
            clearTimeout(timer);
            remaining -= Date.now() - startedAt;
            card.classList.add('is-paused');
        });
        card.addEventListener('mouseleave', function () {
            if (!card.classList.contains('is-in')) return;
            card.classList.remove('is-paused');
            arm(Math.max(remaining, 800));
        });
        card.addEventListener('click', hide);

        @if($sscToastMsg)
            document.addEventListener('DOMContentLoaded', function () {
                setTimeout(function () { window.sscToast(@json($sscToastMsg), @json($sscToastType)); }, 250);
            });
        @endif
    })();
</script>