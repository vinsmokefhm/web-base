<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HrisApiService
{
    protected $baseUrl;
    protected $apiKey;
    protected $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('hris.api_url'), '/');
        $this->apiKey = config('hris.api_key');
        $this->timeout = config('hris.timeout', 30);
    }

    /**
     * Health check API
     */
    public function healthCheck(): array
    {
        return $this->get('/health');
    }

    /**
     * Get all active karyawan
     */
    public function getKaryawan(): array
    {
        return $this->get('/karyawan');
    }

    /**
     * Generic GET request
     */
    protected function get(string $endpoint): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'X-API-KEY' => $this->apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->get($this->baseUrl . $endpoint);

            return [
                'success' => $response->successful(),
                'http_code' => $response->status(),
                'data' => $response->json(),
                'error' => $response->failed() ? $response->body() : null,
            ];
        } catch (\Exception $e) {
            Log::error('HRIS API Error: ' . $e->getMessage());

            return [
                'success' => false,
                'http_code' => 0,
                'data' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Search karyawan by keyword
     */
    public function searchKaryawan(array $data, string $keyword): array
    {
        if (empty($keyword)) {
            return $data;
        }

        return array_filter($data, function($row) use ($keyword) {
            $search = strtolower($keyword);
            return (
                (isset($row['nama']) && stripos($row['nama'], $keyword) !== false) ||
                (isset($row['nik']) && stripos($row['nik'], $keyword) !== false) ||
                (isset($row['kd_section']) && stripos($row['kd_section'], $keyword) !== false) ||
                (isset($row['nm_dept']) && stripos($row['nm_dept'], $keyword) !== false) ||
                (isset($row['num_dept']) && stripos($row['num_dept'], $keyword) !== false)
            );
        });
    }
}
