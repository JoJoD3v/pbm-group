<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
  <!-- Logo e titolo -->
  <a class="sidebar-brand d-flex align-items-center justify-content-center" href="{{ route('dashboard') }}">
    <img src="{{ asset('img/logo/logo.jpg') }}" alt="T.E.P. srl Logo" class="sidebar-brand-logo">
    <div class="sidebar-brand-text mx-2">T.E.P. srl</div>
  </a>

  <!-- Divider -->
  <hr class="sidebar-divider my-0">

  <!-- Dashboard -->
  <li class="nav-item">
    <a class="nav-link" href="{{ route('dashboard') }}">
      <i class="bi bi-speedometer2"></i>
      <span>Lavori Assegnati</span>
    </a>
  </li>

  <!-- Lavori Assegnati -->
  <li class="nav-item">
    <a class="nav-link" href="{{ route('worker.jobs') }}">
      <i class="bi bi-clipboard-check"></i>
      <span>Lavori Disponibili</span>
    </a>
  </li>

  <!-- Fondo Cassa -->
  <li class="nav-item">
    <a class="nav-link" href="{{ route('worker.cashflow') }}">
      <i class="bi bi-cash-coin"></i>
      <span>Fondo Cassa</span>
    </a>
  </li>

  <!-- Carte Prepagate Assegnate -->
  <li class="nav-item">
    <a class="nav-link" href="{{ route('worker.cards') }}">
      <i class="bi bi-credit-card"></i>
      <span>Le Mie Carte</span>
    </a>
  </li>

  <!-- Divider -->
  <hr class="sidebar-divider d-none d-md-block">

  <li class="nav-item mt-3 sidebar-logout">
    <form method="POST" action="{{ route('logout') }}" class="px-3">
      @csrf
      <button type="submit" class="btn btn-danger btn-block d-flex align-items-center justify-content-center">
        <i class="bi bi-box-arrow-right mr-2"></i>
        Logout
      </button>
    </form>
  </li>

  <!-- Pulsante per comprimere la sidebar -->
  <div class="text-center d-none d-md-inline">
    <button class="rounded-circle border-0" id="sidebarToggle"></button>
  </div>
</ul>
