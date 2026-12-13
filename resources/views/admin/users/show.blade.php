<x-admin-layout :title="$u->name ?: $u->email" active="/admin/users">
    <p><a href="{{ url('/admin/users') }}" class="adm-link-dark">← All users</a></p>

    <div class="adm-grid-2">
        <div class="adm-card">
            <h2>Profile
                @if ($u->isSuspended()) <span class="adm-badge danger">Suspended</span> @endif
                @if ($u->isAllowListed()) <span class="adm-badge">Super Admin</span> @elseif ($u->role) <span class="adm-badge">{{ $u->role->name }}</span> @endif
            </h2>
            <table class="adm-table"><tbody>
                <tr><td>Name</td><td>{{ $u->name }}</td></tr>
                <tr><td>Email</td><td>{{ $u->email }}</td></tr>
                <tr><td>Country</td><td>{{ $u->country ?: '—' }}</td></tr>
                <tr><td>Language</td><td>{{ $u->preferred_language }}</td></tr>
                <tr><td>Joined</td><td>{{ $u->created_at?->format('j M Y, g:i A') }}</td></tr>
                <tr><td>Sessions</td><td>{{ $sessionCount }}</td></tr>
                <tr><td>Payments</td><td>{{ $paymentCount }}</td></tr>
                @if ($u->isSuspended())<tr><td>Suspended since</td><td>{{ $u->suspended_at->format('j M Y, g:i A') }}</td></tr>@endif
            </tbody></table>
        </div>

        <div class="adm-card">
            <h2>Consents</h2>
            @forelse ($consents as $c)
                <p class="mb-1" style="font-size:14px;"><span class="adm-badge muted">{{ $c->consent_type }}</span> {{ $c->accepted_at?->format('j M Y') }}</p>
            @empty
                <p class="mb-0">No consents recorded.</p>
            @endforelse
        </div>
    </div>

    @if ($canManage)
        <div class="adm-card">
            <h2>Edit profile</h2>
            <form method="POST" action="{{ url("/admin/users/{$u->id}") }}">
                @csrf @method('PATCH')
                <div class="adm-field"><label for="name">Name</label><input id="name" type="text" name="name" value="{{ old('name', $u->name) }}" maxlength="120" required></div>
                <div class="adm-field"><label for="country">Country</label><input id="country" type="text" name="country" value="{{ old('country', $u->country) }}" maxlength="80"></div>
                <div class="adm-field"><label for="preferred_language">Language</label><input id="preferred_language" type="text" name="preferred_language" value="{{ old('preferred_language', $u->preferred_language) }}" maxlength="50" required></div>
                <button type="submit" class="adm-btn">Save changes</button>
            </form>
        </div>

        <div class="adm-card">
            <h2>Account access</h2>
            @if ($u->isSuspended())
                <p>This account is suspended. The person cannot sign in.</p>
                <form method="POST" action="{{ url("/admin/users/{$u->id}/restore") }}">@csrf<button type="submit" class="adm-btn">Restore account</button></form>
            @else
                <p>Suspending signs the person out everywhere and blocks sign-in until you restore the account. Their data is kept.</p>
                <form method="POST" action="{{ url("/admin/users/{$u->id}/suspend") }}" onsubmit="return confirm('Suspend this account?')">@csrf<button type="submit" class="adm-btn outline">Suspend account</button></form>
            @endif
            <hr style="border-color: var(--divider-color); margin: 22px 0;">
            <h3 style="font-size:15px; margin-bottom:6px;">Delete account</h3>
            <p style="font-size:14px;">Permanently deletes this person and their sessions, messages and check-ins. Accounts with paid or refunded payments cannot be deleted. Suspend them instead.</p>
            <form method="POST" action="{{ url("/admin/users/{$u->id}") }}" class="adm-toolbar" onsubmit="return confirm('Delete this account permanently? This cannot be undone.')">
                @csrf @method('DELETE')
                <input type="email" name="confirm_email" placeholder="Type {{ $u->email }} to confirm" required style="min-width:300px;" aria-label="Confirm email">
                <button type="submit" class="adm-btn danger">Delete account</button>
            </form>
        </div>
    @endif

    @if (auth()->user()->hasPermission('sessions.view'))
        <div class="adm-card">
            <h2>Recent sessions</h2>
            <div class="adm-table-wrap"><table class="adm-table">
                <thead><tr><th>Plan</th><th>Status</th><th>Price</th><th>Created</th></tr></thead>
                <tbody>
                @forelse ($sessions as $s)
                    <tr><td>{{ \App\Support\Plans::name($s->session_type) }}</td><td><span class="adm-badge {{ $s->status === 'flagged' ? 'danger' : '' }}">{{ $s->status }}</span></td><td>{{ \App\Support\Plans::formatRupees($s->price) }}</td><td>{{ $s->created_at?->format('j M Y, g:i A') }}</td></tr>
                @empty
                    <tr><td colspan="4" class="adm-empty">No sessions.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    @endif

    @if (auth()->user()->hasPermission('payments.view'))
        <div class="adm-card">
            <h2>Recent payments</h2>
            <div class="adm-table-wrap"><table class="adm-table">
                <thead><tr><th>Amount</th><th>Status</th><th>Order</th><th>Date</th></tr></thead>
                <tbody>
                @forelse ($payments as $p)
                    <tr><td><a href="{{ url("/admin/payments/{$p->id}") }}"><strong>{{ \App\Support\Plans::formatRupees($p->amount) }}</strong></a></td><td><span class="adm-badge">{{ $p->status }}</span></td><td>{{ $p->razorpay_order_id }}</td><td>{{ $p->created_at?->format('j M Y, g:i A') }}</td></tr>
                @empty
                    <tr><td colspan="4" class="adm-empty">No payments.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    @endif
</x-admin-layout>
