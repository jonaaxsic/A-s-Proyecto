<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/models/Publicacion.php';

$database = new Database();
$db = $database->getConnection();
$pubModel = new Publicacion($db);

$logueado = isset($_SESSION['usuario_id']);
$user_id = $logueado ? (int)$_SESSION['usuario_id'] : null;

if (!$logueado) {
  header('Location: auth/login.php');
  exit();
}

$error = '';
$success = '';

// Procesar eliminación de publicación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'eliminar') {
  $token = $_POST['csrf_token'] ?? '';
  if (!verify_csrf_token($token)) {
    $error = 'Token inválido';
  } else {
    $pub_id = (int)($_POST['publicacion_id'] ?? 0);
    if ($pub_id > 0) {
      // Verificar que la publicación pertenezca al usuario actual
      $pub = $pubModel->obtenerPorId($pub_id);
      if ($pub && (int)$pub['usuario_id'] === $user_id) {
        // Eliminar la publicación
        try {
          $sql = "DELETE FROM publicaciones WHERE id = :id";
          $stmt = $db->prepare($sql);
          if ($stmt->execute([':id' => $pub_id])) {
            // Eliminar imagen si existe
            if (!empty($pub['imagen']) && file_exists(__DIR__ . '/' . $pub['imagen'])) {
              unlink(__DIR__ . '/' . $pub['imagen']);
            }
            $success = 'Publicación eliminada exitosamente';
            header('Location: muro.php?deleted=1');
            exit();
          } else {
            $error = 'Error al eliminar la publicación';
          }
        } catch (PDOException $e) {
          $error = 'Error de base de datos';
          error_log('Error al eliminar publicación: ' . $e->getMessage());
        }
      } else {
        $error = 'No tienes permiso para eliminar esta publicación';
      }
    }
  }
}

// Procesar nueva publicación de taller/curso
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $logueado && !isset($_POST['action'])) {
  $token = $_POST['csrf_token'] ?? '';
  if (!verify_csrf_token($token)) {
    $error = 'Token inválido';
  } else {
    $titulo = trim(filter_input(INPUT_POST, 'titulo', FILTER_SANITIZE_STRING));
    $lugar = trim(filter_input(INPUT_POST, 'lugar', FILTER_SANITIZE_STRING));
    $direccion = trim(filter_input(INPUT_POST, 'direccion', FILTER_SANITIZE_STRING));
    $horario = trim(filter_input(INPUT_POST, 'horario', FILTER_SANITIZE_STRING));
    $detalles = trim(filter_input(INPUT_POST, 'detalles', FILTER_SANITIZE_STRING));
    $fecha_evento = trim($_POST['fecha_evento'] ?? '');

    $contenido_data = [
      'titulo' => $titulo,
      'lugar' => $lugar,
      'direccion' => $direccion,
      'horario' => $horario,
      'detalles' => $detalles
    ];

    $imagen_path = null;
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) {
      $allowed = ['png', 'jpg', 'jpeg'];
      $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
      if (in_array($ext, $allowed) && $_FILES['imagen']['size'] < 5 * 1024 * 1024) {
        $dest = __DIR__ . '/uploads/publicaciones/';
        if (!is_dir($dest)) mkdir($dest, 0755, true);
        $fname = 'pub_' . $user_id . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['imagen']['tmp_name'], $dest . $fname)) {
          $imagen_path = 'uploads/publicaciones/' . $fname;
        }
      }
    }

    if (!$titulo || !$lugar || !$direccion || !$horario || !$detalles) {
      $error = 'Todos los campos son obligatorios';
    } else {
      try {
        $created = $pubModel->crear([
          'contenido' => $contenido_data,
          'tipo' => 'texto',
          'imagen' => $imagen_path,
          'fecha_evento' => $fecha_evento ?: null,
          'horario' => $horario,
          'usuario_id' => $user_id
        ]);
        if ($created) {
          $success = '¡Taller/Curso publicado exitosamente!';
          header('Location: muro.php?success=1');
          exit();
        } else {
          $error = 'Error al crear publicación';
        }
      } catch (PDOException $e) {
        $error = 'Error de base de datos: ' . $e->getMessage();
        error_log('Error al crear publicación: ' . $e->getMessage());
      }
    }
  }
}

if (isset($_GET['success'])) {
  $success = '¡Taller/Curso publicado exitosamente!';
}

if (isset($_GET['deleted'])) {
  $success = 'Publicación eliminada exitosamente';
}

