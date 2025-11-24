<?php
require_once 'includes/init.php';
$database = new Database();
$db = $database->getConnection();
require_once 'models/Usuario.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: auth/login.php');
    exit();
}

$user_id = (int) $_SESSION['usuario_id'];
$usuario_model = new Usuario($db);
$perfil = $usuario_model->obtenerPerfilCompleto($user_id);
$talleres_inscritos = $usuario_model->obtenerTalleresInscritos($user_id);

$success = '';
$error = '';

$search = trim($_GET['q'] ?? '');
$friends = [];

$edad = null;
if (!empty($perfil['fecha_nacimiento'])) {
    $dob = strtotime($perfil['fecha_nacimiento']);
    if ($dob !== false) {
        $edad = (int) date('Y') - (int) date('Y', $dob);
    }
}

if ($search !== '') {
    try {
        $stmt = $db->prepare("SELECT id, username, email, avatar, nombre_completo FROM usuarios WHERE (username LIKE :q OR email LIKE :q) AND id != :me LIMIT 50");
        $like = '%' . $search . '%';
        $stmt->bindParam(':q', $like, PDO::PARAM_STR);
        $stmt->bindParam(':me', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $friends = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $friends = [];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error = 'Token CSRF inválido';
    } else {
        if ($_POST['action'] === 'upload_banner') {
            if (isset($_FILES['banner_upload']) && $_FILES['banner_upload']['error'] === 0) {
                $file = $_FILES['banner_upload'];
                $allowed = ['png', 'jpg', 'jpeg'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) {
                    $error = 'Formato no permitido';
                } elseif ($file['size'] > 6 * 1024 * 1024) {
                    $error = 'Archivo muy grande (máx 6MB)';
                } else {
                    $destDir = __DIR__ . '/uploads/banners/';
                    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
                    $filename = 'banner_' . $user_id . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $destDir . $filename)) {
                        if ($usuario_model->actualizarBanner($user_id, $filename)) {
                            $_SESSION['banner'] = $filename;
                            header('Location: Perfil.php');
                            exit();
                        }
                    }
                }
            }
        }
        if ($_POST['action'] === 'upload_avatar') {
            if (isset($_FILES['avatar_upload']) && $_FILES['avatar_upload']['error'] === 0) {
                $file = $_FILES['avatar_upload'];
                $allowed = ['png', 'jpg', 'jpeg', 'gif'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) {
                    $error = 'Formato no permitido';
                } elseif ($file['size'] > 5 * 1024 * 1024) {
                    $error = 'Archivo muy grande (máx 5MB)';
                } else {
                    $destDir = __DIR__ . '/uploads/avatars/';
                    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
                    $filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $destDir . $filename)) {
                        if ($usuario_model->actualizarAvatar($user_id, $filename)) {
                            $_SESSION['avatar'] = $filename;
                            header('Location: Perfil.php');
                            exit();
                        }
                    }
                }
            }
        } elseif ($_POST['action'] === 'actualizar_perfil') {
            $nombre = trim(filter_input(INPUT_POST, 'nombre', FILTER_SANITIZE_STRING)) ?: '';
            $apellido = trim(filter_input(INPUT_POST, 'apellido', FILTER_SANITIZE_STRING)) ?: '';
            $bio = trim(filter_input(INPUT_POST, 'bio', FILTER_SANITIZE_STRING)) ?: '';
            $telefono = trim(filter_input(INPUT_POST, 'telefono', FILTER_SANITIZE_STRING)) ?: '';
            $fecha_nacimiento = trim($_POST['fecha_nacimiento'] ?? '');

            $datos = [
                'nombre' => $nombre,
                'apellido' => $apellido,
                'bio' => $bio,
                'telefono' => $telefono,
                'fecha_nacimiento' => $fecha_nacimiento ?: null,
            ];

            if ($usuario_model->actualizarPerfil($user_id, $datos)) {
                $success = 'Perfil actualizado correctamente';
                $perfil = $usuario_model->obtenerPerfilCompleto($user_id);
            } else {
                $error = 'No se pudo actualizar el perfil';
            }
        }
    }
}

