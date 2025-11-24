<?php
// Small header include used across pages. Keeps the same navbar as Index.php
// It expects $logueado to be set or will derive it from session.
$logueado = $logueado ?? isset($_SESSION['usuario_id']);
?>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="./Css/Custom.css?v=3">
<link rel="stylesheet" href="./Css/variables.css">
<nav class="navbar navbar-expand-lg fixed-top">
  <div class="container">
    <a class="navbar-brand" href="Index.php">
      <img src="img/logoPrincipal.png" alt="Logo STGO Joven" class="brand-logo me-2">
      <span class="brand-text-main">STGO JOVEN</span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item"><a class="nav-link" href="Index.php">Inicio</a></li>
        <li class="nav-item"><a class="nav-link" href="Index.php#talleres">Talleres</a></li>
        <li class="nav-item"><a class="nav-link" href="Perfil.php">Mi Perfil</a></li>
        <li class="nav-item"><a class="nav-link" href="muro.php">Mi Muro</a></li>
      </ul>

      <?php if (isset($logueado) && $logueado): ?>
        <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
          <a href="perfil.php" class="btn btn-sm" style="background: var(--primary); color: white;">
            <i class="fas fa-user"></i> Mi Perfil
          </a>
          <a href="auth/logout.php" class="btn btn-sm btn-outline-danger">
            <i class="fas fa-sign-out-alt"></i> Salir
          </a>
        </div>
      <?php else: ?>
        <div class="d-flex gap-2 mt-2 mt-lg-0">
          <a href="auth/login.php" class="btn btn-sm btn-outline-primary">
            <i class="fas fa-sign-in-alt"></i> Ingresar
          </a>
          <a href="auth/register.php" class="btn btn-sm" style="background: var(--primary); color: white;">
            <i class="fas fa-user-plus"></i> Registrarse
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</nav>