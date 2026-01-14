@php
    $title = $title ?? 'Dashboard';

    // Roles untuk chip di dropdown (simple; nanti bisa di-pass dari controller biar gak query di view)
    $roleNamesTopbar = \Illuminate\Support\Facades\DB::table('user_roles')
        ->join('roles','roles.id','=','user_roles.role_id')
        ->where('user_roles.user_id', auth()->id())
        ->orderBy('roles.name')
        ->pluck('roles.name')
        ->all();
@endphp

<header class="bg-white border-b border-slate-200 px-4 sm:px-6 py-3 sticky top-0 z-30">
    <div class="flex items-center justify-between gap-3">

        {{-- Left: title --}}
        <div class="min-w-0">
            <div class="text-xs text-slate-500">Page</div>
            <div class="text-lg sm:text-xl font-semibold text-slate-900 truncate">
                {{ $title }}
            </div>
        </div>

        {{-- Right: actions --}}
        <div class="flex items-center gap-2 sm:gap-3">

            {{-- Search (UI only) --}}
            <div class="hidden md:block">
                <div class="relative">
                    <span class="absolute inset-y-0 left-3 flex items-center text-slate-400">⌕</span>
                    <input
                        type="text"
                        placeholder="Search..."
                        class="w-64 lg:w-80 pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-slate-50
                               focus:outline-none focus:ring-2 focus:ring-slate-200 focus:bg-white"
                    />
                </div>
            </div>

            {{-- Notifications --}}
            <button
                type="button"
                class="h-10 w-10 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition
                       flex items-center justify-center"
                title="Notifications"
            >
                🔔
            </button>

            {{-- Profile dropdown --}}
            <div x-data="{ open:false }" class="relative">
                <button
                    type="button"
                    @click="open=!open"
                    @keydown.escape.window="open=false"
                    class="h-10 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition
                           flex items-center gap-2"
                >
                    <div class="h-7 w-7 rounded-full bg-slate-900 text-white flex items-center justify-center text-xs font-bold">
                        {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                    </div>

                    <div class="hidden sm:block text-left leading-tight">
                        <div class="text-sm font-semibold text-slate-900">
                            {{ auth()->user()->name }}
                        </div>
                        <div class="text-[11px] text-slate-500">
                            {{ auth()->user()->employee_id }}
                        </div>
                    </div>

                    <span class="text-slate-400">▾</span>
                </button>

                <div
                    x-show="open"
                    x-transition.opacity.duration.150ms
                    @click.outside="open=false"
                    class="absolute right-0 mt-2 w-64 rounded-2xl border border-slate-200 bg-white shadow-xl overflow-hidden"
                    style="display:none"
                >
                    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200">
                        <div class="text-sm font-semibold text-slate-900">{{ auth()->user()->name }}</div>
                        <div class="text-xs text-slate-500">NIK: {{ auth()->user()->employee_id }}</div>

                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach($roleNamesTopbar as $rn)
                                <span class="inline-flex items-center px-2 py-1 rounded-full border border-slate-200 bg-white text-[11px] text-slate-700">
                                    {{ $rn }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <div class="p-2">
                        <a href="{{ route('dashboard') }}"
                           class="flex items-center gap-2 px-3 py-2 rounded-xl hover:bg-slate-50 text-sm text-slate-700">
                            🏠 <span>Dashboard</span>
                        </a>

                        <form method="POST" action="{{ route('logout') }}" class="mt-1">
                            @csrf
                            <button
                                type="submit"
                                class="w-full flex items-center gap-2 px-3 py-2 rounded-xl hover:bg-rose-50 text-sm text-rose-700"
                            >
                                ⎋ <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
</header>