?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mi Perfil - STGO Joven</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="Css/Custom.css?v=3">
    <link rel="stylesheet" href="Css/variables.css">
    <link rel="stylesheet" href="Css/perfil.css?v=5">
</head>

<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show mt-3">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show mt-3">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="profile-wrapper">
            <div class="profile-card">
                <?php
                $banner = !empty($perfil['banner']) ? $perfil['banner'] : null;
                $bannerPath = '';
                if ($banner) {
                    $bp = 'uploads/banners/' . $banner;
                    if (strpos($banner, 'http') === 0) {
                        $bannerPath = $banner;
                    } elseif (strpos($banner, 'uploads/') === 0) {
                        $bannerPath = $banner;
                    } else {
                        $bannerPath = $bp;
                    }
                    if (!file_exists(__DIR__ . '/' . $bannerPath)) $bannerPath = '';
                }
                ?>
                <div class="profile-banner" <?php if ($bannerPath): ?>style="background-image:url('<?php echo esc($bannerPath); ?>');" <?php endif; ?>>
                    <div class="banner-upload-btn">
                        <form id="bannerUploadForm" method="POST" enctype="multipart/form-data" style="display:inline-block;">
                            <input type="hidden" name="action" value="upload_banner">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="file" name="banner_upload" id="banner_upload" accept="image/*" style="display:none;" onchange="document.getElementById('bannerUploadForm').submit()">
                            <button type="button" class="btn" onclick="document.getElementById('banner_upload').click();">
                                <i class="fas fa-camera"></i> Cambiar Banner
                            </button>
                        </form>
                    </div>
                </div>

                <div class="profile-info-card">
                    <?php
                    $av = !empty($perfil['avatar']) ? $perfil['avatar'] : null;
                    $avPath = 'img/default-avatar.png';
                    if ($av) {
                        if (strpos($av, 'http') === 0) $avPath = $av;
                        else if (strpos($av, 'uploads/') === 0) $avPath = $av;
                        else $avPath = 'uploads/avatars/' . $av;
                        if (!file_exists(__DIR__ . '/' . $avPath)) $avPath = 'img/default-avatar.png';
                    }
                    ?>
                    <div class="profile-avatar-wrapper">
                        <div class="profile-avatar-ring"></div>
                        <div class="profile-avatar-inner">
                            <img src="<?php echo esc($avPath); ?>" class="profile-avatar" alt="avatar">
                            <button class="avatar-camera-btn" onclick="document.getElementById('avatar_upload').click(); return false;">
                                <i class="fas fa-camera"></i>
                            </button>
                        </div>
                    </div>

                    <form id="avatarUploadForm" method="POST" enctype="multipart/form-data" style="display:none;">
                        <input type="hidden" name="action" value="upload_avatar">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="file" name="avatar_upload" id="avatar_upload" accept="image/*" onchange="document.getElementById('avatarUploadForm').submit()">
                    </form>

                    <div class="profile-meta">
                        <div class="profile-name">
                            <h2><?php echo esc($perfil['nombre'] . ' ' . $perfil['apellido']); ?></h2>
                            <?php if ($perfil['verificado']): ?>
                                <span class="verified-badge">
                                    <i class="fas fa-check-circle"></i>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted mb-3">@<?php echo esc($perfil['username']); ?></div>

                        <button class="btn btn-primary btn-lg mb-3" data-bs-toggle="modal" data-bs-target="#editModal">
                            <i class="fas fa-edit"></i> Editar Perfil
                        </button>

                        <div class="info-grid">
                            <div class="item">
                                <div class="label">Correo</div>
                                <div class="value"><?php echo esc($perfil['email']); ?></div>
                            </div>
                            <div class="item">
                                <div class="label">Talleres</div>
                                <div class="value"><?php echo count($talleres_inscritos); ?></div>
                            </div>
                            <?php if ($edad): ?>
                                <div class="item">
                                    <div class="label">Edad</div>
                                    <div class="value"><?php echo $edad; ?> años</div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-transparent" style="padding:0 30px 20px;">
                    <ul class="nav nav-tabs">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#tab-talleres">
                                <i class="fas fa-chalkboard-teacher me-2"></i>Mis Talleres
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab-amigos">
                                <i class="fas fa-users me-2"></i>Mis Amigos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab-actividad">
                                <i class="fas fa-clock me-2"></i>Actividad
                            </a>
                        </li>
                        <li class="nav-item ms-auto">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab-config">
                                <i class="fas fa-cog me-2"></i>Configuración
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content mt-4">
                        <div class="tab-pane fade show active" id="tab-talleres">
                            <?php if (empty($talleres_inscritos)): ?>
                                <div class="text-center text-muted py-5">
                                    <i class="fas fa-inbox fa-3x mb-3"></i>
                                    <p>Aún no estás inscrito en ningún taller</p>
                                    <a href="talleres.php" class="btn btn-primary">Explorar Talleres</a>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($talleres_inscritos as $t): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="card">
                                                <div class="card-body">
                                                    <h5><?php echo esc($t['nombre'] ?? 'Taller'); ?></h5>
                                                    <p class="text-muted small mb-0">
                                                        Estado: <?php echo esc($t['estado'] ?? 'inscrito'); ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="tab-pane fade" id="tab-amigos">
                            <form class="mb-3" method="GET">
                                <div class="input-group">
                                    <input name="q" class="form-control" placeholder="Buscar por usuario o correo" value="<?php echo esc($search); ?>">
                                    <button class="btn btn-primary">Buscar</button>
                                </div>
                            </form>
                            <?php if ($search === ''): ?>
                                <div class="text-muted">Usa el buscador para encontrar amigos</div>
                            <?php else: ?>
                                <?php if (empty($friends)): ?>
                                    <div class="text-muted">No se encontraron usuarios</div>
                                <?php else: ?>
                                    <div class="list-group">
                                        <?php foreach ($friends as $f): ?>
                                            <?php
                                            $fav = $f['avatar'] ?? null;
                                            $favp = 'img/default-avatar.png';
                                            if ($fav) {
                                                $favp = 'uploads/avatars/' . $fav;
                                                if (!file_exists(__DIR__ . '/' . $favp)) $favp = 'img/default-avatar.png';
                                            }
                                            ?>
                                            <div class="list-group-item d-flex align-items-center">
                                                <img src="<?php echo esc($favp); ?>" style="width:50px;height:50px;border-radius:50%;margin-right:15px;" alt="">
                                                <div class="flex-grow-1">
                                                    <div class="fw-semibold"><?php echo esc($f['nombre_completo'] ?: $f['username']); ?></div>
                                                    <div class="text-muted small">@<?php echo esc($f['username']); ?></div>
                                                </div>
                                                <button class="btn btn-primary btn-sm">Seguir</button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <div class="tab-pane fade" id="tab-actividad">
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-history fa-3x mb-3"></i>
                                <p>No hay actividad reciente</p>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="tab-config">
                            <h5 class="mb-4"><i class="fas fa-cog me-2"></i>Configuraciones</h5>
                            <div class="list-group">
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Notificaciones por Email</strong>
                                        <div class="text-muted small">Recibe actualizaciones en tu correo</div>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="notiEmail">
                                    </div>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Perfil Público</strong>
                                        <div class="text-muted small">Permite que otros vean tu perfil</div>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="perfilPublico" checked>
                                    </div>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Seguridad de Cuenta</strong>
                                        <div class="text-muted small">Cambia tu contraseña</div>
                                    </div>
                                    <a href="auth/change_password.php" class="btn btn-outline-primary btn-sm">Cambiar</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de edición -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Perfil</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="actualizar_perfil">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre</label>
                                <input type="text" class="form-control" name="nombre" value="<?php echo esc($perfil['nombre']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Apellido</label>
                                <input type="text" class="form-control" name="apellido" value="<?php echo esc($perfil['apellido']); ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Biografía</label>
                            <textarea class="form-control" name="bio" rows="3"><?php echo esc($perfil['bio'] ?? ''); ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Teléfono</label>
                                <input type="tel" class="form-control" name="telefono" value="<?php echo esc($perfil['telefono'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Fecha de Nacimiento</label>
                                <input type="date" class="form-control" name="fecha_nacimiento" value="<?php echo $perfil['fecha_nacimiento']; ?>">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
</body>

</html>