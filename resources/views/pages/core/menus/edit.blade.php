@extends('layouts.app')

@section('content')
    @if ($errors->any())
        <div class="mb-4 p-3 rounded-lg bg-red-100 text-red-800">{{ $errors->first() }}</div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 max-w-2xl">
        <div class="text-lg font-semibold mb-4">Edit Menu</div>

        <form method="POST" action="{{ route('core.menus.update', $menu->id) }}" class="space-y-4">
            @csrf

            <div>
                <label class="text-sm text-slate-600">Title</label>
                <input name="title" value="{{ old('title', $menu->title) }}"
                       class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Parent</label>
                    <select name="parent_id" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white">
                        <option value="">(Parent menu)</option>
                        @foreach($parents as $p)
                            <option value="{{ $p->id }}" @selected($menu->parent_id == $p->id)>{{ $p->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="text-sm text-slate-600">Sort Order</label>
                    <input type="number" name="sort_order" value="{{ old('sort_order', $menu->sort_order) }}"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="text-sm text-slate-600">Path</label>
                    <input name="path" value="{{ old('path', $menu->path) }}"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white" />
                </div>

                <div>
                    <label class="text-sm text-slate-600">Module</label>
                    <input name="module" value="{{ old('module', $menu->module) }}"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white" />
                </div>
            </div>

            <div>
                <label class="text-sm text-slate-600">Permission Code</label>
                <select name="permission_code" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white">
                    <option value="">(Tidak pakai permission)</option>
                    @foreach($permissions as $perm)
                        <option value="{{ $perm->code }}" @selected($menu->permission_code == $perm->code)>
                            [{{ $perm->module }}] {{ $perm->code }} — {{ $perm->label ?? '-' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" name="is_active" value="1" class="rounded" @checked($menu->is_active)>
                <label class="text-sm text-slate-600">Aktif</label>
            </div>

            <div class="flex gap-2">
                <button class="px-4 py-2 rounded-lg bg-slate-900 text-white">Update</button>
                <a href="{{ route('core.menus.index') }}"
                   class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50">Kembali</a>
            </div>
        </form>
    </div>
@endsection
