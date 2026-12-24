<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $action = trim((string) $request->query('action', ''));
        $entityType = trim((string) $request->query('entity_type', ''));

        $query = AuditLog::query()
            ->with('actor:id,name,email')
            ->latest('created_at')
            ->latest('id');

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped): void {
                $q->where('action', 'like', "%{$escaped}%")
                    ->orWhere('entity_type', 'like', "%{$escaped}%")
                    ->orWhere('entity_id', 'like', "%{$escaped}%")
                    ->orWhere('request_id', 'like', "%{$escaped}%")
                    ->orWhereHas('actor', function ($actorQuery) use ($escaped): void {
                        $actorQuery->where('name', 'like', "%{$escaped}%")
                            ->orWhere('email', 'like', "%{$escaped}%");
                    });
            });
        }

        if ($action !== '') {
            $query->where('action', $action);
        }

        if ($entityType !== '') {
            $query->where('entity_type', $entityType);
        }

        $logs = $query->paginate(20)->withQueryString()->through(fn (AuditLog $log): array => [
            'id' => $log->id,
            'action' => $log->action,
            'entity_type' => $log->entity_type,
            'entity_id' => $log->entity_id,
            'request_id' => $log->request_id,
            'actor' => $log->actor ? [
                'id' => $log->actor->id,
                'name' => $log->actor->name,
                'email' => $log->actor->email,
            ] : null,
            'before_snapshot' => $log->before_snapshot ?? null,
            'after_snapshot' => $log->after_snapshot ?? null,
            'created_at' => $log->created_at?->toIso8601String(),
        ]);

        return Inertia::render('Admin/AuditLogs/Index', [
            'logs' => $logs,
            'filters' => [
                'q' => $search,
                'action' => $action,
                'entity_type' => $entityType,
            ],
            'options' => [
                'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
                'entity_types' => AuditLog::query()->distinct()->whereNotNull('entity_type')->orderBy('entity_type')->pluck('entity_type'),
            ],
        ]);
    }
}
