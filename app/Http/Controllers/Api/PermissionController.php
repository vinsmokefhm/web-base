<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class PermissionController extends Controller
{
    public function index()
    {
        $permissions = DB::table('permissions')
            ->orderBy('module')
            ->orderBy('code')
            ->get(['id', 'code', 'module', 'label']);

        return response()->json(['data' => $permissions]);
    }
}
