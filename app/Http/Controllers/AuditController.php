<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuditController
{
    public function index(): View
    {
        $user = auth()->user();
        $query = DB::table('audit_logs')
            ->leftJoin('users as actors', 'actors.id', '=', 'audit_logs.actor_user_id')
            ->select([
                'audit_logs.*',
                'actors.name as actor_name',
                'actors.email as actor_email',
            ]);

        // Administrators can see the full application log; other roles only see their own actions.
        if (($user->role ?? '') !== 'admin') {
            $query->where('audit_logs.actor_user_id', $user->id);
        }

        $logs = $query->orderByDesc('audit_logs.created_at')->paginate(40);
        $timezone = $user->timezone ?: 'America/Lima';

        return view('audit.index', compact('logs', 'timezone'));
    }
}
