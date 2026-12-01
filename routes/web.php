<?php
if (file_exists(__DIR__ . '/../config/e-office.php')) {
    Config::set('e-office', require __DIR__ . '/../config/e-office.php');
}

require_once __DIR__ . '/../Helpers/functions.php';

// ─── Namespace shortcuts ───
$authCtrl = 'App\Http\Controllers\Plugins\EOffice\Auth\LoginController';
$dashCtrl = 'App\Http\Controllers\Plugins\EOffice\Admin\DashboardController';
$suratCtrl = 'App\Http\Controllers\Plugins\EOffice\Admin\SuratMasukController';
$pejabatCtrl = 'App\Http\Controllers\Plugins\EOffice\Admin\PejabatController';

// ─── Auth Routes ───
add_plugin_public_route(['name' => 'home', 'method' => 'GET', 'path' => '/', 'controller' => $authCtrl, 'function' => 'showLogin']);
add_plugin_public_route(['name' => 'login', 'method' => 'GET', 'path' => '/login', 'controller' => $authCtrl, 'function' => 'showLogin']);
add_plugin_public_route(['name' => 'login.submit', 'method' => 'POST', 'path' => '/login', 'controller' => $authCtrl, 'function' => 'login']);
add_plugin_public_route(['name' => 'logout', 'method' => 'POST', 'path' => '/logout', 'controller' => $authCtrl, 'function' => 'logout']);

// ─── Dashboard ───
add_plugin_public_route(['name' => 'dashboard', 'method' => 'GET', 'path' => '/dashboard', 'controller' => $dashCtrl, 'function' => 'index']);

// ─── Surat Masuk ───
add_plugin_public_route(['name' => 'e-office.surat-masuk.index', 'method' => 'GET', 'path' => '/surat-masuk', 'controller' => $suratCtrl, 'function' => 'index']);
add_plugin_public_route(['name' => 'e-office.surat-masuk.index.selesai', 'method' => 'GET', 'path' => '/surat-masuk/selesai', 'controller' => $suratCtrl, 'function' => 'index']);
add_plugin_public_route(['name' => 'e-office.surat-masuk.create', 'method' => 'GET', 'path' => '/surat-masuk/create', 'controller' => $suratCtrl, 'function' => 'create']);
add_plugin_public_route(['name' => 'e-office.surat-masuk.store', 'method' => 'POST', 'path' => '/surat-masuk', 'controller' => $suratCtrl, 'function' => 'store']);
add_plugin_public_route(['name' => 'e-office.surat-masuk.show', 'method' => 'GET', 'path' => '/surat-masuk/{surat}/show', 'controller' => $suratCtrl, 'function' => 'show']);
add_plugin_public_route(['name' => 'e-office.surat-masuk.edit', 'method' => 'GET', 'path' => '/surat-masuk/{surat_masuk}/edit', 'controller' => $suratCtrl, 'function' => 'edit']);
add_plugin_public_route(['name' => 'e-office.surat-masuk.update', 'method' => 'PUT', 'path' => '/surat-masuk/{surat_masuk}', 'controller' => $suratCtrl, 'function' => 'update']);
add_plugin_public_route(['name' => 'e-office.surat-masuk.destroy', 'method' => 'GET', 'path' => '/surat-masuk/{arsip}/delete', 'controller' => $suratCtrl, 'function' => 'destroy']);
add_plugin_public_route(['name' => 'e-office.surat-masuk.datatable', 'method' => 'POST', 'path' => '/surat-masuk/datatable', 'controller' => $suratCtrl, 'function' => 'datatable']);
add_plugin_public_route(['name' => 'e-office.surat-masuk.riwayat', 'method' => 'POST', 'path' => '/surat-masuk/riwayat', 'controller' => $suratCtrl, 'function' => 'riwayat']);
add_plugin_public_route(['name' => 'e-office.surat-masuk.disposisi', 'method' => 'PUT', 'path' => '/surat-masuk/{arsip}/disposisi', 'controller' => $suratCtrl, 'function' => 'disposisi']);
add_plugin_public_route(['name' => 'e-office.wa-notifikasi.kirim-ulang', 'method' => 'POST', 'path' => '/wa-notifikasi/{id}/kirim-ulang', 'controller' => $suratCtrl, 'function' => 'resendWa']);
add_plugin_public_route(['name' => 'e-office.wa-notifikasi.kirim', 'method' => 'POST', 'path' => '/wa-notifikasi/kirim', 'controller' => $suratCtrl, 'function' => 'sendWa']);
add_plugin_public_route(['name' => 'e-office.merge.pdf', 'method' => 'POST', 'path' => '/merge-pdf', 'controller' => $suratCtrl, 'function' => 'merge_pdf']);

$briefingCtrl = 'App\Http\Controllers\Plugins\EOffice\Admin\BriefingController';

