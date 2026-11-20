{{--
    Prefills Step 1 of the reservation wizard from the client's saved profile (Account Settings).
    Only EMPTY fields are filled, so values coming back from a failed submit (old input) or typed by the client are never overwritten.
    Included from layouts/client.blade.php on the client.reservations.create route only.
--}}
@php
    $profileUser = auth()->user();
    $prefill = [
        'full_name'      => trim(($profileUser->first_name ?? '') . ' ' . ($profileUser->last_name ?? '')),
        'contact_number' => $profileUser->phone_number ?? null,
        'barangay'       => $profileUser->barangay ?? null,
    ];
@endphp
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const DATA = @json($prefill);
        const SETTINGS_URL = @json(route('client.settings.edit'));
        const filled = [];

        function setIfEmpty(name, value) {
            if (!value) return;
            const el = document.querySelector('[name="' + name + '"]');
            if (!el || String(el.value || '').trim() !== '') return;

            if (el.tagName === 'SELECT') {
                const wanted = String(value).trim().toLowerCase();
                const opt = Array.from(el.options).find(o => o.value.trim().toLowerCase() === wanted || o.text.trim().toLowerCase() === wanted);
                if (!opt) return;
                el.value = opt.value;
            } else {
                el.value = value;
            }

            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
            filled.push(el);
        }

        Object.keys(DATA).forEach(key => setIfEmpty(key, DATA[key]));

        if (filled.length) {
            filled[0].insertAdjacentHTML('afterend',
                '<div style="font-size:11.5px;font-weight:600;margin-top:5px;opacity:.75;">Prefilled from your <a href="' + SETTINGS_URL + '" style="text-decoration:underline;">account settings</a> — you can still edit it here.</div>');
        }
    });
</script>