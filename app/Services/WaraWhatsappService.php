<?php

namespace App\Services;

use App\Models\NotifikasiLog;
use App\Models\Pengaturan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WaraWhatsappService
{
    /**
     * Normalisasi nomor HP ke format standar internasional Indonesia tanpa tanda + (contoh: 6285755555091)
     * sesuai spesifikasi koleksi Postman WARA Ponorogo.
     */
    public static function normalizePhone(?string $rawPhone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $rawPhone);
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    public static function resolveBaseUrl(): string
    {
        $fromDb = Pengaturan::get('wara_base_url');
        $url = trim((string) ($fromDb ?: config('services.wara.base_url', 'https://rakaca.ponorogo.go.id')));

        return rtrim($url ?: 'https://rakaca.ponorogo.go.id', '/');
    }

    public static function resolveToken(): string
    {
        $fromDb = Pengaturan::get('wara_api_token');
        $token = trim((string) ($fromDb ?: config('services.wara.token', '')));

        return $token;
    }

    /**
     * Kirim pesan WhatsApp melalui endpoint POST {base_url}/api/v1/wara/send
     * dengan Bearer Token dan purpose="notification" (tetap), serta catat ke notifikasi_log.
     */
    public static function sendAndLog(
        ?string $rawPhone,
        string $message,
        string $jenis,
        ?int $permohonanId = null,
        ?int $actorUserId = null
    ): NotifikasiLog {
        $to = self::normalizePhone($rawPhone);
        $userId = $actorUserId ?? Auth::id();

        $log = NotifikasiLog::create([
            'permohonan_id' => $permohonanId,
            'tujuan' => $to !== '' ? $to : (string) ($rawPhone ?: '-'),
            'kanal' => 'whatsapp',
            'provider' => 'wara',
            'jenis' => $jenis,
            'isi' => $message,
            'status' => 'antri',
            'dikirim_oleh' => $userId,
        ]);

        return self::dispatchLog($log, $to);
    }

    /**
     * Kirim ulang (retry) log pesan WhatsApp yang sebelumnya gagal atau masih antri.
     */
    public static function retry(NotifikasiLog $log, ?int $actorUserId = null): NotifikasiLog
    {
        $to = self::normalizePhone($log->tujuan);
        $log->update([
            'tujuan' => $to !== '' ? $to : $log->tujuan,
            'status' => 'antri',
            'pesan_galat' => null,
            'dikirim_oleh' => $actorUserId ?? Auth::id(),
        ]);

        return self::dispatchLog($log, $to);
    }

    protected static function dispatchLog(NotifikasiLog $log, string $normalizedPhone): NotifikasiLog
    {
        if ($normalizedPhone === '' || strlen($normalizedPhone) < 9) {
            $log->update([
                'status' => 'gagal',
                'http_status' => 422,
                'pesan_galat' => 'Nomor WhatsApp tujuan kosong atau format tidak valid.',
            ]);

            return $log->fresh();
        }

        $token = self::resolveToken();
        if ($token === '') {
            $log->update([
                'status' => 'gagal',
                'http_status' => 401,
                'pesan_galat' => 'Token Bearer WARA API belum dikonfigurasi (WARA_API_TOKEN).',
            ]);

            return $log->fresh();
        }

        $endpoint = self::resolveBaseUrl() . '/api/v1/wara/send';

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->asJson()
                ->timeout(8)
                ->post($endpoint, [
                    'to' => $normalizedPhone,
                    'message' => $log->isi,
                    'purpose' => 'notification',
                ]);

            $bodyStr = Str::limit((string) $response->body(), 2000, '...');

            if ($response->successful()) {
                $log->update([
                    'status' => 'terkirim',
                    'http_status' => $response->status(),
                    'pesan_galat' => null,
                    'response_body' => $bodyStr,
                    'dikirim_at' => now(),
                ]);
            } else {
                $json = $response->json();
                $apiMsg = is_array($json)
                    ? ($json['message'] ?? $json['error'] ?? $response->body())
                    : $response->body();

                $log->update([
                    'status' => 'gagal',
                    'http_status' => $response->status(),
                    'pesan_galat' => Str::limit("HTTP {$response->status()}: " . trim((string) $apiMsg), 250, '...'),
                    'response_body' => $bodyStr,
                ]);
            }
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'gagal',
                'http_status' => null,
                'pesan_galat' => Str::limit('Koneksi ke server WARA gagal: ' . $e->getMessage(), 250, '...'),
            ]);
        }

        return $log->fresh();
    }
}
