@extends('layouts.app')

@section('content')
    @if ($errors->any())
        <div class="mb-4 p-3 rounded-lg bg-red-100 text-red-800">{{ $errors->first() }}</div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 max-w-xl">
        <div class="text-lg font-semibold mb-4">Tambah Role</div>

        <form method="POST" action="{{ route('core.roles.store') }}" class="space-y-4">
            @csrf

            <div>
                <label class="text-sm text-slate-600">Name (unique)</label>
                <input name="name" value="{{ old('name') }}"
                       class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white"
                       placeholder="contoh: staff_finance" />
            </div>

            <div>
                <label class="text-sm text-slate-600">Label</label>
                <input name="label" value="{{ old('label') }}"
                       class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white"
                       placeholder="contoh: Staff Finance" />
            </div>

            <div class="flex gap-2">
                <button class="px-4 py-2 rounded-lg bg-slate-900 text-white">Simpan</button>
                <a href="{{ route('core.roles.index') }}"
                   class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50">Kembali</a>
            </div>
        </form>
    </div>
@endsection
