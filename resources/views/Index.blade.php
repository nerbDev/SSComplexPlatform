@include('partials.ssc-toast')

<style>

:root {
    --navy-deep:   #0B1B2C;
    --court-navy:  #10263F;
    --court-navy-2:#173252;
    --amber:       #C9843F;
    --coral:       #E2603A;
    --paper:       #F7F5F0;
    --slate:       #2B333B;
    --slate-soft:  #5B6672;
    --line:        rgba(255, 255, 255, 0.14);

    --font-display: 'Oswald', 'Arial Narrow', sans-serif;
    --font-body:    'Inter', -apple-system, BlinkMacSystemFont, sans-serif;

    --nav-height: 4.5rem;
}

* { box-sizing: border-box; }

html, body {
    margin: 0;
    padding: 0;
    font-family: var(--font-body);
    color: var(--slate);
    background: var(--navy-deep);
}

h1, h2, h3 { font-family: var(--font-display); margin: 0; color: inherit; }
p { margin: 0; }
ul { list-style: none; margin: 0; padding: 0; }
a { color: inherit; text-decoration: none; }
button { font-family: inherit; cursor: pointer; border: none; background: none; }

/* ==========================================================================
   Nav (shared with the landing page)
   ========================================================================== */
.ssc-nav {
    position: fixed;
    top: 0; left: 0; right: 0;
    height: var(--nav-height);
    z-index: 100;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 1.5rem;
    background: var(--navy-deep);
    box-shadow: 0 1px 0 var(--line);
}

.ssc-nav__brand {
    font-family: var(--font-display);
    font-size: 1.05rem;
    font-weight: 600;
    letter-spacing: 0.02em;
    color: #fff;
    display: flex;
    align-items: center;
    gap: 0.6rem;
}

.ssc-nav__dot { color: var(--amber); }

.ssc-nav__logo {
    height: 2.1rem;
    width: auto;
    object-fit: contain;
    display: block;
}

.ssc-nav__links { display: flex; align-items: center; gap: 0.5rem; }

