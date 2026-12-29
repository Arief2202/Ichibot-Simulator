@extends('admin.layout')

@section('title', 'Panduan Setup MikroTik RouterOS v7')

@section('content')
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h4 class="fw-bold mb-0"><i class="bi bi-terminal-fill text-danger me-2"></i>Panduan Setup MikroTik RouterOS v7</h4>
      <div class="small text-secondary">
        Migrasi login Hotspot dari RADIUS ke Login Laravel (REST API RouterOS v7 + Walled Garden + Redirect <code>login.html</code>).
      </div>
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('admin.mikrotik-rules.download-login-html') }}" class="btn btn-warning btn-sm fw-semibold text-dark">
        <i class="bi bi-download me-1"></i>Download login.html
      </a>
      <a href="{{ route('admin.mikrotik-rules.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Kembali
      </a>
    </div>
  </div>

  {{-- Langkah 1: Konfigurasi .env Laravel --}}
  <div class="card bg-black bg-opacity-50 border-secondary-subtle mb-3">
    <div class="card-header border-secondary-subtle py-2 d-flex align-items-center justify-content-between">
      <span class="fw-semibold small text-light"><span class="badge text-bg-danger me-2">1</span>Konfigurasi <code>.env</code> Laravel</span>
      <span class="badge {{ $mikrotikEnabled ? 'text-bg-success' : 'text-bg-secondary' }}">
        Saat ini: {{ $mikrotikEnabled ? 'ENABLED' : 'DISABLED' }} ({{ $mikrotikBaseUrl }})
      </span>
    </div>
    <div class="card-body">
      <p class="small text-secondary mb-2">
        Tambahkan atau sesuaikan baris berikut pada file <code>.env</code> server Laravel Anda, lalu jalankan <code>php artisan config:clear</code>:
      </p>
      <pre class="p-3 rounded bg-dark border border-secondary-subtle small font-mono text-light mb-0">MIKROTIK_ENABLED=true
MIKROTIK_SCHEME=http
MIKROTIK_HOST=192.168.88.1
MIKROTIK_PORT=80
MIKROTIK_USERNAME=laravel-api
MIKROTIK_PASSWORD=GANTI_PASSWORD_KUAT_DISINI
MIKROTIK_VERIFY_SSL=false
MIKROTIK_HOTSPOT_SERVER=all
MIKROTIK_WIFI_SSID="MS Robotics WiFi"</pre>
    </div>
  </div>

  {{-- Langkah 2: Script CLI RouterOS v7 --}}
  <div class="card bg-black bg-opacity-50 border-secondary-subtle mb-3">
    <div class="card-header border-secondary-subtle py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <span class="fw-semibold small text-light"><span class="badge text-bg-danger me-2">2</span>Script CLI MikroTik RouterOS v7 (WinBox &rarr; New Terminal)</span>
      <button type="button" id="btnCopyRsc" class="btn btn-xs btn-outline-light">
        <i class="bi bi-clipboard me-1"></i>Salin Script
      </button>
    </div>
    <div class="card-body">
      <div class="row g-2 mb-3 align-items-end">
        <div class="col-md-5">
          <label for="inputLaravelIp" class="form-label small text-secondary mb-1">IP Server Laravel (di jaringan MikroTik)</label>
          <input id="inputLaravelIp" type="text" value="{{ $laravelServerIp }}"
            class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
        </div>
        <div class="col-md-5">
          <label for="inputLaravelHost" class="form-label small text-secondary mb-1">Host / Domain Laravel</label>
          <input id="inputLaravelHost" type="text" value="{{ $laravelHost }}"
            class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
        </div>
        <div class="col-md-2">
          <button type="button" id="btnRefreshRsc" class="btn btn-sm btn-outline-info w-100">Update Script</button>
        </div>
      </div>

      <pre id="rscScriptBox" class="p-3 rounded bg-dark border border-secondary-subtle small font-mono text-info mb-0" style="white-space: pre-wrap;">{{ $routerOsScript }}</pre>
    </div>
  </div>

  {{-- Langkah 3: Upload login.html ke MikroTik --}}
  <div class="card bg-black bg-opacity-50 border-secondary-subtle">
    <div class="card-header border-secondary-subtle py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <span class="fw-semibold small text-light"><span class="badge text-bg-danger me-2">3</span>Upload <code>hotspot/login.html</code> ke MikroTik</span>
      <div class="d-flex gap-2">
        <button type="button" id="btnCopyLoginHtml" class="btn btn-xs btn-outline-light">
          <i class="bi bi-clipboard me-1"></i>Salin HTML
        </button>
        <a href="{{ route('admin.mikrotik-rules.download-login-html') }}" class="btn btn-xs btn-warning text-dark fw-semibold">
          <i class="bi bi-download me-1"></i>Download login.html
        </a>
      </div>
    </div>
    <div class="card-body">
      <p class="small text-secondary mb-2">
        Buka WinBox &rarr; menu <strong>Files</strong>, lalu timpa file <code>hotspot/login.html</code> (atau <code>flash/hotspot/login.html</code>) dengan file di bawah ini.
        Portal login akan otomatis mengarah ke <code class="text-light">{{ $hotspotLoginUrl }}</code>.
      </p>
      <pre id="loginHtmlBox" class="p-3 rounded bg-dark border border-secondary-subtle small font-mono text-light mb-0" style="max-height: 320px; overflow: auto;">{{ $loginHtml }}</pre>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      const rscBox = document.getElementById("rscScriptBox");
      const ipInput = document.getElementById("inputLaravelIp");
      const hostInput = document.getElementById("inputLaravelHost");
      const baseIp = @json($laravelServerIp);
      const baseHost = @json($laravelHost);
      const baseTemplate = @json($routerOsScript);

      document.getElementById("btnRefreshRsc")?.addEventListener("click", () => {
        const nextIp = (ipInput?.value || baseIp).trim() || baseIp;
        const nextHost = (hostInput?.value || baseHost).trim() || baseHost;
        let out = baseTemplate.split(baseIp).join(nextIp);
        out = out.split(baseHost).join(nextHost);
        if (rscBox) rscBox.textContent = out;
      });

      function copyText(el, btn) {
        if (!el) return;
        navigator.clipboard.writeText(el.textContent || "").then(() => {
          const orig = btn.innerHTML;
          btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Tersalin';
          setTimeout(() => (btn.innerHTML = orig), 1500);
        });
      }

      document.getElementById("btnCopyRsc")?.addEventListener("click", function () {
        copyText(rscBox, this);
      });
      document.getElementById("btnCopyLoginHtml")?.addEventListener("click", function () {
        copyText(document.getElementById("loginHtmlBox"), this);
      });
    })();
  </script>
@endpush
