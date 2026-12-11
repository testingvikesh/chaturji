<x-auth-direct-layout title="Join">
    <style>
        .join-page { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 16px; background: linear-gradient(180deg, #eef3fb 0%, #f8fafc 100%); }
        .join-card { width: 100%; max-width: 460px; background: #fff; border-radius: 28px; padding: 28px 22px 24px; box-shadow: 0 20px 50px rgba(26, 54, 124, 0.12); }
        .join-brand { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; }
        .join-brand img { width: 56px; height: 56px; object-fit: contain; }
        .join-pay { display: inline-flex; align-items: center; gap: 8px; background: #fff8e6; color: #8a6a12; border-radius: 999px; padding: 6px 12px; font-size: 13px; font-weight: 700; margin-bottom: 10px; }
        .join-note { font-size: 13px; line-height: 1.5; color: #64748b; margin: 8px 0 18px; }
        .join-error { background: #fef2f2; color: #991b1b; border-radius: 12px; padding: 10px 12px; font-size: 13px; margin-bottom: 14px; }
    </style>

    <div class="join-page">
        <div class="join-card">
            <div class="join-brand">
                <img src="{{ asset('images/brand/logo.png') }}" alt="{{ config('app.name', 'Gses Chaturji') }}">
                <div>
                    <p class="font-bold text-lg leading-tight" style="color:#1a367c;">{{ config('app.name', 'Gses Chaturji') }}</p>
                    <p class="text-xs text-slate-500">Gujarat School of Excellence System</p>
                </div>
            </div>

            <p class="join-pay">Pay ₹{{ number_format((float) $amount, 0) }} · CCAvenue ICICI</p>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Get your student login</h1>
            <p class="join-note">Fill this form and pay. After a successful payment, the username, password, and login link are sent to your email. The login opens the standard you select.</p>

            @if ($errors->any())
                <div class="join-error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="/join" class="space-y-4" id="join-form">
                @csrf
                <div>
                    <label for="name" class="auth-label">Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" class="auth-input" placeholder="Student name" autocomplete="name">
                </div>
                <div>
                    <label for="email" class="auth-label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" class="auth-input" placeholder="Email for the login mail" autocomplete="email">
                </div>
                <div>
                    <label for="mobile" class="auth-label">Mobile</label>
                    <input id="mobile" name="mobile" type="tel" value="{{ old('mobile') }}" required inputmode="numeric" maxlength="14" class="auth-input" placeholder="10-digit mobile number" autocomplete="tel">
                </div>
                <div>
                    <label class="auth-label">Medium</label>
                    <div class="auth-medium-grid">
                        <label class="auth-medium-option">
                            <input type="radio" name="medium" value="english" @checked(old('medium', 'english') === 'english') required>
                            <span>English</span>
                        </label>
                        <label class="auth-medium-option">
                            <input type="radio" name="medium" value="gujarati" @checked(old('medium') === 'gujarati') required>
                            <span>Gujarati</span>
                        </label>
                    </div>
                </div>
                <div>
                    <label for="standard" class="auth-label">Standard</label>
                    <select id="standard" name="standard" required class="auth-select">
                        <option value="">Select standard</option>
                        @foreach ($standards as $standard)
                            <option value="{{ $standard['slug'] }}" data-medium="{{ $standard['medium'] }}" @selected(old('standard') === $standard['slug'])>{{ $standard['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="city" class="auth-label">City</label>
                    <input id="city" name="city" type="text" value="{{ old('city') }}" required maxlength="80" class="auth-input" placeholder="City" autocomplete="address-level2">
                </div>
                <button type="submit" class="auth-submit login-direct-submit" @disabled(! $gatewayReady)>
                    Pay ₹{{ number_format((float) $amount, 0) }}
                </button>
                @unless ($gatewayReady)
                    <p class="text-xs text-center text-slate-500">The payment button opens after the CCAvenue keys are saved.</p>
                @endunless
            </form>

            <p class="text-center text-sm text-slate-500 mt-5">
                Already have a login?
                <a href="{{ route('login') }}" class="auth-link">Sign in</a>
            </p>
        </div>
    </div>

    <script>
        (function () {
            var select = document.getElementById('standard');
            function filterStandards() {
                var mediumInput = document.querySelector('input[name="medium"]:checked');
                var medium = mediumInput ? mediumInput.value : 'english';
                var keep = false;
                Array.prototype.forEach.call(select.options, function (option, index) {
                    if (index === 0) return;
                    var show = option.getAttribute('data-medium') === medium;
                    option.hidden = !show;
                    option.disabled = !show;
                    if (show && option.value === select.value) keep = true;
                });
                if (!keep) select.value = '';
            }
            Array.prototype.forEach.call(document.querySelectorAll('input[name="medium"]'), function (radio) {
                radio.addEventListener('change', filterStandards);
            });
            filterStandards();
        })();
    </script>
</x-auth-direct-layout>
