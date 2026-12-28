<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Profil · MS Robotics</title>

  <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
  <link href="{{ asset('simulator/css/simulator.css') }}" rel="stylesheet">
</head>
<body>
  <div class="container py-4" style="max-width: 820px;">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 pb-3 border-bottom border-secondary-subtle">
      <div>
        <h4 class="fw-bold mb-1 text-light">
          <i class="bi bi-person-gear text-danger me-2"></i>Edit Profil
        </h4>
        <p class="text-secondary small mb-0">Perbarui biodata, email, dan password akun Anda.</p>
      </div>
      <div class="d-flex align-items-center gap-2">
        <a href="{{ route('simulator.maps') }}" class="btn btn-sm btn-outline-light">
          <i class="bi bi-arrow-left me-1"></i>Kembali ke Lintasan
        </a>
        <form method="POST" action="{{ route('logout') }}" class="m-0">
          @csrf
          <button type="submit" class="btn btn-sm btn-outline-secondary" title="Keluar">
            <i class="bi bi-box-arrow-right"></i>
          </button>
        </form>
      </div>
    </div>

    @if (session('success'))
      <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
        <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    @endif

    @if ($errors->any())
      <div class="alert alert-danger small">
        <ul class="mb-0 ps-3">
          @foreach ($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('profile.update') }}"
      class="card bg-black bg-opacity-50 border-secondary-subtle">
      @csrf
      @method('PUT')

      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <label for="profileName" class="form-label small text-secondary">Nama Lengkap *</label>
            <input id="profileName" type="text" name="name" value="{{ old('name', $user->name) }}" required
              class="form-control form-control-sm bg-dark text-light border-secondary">
          </div>
          <div class="col-md-6">
            <label for="profileTeam" class="form-label small text-secondary">Nama Tim / Sekolah / Instansi</label>
            <input id="profileTeam" type="text" name="team_name" value="{{ old('team_name', $user->team_name) }}"
              class="form-control form-control-sm bg-dark text-light border-secondary">
          </div>

          <div class="col-md-6">
            <label for="profileEmail" class="form-label small text-secondary">Email</label>
            <input id="profileEmail" type="email" name="email" value="{{ old('email', $user->email) }}"
              class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Opsional">
          </div>
          <div class="col-md-3">
            <label for="profileTempatLahir" class="form-label small text-secondary">Tempat Lahir</label>
            <input id="profileTempatLahir" type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $user->tempat_lahir) }}"
              class="form-control form-control-sm bg-dark text-light border-secondary">
          </div>
          <div class="col-md-3">
            <label for="profileTanggalLahir" class="form-label small text-secondary">Tanggal Lahir</label>
            <input id="profileTanggalLahir" type="date" name="tanggal_lahir"
              value="{{ old('tanggal_lahir', $user->tanggal_lahir?->format('Y-m-d')) }}"
              class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
          </div>

          <div class="col-md-6">
            <label for="profileNis" class="form-label small text-secondary">NIS</label>
            <input id="profileNis" type="text" name="nis" value="{{ old('nis', $user->nis) }}"
              class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
          </div>
          <div class="col-md-6">
            <label for="profileNisn" class="form-label small text-secondary">NISN</label>
            <input id="profileNisn" type="text" name="nisn" value="{{ old('nisn', $user->nisn) }}"
              class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
          </div>

          <div class="col-12">
            <label for="profileAlamat" class="form-label small text-secondary">Alamat</label>
            <textarea id="profileAlamat" name="alamat" rows="2"
              class="form-control form-control-sm bg-dark text-light border-secondary">{{ old('alamat', $user->alamat) }}</textarea>
          </div>

          <div class="col-12"><hr class="border-secondary-subtle my-1"></div>

          <div class="col-md-6">
            <label for="profilePassword" class="form-label small text-secondary">Password Baru (kosongkan jika tidak diubah)</label>
            <input id="profilePassword" type="password" name="password"
              class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Min. 6 karakter">
          </div>
          <div class="col-md-6">
            <label for="profilePasswordConfirm" class="form-label small text-secondary">Konfirmasi Password Baru</label>
            <input id="profilePasswordConfirm" type="password" name="password_confirmation"
              class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Ulangi password baru">
          </div>
        </div>
      </div>

      <div class="card-footer border-secondary-subtle d-flex justify-content-end gap-2">
        <a href="{{ route('simulator.maps') }}" class="btn btn-sm btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-sm btn-danger fw-semibold px-4">
          <i class="bi bi-save me-1"></i>Simpan Perubahan
        </button>
      </div>
    </form>
  </div>

  <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
