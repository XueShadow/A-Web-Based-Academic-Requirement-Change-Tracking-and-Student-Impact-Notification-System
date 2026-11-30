<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        return AuditLog::with('user:user_id,full_name,role')
            ->when($request->query('entity_type'), fn ($q, $t) => $q->where('entity_type', $t))
            ->when($request->query('entity_id'), fn ($q, $id) => $q->where('entity_id', $id))
            ->orderByDesc('log_id')->paginate(50);
    }
}
