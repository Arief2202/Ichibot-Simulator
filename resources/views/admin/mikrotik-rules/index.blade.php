@extends('admin.layout')

@section('title', 'MikroTik Rules')

@section('content')
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h4 class="fw-bold mb-0"><i class="bi bi-router-fill text-danger me-2"></i>MikroTik Hotspot Rules</h4>
      <div class="small text-secondary">
        Kelola batas kecepatan bandwidth dan batas maksimal perangkat untuk login WiFi Hotspot (tanpa RADIUS, via RouterOS v7 REST API).
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('hotspot.login') }}" target="_blank" class="btn btn-outline-light btn-sm">
        <i class="bi bi-wifi me-1"></i>Preview Login WiFi
      </a>
      <a href="{{ route('admin.mikrotik-rules.setup') }}" class="btn btn-outline-info btn-sm fw-semibold">
        <i class="bi bi-terminal me-1"></i>Panduan &amp; Config MikroTik
      </a>
      <a href="{{ route('admin.mikrotik-rules.create') }}" class="btn btn-danger btn-sm fw-semibold">
        <i class="bi bi-plus-circle me-1"></i>Tambah Rule Khusus
      </a>
    </div>
  </div>

  {{-- Status Koneksi MikroTik + Default Rule --}}
  <div class="row g-3 mb-3">
    <div class="col-lg-5">
      <div class="card bg-black bg-opacity-50 border-secondary-subtle h-100">
        <div class="card-body d-flex flex-column justify-content-between gap-2">
          <div>
            <div class="d-flex align-items-center justify-content-between mb-1">
              <span class="small text-secondary text-uppercase fw-semibold">Status RouterOS v7 REST API</span>
              @if ($mikrotikEnabled)
                <span class="badge text-bg-success"><i class="bi bi-check-circle me-1"></i>Aktif</span>
              @else
                <span class="badge text-bg-secondary"><i class="bi bi-pause-circle me-1"></i>Nonaktif (.env)</span>
              @endif
            </div>
            <div class="font-mono small text-light text-truncate">{{ $mikrotikBaseUrl }}</div>
            <div class="small text-secondary mt-1">
              @if ($mikrotikEnabled)
                Sinkronisasi otomatis aktif setiap kali user login WiFi atau rule disimpan.
              @else
                Atur <code class="text-warning">MIKROTIK_ENABLED=true</code> di file <code>.env</code> setelah RouterOS siap.
              @endif
            </div>
          </div>

          <div class="d-flex flex-wrap gap-2 mt-2">
            <form method="POST" action="{{ route('admin.mikrotik-rules.test-connection') }}" class="m-0">
              @csrf
              <button type="submit" class="btn btn-xs btn-outline-light">
                <i class="bi bi-plug me-1"></i>Test Koneksi MikroTik
              </button>
            </form>
            <a href="{{ route('admin.mikrotik-rules.download-login-html') }}" class="btn btn-xs btn-outline-warning">
              <i class="bi bi-download me-1"></i>Download login.html
            </a>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card bg-black bg-opacity-50 border-danger border-opacity-50 h-100">
        <div class="card-body d-flex flex-column justify-content-between gap-2">
          <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
            <div>
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge text-bg-danger">DEFAULT RULE</span>
                <span class="fw-bold text-light">{{ $defaultRule->name ?: 'Default WiFi' }}</span>
              </div>
              <div class="small text-secondary">
                Otomatis berlaku untuk semua user yang <strong>tidak terdaftar</strong> di daftar rule khusus di bawah (atau rule khususnya nonaktif).
              </div>
            </div>
            <div class="d-flex gap-1">
              <a href="{{ route('admin.mikrotik-rules.edit', $defaultRule) }}" class="btn btn-xs btn-outline-light">
                <i class="bi bi-pencil me-1"></i>Edit Default
              </a>
              @if ($mikrotikEnabled)
                <form method="POST" action="{{ route('admin.mikrotik-rules.sync', $defaultRule) }}" class="m-0">
                  @csrf
                  <button type="submit" class="btn btn-xs btn-outline-info" title="Sinkronkan profile default ke MikroTik">
                    <i class="bi bi-arrow-repeat"></i>
                  </button>
                </form>
              @endif
            </div>
          </div>

          <div class="row g-2 mt-1">
            <div class="col-sm-4">
              <div class="p-2 rounded bg-dark border border-secondary-subtle">
                <div class="text-secondary" style="font-size: 0.72rem;">Max Bandwidth</div>
                <div class="fw-bold font-mono {{ $defaultRule->is_unlimited_speed ? 'text-success' : 'text-light' }}">
                  {{ $defaultRule->speedLabel() }}
                </div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="p-2 rounded bg-dark border border-secondary-subtle">
                <div class="text-secondary" style="font-size: 0.72rem;">Max Device</div>
                <div class="fw-bold {{ $defaultRule->is_unlimited_devices ? 'text-success' : 'text-light' }}">
                  {{ $defaultRule->deviceLabel() }}
                </div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="p-2 rounded bg-dark border border-secondary-subtle">
                <div class="text-secondary" style="font-size: 0.72rem;">Profile MikroTik</div>
                <div class="fw-semibold font-mono small text-info text-truncate">{{ $defaultRule->mikrotikProfileName() }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Tabel Rule Khusus Per User --}}
  <div class="card bg-black bg-opacity-50 border-secondary-subtle">
    <div class="card-header border-secondary-subtle d-flex align-items-center justify-content-between py-2">
      <span class="fw-semibold small text-light">
        <i class="bi bi-person-badge me-1 text-danger"></i>Daftar Rule Khusus User ({{ $rules->count() }})
      </span>
      <span class="small text-secondary">User di luar daftar ini otomatis memakai Rule Default ({{ $defaultRule->speedLabel() }}, {{ $defaultRule->deviceLabel() }})</span>
    </div>
    <div class="card-body p-3">
      <div class="table-responsive">
        <table id="mikrotikRulesTable" class="table table-dark table-hover align-middle mb-0 w-100">
          <thead>
            <tr class="small text-secondary">
              <th>User</th>
              <th>Nama Rule</th>
              <th>Limit Speed</th>
              <th>Max Device</th>
              <th>Profile MikroTik</th>
              <th>Status</th>
              <th class="text-end" style="width: 175px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($rules as $r)
              <tr class="{{ $r->is_active ? '' : 'opacity-50' }}">
                <td>
                  @if ($r->user)
                    <div class="fw-semibold text-light">{{ $r->user->name }}</div>
                    <div class="small text-secondary font-mono">
                      {{ $r->user->id_angkatan ? '['.$r->user->id_angkatan.'] ' : '' }}{{ $r->user->username }}
                      <span class="badge {{ $r->user->roleBadgeClass() }} ms-1">{{ $r->user->roleLabel() }}</span>
                    </div>
                  @else
                    <span class="text-secondary">-</span>
                  @endif
                </td>
                <td>
                  <div class="text-light">{{ $r->name ?: 'Rule Khusus' }}</div>
                  @if ($r->notes)
                    <div class="small text-secondary">{{ $r->notes }}</div>
                  @endif
                </td>
                <td>
                  @if ($r->is_unlimited_speed)
                    <span class="badge text-bg-success"><i class="bi bi-infinity me-1"></i>Unlimited</span>
                  @else
                    <span class="badge text-bg-dark border border-info text-info font-mono">{{ $r->speedLabel() }}</span>
                  @endif
                </td>
                <td>
                  @if ($r->is_unlimited_devices)
                    <span class="badge text-bg-success"><i class="bi bi-infinity me-1"></i>Unlimited</span>
                  @else
                    <span class="badge text-bg-dark border border-warning text-warning">{{ $r->deviceLabel() }}</span>
                  @endif
                </td>
                <td class="font-mono small text-secondary">{{ $r->mikrotikProfileName() }}</td>
                <td>
                  @if ($r->is_active)
                    <span class="badge text-bg-success">Aktif</span>
                  @else
                    <span class="badge text-bg-secondary" title="Nonaktif: user kembali ke Rule Default">Nonaktif (Default)</span>
                  @endif
                </td>
                <td class="text-end text-nowrap">
                  @if ($mikrotikEnabled)
                    <form method="POST" action="{{ route('admin.mikrotik-rules.sync', $r) }}" class="d-inline">
                      @csrf
                      <button type="submit" class="btn btn-xs btn-outline-info" title="Sinkronkan user & profile ini ke MikroTik">
                        <i class="bi bi-arrow-repeat"></i>
                      </button>
                    </form>
                  @endif
                  <a href="{{ route('admin.mikrotik-rules.edit', $r) }}" class="btn btn-xs btn-outline-light">
                    <i class="bi bi-pencil me-1"></i>Edit
                  </a>
                  <form method="POST" action="{{ route('admin.mikrotik-rules.destroy', $r) }}" class="d-inline"
                    onsubmit="return confirm('Hapus rule khusus untuk {{ addslashes($r->user?->name ?? 'user ini') }}? User akan kembali menggunakan Rule Default.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-xs btn-outline-danger" title="Hapus rule khusus">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    new window.DataTable("#mikrotikRulesTable", {
      language: window.ICHIBOT_DT_LANG,
      pageLength: 10,
      lengthMenu: [10, 25, 50, 100],
      order: [],
      columnDefs: [
        { orderable: false, searchable: false, targets: [6] },
      ],
    });
  </script>
@endpush
