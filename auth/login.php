<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../models/Usuario.php';

$database = new Database();
$db = $database->getConnection();
$usuarioModel = new Usuario($db);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $csrf = $_POST['csrf_token'] ?? '';
  if (!verify_csrf_token($csrf)) {
    $error = 'Token inválido';
  } else {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    $user = $usuarioModel->findByUsernameOrEmail($identifier);
    if ($user && password_verify($password, $user['password_hash'])) {
      $_SESSION['usuario_id'] = $user['id'];
      $_SESSION['username'] = $user['username'];
      // Populate additional session fields so views can display profile info (avatar, nombre completo)
      $_SESSION['nombre_completo'] = $user['nombre_completo'] ?? ($user['nombre'] ?? '');
      // Store avatar filename (may be null) so pages like muro.php can show it
      if (!empty($user['avatar'])) {
        $_SESSION['avatar'] = $user['avatar'];
      } else {
        // ensure avatar key is not left undefined
        unset($_SESSION['avatar']);
      }
      header('Location: ../perfil.php');
      exit();
    } else {
      $error = 'Usuario o contraseña incorrectos';
    }
  }
}
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ingresar - STGO Joven</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../Css/Custom.css?v=3">
</head>

<body class="d-flex align-items-center vh-100">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-6">
        <div class="card mt-5">
          <div class="card-body">
            <h3>Ingresar</h3>
            <?php if ($error): ?>
              <div class="alert alert-danger"><?php echo esc($error); ?></div>
            <?php endif; ?>
            <form method="POST">
              <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
              <div class="mb-3">
                <label class="form-label">Usuario o Email</label>
                <input class="form-control" name="identifier" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Contraseña</label>
                <input type="password" class="form-control" name="password" required>
              </div>
              <button class="btn btn-primary">Ingresar</button>
            </form>
            <hr>
            <a href="register.php">Crear cuenta</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>

</html>