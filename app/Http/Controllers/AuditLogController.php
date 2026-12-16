<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\StaffMember;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $staffLink = StaffMember::where('user_id', $user->id)->orWhere('email', $user->email)->first();
        $ownerId = $staffLink ? $staffLink->owner_id : $user->id;

        $search = trim((string) $request->query('q', ''));

        $logs = AuditLog::where('owner_id', $ownerId)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('what', 'like', "%{$search}%")
                        ->orWhere('detail', 'like', "%{$search}%")
                        ->orWhere('who', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->get();

        return view('audit-logs.index', [
            'logs' => $logs,
            'search' => $search,
        ]);
    }
}