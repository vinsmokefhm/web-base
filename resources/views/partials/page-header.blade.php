@props([
  'title' => 'Title',
  'subtitle' => null,
  'actions' => null,
])

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
    <div>
        <h1 class="text-lg font-semibold text-slate-900">{{ $title }}</h1>
        @if($subtitle)
            <p class="text-sm text-slate-500 mt-0.5">{{ $subtitle }}</p>
        @endif
    </div>

    @if($actions)
        <div class="flex items-center gap-2">
            {{ isset($actions) ? $actions->render() : '' }}
        </div>
    @endif
</div>
