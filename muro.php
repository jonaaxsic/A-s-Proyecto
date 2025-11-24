<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/models/Publicacion.php';

$database = new Database();
$db = $database->getConnection();
$pubModel = new Publicacion($db);

$logueado = isset($_SESSION['usuario_id']);
$user_id = $logueado ? (int)$_SESSION['usuario_id'] : null;

$error = '';
$success = '';

// Procesar nueva publicación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $logueado) {
  $token = $_POST['csrf_token'] ?? '';
  if (!verify_csrf_token($token)) {
    $error = 'Token inválido';
  } else {
    $titulo = trim(filter_input(INPUT_POST, 'titulo', FILTER_SANITIZE_STRING));
    $descripcion = trim(filter_input(INPUT_POST, 'descripcion', FILTER_SANITIZE_STRING));
    $lugar = trim(filter_input(INPUT_POST, 'lugar', FILTER_SANITIZE_STRING));
    $fecha_evento = trim($_POST['fecha_evento'] ?? '');
    $entidades = trim(filter_input(INPUT_POST, 'entidades', FILTER_SANITIZE_STRING));

    $archivo_path = null;
    if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === 0) {
      $allowed = ['pdf', 'png', 'jpg', 'jpeg'];
      $ext = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));
      if (in_array($ext, $allowed) && $_FILES['archivo']['size'] < 5 * 1024 * 1024) {
        $dest = 'uploads/publicaciones/';
        if (!is_dir($dest)) mkdir($dest, 0755, true);
        $fname = 'pub_' . $user_id . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['archivo']['tmp_name'], $dest . $fname)) {
          $archivo_path = $dest . $fname;
        }
      }
    }

    if (!$titulo || !$descripcion) {
      $error = 'Título y descripción son obligatorios';
    } else {
      $created = $pubModel->crear([
        'titulo' => $titulo,
        'descripcion' => $descripcion,
        'archivo' => $archivo_path,
        'lugar' => $lugar,
        'fecha_evento' => $fecha_evento,
        'entidades' => $entidades,
        'usuario_id' => $user_id
      ]);
      if ($created) $success = 'Publicación creada';
      else $error = 'Error al crear publicación';
    }
  }
}

$publicaciones = [];
try {
  $publicaciones = $pubModel->listarRecientes(30);
} catch (PDOException $e) {
  // Si falla la consulta (por columnas faltantes), evitar romper la página
  error_log('Error al listar publicaciones: ' . $e->getMessage());
  $publicaciones = [];
}

?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mi Muro - STGO JOVEN</title>
  <link rel="stylesheet" href="Css/variables.css">
  <link rel="stylesheet" href="Css/muro.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="Css/Custom.css?v=3">
  <link rel="stylesheet" href="Css/index.css">
</head>

<body>
  <?php include __DIR__ . '/includes/header.php'; ?>

  <div class="container my-4">
    <div class="row">
      <!-- Left column: profile summary -->
      <div class="col-lg-3 d-none d-lg-block">
        <div class="card mb-3 text-center">
          <div class="card-body">
            <?php
            $sessionAvatar = $_SESSION['avatar'] ?? null;
            $sessionAvatarPath = 'img/default-avatar.png';
            if ($sessionAvatar) {
              if (strpos($sessionAvatar, 'http') === 0) $sessionAvatarPath = $sessionAvatar;
              else if (strpos($sessionAvatar, 'uploads/') === 0) $sessionAvatarPath = $sessionAvatar;
              else $sessionAvatarPath = 'uploads/avatars/' . $sessionAvatar;
              if (!file_exists(__DIR__ . '/' . $sessionAvatarPath)) $sessionAvatarPath = 'img/default-avatar.png';
            }
            ?>
            <img src="<?php echo esc($sessionAvatarPath); ?>" class="rounded-circle mb-2" style="width:80px;height:80px;object-fit:cover;" alt="avatar">
            <h6 class="mb-0"><?php echo esc($_SESSION['nombre_completo'] ?? 'Usuario'); ?></h6>
            <small class="text-muted">@<?php echo esc($_SESSION['username'] ?? 'user'); ?></small>
            <div class="mt-3">
              <a href="Perfil.php" class="btn btn-primary btn-sm">Ver mi Perfil</a>
            </div>
          </div>
        </div>

        <div class="list-group mb-3">
          <a href="#" class="list-group-item list-group-item-action">Mis Talleres</a>
          <a href="#" class="list-group-item list-group-item-action">Guardados</a>
          <a href="#" class="list-group-item list-group-item-action">Grupos</a>
        </div>
      </div>

      <!-- Center: feed -->
      <div class="col-lg-6">
        <?php if ($error): ?>
          <div class="alert alert-danger"><?php echo esc($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
          <div class="alert alert-success"><?php echo esc($success); ?></div>
        <?php endif; ?>

        <div class="card mb-3">
          <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
              <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
              <textarea class="form-control mb-2" name="descripcion" rows="3" placeholder="¿Qué estás pensando?"></textarea>
              <div class="d-flex justify-content-end">
                <button class="btn btn-primary">Publicar</button>
              </div>
            </form>
          </div>
        </div>

        <?php foreach ($publicaciones as $p): ?>
          <div class="card mb-3">
            <div class="card-body">
              <div class="d-flex align-items-center mb-2">
                <?php $pa = $p['avatar'] ?? null;
                $paPath = $pa ? 'uploads/avatars/' . $pa : 'img/default-avatar.png'; ?>
                <img src="<?php echo esc($paPath); ?>" alt="" style="width:48px;height:48px;border-radius:50%;object-fit:cover;margin-right:10px;">
                <div>
                  <strong><?php echo esc($p['username'] ?? 'Anónimo'); ?></strong>
                  <div class="text-muted small"><?php echo esc($p['fecha_creacion'] ?? ''); ?></div>
                </div>
              </div>
              <h5><?php echo esc($p['titulo']); ?></h5>
              <p><?php echo nl2br(esc($p['descripcion'])); ?></p>
              <?php if (!empty($p['archivo'])): ?>
                <a href="<?php echo esc($p['archivo']); ?>" target="_blank">Ver archivo adjunto</a>
              <?php endif; ?>
              <div class="small text-muted">Lugar: <?php echo esc($p['lugar']); ?> | Fecha: <?php echo esc($p['fecha_evento']); ?> | Entidades: <?php echo esc($p['entidades']); ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Right sidebar -->
      <div class="col-lg-3 d-none d-lg-block">
        <div class="card mb-3">
          <div class="card-body">
            <h6>Talleres para ti</h6>
            <ul class="list-unstyled">
              <li class="py-2">
                <div class="small">Introducción al Marketing Digital</div>
                <a href="#" class="small">Inscribirse</a>
              </li>
              <li class="py-2">
                <div class="small">Finanzas Personales para Jóvenes</div>
                <a href="#" class="small">Inscribirse</a>
              </li>
            </ul>
          </div>
        </div>

        <div class="card">
          <div class="card-body">
            <h6>Personas que quizás conozcas</h6>
            <div class="text-muted small">Las sugerencias aparecerán cuando existan más usuarios registrados.</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>