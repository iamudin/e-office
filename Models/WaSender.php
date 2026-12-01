<?php

namespace App\Models\Plugins\EOffice;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Job pengiriman WhatsApp via WA Gateway v5.
 *
 * Data yang didukung:
 *  - to, text                       (wajib)
 *  - type = 'file', document_url, document_name   (kirim dokumen)
 *  - notifiable  => Model           (opsional; objek yang dicatat statusnya, mis. Disposisi/Arsip)
 *  - context     => string          (opsional; tahap alur, mis. disposisi_kadis)
 *  - recipient   => string          (opsional; nama penerima untuk ditampilkan)
 *  - notification_id => int         (opsional; kirim ulang memakai catatan yang sudah ada)
 */
class WaSender implements ShouldQueue
{
    use Queueable;

    public const MAX_ATTEMPTS = 3;

    public $tries = self::MAX_ATTEMPTS;
    public $timeout = 90;

    protected $data;
    protected $notificationId;

    public function __construct($data)
    {
        $notifiable = $data['notifiable'] ?? null;
        unset($data['notifiable']);

        $this->notificationId = $data['notification_id'] ?? null;
        unset($data['notification_id']);
        $this->data = $data;

        try {
            if ($this->notificationId) {
                WaNotification::whereKey($this->notificationId)->update([
                    'status' => WaNotification::ANTRIAN,
                    'error' => null,
                    'attempts' => 0,
                ]);
            } else {
                $notif = WaNotification::create([
                    'notifiable_type' => $notifiable instanceof Model ? $notifiable->getMorphClass() : null,
                    'notifiable_id' => $notifiable instanceof Model ? (string) $notifiable->getKey() : null,
                    'context' => $data['context'] ?? 'lainnya',
                    'recipient_name' => $data['recipient'] ?? null,
                    'phone' => WaGateway::formatNumber($data['to'] ?? null) ?? ($data['to'] ?? null),
                    'type' => ($data['type'] ?? null) === 'file' ? 'file' : 'text',
                    'payload' => $data,
                    'status' => WaNotification::ANTRIAN,
                ]);
                $this->notificationId = $notif->id;
            }
        } catch (\Throwable $e) {
            // Tabel log belum dimigrasi: tetap kirim tanpa pencatatan.
            Log::warning('WA notification log gagal dibuat: ' . $e->getMessage());
            $this->notificationId = null;
        }
    }

    public function handle(): void
    {
        $notif = $this->notificationId ? WaNotification::find($this->notificationId) : null;
        $attempt = $notif ? $notif->attempts + 1 : $this->attempts();
        $notif?->update(['attempts' => $attempt]);

        try {
            $result = ($this->data['type'] ?? null) === 'file'
                ? WaGateway::sendDocument(
                    $this->data['to'] ?? null,
                    $this->data['text'] ?? '',
                    (string) ($this->data['document_url'] ?? ''),
                    (string) ($this->data['document_name'] ?? 'dokumen.pdf')
                )
                : WaGateway::sendText($this->data['to'] ?? null, (string) ($this->data['text'] ?? ''));
        } catch (\Throwable $e) {
            $result = ['ok' => false, 'transient' => true, 'error' => $e->getMessage(), 'message_id' => null];
        }

        if ($result['ok']) {
            $notif?->update([
                'status' => WaNotification::TERKIRIM,
                'error' => null,
                'message_id' => $result['message_id'],
                'sent_at' => now(),
            ]);
            return;
        }

        $canRetry = $result['transient']
            && $this->job
            && $this->job->getConnectionName() !== 'sync'
            && $this->attempts() < self::MAX_ATTEMPTS;

        if ($canRetry) {
            $notif?->update([
                'status' => WaNotification::ANTRIAN,
                'error' => 'Percobaan ke-' . $attempt . ' gagal: ' . $result['error'] . ' — akan dicoba ulang otomatis.',
            ]);
            $this->release(60 * $this->attempts());
            return;
        }

        $notif?->update([
            'status' => WaNotification::GAGAL,
            'error' => $result['error'] ?: 'Gagal mengirim pesan WhatsApp (alasan tidak diketahui).',
        ]);
        Log::warning('WA notifikasi gagal', ['to' => $this->data['to'] ?? null, 'error' => $result['error']]);
    }

    /**
     * Dipanggil Laravel bila job gagal di luar kendali handle() (timeout, worker mati, dll).
     */
    public function failed(?\Throwable $e): void
    {
        if ($this->notificationId) {
            WaNotification::whereKey($this->notificationId)
                ->where('status', '!=', WaNotification::TERKIRIM)
                ->update([
                    'status' => WaNotification::GAGAL,
                    'error' => 'Job pengiriman gagal: ' . ($e?->getMessage() ?: 'timeout / worker berhenti'),
                ]);
        }
    }
}
