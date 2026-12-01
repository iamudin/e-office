<?php

namespace App\Models\Plugins\EOffice;

use Illuminate\Database\Eloquent\Model;

/**
 * Menyusun ulang pesan notifikasi WA untuk sebuah tahap disposisi,
 * dipakai saat notifikasi belum pernah tercatat (mis. data lama) lalu ingin dikirim manual.
 */
class WaNotifier
{
    /**
     * @return array{ok: bool, data?: array, error?: string}
     */
    public static function payloadFor(Model $model, string $context): array
    {
        $fail = fn(string $msg) => ['ok' => false, 'error' => $msg];

        if ($model instanceof Arsip) {
            $arsip = $model;
            $link = plugin_route('e-office.surat-masuk.show', $arsip->id);

            if ($context === 'surat_baru') {
                $p = Pejabat::whereAliasJabatan('KASUBAGUMUM')->first();
                if (!$p) return $fail('Data Kasubag Umum tidak ditemukan.');
                return self::ok($p, $arsip, $context, '(Kasubag Umum)', [
                    'text' => "Surat masuk dari " . $arsip->surat_dari . ".\nKlik tautan berikut untuk melihat\n" . $link,
                ]);
            }

            if ($context === 'teruskan_kadis') {
                if (!$arsip->sudah_diteruskan_kekadis()) return $fail('Surat belum diteruskan ke Kepala Dinas.');
                $p = $arsip->kadis ?: Pejabat::whereAliasJabatan('KADIS')->first();
                if (!$p) return $fail('Data Kepala Dinas tidak ditemukan.');
                return self::ok($p, $arsip, $context, '(Kepala Dinas)', [
                    'text' => "Surat masuk dari " . $arsip->surat_dari . " untuk di disposisi di link berikut :\n" . $link,
                ]);
            }
        }

        if ($model instanceof Disposisi) {
            $d = $model;
            $arsip = $d->arsip;
            if (!$arsip) return $fail('Surat untuk disposisi ini sudah dihapus.');
            $link = plugin_route('e-office.surat-masuk.show', $arsip->id);

            if ($context === 'disposisi_kadis') {
                $p = $d->pejabat;
                if (!$p) return $fail('Data pejabat penerima disposisi tidak ditemukan.');
                return self::ok($p, $d, $context, null, [
                    'text' => "Disposisi Kepala Dinas surat masuk dari " . $arsip->surat_dari . ".\n Klik tautan berikut untuk melihat.\n" . $link,
                ]);
            }

            if ($context === 'teruskan_staf') {
                $p = $d->wa_pejabat;
                if (!$p || !$d->teruskan_ke_whatsapp_pada) return $fail('Disposisi ini belum diteruskan ke staf.');

                $text = 'Disposisi surat masuk untuk ditindak lanjuti';
                $docUrl = $d->disposisi_pdf ? url($d->disposisi_pdf) : null;
                if (is_local() && $docUrl) {
                    $docUrl = "https://disbun.bengkaliskab.go.id/media/940b37e73902286ce666acd667541dad-ansm.pdf";
                }
                if ($docUrl) {
                    return self::ok($p, $d, $context, null, [
                        'type' => 'file',
                        'text' => $text,
                        'document_url' => $docUrl,
                        'document_name' => basename(parse_url($docUrl, PHP_URL_PATH) ?: 'disposisi.pdf'),
                    ]);
                }
                // File disposisi tidak tersedia → kirim tautan surat sebagai teks.
                return self::ok($p, $d, $context, null, [
                    'text' => $text . ".\nKlik tautan berikut untuk melihat surat:\n" . $link,
                ]);
            }
        }

        return $fail('Tahap notifikasi tidak dikenali untuk data ini.');
    }

    protected static function ok(Pejabat $p, Model $notifiable, string $context, ?string $suffix, array $data): array
    {
        return ['ok' => true, 'data' => array_merge([
            'to' => $p->nohp,
            'notifiable' => $notifiable,
            'context' => $context,
            'recipient' => $p->nama . ' ' . ($suffix ?: '(' . $p->jabatan . ')'),
        ], $data)];
    }
}