.ssc-nav__link {
    color: rgba(255, 255, 255, 0.75);
    font-size: 0.95rem;
    padding: 0.5rem 0.9rem;
    border-radius: 999px;
    transition: color 0.2s ease, background 0.2s ease;
}
.ssc-nav__link:hover { color: #fff; }
.ssc-nav__link.is-active { color: #fff; background: rgba(255, 255, 255, 0.12); }

.ssc-nav__cta {
    margin-left: 0.75rem;
    padding: 0.55rem 1.2rem;
    background: var(--coral);
    color: #fff;
    font-size: 0.9rem;
    font-weight: 500;
    border-radius: 999px;
    transition: background 0.2s ease;
}
.ssc-nav__cta:hover { background: #c94f2b; }

.ssc-nav__toggle {
    display: none;
    flex-direction: column;
    justify-content: center;
    gap: 5px;
    width: 2.25rem;
    height: 2.25rem;
}
.ssc-nav__toggle span {
    display: block; height: 2px; width: 100%;
    background: #fff; border-radius: 2px;
    transition: transform 0.25s ease, opacity 0.25s ease;
}
.ssc-nav__toggle.is-open span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
.ssc-nav__toggle.is-open span:nth-child(2) { opacity: 0; }
.ssc-nav__toggle.is-open span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }

@media (max-width: 720px) {
    .ssc-nav__toggle { display: flex; }
    .ssc-nav__logo { height: 1.8rem; }
    .ssc-nav__links {
        position: fixed; top: var(--nav-height); left: 0; right: 0;
        flex-direction: column; align-items: stretch;
        background: var(--navy-deep);
        padding: 1rem 1.5rem 1.5rem; gap: 0.25rem;
        transform: translateY(-8px); opacity: 0; pointer-events: none;
        transition: opacity 0.2s ease, transform 0.2s ease;
    }
    .ssc-nav__links.is-open { transform: translateY(0); opacity: 1; pointer-events: auto; }
    .ssc-nav__link { text-align: left; }
    .ssc-nav__cta { margin-left: 0; text-align: center; }
}

/* ==========================================================================
   Auth page background
   ========================================================================== */
.ssc-auth-page {
    min-height: 100dvh;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: calc(var(--nav-height) + 2rem) 1.25rem 2.5rem;
    overflow: hidden;
}

.ssc-auth-bg__photo {
    position: fixed;
    inset: 0;
    z-index: -2;
    background-size: cover;
    background-position: center;
}

.ssc-auth-bg {
    position: fixed;
    inset: 0;
    z-index: -1;
    background:
        radial-gradient(circle at 80% 20%, rgba(201, 132, 63, 0.25), transparent 45%),
        radial-gradient(circle at 15% 85%, rgba(226, 96, 58, 0.15), transparent 40%),
        linear-gradient(135deg, rgba(16, 38, 63, 0.6) 0%, rgba(11, 27, 44, 0.68) 65%);
}

.ssc-auth-bg::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image: repeating-linear-gradient(90deg, transparent, transparent 118px, rgba(255,255,255,0.04) 118px, rgba(255,255,255,0.04) 120px);
}

/* ==========================================================================
   Glassmorphism sliding card
   Structure/animation pattern: two form panels + a sliding overlay
   ========================================================================== */
.ssc-auth-container {
    position: relative;
    width: 100%;
    max-width: 860px;
    min-height: 540px;
    border-radius: 22px;
    overflow: hidden;
    background: rgba(255, 255, 255, 0.07);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(255, 255, 255, 0.22);
    box-shadow: 0 30px 70px rgba(0, 0, 0, 0.4);
}

.ssc-auth-panel {
    position: absolute;
    top: 0;
    left: 0;
    width: 50%;
    height: 100%;
    display: flex;
    align-items: center;
    padding: 2.75rem 3rem;
    transition: transform 0.6s ease-in-out, opacity 0.6s ease-in-out;
}

.ssc-auth-panel--signin { z-index: 2; opacity: 1; }
.ssc-auth-panel--signup { z-index: 1; opacity: 0; }

.ssc-auth-container.is-signup .ssc-auth-panel--signin {
    transform: translateX(100%);
    opacity: 0;
}

.ssc-auth-container.is-signup .ssc-auth-panel--signup {
    transform: translateX(100%);
    opacity: 1;
    z-index: 5;
}

.ssc-auth-form { width: 100%; }

.ssc-auth-form h2 {
    color: #fff;
    font-size: 1.7rem;
    font-weight: 600;
    margin-bottom: 0.4rem;
}

.ssc-auth-form__hint {
    color: rgba(255, 255, 255, 0.6);
    font-size: 0.9rem;
    margin-bottom: 1.5rem;
}

.ssc-field { margin-bottom: 1.1rem; }

.ssc-field label {
    display: block;
    font-size: 0.82rem;
    color: rgba(255, 255, 255, 0.75);
    margin-bottom: 0.4rem;
}

.ssc-field input {
    width: 100%;
    padding: 0.75rem 1rem;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.25);
    background: rgba(255, 255, 255, 0.08);
    color: #fff;
    font-size: 0.95rem;
    font-family: inherit;
    backdrop-filter: blur(6px);
    transition: border-color 0.2s ease, background 0.2s ease;
}

.ssc-field input::placeholder { color: rgba(255, 255, 255, 0.4); }

.ssc-field input:focus {
    outline: none;
    border-color: var(--amber);
    background: rgba(255, 255, 255, 0.14);
}

.ssc-field-row {
    display: flex;
    gap: 0.9rem;
}
.ssc-field-row .ssc-field { flex: 1; }

.ssc-field-error {
    color: #ffb4a3;
    font-size: 0.8rem;
    margin-top: 0.35rem;
}

.ssc-auth-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.5rem;
}

.ssc-auth-row a {
    font-size: 0.85rem;
    color: rgba(255, 255, 255, 0.7);
}
.ssc-auth-row a:hover { color: var(--amber); }

