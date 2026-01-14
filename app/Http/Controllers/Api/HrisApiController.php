<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HrisApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HrisApiController extends Controller
{
    protected $hrisService;

    public function __construct(HrisApiService $hrisService)
    {
        $this->hrisService = $hrisService;
    }

    /**
     * Display the main page
     */
    public function index()
    {
        return view('hris.index');
    }

    /**
     * Health check endpoint
     */
    public function health()
    {
        try {
            $result = $this->hrisService->healthCheck();
            return response()->json($result);
        } catch (\Exception $e) {
            Log::error('HRIS Health Check Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'http_code' => 500,
                'error' => $e->getMessage(),
                'data' => null,
            ], 500);
        }
    }

    /**
     * Get karyawan with search and pagination
     */
    public function karyawan(Request $request)
    {
        try {
            $result = $this->hrisService->getKaryawan();

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $result['error'] ?? 'Failed to fetch data',
                    'data' => [],
                    'pagination' => [
                        'current_page' => 1,
                        'per_page' => 50,
                        'total' => 0,
                        'total_pages' => 0,
                        'from' => 0,
                        'to' => 0,
                    ],
                ], $result['http_code'] ?: 500);
            }

            $data = $result['data']['data'] ?? [];
            $search = $request->input('search', '');

            // Filter by search
            if ($search) {
                $data = $this->hrisService->searchKaryawan($data, $search);
                $data = array_values($data);
            }

            // Pagination
            $perPage = (int) $request->input('per_page', 50);
            $page = (int) $request->input('page', 1);
            $total = count($data);
            $totalPages = $total > 0 ? ceil($total / $perPage) : 1;

            // Ensure page is valid
            $page = max(1, min($page, $totalPages));

            $offset = ($page - 1) * $perPage;
            $paginatedData = array_slice($data, $offset, $perPage);

            return response()->json([
                'success' => true,
                'data' => $paginatedData,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => $totalPages,
                    'from' => $total > 0 ? $offset + 1 : 0,
                    'to' => min($offset + $perPage, $total),
                ],
                'search' => $search,
            ]);
        } catch (\Exception $e) {
            Log::error('HRIS Karyawan Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 50,
                    'total' => 0,
                    'total_pages' => 0,
                    'from' => 0,
                    'to' => 0,
                ],
            ], 500);
        }
    }
}
