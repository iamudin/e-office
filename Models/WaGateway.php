<?php

namespace App\Models\Plugins\EOffice;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Klien WA Gateway v5 (https://github.com/mimamch/wa-gateway).
 *
 * Semua request memakai header `key` (API key dari dashboard WA Gateway / env KEY).
 * Endpoint yang dipakai:
 *  - GET    /session/{session}        status perangkat
 *  - POST   /session/start            mulai sesi, balasan { "qr": "..." } atau { "data": { "message": "Connected" } }
 *  - DELETE /session/{session}        logout + hapus sesi
 *  - POST   /message/send-text        { session, to, text }
 *  - POST   /message/send-document    { session, to, text, document_url, document_name }
 */
class WaGateway
{
    public static function host(): ?string
    {
        $host = config('e-office.wa_host');
        return $host ? rtrim($host, '/') : null;
    }

    public static function session(): ?string
    {
        return config('e-office.wa_session') ?: null;
    }

    public static function apiKey(): ?string
    {
        return config('e-office.wa_api_key') ?: null;
    }

    public static function configured(): bool
    {
        return self::host() && self::session() && self::apiKey();
    }

    public static function missingConfig(): ?string
    {
        $missing = [];
        if (!self::host()) $missing[] = 'API URL';
        if (!self::apiKey()) $missing[] = 'API Key';
        if (!self::session()) $missing[] = 'Nama Sesi';
        return $missing ? 'WA Gateway belum dikonfigurasi (' . implode(', ', $missing) . ' kosong).' : null;
    }

    protected static function http(int $timeout = 20): PendingRequest
    {
        return Http::withoutVerifying()
            ->baseUrl(self::host())
            ->acceptJson()
            ->asJson()
            ->withHeaders(['key' => self::apiKey()])
            ->connectTimeout(10)
            ->timeout($timeout);
    }

    /**
     * Normalisasi nomor ke format internasional tanpa '+', mis. 6281234567890.
     */
    public static function formatNumber(?string $number): ?string
    {
        $number = preg_replace('/[^0-9]/', '', (string) $number);
        if ($number === '') {
            return null;
        }
        if (str_starts_with($number, '0')) {
            $number = '62' . substr($number, 1);
        } elseif (str_starts_with($number, '8')) {
            $number = '62' . $number;
        }
        return strlen($number) >= 10 && strlen($number) <= 15 ? $number : null;
    }

    /**
     * Status perangkat WA.
     * status: connected | connecting | disconnected | not_found | unconfigured | unauthorized | error
     */
    public static function status(): array
    {
        $base = ['status' => 'error', 'connected' => false, 'name' => null, 'phone' => null, 'last_update' => null, 'message' => null];

        if ($msg = self::missingConfig()) {
            return array_merge($base, ['status' => 'unconfigured', 'message' => $msg]);
        }

        try {
            $res = self::http(10)->get('/session/' . rawurlencode(self::session()));
        } catch (ConnectionException $e) {
            return array_merge($base, ['message' => 'Server WA Gateway tidak dapat dihubungi: ' . $e->getMessage()]);
        } catch (\Throwable $e) {
            return array_merge($base, ['message' => $e->getMessage()]);
        }

        if ($res->status() === 404) {
            return array_merge($base, ['status' => 'not_found', 'message' => 'Sesi "' . self::session() . '" belum dibuat. Silakan scan QR untuk menghubungkan perangkat.']);
        }
        if ($res->status() === 401) {
            return array_merge($base, ['status' => 'unauthorized', 'message' => 'API Key WA Gateway tidak valid.']);
        }
        if (!$res->successful()) {
            return array_merge($base, ['message' => self::errorFromResponse($res)]);
        }

        $data = $res->json('data') ?? [];
        $status = $data['status'] ?? 'disconnected';
        if (($data['connection']['isConnected'] ?? false) === true) {
            $status = 'connected';
        }

        return array_merge($base, [
            'status' => $status,
            'connected' => $status === 'connected',
            'name' => $data['details']['name'] ?? null,
            'phone' => $data['details']['phoneNumber'] ?? null,
            'last_update' => $data['connection']['lastUpdate'] ?? null,
        ]);
    }

    /**
     * Mulai sesi baru dan ambil string QR.
     * Hasil: ['status' => 'qr', 'qr' => '...'] | ['status' => 'connected'] | ['status' => 'error', 'message' => '...']
     */
    public static function startSession(): array
    {
        if ($msg = self::missingConfig()) {
            return ['status' => 'error', 'message' => $msg];
        }

        try {
            $res = self::http(60)->post('/session/start', ['session' => self::session()]);
        } catch (ConnectionException $e) {
            return ['status' => 'error', 'message' => 'Server WA Gateway tidak dapat dihubungi: ' . $e->getMessage()];
        }

        if ($res->successful()) {
            if ($qr = $res->json('qr') ?? $res->json('data.qr')) {
                return ['status' => 'qr', 'qr' => $qr];
            }
            if (stripos((string) $res->json('data.message'), 'connected') !== false) {
                return ['status' => 'connected'];
            }
            return ['status' => 'error', 'message' => 'WA Gateway tidak mengembalikan QR code.'];
        }

        return ['status' => 'error', 'message' => self::errorFromResponse($res), 'code' => $res->status()];
    }

    /**
     * Logout perangkat & hapus sesi di WA Gateway.
     */
    public static function deleteSession(): array
    {
        if ($msg = self::missingConfig()) {
            return ['ok' => false, 'message' => $msg];
        }
        try {
            $res = self::http(20)->delete('/session/' . rawurlencode(self::session()));
        } catch (ConnectionException $e) {
            return ['ok' => false, 'message' => 'Server WA Gateway tidak dapat dihubungi: ' . $e->getMessage()];
        }
        if ($res->successful() || $res->status() === 404) {
            return ['ok' => true, 'message' => 'Sesi WhatsApp telah diputuskan.'];
        }
        return ['ok' => false, 'message' => self::errorFromResponse($res)];
    }

    public static function sendText(?string $to, string $text): array
    {
        return self::send('/message/send-text', $to, ['text' => $text]);
    }

    public static function sendDocument(?string $to, ?string $text, string $documentUrl, string $documentName): array
    {
        if (!preg_match('#^https?://#i', $documentUrl)) {
            return ['ok' => false, 'transient' => false, 'error' => 'URL dokumen harus berupa URL publik (http/https): ' . $documentUrl];
        }
        if (!pathinfo($documentName, PATHINFO_EXTENSION)) {
            $documentName .= '.pdf';
        }
        return self::send('/message/send-document', $to, [
            'text' => (string) $text,
            'document_url' => $documentUrl,
            'document_name' => $documentName,
        ]);
    }

    /**
     * @return array{ok: bool, transient: bool, error: ?string, message_id: ?string}
     */
    protected static function send(string $endpoint, ?string $to, array $body): array
    {
        $result = ['ok' => false, 'transient' => false, 'error' => null, 'message_id' => null];

        if ($msg = self::missingConfig()) {
            return array_merge($result, ['error' => $msg]);
        }

        $number = self::formatNumber($to);
        if (!$number) {
            return array_merge($result, [
                'error' => blank($to) ? 'Nomor WhatsApp penerima belum diisi.' : 'Format nomor WhatsApp penerima tidak valid (' . $to . ').',
            ]);
        }

        try {
            $res = self::http(60)->post($endpoint, array_merge([
                'session' => self::session(),
                'to' => $number,
                'is_group' => false,
            ], $body));
        } catch (ConnectionException $e) {
            return array_merge($result, ['transient' => true, 'error' => 'Server WA Gateway tidak dapat dihubungi: ' . $e->getMessage()]);
        } catch (\Throwable $e) {
            return array_merge($result, ['transient' => true, 'error' => $e->getMessage()]);
        }

        if ($res->successful()) {
            return array_merge($result, ['ok' => true, 'message_id' => $res->json('data.key.id')]);
        }

        return array_merge($result, [
            'error' => self::errorFromResponse($res),
            // 5xx & 429 bisa dicoba ulang otomatis; 4xx (sesi putus, nomor salah, key salah) butuh tindakan.
            'transient' => $res->serverError() || $res->status() === 429,
        ]);
    }

    /**
     * Terjemahkan pesan error WA Gateway ke bahasa Indonesia yang mudah dipahami.
     */
    public static function errorFromResponse(Response $res): string
    {
        $raw = $res->json('message') ?? $res->json('error') ?? $res->json('data.message');
        if (is_array($raw)) {
            $raw = json_encode($raw);
        }
        $raw = trim((string) ($raw ?: $res->body()));
        $raw = mb_strimwidth(strip_tags($raw), 0, 300, '…');
        $lower = strtolower($raw);

        if ($res->status() === 401) {
            return 'API Key WA Gateway tidak valid (401).';
        }
        if (str_contains($lower, 'not connected') || (str_contains($lower, 'session') && str_contains($lower, 'not found'))) {
            return 'Perangkat WhatsApp belum terhubung ke WA Gateway. Admin perlu scan QR di menu Pengaturan WA.';
        }
        if (str_contains($lower, 'not registered') || str_contains($lower, 'not exist') || str_contains($lower, 'not on whatsapp')) {
            return 'Nomor penerima tidak terdaftar di WhatsApp.';
        }
        if ($res->status() === 404) {
            return 'Endpoint WA Gateway tidak ditemukan (404). Periksa API URL & versi WA Gateway.';
        }

        return 'WA Gateway error (' . $res->status() . ')' . ($raw !== '' ? ': ' . $raw : '');
    }
}
