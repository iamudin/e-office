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
        if ($user->is_kadis() || $user->is_kasubag() || $user->is_operator()) {
            return true;
        }
        // Kabid boleh mengirim ulang notifikasi dari disposisinya sendiri (teruskan ke staf).
        $n = $this->notifiable;
        return $n instanceof Disposisi && $user->pejabat && $n->pejabat_id == $user->pejabat->id;
    }

    public function badge(array $options = []): string
    {
        return view('e-office::partials.wa-badge', array_merge(['notif' => $this], $options))->render();
    }
}
