<?php
require_once 'includes/init.php';
// DB connection
$database = new Database();
$db = $database->getConnection();
require_once 'models/Usuario.php';

// Verificar si está logueado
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

// Inicializar búsqueda y lista de amigos
$search = trim($_GET['q'] ?? '');
$friends = [];

// Calcular edad si hay fecha de nacimiento
$edad = null;
if (!empty($perfil['fecha_nacimiento'])) {
    $dob = strtotime($perfil['fecha_nacimiento']);
    if ($dob !== false) {
        $edad = (int) date('Y') - (int) date('Y', $dob);
    }
}

// Manejar búsqueda de amigos (simple, servidor)
if ($search !== '') {
    try {
        $stmt = $db->prepare("SELECT id, username, email, avatar, nombre_completo FROM usuarios WHERE (username LIKE :q OR email LIKE :q) AND id != :me LIMIT 50");
        $like = '%' . $search . '%';
        $stmt->bindParam(':q', $like, PDO::PARAM_STR);
        $stmt->bindParam(':me', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $friends = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // dejar friends vacío y registrar en error si se desea
        $friends = [];
    }
}

// Procesar actualización de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Verify CSRF token
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error = 'Token CSRF inválido. Vuelve a intentarlo.';
    } else {
        // Subida de banner
        if ($_POST['action'] === 'upload_banner') {
            if (isset($_FILES['banner_upload']) && $_FILES['banner_upload']['error'] === 0) {
                $file = $_FILES['banner_upload'];
                $allowed = ['png', 'jpg', 'jpeg'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) {
                    $error = 'Formato de imagen de banner no permitido.';
                } elseif ($file['size'] > 6 * 1024 * 1024) {
                    $error = 'El archivo de banner es demasiado grande (máx 6MB).';
                } else {
                    $destDir = __DIR__ . '/uploads/banners/';
                    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
                    $filename = 'banner_' . $user_id . '_' . time() . '.' . $ext;
                    $target = $destDir . $filename;
                    if (move_uploaded_file($file['tmp_name'], $target)) {
                        // Guardar solo el nombre en DB
                        if ($usuario_model->actualizarBanner($user_id, $filename)) {
                            $_SESSION['banner'] = $filename;
                            // refrescar perfil
                            $perfil = $usuario_model->obtenerPerfilCompleto($user_id);
                            $success = 'Banner actualizado correctamente.';
                            header('Location: Perfil.php');
                            exit();
                        } else {
                            $error = 'No se pudo actualizar el banner en la base de datos.';
                        }
                    } else {
                        $error = 'Error al mover el archivo de banner.';
                    }
                }
            } else {
                $error = 'No se seleccionó ninguna imagen de banner.';
            }
        }
        // Subida de avatar
        if ($_POST['action'] === 'upload_avatar') {
            if (isset($_FILES['avatar_upload']) && $_FILES['avatar_upload']['error'] === 0) {
                $file = $_FILES['avatar_upload'];
                $allowed = ['png', 'jpg', 'jpeg', 'gif'];
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) {
                    $error = 'Formato de imagen no permitido.';
                } elseif ($file['size'] > 5 * 1024 * 1024) {
                    $error = 'El archivo es demasiado grande (máx 5MB).';
                } else {
                    $destDir = __DIR__ . '/uploads/avatars/';
                    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
                    $filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
                    $target = $destDir . $filename;
                    if (move_uploaded_file($file['tmp_name'], $target)) {
                        // Guardar solo el nombre en DB
                        if ($usuario_model->actualizarAvatar($user_id, $filename)) {
                            $_SESSION['avatar'] = $filename;
                            // refrescar perfil
                            $perfil = $usuario_model->obtenerPerfilCompleto($user_id);
                            $success = 'Avatar actualizado correctamente.';
                            // evitar resubmission
                            header('Location: Perfil.php');
                            exit();
                        } else {
                            $error = 'No se pudo actualizar el avatar en la base de datos.';
                        }
                    } else {
                        $error = 'Error al mover el archivo subido.';
                    }
                }
            } else {
                $error = 'No se seleccionó ninguna imagen.';
            }
        } elseif ($_POST['action'] === 'actualizar_perfil') {
            // Validate and sanitize inputs
            $nombre = trim(filter_input(INPUT_POST, 'nombre', FILTER_SANITIZE_STRING)) ?: '';
            $apellido = trim(filter_input(INPUT_POST, 'apellido', FILTER_SANITIZE_STRING)) ?: '';
            $bio = trim(filter_input(INPUT_POST, 'bio', FILTER_SANITIZE_STRING)) ?: '';
            $telefono = trim(filter_input(INPUT_POST, 'telefono', FILTER_SANITIZE_STRING)) ?: '';
            $genero = trim(filter_input(INPUT_POST, 'genero', FILTER_SANITIZE_STRING)) ?: '';
            $fecha_nacimiento = trim($_POST['fecha_nacimiento'] ?? '');

            $datos = [
                'nombre' => $nombre,
                'apellido' => $apellido,
                'bio' => $bio,
                'telefono' => $telefono,
                'genero' => $genero,
                'fecha_nacimiento' => $fecha_nacimiento ?: null,
            ];

            // Intentar actualizar el perfil
            if ($usuario_model->actualizarPerfil($user_id, $datos)) {
                $success = 'Perfil actualizado correctamente.';
                // refrescar datos
                $perfil = $usuario_model->obtenerPerfilCompleto($user_id);
            } else {
                $error = 'No se pudo actualizar el perfil.';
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
    <title>Perfil - STGO Joven</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="Css/Custom.css?v=3">
    <link rel="stylesheet" href="Css/variables.css">
    <link rel="stylesheet" href="Css/perfil.css">
</head>

<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- HERO + TABS -->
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
                            <button type="button" class="btn btn-primary" onclick="document.getElementById('banner_upload').click();"><i class="fas fa-image"></i> Cambiar banner</button>
                        </form>
                    </div>
                </div>
                <div class="profile-info-card">
                    <?php $av = !empty($perfil['avatar']) ? $perfil['avatar'] : null;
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
                            <button id="avatarCamBtn" class="btn btn-light" style="position:absolute;right:6px;bottom:6px;border-radius:50%;width:40px;height:40px;padding:6px;box-shadow:0 6px 16px rgba(0,0,0,0.12);" title="Cambiar foto" onclick="document.getElementById('avatar_upload').click(); return false;">
                                <i class="fas fa-camera" style="color:#0b6ef6"></i>
                            </button>
                        </div>
                    </div>
                    <form id="avatarUploadForm" method="POST" enctype="multipart/form-data" style="display:none;">
                        <input type="hidden" name="action" value="upload_avatar">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="file" name="avatar_upload" id="avatar_upload" accept="image/*" onchange="document.getElementById('avatarUploadForm').submit()">
                    </form>
                    <div class="profile-meta ms-4">
                        <div class="profile-name">
                            <h2 class="mb-0" style="font-weight:700; font-size:26px"><?php echo esc($perfil['nombre'] . ' ' . $perfil['apellido']); ?></h2>
                            <?php if ($perfil['verificado']): ?>
                                <span class="verified-badge"><i class="fas fa-check-circle"></i></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted mb-2">@<?php echo esc($perfil['username']); ?></div>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <button class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#editModal"><i class="fas fa-edit"></i> Editar Perfil</button>
                        </div>
                        <div class="info-grid">
                            <div class="item">
                                <div class="label">Email</div>
                                <div class="value"><?php echo esc($perfil['email']); ?></div>
                            </div>
                            <div class="item">
                                <div class="label">Talleres</div>
                                <div class="value"><?php echo (int) count($talleres_inscritos); ?></div>
                            </div>
                            <?php if ($edad): ?>
                                <div class="item">
                                    <div class="label">Años</div>
                                    <div class="value"><?php echo (int) $edad; ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-transparent" style="background:transparent;margin-top:8px;padding:0 30px 10px 30px;">
                    <ul class="nav nav-tabs">
                        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-grupos">Mis Grupos</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-amigos">Mis Amigos</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-talleres">Mis Talleres</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-publicaciones">Mis Publicaciones</a></li>
                        <li class="nav-item ms-auto"><a class="nav-link" data-bs-toggle="tab" href="#tab-config">Configuraciones</a></li>
                    </ul>
                    <div class="tab-content mt-3">
                        <div class="tab-pane fade show active" id="tab-grupos">
                            <div class="text-muted">Aquí aparecerán tus grupos.</div>
                        </div>
                        <div class="tab-pane fade" id="tab-amigos">
                            <form class="mb-3" method="GET">
                                <div class="input-group">
                                    <input name="q" class="form-control" placeholder="Buscar amigos por usuario o correo" value="<?php echo esc($search); ?>">
                                    <button class="btn btn-outline-primary">Buscar</button>
                                </div>
                            </form>
                            <?php if ($search === ''): ?>
                                <div class="text-muted">Usa el buscador para encontrar amigos por usuario o correo.</div>
                            <?php else: ?>
                                <?php if (empty($friends)): ?>
                                    <div class="text-muted">No se encontraron usuarios que coincidan.</div>
                                <?php else: ?>
                                    <div class="list-group">
                                        <?php foreach ($friends as $f): ?>
                                            <?php $fav = $f['avatar'] ?? null;
                                            $favp = $fav ? 'uploads/avatars/' . $fav : 'img/default-avatar.png';
                                            if (!file_exists(__DIR__ . '/' . $favp)) $favp = 'img/default-avatar.png'; ?>
                                            <a class="list-group-item list-group-item-action d-flex align-items-center" href="Perfil.php?user=<?php echo (int)$f['id']; ?>">
                                                <img src="<?php echo esc($favp); ?>" style="width:44px;height:44px;object-fit:cover;border-radius:50%;margin-right:10px;" alt="">
                                                <div>
                                                    <div class="fw-semibold"><?php echo esc($f['nombre_completo'] ?: $f['username']); ?></div>
                                                    <div class="text-muted small">@<?php echo esc($f['username']); ?> • <?php echo esc($f['email']); ?></div>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <div class="tab-pane fade" id="tab-talleres">
                            <div class="text-muted"><?php if (empty($talleres_inscritos)) echo 'Aún no estás inscrito en ningún taller.'; ?></div>
                        </div>
                        <div class="tab-pane fade" id="tab-publicaciones">
                            <div class="text-muted">Aún no hay publicaciones en tu perfil.</div>
                        </div>
                        <div class="tab-pane fade" id="tab-config">
                            <h5><i class="fas fa-cog" style="margin-right:8px;color:#64748b"></i>Configuraciones Básicas</h5>
                            <div class="mt-3">
                                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                    <div>
                                        <strong>Notificaciones por Email</strong>
                                        <div class="text-muted small">Recibe actualizaciones y noticias directamente en tu correo.</div>
                                    </div>
                                    <div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="notiEmail">
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                    <div>
                                        <strong>Perfil Público</strong>
                                        <div class="text-muted small">Permite que otros usuarios vean tu perfil y publicaciones.</div>
                                    </div>
                                    <div>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="perfilPublico" checked>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center py-2">
                                    <div>
                                        <strong>Seguridad de la Cuenta</strong>
                                        <div class="text-muted small">Modifica tu contraseña para mantener tu cuenta segura.</div>
                                    </div>
                                    <div>
                                        <a href="auth/change_password.php" class="btn btn-outline-secondary">Cambiar Contraseña</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FIN HERO + TABS -->

            <!-- Talleres inscritos -->


            <!-- Publicaciones, Grupos, Comunidades, Eventos (placeholders) -->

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
                                    <input type="text" class="form-control" name="nombre"
                                        value="<?php echo esc($perfil['nombre']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Apellido</label>
                                    <input type="text" class="form-control" name="apellido"
                                        value="<?php echo esc($perfil['apellido']); ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Biografía</label>
                                <textarea class="form-control" name="bio" rows="3"
                                    placeholder="Cuéntanos sobre ti..."><?php echo esc($perfil['bio'] ?? ''); ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" name="telefono"
                                        value="<?php echo esc($perfil['telefono'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Género</label>
                                    <select class="form-select" name="genero">
                                        <option value="prefiero_no_decir" <?php echo $perfil['genero'] === 'prefiero_no_decir' ? 'selected' : ''; ?>>Prefiero no decir</option>
                                        <option value="masculino" <?php echo $perfil['genero'] === 'masculino' ? 'selected' : ''; ?>>Masculino</option>
                                        <option value="femenino" <?php echo $perfil['genero'] === 'femenino' ? 'selected' : ''; ?>>Femenino</option>
                                        <option value="otro" <?php echo $perfil['genero'] === 'otro' ? 'selected' : ''; ?>>Otro</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Fecha de Nacimiento</label>
                                <input type="date" class="form-control" name="fecha_nacimiento"
                                    value="<?php echo $perfil['fecha_nacimiento']; ?>">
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