.ssc-auth-submit {
    width: 100%;
    padding: 0.85rem 1.5rem;
    border-radius: 999px;
    background: var(--coral);
    color: #fff;
    font-size: 0.98rem;
    font-weight: 500;
    transition: background 0.2s ease, transform 0.15s ease;
}
.ssc-auth-submit:hover { background: #c94f2b; transform: translateY(-1px); }

.ssc-auth-switch {
    display: none;
    text-align: center;
    margin-top: 1.25rem;
    font-size: 0.85rem;
    color: rgba(255, 255, 255, 0.65);
}
.ssc-auth-switch button {
    color: var(--amber);
    font-weight: 500;
}

/* Overlay panel that slides across the card */
.ssc-auth-overlay-container {
    position: absolute;
    top: 0;
    left: 50%;
    width: 50%;
    height: 100%;
    overflow: hidden;
    transition: transform 0.6s ease-in-out;
    z-index: 20;
}

.ssc-auth-container.is-signup .ssc-auth-overlay-container {
    transform: translateX(-100%);
}

.ssc-auth-overlay {
    position: relative;
    left: -100%;
    width: 200%;
    height: 100%;
    background:
        linear-gradient(135deg, rgba(16, 38, 63, 0.85), rgba(226, 96, 58, 0.75));
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    color: #fff;
    transform: translateX(0);
    transition: transform 0.6s ease-in-out;
}

.ssc-auth-container.is-signup .ssc-auth-overlay {
    transform: translateX(50%);
}

.ssc-auth-overlay-panel {
    position: absolute;
    top: 0;
    height: 100%;
    width: 50%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 0 2.75rem;
    transition: transform 0.6s ease-in-out;
}

.ssc-auth-overlay-panel--left {
    left: 0;
    transform: translateX(-20%);
}
.ssc-auth-container.is-signup .ssc-auth-overlay-panel--left {
    transform: translateX(0);
}

.ssc-auth-overlay-panel--right {
    right: 0;
    transform: translateX(0);
}
.ssc-auth-container.is-signup .ssc-auth-overlay-panel--right {
    transform: translateX(20%);
}

.ssc-auth-overlay-panel h3 {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 0.75rem;
}

.ssc-auth-overlay-panel p {
    font-size: 0.92rem;
    line-height: 1.55;
    color: rgba(255, 255, 255, 0.85);
    margin-bottom: 1.5rem;
}

.ssc-auth-overlay-panel button {
    padding: 0.7rem 1.9rem;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.7);
    color: #fff;
    font-size: 0.9rem;
    font-weight: 500;
    transition: background 0.2s ease, color 0.2s ease;
}
.ssc-auth-overlay-panel button:hover {
    background: #fff;
    color: var(--court-navy);
}

/* ==========================================================================
   Mobile — stack instead of slide (the slide effect needs the side-by-side
   width the overlay pattern relies on)
   ========================================================================== */
@media (max-width: 760px) {
    .ssc-auth-container { min-height: 0; }

    .ssc-auth-overlay-container { display: none; }

    .ssc-auth-panel {
        position: relative;
        width: 100%;
        display: none;
        padding: 2.25rem 1.5rem;
        transform: none !important;
        opacity: 1 !important;
    }

    .ssc-auth-panel--signin { display: flex; }
    .ssc-auth-container.is-signup .ssc-auth-panel--signin { display: none; }
    .ssc-auth-container.is-signup .ssc-auth-panel--signup { display: flex; z-index: 2; }

    .ssc-auth-switch { display: block; }
}

/* ==========================================================================
   Continue with Google — "or" divider + white button under Sign In / Sign Up
   (added; nothing above was changed)
   ========================================================================== */
.ssc-auth-or {
    display: flex;
    align-items: center;
    gap: 0.9rem;
    margin: 1.1rem 0 1rem;
    color: rgba(255, 255, 255, 0.6);
    font-size: 0.82rem;
    text-transform: lowercase;
}
.ssc-auth-or::before,
.ssc-auth-or::after {
    content: '';
    flex: 1;
    height: 1px;
    background: rgba(255, 255, 255, 0.22);
}

.ssc-auth-google {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.7rem;
    padding: 0.8rem 1.5rem;
    border-radius: 999px;
    background: #fff;
    border: 1px solid #dadce0;
    color: #3c4043;
    font-size: 0.95rem;
    font-weight: 500;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.12);
    transition: background 0.2s ease, box-shadow 0.2s ease, transform 0.15s ease;
}
.ssc-auth-google:hover {
    background: #f8f9fa;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    transform: translateY(-1px);
}
.ssc-auth-google:focus-visible { outline: 2px solid var(--amber); outline-offset: 2px; }
.ssc-auth-google svg { width: 20px; height: 20px; flex-shrink: 0; display: block; }

/* The extra rows make each form taller, so the desktop card gets more room. */
.ssc-auth-container { min-height: 680px; }
@media (max-width: 760px) {
    .ssc-auth-container { min-height: 0; }
}

