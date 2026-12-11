<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Mail\StudentLoginCredentialsMail;
use App\Models\Material;
use App\Models\PaidEnrollment;
use App\Models\Standard;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Ccavenue;
use App\Support\JoinQr;
use App\Support\MailConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class JoinController extends Controller
{
    public function create(): View
    {
        return view('front.join.form', [
            'standards' => $this->standards(),
            'amount' => Ccavenue::amount(),
            'gatewayReady' => Ccavenue::configured(),
        ]);
    }

    public function qr(): Response
    {
        $svg = JoinQr::svg(JoinQr::joinUrl());

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function store(Request $request): View|RedirectResponse
    {
        $request->merge([
            'mobile' => $this->mobile($request->input('mobile')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'name' => trim((string) $request->input('name')),
            'city' => trim((string) $request->input('city')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'medium' => ['required', 'in:english,gujarati'],
            'standard' => ['required', 'string', 'max:40'],
            'city' => ['required', 'string', 'max:80'],
        ], [
            'mobile.regex' => 'Enter a 10-digit mobile number.',
        ]);

        $standard = Standard::query()
            ->where('slug', $validated['standard'])
            ->where('is_active', true)
            ->first();
        $standardMedium = Material::normalizeMedium($standard?->medium);

        if (! $standard || $standardMedium !== $validated['medium']) {
            return back()->withInput()->withErrors([
                'standard' => 'Select a standard for the chosen medium.',
            ]);
        }

        $mobileOwner = User::query()->where('mobile', $validated['mobile'])->first();
        $emailOwner = User::query()->where('email', $validated['email'])->first();

        if ($mobileOwner && $mobileOwner->role !== 'student') {
            return back()->withInput()->withErrors([
                'mobile' => 'This mobile number is already used.',
            ]);
        }

        if ($emailOwner && $emailOwner->role !== 'student') {
            return back()->withInput()->withErrors([
                'email' => 'This email is already used.',
            ]);
        }

        if ($mobileOwner && $emailOwner && $mobileOwner->id !== $emailOwner->id) {
            return back()->withInput()->withErrors([
                'email' => 'This email belongs to another account.',
            ]);
        }

        if (! Ccavenue::configured()) {
            return back()->withInput()->withErrors([
                'payment' => 'Payment is not set up yet. Add the CCAvenue merchant id, access code, and working key.',
            ]);
        }

        $enrollment = PaidEnrollment::query()->create([
            'order_id' => $this->orderId(),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'mobile' => $validated['mobile'],
            'medium' => $validated['medium'],
            'standard' => $standard->slug,
            'city' => $validated['city'],
            'amount' => Ccavenue::amount(),
            'status' => 'pending',
            'login_password' => $this->password(),
        ]);

        $returnUrl = $this->publicUrl('/join/ccavenue/response');
        $encRequest = Ccavenue::encryptFields([
            'merchant_id' => Ccavenue::merchantId(),
            'order_id' => $enrollment->order_id,
            'currency' => 'INR',
            'amount' => Ccavenue::amount(),
            'redirect_url' => $returnUrl,
            'cancel_url' => $returnUrl,
            'language' => 'EN',
            'billing_name' => $enrollment->name,
            'billing_address' => $enrollment->city,
            'billing_city' => $enrollment->city,
            'billing_state' => 'Gujarat',
            'billing_zip' => '360001',
            'billing_country' => 'India',
            'billing_tel' => $enrollment->mobile,
            'billing_email' => $enrollment->email,
            'delivery_name' => $enrollment->name,
            'delivery_address' => $enrollment->city,
            'delivery_city' => $enrollment->city,
            'delivery_state' => 'Gujarat',
            'delivery_zip' => '360001',
            'delivery_country' => 'India',
            'delivery_tel' => $enrollment->mobile,
            'merchant_param1' => $enrollment->order_id,
            'merchant_param2' => $enrollment->medium,
            'merchant_param3' => $enrollment->standard,
        ]);

        if ($encRequest === '') {
            $enrollment->update([
                'status' => 'failed',
                'gateway_message' => 'Could not start the payment.',
            ]);

            return back()->withInput()->withErrors([
                'payment' => 'Could not start the payment. Check the CCAvenue working key.',
            ]);
        }

        return view('front.join.redirect', [
            'gatewayUrl' => Ccavenue::gatewayUrl(),
            'encRequest' => $encRequest,
            'accessCode' => Ccavenue::accessCode(),
            'amount' => Ccavenue::amount(),
        ]);
    }

    public function response(Request $request): View|RedirectResponse
    {
        $encrypted = (string) $request->input('encResp', '');
        if ($encrypted === '' || ! Ccavenue::configured()) {
            return view('front.join.result', [
                'enrollment' => null,
                'loginUrl' => $this->publicUrl('/login'),
            ]);
        }

        $data = Ccavenue::decryptResponse($encrypted);
        $enrollment = PaidEnrollment::query()
            ->where('order_id', (string) ($data['order_id'] ?? ''))
            ->first();

        if (! $enrollment) {
            return view('front.join.result', [
                'enrollment' => null,
                'loginUrl' => $this->publicUrl('/login'),
            ]);
        }

        $status = strtolower(trim((string) ($data['order_status'] ?? '')));
        if ($status === 'success') {
            $this->fulfill($enrollment, $data);
        } elseif ($enrollment->fresh()->status !== 'success') {
            $enrollment->update([
                'status' => in_array($status, ['failure', 'aborted', 'invalid', 'timeout'], true) ? $status : 'failed',
                'tracking_id' => $this->cut($data['tracking_id'] ?? '', 40),
                'bank_ref_no' => $this->cut($data['bank_ref_no'] ?? '', 80),
                'payment_mode' => $this->cut($data['payment_mode'] ?? '', 40),
                'gateway_message' => $this->cut($data['failure_message'] ?? $data['status_message'] ?? 'Payment was not completed.', 255),
            ]);
        }

        $root = rtrim($this->publicUrl('/'), '/');
        \Illuminate\Support\Facades\URL::forceRootUrl($root);
        \Illuminate\Support\Facades\URL::forceScheme(str_starts_with($root, 'https://') ? 'https' : 'http');

        return redirect()->temporarySignedRoute('join.ready', now()->addHours(6), [
            'enrollment' => $enrollment->fresh()->order_id,
        ]);
    }

    public function ready(PaidEnrollment $enrollment): Response
    {
        return response()
            ->view('front.join.result', [
                'enrollment' => $enrollment->fresh(),
                'loginUrl' => $this->publicUrl('/login'),
            ])
            ->header('Cache-Control', 'private, no-store');
    }

    /**
     * @param  array<string, string>  $data
     */
    private function fulfill(PaidEnrollment $enrollment, array $data): void
    {
        $paid = round((float) ($data['amount'] ?? 0), 2);
        $expected = round((float) $enrollment->amount, 2);
        if ($paid !== $expected) {
            if ($enrollment->status !== 'success') {
                $enrollment->update([
                    'status' => 'failed',
                    'gateway_message' => 'Paid amount did not match ₹'.$expected.'.',
                    'tracking_id' => $this->cut($data['tracking_id'] ?? '', 40),
                ]);
            }

            return;
        }

        $shouldMail = false;
        $user = null;

        DB::transaction(function () use ($enrollment, $data, &$shouldMail, &$user) {
            $row = PaidEnrollment::query()->lockForUpdate()->find($enrollment->id);
            if (! $row || ($row->status === 'success' && $row->user_id)) {
                return;
            }

            $blocked = $this->blockedAccount($row);
            if ($blocked !== null) {
                $row->forceFill([
                    'status' => 'review',
                    'tracking_id' => $this->cut($data['tracking_id'] ?? '', 40),
                    'bank_ref_no' => $this->cut($data['bank_ref_no'] ?? '', 80),
                    'gateway_message' => $blocked,
                    'paid_at' => $row->paid_at ?: now(),
                ])->save();

                return;
            }

            $user = $this->studentAccount($row);
            $row->forceFill([
                'status' => 'success',
                'user_id' => $user->id,
                'tracking_id' => $this->cut($data['tracking_id'] ?? '', 40),
                'bank_ref_no' => $this->cut($data['bank_ref_no'] ?? '', 80),
                'payment_mode' => $this->cut($data['payment_mode'] ?? '', 40),
                'gateway_message' => $this->cut($data['status_message'] ?? 'Success', 255),
                'paid_at' => $row->paid_at ?: now(),
            ])->save();
            $shouldMail = $row->mail_sent_at === null;
        });

        if (! $shouldMail || ! $user) {
            return;
        }

        $fresh = $enrollment->fresh();
        if (! $fresh) {
            return;
        }

        try {
            MailConfig::apply();
            Mail::to($user->email)->send(new StudentLoginCredentialsMail(
                $user,
                (string) $fresh->login_password,
                $this->publicUrl('/login'),
                $this->publicUrl('/')
            ));
            $fresh->forceFill(['mail_sent_at' => now()])->save();
        } catch (Throwable $e) {
            report($e);
        }

        ActivityLogger::log(
            'join.payment.success',
            'Paid student login created for '.$user->name,
            $user,
            [
                'role' => 'student',
                'order_id' => $fresh->order_id,
                'medium' => $fresh->medium,
                'standard' => $fresh->standard,
                'amount' => (string) $fresh->amount,
            ]
        );
    }

    private function blockedAccount(PaidEnrollment $row): ?string
    {
        $mobileOwner = User::query()->where('mobile', $row->mobile)->first();
        $emailOwner = User::query()->where('email', $row->email)->first();

        if (($mobileOwner && $mobileOwner->role !== 'student') || ($emailOwner && $emailOwner->role !== 'student')) {
            return 'Payment was received, but this mobile or email already belongs to another login. Contact the school with your payment reference.';
        }

        if ($mobileOwner && $emailOwner && $mobileOwner->id !== $emailOwner->id) {
            return 'Payment was received, but this email belongs to another student. Contact the school with your payment reference.';
        }

        return null;
    }

    private function studentAccount(PaidEnrollment $row): User
    {
        $user = User::query()->where('mobile', $row->mobile)->first()
            ?? User::query()->where('email', $row->email)->first();

        $attributes = [
            'name' => $row->name,
            'email' => $row->email,
            'mobile' => $row->mobile,
            'medium' => $row->medium,
            'standard' => $row->standard,
            'city' => $row->city,
            'role' => 'student',
            'is_approved' => true,
            'password' => (string) $row->login_password,
        ];

        if ($user) {
            $user->fill($attributes);
            $user->save();

            return $user;
        }

        return User::query()->create($attributes);
    }

    /**
     * @return array<int, array{slug: string, name: string, medium: string}>
     */
    private function standards(): array
    {
        return Standard::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['slug', 'name', 'medium'])
            ->map(function (Standard $standard) {
                $medium = Material::normalizeMedium($standard->medium);

                return [
                    'slug' => (string) $standard->slug,
                    'name' => (string) $standard->name,
                    'medium' => in_array($medium, ['english', 'gujarati'], true) ? $medium : 'english',
                ];
            })
            ->filter(fn (array $standard) => $standard['slug'] !== '' && $standard['name'] !== '')
            ->values()
            ->all();
    }

    private function mobile(mixed $value): string
    {
        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';
        if (str_starts_with($digits, '91') && strlen($digits) === 12) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }

    private function orderId(): string
    {
        do {
            $id = 'J'.now()->format('ymdHis').strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        } while (PaidEnrollment::query()->where('order_id', $id)->exists());

        return $id;
    }

    private function password(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $password = '';
        $max = strlen($chars) - 1;
        for ($i = 0; $i < 8; $i++) {
            $password .= $chars[random_int(0, $max)];
        }

        return $password;
    }

    private function publicUrl(string $path): string
    {
        $host = request()->getHttpHost();
        $local = $host === 'localhost'
            || str_starts_with($host, '127.0.0.1')
            || str_starts_with($host, 'localhost:');
        $scheme = $local ? request()->getScheme() : 'https';

        return $scheme.'://'.$host.'/'.ltrim($path, '/');
    }

    private function cut(string $value, int $length): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return mb_substr($value, 0, $length);
    }
}
