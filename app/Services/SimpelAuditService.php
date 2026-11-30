<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class SimpelAuditService
{
    /**
     * Catat log audit ke tabel audit_log.
     */
    public static function log(
        string $aksi,
        string $objekTipe,
        ?int $objekId = null,
        ?array $dataSebelum = null,
        ?array $dataSesudah = null,
        ?int $userId = null
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'aksi' => $aksi,
            'objek_tipe' => $objekTipe,
            'objek_id' => $objekId,
            'ip_address' => Request::ip(),
            'user_agent' => substr(Request::userAgent() ?? '', 0, 255),
            'data_sebelum' => $dataSebelum,
            'data_sesudah' => $dataSesudah,
        ]);
    }
}
