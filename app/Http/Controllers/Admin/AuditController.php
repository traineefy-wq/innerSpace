<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'action' => ['nullable', 'string', 'max:60'],
            'actor' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $actor = trim((string) ($data['actor'] ?? ''));
        $actorLike = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $actor).'%';

        $rows = AdminAuditLog::query()->with('actor:id,email')
            ->when($data['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($actor !== '', fn ($q) => $q->whereHas('actor', fn ($u) => $u->whereRaw("email LIKE ? ESCAPE '!'", [$actorLike])))
            ->when($data['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($data['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('admin.audit.index', [
            'rows' => $rows,
            'actions' => AdminAuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'filters' => $data + ['action' => null, 'actor' => null, 'from' => null, 'to' => null],
        ]);
    }
}
