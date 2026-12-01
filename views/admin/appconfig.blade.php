@extends('cms::backend.layout.app', ['title' => 'Pengaturan'])

@php
    $statusMap = [
        'connected' => ['Terhubung', 'success', 'fa-check-circle'],
        'connecting' => ['Menunggu Scan / Menghubungkan', 'warning', 'fa-spinner fa-spin'],
        'disconnected' => ['Belum Terhubung', 'danger', 'fa-times-circle'],
        'not_found' => ['Belum Terhubung', 'danger', 'fa-times-circle'],
        'unconfigured' => ['Belum Dikonfigurasi', 'secondary', 'fa-cog'],
        'unauthorized' => ['API Key Tidak Valid', 'danger', 'fa-key'],
        'error' => ['Gateway Tidak Dapat Dihubungi', 'danger', 'fa-exclamation-triangle'],
    ];
    $st = $statusMap[$waStatus['status']] ?? $statusMap['error'];
@endphp

@section('content')
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-9">

                {{-- ── Status Perangkat WhatsApp ── --}}
                <div class="card shadow-sm mb-4" id="waDeviceCard">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <h5 class="mb-0 font-weight-bold"><i class="fa fa-whatsapp text-success mr-2"></i> Perangkat WhatsApp</h5>
                            <small class="text-muted">Status koneksi perangkat pengirim notifikasi (WA Gateway).</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary mt-2 mt-sm-0" id="btnRefreshStatus">
                            <i class="fa fa-refresh mr-1"></i> Cek Status
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center flex-wrap">
                            <div class="mr-4 mb-2">
                                <div class="small text-muted text-uppercase font-weight-bold mb-1">Status</div>
                                <span id="waStatusBadge" class="badge badge-{{ $st[1] }} bg-{{ $st[1] }} p-2" style="font-size: 0.9rem;">
                                    <i class="fa {{ $st[2] }} mr-1"></i> <span>{{ $st[0] }}</span>
                                </span>
                            </div>
                            <div class="mr-4 mb-2" id="waDeviceInfo" style="{{ $waStatus['connected'] ? '' : 'display:none' }}">
                                <div class="small text-muted text-uppercase font-weight-bold mb-1">Perangkat</div>
                                <div class="font-weight-bold" id="waDeviceName">{{ $waStatus['name'] ?: '-' }}</div>
                                <div class="text-muted small" id="waDevicePhone">{{ $waStatus['phone'] ? '+' . $waStatus['phone'] : '' }}</div>
                            </div>
                            <div class="mb-2">
                                <div class="small text-muted text-uppercase font-weight-bold mb-1">Sesi</div>
                                <code>{{ config('e-office.wa_session') ?: '-' }}</code>
                            </div>
                        </div>

                        <div id="waStatusMessage" class="alert alert-light border small mb-3 mt-2" style="{{ $waStatus['message'] ? '' : 'display:none' }}">
                            {{ $waStatus['message'] }}
                        </div>

                        @if($waFailed > 0)
                            <div class="alert alert-warning small mb-3">
                                <i class="fa fa-exclamation-triangle mr-1"></i>
                                Ada <b>{{ $waFailed }}</b> notifikasi WhatsApp gagal terkirim dalam 7 hari terakhir.
                                Setelah perangkat terhubung, notifikasi dapat dikirim ulang dari halaman detail surat.
                            </div>
                        @endif

                        <div class="d-flex flex-wrap" style="gap: .5rem;">
                            <button type="button" class="btn btn-success" id="btnScanQr"
                                style="{{ $waStatus['connected'] || $waStatus['status'] === 'unconfigured' ? 'display:none' : '' }}">
                                <i class="fa fa-qrcode mr-1"></i> Hubungkan (Scan QR Code)
                            </button>
                            <button type="button" class="btn btn-outline-danger" id="btnLogout"
                                style="{{ $waStatus['connected'] ? '' : 'display:none' }}">
                                <i class="fa fa-sign-out mr-1"></i> Putuskan Perangkat
                            </button>
                        </div>

                        <div id="waTestBox" class="mt-4 pt-3 border-top" style="{{ $waStatus['connected'] ? '' : 'display:none' }}">
                            <label class="font-weight-bold small text-uppercase">Kirim Pesan Uji</label>
                            <div class="input-group" style="max-width: 420px;">
                                <input type="text" id="waTestNumber" class="form-control" placeholder="contoh: 081234567890">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-success" type="button" id="btnTestSend">
                                        <i class="fa fa-paper-plane mr-1"></i> Kirim
                                    </button>
                                </div>
                            </div>
                            <small id="waTestResult" class="d-block mt-1"></small>
                        </div>
                    </div>
                </div>

                {{-- ── Form Pengaturan ── --}}
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 font-weight-bold"><i class="fa fa-cogs text-primary mr-2"></i> Pengaturan Sistem E-Arsip</h5>
                        <small class="text-muted">Konfigurasi URL, tampilan, dan API WhatsApp.</small>
                    </div>

                    <form action="{{ route('e-office.pengaturan.index') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="card-body">
                            @if($errors->any())
                                <div class="alert alert-danger small">
                                    @foreach($errors->all() as $err) <div>{{ $err }}</div> @endforeach
                                </div>
                            @endif

                            <h6 class="font-weight-bold text-uppercase border-bottom pb-2 mb-3">Informasi Aplikasi</h6>

                            <div class="form-group">
                                <label class="font-weight-bold">Domain Khusus (Custom Domain)</label>
                                <input type="text" name="custom_domain" value="{{ old('custom_domain', $customDomain) }}"
                                    placeholder="contoh: arsip.desa.id" class="form-control">
                                <small class="text-muted">Jika diisi, semua akses E-Arsip akan diarahkan ke domain ini.
                                    <b>Pastikan domain ini sudah diarahkan (DNS A Record) ke server ini.</b></small>
                            </div>

                            <h6 class="font-weight-bold text-uppercase border-bottom pb-2 mb-3 mt-4">WhatsApp API (WA Gateway)</h6>

                            <div class="form-group">
                                <label class="font-weight-bold">API URL</label>
                                <input type="url" name="api_url" value="{{ old('api_url', config('e-office.wa_host')) }}" required
                                    placeholder="http://ip-server:5001" class="form-control">
                                <small class="text-muted">Alamat server WA Gateway (default port 5001), tanpa garis miring di akhir.</small>
                            </div>

                            <div class="form-group">
                                <label class="font-weight-bold">API Key</label>
                                <div class="input-group">
                                    <input type="password" name="api_key" id="apiKeyInput" autocomplete="new-password"
                                        placeholder="{{ config('e-office.wa_api_key') ? '•••••••• (tersimpan — kosongkan jika tidak diubah)' : 'wag_xxxxxxxx' }}"
                                        class="form-control">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button"
                                            onclick="const i=document.getElementById('apiKeyInput'); i.type = i.type==='password' ? 'text' : 'password';">
                                            <i class="fa fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <small class="text-muted">Buat di dashboard WA Gateway: menu <b>API Keys → New key</b> (atau nilai env <code>KEY</code>).</small>
                            </div>

                            <div class="form-group">
                                <label class="font-weight-bold">Nama Sesi</label>
                                <input type="text" name="api_session" value="{{ old('api_session', config('e-office.wa_session')) }}" required
                                    placeholder="e-office" class="form-control">
                                <small class="text-muted">Nama bebas (huruf, angka, - dan _) untuk sesi perangkat di WA Gateway.</small>
                            </div>
                        </div>

                        <div class="card-footer bg-light text-right">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-save mr-1"></i> Simpan Pengaturan
                            </button>
                        </div>
                    </form>
                </div>

                {{-- ── Riwayat Kirim Notifikasi WA ── --}}
                @php
                    $waStatusTabs = [
                        '' => ['Semua', 'secondary', $waCounts['semua']],
                        'terkirim' => ['Terkirim', 'success', $waCounts['terkirim']],
                        'gagal' => ['Gagal', 'danger', $waCounts['gagal']],
                        'antrian' => ['Antrean', 'warning', $waCounts['antrian']],
                    ];
                    $curStatus = request('wa_status', '');
                    $contexts = \App\Models\Plugins\EOffice\WaNotification::CONTEXTS;
                @endphp
                <div class="card shadow-sm mb-4" id="riwayat-wa">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 font-weight-bold"><i class="fa fa-history text-info mr-2"></i> Riwayat Kirim Notifikasi WA</h5>
                        <small class="text-muted">Semua notifikasi WhatsApp yang dikirim sistem beserta status dan alasan jika tidak terkirim.</small>
                    </div>
                    <div class="card-body pb-2">
                        @if(is_null($waLogs))
                            <div class="alert alert-warning small mb-0">
                                Tabel riwayat belum tersedia. Jalankan migrasi:
                                <code>php artisan migrate --path=resources/plugins/e-office/migrations/2026_12_01_000001_create_e_office_wa_notifications_table.php</code>
                            </div>
                        @else
                            {{-- Tab status --}}
                            <ul class="nav nav-pills mb-3 flex-wrap" style="gap: .25rem;">
                                @foreach($waStatusTabs as $key => [$text, $color, $count])
                                    <li class="nav-item">
                                        <a class="nav-link py-1 px-3 {{ $curStatus === $key ? 'active' : '' }}"
                                            href="{{ request()->fullUrlWithQuery(['wa_status' => $key ?: null, 'wa_page' => null]) }}#riwayat-wa">
                                            {{ $text }} <span class="badge badge-{{ $curStatus === $key ? 'light' : $color }} ml-1">{{ $count }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>

                            {{-- Filter --}}
                            <form method="GET" action="{{ route('e-office.pengaturan.index') }}#riwayat-wa" class="form-row align-items-end mb-3">
                                @if($curStatus) <input type="hidden" name="wa_status" value="{{ $curStatus }}"> @endif
                                <div class="col-sm-5 mb-2">
                                    <select name="wa_context" class="form-control form-control-sm">
                                        <option value="">Semua tahap</option>
                                        @foreach($contexts as $key => $text)
                                            <option value="{{ $key }}" {{ request('wa_context') === $key ? 'selected' : '' }}>{{ $text }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-5 mb-2">
                                    <input type="text" name="wa_q" value="{{ request('wa_q') }}" class="form-control form-control-sm"
                                        placeholder="Cari nama, nomor, atau alasan...">
                                </div>
                                <div class="col-sm-2 mb-2 d-flex" style="gap: .25rem;">
                                    <button class="btn btn-sm btn-primary flex-fill" type="submit"><i class="fa fa-search"></i></button>
                                    @if(request('wa_context') || request('wa_q') || $curStatus)
                                        <a href="{{ route('e-office.pengaturan.index') }}#riwayat-wa" class="btn btn-sm btn-light flex-fill" title="Reset filter"><i class="fa fa-times"></i></a>
                                    @endif
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-sm table-hover small mb-2">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="white-space: nowrap;">Waktu</th>
                                            <th>Tahap / Surat</th>
                                            <th>Penerima</th>
                                            <th>Status</th>
                                            <th class="text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($waLogs as $log)
                                            @php
                                                $arsip = $log->relatedArsip();
                                                $stuck = $log->isStuck();
                                                [$stText, $stColor, $stIcon] = match (true) {
                                                    $log->isSent() => ['Terkirim', 'success', 'fa-check-circle'],
                                                    $log->isPending() && !$stuck => ['Dalam Antrean', 'warning', 'fa-clock-o'],
                                                    default => ['Gagal', 'danger', 'fa-times-circle'],
                                                };
                                                $reason = $stuck
                                                    ? 'Antrean tidak diproses lebih dari 10 menit. Pastikan queue worker berjalan (php artisan queue:work).'
                                                    : $log->error;
                                            @endphp
                                            <tr>
                                                <td style="white-space: nowrap;">
                                                    {{ $log->created_at?->translatedFormat('d M Y') }}<br>
                                                    <span class="text-muted">{{ $log->created_at?->format('H:i') }}</span>
                                                </td>
                                                <td>
                                                    <div class="font-weight-bold">{{ $log->contextLabel() }}</div>
                                                    @if($arsip)
                                                        <div class="text-muted">No. {{ $arsip->nomor_surat }} — {{ \Illuminate\Support\Str::limit($arsip->surat_dari, 40) }}</div>
                                                    @elseif($log->notifiable_id)
                                                        <div class="text-muted font-italic">Surat sudah dihapus</div>
                                                    @endif
                                                    <span class="badge badge-light border">{{ $log->type === 'file' ? 'Dokumen' : 'Teks' }}</span>
                                                </td>
                                                <td>
                                                    {{ $log->recipient_name ?: '-' }}<br>
                                                    <span class="text-muted">{{ $log->phone ?: 'nomor kosong' }}</span>
                                                </td>
                                                <td style="min-width: 200px;">
                                                    <span class="badge badge-{{ $stColor }} p-1"><i class="fa {{ $stIcon }} mr-1"></i>{{ $stText }}</span>
                                                    @if($log->isSent() && $log->sent_at)
                                                        <div class="text-muted">{{ $log->sent_at->translatedFormat('d M H:i') }}</div>
                                                    @endif
                                                    @if($reason && !$log->isSent())
                                                        <div class="{{ $stColor === 'danger' ? 'text-danger' : 'text-warning' }} mt-1">
                                                            <b>Alasan:</b> {{ $reason }}
                                                        </div>
                                                    @endif
                                                    @if($log->attempts > 1)
                                                        <div class="text-muted">{{ $log->attempts }}x percobaan</div>
                                                    @endif
                                                </td>
                                                <td class="text-right" style="white-space: nowrap;">
                                                    @if(($log->isFailed() || $stuck) && !empty($log->payload))
                                                        <button type="button" class="btn btn-sm btn-outline-danger btn-wa-resend"
                                                            data-url="{{ route('e-office.wa.resend', $log->id) }}">
                                                            <i class="fa fa-refresh mr-1"></i> Kirim Ulang
                                                        </button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">Belum ada riwayat notifikasi WhatsApp.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between align-items-center flex-wrap">
                                <small class="text-muted mb-2">
                                    @if($waLogs->total())
                                        Menampilkan {{ $waLogs->firstItem() }}–{{ $waLogs->lastItem() }} dari {{ $waLogs->total() }} notifikasi
                                    @endif
                                </small>
                                <div class="mb-2">{{ $waLogs->links('pagination::bootstrap-4') }}</div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- ── Modal QR ── --}}
                <div class="modal fade" id="modalSession" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-bs-backdrop="static">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title font-weight-bold">Scan QR WhatsApp</h5>
                                <button type="button" class="close btn-close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true" class="d-none d-sm-inline">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body text-center py-4">
                                <p id="qrStatus" class="font-weight-bold text-warning mb-3">Menyiapkan QR code...</p>
                                <div id="qrContainer" class="d-flex justify-content-center align-items-center mx-auto"
                                    style="min-height: 280px; max-width: 300px; background: #f8f9fa; border-radius: 10px;">
                                    <i class="fa fa-spinner fa-spin fa-2x text-muted"></i>
                                </div>
                                <p class="small text-muted mt-3 mb-0" id="qrHelp">
                                    Buka WhatsApp di HP → <b>Perangkat Tertaut</b> → <b>Tautkan Perangkat</b>, lalu arahkan kamera ke QR di atas.
                                </p>
                            </div>
                            <div class="modal-footer bg-light">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Tutup</button>
                                <button type="button" class="btn btn-success" id="btnReloadQr">
                                    <i class="fa fa-refresh mr-1"></i> Muat Ulang QR
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        (function () {
            const URLS = {
                status: @json(route('e-office.wa.status')),
                qr: @json(route('e-office.wa.qr')),
                logout: @json(route('e-office.wa.logout')),
                test: @json(route('e-office.wa.test')),
            };
            const CSRF = @json(csrf_token());
            const STATUS_MAP = @json($statusMap);
            const QR_TTL = 45; // detik; QR WhatsApp berganti cepat, minta QR baru bila kedaluwarsa

            let pollTimer = null, countdownTimer = null, modalOpen = false;

            function api(url, method = 'GET', body = null) {
                return fetch(url, {
                    method,
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: body ? JSON.stringify(body) : null,
                    credentials: 'same-origin',
                }).then(async r => {
                    let data = {};
                    try { data = await r.json(); } catch (e) { data = { message: 'Respon server tidak valid (' + r.status + ')' }; }
                    if (!r.ok && !data.message) data.message = 'Permintaan gagal (' + r.status + ')';
                    data._ok = r.ok;
                    return data;
                });
            }

            function show(el, visible) { if (el) el.style.display = visible ? '' : 'none'; }

            function renderStatus(s) {
                const st = STATUS_MAP[s.status] || STATUS_MAP.error;
                const badge = document.getElementById('waStatusBadge');
                badge.className = 'badge p-2 badge-' + st[1] + ' bg-' + st[1];
                badge.innerHTML = '<i class="fa ' + st[2] + ' mr-1"></i> <span></span>';
                badge.querySelector('span').textContent = st[0];

                show(document.getElementById('waDeviceInfo'), s.connected);
                document.getElementById('waDeviceName').textContent = s.name || '-';
                document.getElementById('waDevicePhone').textContent = s.phone ? '+' + s.phone : '';

                const msg = document.getElementById('waStatusMessage');
                msg.textContent = s.message || '';
                show(msg, !!s.message);

                show(document.getElementById('btnScanQr'), !s.connected && s.status !== 'unconfigured');
                show(document.getElementById('btnLogout'), s.connected);
                show(document.getElementById('waTestBox'), s.connected);

                if (s.connected && modalOpen) onConnected(s);
            }

            function refreshStatus() {
                return api(URLS.status).then(renderStatus).catch(() => {});
            }

            function startPolling(interval) {
                clearInterval(pollTimer);
                pollTimer = setInterval(refreshStatus, interval);
            }

            function setQrStatus(text, cls) {
                const el = document.getElementById('qrStatus');
                el.className = 'font-weight-bold mb-3 ' + cls;
                el.textContent = text;
            }

            function onConnected(s) {
                clearInterval(countdownTimer);
                setQrStatus('Perangkat berhasil terhubung', 'text-success');
                document.getElementById('qrContainer').innerHTML =
                    '<div class="text-success"><i class="fa fa-check-circle fa-4x mb-3"></i><h5 class="mb-1">WhatsApp Terhubung</h5>' +
                    '<div class="small text-muted">' + ((s && (s.name || s.phone)) ? ((s.name || '') + ' ' + (s.phone ? '+' + s.phone : '')) : '') + '</div></div>';
                show(document.getElementById('qrHelp'), false);
                show(document.getElementById('btnReloadQr'), false);
                startPolling(15000);
            }

            function loadQr() {
                const box = document.getElementById('qrContainer');
                clearInterval(countdownTimer);
                show(document.getElementById('qrHelp'), true);
                show(document.getElementById('btnReloadQr'), true);
                box.innerHTML = '<i class="fa fa-spinner fa-spin fa-2x text-muted"></i>';
                setQrStatus('Menyiapkan QR code...', 'text-warning');

                api(URLS.qr, 'POST').then(res => {
                    if (res.status === 'connected') {
                        refreshStatus();
                        onConnected(res.device);
                        return;
                    }
                    if (res.status !== 'qr' || !res.qr) {
                        setQrStatus('Gagal memuat QR', 'text-danger');
                        box.innerHTML = '<div class="text-danger small p-3"></div>';
                        box.firstChild.textContent = res.message || 'WA Gateway tidak mengembalikan QR code.';
                        return;
                    }

                    box.innerHTML = '<div id="qrCanvas" class="p-2 bg-white"></div>';
                    new QRCode(document.getElementById('qrCanvas'), {
                        text: res.qr, width: 260, height: 260, correctLevel: QRCode.CorrectLevel.L,
                    });

                    let left = QR_TTL;
                    setQrStatus('Silakan scan QR (' + left + ' dtk)', 'text-warning');
                    countdownTimer = setInterval(() => {
                        left--;
                        if (left > 0) {
                            setQrStatus('Silakan scan QR (' + left + ' dtk)', 'text-warning');
                        } else {
                            clearInterval(countdownTimer);
                            setQrStatus('QR kedaluwarsa — klik "Muat Ulang QR"', 'text-danger');
                            box.innerHTML = '<div class="text-muted"><i class="fa fa-clock-o fa-3x mb-2"></i><div>QR kedaluwarsa</div></div>';
                        }
                    }, 1000);
                    startPolling(3000);
                }).catch(() => setQrStatus('Error koneksi ke server', 'text-danger'));
            }

            document.getElementById('btnRefreshStatus').addEventListener('click', function () {
                const btn = this;
                btn.disabled = true;
                refreshStatus().finally(() => btn.disabled = false);
            });

            document.getElementById('btnReloadQr').addEventListener('click', loadQr);

            document.getElementById('btnScanQr').addEventListener('click', function () {
                $('#modalSession').modal('show');
            });

            document.getElementById('btnLogout').addEventListener('click', function () {
                if (!confirm('Putuskan perangkat WhatsApp? Notifikasi WA tidak akan terkirim sampai perangkat dihubungkan kembali.')) return;
                const btn = this;
                btn.disabled = true;
                api(URLS.logout, 'POST').then(res => {
                    alert(res.message || 'Selesai');
                    refreshStatus();
                }).finally(() => btn.disabled = false);
            });

            document.getElementById('btnTestSend').addEventListener('click', function () {
                const btn = this, out = document.getElementById('waTestResult');
                const nomor = document.getElementById('waTestNumber').value.trim();
                if (!nomor) { out.className = 'd-block mt-1 text-danger'; out.textContent = 'Isi nomor tujuan.'; return; }
                btn.disabled = true;
                out.className = 'd-block mt-1 text-muted';
                out.textContent = 'Mengirim...';
                api(URLS.test, 'POST', { nomor }).then(res => {
                    out.className = 'd-block mt-1 ' + (res.ok ? 'text-success' : 'text-danger');
                    out.textContent = res.message || (res.ok ? 'Terkirim' : 'Gagal');
                }).finally(() => btn.disabled = false);
            });

            document.querySelectorAll('.btn-wa-resend').forEach(btn => {
                btn.addEventListener('click', function () {
                    if (!confirm('Kirim ulang notifikasi WhatsApp ini?')) return;
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Mengirim...';
                    api(btn.dataset.url, 'POST').then(res => {
                        alert(res.message || 'Selesai');
                        window.location.reload();
                    }).catch(() => {
                        alert('Gagal menghubungi server.');
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fa fa-refresh mr-1"></i> Kirim Ulang';
                    });
                });
            });

            $(function () {
                $('#modalSession').on('shown.bs.modal', function () {
                    modalOpen = true;
                    loadQr();
                }).on('hidden.bs.modal', function () {
                    modalOpen = false;
                    clearInterval(countdownTimer);
                    startPolling(15000);
                    refreshStatus();
                });
                startPolling(15000);
            });
        })();
    </script>
@endpush
