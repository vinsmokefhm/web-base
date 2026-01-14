<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>HRIS API Client - Laravel 12</title>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .header h1 {
            color: #333;
            margin-bottom: 10px;
        }
        .header p {
            color: #666;
        }
        .actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .btn {
            background: white;
            padding: 20px;
            border-radius: 8px;
            color: #333;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.2s, box-shadow 0.2s;
            display: block;
            text-align: center;
            cursor: pointer;
            border: none;
            width: 100%;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .btn-success { border-left: 4px solid #10b981; }
        .btn-primary { border-left: 4px solid #3b82f6; }
        .result-box {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .result-box h2 {
            margin-bottom: 15px;
            color: #333;
        }
        .status {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 15px;
        }
        .status-success {
            background: #d1fae5;
            color: #065f46;
        }
        .status-error {
            background: #fee2e2;
            color: #991b1b;
        }
        .search-box {
            margin: 20px 0;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .search-box input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
        }
        .search-box input:focus {
            outline: none;
            border-color: #3b82f6;
        }
        .search-box button {
            padding: 12px 25px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .search-box button:hover {
            background: #2563eb;
        }
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin: 20px 0;
            flex-wrap: wrap;
        }
        .pagination button {
            padding: 8px 15px;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }
        .pagination button:hover:not(:disabled) {
            background: #f3f4f6;
            border-color: #3b82f6;
        }
        .pagination button.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        .pagination button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .stats {
            text-align: center;
            color: #6b7280;
            font-size: 14px;
            margin: 10px 0;
        }
        .table-responsive {
            overflow-x: auto;
            margin-top: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            white-space: nowrap;
        }
        th {
            background: #f3f4f6;
            font-weight: 600;
            color: #374151;
            position: sticky;
            top: 0;
        }
        tr:hover {
            background: #f9fafb;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 15px 0;
        }
        .info-item {
            background: #f8fafc;
            padding: 15px;
            border-radius: 6px;
            border-left: 3px solid #3b82f6;
        }
        .info-item strong {
            display: block;
            color: #64748b;
            font-size: 12px;
            margin-bottom: 5px;
        }
        .info-item span {
            color: #1e293b;
            font-size: 16px;
            font-weight: 600;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }
        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }
        .loading {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
<div class="container" x-data="hrisApp()">
    <div class="header">
        <h1>🔌 HRIS API Client - Laravel 12</h1>
        <p>Mengambil data karyawan aktif dari IT-SVR (192.168.50.153)</p>
    </div>

    <div class="actions">
        <button @click="loadHealth()" class="btn btn-success">
            <h3>🏥 Health Check</h3>
            <p>Cek status API & koneksi database</p>
        </button>
        <button @click="loadKaryawan()" class="btn btn-primary">
            <h3>👥 Data Karyawan Aktif</h3>
            <p>Karyawan dengan status pekerjaan aktif</p>
        </button>
    </div>

    <!-- Loading -->
    <div x-show="loading" class="result-box">
        <div class="loading">
            <p>⏳ Loading...</p>
        </div>
    </div>

    <!-- Error -->
    <div x-show="error" class="result-box">
        <div class="error" x-text="error"></div>
    </div>

    <!-- Health Check Result -->
    <div x-show="healthData && !loading" class="result-box">
        <h2>📊 Health Check Result</h2>
        <div class="status status-success">
            <span x-text="'HTTP ' + (healthData?.http_code || 200) + ' - SUCCESS'"></span>
        </div>

        <div class="info-grid">
            <div class="info-item">
                <strong>Service</strong>
                <span x-text="healthData?.data?.service || 'N/A'"></span>
            </div>
            <div class="info-item">
                <strong>DB Connected</strong>
                <span x-text="healthData?.data?.db_connected ? '✅ Yes' : '❌ No'"></span>
            </div>
            <div class="info-item">
                <strong>DB Host</strong>
                <span x-text="healthData?.data?.db_host || 'N/A'"></span>
            </div>
            <div class="info-item">
                <strong>DB Name</strong>
                <span x-text="healthData?.data?.db_name || 'N/A'"></span>
            </div>
            <div class="info-item">
                <strong>Karyawan Aktif</strong>
                <span x-text="(healthData?.data?.karyawan_aktif || 0).toLocaleString()"></span>
            </div>
            <div class="info-item">
                <strong>Server Time</strong>
                <span x-text="healthData?.data?.server_time || 'N/A'"></span>
            </div>
        </div>
    </div>

    <!-- Karyawan Data -->
    <div x-show="karyawanData && !loading" class="result-box">
        <h2>📊 Data Karyawan</h2>
        <div class="status status-success">
            <span>SUCCESS</span>
        </div>

        <!-- Search -->
        <div class="search-box">
            <input
                type="text"
                x-model="search"
                @keyup.enter="searchKaryawan()"
                placeholder="🔍 Cari berdasarkan Nama, NIK, Section, Departemen..."
            >
            <button @click="searchKaryawan()">Cari</button>
            <button @click="clearSearch()" x-show="search" style="background: #6b7280;">Clear</button>
        </div>

        <!-- Stats -->
        <div class="stats">
            <template x-if="search">
                    <span>
                        Menampilkan <strong x-text="pagination.total.toLocaleString()"></strong> hasil
                        (Filter: "<strong x-text="search"></strong>")
                    </span>
            </template>
            <template x-if="!search">
                <span>Total <strong x-text="pagination.total.toLocaleString()"></strong> karyawan aktif</span>
            </template>
            <span> | Halaman <strong x-text="pagination.current_page"></strong> dari <strong x-text="pagination.total_pages"></strong></span>
        </div>

        <!-- Pagination Top -->
        <div class="pagination">
            <button @click="goToPage(1)" :disabled="pagination.current_page === 1">« First</button>
            <button @click="goToPage(pagination.current_page - 1)" :disabled="pagination.current_page === 1">‹ Prev</button>

            <template x-for="page in visiblePages()" :key="page">
                <button
                    @click="goToPage(page)"
                    :class="{ 'active': page === pagination.current_page }"
                    x-text="page"
                ></button>
            </template>

            <button @click="goToPage(pagination.current_page + 1)" :disabled="pagination.current_page === pagination.total_pages">Next ›</button>
            <button @click="goToPage(pagination.total_pages)" :disabled="pagination.current_page === pagination.total_pages">Last »</button>
        </div>

        <!-- Table -->
        <div class="table-responsive">
            <table>
                <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>NIK</th>
                    <th>Kode Section</th>
                    <th>Nama Dept</th>
                    <th>Num Dept</th>
                    <th>Status Karyawan</th>
                    <th>Status Pekerjaan</th>
                </tr>
                </thead>
                <tbody>
                <template x-if="karyawanData.length === 0">
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 30px; color: #6b7280;">
                            <span x-text="search ? 'Tidak ada data yang sesuai dengan pencarian.' : 'Tidak ada data.'"></span>
                        </td>
                    </tr>
                </template>
                <template x-for="(row, index) in karyawanData" :key="index">
                    <tr>
                        <td x-text="pagination.from + index"></td>
                        <td x-text="row.nama || '-'"></td>
                        <td x-text="row.nik || '-'"></td>
                        <td x-text="row.kd_section || '-'"></td>
                        <td x-text="row.nm_dept || '-'"></td>
                        <td x-text="row.num_dept || '-'"></td>
                        <td>
                                    <span
                                        class="badge"
                                        :class="row.sts_kryn == '1' ? 'badge-success' : 'badge-warning'"
                                        x-text="row.sts_kryn || '-'"
                                    ></span>
                        </td>
                        <td>
                                    <span
                                        class="badge badge-success"
                                        x-text="row.sts_pekerjaan || '-'"
                                    ></span>
                        </td>
                    </tr>
                </template>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bottom -->
        <div class="pagination">
            <button @click="goToPage(1)" :disabled="pagination.current_page === 1">« First</button>
            <button @click="goToPage(pagination.current_page - 1)" :disabled="pagination.current_page === 1">‹ Prev</button>

            <template x-for="page in visiblePages()" :key="page">
                <button
                    @click="goToPage(page)"
                    :class="{ 'active': page === pagination.current_page }"
                    x-text="page"
                ></button>
            </template>

            <button @click="goToPage(pagination.current_page + 1)" :disabled="pagination.current_page === pagination.total_pages">Next ›</button>
            <button @click="goToPage(pagination.total_pages)" :disabled="pagination.current_page === pagination.total_pages">Last »</button>
        </div>
    </div>
</div>

<script>
    function hrisApp() {
        return {
            loading: false,
            error: null,
            healthData: null,
            karyawanData: null,
            search: '',
            pagination: {
                current_page: 1,
                per_page: 50,
                total: 0,
                total_pages: 1,
                from: 0,
                to: 0,
            },

            async loadHealth() {
                this.reset();
                this.loading = true;

                try {
                    const response = await fetch('{{ route("hris.health") }}');
                    const data = await response.json();
                    this.healthData = data;
                } catch (err) {
                    this.error = 'Error: ' + err.message;
                } finally {
                    this.loading = false;
                }
            },

            async loadKaryawan(page = 1) {
                this.loading = true;
                this.error = null;
                this.healthData = null;

                try {
                    const params = new URLSearchParams({
                        page: page,
                        per_page: this.pagination.per_page,
                        search: this.search,
                    });

                    const response = await fetch('{{ route("hris.karyawan") }}?' + params);
                    const result = await response.json();

                    if (result.success) {
                        this.karyawanData = result.data;
                        this.pagination = result.pagination;
                    } else {
                        this.error = 'Failed to load data: ' + (result.error || 'Unknown error');
                    }
                } catch (err) {
                    this.error = 'Error: ' + err.message;
                } finally {
                    this.loading = false;
                }
            },

            searchKaryawan() {
                this.loadKaryawan(1);
            },

            clearSearch() {
                this.search = '';
                this.loadKaryawan(1);
            },

            goToPage(page) {
                if (page >= 1 && page <= this.pagination.total_pages) {
                    this.loadKaryawan(page);
                }
            },

            visiblePages() {
                const current = this.pagination.current_page;
                const total = this.pagination.total_pages;
                const delta = 2;
                const pages = [];

                const start = Math.max(1, current - delta);
                const end = Math.min(total, current + delta);

                for (let i = start; i <= end; i++) {
                    pages.push(i);
                }

                return pages;
            },

            reset() {
                this.healthData = null;
                this.karyawanData = null;
                this.error = null;
                this.search = '';
            }
        }
    }
</script>
</body>
</html>
