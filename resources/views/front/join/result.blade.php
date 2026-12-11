<x-auth-direct-layout title="Payment">
    <style>
        .join-page { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 16px; background: linear-gradient(180deg, #eef3fb 0%, #f8fafc 100%); }
        .join-card { width: 100%; max-width: 460px; background: #fff; border-radius: 28px; padding: 28px 22px; box-shadow: 0 20px 50px rgba(26, 54, 124, 0.12); }
        .join-ok { background: #f0fdf4; color: #166534; border-radius: 14px; padding: 12px 14px; font-size: 14px; line-height: 1.5; margin: 12px 0 16px; }
        .join-bad { background: #fef2f2; color: #991b1b; border-radius: 14px; padding: 12px 14px; font-size: 14px; line-height: 1.5; margin: 12px 0 16px; }
        .join-row { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-top: 1px solid #e2e8f0; font-size: 14px; }
        .join-row span { color: #64748b; }
        .join-row strong { color: #0f172a; text-align: right; word-break: break-all; }
        .join-link { display: block; text-align: center; margin-top: 18px; background: #1a367c; color: #fff; text-decoration: none; border-radius: 14px; padding: 12px 16px; font-weight: 800; }
    </style>

    <div class="join-page">
        <div class="join-card">
            @if ($enrollment && $enrollment->status === 'success')
                <p class="text-sm font-bold" style="color:#d4af37;">Payment received</p>
                <h1 class="text-2xl font-extrabold text-slate-900 mt-1">Your login is ready</h1>
                <p class="join-ok">
                    @if ($enrollment->mail_sent_at)
                        Username, password, and the login link were sent to {{ $enrollment->email }}.
                    @else
                        The login mail could not be sent. Keep the details below. They open {{ $enrollment->standardName() }} in {{ ucfirst($enrollment->medium) }} medium.
                    @endif
                </p>
                <div class="join-row"><span>Username</span><strong>{{ $enrollment->mobile }}</strong></div>
                <div class="join-row"><span>Password</span><strong>{{ $enrollment->login_password }}</strong></div>
                <div class="join-row"><span>Standard</span><strong>{{ $enrollment->standardName() }}</strong></div>
                <div class="join-row"><span>Medium</span><strong>{{ ucfirst($enrollment->medium) }}</strong></div>
                <div class="join-row"><span>Login link</span><strong>{{ $loginUrl }}</strong></div>
                <a class="join-link" href="{{ $loginUrl }}">Open login</a>
            @else
                <h1 class="text-2xl font-extrabold text-slate-900">Payment not completed</h1>
                <p class="join-bad">
                    {{ $enrollment?->gateway_message ?? 'The payment was not confirmed, so no login was created. You can fill the form and try again.' }}
                </p>
                <a class="join-link" href="/join">Back to the form</a>
            @endif
        </div>
    </div>
</x-auth-direct-layout>
