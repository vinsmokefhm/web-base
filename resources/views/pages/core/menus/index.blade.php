@extends('layouts.app')

@section('content')
    @if (session('success'))
        <div class="mb-4 p-3 rounded-lg bg-green-100 text-green-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 p-3 rounded-lg bg-red-100 text-red-800">{{ session('error') }}</div>
    @endif

    <div class="flex items-center justify-between mb-4">
        <div class="text-sm text-slate-600">Atur sidebar menu + sub menu.</div>
        <a href="{{ route('core.menus.create') }}"
           class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-500">
            + Tambah Menu
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4">
        <div class="text-sm font-semibold mb-3">Menu Tree</div>

        <ul class="space-y-2">
            @foreach($tree as $node)
                @include('pages.core.menus.item', ['node' => $node, 'level' => 0])
            @endforeach
        </ul>
    </div>
@endsection
