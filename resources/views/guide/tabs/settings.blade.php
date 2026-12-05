@php
    $languages = $db->table('languages')->orderBy('name')->get();

    $ibanMasked = null;
    if (! empty($guide->payout_iban)) {
        try {
            $iban = \Illuminate\Support\Facades\Crypt::decryptString($guide->payout_iban);
            $ibanMasked = substr($iban, 0, 4).' '.substr($iban, 4, 4).' •••• •••• '.substr($iban, -4);
        } catch (\Throwable) {
            $ibanMasked = null;
        }
    }

    // Unticked checkboxes are not submitted, so after a failed save rely on what was posted.
    $posted = old('_token') !== null;
    $bookingAlerts = $posted ? (bool) old('booking_alerts') : (bool) ($guide->notify_booking_requests ?? true);
    $meetupReminders = $posted ? (bool) old('meetup_reminders') : (bool) ($guide->notify_meetup_reminders ?? true);
    $preferredLanguage = old('preferred_language', $user->preferred_language);
@endphp

<x-guide.page-heading eyebrow="Preferences" heading="Settings" />

<x-ui.card :padded="false" class="mt-6 max-w-[540px] p-6">
    <form method="POST" action="{{ route('guide.settings.save') }}">
        @csrf

        <h2 class="text-base font-normal">Notifications</h2>

        <div class="mt-4 space-y-3">
            <label class="flex cursor-pointer items-center justify-between gap-4 border border-ink-border bg-cream-canvas/60 px-4 py-3.5">
                <span>
                    <span class="block text-[13px]">Booking request alerts</span>
                    <span class="block text-[11px] text-ink/65">Receive instant SMS &amp; email when a traveler requests an in-person tour.</span>
                </span>
                <input type="checkbox" name="booking_alerts" value="1" @checked($bookingAlerts) class="h-4 w-4 shrink-0 accent-ink">
            </label>

            <label class="flex cursor-pointer items-center justify-between gap-4 border border-ink-border bg-cream-canvas/60 px-4 py-3.5">
                <span>
                    <span class="block text-[13px]">24-hour meetup reminders</span>
                    <span class="block text-[11px] text-ink/65">Send automatic meeting-point confirmation to guests one day before.</span>
                </span>
                <input type="checkbox" name="meetup_reminders" value="1" @checked($meetupReminders) class="h-4 w-4 shrink-0 accent-ink">
            </label>
        </div>

        <div class="mt-6 border-t border-ink-border pt-5">
            <h2 class="text-base font-normal">Account</h2>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="settings-email" class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Email</label>
                    <input id="settings-email" type="email" value="{{ $user->email }}" readonly class="mt-2 w-full border border-ink-border bg-cream-2 px-3 py-2.5 text-[13px] text-ink/70">
                </div>
                <div>
                    <label for="settings-phone" class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Phone</label>
                    <input id="settings-phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" autocomplete="tel" placeholder="+36 …" class="mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none">
                </div>
                <div>
                    <label for="settings-language" class="text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Preferred language</label>
                    <select id="settings-language" name="preferred_language" class="mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none">
                        <option value="">Not set</option>
                        @foreach ($languages as $language)
                            <option value="{{ $language->code }}" @selected($preferredLanguage === $language->code)>{{ $language->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="mt-6 border-t border-ink-border pt-5">
            <h2 class="text-base font-normal">Payout bank account</h2>
            <label for="settings-iban" class="mt-4 block text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">SEPA IBAN</label>
            <input id="settings-iban" type="text" name="iban" autocomplete="off" maxlength="42" placeholder="{{ $ibanMasked ?? 'Add the IBAN payouts should go to' }}" class="mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] tracking-wide placeholder:text-ink/60 focus:border-ink focus:outline-none">
            <p class="mt-1.5 text-[11px] text-ink/60">{{ $ibanMasked ? 'Leave empty to keep the saved account, or type a new IBAN to replace it.' : 'Stored encrypted. Only the first and last characters are shown afterwards.' }}</p>

            <label for="settings-current-password" class="mt-4 block text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65">Current password</label>
            <input id="settings-current-password" type="password" name="current_password" autocomplete="current-password" class="mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none">
            <p class="mt-1.5 text-[11px] text-ink/60">Only needed when you change the bank account. Withdrawals pause for 48 hours after a change, and we email you about it.</p>
        </div>

        <x-ui.button type="submit" class="mt-6">Save settings</x-ui.button>
    </form>
</x-ui.card>
