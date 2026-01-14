@extends('layouts.app')

@section('content')
    <div
        x-data="permUI({
            assigned: @js(array_map('intval', array_keys($assigned ?? []))),
        })"
        class="space-y-4"
    >
        @include('partials.page-header', [
            'title' => 'Assign Permissions',
            'subtitle' => 'Role: ' . ($role->label ? "{$role->label} ({$role->name})" : $role->name),
        ])

        {{-- Toolbar --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4">
            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-3">

                {{-- Search --}}
                <div class="flex-1">
                    <label class="text-xs text-slate-500">Search permission (module / code / label)</label>
                    <div class="mt-1 flex items-center gap-2">
                        <input
                            type="text"
                            x-model.trim="q"
                            placeholder="contoh: core.users, dashboard, menu..."
                            class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white focus:outline-none focus:ring-2 focus:ring-slate-200"
                        />
                        <button type="button"
                                class="px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm"
                                @click="q=''">
                            Clear
                        </button>
                    </div>
                </div>

                {{-- Global actions --}}
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            class="px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm"
                            @click="selectAllVisible()">
                        Select All (Visible)
                    </button>

                    <button type="button"
                            class="px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm"
                            @click="clearVisible()">
                        Clear (Visible)
                    </button>

                    <div class="text-xs text-slate-500 ml-1">
                        Dipilih:
                        <span class="font-semibold text-slate-900" x-text="selected.size"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Form --}}
        <form id="perm-form"
              method="POST"
              action="{{ route('core.roles.permissions.sync', $role->id) }}"
              class="space-y-4"
        >
            @csrf

            {{-- Hidden inputs from selected set --}}
            <template x-for="pid in Array.from(selected)" :key="pid">
                <input type="hidden" name="permission_ids[]" :value="pid">
            </template>

            {{-- Modules --}}
            <div class="space-y-4">
                @foreach($grouped as $module => $items)
                    @php $moduleKey = (string) $module; @endphp

                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden"
                         x-data="{ module: @js($moduleKey) }"
                         x-show="$root.moduleHasAnyVisible(module)"
                         x-transition
                         style="display:none;"
                    >
                        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="text-sm font-semibold text-slate-900">{{ $moduleKey }}</div>
                                <div class="text-xs text-slate-500">
                                    Visible:
                                    <span class="font-semibold text-slate-700" x-text="$root.moduleVisibleCount(module)"></span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="button"
                                        class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs"
                                        @click="$root.selectAllModuleVisible(module)">
                                    Select All
                                </button>
                                <button type="button"
                                        class="px-3 py-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs"
                                        @click="$root.clearModuleVisible(module)">
                                    Clear
                                </button>
                            </div>
                        </div>

                        <div class="p-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                @foreach($items as $p)
                                    <label
                                        data-module="{{ $moduleKey }}"
                                        data-perm-id="{{ (int)$p->id }}"
                                        data-code="{{ $p->code }}"
                                        data-label="{{ $p->label }}"
                                        class="flex items-start gap-3 p-3 rounded-2xl border border-slate-200 hover:bg-slate-50 cursor-pointer"
                                        x-show="$root.match(@js($moduleKey), @js($p->code), @js($p->label))"
                                        x-transition
                                        style="display:none;"
                                    >
                                        <input
                                            type="checkbox"
                                            class="mt-1 rounded"
                                            :checked="$root.selected.has({{ (int)$p->id }})"
                                            @change="$root.toggle({{ (int)$p->id }})"
                                        />

                                        <div class="min-w-0">
                                            <div class="text-sm font-medium text-slate-900 break-words">
                                                {{ $p->label ?: $p->code }}
                                            </div>
                                            <div class="text-xs text-slate-500 break-words">
                                                <span class="font-mono">{{ $p->code }}</span>
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Footer --}}
            <div class="flex items-center justify-between">
                <a href="{{ route('core.roles.index') }}"
                   class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm">
                    Kembali
                </a>

                <div class="flex items-center gap-2">
                    <div class="text-xs text-slate-500">
                        Dipilih: <span class="font-semibold text-slate-900" x-text="selected.size"></span>
                    </div>

                    <button type="button"
                            class="px-4 py-2 rounded-xl bg-slate-900 text-white hover:bg-slate-800 text-sm"
                            @click="submit()">
                        Simpan Permissions
                    </button>
                </div>
            </div>
        </form>

        <script>
            function permUI({ assigned = [] }) {
                return {
                    q: '',
                    selected: new Set((assigned || []).map(x => parseInt(x))),

                    norm(s) { return (s || '').toString().toLowerCase(); },

                    match(module, code, label) {
                        const q = this.norm(this.q);
                        if (!q) return true;

                        const m = this.norm(module);
                        const c = this.norm(code);
                        const l = this.norm(label);

                        return m.includes(q) || c.includes(q) || l.includes(q);
                    },

                    toggle(id) {
                        id = parseInt(id);
                        if (this.selected.has(id)) this.selected.delete(id);
                        else this.selected.add(id);
                    },

                    // DOM helper: visible labels
                    visibleLabels() {
                        const labels = Array.from(document.querySelectorAll('label[data-perm-id]'));
                        return labels.filter(el => window.getComputedStyle(el).display !== 'none');
                    },

                    visibleLabelsByModule(module) {
                        return this.visibleLabels().filter(el => (el.getAttribute('data-module') || '') === module);
                    },

                    moduleHasAnyVisible(module) {
                        return this.visibleLabelsByModule(module).length > 0;
                    },

                    moduleVisibleCount(module) {
                        return this.visibleLabelsByModule(module).length;
                    },

                    selectAllVisible() {
                        this.visibleLabels().forEach(el => {
                            const id = parseInt(el.getAttribute('data-perm-id'));
                            if (!isNaN(id)) this.selected.add(id);
                        });
                    },

                    clearVisible() {
                        this.visibleLabels().forEach(el => {
                            const id = parseInt(el.getAttribute('data-perm-id'));
                            if (!isNaN(id)) this.selected.delete(id);
                        });
                    },

                    selectAllModuleVisible(module) {
                        this.visibleLabelsByModule(module).forEach(el => {
                            const id = parseInt(el.getAttribute('data-perm-id'));
                            if (!isNaN(id)) this.selected.add(id);
                        });
                    },

                    clearModuleVisible(module) {
                        this.visibleLabelsByModule(module).forEach(el => {
                            const id = parseInt(el.getAttribute('data-perm-id'));
                            if (!isNaN(id)) this.selected.delete(id);
                        });
                    },

                    submit() {
                        const ok = confirm(`Simpan permissions untuk role ini?\n\nTotal dipilih: ${this.selected.size}`);
                        if (!ok) return;
                        document.getElementById('perm-form').submit();
                    }
                }
            }
        </script>
    </div>
@endsection
