@extends('layouts.app')

@section('content')
    @if (session('success'))
        <div class="mb-4 p-3 rounded-lg bg-green-100 text-green-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 p-3 rounded-lg bg-red-100 text-red-800">{{ session('error') }}</div>
    @endif

    <div class="flex items-center justify-between mb-4">
        <div class="text-sm text-slate-600">Kelola roles dan assign permission.</div>
        <a href="{{ route('core.roles.create') }}"
           class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-500">
            + Tambah Role
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50">
            <tr class="text-left">
                <th class="px-4 py-3">Name</th>
                <th class="px-4 py-3">Label</th>
                <th class="px-4 py-3">System</th>
                <th class="px-4 py-3">Aksi</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($roles as $r)
                <tr class="border-t border-slate-100">
                    <td class="px-4 py-3 font-medium">{{ $r->name }}</td>
                    <td class="px-4 py-3">{{ $r->label ?? '-' }}</td>
                    <td class="px-4 py-3">
                        @if($r->is_system)
                            <span class="px-2 py-1 rounded bg-slate-100 text-slate-700">System</span>
                        @else
                            <span class="px-2 py-1 rounded bg-slate-100 text-slate-500">Custom</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 flex flex-wrap gap-2">
                        <a href="{{ route('core.roles.permissions', $r->id) }}"
                           class="px-3 py-2 rounded-lg bg-slate-900 text-white">
                            Permissions
                        </a>

                        @if(!$r->is_system)
                            <a href="{{ route('core.roles.edit', $r->id) }}"
                               class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50">
                                Edit
                            </a>

                            <form method="POST" action="{{ route('core.roles.delete', $r->id) }}"
                                  onsubmit="return confirm('Hapus role ini?')">
                                @csrf
                                <button class="px-3 py-2 rounded-lg bg-red-600 text-white hover:bg-red-500">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
