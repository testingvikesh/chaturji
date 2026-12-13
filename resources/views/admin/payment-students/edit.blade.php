<x-app-layout>
    <x-slot name="header">
        <x-admin.partials.page-header title="Edit payment student" subtitle="{{ $student->name }} · {{ $student->order_id }}">
            <x-slot name="actions">
                <a href="{{ route('admin.payment-students.index') }}" class="admin-btn-secondary">Back to list</a>
            </x-slot>
        </x-admin.partials.page-header>
    </x-slot>

    <div class="admin-page">
        @include('admin.partials.alert')

        <form method="POST" action="{{ route('admin.payment-students.update', $student) }}" class="admin-card max-w-3xl space-y-4 p-5 sm:p-6">
            @csrf
            @method('PUT')
            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc space-y-1 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="admin-label" for="name">Student</label>
                    <input id="name" name="name" value="{{ old('name', $student->name) }}" required class="admin-input">
                </div>
                <div>
                    <label class="admin-label" for="mobile">Mobile</label>
                    <input id="mobile" name="mobile" value="{{ old('mobile', $student->mobile) }}" required inputmode="numeric" maxlength="10" class="admin-input">
                </div>
                <div>
                    <label class="admin-label" for="password">Password</label>
                    <input id="password" name="password" value="{{ old('password', $student->visiblePassword()) }}" required class="admin-input">
                </div>
                <div>
                    <label class="admin-label" for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $student->email) }}" required class="admin-input">
                </div>
                <div>
                    <label class="admin-label" for="standard">Standard</label>
                    <select id="standard" name="standard" required class="admin-select w-full">
                        @foreach ($standards as $standard)
                            <option value="{{ $standard->slug }}" @selected(old('standard', $student->standard) === $standard->slug)>{{ $standard->name }}</option>
                        @endforeach
                        @if ($standards->where('slug', old('standard', $student->standard))->isEmpty())
                            <option value="{{ $student->standard }}" selected>{{ $student->standardName() }}</option>
                        @endif
                    </select>
                </div>
                <div>
                    <label class="admin-label" for="medium">Medium</label>
                    <select id="medium" name="medium" required class="admin-select w-full">
                        <option value="english" @selected(old('medium', $student->medium) === 'english')>English</option>
                        <option value="gujarati" @selected(old('medium', $student->medium) === 'gujarati')>Gujarati</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="admin-label" for="city">City</label>
                    <input id="city" name="city" value="{{ old('city', $student->city) }}" class="admin-input">
                </div>
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="admin-btn-primary">Save</button>
                <a href="{{ route('admin.payment-students.index') }}" class="admin-btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</x-app-layout>