/* ==========================================================================
   Forgot password modal (emailed one-time code)
   ========================================================================== */
.ssc-modal {
    position: fixed;
    inset: 0;
    z-index: 200;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1.25rem;
    background: rgba(11, 27, 44, 0.68);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
}
.ssc-modal.is-open { display: flex; }
.ssc-modal [hidden] { display: none !important; }

.ssc-modal__card {
    position: relative;
    width: 100%;
    max-width: 420px;
    max-height: 92vh;
    overflow-y: auto;
    border-radius: 20px;
    padding: 2rem 1.75rem 1.75rem;
    background: rgba(16, 38, 63, 0.86);
    border: 1px solid rgba(255, 255, 255, 0.22);
    box-shadow: 0 30px 70px rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    color: #fff;
}
.ssc-modal__card h3 { font-size: 1.4rem; font-weight: 600; margin-bottom: 0.4rem; }
.ssc-modal__lead { color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; line-height: 1.5; margin-bottom: 1.25rem; }
.ssc-modal__close {
    position: absolute;
    top: 0.8rem;
    right: 0.9rem;
    width: 2rem;
    height: 2rem;
    border-radius: 50%;
    color: #fff;
    font-size: 1.3rem;
    line-height: 1;
    background: rgba(255, 255, 255, 0.1);
    transition: background 0.2s ease;
}
.ssc-modal__close:hover { background: rgba(255, 255, 255, 0.2); }
.ssc-modal__msg { font-size: 0.82rem; margin: 0 0 0.9rem; min-height: 1.1em; }
.ssc-modal__msg.is-error { color: #ffb4a3; }
.ssc-modal__msg.is-ok { color: #9be8c3; }
.ssc-otp { letter-spacing: 0.55em; text-align: center; font-size: 1.35rem !important; font-weight: 600; }
.ssc-link-btn { color: var(--amber); font-size: 0.85rem; font-weight: 500; }
.ssc-link-btn:disabled { color: rgba(255, 255, 255, 0.4); cursor: default; }
.ssc-modal__row { display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; }
.ssc-modal__done { text-align: center; padding: 0.5rem 0 0; }
.ssc-modal__tick {
    width: 3.2rem; height: 3.2rem; margin: 0 auto 1rem; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    background: rgba(31, 174, 116, 0.25); border: 1px solid rgba(31, 174, 116, 0.6); font-size: 1.5rem;
}

</style>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In / Sign Up — Subic Sports Complex</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body>

    <nav class="ssc-nav" id="sscNav">
        <a href="{{ route('landing') }}" class="ssc-nav__brand">
            <span>SSC<span class="ssc-nav__dot">·</span>Subic Sports Complex</span>
            <img src="{{ asset('images/logo/subic_lgu.png') }}" alt="Municipality of Subic logo" class="ssc-nav__logo">
        </a>

        <button class="ssc-nav__toggle" id="navToggle" aria-label="Open menu" aria-expanded="false" aria-controls="navLinks">
            <span></span><span></span><span></span>
        </button>

        <div class="ssc-nav__links" id="navLinks">
            <a href="{{ route('landing') }}" class="ssc-nav__link">Home</a>
            <a href="{{ route('landing') }}#facilities" class="ssc-nav__link">Facilities</a>
            <a href="{{ route('landing') }}#visit" class="ssc-nav__link">Visit</a>
            <a href="{{ route('account.show', ['mode' => 'signup']) }}" class="ssc-nav__cta">Start a Booking</a>
        </div>
    </nav>

    <div class="ssc-auth-page">
        <div class="ssc-auth-bg__photo" style="background-image:url('{{ asset($bgImage ?? '') }}')" aria-hidden="true"></div>
        <div class="ssc-auth-bg" aria-hidden="true"></div>

        <div class="ssc-auth-container {{ $activeMode === 'signup' ? 'is-signup' : '' }}" id="authContainer">

            <!-- Sign in -->
            <div class="ssc-auth-panel ssc-auth-panel--signin">
                <div class="ssc-auth-form">
                    <h2>Welcome back</h2>
                    <p class="ssc-auth-form__hint">Sign in to manage your bookings.</p>

                    <form method="POST" action="{{ route('account.login') }}">
                        @csrf
                        <input type="hidden" name="form_type" value="signin">

                        <div class="ssc-field">
                            <label for="signinEmail">Email</label>
                            <input type="email" id="signinEmail" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="email">
                            @error('email', 'signin')
                                <p class="ssc-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="ssc-field">
                            <label for="signinPassword">Password</label>
                            <input type="password" id="signinPassword" name="password" placeholder="••••••••" required autocomplete="current-password">
                            @error('password', 'signin')
                                <p class="ssc-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="ssc-auth-row">
                            <label style="display:flex; align-items:center; gap:0.4rem; font-size:0.85rem; color:rgba(255,255,255,0.7);">
                                <input type="checkbox" name="remember" style="width:auto;">
                                Remember me
                            </label>
                            <a href="#" id="forgotLink">Forgot password?</a>
                        </div>

                        <button type="submit" class="ssc-auth-submit">Sign In</button>
                        
                    </form>

                    <div class="ssc-auth-or" role="separator"><span>or</span></div>

                    <a href="{{ route('auth.google') }}" class="ssc-auth-google">
                        <svg viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                        </svg>
                        <span>Continue with Google</span>
                    </a>

                    @if(session('auth_error'))
                        <p class="ssc-field-error" style="text-align:center;margin:0.75rem 0 0;">{{ session('auth_error') }}</p>
                    @endif

                    <p class="ssc-auth-switch">
                        New here? <button type="button" data-toggle="signup">Create an account</button>
                    </p>
                </div>
            </div>

            <!-- Sign up -->
            <div class="ssc-auth-panel ssc-auth-panel--signup">
                <div class="ssc-auth-form">
                    <h2>Create your account</h2>
                    <p class="ssc-auth-form__hint">One account to book any facility at SSC.</p>

                    <form method="POST" action="{{ route('account.register') }}">
                        @csrf
                        <input type="hidden" name="form_type" value="signup">

                        <div class="ssc-field-row">
                            <div class="ssc-field">
                                <label for="signupFirstName">First name</label>
                                <input type="text" id="signupFirstName" name="first_name" value="{{ old('first_name') }}" placeholder="Juan" required>
                                @error('first_name', 'signup')
                                    <p class="ssc-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="ssc-field">
                                <label for="signupLastName">Last name</label>
                                <input type="text" id="signupLastName" name="last_name" value="{{ old('last_name') }}" placeholder="Dela Cruz" required>
                                @error('last_name', 'signup')
                                    <p class="ssc-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="ssc-field">
                            <label for="signupEmail">Email</label>
                            <input type="email" id="signupEmail" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="email">
                            @error('email', 'signup')
                                <p class="ssc-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="ssc-field">
                            <label for="signupPhone">Phone number</label>
                            <input type="text" id="signupPhone" name="phone_number" value="{{ old('phone_number') }}" placeholder="09XX XXX XXXX">
                            @error('phone_number', 'signup')
                                <p class="ssc-field-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="ssc-field-row">
                            <div class="ssc-field">
                                <label for="signupPassword">Password</label>
                                <input type="password" id="signupPassword" name="password" placeholder="At least 8 characters" required autocomplete="new-password">
                                @error('password', 'signup')
                                    <p class="ssc-field-error">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="ssc-field">
                                <label for="signupPasswordConfirm">Confirm password</label>
                                <input type="password" id="signupPasswordConfirm" name="password_confirmation" placeholder="Re-enter password" required autocomplete="new-password">
                            </div>
                        </div>

                        <button type="submit" class="ssc-auth-submit">Sign Up</button>
                    </form>

                    <div class="ssc-auth-or" role="separator"><span>or</span></div>

                    <a href="{{ route('auth.google') }}" class="ssc-auth-google">
                        <svg viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                        </svg>
                        <span>Continue with Google</span>
                    </a>

                    @if(session('auth_error'))
                        <p class="ssc-field-error" style="text-align:center;margin:0.75rem 0 0;">{{ session('auth_error') }}</p>
                    @endif

                    <p class="ssc-auth-switch">
                        Already have an account? <button type="button" data-toggle="signin">Sign in</button>
                    </p>
                </div>
            </div>

            <!-- Sliding overlay (desktop only) -->
            <div class="ssc-auth-overlay-container">
                <div class="ssc-auth-overlay">
                    <div class="ssc-auth-overlay-panel ssc-auth-overlay-panel--left">
                        <h3>Already booked with us?</h3>
                        <p>Sign in to check your request status, rebook a favorite facility, or update your details.</p>
                        <button type="button" data-toggle="signin">Sign In</button>
                    </div>
                    <div class="ssc-auth-overlay-panel ssc-auth-overlay-panel--right">
                        <h3>New to SSC?</h3>
                        <p>Create an account to start a booking request for Function 1, Function 2, Function 3, or the Whole Court.</p>
                        <button type="button" data-toggle="signup">Sign Up</button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Forgot password (one-time code by email) -->
    <div class="ssc-modal" id="fpModal" aria-hidden="true">
        <div class="ssc-modal__card" role="dialog" aria-modal="true" aria-labelledby="fpTitle">
            <button type="button" class="ssc-modal__close" id="fpClose" aria-label="Close">&times;</button>

            <div id="fpStep1">
                <h3 id="fpTitle">Forgot your password?</h3>
                <p class="ssc-modal__lead">Enter the email address you registered with. We'll email you a 6-digit code to reset your password.</p>
                <form id="fpForm1" novalidate>
                    <div class="ssc-field">
                        <label for="fpEmail">Email address</label>
                        <input type="email" id="fpEmail" placeholder="you@gmail.com" autocomplete="email" required>
                    </div>
                    <p class="ssc-modal__msg is-error" id="fpMsg1"></p>
                    <button type="submit" class="ssc-auth-submit" id="fpSend">Send code</button>
                </form>
            </div>

            <div id="fpStep2" hidden>
                <h3>Check your email</h3>
                <p class="ssc-modal__lead" id="fpSent">We sent a 6-digit code.</p>
                <form id="fpForm2" novalidate>
                    <div class="ssc-field">
                        <label for="fpCode">6-digit code</label>
                        <input type="text" id="fpCode" class="ssc-otp" inputmode="numeric" pattern="[0-9]*" maxlength="6" placeholder="••••••" autocomplete="one-time-code" required>
                    </div>
                    <div class="ssc-field">
                        <label for="fpPass">New password</label>
                        <input type="password" id="fpPass" placeholder="At least 8 characters" autocomplete="new-password" required>
                    </div>
                    <div class="ssc-field">
                        <label for="fpPass2">Confirm new password</label>
                        <input type="password" id="fpPass2" placeholder="Re-enter password" autocomplete="new-password" required>
                    </div>
                    <p class="ssc-modal__msg is-error" id="fpMsg2"></p>
                    <button type="submit" class="ssc-auth-submit" id="fpReset">Reset password</button>
                    <div class="ssc-modal__row">
                        <button type="button" class="ssc-link-btn" id="fpResend" disabled>Resend code</button>
                        <button type="button" class="ssc-link-btn" id="fpChange">Use a different email</button>
                    </div>
                </form>
            </div>

            <div id="fpStep3" hidden class="ssc-modal__done">
                <div class="ssc-modal__tick">✔</div>
                <h3>Password updated</h3>
                <p class="ssc-modal__lead">You can now sign in with your new password.</p>
                <button type="button" class="ssc-auth-submit" id="fpDone">Back to sign in</button>
            </div>
        </div>
    </div>

</body>
</html>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const navToggle = document.getElementById('navToggle');
        const navLinks  = document.getElementById('navLinks');

        navToggle.addEventListener('click', () => {
            const isOpen = navLinks.classList.toggle('is-open');
            navToggle.classList.toggle('is-open', isOpen);
            navToggle.setAttribute('aria-expanded', String(isOpen));
        });

        const container = document.getElementById('authContainer');

        document.querySelectorAll('[data-toggle]').forEach((btn) => {
            btn.addEventListener('click', () => {
                container.classList.toggle('is-signup', btn.dataset.toggle === 'signup');
            });
        });
    });
