@extends('layouts.app')

@section('content')
    @php
        $roleNames = $roleNames ?? [];
        $stats = $stats ?? ['users_total'=>0,'users_active'=>0,'roles_total'=>0,'menus_active'=>0];
        $recentAudits = $recentAudits ?? collect();
        $isSuperAdmin = (bool)($isSuperAdmin ?? false);

        $userName = auth()->user()->name ?? '-';
        $employeeId = auth()->user()->employee_id ?? '-';
        $today = now()->format('l, d M Y');
    @endphp

    <div class="space-y-6">

        {{-- HERO / WELCOME --}}
        <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="min-w-0">
                    <div class="text-xs text-slate-500">Core • {{ $today }}</div>
                    <div class="mt-1 text-2xl sm:text-3xl font-semibold text-slate-900">
                        Welcome back, {{ $userName }}
                    </div>

                    <div class="mt-2 text-sm text-slate-600 flex flex-wrap items-center gap-2">
                        <span>NIK: <span class="font-semibold text-slate-800">{{ $employeeId }}</span></span>
                        <span class="text-slate-300">•</span>

                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span> Session OK
                        </span>

                        @if($isSuperAdmin)
                            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-semibold">
                                🛡 Super Admin
                            </span>
                        @endif
                    </div>

                    @if(!empty($roleNames))
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach($roleNames as $rn)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full border border-slate-200 bg-white text-xs text-slate-700">
                                    {{ $rn }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="flex flex-col sm:flex-row gap-2">
                    <a href="{{ route('core.users.index') }}"
                       class="inline-flex items-center justify-center px-4 py-2.5 rounded-2xl bg-slate-900 text-white hover:bg-slate-800 transition">
                        Kelola User
                    </a>
                    <a href="{{ route('core.audit.index') }}"
                       class="inline-flex items-center justify-center px-4 py-2.5 rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 transition">
                        Lihat Audit
                    </a>
                </div>
            </div>

            <div class="px-5 sm:px-6 py-3 bg-slate-50 border-t border-slate-200 text-xs text-slate-500">
                Sistem base ini akan jadi pondasi semua aplikasi internal (RBAC + menu + audit).
            </div>
        </div>

        {{-- KPI --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

            {{-- Users --}}
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-xs text-slate-500">Users</div>
                        <div class="mt-1 text-3xl font-semibold text-slate-900">{{ number_format($stats['users_total']) }}</div>
                        <div class="mt-2 text-xs text-slate-500">
                            Active: <span class="font-semibold text-slate-700">{{ number_format($stats['users_active']) }}</span>
                        </div>
                    </div>
                    <div class="h-10 w-10 rounded-2xl bg-slate-900 text-white flex items-center justify-center">👤</div>
                </div>
                <div class="mt-4 h-px bg-slate-100"></div>
                <div class="mt-3 text-xs text-slate-500">Create, toggle aktif, assign roles.</div>
            </div>

            {{-- Roles --}}
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-xs text-slate-500">Roles</div>
                        <div class="mt-1 text-3xl font-semibold text-slate-900">{{ number_format($stats['roles_total']) }}</div>
                        <div class="mt-2 text-xs text-slate-500">RBAC ready.</div>
                    </div>
                    <div class="h-10 w-10 rounded-2xl bg-slate-900 text-white flex items-center justify-center">🧩</div>
                </div>
                <div class="mt-4 h-px bg-slate-100"></div>
                <div class="mt-3 text-xs text-slate-500">Assign permissions per role.</div>
            </div>

            {{-- Menus --}}
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-xs text-slate-500">Menus</div>
                        <div class="mt-1 text-3xl font-semibold text-slate-900">{{ number_format($stats['menus_active']) }}</div>
                        <div class="mt-2 text-xs text-slate-500">Active in sidebar.</div>
                    </div>
                    <div class="h-10 w-10 rounded-2xl bg-slate-900 text-white flex items-center justify-center">📚</div>
                </div>
                <div class="mt-4 h-px bg-slate-100"></div>
                <div class="mt-3 text-xs text-slate-500">Menu tree dari DB.</div>
            </div>

            {{-- Health --}}
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-xs text-slate-500">System Health</div>
                        <div class="mt-1 text-xl font-semibold text-slate-900">Operational</div>
                        <div class="mt-2 text-xs text-slate-500">Auth: Session</div>
                    </div>
                    <div class="h-10 w-10 rounded-2xl bg-emerald-600 text-white flex items-center justify-center">✓</div>
                </div>
                <div class="mt-4 h-px bg-slate-100"></div>
                <div class="mt-3 text-xs text-slate-500">Ready untuk hardening lanjutan.</div>
            </div>

        </div>

        {{-- QUICK ACTIONS (tiles) --}}
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <div class="text-sm font-semibold text-slate-900">Quick Actions</div>
                    <div class="text-xs text-slate-500 mt-0.5">Shortcut untuk pekerjaan admin yang paling sering.</div>
                </div>
                @if($isSuperAdmin)
                    <span class="text-xs px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-semibold">Super Admin Zone</span>
                @endif
            </div>

            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <a href="{{ route('core.users.index') }}"
                   class="group rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 p-4 transition">
                    <div class="flex items-start justify-between">
                        <div class="h-10 w-10 rounded-2xl bg-slate-900 text-white flex items-center justify-center">👤</div>
                        <div class="text-slate-300 group-hover:text-slate-400">→</div>
                    </div>
                    <div class="mt-3 text-sm font-semibold text-slate-900">Kelola User</div>
                    <div class="text-xs text-slate-500 mt-1">Create, toggle aktif, assign role.</div>
                </a>

                <a href="{{ route('core.roles.index') }}"
                   class="group rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 p-4 transition">
                    <div class="flex items-start justify-between">
                        <div class="h-10 w-10 rounded-2xl bg-slate-900 text-white flex items-center justify-center">🧩</div>
                        <div class="text-slate-300 group-hover:text-slate-400">→</div>
                    </div>
                    <div class="mt-3 text-sm font-semibold text-slate-900">Kelola Roles</div>
                    <div class="text-xs text-slate-500 mt-1">Role list, system lock, edit custom.</div>
                </a>

                <a href="{{ route('core.menus.index') }}"
                   class="group rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 p-4 transition">
                    <div class="flex items-start justify-between">
                        <div class="h-10 w-10 rounded-2xl bg-slate-900 text-white flex items-center justify-center">📚</div>
                        <div class="text-slate-300 group-hover:text-slate-400">→</div>
                    </div>
                    <div class="mt-3 text-sm font-semibold text-slate-900">Kelola Menu</div>
                    <div class="text-xs text-slate-500 mt-1">Menu tree, sort, toggle, module.</div>
                </a>

                <a href="{{ route('core.audit.index') }}"
                   class="group rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 p-4 transition">
                    <div class="flex items-start justify-between">
                        <div class="h-10 w-10 rounded-2xl bg-slate-900 text-white flex items-center justify-center">🧾</div>
                        <div class="text-slate-300 group-hover:text-slate-400">→</div>
                    </div>
                    <div class="mt-3 text-sm font-semibold text-slate-900">Audit Logs</div>
                    <div class="text-xs text-slate-500 mt-1">Lihat aktivitas penting terbaru.</div>
                </a>
            </div>
        </div>

        {{-- RECENT ACTIVITY --}}
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <div class="font-semibold text-slate-900">Recent Activity</div>
                    <div class="text-xs text-slate-500 mt-0.5">Latest 8 audit logs</div>
                </div>
                <a href="{{ route('core.audit.index') }}" class="text-sm text-slate-700 hover:text-slate-900 font-medium">
                    View all →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-[900px] w-full text-sm">
                    <thead class="bg-white sticky top-0 z-10">
                    <tr class="text-left text-slate-600 border-b border-slate-200">
                        <th class="px-5 py-3">Time</th>
                        <th class="px-5 py-3">Action</th>
                        <th class="px-5 py-3">Module</th>
                        <th class="px-5 py-3">Summary</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($recentAudits as $a)
                        @php
                            $action = (string)($a->action ?? '-');
                            $module = (string)($a->module ?? '-');

                            $actionTone = str_contains($action, 'denied') ? 'bg-rose-50 text-rose-700 border-rose-200'
                                : (in_array($action, ['delete','destroy'], true) ? 'bg-amber-50 text-amber-700 border-amber-200'
                                : 'bg-slate-50 text-slate-700 border-slate-200');
                        @endphp
                        <tr class="border-t border-slate-100 hover:bg-slate-50/60">
                            <td class="px-5 py-3 text-slate-600 whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($a->created_at)->format('Y-m-d H:i') }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full border text-xs font-semibold {{ $actionTone }}">
                                    {{ $action }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full border border-slate-200 bg-white text-xs text-slate-700">
                                    {{ $module }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-slate-700">{{ $a->summary ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-slate-500">Belum ada audit log.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- NOTE --}}
        <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-5">
            <div class="font-semibold mb-2 text-slate-900">Catatan</div>
            <div class="text-sm text-slate-600 leading-relaxed">
                Sidebar diambil dari tabel <code class="bg-slate-100 px-1 rounded">menus</code> dan difilter oleh permission user.
                Jadi ketika kamu CRUD menu/role/permission, tampilan sidebar akan ikut berubah.
            </div>
        </div>

    </div>
@endsection
