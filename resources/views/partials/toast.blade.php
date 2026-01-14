@if (session('success') || session('error') || $errors->any())
    @php
        $type = session('success') ? 'success' : 'error';
        $msg  = session('success') ?? session('error') ?? ($errors->first() ?? 'Terjadi kesalahan');
    @endphp

    <div
        x-data="{ show: true }"
        x-init="setTimeout(() => show = false, 3500)"
        x-show="show"
        x-transition.opacity.duration.200ms
        class="fixed top-4 right-4 z-50 w-[92vw] sm:w-[420px]"
    >
        <div class="rounded-xl border bg-white shadow-lg p-4 flex gap-3"
             @if($type === 'success') class="border-emerald-200" @else class="border-rose-200" @endif>
            <div class="mt-0.5">
                <div class="h-9 w-9 rounded-full flex items-center justify-center
          @if($type === 'success') bg-emerald-50 text-emerald-700 @else bg-rose-50 text-rose-700 @endif">
          <span class="text-base font-bold">
            @if($type === 'success') ✓ @else ! @endif
          </span>
                </div>
            </div>

            <div class="flex-1">
                <div class="font-semibold text-slate-900">
                    @if($type === 'success') Berhasil @else Gagal @endif
                </div>
                <div class="text-sm text-slate-600 mt-0.5">
                    {{ $msg }}
                </div>
            </div>

            <button
                type="button"
                class="text-slate-400 hover:text-slate-700 transition"
                @click="show = false"
                aria-label="Close"
                title="Close"
            >
                ✕
            </button>
        </div>
    </div>
@endif
