<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login WiFi Hotspot · {{ $wifiSsid }}</title>
  <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
  <link href="{{ asset('simulator/css/simulator.css') }}" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
  <div class="card bg-black bg-opacity-75 border-secondary shadow-lg" style="width: 100%; max-width: 420px;">
    <div class="card-body p-4">
      <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger bg-opacity-10 border border-danger border-opacity-25 mb-2" style="width: 56px; height: 56px;">
          <i class="bi bi-wifi text-danger fs-3"></i>
        </div>
        <h5 class="fw-bold mb-0">{{ $wifiSsid }}</h5>
        <div class="fw-semibold text-light-emphasis mb-1">Portal Login WiFi Hotspot</div>
        <p class="text-secondary small mb-0">Masuk menggunakan akun MS Robotics / Ichibot Simulator</p>
      </div>

      @if (session('success'))
        <div class="alert alert-success py-2 small">
          <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
        </div>
      @endif

      @if (! empty($mikrotikParams['mikrotik_error']))
        <div class="alert alert-warning py-2 small">
          <i class="bi bi-exclamation-triangle me-1"></i>Router MikroTik: {{ $mikrotikParams['mikrotik_error'] }}
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger py-2 small mb-3">
          <i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}
        </div>
      @endif

      <form method="POST" action="{{ route('hotspot.login.submit') }}">
        @csrf
        <input type="hidden" name="mac" value="{{ $mikrotikParams['mac'] }}">
        <input type="hidden" name="ip" value="{{ $mikrotikParams['ip'] }}">
        <input type="hidden" name="link_login_only" value="{{ $mikrotikParams['link_login_only'] }}">
        <input type="hidden" name="link_logout" value="{{ $mikrotikParams['link_logout'] }}">
        <input type="hidden" name="dst" value="{{ $mikrotikParams['dst'] }}">

        <div class="mb-3">
          <label for="hotspotLogin" class="form-label small text-secondary">ID Angkatan / Username / Email</label>
          <input id="hotspotLogin" name="login" type="text" value="{{ old('login') }}" required autofocus
            class="form-control bg-dark text-light border-secondary" placeholder="Masukkan ID Angkatan atau username">
        </div>

        <div class="mb-3">
          <label for="hotspotPassword" class="form-label small text-secondary">Password</label>
          <input id="hotspotPassword" name="password" type="password" required
            class="form-control bg-dark text-light border-secondary" placeholder="••••••••">
        </div>

        <button type="submit" class="btn btn-danger w-100 fw-semibold py-2">
          <i class="bi bi-wifi me-1"></i> Hubungkan ke WiFi
        </button>
      </form>

      <div class="mt-4 pt-3 border-top border-secondary-subtle">
        <div class="d-flex justify-content-between align-items-center small text-secondary mb-1">
          <span><i class="bi bi-speedometer2 me-1"></i>Aturan Default:</span>
          <span class="font-mono text-light">{{ $defaultRule->speedLabel() }} · {{ $defaultRule->deviceLabel() }}</span>
        </div>
        @if (! empty($mikrotikParams['ip']) || ! empty($mikrotikParams['mac']))
          <div class="d-flex justify-content-between align-items-center text-secondary" style="font-size: 0.74rem;">
            <span>Perangkat Anda:</span>
            <span class="font-mono">
              {{ $mikrotikParams['ip'] ?: '-' }}
              @if (! empty($mikrotikParams['mac']))
                · {{ $mikrotikParams['mac'] }}
              @endif
            </span>
          </div>
        @endif
      </div>
    </div>
  </div>
</body>
</html>
