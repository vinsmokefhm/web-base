<div
    x-show="confirm.open"
    x-transition.opacity
    class="fixed inset-0 z-50 flex items-center justify-center"
    style="display:none"
>
    <div class="absolute inset-0 bg-black/40" @click="confirm.open=false"></div>

    <div class="relative bg-white rounded-2xl shadow-xl border border-slate-200 w-[92vw] max-w-lg p-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <div class="text-base font-semibold text-slate-900" x-text="confirm.title"></div>
                <div class="text-sm text-slate-600 mt-1" x-text="confirm.message"></div>
                <template x-if="confirm.hint">
                    <div class="text-xs text-slate-500 mt-2" x-text="confirm.hint"></div>
                </template>
            </div>
            <button class="text-slate-400 hover:text-slate-700" @click="confirm.open=false" aria-label="Close">✕</button>
        </div>

        <div class="mt-5 flex justify-end gap-2">
            <button class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50"
                    @click="confirm.open=false">
                Batal
            </button>
            <button class="px-4 py-2 rounded-xl bg-slate-900 text-white hover:bg-slate-800"
                    @click="document.getElementById(confirm.formId).submit()">
                Ya, Lanjut
            </button>
        </div>
    </div>
</div>
