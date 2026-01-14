@php
    $menus = $menus ?? [];
@endphp

<nav class="px-2 py-3">
    {{-- MAIN NAV (from DB) --}}
    <ul class="space-y-1">
        @foreach ($menus as $menu)
            @include('partials.sidebar-item', [
                'menu' => $menu,
                'level' => 0
            ])
        @endforeach
    </ul>

    {{-- SUPER ADMIN SECTION (hardcoded UI zone) --}}
    @php
        // sementara tanpa helper: gunakan MenuService di controller untuk pass $isSuperAdmin ke view kalau mau.
        // fallback: cek role via DB langsung (nanti bisa dirapikan)
        $uid = auth()->id();
        $isSuperAdmin = \Illuminate\Support\Facades\DB::table('user_roles')
            ->join('roles','roles.id','=','user_roles.role_id')
            ->where('user_roles.user_id',$uid)
            ->where('roles.name','super_admin')
            ->exists();
    @endphp

    @if($isSuperAdmin)
        <div class="mt-5">
            <div class="px-3 pt-4 pb-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                Super Admin
            </div>

            <div x-data="{ open: {{ request()->is('core/*') ? 'true' : 'false' }} }" class="space-y-1">
                <button
                    type="button"
                    class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-sm font-semibold transition
                           {{ request()->is('core/*') ? 'bg-slate-100 text-slate-900' : 'text-slate-700 hover:bg-slate-100' }}"
                    @click="open = !open"
                >
                    <span class="flex items-center gap-2">
                        <span class="text-base">🛡</span>
                        <span>SUPERADMIN</span>
                    </span>
                    <span class="text-xs text-slate-400" x-text="open ? '▾' : '▸'"></span>
                </button>

                <div x-show="open" x-transition.opacity class="pl-2 space-y-1" style="display:none">
                    <a href="{{ route('core.menus.index') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm transition
                              {{ request()->routeIs('core.menus.*') ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <span class="text-xs">•</span>
                        <span>Kelola Menu & Submenu</span>
                    </a>

                    <a href="{{ route('core.roles.index') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm transition
                              {{ request()->routeIs('core.roles.*') ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <span class="text-xs">•</span>
                        <span>Kelola Roles</span>
                    </a>

                    <a href="{{ route('core.roles.index') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm transition
                              {{ request()->routeIs('core.permissions.*') ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <span class="text-xs">•</span>
                        <span>Kelola Fitur & Fungsi</span>
                    </a>

                    <a href="{{ route('core.users.index') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm transition
                              {{ request()->routeIs('core.users.*') ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <span class="text-xs">•</span>
                        <span>Kelola User</span>
                    </a>

                    <a href="{{ route('core.audit.index') }}"
                       class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm transition
                              {{ request()->routeIs('core.audit.*') ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <span class="text-xs">•</span>
                        <span>Audit Logs</span>
                    </a>
                </div>
            </div>
        </div>
    @endif
</nav>
