@php
  $navBrandTitle = $brandTitle ?? 'MS Robotics';
  $navBrandIcon = $brandIcon ?? 'bi-cpu-fill';
  $navUser = auth()->user();
  $roleDotClass = match ($navUser?->role) {
    'superadmin' => 'ms-role-dot-superadmin',
    'panitia' => 'ms-role-dot-panitia',
    'admin' => 'ms-role-dot-admin',
    default => 'ms-role-dot-anggota',
  };
@endphp

<div class="ms-navbar-wrap">
  <div class="container">
    <nav class="navbar navbar-expand-lg ms-navbar" aria-label="Navigasi utama">
      <a class="navbar-brand d-flex align-items-center gap-2 m-0" href="{{ route('simulator.maps') }}">
        <i class="bi {{ $navBrandIcon }} text-danger fs-4"></i>
        <span>{{ $navBrandTitle }}</span>
      </a>

      <button class="navbar-toggler ms-navbar-toggler d-lg-none" type="button"
        data-bs-toggle="collapse" data-bs-target="#msMainNavbar"
        aria-controls="msMainNavbar" aria-expanded="false" aria-label="Buka menu">
        <i class="bi bi-list fs-4"></i>
      </button>

      <div class="collapse navbar-collapse" id="msMainNavbar">
        {{-- Mobile: Nama & Role berada di paling atas dropdown menu --}}
        @auth
          <div class="d-lg-none pb-2 mb-2 border-bottom border-secondary-subtle">
            <div class="fw-semibold text-light small text-truncate">{{ $navUser->name }}</div>
            <div class="ms-nav-user-role mt-1">
              <span class="ms-role-dot {{ $roleDotClass }}"></span>
              <span>{{ $navUser->roleLabel() }}</span>
            </div>
          </div>
        @endauth

        <ul class="navbar-nav ms-lg-auto align-items-lg-center">
          <li class="nav-item">
            <a class="ms-nav-link {{ request()->routeIs('simulator.maps') ? 'active' : '' }}"
              href="{{ route('simulator.maps') }}">Home</a>
          </li>

          @auth
            @if ($navUser->canManageBattles())
              <li class="nav-item">
                <a class="ms-nav-link {{ request()->routeIs('panitia.battles.*') ? 'active' : '' }}"
                  href="{{ route('panitia.battles.index') }}">Battle</a>
              </li>
            @endif

            @if ($navUser->canManageTracks())
              <li class="nav-item">
                <a class="ms-nav-link {{ request()->routeIs('admin.tracks.*') ? 'active' : '' }}"
                  href="{{ route('admin.tracks.index') }}">Tracks</a>
              </li>
            @endif

            @if ($navUser->canManageUsers())
              <li class="nav-item">
                <a class="ms-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}"
                  href="{{ route('admin.users.index') }}">Users</a>
              </li>
            @endif

            @if ($navUser->canManageMikrotik())
              <li class="nav-item">
                <a class="ms-nav-link {{ request()->routeIs('admin.mikrotik-rules.*') ? 'active' : '' }}"
                  href="{{ route('admin.mikrotik-rules.index') }}">Mikrotik</a>
              </li>
            @endif

            <li class="nav-item">
              <a class="ms-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}"
                href="{{ route('profile.edit') }}">Profile</a>
            </li>

            <li class="nav-item">
              <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button type="submit" class="ms-nav-link ms-nav-logout">Logout</button>
              </form>
            </li>
          @else
            <li class="nav-item">
              <a class="ms-nav-link" href="{{ route('login') }}">Login</a>
            </li>
          @endauth
        </ul>

        {{-- Desktop: Nama (atas) & Role (bawah, secondary) di pojok kanan --}}
        @auth
          <a href="{{ route('profile.edit') }}" class="d-none d-lg-flex flex-column align-items-end text-decoration-none ms-nav-user-desktop" title="Edit Profil">
            <span class="ms-nav-user-name text-truncate">{{ $navUser->name }}</span>
            <span class="ms-nav-user-role">
              <span class="ms-role-dot {{ $roleDotClass }}"></span>
              <span>{{ $navUser->roleLabel() }}</span>
            </span>
          </a>
        @endauth
      </div>
    </nav>
  </div>
</div>
