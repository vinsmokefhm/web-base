@extends('layouts.app')

@section('content')
    @php
        $lastSuperAdminUserId = $lastSuperAdminUserId ?? null;
    @endphp

    <div
        x-data="{
            confirm: { open: false, title: '', message: '', hint: '', formId: '' },
            openConfirm(title, message, formId, hint = '') {
                this.confirm.open = true;
                this.confirm.title = title;
                this.confirm.message = message;
                this.confirm.formId = formId;
                this.confirm.hint = hint;
            }
        }"
        x-on:open-confirm-external.window="openConfirm($event.detail.title, $event.detail.message, $event.detail.formId, $event.detail.hint)"
        class="space-y-4"
    >

        @include('partials.page-header', [
            'title' => 'Core - Users',
            'subtitle' => 'Kelola user, status aktif, dan roles (RBAC)',
        ])

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            @include('partials._users_actions', ['q' => $q ?? ''])
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div class="text-sm font-semibold text-slate-900">Daftar Users</div>
                <div class="text-xs text-slate-500">Total: {{ $users->total() }}</div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-[980px] w-full text-sm">
                    <thead class="bg-white sticky top-0 z-10">
                    <tr class="text-left text-slate-600 border-b border-slate-200">
                        <th class="px-4 py-3">NIK</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Roles</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                    </thead>

                    <tbody>
                    @forelse ($users as $u)
                        @php
                            $assigned = ($rolesByUser[$u->id] ?? collect());
                            $assignedRoleIds = $assigned->pluck('role_id')->all();
                            $assignedRoleNames = $assigned->pluck('name')->all();

                            $isLastSA = $lastSuperAdminUserId && ((int)$u->id === (int)$lastSuperAdminUserId);
                            $isSuperAdmin = in_array('super_admin', $assignedRoleNames, true);

                            $toggleDisabled = $isLastSA; // protected
                            $toggleTitle = $toggleDisabled ? 'Tidak bisa menonaktifkan super_admin terakhir' : 'Toggle aktif/nonaktif';
                        @endphp

                        <tr class="border-t border-slate-100 hover:bg-slate-50/50">
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $u->employee_id }}
                                @if($isSuperAdmin)
                                    <div class="mt-1 text-[11px] text-slate-500">Super Admin</div>
                                @endif
                            </td>

                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $u->name }}</div>
                                <div class="text-xs text-slate-500">ID: {{ $u->id }}</div>
                            </td>

                            <td class="px-4 py-3">
                                @if($u->is_active)
                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-semibold">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-rose-100 text-rose-700 text-xs font-semibold">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-600"></span> Nonaktif
                                    </span>
                                @endif

                                @if($isLastSA)
                                    <div class="mt-1 text-[11px] text-slate-500">Protected: last super_admin</div>
                                @endif
                            </td>

                            {{-- ✅ ROLES (modal checkbox) --}}
                            <td class="px-4 py-3">
                                {{-- role chips --}}
                                <div class="flex flex-wrap gap-1 mb-2">
                                    @if($assignedRoleNames)
                                        @foreach($assignedRoleNames as $rn)
                                            <span class="inline-flex items-center px-2 py-1 rounded-full border border-slate-200 bg-white text-xs text-slate-700">
                                                {{ $rn }}
                                            </span>
                                        @endforeach
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            class="px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50"
                                            @click="$dispatch('open-role-modal', {
                                                userId: {{ (int)$u->id }},
                                                userName: '{{ addslashes($u->name) }}',
                                                isLastSA: {{ $isLastSA ? 'true' : 'false' }},
                                                assignedRoleIds: @js($assignedRoleIds)
                                            })">
                                        Atur Role
                                    </button>

                                    <span class="text-xs text-slate-500 hidden sm:inline">
                                        (checkbox)
                                    </span>
                                </div>
                            </td>

                            {{-- ✅ AKSI (toggle) --}}
                            <td class="px-4 py-3">
                                <form id="toggle-form-{{ $u->id }}" method="POST" action="{{ route('core.users.toggle', $u->id) }}">
                                    @csrf

                                    <button
                                        type="button"
                                        class="px-3 py-2 rounded-xl border border-slate-300 bg-white transition
                                            {{ $toggleDisabled ? 'opacity-50 cursor-not-allowed' : 'hover:bg-slate-50' }}"
                                        @if($toggleDisabled) disabled @endif
                                        title="{{ $toggleTitle }}"
                                        @click="
                                            if ({{ $toggleDisabled ? 'true' : 'false' }}) return;
                                            openConfirm(
                                                'Konfirmasi',
                                                'Toggle status aktif untuk {{ addslashes($u->name) }}?',
                                                'toggle-form-{{ $u->id }}',
                                                'Last super_admin tidak bisa dinonaktifkan.'
                                            )
                                        "
                                    >
                                        Toggle Aktif
                                    </button>

                                    @if($toggleDisabled)
                                        <div class="text-[11px] text-slate-500 mt-2">Tidak bisa menonaktifkan last super_admin.</div>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-500">
                                Tidak ada data user.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-2">
            {{ $users->links() }}
        </div>

        {{-- ✅ Reusable confirm modal (punya kamu) --}}
        @include('partials.confirm-modal')

        {{-- ✅ Role Modal (baru) --}}
        <div x-data="roleModal()" x-on:open-role-modal.window="open($event.detail)">
            <div x-show="openState" x-transition
                 class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center"
                 @click="close()"
                 style="display:none;">
                <div class="bg-white w-full max-w-lg rounded-2xl shadow-xl border border-slate-200 p-5"
                     @click.stop>

                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <div class="text-lg font-semibold">Atur Role</div>
                            <div class="text-xs text-slate-500" x-text="userName"></div>
                        </div>
                        <button class="p-2 rounded-xl hover:bg-slate-100" @click="close()">✕</button>
                    </div>

                    <form :id="formId" method="POST" :action="actionUrl">
                        @csrf

                        <div class="space-y-2 max-h-[55vh] overflow-auto pr-1">
                            @foreach($roles as $r)
                                @php
                                    $isSuperAdminOption = ($r->name === 'super_admin');
                                @endphp

                                <label class="flex items-center gap-2 p-2 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                    <input type="checkbox"
                                           class="rounded"
                                           name="role_ids[]"
                                           value="{{ $r->id }}"
                                           :checked="selected.has({{ (int)$r->id }})"
                                           @change="toggle({{ (int)$r->id }})"
                                           :disabled="isLastSA && {{ $isSuperAdminOption ? 'true' : 'false' }}">

                                    <div class="flex-1">
                                        <div class="text-sm font-medium text-slate-900">
                                            {{ $r->label ?? $r->name }}
                                            @if($isSuperAdminOption)
                                                <span class="ml-1 text-[11px] text-slate-500">(super_admin)</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-500">{{ $r->name }}</div>

                                        @if($isSuperAdminOption)
                                            <div class="text-[11px] text-slate-500 mt-1"
                                                 x-show="isLastSA"
                                                 style="display:none;">
                                                Protected: super_admin terakhir tidak bisa dicabut.
                                            </div>
                                        @endif
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        <div class="mt-4 flex justify-end gap-2">
                            <button type="button"
                                    class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm hover:bg-slate-50"
                                    @click="close()">
                                Batal
                            </button>

                            <button type="button"
                                    class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm hover:bg-slate-800"
                                    @click="confirmSave()">
                                Simpan Role
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>

        <script>
            function roleModal() {
                return {
                    openState: false,
                    userId: null,
                    userName: '',
                    isLastSA: false,
                    selected: new Set(),
                    formId: 'role-modal-form',
                    actionUrl: '',

                    open(payload) {
                        this.userId = payload.userId;
                        this.userName = payload.userName || '';
                        this.isLastSA = !!payload.isLastSA;
                        this.selected = new Set(payload.assignedRoleIds || []);

                        // route('core.users.roles', id) tapi dibangun aman tanpa helper di JS
                        this.actionUrl = "{{ url('/core/users') }}/" + this.userId + "/roles";

                        this.openState = true;
                    },

                    close() {
                        this.openState = false;
                    },

                    toggle(roleId) {
                        if (this.selected.has(roleId)) this.selected.delete(roleId);
                        else this.selected.add(roleId);
                    },

                    confirmSave() {
                        const form = document.getElementById(this.formId);

                        // hapus hidden lama kalau ada
                        form.querySelectorAll('input[data-hidden-role="1"]').forEach(el => el.remove());

                        // kirim role_ids[] via hidden input
                        Array.from(this.selected).forEach(id => {
                            const i = document.createElement('input');
                            i.type = 'hidden';
                            i.name = 'role_ids[]';
                            i.value = id;
                            i.setAttribute('data-hidden-role', '1');
                            form.appendChild(i);
                        });

                        // trigger confirm modal utama
                        window.dispatchEvent(new CustomEvent('open-confirm-external', {
                            detail: {
                                title: 'Konfirmasi',
                                message: 'Simpan perubahan roles untuk ' + this.userName + '?',
                                formId: this.formId,
                                hint: 'Policy last super_admin tetap dilindungi oleh sistem.'
                            }
                        }));

                        this.close();
                    }
                }
            }
        </script>

    </div>
@endsection
