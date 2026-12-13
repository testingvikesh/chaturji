<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaidEnrollment;
use App\Models\Standard;
use App\Models\User;
use App\Support\PaidStudentAccount;
use App\Support\PaymentStudentExcelExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PaymentStudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = $this->filtered($request)->paginate(100)->withQueryString();
        $summary = $this->summary($request);

        return view('admin.payment-students.index', [
            'students' => $students,
            'standards' => $this->standards(),
            'filters' => $request->only(['search', 'standard', 'medium', 'status', 'city']),
            'summary' => $summary,
        ]);
    }

    public function edit(PaidEnrollment $enrollment): View
    {
        return view('admin.payment-students.edit', [
            'student' => $enrollment,
            'standards' => $this->standards(),
        ]);
    }

    public function update(Request $request, PaidEnrollment $enrollment): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'max:40'],
            'medium' => ['required', 'in:english,gujarati'],
            'standard' => ['required', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
        ]);

        $linked = $enrollment->user;
        $mobileOwner = User::query()->where('mobile', $validated['mobile'])->first();
        $emailOwner = User::query()->where('email', $validated['email'])->first();

        if (($mobileOwner && $mobileOwner->role !== 'student') || ($emailOwner && $emailOwner->role !== 'student')) {
            return back()->withInput()->withErrors([
                'mobile' => 'This mobile or email belongs to another login.',
            ]);
        }

        if ($mobileOwner && $emailOwner && $mobileOwner->id !== $emailOwner->id) {
            return back()->withInput()->withErrors([
                'email' => 'This email belongs to another student.',
            ]);
        }

        if ($linked && (($mobileOwner && $mobileOwner->id !== $linked->id) || ($emailOwner && $emailOwner->id !== $linked->id))) {
            return back()->withInput()->withErrors([
                'mobile' => 'This mobile or email is already used by another student.',
            ]);
        }

        $enrollment->fill([
            'name' => $validated['name'],
            'mobile' => $validated['mobile'],
            'email' => $validated['email'],
            'login_password' => $validated['password'],
            'medium' => $validated['medium'],
            'standard' => $validated['standard'],
            'city' => $validated['city'] ?: null,
        ])->save();

        $user = $linked ?? $mobileOwner ?? $emailOwner;
        if ($user && $user->role === 'student') {
            $user->fill([
                'name' => $enrollment->name,
                'email' => $enrollment->email,
                'mobile' => $enrollment->mobile,
                'medium' => $enrollment->medium,
                'standard' => $enrollment->standard,
                'city' => $enrollment->city,
                'role' => 'student',
                'is_approved' => true,
                'password' => $validated['password'],
            ])->save();
            if ((int) $enrollment->user_id !== (int) $user->id) {
                $enrollment->forceFill(['user_id' => $user->id])->save();
            }
        } elseif ($enrollment->status === 'success') {
            PaidStudentAccount::open($enrollment->fresh());
        }

        return redirect()
            ->route('admin.payment-students.index')
            ->with('success', $enrollment->name.' was updated. The login uses this mobile and password.');
    }

    public function activate(PaidEnrollment $enrollment): RedirectResponse
    {
        if ($enrollment->status === 'success' && $enrollment->user_id) {
            return back()->with('success', $enrollment->name.' is already active.');
        }

        $user = PaidStudentAccount::open($enrollment);
        if (! $user) {
            return back()->with('error', 'This mobile or email belongs to another login, so '.$enrollment->name.' was not activated.');
        }

        $enrollment->forceFill([
            'status' => 'success',
            'user_id' => $user->id,
            'paid_at' => $enrollment->paid_at ?: now(),
            'gateway_message' => 'Activated by admin',
        ])->save();

        return back()->with('success', $enrollment->name.' is active. They can sign in with the mobile and password on this list.');
    }

    public function excel(Request $request): BinaryFileResponse
    {
        return PaymentStudentExcelExporter::download(
            $this->filtered($request)->get(),
            $this->standards()->pluck('name', 'slug')->all()
        );
    }

    public function pdf(Request $request): View
    {
        return view('admin.payment-students.pdf', [
            'students' => $this->filtered($request)->get(),
            'standards' => $this->standards()->pluck('name', 'slug')->all(),
            'filters' => $request->only(['search', 'standard', 'medium', 'status', 'city']),
            'summary' => $this->summary($request),
        ]);
    }

    private function filtered(Request $request): Builder
    {
        $query = PaidEnrollment::query();

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function (Builder $inner) use ($search) {
                $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('order_id', 'like', "%{$search}%");
            });
        }

        if ($standard = $request->string('standard')->trim()->toString()) {
            $query->where('standard', $standard);
        }

        if ($medium = $request->string('medium')->trim()->toString()) {
            $query->where('medium', $medium);
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($city = $request->string('city')->trim()->toString()) {
            $query->where('city', 'like', "%{$city}%");
        }

        return $query
            ->orderByRaw(Standard::classNumberOrderSql('standard'))
            ->orderBy('medium')
            ->orderBy('name');
    }

    /**
     * @return array{count: int, paid: int, amount: string}
     */
    private function summary(Request $request): array
    {
        $rows = (clone $this->filtered($request))->get(['status', 'amount']);

        return [
            'count' => $rows->count(),
            'paid' => $rows->where('status', 'success')->count(),
            'amount' => number_format((float) $rows->where('status', 'success')->sum('amount'), 2, '.', ''),
        ];
    }

    private function standards()
    {
        return Standard::query()->orderedByNumber()->get(['id', 'name', 'slug', 'medium']);
    }
}
