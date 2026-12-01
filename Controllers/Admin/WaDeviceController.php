<?php

namespace App\Http\Controllers\Plugins\EOffice\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plugins\EOffice\WaGateway;
use App\Models\Plugins\EOffice\WaNotification;
use App\Models\Plugins\EOffice\WaSender;
use Illuminate\Http\Request;

/**
 * Pairing & status perangkat WhatsApp (WA Gateway v5) dari sisi admin.
 * Semua panggilan ke WA Gateway dilakukan server-side agar API Key tidak terekspos ke browser.
 */
class WaDeviceController extends Controller
{
    protected function authorizeAdmin(): void
    {
        if (!auth()->user() || !auth()->user()->isAdmin()) {
            abort(403, 'Akses ditolak');
        }
    }

    public function status()
    {
        $this->authorizeAdmin();
        return response()->json(WaGateway::status());
    }

    /**
     * Buat QR baru untuk scan. Sesi lama yang belum terhubung akan direset terlebih dahulu.
     */
    public function qr()
    {
        $this->authorizeAdmin();

        $current = WaGateway::status();
        if ($current['status'] === 'connected') {
            return response()->json(['status' => 'connected', 'device' => $current]);
        }
        if (in_array($current['status'], ['unconfigured', 'unauthorized', 'error'])) {
            return response()->json(['status' => 'error', 'message' => $current['message']], 422);
        }

        // Sesi ada tapi belum terhubung (connecting/disconnected) → hapus dulu agar QR baru bisa dibuat.
        if (in_array($current['status'], ['connecting', 'disconnected'])) {
            WaGateway::deleteSession();
        }

        $res = WaGateway::startSession();

        // Antisipasi race: sesi masih terdaftar → reset sekali lagi.
        if ($res['status'] === 'error' && ($res['code'] ?? null) === 400 && stripos($res['message'], 'exist') !== false) {
            WaGateway::deleteSession();
            $res = WaGateway::startSession();
        }

        if ($res['status'] === 'error') {
            return response()->json($res, 422);
        }
        return response()->json($res);
    }

    public function logout()
    {
        $this->authorizeAdmin();
        $res = WaGateway::deleteSession();
        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    /**
     * Kirim ulang notifikasi yang gagal / macet dari halaman riwayat admin.
     */
    public function resend($id)
    {
        $this->authorizeAdmin();
        $notif = WaNotification::find($id);
        if (!$notif) {
            return response()->json(['ok' => false, 'message' => 'Data notifikasi tidak ditemukan.'], 404);
        }
        if (!($notif->isFailed() || $notif->isStuck()) || empty($notif->payload)) {
            return response()->json(['ok' => false, 'message' => 'Hanya notifikasi yang gagal / macet yang dapat dikirim ulang.'], 422);
        }

        WaSender::dispatch(array_merge($notif->payload, ['notification_id' => $notif->id]));
        $notif->refresh();

        return response()->json([
            'ok' => !$notif->isFailed(),
            'status' => $notif->status,
            'message' => match ($notif->status) {
                WaNotification::TERKIRIM => 'Notifikasi berhasil dikirim.',
                WaNotification::GAGAL => 'Masih gagal terkirim: ' . $notif->error,
                default => 'Notifikasi dimasukkan ke antrean pengiriman.',
            },
        ]);
    }

    /**
     * Kirim pesan uji ke nomor tertentu (langsung, tanpa antrean).
     */
    public function test(Request $request)
    {
        $this->authorizeAdmin();
        $request->validate(['nomor' => 'required|string|max:20']);

        $res = WaGateway::sendText(
            $request->nomor,
            "✅ Pesan uji notifikasi WhatsApp dari " . config('app.name', 'E-Office') . ".\nWaktu: " . now()->translatedFormat('d F Y H:i')
        );

        return response()->json([
            'ok' => $res['ok'],
            'message' => $res['ok'] ? 'Pesan uji berhasil dikirim ke ' . WaGateway::formatNumber($request->nomor) . '.' : $res['error'],
        ], $res['ok'] ? 200 : 422);
    }
}
