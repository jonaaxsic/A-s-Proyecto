<?php
class Publicacion
{
  private $db;

  public function __construct(PDO $db)
  {
    $this->db = $db;
  }

  public function crear(array $data)
  {
    // Insertar publicación con los campos correctos según tu base de datos
    $sql = "INSERT INTO publicaciones (
              contenido, 
              tipo, 
              imagen, 
              fecha_evento, 
              horario, 
              usuario_id, 
              fecha_publicacion
            ) VALUES (
              :contenido, 
              :tipo, 
              :imagen, 
              :fecha_evento, 
              :horario, 
              :usuario_id, 
              NOW()
            )";

    $stmt = $this->db->prepare($sql);

    // Si el contenido es un array, convertirlo a JSON
    $contenido = $data['contenido'] ?? '';
    if (is_array($contenido)) {
      $contenido = json_encode($contenido, JSON_UNESCAPED_UNICODE);
    }

    return $stmt->execute([
      ':contenido' => $contenido,
      ':tipo' => $data['tipo'] ?? 'texto',
      ':imagen' => $data['imagen'] ?? null,
      ':fecha_evento' => $data['fecha_evento'] ?: null,
      ':horario' => $data['horario'] ?? null,
      ':usuario_id' => $data['usuario_id']
    ]);
  }

  public function listarRecientes($limit = 20)
  {
    $sql = "SELECT 
              p.*, 
              u.username, 
              u.avatar, 
              u.nombre_completo 
            FROM publicaciones p 
            LEFT JOIN usuarios u ON p.usuario_id = u.id 
            ORDER BY p.fecha_publicacion DESC 
            LIMIT :lim";

    $stmt = $this->db->prepare($sql);
    $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function obtenerPorId($id)
  {
    $sql = "SELECT 
              p.*, 
              u.username, 
              u.avatar, 
              u.nombre_completo 
            FROM publicaciones p 
            LEFT JOIN usuarios u ON p.usuario_id = u.id 
            WHERE p.id = :id 
            LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([':id' => $id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  public function eliminar($id, $usuario_id)
  {
    // Verificar que la publicación pertenezca al usuario
    $sql = "DELETE FROM publicaciones WHERE id = :id AND usuario_id = :usuario_id";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
      ':id' => $id,
      ':usuario_id' => $usuario_id
    ]);
  }

  public function actualizarImagen($id, $imagen_path)
  {
    $sql = "UPDATE publicaciones SET imagen = :imagen WHERE id = :id";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([
      ':imagen' => $imagen_path,
      ':id' => $id
    ]);
  }
}