// ─── Briefing / Tugas ───
add_plugin_public_route(['name' => 'e-office.briefing.index', 'method' => 'GET', 'path' => '/briefing', 'controller' => $briefingCtrl, 'function' => 'index']);
add_plugin_public_route(['name' => 'e-office.briefing.create', 'method' => 'GET', 'path' => '/briefing/create', 'controller' => $briefingCtrl, 'function' => 'create']);
add_plugin_public_route(['name' => 'e-office.briefing.store', 'method' => 'POST', 'path' => '/briefing', 'controller' => $briefingCtrl, 'function' => 'store']);
add_plugin_public_route(['name' => 'e-office.briefing.show', 'method' => 'GET', 'path' => '/briefing/{id}', 'controller' => $briefingCtrl, 'function' => 'show']);
add_plugin_public_route(['name' => 'e-office.briefing.teruskan', 'method' => 'POST', 'path' => '/briefing/{id}/teruskan', 'controller' => $briefingCtrl, 'function' => 'teruskan']);
add_plugin_public_route(['name' => 'e-office.briefing.balas', 'method' => 'POST', 'path' => '/briefing/{id}/balas', 'controller' => $briefingCtrl, 'function' => 'balas']);
add_plugin_public_route(['name' => 'e-office.briefing.feedback', 'method' => 'POST', 'path' => '/briefing/disposisi/{id}/feedback', 'controller' => $briefingCtrl, 'function' => 'feedback']);
add_plugin_public_route(['name' => 'e-office.briefing.validasi', 'method' => 'POST', 'path' => '/briefing/disposisi/{id}/validasi', 'controller' => $briefingCtrl, 'function' => 'validasi']);
add_plugin_public_route(['name' => 'e-office.briefing.checklist.update', 'method' => 'POST', 'path' => '/briefing/checklist/{id}', 'controller' => $briefingCtrl, 'function' => 'updateChecklist']);
add_plugin_public_route(['name' => 'e-office.briefing.checklist.upload-file', 'method' => 'POST', 'path' => '/briefing/checklist/{id}/file', 'controller' => $briefingCtrl, 'function' => 'uploadChecklistFile']);
add_plugin_public_route(['name' => 'e-office.briefing.checklist.delete-file', 'method' => 'POST', 'path' => '/briefing/checklist/{id}/delete-file', 'controller' => $briefingCtrl, 'function' => 'deleteChecklistFile']);
add_plugin_public_route(['name' => 'e-office.briefing.close', 'method' => 'POST', 'path' => '/briefing/{id}/close', 'controller' => $briefingCtrl, 'function' => 'close']);
add_plugin_public_route(['name' => 'e-office.briefing.destroy', 'method' => 'DELETE', 'path' => '/briefing/{id}', 'controller' => $briefingCtrl, 'function' => 'destroy']);
add_plugin_public_route(['name' => 'e-office.briefing.setting-jam', 'method' => 'POST', 'path' => '/briefing/setting-jam', 'controller' => $briefingCtrl, 'function' => 'updateJamPeringatan']);

$monitoringCtrl = 'App\Http\Controllers\Plugins\EOffice\Admin\MonitoringLokasiController';

// ─── Monitoring Lokasi Bawahan ───
add_plugin_public_route(['name' => 'e-office.monitoring-lokasi.index', 'method' => 'GET', 'path' => '/monitoring-lokasi', 'controller' => $monitoringCtrl, 'function' => 'index']);
add_plugin_public_route(['name' => 'e-office.monitoring-lokasi.data', 'method' => 'GET', 'path' => '/monitoring-lokasi/data', 'controller' => $monitoringCtrl, 'function' => 'getData']);
add_plugin_public_route(['name' => 'e-office.monitoring-lokasi.history', 'method' => 'GET', 'path' => '/monitoring-lokasi/history/{pejabatId}', 'controller' => $monitoringCtrl, 'function' => 'getHistory']);
add_plugin_public_route(['name' => 'e-office.monitoring-lokasi.ping', 'method' => 'POST', 'path' => '/monitoring-lokasi/ping', 'controller' => $monitoringCtrl, 'function' => 'ping']);

// ─── Pejabat (Admin only) ───
add_route('admin', ['title' => 'Struktur Jabatan', 'name' => 'e-office.struktur-briefing.index', 'icon' => 'fa-sitemap', 'path' => 'e-office/struktur-briefing', 'method' => 'get', 'function' => 'struktur', 'controller' => $pejabatCtrl, 'show_in_sidebar' => true]);
add_route('admin', ['title' => 'Update Struktur', 'name' => 'e-office.struktur-briefing.update', 'icon' => '', 'path' => 'e-office/struktur-briefing', 'method' => 'post', 'function' => 'updateStruktur', 'controller' => $pejabatCtrl, 'show_in_sidebar' => false]);
add_route('admin', ['title' => 'Update Struktur Ajax', 'name' => 'e-office.struktur-briefing.update-ajax', 'icon' => '', 'path' => 'e-office/struktur-briefing/ajax', 'method' => 'post', 'function' => 'updateStrukturAjax', 'controller' => $pejabatCtrl, 'show_in_sidebar' => false]);

