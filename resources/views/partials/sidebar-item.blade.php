@php
    $level = $level ?? 0;

    $hasChildren = !empty($menu['children']);
    $isHeader = empty($menu['path']) && !$hasChildren;

    $path = $menu['path'] ?? null;
    $path = $path ? trim($path, '/') : null;

    $isActive = $path
        ? request()->is($path) || request()->is($path.'/*')
        : false;

    // active jika ada child yang active (untuk auto-open parent)
    $childActive = false;
    if ($hasChildren) {
        foreach ($menu['children'] as $c) {
            $cp = $c['path'] ?? null;
            $cp = $cp ? trim($cp, '/') : null;
            if ($cp && (request()->is($cp) || request()->is($cp.'/*'))) {
                $childActive = true;
                break;
            }
        }
    }

    $openByDefault = $isActive || $childActive;

    // indent
    $indent = $level * 12;

    // icon (string bebas dari DB; untuk sementara tampilkan sebagai teks kecil)
    $icon = $menu['icon'] ?? null;
@endphp

<li>
    {{-- SECTION HEADER --}}
    @if ($isHeader)
        <div class="px-3 pt-4 pb-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
            {{ $menu['title'] }}
        </div>

        {{-- PARENT MENU (collapsible) --}}
    @elseif ($hasChildren)
        <div x-data="{ open: {{ $openByDefault ? 'true' : 'false' }} }">
            <button
                type="button"
                class="w-full flex items-center justify-between rounded-xl px-3 py-2 text-sm font-medium transition
                       {{ $openByDefault ? 'bg-slate-100 text-slate-900' : 'text-slate-700 hover:bg-slate-100' }}"
                style="margin-left: {{ $indent }}px"
                @click="open = !open"
            >
                <span class="flex items-center gap-2 min-w-0">
                    @if($icon)
                        <span class="text-base">{{ $icon }}</span>
                    @else
                        <span class="text-base">▦</span>
                    @endif
                    <span class="truncate">{{ $menu['title'] }}</span>
                </span>
                <span class="text-xs text-slate-400" x-text="open ? '▾' : '▸'"></span>
            </button>

            <ul x-show="open" x-transition.opacity class="mt-1 space-y-1" style="display:none">
                @foreach ($menu['children'] as $child)
                    @include('partials.sidebar-item', [
                        'menu' => $child,
                        'level' => $level + 1
                    ])
                @endforeach
            </ul>
        </div>

        {{-- CHILD MENU --}}
    @else
        <a href="{{ $menu['path'] ? url($menu['path']) : '#' }}"
           class="flex items-center gap-2 px-3 py-2 rounded-xl text-sm transition
                  {{ $isActive ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
           style="margin-left: {{ $indent }}px"
        >
            <span class="text-xs">•</span>
            <span class="truncate">{{ $menu['title'] }}</span>
        </a>
    @endif
</li>
