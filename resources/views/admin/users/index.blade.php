@extends('admin.layout')

@section('title', 'Kelola Users')

@section('content')
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h4 class="fw-bold mb-0"><i class="bi bi-people-fill text-danger me-2"></i>Kelola Users</h4>
      <div class="small text-secondary">
        @if (auth()->user()->isSuperadmin())
          Kelola akun Superadmin, Panitia, Admin, dan Anggota untuk simulator &amp; battle.
        @else
          Tambah dan kelola akun Anggota untuk simulator &amp; battle.
        @endif
      </div>
    </div>
    <a href="{{ route('admin.users.create') }}" class="btn btn-danger btn-sm fw-semibold">
      <i class="bi bi-person-plus-fill me-1"></i>{{ auth()->user()->isSuperadmin() ? 'Tambah User' : 'Tambah Anggota' }}
    </a>
  </div>

  <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 mb-3">
    <div class="col-sm-6 col-md-5">
      <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm bg-dark text-light border-secondary"
        placeholder="Cari ID angkatan, nama, username, email, NIS/NISN...">
    </div>
    <div class="col-sm-4 col-md-3">
      <select name="role" class="form-select form-select-sm bg-dark text-light border-secondary">
        <option value="">Semua Role</option>
        <option value="superadmin" {{ $role === 'superadmin' ? 'selected' : '' }}>Superadmin</option>
        <option value="panitia" {{ $role === 'panitia' ? 'selected' : '' }}>Panitia</option>
        <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Admin</option>
        <option value="anggota" {{ $role === 'anggota' ? 'selected' : '' }}>Anggota</option>
      </select>
    </div>
    <div class="col-sm-2 d-flex gap-1">
      <button type="submit" class="btn btn-sm btn-outline-light">Filter</button>
      @if ($q !== '' || $role !== '')
        <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
      @endif
    </div>
  </form>

  <div class="card bg-black bg-opacity-50 border-secondary-subtle">
    <div class="card-body p-3">
      <div class="table-responsive">
        <table id="adminUsersTable" class="table table-dark table-hover align-middle mb-0 w-100">
          <thead>
            <tr class="small text-secondary">
              <th style="width: 115px;">ID Angkatan</th>
              <th>Nama &amp; Tim</th>
              <th>Username / Email</th>
              <th>Role</th>
              <th>Data Plan DB</th>
              <th>Status</th>
              <th class="text-end" style="width: 150px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($users as $u)
              @php
                $canEditTarget = auth()->user()->isSuperadmin() || $u->isAnggota();
              @endphp
              <tr class="{{ $u->is_active ? '' : 'opacity-50' }}">
                <td class="font-mono small text-nowrap" data-order="{{ filled($u->id_angkatan) ? $u->id_angkatan : '' }}">
                  @if (filled($u->id_angkatan))
                    <span class="badge text-bg-dark border border-secondary text-light">{{ $u->id_angkatan }}</span>
                  @else
                    <span class="text-secondary">-</span>
                  @endif
                </td>
                <td>
                  <div class="fw-semibold text-light">{{ $u->name }}</div>
                  @if ($u->team_name)
                    <div class="small text-secondary">{{ $u->team_name }}</div>
                  @endif
                </td>
                <td class="small">
                  <div class="font-mono text-light">{{ $u->username ?: '-' }}</div>
                  <div class="text-secondary">{{ $u->email ?: '-' }}</div>
                </td>
                <td>
                  <span class="badge {{ $u->roleBadgeClass() }} text-uppercase">{{ $u->roleLabel() }}</span>
                </td>
                <td class="small">
                  @if ($u->simulator_state_count > 0)
                    <span class="badge text-bg-success"><i class="bi bi-cloud-check me-1"></i>Tersimpan</span>
                  @else
                    <span class="text-secondary">Belum ada</span>
                  @endif
                </td>
                <td>
                  <span class="badge {{ $u->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                    {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>
                <td class="text-end text-nowrap">
                  @if ($canEditTarget)
                    <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-xs btn-outline-light">
                      <i class="bi bi-pencil me-1"></i>Edit
                    </a>
                    @if (auth()->id() !== $u->id)
                      <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="d-inline"
                        onsubmit="return confirm('Hapus user {{ addslashes($u->name) }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-xs btn-outline-danger">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    @endif
                  @else
                    <span class="badge text-bg-dark border border-secondary text-secondary">Terlindungi</span>
                  @endif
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
    const parseIdAngkatan = (val) => {
      const s = String(val ?? "").replace(/<[^>]*>/g, "").trim();
      if (!s || s === "-") return null;
      return /^\d+$/.test(s) ? Number(s) : s;
    };
    window.DataTable.ext.type.order["id-angkatan-pre"] = (d) => parseIdAngkatan(d);
    window.DataTable.ext.type.order["id-angkatan-asc"] = (a, b) => {
      if (a === null && b === null) return 0;
      if (a === null) return 1;
      if (b === null) return -1;
      if (typeof a === "number" && typeof b === "number") return a - b;
      return String(a).localeCompare(String(b), undefined, { numeric: true });
    };
    window.DataTable.ext.type.order["id-angkatan-desc"] = (a, b) => {
      if (a === null && b === null) return 0;
      if (a === null) return 1;
      if (b === null) return -1;
      if (typeof a === "number" && typeof b === "number") return b - a;
      return String(b).localeCompare(String(a), undefined, { numeric: true });
    };

    new window.DataTable("#adminUsersTable", {
      language: window.ICHIBOT_DT_LANG,
      pageLength: 10,
      lengthMenu: [10, 25, 50, 100],
      order: [],
      columnDefs: [
        { type: "id-angkatan", targets: [0] },
        { orderable: false, searchable: false, targets: [6] },
      ],
    });
  </script>
@endpush
