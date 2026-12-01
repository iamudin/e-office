<?php

namespace App\Models\Plugins\EOffice;

use Illuminate\Database\Eloquent\Model;

/**
 * Riwayat & status pengiriman notifikasi WhatsApp.
 */
class WaNotification extends Model
{
    public const ANTRIAN = 'antrian';
    public const TERKIRIM = 'terkirim';
    public const GAGAL = 'gagal';

    protected $table = 'e_office_wa_notifications';

    protected $fillable = [
        'notifiable_type',
        'notifiable_id',
        'context',
        'recipient_name',
        'phone',
        'type',
        'payload',
        'status',
        'error',
        'message_id',
        'attempts',
        'sent_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'sent_at' => 'datetime',
    ];

    public const CONTEXTS = [
        'surat_baru' => 'Surat baru → Kasubag Umum',
        'teruskan_kadis' => 'Paraf → Kepala Dinas',
        'disposisi_kadis' => 'Disposisi Kadis → Pejabat',
        'teruskan_staf' => 'Teruskan Kabid → Staf',
        'lainnya' => 'Lainnya',
    ];

    public function contextLabel(): string
    {
        return self::CONTEXTS[$this->context] ?? ucfirst(str_replace('_', ' ', (string) $this->context));
    }

    /**
     * Surat (Arsip) terkait notifikasi ini, bila ada.
     */
    public function relatedArsip(): ?Arsip
    {
        $n = $this->notifiable;
        if ($n instanceof Arsip) return $n;
        if ($n instanceof Disposisi) return $n->arsip;
        return null;
    }

    public function notifiable()
    {
        return $this->morphTo();
    }

    public function isSent(): bool
    {
        return $this->status === self::TERKIRIM;
    }

    public function isFailed(): bool
    {
        return $this->status === self::GAGAL;
    }

    public function isPending(): bool
    {
        return $this->status === self::ANTRIAN;
    }

    /**
     * Antrean dianggap macet bila lebih dari 10 menit belum diproses (mis. queue worker mati).
     */
    public function isStuck(): bool
    {
        return $this->isPending() && $this->updated_at && $this->updated_at->lt(now()->subMinutes(10));
    }

    /**
     * Apakah user e-office saat ini boleh mengirim ulang notifikasi ini.
     */
    public function canResend($user = null): bool
    {
        $user = $user ?: e_office_user();
        if (!$user || !($this->isFailed() || $this->isStuck()) || empty($this->payload)) {
            return false;
        }
        return self::userCanSend($user, $this->notifiable);
    }

    /**
     * Apakah user boleh mengirim (ulang) notifikasi WA untuk objek ini.
     * Kadis, Kasubag & Operator: semua. Kabid: hanya disposisinya sendiri (teruskan ke staf).
     */
    public static function userCanSend($user, $notifiable): bool
    {
        if (!$user) {
            return false;
        }
        if ($user->is_kadis() || $user->is_kasubag() || $user->is_operator()) {
            return true;
        }
        return $notifiable instanceof Disposisi && $user->pejabat && $notifiable->pejabat_id == $user->pejabat->id;
    }

    public function badge(array $options = []): string
    {
        return view('e-office::partials.wa-badge', array_merge(['notif' => $this], $options))->render();
    }
}
