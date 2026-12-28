<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login · MS Robotics — Robot Simulator</title>
  <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
  <link href="{{ asset('simulator/css/simulator.css') }}" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
  <div class="card bg-black bg-opacity-75 border-secondary shadow-lg" style="width: 100%; max-width: 400px;">
    <div class="card-body p-4">
      <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger bg-opacity-10 border border-danger border-opacity-25 mb-2" style="width: 52px; height: 52px;">
          <i class="bi bi-cpu-fill text-danger fs-4"></i>
        </div>
        <h5 class="fw-bold mb-0 text-center">MS Robotics</h5>
        <div class="fw-semibold text-light-emphasis mb-2 text-center">Robot Simulator</div>
        <p class="text-secondary small mb-0 text-center">Masuk dengan ID Angkatan Robotika</p>
      </div>

      @if (session('success'))
        <div class="alert alert-success py-2 small">{{ session('success') }}</div>
      @endif

      @if (session('error'))
        <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger py-2 small mb-3">
          {{ $errors->first() }}
        </div>
      @endif

      <form method="POST" action="{{ route('login.submit') }}">
        @csrf
        <div class="mb-3">
          <label for="login" class="form-label small text-secondary">ID Angkatan</label>
          <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
            class="form-control bg-dark text-light border-secondary">
        </div>

        <div class="mb-3">
          <label for="password" class="form-label small text-secondary">Password</label>
          <input id="password" name="password" type="password" required
            class="form-control bg-dark text-light border-secondary" placeholder="••••••••">
        </div>

        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="remember" id="remember" checked>
          <label class="form-check-label small text-secondary" for="remember">Ingat saya</label>
        </div>

        <button type="submit" class="btn btn-danger w-100 fw-semibold">
          <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
        </button>
      </form>

      <hr class="border-secondary-subtle my-4">

      <div class="text-center">
        <p class="small text-secondary mb-2">
          Tidak punya akun atau belum terdaftar sebagai anggota?
        </p>
        <a href="{{ route('simulator.maps') }}" class="btn btn-outline-light w-100 fw-semibold">
          <i class="bi bi-controller me-1"></i>Bermain Sebagai Tamu
        </a>
        <div class="text-warning-emphasis mt-2" style="font-size: 0.72rem; line-height: 1.4;">
          <i class="bi bi-exclamation-triangle me-1"></i>Jika bermain sebagai tamu akan ada potensi plan hilang!, hubungi admin untuk menjadi anggota
        </div>
      </div>
    </div>
  </div>
</body>
</html>
