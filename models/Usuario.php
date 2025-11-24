<?php
class Usuario
{
  private $db;

  public function __construct(PDO $db)
  {
    $this->db = $db;
  }

  public function obtenerPerfilCompleto(int $id)
  {
    // La tabla usa nombre_completo y activo (tinyint). Mapear a nombre/apellido y verificado.
    // Agregar la columna `banner` si existe en la tabla; si no existe, la consulta seguirá funcionando en MySQL (la columna no encontrada causará error),
    // por eso recomendamos añadir la columna al esquema (ver instrucciones más abajo).
    $sql = "SELECT id, username, email, nombre_completo, bio, avatar, telefono, fecha_nacimiento, fecha_registro, ultimo_acceso, activo, banner FROM usuarios WHERE id = :id LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return [];

    // Separar nombre_completo en nombre y apellido (aprox simple)
    $parts = preg_split('/\s+/', trim((string)($row['nombre_completo'] ?? '')), 2);
    $row['nombre'] = $parts[0] ?? '';
    $row['apellido'] = $parts[1] ?? '';
    $row['verificado'] = !empty($row['activo']);

    return $row;
  }

  public function obtenerTalleresInscritos(int $user_id)
  {
    // Intentar leer desde tabla inscripciones y talleres
    $sql = "SELECT t.*, i.fecha_inscripcion, i.estado FROM inscripciones i JOIN talleres t ON i.taller_id = t.id WHERE i.usuario_id = :uid ORDER BY i.fecha_inscripcion DESC";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':uid' => $user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function actualizarPerfil(int $id, array $datos)
  {
    // Actualizar nombre_completo en la tabla existente y otros campos presentes
    $sql = "UPDATE usuarios SET nombre_completo = :nombre_completo, bio = :bio, telefono = :telefono, fecha_nacimiento = :fecha_nacimiento WHERE id = :id";
    $stmt = $this->db->prepare($sql);
    $nombreCompleto = trim(($datos['nombre'] ?? '') . ' ' . ($datos['apellido'] ?? ''));
    return $stmt->execute([
      ':nombre_completo' => $nombreCompleto,
      ':bio' => $datos['bio'] ?? null,
      ':telefono' => $datos['telefono'] ?? null,
      ':fecha_nacimiento' => $datos['fecha_nacimiento'] ?: null,
      ':id' => $id
    ]);
  }

  public function actualizarAvatar(int $id, string $filename)
  {
    $sql = "UPDATE usuarios SET avatar = :avatar WHERE id = :id";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([':avatar' => $filename, ':id' => $id]);
  }

  public function actualizarBanner(int $id, string $filename)
  {
    $sql = "UPDATE usuarios SET banner = :banner WHERE id = :id";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([':banner' => $filename, ':id' => $id]);
  }

  public function crearUsuario(array $data)
  {
    // Insertar usando la columna nombre_completo que existe en la tabla
    $sql = "INSERT INTO usuarios (username, email, password_hash, nombre_completo, fecha_registro) VALUES (:username, :email, :password_hash, :nombre_completo, NOW())";
    $stmt = $this->db->prepare($sql);
    $nombreCompleto = trim(($data['nombre'] ?? '') . ' ' . ($data['apellido'] ?? ''));
    return $stmt->execute([
      ':username' => $data['username'],
      ':email' => $data['email'],
      ':password_hash' => $data['password_hash'],
      ':nombre_completo' => $nombreCompleto
    ]);
  }

  public function findByUsernameOrEmail(string $identifier)
  {
    // Use two separate named parameters to avoid PDO parameter binding issues
    $sql = "SELECT * FROM usuarios WHERE username = :username OR email = :email LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([':username' => $identifier, ':email' => $identifier]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
  }
}
