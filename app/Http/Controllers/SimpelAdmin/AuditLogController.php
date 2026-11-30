<?php

namespace App\Http\Controllers\SimpelAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user');

        if ($request->filled('user_id') && $request->user_id !== 'semua') {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('aksi') && $request->aksi !== 'semua') {
            $query->where('aksi', $request->aksi);
        }

        if ($request->filled('objek_tipe') && $request->objek_tipe !== 'semua') {
            $query->where('objek_tipe', $request->objek_tipe);
        }

        if ($request->filled('tanggal_dari')) {
            $query->whereDate('created_at', '>=', $request->tanggal_dari);
        }

        if ($request->filled('tanggal_sampai')) {
            $query->whereDate('created_at', '<=', $request->tanggal_sampai);
        }

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('aksi', 'like', "%{$search}%")
                    ->orWhere('objek_tipe', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        $logs = $query->orderByDesc('created_at')->paginate(25)->withQueryString();

        $users = User::whereIn('role', User::SIMPEL_ROLES)->orderBy('name')->get();
        $aksiList = AuditLog::select('aksi')->distinct()->pluck('aksi');
        $objekTipeList = AuditLog::select('objek_tipe')->distinct()->pluck('objek_tipe');

        return view('simpel-admin.audit.index', compact('logs', 'users', 'aksiList', 'objekTipeList'));
    }
}
