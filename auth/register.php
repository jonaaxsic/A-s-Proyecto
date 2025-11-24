<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../models/Usuario.php';

$database = new Database();
$db = $database->getConnection();
$usuarioModel = new Usuario($db);

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $csrf = $_POST['csrf_token'] ?? '';
  if (!verify_csrf_token($csrf)) {
    $error = 'Token inválido';
  } else {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($password !== $password2) {
      $error = 'Las contraseñas no coinciden';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $error = 'Email inválido';
    } else {
      // check existing
      $exists = $usuarioModel->findByUsernameOrEmail($username) || $usuarioModel->findByUsernameOrEmail($email);
      if ($exists) {
        $error = 'Usuario o email ya existe';
      } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $created = $usuarioModel->crearUsuario([
          'username' => $username,
          'email' => $email,
          'password_hash' => $hash,
          'nombre' => $_POST['nombre'] ?? '',
          'apellido' => $_POST['apellido'] ?? ''
        ]);
        if ($created) {
          $success = 'Cuenta creada. Puedes ingresar.';
        } else {
          $error = 'Error al crear cuenta';
        }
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
  <title>Crear cuenta - STGO Joven</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../Css/Custom.css?v=3">
</head>

<body class="d-flex align-items-center vh-100">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-7">
        <div class="card mt-5">
          <div class="card-body">
            <h3>Crear cuenta</h3>
            <?php if ($error): ?>
              <div class="alert alert-danger"><?php echo esc($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
              <div class="alert alert-success"><?php echo esc($success); ?></div>
            <?php endif; ?>
            <form method="POST">
              <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Nombre</label>
                  <input class="form-control" name="nombre">
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Apellido</label>
                  <input class="form-control" name="apellido">
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label">Usuario</label>
                <input class="form-control" name="username" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Email</label>
                <input class="form-control" name="email" required>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Contraseña</label>
                  <input class="form-control" name="password" type="password" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Repetir contraseña</label>
                  <input class="form-control" name="password2" type="password" required>
                </div>
              </div>
              <button class="btn btn-primary">Crear cuenta</button>
            </form>
            <hr>
            <a href="login.php">¿Tienes cuenta? Ingresar</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>

</html>