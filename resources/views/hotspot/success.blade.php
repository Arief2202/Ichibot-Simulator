<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>WiFi Terhubung · {{ $wifiSsid }}</title>
  <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
  <link href="{{ asset('simulator/css/simulator.css') }}" rel="stylesheet">
</head>
<body class="min-vh-100 d-flex align-items-center justify-content-center p-3 py-4">
  @php
    $sessionRule = is_array($hotspotSession['rule'] ?? null) ? $hotspotSession['rule'] : null;
    $ruleName = $sessionRule['name'] ?? ($rule->name ?: ($rule->is_default ? 'Default WiFi' : 'Rule Khusus'));
    $isDefaultRule = $sessionRule['is_default'] ?? $rule->is_default;
    $isUnlimitedSpeed = $sessionRule['is_unlimited_speed'] ?? $rule->is_unlimited_speed;
    $speedLabel = $sessionRule['speed_label'] ?? $rule->speedLabel();
    $isUnlimitedDevices = $sessionRule['is_unlimited_devices'] ?? $rule->is_unlimited_devices;
    $deviceLabel = $sessionRule['device_label'] ?? $rule->deviceLabel();
    $activeDevices = $hotspotSession['active_devices'] ?? null;
    $clientIp = $hotspotSession['ip'] ?? request()->ip();
    $clientMac = $hotspotSession['mac'] ?? null;
    $profileName = $hotspotSession['profile_name'] ?? $rule->mikrotikProfileName();
    $loggedInAt = ! empty($hotspotSession['logged_in_at'])
      ? \Illuminate\Support\Carbon::parse($hotspotSession['logged_in_at'])->timezone(config('app.timezone'))->format('d M Y, H:i:s')
      : now()->format('d M Y, H:i:s');
    $ttlDisplay = collect([
      $user->tempat_lahir,
      $user->tanggal_lahir?->format('d-m-Y'),
    ])->filter()->implode(', ');
    $originalDst = (string) ($hotspotSession['dst'] ?? '');
  @endphp

  <div class="container" style="max-width: 760px;">
    <div class="card bg-black bg-opacity-75 border-success border-opacity-50 shadow-lg overflow-hidden">
      {{-- Header Splash Screen --}}
      <div class="p-4 text-center border-bottom border-secondary-subtle"
        style="background: linear-gradient(135deg, rgba(25, 135, 84, 0.20) 0%, rgba(15, 23, 42, 0.65) 100%);">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success bg-opacity-25 border border-success mb-3"
          style="width: 68px; height: 68px;">
          <i class="bi bi-wifi text-success fs-1"></i>
        </div>
        <div class="mb-1">
          <span class="badge text-bg-success px-3 py-2 rounded-pill">
            <i class="bi bi-check-circle-fill me-1"></i>Koneksi WiFi Berhasil Aktif
          </span>
        </div>
        <h3 class="fw-bold text-light mt-2 mb-1">Selamat Datang, {{ $user->name }}!</h3>
        <p class="text-secondary small mb-0">
          Anda berhasil login ke jaringan <span class="text-light fw-semibold">{{ $wifiSsid }}</span>. Akses internet siap digunakan.
        </p>
      </div>

      <div class="card-body p-4">
        {{-- Ringkasan Rule MikroTik Aktif --}}
        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <div class="p-3 rounded-3 bg-dark bg-opacity-75 border border-secondary-subtle h-100">
              <div class="small text-secondary mb-1">
                <i class="bi bi-sliders me-1 text-danger"></i>Paket / Rule WiFi
              </div>
              <div class="fw-bold text-light">{{ $ruleName }}</div>
              <div class="mt-1">
                <span class="badge {{ $isDefaultRule ? 'text-bg-secondary' : 'text-bg-danger' }}">
                  {{ $isDefaultRule ? 'Rule Default' : 'Rule Khusus' }}
                </span>
              </div>
            </div>
          </div>

          <div class="col-md-4">
            <div class="p-3 rounded-3 bg-dark bg-opacity-75 border border-secondary-subtle h-100">
              <div class="small text-secondary mb-1">
                <i class="bi bi-speedometer2 me-1 text-info"></i>Batas Bandwidth
              </div>
              <div class="fw-bold fs-5 font-mono {{ $isUnlimitedSpeed ? 'text-success' : 'text-light' }}">
                {{ $speedLabel }}
              </div>
              <div class="small text-secondary">
                {{ $isUnlimitedSpeed ? 'Tanpa batas kecepatan' : 'Upload / Download' }}
              </div>
            </div>
          </div>

          <div class="col-md-4">
            <div class="p-3 rounded-3 bg-dark bg-opacity-75 border border-secondary-subtle h-100">
              <div class="small text-secondary mb-1">
                <i class="bi bi-phone-fill me-1 text-warning"></i>Batas Perangkat
              </div>
              <div class="fw-bold fs-5 {{ $isUnlimitedDevices ? 'text-success' : 'text-light' }}">
                {{ $deviceLabel }}
              </div>
              <div class="small text-secondary">
                @if ($activeDevices)
                  Aktif sekarang: <span class="text-light font-mono">{{ $activeDevices }}</span> perangkat
                @else
                  Maksimal login bersamaan
                @endif
              </div>
            </div>
          </div>
        </div>

        {{-- Identitas User Lengkap --}}
        <div class="mb-4">
          <h6 class="fw-bold text-uppercase text-secondary small mb-3 d-flex align-items-center gap-2">
            <i class="bi bi-person-vcard-fill text-danger"></i>
            <span>Identitas Pengguna Login</span>
          </h6>

          <div class="table-responsive rounded-3 border border-secondary-subtle">
            <table class="table table-dark table-striped table-sm align-middle mb-0">
              <tbody>
                <tr>
                  <th class="text-secondary fw-normal ps-3 py-2" style="width: 34%;">Nama Lengkap</th>
                  <td class="fw-semibold text-light pe-3 py-2">{{ $user->name }}</td>
                </tr>
                <tr>
                  <th class="text-secondary fw-normal ps-3 py-2">ID Angkatan</th>
                  <td class="font-mono text-light pe-3 py-2">{{ $user->id_angkatan ?: '-' }}</td>
                </tr>
                <tr>
                  <th class="text-secondary fw-normal ps-3 py-2">Username</th>
                  <td class="font-mono text-light pe-3 py-2">{{ $user->username ?: '-' }}</td>
                </tr>
                <tr>
                  <th class="text-secondary fw-normal ps-3 py-2">Role / Status</th>
                  <td class="pe-3 py-2">
                    <span class="badge {{ $user->roleBadgeClass() }} text-uppercase me-1">{{ $user->roleLabel() }}</span>
                    <span class="badge {{ $user->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                      {{ $user->is_active ? 'Akun Aktif' : 'Nonaktif' }}
                    </span>
                  </td>
                </tr>
                <tr>
                  <th class="text-secondary fw-normal ps-3 py-2">Tim / Sekolah / Instansi</th>
                  <td class="text-light pe-3 py-2">{{ $user->team_name ?: '-' }}</td>
                </tr>
                <tr>
                  <th class="text-secondary fw-normal ps-3 py-2">Email</th>
                  <td class="text-light pe-3 py-2">{{ $user->email ?: '-' }}</td>
                </tr>
                <tr>
                  <th class="text-secondary fw-normal ps-3 py-2">NIS / NISN</th>
                  <td class="font-mono text-light pe-3 py-2">
                    {{ $user->nis ?: '-' }} <span class="text-secondary">/</span> {{ $user->nisn ?: '-' }}
                  </td>
                </tr>
                <tr>
                  <th class="text-secondary fw-normal ps-3 py-2">Tempat, Tanggal Lahir</th>
                  <td class="text-light pe-3 py-2">{{ $ttlDisplay !== '' ? $ttlDisplay : '-' }}</td>
                </tr>
                <tr>
                  <th class="text-secondary fw-normal ps-3 py-2">Alamat</th>
                  <td class="text-light pe-3 py-2">{{ $user->alamat ?: '-' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        {{-- Informasi Sesi Perangkat --}}
        <div class="p-3 rounded-3 bg-dark bg-opacity-50 border border-secondary-subtle mb-4 small">
          <div class="row g-2 text-secondary">
            <div class="col-sm-6">
              <i class="bi bi-hdd-network me-1"></i>IP Perangkat:
              <span class="font-mono text-light">{{ $clientIp ?: '-' }}</span>
            </div>
            <div class="col-sm-6">
              <i class="bi bi-cpu me-1"></i>MAC Address:
              <span class="font-mono text-light">{{ $clientMac ?: '-' }}</span>
            </div>
            <div class="col-sm-6">
              <i class="bi bi-router me-1"></i>Profile MikroTik:
              <span class="font-mono text-light">{{ $profileName }}</span>
            </div>
            <div class="col-sm-6">
              <i class="bi bi-clock me-1"></i>Waktu Login:
              <span class="font-mono text-light">{{ $loggedInAt }}</span>
            </div>
          </div>
        </div>

        {{-- Tombol Aksi --}}
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('simulator.maps') }}" class="btn btn-danger fw-semibold">
              <i class="bi bi-controller me-1"></i>Buka Simulator
            </a>
            @if ($originalDst !== '' && ! str_contains($originalDst, '/hotspot/'))
              <a href="{{ $originalDst }}" class="btn btn-outline-success fw-semibold">
                <i class="bi bi-globe2 me-1"></i>Lanjutkan ke Internet
              </a>
            @endif
            <a href="{{ route('profile.edit') }}" class="btn btn-outline-light">
              <i class="bi bi-person-gear me-1"></i>Edit Profil
            </a>
          </div>

          <form method="POST" action="{{ route('hotspot.logout') }}" class="m-0">
            @csrf
            <button type="submit" class="btn btn-outline-secondary">
              <i class="bi bi-box-arrow-right me-1"></i>Putuskan WiFi
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