add_route('admin', ['title' => 'Get Tupoksi', 'name' => 'e-office.pejabat.tupoksi.get', 'icon' => '', 'path' => 'e-office/pejabat/{pejabatId}/tupoksi', 'method' => 'get', 'function' => 'getTupoksi', 'controller' => $pejabatCtrl, 'show_in_sidebar' => false]);
add_route('admin', ['title' => 'Store Tupoksi', 'name' => 'e-office.pejabat.tupoksi.store', 'icon' => '', 'path' => 'e-office/pejabat/{pejabatId}/tupoksi', 'method' => 'post', 'function' => 'storeTupoksi', 'controller' => $pejabatCtrl, 'show_in_sidebar' => false]);
add_route('admin', ['title' => 'Delete Tupoksi', 'name' => 'e-office.pejabat.tupoksi.delete', 'icon' => '', 'path' => 'e-office/pejabat/tupoksi/{id}', 'method' => 'delete', 'function' => 'deleteTupoksi', 'controller' => $pejabatCtrl, 'show_in_sidebar' => false]);

add_route('admin', ['title' => 'Kelola Pejabat', 'name' => 'e-office.pejabat.index', 'icon' => 'fa-users', 'path' => 'e-office/pejabat', 'method' => 'get', 'function' => 'index', 'controller' => $pejabatCtrl, 'show_in_sidebar' => true]);
add_route('admin', ['title' => 'Tambah Pejabat', 'name' => 'e-office.pejabat.create', 'icon' => '', 'path' => 'e-office/pejabat/create', 'method' => 'get', 'function' => 'create', 'controller' => $pejabatCtrl, 'show_in_sidebar' => false]);
add_route('admin', ['title' => 'Simpan Pejabat', 'name' => 'e-office.pejabat.store', 'icon' => '', 'path' => 'e-office/pejabat', 'method' => 'post', 'function' => 'store', 'controller' => $pejabatCtrl, 'show_in_sidebar' => false]);
add_route('admin', ['title' => 'Edit Pejabat', 'name' => 'e-office.pejabat.edit', 'icon' => '', 'path' => 'e-office/pejabat/{pejabat}/edit', 'method' => 'get', 'function' => 'edit', 'controller' => $pejabatCtrl, 'show_in_sidebar' => false]);
add_route('admin', ['title' => 'Update Pejabat', 'name' => 'e-office.pejabat.update', 'icon' => '', 'path' => 'e-office/pejabat/{pejabat}', 'method' => 'put', 'function' => 'update', 'controller' => $pejabatCtrl, 'show_in_sidebar' => false]);
add_route('admin', ['title' => 'Datatable Pejabat', 'name' => 'e-office.pejabat.datatable', 'icon' => '', 'path' => 'e-office/pejabat/datatable', 'method' => 'post', 'function' => 'datatable', 'controller' => $pejabatCtrl, 'show_in_sidebar' => false]);

// ─── Pengaturan (Admin only) ───
add_route('admin', ['title' => 'Pengaturan WA', 'name' => 'e-office.pengaturan.index', 'icon' => 'fa-cogs', 'path' => 'e-office/pengaturan', 'method' => ['get', 'put'], 'function' => 'pengaturan', 'controller' => $dashCtrl, 'show_in_sidebar' => true]);
$waCtrl = 'App\Http\Controllers\Plugins\EOffice\Admin\WaDeviceController';
add_route('admin', ['title' => 'Status WA', 'name' => 'e-office.wa.status', 'icon' => '', 'path' => 'e-office/pengaturan/wa/status', 'method' => 'get', 'function' => 'status', 'controller' => $waCtrl, 'show_in_sidebar' => false]);
add_route('admin', ['title' => 'QR WA', 'name' => 'e-office.wa.qr', 'icon' => '', 'path' => 'e-office/pengaturan/wa/qr', 'method' => 'post', 'function' => 'qr', 'controller' => $waCtrl, 'show_in_sidebar' => false]);
add_route('admin', ['title' => 'Putuskan WA', 'name' => 'e-office.wa.logout', 'icon' => '', 'path' => 'e-office/pengaturan/wa/logout', 'method' => 'post', 'function' => 'logout', 'controller' => $waCtrl, 'show_in_sidebar' => false]);
add_route('admin', ['title' => 'Kirim Ulang WA', 'name' => 'e-office.wa.resend', 'icon' => '', 'path' => 'e-office/pengaturan/wa/notifikasi/{id}/kirim-ulang', 'method' => 'post', 'function' => 'resend', 'controller' => $waCtrl, 'show_in_sidebar' => false]);
add_route('admin', ['title' => 'Tes WA', 'name' => 'e-office.wa.test', 'icon' => '', 'path' => 'e-office/pengaturan/wa/test', 'method' => 'post', 'function' => 'test', 'controller' => $waCtrl, 'show_in_sidebar' => false]);