</script>

<script>
    (function () {
        const CSRF = @json(csrf_token());
        const URLS = { send: @json(route('password.otp.send')), reset: @json(route('password.otp.reset')) };
        const $ = (id) => document.getElementById(id);

        const modal = $('fpModal');
        const steps = { 1: $('fpStep1'), 2: $('fpStep2'), 3: $('fpStep3') };
        let email = '';
        let cooldownTimer = null;

        function show(n) { Object.keys(steps).forEach((k) => { steps[k].hidden = Number(k) !== n; }); }

        function setMsg(el, text, ok) {
            el.textContent = text || '';
            el.classList.toggle('is-ok', !!ok);
            el.classList.toggle('is-error', !ok);
        }

        async function post(url, body) {
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify(body),
                });
                const data = await res.json().catch(() => ({}));
                if (res.status === 429) return { ok: false, message: 'Too many attempts. Please wait a minute and try again.' };
                if (!res.ok) {
                    const first = data.errors ? Object.values(data.errors)[0][0] : null;
                    return { ok: false, message: first || data.message || 'Something went wrong. Please try again.' };
                }
                return { ok: true, data };
            } catch (e) {
                return { ok: false, message: 'Couldn\'t reach the server. Check your connection and try again.' };
            }
        }

        function startCooldown(seconds) {
            const btn = $('fpResend');
            clearInterval(cooldownTimer);
            let left = seconds;
            btn.disabled = true;
            const tick = () => {
                if (left <= 0) { clearInterval(cooldownTimer); btn.disabled = false; btn.textContent = 'Resend code'; return; }
                btn.textContent = 'Resend code (' + left + 's)';
                left--;
            };
            tick();
            cooldownTimer = setInterval(tick, 1000);
        }

        function openModal(e) {
            if (e) e.preventDefault();
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            show(1);
            setMsg($('fpMsg1'), '');
            const typed = $('signinEmail') ? $('signinEmail').value : '';
            if (typed) $('fpEmail').value = typed;
            setTimeout(() => $('fpEmail').focus(), 60);
        }

        function closeModal() {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            clearInterval(cooldownTimer);
        }

        async function sendCode() {
            const value = $('fpEmail').value.trim();
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) { setMsg($('fpMsg1'), 'Enter a valid email address.'); return false; }

            $('fpSend').disabled = true;
            $('fpSend').textContent = 'Sending…';
            const r = await post(URLS.send, { email: value });
            $('fpSend').disabled = false;
            $('fpSend').textContent = 'Send code';

            if (!r.ok) { setMsg($('fpMsg1'), r.message); return false; }

            email = value;
            $('fpSent').textContent = r.data.message;
            show(2);
            setMsg($('fpMsg2'), '');
            $('fpCode').value = '';
            startCooldown(r.data.cooldown || 60);
            setTimeout(() => $('fpCode').focus(), 60);
            return true;
        }

        $('forgotLink').addEventListener('click', openModal);
        $('fpClose').addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal(); });

        $('fpForm1').addEventListener('submit', (e) => { e.preventDefault(); sendCode(); });

        $('fpCode').addEventListener('input', () => { $('fpCode').value = $('fpCode').value.replace(/\D/g, '').slice(0, 6); });

        $('fpResend').addEventListener('click', async () => {
            $('fpEmail').value = email;
            const ok = await sendCode();
            if (ok) setMsg($('fpMsg2'), 'A new code was sent.', true);
        });

        $('fpChange').addEventListener('click', () => { clearInterval(cooldownTimer); show(1); $('fpEmail').focus(); });

        $('fpForm2').addEventListener('submit', async (e) => {
            e.preventDefault();
            const code = $('fpCode').value, p1 = $('fpPass').value, p2 = $('fpPass2').value;
            if (code.length !== 6) { setMsg($('fpMsg2'), 'Enter the 6-digit code from the email.'); return; }
            if (p1.length < 8) { setMsg($('fpMsg2'), 'Your new password needs at least 8 characters.'); return; }
            if (p1 !== p2) { setMsg($('fpMsg2'), 'The two passwords don\'t match.'); return; }

            $('fpReset').disabled = true;
            $('fpReset').textContent = 'Saving…';
            const r = await post(URLS.reset, { email: email, code: code, password: p1, password_confirmation: p2 });
            $('fpReset').disabled = false;
            $('fpReset').textContent = 'Reset password';

            if (!r.ok) { setMsg($('fpMsg2'), r.message); return; }
            clearInterval(cooldownTimer);
            show(3);
        });

        $('fpDone').addEventListener('click', () => {
            closeModal();
            const container = $('authContainer');
            if (container) container.classList.remove('is-signup');
            if ($('signinEmail')) { $('signinEmail').value = email; }
            if ($('signinPassword')) { $('signinPassword').value = ''; $('signinPassword').focus(); }
        });
    })();
</script>