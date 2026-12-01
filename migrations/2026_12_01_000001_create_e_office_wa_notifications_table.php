<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('e_office_wa_notifications')) {
            return;
        }
        Schema::create('e_office_wa_notifications', function (Blueprint $table) {
            $table->id();
            // Objek yang memicu notifikasi (Disposisi / Arsip / lainnya)
            $table->string('notifiable_type')->nullable();
            $table->string('notifiable_id', 64)->nullable();
            // Tahap alur: surat_baru, teruskan_kadis, disposisi_kadis, teruskan_staf, lainnya
            $table->string('context', 50)->default('lainnya');
            $table->string('recipient_name')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('type', 20)->default('text');
            $table->json('payload')->nullable();
            // antrian | terkirim | gagal
            $table->string('status', 20)->default('antrian');
            $table->text('error')->nullable();
            $table->string('message_id')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id'], 'eo_wa_notif_notifiable_idx');
            $table->index('status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('e_office_wa_notifications');
    }
};
