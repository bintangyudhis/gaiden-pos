<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $logs = ActivityLog::with(['user:id,name', 'outlet:id,name'])
            ->when($request->input('user_id'), fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->input('action'), fn ($q, $action) => $q->where('action', $action))
            ->when($request->input('dari'), fn ($q, $dari) => $q->whereDate('created_at', '>=', $dari))
            ->when($request->input('sampai'), fn ($q, $sampai) => $q->whereDate('created_at', '<=', $sampai))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Log/Index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'actions' => ActivityLog::distinct()->orderBy('action')->pluck('action'),
            'filters' => [
                'user_id' => $request->input('user_id'),
                'action' => $request->input('action'),
                'dari' => $request->input('dari'),
                'sampai' => $request->input('sampai'),
            ],
        ]);
    }
}
