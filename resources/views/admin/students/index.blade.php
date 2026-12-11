<x-app-layout>
    <x-slot name="header">
        <x-admin.partials.page-header title="Students" subtitle="Manage registered student accounts">
            <x-slot name="actions">
                <a href="{{ route('admin.students.export', request()->query()) }}" class="admin-btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1"/></svg>
                    Export Excel
                </a>
                @if (($duplicateCount ?? 0) > 0)
                    <form method="POST" action="{{ route('admin.students.remove-duplicates') }}" onsubmit="return confirm('Remove {{ $duplicateCount }} duplicate student name(s)? The account that already has an email is kept.');">
                        @csrf
                        <button type="submit" class="admin-btn-secondary">
                            Remove duplicates ({{ $duplicateCount }})
                        </button>
                    </form>
                @endif
                <a href="{{ route('admin.students.upload') }}" class="admin-btn-secondary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Upload students
                </a>
                <a href="{{ route('admin.students.report') }}" class="admin-btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    Student Report
                </a>
            </x-slot>
        </x-admin.partials.page-header>
    </x-slot>

    <style>
        .student-list-wrap { max-height: calc(100vh - 240px); overflow: auto; }
        .student-list-wrap .admin-table { min-width: 1080px; border-collapse: separate; border-spacing: 0; }
        .student-list-wrap .admin-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: rgb(26, 54, 124);
            white-space: nowrap;
        }
        .student-list-wrap .admin-table td { white-space: nowrap; vertical-align: middle; }
        .student-list-wrap .student-name-cell { white-space: normal; min-width: 200px; }
        .student-list-meta { padding: 10px 20px; font-size: 13px; color: #64748b; border-top: 1px solid #e2e8f0; }
    </style>
    <div class="admin-page" x-data="{ selected: [], all: false,
        toggleAll() {
            this.all = !this.all;
            this.selected = this.all ? @js($students->pluck('id')->map(fn ($id) => (string) $id)->values()) : [];
        }
    }">
        @include('admin.partials.alert')

        <div class="admin-card">
            <div class="admin-card-top"></div>
            <div class="admin-card-body">
                <form method="GET" class="admin-filter-grid">
                    <div class="lg:col-span-4">
                        <label class="admin-label">Search</label>
                        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, mobile or email..." class="admin-input">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="admin-label">Standard</label>
                        <select name="standard" class="admin-select">
                            <option value="">All Standards</option>
                            @foreach ($standards as $standard)
                                <option value="{{ $standard->slug }}" @selected(($filters['standard'] ?? '') === $standard->slug)>{{ $standard->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="admin-label">Medium</label>
                        <select name="medium" class="admin-select">
                            <option value="">All Mediums</option>
                            <option value="english" @selected(($filters['medium'] ?? '') === 'english')>English</option>
                            <option value="gujarati" @selected(($filters['medium'] ?? '') === 'gujarati')>Gujarati</option>
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="admin-label">Status</label>
                        <select name="status" class="admin-select">
                            <option value="">All Status</option>
                            <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Pending ({{ $pendingCount }})</option>
                            <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>Approved</option>
                        </select>
                    </div>
                    <div class="lg:col-span-2 flex gap-2">
                        <button type="submit" class="admin-btn-filter flex-1">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                            Filter
                        </button>
                        @if (!empty(array_filter($filters ?? [])))
                            <a href="{{ route('admin.students.index') }}" class="admin-btn-ghost" title="Clear filters">Clear</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.students.send-credentials') }}" class="admin-card mb-4"
              onsubmit="return confirm('Send login mail to selected students? Password will be reset to the value you enter.');">
            @csrf
            <div class="admin-card-body flex flex-wrap items-end gap-3">
                <div class="min-w-[180px]">
                    <label class="admin-label">Password for mail *</label>
                    <input type="text" name="password" value="Student@123" required minlength="8" class="admin-input">
                </div>
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 pb-2">
                    <input type="hidden" name="reset_password" value="0">
                    <input type="checkbox" name="reset_password" value="1" class="rounded border-slate-300 text-brand-green" checked>
                    Reset password to this value
                </label>
                <template x-for="id in selected" :key="id">
                    <input type="hidden" name="student_ids[]" :value="id">
                </template>
                <button type="submit" class="admin-btn-primary" :disabled="selected.length === 0"
                        :class="selected.length === 0 ? 'opacity-50 cursor-not-allowed' : ''">
                    Send login mail (<span x-text="selected.length"></span>)
                </button>
                <p class="text-xs text-slate-500 w-full">Select students with email. Mail includes app login link, username (mobile) and password.</p>
            </div>
        </form>

        <div class="admin-card">
            <div class="admin-card-header">
                <div>
                    <h3 class="font-bold text-slate-900">All Students</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        @if ($students->total() > 0)
                            Showing {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ $students->total() }}, grouped by standard
                        @else
                            0 students
                        @endif
                    </p>
                </div>
            </div>
            <div class="admin-table-wrap student-list-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th class="w-10">
                                <input type="checkbox" class="rounded border-slate-300 text-brand-green" @click="toggleAll()" :checked="all">
                            </th>
                            <th>#</th>
                            <th>Student</th>
                            <th>Mobile</th>
                            <th>Email</th>
                            <th>Standard</th>
                            <th>Medium</th>
                            <th>City</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $student)
                            <tr>
                                <td>
                                    <input type="checkbox"
                                           class="rounded border-slate-300 text-brand-green"
                                           value="{{ $student->id }}"
                                           x-model="selected"
                                           :disabled="!{{ $student->email ? 'true' : 'false' }}"
                                           title="{{ $student->email ? 'Select to send mail' : 'No email — cannot send mail' }}">
                                </td>
                                <td>{{ $students->firstItem() + $loop->index }}</td>
                                <td class="student-name-cell">
                                    <div class="admin-user-cell">
                                        <span class="admin-avatar">{{ strtoupper(substr($student->name, 0, 2)) }}</span>
                                        <div>
                                            <p class="font-semibold text-slate-900">{{ $student->name }}</p>
                                            <p class="text-xs text-slate-400">Joined {{ $student->created_at->format('d M Y') }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $student->mobile }}</td>
                                <td>{{ $student->email ?: '—' }}</td>
                                <td><span class="admin-badge-green">{{ optional($standards->firstWhere('slug', $student->standard))->name ?? $student->standardLabel() }}</span></td>
                                <td><span class="admin-badge-gold capitalize">{{ $student->medium }}</span></td>
                                <td>{{ $student->city ?: '—' }}</td>
                                <td>
                                    @include('admin.partials.status-badge', [
                                        'user' => $student,
                                        'approveRoute' => route('admin.students.approve', $student),
                                        'pendingRoute' => route('admin.students.pending', $student),
                                    ])
                                </td>
                                <td class="text-right">
                                    <div class="admin-action-group justify-end">
                                        @include('admin.partials.approval-actions', [
                                            'user' => $student,
                                            'approveRoute' => route('admin.students.approve', $student),
                                            'pendingRoute' => route('admin.students.pending', $student),
                                        ])
                                        <a href="{{ route('admin.students.show', $student) }}" class="admin-action-icon-btn admin-action-icon-btn--view" title="View student" aria-label="View student">
                                            <x-admin.icon name="view" />
                                        </a>
                                        <x-admin.action-edit :href="route('admin.students.edit', $student)" label="Edit student" />
                                        <x-admin.action-delete :action="route('admin.students.destroy', $student)" label="Delete student" confirm="Delete this student?" />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            @include('admin.partials.empty-row', ['colspan' => 10, 'message' => 'No students found', 'hint' => 'Upload students or wait for website registrations.'])
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="student-list-meta">
                @if ($students->total() > 0)
                    {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ $students->total() }} students
                @endif
                @if ($students->hasPages())
                    <div class="admin-pagination">{{ $students->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
