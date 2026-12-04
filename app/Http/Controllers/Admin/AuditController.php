<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Tz;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', AuditLog::class);

        $filters = $request->only(['user_id', 'entity_type', 'from', 'to']);

        $logs = AuditLog::query()
            ->when(! empty($filters['user_id']), fn ($q) => $q->where('user_id', (int) $filters['user_id']))
            ->when(! empty($filters['entity_type']), fn ($q) => $q->where('entity_type', $filters['entity_type']))
            ->when(! empty($filters['from']), fn ($q) => $q->where('created_at', '>=', Tz::startOfDay($filters['from'])))
            ->when(! empty($filters['to']), fn ($q) => $q->where('created_at', '<=', Tz::endOfDay($filters['to'])))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'filters' => $filters,
            'users' => User::orderBy('login')->get(),
            'entities' => AuditLog::query()->distinct()->orderBy('entity_type')->pluck('entity_type'),
        ]);
    }
}
