@extends('admin.layout')

@section('title', $rule->is_default ? 'Edit Default Rule MikroTik' : ($isEdit ? 'Edit MikroTik Rule' : 'Tambah MikroTik Rule'))

@section('content')
  @php
    $isDefault = (bool) $rule->is_default;
    $isUnlimitedSpeed = (bool) old('is_unlimited_speed', $rule->is_unlimited_speed);
    $isUnlimitedDevices = (bool) old('is_unlimited_devices', $rule->is_unlimited_devices);
  @endphp

  <div class="d-flex align-items-center justify-content-between mb-3">
    <h4 class="fw-bold mb-0">
      <i class="bi bi-router text-danger me-2"></i>
      @if ($isDefault)
        Edit Default Rule WiFi
      @elseif ($isEdit)
        Edit Rule Khusus: {{ $rule->user?->name ?? 'User' }}
      @else
        Tambah Rule Khusus User
      @endif
    </h4>
    <a href="{{ route('admin.mikrotik-rules.index') }}" class="btn btn-sm btn-outline-secondary">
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

  <form method="POST"
    action="{{ $isEdit ? route('admin.mikrotik-rules.update', $rule) : route('admin.mikrotik-rules.store') }}"
    class="card bg-black bg-opacity-50 border-secondary-subtle">
    @csrf
    @if ($isEdit)
      @method('PUT')
    @endif

    <div class="card-body">
      <div class="row g-3">
        @if ($isDefault)
          <div class="col-12">
            <div class="alert alert-info py-2 small mb-0">
              <i class="bi bi-info-circle me-1"></i>
              Ini adalah <strong>Rule Default</strong>. Semua user yang tidak terdaftar di daftar rule khusus otomatis mengikuti aturan ini.
            </div>
          </div>
        @else
          <div class="col-md-6">
            <label for="ruleUserId" class="form-label small text-secondary">Pilih User *</label>
            <select id="ruleUserId" name="user_id" required
              class="form-select form-select-sm bg-dark text-light border-secondary">
              <option value="">-- Pilih User --</option>
              @foreach ($availableUsers as $u)
                <option value="{{ $u->id }}" {{ (int) old('user_id', $rule->user_id) === $u->id ? 'selected' : '' }}>
                  {{ $u->id_angkatan ? '['.$u->id_angkatan.'] ' : '' }}{{ $u->name }} ({{ $u->username }}) · {{ $u->roleLabel() }}
                </option>
              @endforeach
            </select>
            <div class="form-text text-secondary small">Setiap user hanya memiliki 1 rule khusus di tabel <code>mikrotik_rules</code>.</div>
          </div>
        @endif

        <div class="{{ $isDefault ? 'col-md-6' : 'col-md-6' }}">
          <label for="ruleName" class="form-label small text-secondary">Nama Rule / Paket</label>
          <input id="ruleName" type="text" name="name" value="{{ old('name', $rule->name) }}"
            class="form-control form-control-sm bg-dark text-light border-secondary"
            placeholder="{{ $isDefault ? 'Default WiFi' : 'misal: Pembina Unlimited / VIP 20 Mbps' }}">
        </div>

        <div class="col-12"><hr class="border-secondary-subtle my-1"></div>

        {{-- Limit Speed Bandwidth --}}
        <div class="col-md-6">
          <div class="p-3 rounded-3 bg-dark bg-opacity-50 border border-secondary-subtle h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <label for="rateLimitInput" class="form-label small fw-semibold text-light mb-0">
                <i class="bi bi-speedometer2 text-info me-1"></i>Limit Speed Bandwidth
              </label>
              <div class="form-check form-switch m-0">
                <input class="form-check-input" type="checkbox" role="switch" id="unlimitedSpeedSwitch"
                  name="is_unlimited_speed" value="1" {{ $isUnlimitedSpeed ? 'checked' : '' }}>
                <label class="form-check-label small text-success fw-semibold" for="unlimitedSpeedSwitch">Unlimited</label>
              </div>
            </div>

            <input id="rateLimitInput" type="text" name="rate_limit"
              value="{{ old('rate_limit', $rule->rate_limit ?: '5M/5M') }}"
              class="form-control form-control-sm bg-dark text-light border-secondary font-mono"
              placeholder="5M/5M" {{ $isUnlimitedSpeed ? 'disabled' : '' }}>

            <div class="d-flex flex-wrap gap-1 mt-2" id="speedPresets">
              @foreach (['2M/2M', '5M/5M', '10M/10M', '20M/20M', '50M/50M', '5M/10M'] as $preset)
                <button type="button" class="btn btn-xs btn-outline-secondary font-mono speed-preset-btn"
                  data-rate="{{ $preset }}">{{ $preset }}</button>
              @endforeach
            </div>

            <div class="form-text text-secondary small mt-2">
              Format MikroTik <code>upload/download</code> (contoh: <code>5M/5M</code> = 5 Mbps up / 5 Mbps down, <code>512k/2M</code>).
            </div>
          </div>
        </div>

        {{-- Limit Max Device --}}
        <div class="col-md-6">
          <div class="p-3 rounded-3 bg-dark bg-opacity-50 border border-secondary-subtle h-100">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <label for="maxDevicesInput" class="form-label small fw-semibold text-light mb-0">
                <i class="bi bi-phone-fill text-warning me-1"></i>Limit Max Device (Shared Users)
              </label>
              <div class="form-check form-switch m-0">
                <input class="form-check-input" type="checkbox" role="switch" id="unlimitedDevicesSwitch"
                  name="is_unlimited_devices" value="1" {{ $isUnlimitedDevices ? 'checked' : '' }}>
                <label class="form-check-label small text-success fw-semibold" for="unlimitedDevicesSwitch">Unlimited</label>
              </div>
            </div>

            <input id="maxDevicesInput" type="number" name="max_devices" min="1" max="500"
              value="{{ old('max_devices', $rule->max_devices ?: 1) }}"
              class="form-control form-control-sm bg-dark text-light border-secondary font-mono"
              {{ $isUnlimitedDevices ? 'disabled' : '' }}>

            <div class="d-flex flex-wrap gap-1 mt-2" id="devicePresets">
              @foreach ([1, 2, 3, 5, 10] as $devPreset)
                <button type="button" class="btn btn-xs btn-outline-secondary device-preset-btn"
                  data-devices="{{ $devPreset }}">{{ $devPreset }} Device</button>
              @endforeach
            </div>

            <div class="form-text text-secondary small mt-2">
              Menentukan berapa perangkat maksimal yang boleh login bersamaan menggunakan akun ini.
            </div>
          </div>
        </div>

        <div class="col-12">
          <label for="ruleNotes" class="form-label small text-secondary">Catatan (opsional)</label>
          <input id="ruleNotes" type="text" name="notes" value="{{ old('notes', $rule->notes) }}"
            class="form-control form-control-sm bg-dark text-light border-secondary"
            placeholder="misal: Akses laptop + HP pembina / panitia lomba">
        </div>

        @if (! $isDefault)
          <div class="col-md-6">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="ruleIsActive" name="is_active" value="1"
                {{ old('is_active', $rule->is_active ?? true) ? 'checked' : '' }}>
              <label class="form-check-label small fw-semibold" for="ruleIsActive">
                Rule Khusus Aktif <span class="text-secondary fw-normal">(jika dimatikan, user sementara kembali ke Rule Default)</span>
              </label>
            </div>
          </div>

          @if ($mikrotikEnabled)
            <div class="col-md-6">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="disconnectActive" name="disconnect_active" value="1">
                <label class="form-check-label small text-warning" for="disconnectActive">
                  Putuskan sesi WiFi aktif user sekarang (agar limit speed baru langsung berlaku)
                </label>
              </div>
            </div>
          @endif
        @endif
      </div>
    </div>

    <div class="card-footer border-secondary-subtle d-flex justify-content-end gap-2">
      <a href="{{ route('admin.mikrotik-rules.index') }}" class="btn btn-sm btn-outline-secondary">Batal</a>
      <button type="submit" class="btn btn-sm btn-danger fw-semibold px-4">
        <i class="bi bi-save me-1"></i>Simpan Rule
      </button>
    </div>
  </form>
