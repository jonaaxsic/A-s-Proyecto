<?php
require_once 'includes/init.php';
// Config/Conexión already loaded by init
// No usar el modelo independiente. Usaremos consultas PDO seguras directamente.

$database = new Database();
$db = $database->getConnection();

$logueado = isset($_SESSION['usuario_id']);
$usuario_id = $logueado ? $_SESSION['usuario_id'] : null;

// Enlace por defecto externo
$default_registro_link = 'https://docs.google.com/forms/d/e/1FAIpQLSc12jEuDCK5Q3_KhfxybzNZxJnF633zDs3TUbR66X-WvwyAzQ/viewform';

$talleres = [];
$detalle = null;

if ($db) {
  try {
    // Mostrar todos los talleres (informativos). El estado se maneja externamente si es necesario.
    $sql = "SELECT id, titulo, descripcion, imagen, cupos_disponibles, fecha_inicio, registro_link, registro_url FROM talleres";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $talleres = $stmt->fetchAll(PDO::FETCH_ASSOC);
  } catch (PDOException $e) {
    error_log('Error al obtener talleres en taller.php: ' . $e->getMessage());
    $talleres = [];
  }
}

// Si se recibe un id, mostrar detalle; validar id como entero
if (isset($_GET['id'])) {
  $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
  if ($id !== false && $id !== null) {
    foreach ($talleres as $t) {
      if ((int)$t['id'] === $id) {
        $detalle = $t;
        break;
      }
    }
  }
}

