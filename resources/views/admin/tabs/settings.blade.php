@php
    use Illuminate\Support\Carbon;

    $team = $db->table('users')
        ->where('role', 2)
        ->orderBy('name')
        ->orderBy('id')
        ->get(['id', 'name', 'email', 'admin_role']);

    $lastActive = [];
    $sessionsAvailable = true;
    try {
        $lastActive = $db->table('sessions')
            ->whereIn('user_id', $team->pluck('id')->all())
            ->groupBy('user_id')
            ->selectRaw('user_id, MAX(last_activity) as last_activity')
            ->pluck('last_activity', 'user_id')
            ->all();
    } catch (\Throwable) {
        $sessionsAvailable = false;
    }

    $roles = ['super_admin', 'moderator', 'support'];
    $roleLabel = fn (?string $role) => $role ? ucfirst(str_replace('_', ' ', $role)) : 'Admin';

    $settingKeys = [
        'default_currency' => ['label' => 'Default currency', 'type' => 'text', 'attrs' => 'maxlength=3'],
        'min_payout_amount' => ['label' => 'Minimum payout amount', 'type' => 'number', 'attrs' => 'min=0 step=0.01'],
        'max_guests_per_booking' => ['label' => 'Max guests per booking', 'type' => 'number', 'attrs' => 'min=1 step=1'],
        'support_email' => ['label' => 'Support email', 'type' => 'email', 'attrs' => ''],
    ];
    $stored = $db->table('settings')->whereIn('key', array_keys($settingKeys))->pluck('value', 'key');

    $label = 'text-[10px] font-medium uppercase tracking-[0.1em] text-ink/65';
    $input = 'mt-2 w-full border border-ink-border-strong bg-cream-canvas px-3 py-2.5 text-[13px] focus:border-ink focus:outline-none';
@endphp

<x-guide.page-heading eyebrow="Team access" heading="Settings & Roles" />

<div class="mt-6 overflow-x-auto border border-ink-border bg-cream-1">
    <table class="w-full min-w-[720px] lg:min-w-0 text-left text-sm">
        <thead class="border-b border-ink-border bg-cream-2 text-[10px] uppercase tracking-[0.1em] text-ink/70">
            <tr>
                <th scope="col" class="px-4 py-3.5 font-medium">Team member</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Role</th>
                <th scope="col" class="px-4 py-3.5 font-medium">Last active</th>
                <th scope="col" class="px-4 py-3.5 text-right font-medium">Assign role</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($team as $member)
                <tr class="border-b border-ink-border last:border-b-0">
                    <td class="px-4 py-3.5 align-middle">
                        <p class="text-[13px]">{{ $member->name }}</p>
                        <p class="text-[11px] text-ink/55">{{ $member->email }}</p>
                    </td>
                    <td class="px-4 py-3.5 align-middle"><x-guide.status-badge status="admin">{{ $roleLabel($member->admin_role) }}</x-guide.status-badge></td>
                    <td class="whitespace-nowrap px-4 py-3.5 align-middle text-[13px]">
                        @if (! $sessionsAvailable)
                            <span class="text-ink/40">—</span>
                        @elseif (isset($lastActive[$member->id]))
                            {{ Carbon::createFromTimestamp((int) $lastActive[$member->id])->diffForHumans() }}
                        @else
                            <span class="text-ink/55">Never signed in</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-right align-middle">
                        @if (! $isSuper)
                            <span class="text-ink/40" aria-label="Not permitted">—</span>
                        @elseif ((int) $member->id === (int) $user->id)
                            <span class="text-[12px] text-ink/55">You</span>
                        @else
                            <form method="POST" action="{{ route('admin.roles.update', $member->id) }}" class="flex items-center justify-end gap-2">
                                @csrf
                                <label for="role-{{ $member->id }}" class="sr-only">Role for {{ $member->name }}</label>
                                <select id="role-{{ $member->id }}" name="admin_role" class="border border-ink-border-strong bg-cream-canvas px-3 py-2 text-[13px] focus:border-ink focus:outline-none">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role }}" @selected($member->admin_role === $role)>{{ $roleLabel($role) }}</option>
                                    @endforeach
                                </select>
                                <x-ui.button type="submit" size="sm" variant="outline">Save</x-ui.button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-4 py-12 text-center text-sm text-ink/60">No team members yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<x-ui.card :padded="false" class="mt-8 max-w-[640px] p-6">
    <h2 class="text-base font-normal">Platform settings</h2>

    @if ($isSuper)
        <form method="POST" action="{{ route('admin.settings.save') }}" class="mt-4 space-y-4">
            @csrf
            @foreach ($settingKeys as $key => $meta)
                <div>
                    <label for="setting-{{ $key }}" class="{{ $label }}">{{ $meta['label'] }}</label>
                    <input id="setting-{{ $key }}" type="{{ $meta['type'] }}" name="{{ $key }}" value="{{ old($key, $stored[$key] ?? '') }}" required {{ $meta['attrs'] }} class="{{ $input }}">
                    @error($key)
                        <p class="mt-1.5 text-[12px] font-medium text-ink">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
            <x-ui.button type="submit">Save settings</x-ui.button>
        </form>
    @else
        <dl class="mt-4 space-y-4">
            @foreach ($settingKeys as $key => $meta)
                <div>
                    <dt class="{{ $label }}">{{ $meta['label'] }}</dt>
                    <dd class="mt-1 text-[13px] tabular-nums">{{ filled($stored[$key] ?? null) ? $stored[$key] : '—' }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-4 text-[11px] text-ink/60">Only super admins can change platform settings.</p>
    @endif
</x-ui.card>