$publicaciones = [];
try {
  $publicaciones = $pubModel->listarRecientes(30);
} catch (PDOException $e) {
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="Css/variables.css">
  <link rel="stylesheet" href="Css/Custom.css?v=3">
  <link rel="stylesheet" href="Css/muro.css?v=6">
</head>

<body>
  <?php include __DIR__ . '/includes/header.php'; ?>

  <div class="container my-4">
    <div class="row">
      <!-- Columna izquierda: resumen de perfil -->
      <div class="col-lg-3 d-none d-lg-block">
        <div class="card profile-sidebar">
          <div class="card-body text-center">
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
            <img src="<?php echo esc($sessionAvatarPath); ?>" class="profile-img mb-3" alt="avatar">
            <h6 class="mb-1"><?php echo esc($_SESSION['nombre_completo'] ?? 'Usuario'); ?></h6>
            <small class="text-muted d-block mb-3">@<?php echo esc($_SESSION['username'] ?? 'user'); ?></small>
            <a href="Perfil.php" class="btn btn-primary btn-sm w-100">Ver mi Perfil</a>
          </div>
        </div>

        <div class="card mt-3">
          <div class="list-group list-group-flush">
            <a href="talleres.php" class="list-group-item list-group-item-action">
              <i class="fas fa-chalkboard-teacher me-2"></i> Mis Talleres
            </a>
            <a href="#" class="list-group-item list-group-item-action">
              <i class="fas fa-bookmark me-2"></i> Guardados
            </a>
            <a href="#" class="list-group-item list-group-item-action">
              <i class="fas fa-users me-2"></i> Grupos
            </a>
          </div>
        </div>
      </div>

      <!-- Columna central: feed -->
      <div class="col-lg-6">
        <?php if ($error): ?>
          <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo esc($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?php echo esc($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>

        <!-- Formulario para publicar taller/curso -->
        <div class="card post-card mb-3">
          <div class="card-body">
            <div class="d-flex mb-3">
              <img src="<?php echo esc($sessionAvatarPath); ?>" class="post-avatar me-3" alt="avatar">
              <button class="form-control text-start post-trigger" data-bs-toggle="modal" data-bs-target="#publicarModal">
                Publica un taller o curso...
              </button>
            </div>
            <div class="post-actions">
              <button class="btn-action" data-bs-toggle="modal" data-bs-target="#publicarModal">
                <i class="fas fa-image text-success"></i> Foto
              </button>
              <button class="btn-action" data-bs-toggle="modal" data-bs-target="#publicarModal">
                <i class="fas fa-calendar text-danger"></i> Evento
              </button>
              <button class="btn-action" data-bs-toggle="modal" data-bs-target="#publicarModal">
                <i class="fas fa-map-marker-alt text-primary"></i> Lugar
              </button>
            </div>
          </div>
        </div>

        <!-- Lista de publicaciones con diseño compacto -->
        <?php if (empty($publicaciones)): ?>
          <div class="card post-card">
            <div class="card-body text-center text-muted py-5">
              <i class="fas fa-inbox fa-3x mb-3"></i>
              <p class="mb-0">No hay publicaciones aún. ¡Sé el primero en compartir un taller!</p>
            </div>
          </div>
        <?php else: ?>
          <?php foreach ($publicaciones as $p): ?>
            <div class="card post-card mb-3">
              <div class="card-body">
                <div class="d-flex align-items-start mb-3">
                  <?php
                  $pa = $p['avatar'] ?? null;
                  $paPath = 'img/default-avatar.png';
                  if ($pa) {
                    if (strpos($pa, 'http') === 0) $paPath = $pa;
                    else if (strpos($pa, 'uploads/') === 0) $paPath = $pa;
                    else $paPath = 'uploads/avatars/' . $pa;
                    if (!file_exists(__DIR__ . '/' . $paPath)) $paPath = 'img/default-avatar.png';
                  }
                  ?>
                  <img src="<?php echo esc($paPath); ?>" class="post-avatar me-3" alt="avatar">
                  <div class="flex-grow-1">
                    <h6 class="mb-0"><?php echo esc($p['nombre_completo'] ?? $p['username'] ?? 'Anónimo'); ?></h6>
                    <small class="text-muted">
                      <?php
                      $fecha = strtotime($p['fecha_publicacion'] ?? '');
                      echo $fecha ? date('d/m/Y H:i', $fecha) : 'Hace un momento';
                      ?>
                    </small>
                  </div>
                  <div class="dropdown">
                    <button class="btn btn-sm" data-bs-toggle="dropdown" aria-expanded="false">
                      <i class="fas fa-ellipsis-h"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                      <li><a class="dropdown-item" href="#"><i class="fas fa-bookmark"></i>Guardar</a></li>
                      <?php if ((int)$p['usuario_id'] === $user_id): ?>
                        <li>
                          <hr class="dropdown-divider">
                        </li>
                        <li>
                          <form method="POST" style="display: inline;" onsubmit="return confirm('¿Estás seguro de que quieres eliminar esta publicación?');">
                            <input type="hidden" name="action" value="eliminar">
                            <input type="hidden" name="publicacion_id" value="<?php echo $p['id']; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <button type="submit" class="dropdown-item text-danger" style="background: none; border: none; width: 100%; text-align: left; cursor: pointer;">
                              <i class="fas fa-trash-alt"></i>Eliminar publicación
                            </button>
                          </form>
                        </li>
                      <?php endif; ?>
                    </ul>
                  </div>
                </div>

                <div class="post-content">
                  <?php
                  $contenido = json_decode($p['contenido'], true);
                  if ($contenido && is_array($contenido)): ?>

                    <div class="post-content-with-image">
                      <div class="post-text-content">
                        <h5 class="post-title">
                          <?php echo esc($contenido['titulo'] ?? ''); ?>
                          <?php if (!empty($p['fecha_evento'])): ?>
                            <span class="date-badge">
                              <i class="far fa-calendar me-1"></i><?php echo date('d/m/Y', strtotime($p['fecha_evento'])); ?>
                            </span>
                          <?php endif; ?>
                        </h5>

                        <div class="post-details-compact">
                          <div class="detail-line">
                            <i class="fas fa-map-marker-alt"></i>
                            <strong>Lugar:</strong>
                            <span><?php echo esc($contenido['lugar'] ?? ''); ?></span>
                          </div>

                          <div class="detail-line">
                            <i class="fas fa-home"></i>
                            <strong>Dirección:</strong>
                            <span><?php echo esc($contenido['direccion'] ?? ''); ?></span>
                          </div>

                          <div class="detail-line">
                            <i class="fas fa-clock"></i>
                            <strong>Horario:</strong>
                            <span><?php echo esc($contenido['horario'] ?? ''); ?></span>
                          </div>

                          <?php if (!empty($contenido['detalles'])): ?>
                            <div class="detail-description">
                              <strong><i class="fas fa-info-circle me-1"></i>Detalles:</strong>
                              <?php echo nl2br(esc($contenido['detalles'])); ?>
                            </div>
                          <?php endif; ?>
                        </div>
                      </div>

                      <?php if (!empty($p['imagen'])): ?>
                        <div class="post-image-compact">
                          <img src="<?php echo esc($p['imagen']); ?>" alt="Imagen del taller">
                        </div>
                      <?php endif; ?>
                    </div>

                  <?php else: ?>
                    <?php echo nl2br(esc($p['contenido'])); ?>
                  <?php endif; ?>
                </div>

                <div class="post-stats">
                  <span><i class="far fa-thumbs-up me-1"></i> Me gusta</span>
                  <span><i class="far fa-comment me-1"></i> Comentar</span>
                  <span><i class="far fa-share-square me-1"></i> Compartir</span>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Columna derecha: sugerencias -->
      <div class="col-lg-3 d-none d-lg-block">
        <div class="card">
          <div class="card-header bg-white border-0">
            <h6 class="mb-0">Talleres destacados</h6>
          </div>
          <div class="card-body">
            <div class="suggestion-item">
              <div class="d-flex align-items-center">
                <div class="suggestion-icon bg-primary">
                  <i class="fas fa-laptop-code"></i>
                </div>
                <div class="ms-3 flex-grow-1">
                  <div class="suggestion-title">Programación Web</div>
                  <small class="text-muted">12 participantes</small>
                </div>
              </div>
            </div>
            <div class="suggestion-item">
              <div class="d-flex align-items-center">
                <div class="suggestion-icon bg-success">
                  <i class="fas fa-paint-brush"></i>
                </div>
                <div class="ms-3 flex-grow-1">
                  <div class="suggestion-title">Arte Digital</div>
                  <small class="text-muted">8 participantes</small>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal para publicar -->
  <div class="modal fade" id="publicarModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Publicar Taller o Curso</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label">Título del Taller/Curso *</label>
              <input type="text" class="form-control" name="titulo" placeholder="Ej: Taller de Inglés" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Lugar *</label>
              <input type="text" class="form-control" name="lugar" placeholder="Ej: Colegio de Santiago" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Dirección *</label>
              <input type="text" class="form-control" name="direccion" placeholder="Ej: Calle 123" required>
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Fecha del Evento</label>
                <input type="date" class="form-control" name="fecha_evento">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Horario *</label>
                <input type="text" class="form-control" name="horario" placeholder="Ej: 14:00 hrs" required>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label">Detalles *</label>
              <textarea class="form-control" name="detalles" rows="3" placeholder="Describe el taller: para quién es, qué se aprenderá, requisitos, etc." required></textarea>
            </div>

            <div class="mb-3">
              <label class="form-label">Imagen (opcional)</label>
              <input type="file" class="form-control" name="imagen" accept="image/*">
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">
              <i class="fas fa-paper-plane me-2"></i>Publicar
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>