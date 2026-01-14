@extends('layouts.app')

@section('content')
    @if ($errors->any())
        <div class="mb-4 p-3 rounded-lg bg-red-100 text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Alert jika gagal load data karyawan --}}
    @if(isset($karyawanError))
        <div class="mb-4 p-3 rounded-lg bg-yellow-100 text-yellow-800">
            <strong>⚠️ Peringatan:</strong> {{ $karyawanError }}
            <br><small>Anda masih bisa input manual NIK dan Nama.</small>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 max-w-xl">
        <div class="text-lg font-semibold mb-4">Tambah User</div>

        <form method="POST" action="{{ route('core.users.store') }}" class="space-y-4" id="formCreateUser">
            @csrf

            {{-- Pilih Karyawan dari HRIS (jika data tersedia) --}}
            @if(count($karyawan) > 0)
                <div>
                    <label class="text-sm text-slate-600 block mb-1">
                        Pilih Karyawan dari HRIS
                    </label>
                    <select id="karyawan_select"
                            class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white"
                            style="width: 100%">
                        <option value="">-- Cari Nama atau NIK Karyawan --</option>
                        @foreach($karyawan as $k)
                            <option
                                value="{{ $k['nik'] }}"
                                data-nik="{{ $k['nik'] }}"
                                data-nama="{{ $k['nama'] }}"
                                {{ old('employee_id') == $k['nik'] ? 'selected' : '' }}
                            >
                                {{ $k['nama'] }} - {{ $k['nik'] }} ({{ $k['nm_dept'] ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                    <div class="text-xs text-slate-500 mt-1">
                        Data dari HRIS IT-SVR • Total: {{ count($karyawan) }} karyawan aktif
                    </div>
                </div>

                <div class="border-t border-slate-200 pt-3">
                    <div class="text-xs text-slate-500 mb-2">Atau input manual di bawah:</div>
                </div>
            @endif

            {{-- NIK (employee_id) --}}
            <div>
                <label class="text-sm text-slate-600 block mb-1">
                    NIK (employee_id) <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="employee_id"
                    name="employee_id"
                    value="{{ old('employee_id') }}"
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white"
                    required
                    {{ count($karyawan) > 0 ? 'readonly' : '' }}
                />
                @if(count($karyawan) > 0)
                    <div class="text-xs text-slate-500 mt-1">Auto-filled dari pilihan karyawan</div>
                @endif
            </div>

            {{-- Nama --}}
            <div>
                <label class="text-sm text-slate-600 block mb-1">
                    Nama <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white"
                    required
                    {{ count($karyawan) > 0 ? 'readonly' : '' }}
                />
                @if(count($karyawan) > 0)
                    <div class="text-xs text-slate-500 mt-1">Auto-filled dari pilihan karyawan</div>
                @endif
            </div>

            {{-- Aktif Checkbox --}}
            <div class="flex items-center gap-2">
                <input type="checkbox" name="is_active" value="1"
                       {{ old('is_active', true) ? 'checked' : '' }}
                       class="rounded">
                <label class="text-sm text-slate-600">Aktif</label>
            </div>

            {{-- Roles Multi Select --}}
            <div>
                <label class="text-sm text-slate-600 block mb-1">
                    Roles (multi select) <span class="text-red-500">*</span>
                </label>
                <select
                    name="role_ids[]"
                    id="role_ids"
                    multiple
                    class="w-full"
                    style="width: 100%"
                    required
                >
                    @foreach($roles as $r)
                        <option
                            value="{{ $r->id }}"
                            {{ in_array($r->id, old('role_ids', [])) ? 'selected' : '' }}
                        >
                            {{ $r->name }}{{ $r->label ? " ({$r->label})" : "" }}
                        </option>
                    @endforeach
                </select>
                <div class="text-xs text-slate-500 mt-1">
                    Tekan <kbd class="px-1 py-0.5 bg-slate-100 border border-slate-300 rounded text-xs">Ctrl</kbd>
                    untuk memilih lebih dari satu
                </div>
            </div>

            {{-- Info Password Default --}}
            <div class="p-3 rounded-lg bg-blue-50 border border-blue-200">
                <div class="text-sm text-blue-800">
                    <strong>ℹ️ Password Default:</strong> <code class="px-2 py-1 bg-white rounded">system</code>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 text-white hover:bg-slate-800">
                    Simpan
                </button>
                <a href="{{ route('core.users.index') }}"
                   class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50">
                    Kembali
                </a>
            </div>
        </form>
    </div>

    {{-- Select2 CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    {{-- Custom CSS untuk Select2 dengan Tailwind style --}}
    <style>
        /* Override Select2 styles to match Tailwind */
        .select2-container--default .select2-selection--single {
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            height: 42px;
            padding: 0.5rem 0.75rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 26px;
            color: #1e293b;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px;
        }

        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #3b82f6;
        }

        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: #3b82f6;
        }

        .select2-dropdown {
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
        }

        .select2-search--dropdown .select2-search__field {
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.5rem;
        }

        .select2-search--dropdown .select2-search__field:focus {
            border-color: #3b82f6;
            outline: none;
        }

        /* Select2 Multiple */
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            min-height: 42px;
            padding: 0.25rem;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #1e293b;
            border: none;
            border-radius: 0.375rem;
            color: white;
            padding: 0.25rem 0.5rem;
            margin: 0.25rem;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            color: white;
            margin-right: 0.25rem;
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            color: #ef4444;
        }
    </style>

    {{-- jQuery (required for Select2) --}}
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    {{-- Select2 JS --}}
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    {{-- JavaScript untuk Auto-fill dengan Select2 --}}
    <script>
        $(document).ready(function() {
            // Initialize Select2 untuk dropdown karyawan
            $('#karyawan_select').select2({
                placeholder: '🔍 Cari Nama atau NIK Karyawan...',
                allowClear: true,
                width: '100%',
                language: {
                    noResults: function() {
                        return "Tidak ditemukan";
                    },
                    searching: function() {
                        return "Mencari...";
                    }
                }
            });

            // Initialize Select2 untuk roles (multiple)
            $('#role_ids').select2({
                placeholder: 'Pilih Roles',
                allowClear: true,
                width: '100%',
                closeOnSelect: false
            });

            // Event listener untuk Select2 karyawan
            $('#karyawan_select').on('select2:select', function(e) {
                const selectedOption = e.params.data.element;
                const nik = $(selectedOption).data('nik');
                const nama = $(selectedOption).data('nama');

                // Set NIK dan Nama
                $('#employee_id').val(nik);
                $('#name').val(nama);
            });

            // Event listener untuk clear selection
            $('#karyawan_select').on('select2:clear', function() {
                $('#employee_id').val('');
                $('#name').val('');
            });

            // Trigger jika ada old value (untuk error validation)
            const initialValue = $('#karyawan_select').val();
            if (initialValue) {
                const selectedOption = $('#karyawan_select option:selected');
                const nik = selectedOption.data('nik');
                const nama = selectedOption.data('nama');

                $('#employee_id').val(nik);
                $('#name').val(nama);
            }
        });
    </script>
@endsection
