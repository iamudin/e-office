{{--
    Badge status notifikasi WhatsApp.
    Variabel:
      $notif   : App\Models\Plugins\EOffice\WaNotification|null
      $model   : (opsional) Arsip|Disposisi pemicu notifikasi — dipakai untuk kirim manual bila belum ada catatan
      $context : (opsional) tahap notifikasi (surat_baru, teruskan_kadis, disposisi_kadis, teruskan_staf)
      $label   : (opsional) teks awalan, default "Notif WA"
      $compact : (opsional) true = tampilan ringkas (untuk tabel)
      $resend  : (opsional) false = sembunyikan tombol kirim ulang
    Fungsi JS eoWaResend() didefinisikan di layout e-office.
--}}
@php
    $label = $label ?? 'Notif WA';
    $compact = $compact ?? false;
    $resend = $resend ?? true;
    $model = $model ?? null;
    $context = $context ?? null;
    $base = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border';

    // Tentukan tombol kirim (ulang)
    $sendUrl = null;
    $sendBody = null;
    $sendText = 'Kirim Ulang';
    if ($resend) {
        if ($notif && $notif->canResend()) {
            $sendUrl = plugin_route('e-office.wa-notifikasi.kirim-ulang', $notif->id);
        } elseif (!$notif && $model && $context
            && \App\Models\Plugins\EOffice\WaNotification::userCanSend(e_office_user(), $model)) {
            $sendUrl = plugin_route('e-office.wa-notifikasi.kirim');
            $sendBody = [
                'model' => $model instanceof \App\Models\Plugins\EOffice\Disposisi ? 'disposisi' : 'arsip',
                'id' => (string) $model->getKey(),
                'context' => $context,
            ];
            $sendText = 'Kirim Notif WA';
        }
    }
@endphp
<div class="eo-wa-badge mt-1.5 {{ $compact ? '' : 'text-left' }}">
    @if(!$notif)
        <span class="{{ $base }} bg-slate-50 text-slate-500 border-slate-200" title="Tidak ada catatan pengiriman WhatsApp untuk tahap ini">
            <i class="fa fa-whatsapp"></i> {{ $label }}: Belum Terkirim
        </span>
        @unless($compact)
            <p class="text-[11px] text-slate-400 mt-1">Alasan: tidak ada catatan pengiriman (data sebelum fitur status notifikasi aktif).</p>
        @endunless
    @elseif($notif->isSent())
        <span class="{{ $base }} bg-emerald-50 text-emerald-700 border-emerald-200"
            title="Terkirim ke {{ $notif->recipient_name }} {{ $notif->phone ? '(' . $notif->phone . ')' : '' }} pada {{ $notif->sent_at?->translatedFormat('d M Y H:i') }}">
            <i class="fa fa-check-circle"></i> {{ $label }}: Terkirim
        </span>
        @unless($compact)
            <span class="text-[11px] text-slate-400 ml-1">{{ $notif->sent_at?->diffForHumans() }}{{ $notif->phone ? ' · ' . $notif->phone : '' }}</span>
        @endunless
    @elseif($notif->isPending() && !$notif->isStuck())
        <span class="{{ $base }} bg-amber-50 text-amber-700 border-amber-200" title="Pesan masih dalam antrean pengiriman">
            <i class="fa fa-clock-o"></i> {{ $label }}: Dalam Antrean
        </span>
        @if($notif->error)
            <p class="text-[11px] text-amber-700 mt-1">{{ $notif->error }}</p>
        @endif
    @else
        @php
            $reason = $notif->isStuck()
                ? 'Antrean tidak diproses lebih dari 10 menit. Pastikan queue worker berjalan (php artisan queue:work).'
                : ($notif->error ?: 'Alasan tidak diketahui.');
        @endphp
        <span class="{{ $base }} bg-rose-50 text-rose-700 border-rose-200" title="{{ $reason }}">
            <i class="fa fa-times-circle"></i> {{ $label }}: Belum Terkirim
        </span>
        <p class="text-[11px] text-rose-600 mt-1 leading-snug">
            <span class="font-semibold">Alasan:</span> {{ $reason }}
            @if($notif->attempts > 1) <span class="text-rose-400">({{ $notif->attempts }}x percobaan)</span> @endif
        </p>
    @endif

    @if($sendUrl)
        <button type="button"
            data-url="{{ $sendUrl }}"
            @if($sendBody) data-body="{{ json_encode($sendBody) }}" @endif
            onclick="event.preventDefault(); event.stopPropagation(); eoWaResend(this);"
            class="eo-wa-send mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium {{ $notif ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }} text-white">
            <i class="fa {{ $notif ? 'fa-refresh' : 'fa-paper-plane' }}"></i> {{ $sendText }}
        </button>
    @endif
</div>