// Fallback temporal: si no hay talleres en la base, mostrar ejemplos para que
// la página no quede vacía. Puedes eliminar este bloque cuando la DB tenga datos.
if (empty($talleres)) {
  $talleres = [
    [
      'id' => 0,
      'titulo' => 'Taller ejemplo: Participación juvenil',
      'descripcion' => 'Ejemplo de taller para mostrar tarjetas mientras no hay datos en la base.',
      'imagen' => 'img/imagenPrincipal .png',
      'cupos_disponibles' => 15,
      'fecha_inicio' => null,
      'registro_link' => $default_registro_link,
      'registro_url' => ''
    ],
    [
      'id' => 1,
      'titulo' => 'Taller ejemplo: Arte y cultura',
      'descripcion' => 'Actividad cultural y artística para juventudes.',
      'imagen' => 'img/About.png',
      'cupos_disponibles' => 12,
      'fecha_inicio' => null,
      'registro_link' => $default_registro_link,
      'registro_url' => ''
    ],
    [
      'id' => 2,
      'titulo' => 'Taller ejemplo: Tecnología',
      'descripcion' => 'Introducción a herramientas digitales y programación básica.',
      'imagen' => 'img/propuestasDevalor.png',
      'cupos_disponibles' => 20,
      'fecha_inicio' => null,
      'registro_link' => $default_registro_link,
      'registro_url' => ''
    ],
    [
      'id' => 3,
      'titulo' => 'Taller ejemplo: Autocuidado',
      'descripcion' => 'Espacio para aprender prácticas de autocuidado físico y emocional.',
      'imagen' => 'img/tallerPaes.png',
      'cupos_disponibles' => 10,
      'fecha_inicio' => null,
      'registro_link' => $default_registro_link,
      'registro_url' => ''
    ]
  ];
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Talleres - STGO Joven</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="./Css/Custom.css?v=3">
  <link rel="stylesheet" href="./Css/variables.css">
  <link rel="stylesheet" href="./Css/talleres.css">
</head>

<body>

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
          <li class="nav-item"><a class="nav-link" href="Index.php#inicio">Inicio</a></li>
          <li class="nav-item"><a class="nav-link" href="Index.php#sobre">Sobre Nosotros</a></li>
          <li class="nav-item"><a class="nav-link" href="taller.php">Talleres</a></li>
          <li class="nav-item"><a class="nav-link" href="Index.php#noticias">Noticias</a></li>
          <li class="nav-item"><a class="nav-link" href="Index.php#contacto">Contacto</a></li>
        </ul>

        <?php if ($logueado): ?>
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

  <main class="container mt-5 pt-5">
    <?php if ($detalle): ?>
      <div class="row">
        <div class="col-md-6">
          <img src="<?php echo esc($detalle['imagen']); ?>" alt="<?php echo esc($detalle['titulo']); ?>" class="img-fluid rounded">
        </div>
        <div class="col-md-6">
          <h1><?php echo esc($detalle['titulo']); ?></h1>
          <p><?php echo nl2br(esc($detalle['descripcion'])); ?></p>

          <p><i class="fas fa-users"></i> <?php echo htmlspecialchars($detalle['cupos_disponibles']); ?> cupos disponibles</p>
          <?php if ($detalle['fecha_inicio']): ?>
            <p><i class="fas fa-calendar"></i> Inicio: <?php echo date('d/m/Y', strtotime($detalle['fecha_inicio'])); ?></p>
          <?php endif; ?>

          <?php
          $registro_link = isset($detalle['registro_link']) && !empty($detalle['registro_link'])
            ? $detalle['registro_link']
            : (isset($detalle['registro_url']) && !empty($detalle['registro_url'])
              ? $detalle['registro_url']
              : $default_registro_link);
          ?>

          <?php if ($logueado): ?>
            <a href="<?php echo esc($registro_link); ?>" target="_blank" rel="noopener" class="btn btn-primary">
              <i class="fas fa-check-circle"></i> Inscribirme en el taller
            </a>
          <?php else: ?>
            <a href="auth/register.php" class="btn btn-outline-primary">
              <i class="fas fa-user-plus"></i> Regístrate para inscribirte
            </a>
          <?php endif; ?>

          <a href="taller.php" class="btn btn-link mt-3">Volver al listado</a>
        </div>
      </div>

    <?php else: ?>
      <h1 class="mb-4">Nuestros talleres</h1>
      <?php if (isset($talleres) && count($talleres) > 0): ?>
        <div class="row g-4">
          <?php foreach ($talleres as $taller): ?>
            <div class="col-12">
              <div class="card shadow-sm h-100">
                <div class="row g-0 align-items-center">
                  <div class="col-12 col-md-4">
                    <img src="<?php echo esc($taller['imagen']); ?>" alt="<?php echo esc($taller['titulo']); ?>" class="img-fluid rounded-start" style="width:100%; height:180px; object-fit:cover;">
                  </div>
                  <div class="col-12 col-md-8">
                    <div class="card-body d-flex flex-column justify-content-between">
                      <div>
                        <h5 class="card-title"><?php echo esc($taller['titulo']); ?></h5>
                        <?php if ($taller['fecha_inicio']): ?>
                          <p class="text-muted small">Inicio: <?php echo date('d/m/Y', strtotime($taller['fecha_inicio'])); ?></p>
                        <?php endif; ?>
                        <p class="card-text"><?php echo esc(substr($taller['descripcion'], 0, 200)); ?><?php echo (strlen($taller['descripcion']) > 200) ? '...' : ''; ?></p>
                      </div>
                      <div class="d-flex justify-content-between align-items-center mt-3">
                        <small class="text-muted"><i class="fas fa-users"></i> <?php echo $taller['cupos_disponibles']; ?> cupos disponibles</small>
                        <?php
                        $registro_link = isset($taller['registro_link']) && !empty($taller['registro_link'])
                          ? $taller['registro_link']
                          : (isset($taller['registro_url']) && !empty($taller['registro_url']) ? $taller['registro_url'] : $default_registro_link);
                        ?>
                        <?php if ($logueado): ?>
                          <a href="<?php echo esc($registro_link); ?>" target="_blank" rel="noopener" class="btn btn-primary">Inscribirme</a>
                        <?php else: ?>
                          <a href="auth/login.php" class="btn btn-outline-primary">Iniciar sesión para acceder</a>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p>No hay talleres disponibles.</p>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
</body>

</html>