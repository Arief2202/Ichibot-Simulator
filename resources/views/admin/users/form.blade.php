@extends('admin.layout')

@section('title', $isEdit ? 'Edit User' : 'Tambah User')

@section('content')
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h4 class="fw-bold mb-0">
      <i class="bi bi-person-gear text-danger me-2"></i>{{ $isEdit ? 'Edit User: ' . $user->name : 'Tambah User Baru' }}
    </h4>
    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
  </div>

  @if ($errors->any())
    <div class="alert alert-danger small">
      <ul class="mb-0 ps-3">
        @foreach ($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ $isEdit ? route('admin.users.update', $user) : route('admin.users.store') }}"
    class="card bg-black bg-opacity-50 border-secondary-subtle">
    @csrf
    @if ($isEdit)
      @method('PUT')
    @endif

    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label small text-secondary">Nama Lengkap *</label>
          <input type="text" name="name" value="{{ old('name', $user->name) }}" required
            class="form-control form-control-sm bg-dark text-light border-secondary">
        </div>
        <div class="col-md-6">
          <label class="form-label small text-secondary">Nama Tim / Sekolah / Instansi</label>
          <input type="text" name="team_name" value="{{ old('team_name', $user->team_name) }}"
            class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Tim Robot A">
        </div>

        <div class="col-md-6">
          <label class="form-label small text-secondary">Username *</label>
          <input type="text" name="username" value="{{ old('username', $user->username) }}" required
            class="form-control form-control-sm bg-dark text-light border-secondary font-mono" placeholder="anggota1">
        </div>
        <div class="col-md-6">
          <label class="form-label small text-secondary">Email *</label>
          <input type="email" name="email" value="{{ old('email', $user->email) }}" required
            class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="anggota1@ichibot.local">
        </div>

        @if ($canSelectRole ?? auth()->user()->isSuperadmin())
          @php
            $roleLabels = [
              'superadmin' => 'Superadmin',
              'panitia' => 'Panitia',
              'admin' => 'Admin',
              'anggota' => 'Anggota',
            ];
            $roleOptions = $assignableRoles ?? array_keys($roleLabels);
            $selectedRole = old('role', $user->role);
          @endphp
          <div class="col-md-6">
            <label class="form-label small text-secondary">Role *</label>
            <select name="role" class="form-select form-select-sm bg-dark text-light border-secondary"
              {{ $isEdit && auth()->id() === $user->id ? 'disabled' : '' }}>
              @foreach ($roleOptions as $rKey)
                <option value="{{ $rKey }}" {{ $selectedRole === $rKey ? 'selected' : '' }}>
                  {{ $roleLabels[$rKey] ?? ucfirst($rKey) }}
                </option>
              @endforeach
            </select>
            @if ($isEdit && auth()->id() === $user->id)
              <input type="hidden" name="role" value="{{ $user->role }}">
            @endif
          </div>
        @endif
        <div class="{{ ($canSelectRole ?? auth()->user()->isSuperadmin()) ? 'col-md-6' : 'col-12' }} d-flex align-items-end">
          <div class="form-check form-switch mb-1">
            <input class="form-check-input" type="checkbox" role="switch" id="isActive" name="is_active" value="1"
              {{ old('is_active', $user->is_active ?? true) ? 'checked' : '' }}
              {{ $isEdit && auth()->id() === $user->id ? 'disabled' : '' }}>
            <label class="form-check-label small fw-semibold" for="isActive">Akun Aktif</label>
          </div>
          @if ($isEdit && auth()->id() === $user->id)
            <input type="hidden" name="is_active" value="1">
          @endif
        </div>

        <div class="col-md-6">
          <label class="form-label small text-secondary">
            Password {{ $isEdit ? '(kosongkan jika tidak diubah)' : '*' }}
          </label>
          <input type="password" name="password" {{ $isEdit ? '' : 'required' }}
            class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Min. 6 karakter">
        </div>
        <div class="col-md-6">
          <label class="form-label small text-secondary">Konfirmasi Password</label>
          <input type="password" name="password_confirmation" {{ $isEdit ? '' : 'required' }}
            class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Ulangi password">
        </div>
      </div>
    </div>

    <div class="card-footer border-secondary-subtle d-flex justify-content-end gap-2">
      <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">Batal</a>
      <button type="submit" class="btn btn-sm btn-danger fw-semibold px-4">
        <i class="bi bi-save me-1"></i>Simpan User
      </button>
    </div>
  </form>
@endsection
