<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Web Base' }}</title>

    {{-- Tailwind CDN (sementara) --}}
    <script src="https://cdn.tailwindcss.com"></script>

    {{-- Alpine --}}
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="bg-slate-100 text-slate-900">
<div x-data="{ sidebarOpen: true }" class="min-h-screen flex">

    {{-- Sidebar --}}
    <aside
        class="bg-white border-r border-slate-200 h-screen sticky top-0 flex flex-col transition-all duration-200"
        :class="sidebarOpen ? 'w-72' : 'w-20'"
    >
        {{-- Brand --}}
        <div class="px-4 py-4 border-b border-slate-200 flex items-center justify-between">
            <div class="min-w-0">
                <div class="font-bold text-lg truncate" x-show="sidebarOpen">Web Base</div>
                <div class="text-xs text-slate-500 truncate" x-show="sidebarOpen">
                    {{ auth()->user()->name }} ({{ auth()->user()->employee_id }})
                </div>

                {{-- collapsed state --}}
                <div class="font-bold text-lg" x-show="!sidebarOpen" x-cloak>WB</div>
            </div>

            <button
                type="button"
                class="ml-2 inline-flex items-center justify-center h-9 w-9 rounded-xl hover:bg-slate-100 text-slate-600"
                @click="sidebarOpen = !sidebarOpen"
                :title="sidebarOpen ? 'Collapse sidebar' : 'Expand sidebar'"
            >
                <span x-show="sidebarOpen">⟨</span>
                <span x-show="!sidebarOpen" x-cloak>⟩</span>
            </button>
        </div>

        {{-- Nav --}}
        <div class="flex-1 overflow-y-auto">
            @include('partials.sidebar', [
                'menus' => $menus ?? [],
                'sidebarOpen' => true,   {{-- biar aman kalau partial belum pakai --}}
            ])
        </div>

        {{-- Footer --}}
        <div class="px-3 py-3 border-t border-slate-200 text-xs text-slate-500" x-show="sidebarOpen">
            <div class="flex items-center justify-between">
                <span>© {{ date('Y') }}</span>
                <span class="px-2 py-1 rounded-full bg-slate-100 text-slate-600">v1</span>
            </div>
        </div>
    </aside>

    {{-- Main --}}
    <div class="flex-1 min-w-0">
        {{-- Topbar --}}
        @include('partials.topbar', ['title' => $title ?? 'Dashboard'])

        {{-- Content --}}
        <main class="bg-slate-50 min-h-screen">
            <div class="max-w-7xl mx-auto p-4 sm:p-6">
                @yield('content')
            </div>
        </main>
    </div>

    {{-- Toast global overlay --}}
    @include('partials.toast')

</div>
</body>
</html>
