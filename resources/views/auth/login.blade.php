<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login · Ichibot Simulator</title>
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
        <h5 class="fw-bold mb-1">Ichibot Simulator</h5>
        <p class="text-secondary small mb-0">Masuk dengan akun Superadmin, Panitia, Admin, atau Anggota</p>
      </div>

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
          <label for="login" class="form-label small text-secondary">Username atau Email</label>
          <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
            class="form-control bg-dark text-light border-secondary" placeholder="admin / peserta1">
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

      <div class="text-center mt-3">
        <a href="{{ route('simulator.maps') }}" class="small text-secondary text-decoration-none">
          <i class="bi bi-arrow-left me-1"></i>Kembali ke Pilih Lintasan
        </a>
      </div>

      @if (config('app.debug'))
        <div class="mt-4 pt-3 border-top border-secondary-subtle small text-secondary" style="font-size: 0.74rem;">
          <div class="fw-semibold text-light mb-1">Akun Default (Local):</div>
          <div class="font-mono">Superadmin : superadmin / superadmin123</div>
          <div class="font-mono">Panitia    : panitia / panitia123</div>
          <div class="font-mono">Admin      : admin / admin123</div>
          <div class="font-mono">Anggota    : peserta1 / peserta123</div>
          <div class="font-mono">Anggota    : peserta2 / peserta123</div>
        </div>
      @endif
    </div>
  </div>
</body>
</html>
