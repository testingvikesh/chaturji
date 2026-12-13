<x-app-layout>
    <x-slot name="header">
        <x-admin.partials.page-header title="Payment students" subtitle="Students who opened the join form and paid">
            <x-slot name="actions">
                <a href="{{ route('admin.payment-students.excel', request()->query()) }}" class="admin-btn-primary">Excel</a>
                <a href="{{ route('admin.payment-students.pdf', request()->query()) }}" target="_blank" class="admin-btn-secondary">PDF</a>
            </x-slot>
        </x-admin.partials.page-header>
    </x-slot>

    <style>
        .student-list-wrap { max-height: calc(100vh - 280px); overflow: auto; }
        .student-list-wrap .admin-table { min-width: 1420px; border-collapse: separate; border-spacing: 0; }
        .student-list-wrap .admin-table thead th { position: sticky; top: 0; z-index: 2; background: rgb(26, 54, 124); white-space: nowrap; }
        .student-list-wrap .admin-table td { white-space: nowrap; vertical-align: middle; }
        .pay-pills { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
        .pay-pill { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 10px 14px; min-width: 140px; }
        .pay-pill strong { display: block; color: #1a367c; font-size: 18px; }
        .pay-pill span { color: #64748b; font-size: 12px; }
        .pay-success { background: #dcfce7; color: #166534; }
        .pay-pending { background: #ffedd5; color: #9a3412; }
        .pay-failed { background: #fee2e2; color: #991b1b; }
        .pay-review { background: #ede9fe; color: #5b21b6; }
    </style>

    <div class="admin-page">
        @include('admin.partials.alert')

        <div class="pay-pills">
            <div class="pay-pill"><strong>{{ $summary['count'] }}</strong><span>In this list</span></div>
            <div class="pay-pill"><strong>{{ $summary['paid'] }}</strong><span>Paid</span></div>
            <div class="pay-pill"><strong>₹{{ number_format((float) $summary['amount'], 0) }}</strong><span>Paid amount</span></div>
        </div>

        <div class="admin-card">
            <div class="admin-card-top"></div>
            <div class="admin-card-body">
                <form method="GET" class="admin-filter-grid">
                    <div class="lg:col-span-3">
                        <label class="admin-label">Search</label>
                        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, mobile, email, order" class="admin-input">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="admin-label">Standard</label>
                        <select name="standard" class="admin-select">
                            <option value="">All standards</option>
                            @foreach ($standards as $standard)
                                <option value="{{ $standard->slug }}" @selected(($filters['standard'] ?? '') === $standard->slug)>{{ $standard->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="admin-label">Medium</label>
                        <select name="medium" class="admin-select">
                            <option value="">All mediums</option>
                            <option value="english" @selected(($filters['medium'] ?? '') === 'english')>English</option>
                            <option value="gujarati" @selected(($filters['medium'] ?? '') === 'gujarati')>Gujarati</option>
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="admin-label">Status</label>
                        <select name="status" class="admin-select">
                            <option value="">All status</option>
                            @foreach (['success' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', 'aborted' => 'Aborted', 'review' => 'Review'] as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="admin-label">City</label>
                        <input type="text" name="city" value="{{ $filters['city'] ?? '' }}" placeholder="City" class="admin-input">
                    </div>
                    <div class="lg:col-span-1 flex gap-2">
                        <button type="submit" class="admin-btn-filter flex-1">Filter</button>
                    </div>
                </form>
                @if (!empty(array_filter($filters ?? [])))
                    <a href="{{ route('admin.payment-students.index') }}" class="admin-btn-ghost mt-3">Clear filters</a>
                @endif
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card-header">
                <div>
                    <h3 class="font-bold text-slate-900">Payment student list</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        @if ($students->total() > 0)
                            Showing {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ $students->total() }}
                        @else
                            No payment students for this filter
                        @endif
                    </p>
                </div>
            </div>
            <div class="admin-table-wrap student-list-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Student</th>
                            <th>Mobile</th>
                            <th>Password</th>
                            <th>Email</th>
                            <th>Standard</th>
                            <th>Medium</th>
                            <th>City</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Order</th>
                            <th>Paid at</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                            <tr>
                                <td>{{ $students->firstItem() + $loop->index }}</td>
                                <td>{{ $student->name }}</td>
                                <td>{{ $student->mobile }}</td>
                                <td class="font-semibold text-slate-900">{{ $student->visiblePassword() ?: '—' }}</td>
                                <td>{{ $student->email }}</td>
                                <td><span class="admin-badge-green">{{ optional($standards->firstWhere('slug', $student->standard))->name ?? $student->standardName() }}</span></td>
                                <td><span class="admin-badge-gold capitalize">{{ $student->medium }}</span></td>
                                <td>{{ $student->city ?: '—' }}</td>
                                <td>₹{{ number_format((float) $student->amount, 0) }}</td>
                                <td>
                                    <span class="admin-badge {{ $student->status === 'success' ? 'pay-success' : ($student->status === 'pending' ? 'pay-pending' : ($student->status === 'review' ? 'pay-review' : 'pay-failed')) }}">
                                        {{ ucfirst($student->status) }}
                                    </span>
                                </td>
                                <td>{{ $student->order_id }}</td>
                                <td>{{ optional($student->paid_at)->format('d M Y, h:i A') ?: '—' }}</td>
                                <td class="whitespace-nowrap">
                                    <a href="{{ route('admin.payment-students.edit', $student) }}" class="text-xs font-semibold text-brand-green hover:underline">Edit</a>
                                    @if ($student->status === 'success')
                                        <span class="ml-3 text-xs font-semibold text-emerald-700">Active</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.payment-students.activate', $student) }}" class="inline" onsubmit="return confirm('Activate this student login now?')">
                                            @csrf
                                            <button type="submit" class="ml-3 text-xs font-semibold text-brand-green hover:underline">Activate</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            @include('admin.partials.empty-row', ['colspan' => 13, 'message' => 'No payment students yet', 'hint' => 'A row appears after someone submits the ₹350 join form.'])
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($students->hasPages())
                <div class="admin-pagination">{{ $students->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
