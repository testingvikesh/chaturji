@php
    $siteName = config('app.name', 'Gses Chaturji');
    $roleLabel = $role === 'teacher' ? 'Teacher' : ucfirst($role);
@endphp

<x-auth-direct-layout :title="$roleLabel . ' Login'">
    <div class="login-direct">
        <section class="login-direct-form-wrap">
            <div class="login-direct-form-card">
                <div class="login-mobile-brand">
                    <img src="{{ asset('images/brand/logo.png') }}" alt="{{ $siteName }}" class="h-14 w-14 object-contain">
                    <div>
                        <p class="font-bold text-brand-green text-lg leading-tight">{{ $siteName }}</p>
                        <p class="text-xs text-slate-500">{{ $roleLabel }} Login</p>
                    </div>
                </div>

                <span class="section-badge">{{ $roleLabel }} Login</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Welcome Back</h1>
                <p class="text-sm text-slate-500 mt-2 mb-6">
                    @if ($role === 'teacher')
                        Sign in with your password or today's 4-digit OTP
                    @else
                        Sign in to your {{ $role }} account
                    @endif
                </p>

                <x-auth-session-status class="mb-4 rounded-xl bg-brand-green-50 border border-brand-green-100 px-4 py-3 text-sm text-brand-green-dark" :status="session('status')" />

                <form method="POST" action="{{ route($role . '.login') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="login" class="auth-label">Mobile No. or Email</label>
                        <input id="login" type="text" name="login" value="{{ old('login') }}" required autofocus autocomplete="username" class="auth-input" placeholder="Mobile number or email address">
                        <x-input-error :messages="$errors->get('login')" class="mt-2" />
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <label for="password" class="auth-label">{{ $role === 'teacher' ? 'Password or 4-digit OTP' : 'Password' }}</label>
                            <a href="{{ route('password.request', ['role' => $role]) }}" class="text-xs font-semibold text-brand-green hover:underline">Forgot password?</a>
                        </div>
                        <x-password-input id="password" name="password" required autocomplete="current-password" class="auth-input" placeholder="{{ $role === 'teacher' ? 'Password or today\'s 4-digit OTP' : 'Enter your password' }}" />
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                        <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-brand-green focus:ring-brand-gold" name="remember">
                        <span class="text-sm text-slate-600">Remember me</span>
                    </label>

                    <button type="submit" class="auth-submit login-direct-submit">Sign In</button>
                </form>

                <div class="auth-divider"><span>or</span></div>

                <p class="text-center text-sm text-slate-500">
                    Don't have an account?
                    <a href="{{ route($role . '.register') }}" class="auth-link">Register here</a>
                </p>
                <p class="text-center text-sm text-slate-400 mt-3">
                    <a href="{{ route('login') }}" class="hover:text-brand-green transition">&larr; Back to login</a>
                </p>
            </div>
        </section>
    </div>
</x-auth-direct-layout>
