<form method="GET" class="flex gap-2">
    <input name="q" value="{{ $q ?? '' }}" placeholder="Cari NIK / Nama..."
           class="w-80 max-w-[75vw] px-3 py-2 rounded-xl border border-slate-200 bg-white focus:outline-none focus:ring-2 focus:ring-slate-200" />
    <button class="px-4 py-2 rounded-xl bg-slate-900 text-white hover:bg-slate-800">
        Cari
    </button>
</form>

<a href="{{ route('core.users.create') }}"
   class="px-4 py-2 rounded-xl bg-blue-600 text-white hover:bg-blue-500">
    + Tambah User
</a>
