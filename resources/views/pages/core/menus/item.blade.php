@php
    $pad = ($level ?? 0) * 16;
@endphp

<li>
    <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3"
         style="margin-left: {{ $pad }}px">
        <div class="flex items-center gap-3">
            <div class="text-sm font-medium">{{ $node['title'] }}</div>
            <div class="text-xs text-slate-500">#{{ $node['id'] }} • sort {{ $node['sort_order'] }}</div>

            @if($node['is_active'])
                <span class="text-xs px-2 py-1 rounded bg-green-100 text-green-700">aktif</span>
            @else
                <span class="text-xs px-2 py-1 rounded bg-red-100 text-red-700">nonaktif</span>
            @endif
        </div>

        <div class="flex gap-2">
            <a href="{{ route('core.menus.edit', $node['id']) }}"
               class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-sm">
                Edit
            </a>

            <form method="POST" action="{{ route('core.menus.toggle', $node['id']) }}">
                @csrf
                <button class="px-3 py-2 rounded-lg bg-slate-900 text-white text-sm">
                    Toggle
                </button>
            </form>

            <form method="POST" action="{{ route('core.menus.delete', $node['id']) }}"
                  onsubmit="return confirm('Hapus menu ini beserta anaknya?')">
                @csrf
                <button class="px-3 py-2 rounded-lg bg-red-600 text-white text-sm">
                    Hapus
                </button>
            </form>
        </div>
    </div>

    @if(!empty($node['children']))
        <ul class="mt-2 space-y-2">
            @foreach($node['children'] as $child)
                @include('pages.core.menus.item', ['node' => $child, 'level' => ($level ?? 0) + 1])
            @endforeach
        </ul>
    @endif
</li>
