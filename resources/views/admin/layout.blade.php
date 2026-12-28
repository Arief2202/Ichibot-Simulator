<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Admin Panel') · Ichibot Simulator</title>
  <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
  <link href="{{ asset('simulator/css/simulator.css') }}" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-expand-lg border-bottom border-secondary-subtle sticky-top" style="background: rgba(15, 23, 42, 0.96); backdrop-filter: blur(8px);">
    <div class="container">
      <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route(auth()->user()->defaultHomeRoute()) }}">
        <i class="bi bi-cpu-fill text-danger"></i>
        <span>Ichibot Panel</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="adminNav">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          @if (auth()->user()->canManageTracks())
            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.tracks.*') ? 'active fw-semibold text-light' : '' }}" href="{{ route('admin.tracks.index') }}">
                <i class="bi bi-map me-1"></i>Lintasan
              </a>
            </li>
          @endif
          @if (auth()->user()->canManageUsers())
            <li class="nav-item">
              <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active fw-semibold text-light' : '' }}" href="{{ route('admin.users.index') }}">
                <i class="bi bi-people me-1"></i>Users
              </a>
            </li>
          @endif
          @if (auth()->user()->canManageBattles())
            <li class="nav-item">
              <a class="nav-link" href="{{ route('panitia.battles.index') }}">
                <i class="bi bi-trophy me-1 text-warning"></i>Battle Panitia
              </a>
            </li>
          @endif
          <li class="nav-item">
            <a class="nav-link" href="{{ route('simulator.maps') }}">
              <i class="bi bi-play-circle me-1"></i>Lihat Maps
            </a>
          </li>
        </ul>

        <div class="d-flex align-items-center gap-2">
          <a href="{{ route('profile.edit') }}" class="small text-secondary text-decoration-none d-none d-md-inline" title="Edit Profil">
            <i class="bi bi-person-badge me-1"></i>{{ auth()->user()->name }}
            <span class="badge {{ auth()->user()->roleBadgeClass() }} ms-1 text-uppercase">{{ auth()->user()->roleLabel() }}</span>
          </a>
          <form method="POST" action="{{ route('logout') }}" class="m-0">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary">
              <i class="bi bi-box-arrow-right me-1"></i>Keluar
            </button>
          </form>
        </div>
      </div>
    </div>
  </nav>

  <main class="container py-4">
    @if (session('success'))
      <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
        <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif

    @if (session('error'))
      <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
        <i class="bi bi-exclamation-circle me-1"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif

    @yield('content')
  </main>

  <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
  <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('vendor/datatables/dataTables.min.js') }}"></script>
  <script src="{{ asset('vendor/datatables/dataTables.bootstrap5.min.js') }}"></script>
  <script src="{{ asset('vendor/datatables/dt-id.js') }}"></script>
  @stack('scripts')
</body>
</html>