@endsection

@push('scripts')
  <script>
    (function () {
      const speedSwitch = document.getElementById("unlimitedSpeedSwitch");
      const speedInput = document.getElementById("rateLimitInput");
      const devSwitch = document.getElementById("unlimitedDevicesSwitch");
      const devInput = document.getElementById("maxDevicesInput");

      function syncInputs() {
        if (speedSwitch && speedInput) {
          speedInput.disabled = speedSwitch.checked;
        }
        if (devSwitch && devInput) {
          devInput.disabled = devSwitch.checked;
        }
      }

      speedSwitch?.addEventListener("change", syncInputs);
      devSwitch?.addEventListener("change", syncInputs);

      document.querySelectorAll(".speed-preset-btn").forEach((btn) => {
        btn.addEventListener("click", () => {
          if (speedSwitch) speedSwitch.checked = false;
          if (speedInput) {
            speedInput.disabled = false;
            speedInput.value = btn.dataset.rate || "5M/5M";
          }
        });
      });

      document.querySelectorAll(".device-preset-btn").forEach((btn) => {
        btn.addEventListener("click", () => {
          if (devSwitch) devSwitch.checked = false;
          if (devInput) {
            devInput.disabled = false;
            devInput.value = btn.dataset.devices || "1";
          }
        });
      });

      syncInputs();
    })();
  </script>
@endpush
