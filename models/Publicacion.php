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
    // Build INSERT dynamically based on existing columns in the publicaciones table
    $existingCols = [];
    $colStmt = $this->db->query("SHOW COLUMNS FROM publicaciones");
    if ($colStmt) {
      $cols = $colStmt->fetchAll(PDO::FETCH_ASSOC);
      foreach ($cols as $c) {
        $existingCols[] = $c['Field'];
      }
    }

    // map of possible data keys to column names
    $mapping = [
      'titulo' => 'titulo',
      'descripcion' => 'descripcion',
      'archivo' => 'archivo',
      'lugar' => 'lugar',
      'fecha_evento' => 'fecha_evento',
      'horario' => 'horario',
      'entidades' => 'entidades',
      'usuario_id' => 'usuario_id'
    ];

    $insertCols = [];
    $placeholders = [];
    $params = [];
    foreach ($mapping as $key => $colName) {
      if (in_array($colName, $existingCols) && array_key_exists($key, $data)) {
        $insertCols[] = "`" . $colName . "`";
        $ph = ':' . $key;
        $placeholders[] = $ph;
        // normalize some values
        $value = $data[$key];
        if ($key === 'fecha_evento') $value = $value ?: null;
        if ($key === 'archivo') $value = $value ?: null;
        if ($key === 'horario') $value = $value ?: null;
        $params[$ph] = $value;
      }
    }

    // always add fecha_creacion as NOW() if column exists
    $sql = '';
    if (empty($insertCols)) {
      throw new Exception('No updatable columns found in publicaciones table');
    }

    $sql = "INSERT INTO publicaciones (" . implode(',', $insertCols) . ", fecha_creacion) VALUES (" . implode(',', $placeholders) . ", NOW())";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute($params);
  }

  public function listarRecientes($limit = 20)
  {
    // Ordenar por id (más reciente primero) ya que algunas instalaciones no tienen columna fecha_creacion
    $sql = "SELECT p.*, u.username, u.avatar FROM publicaciones p LEFT JOIN usuarios u ON p.usuario_id = u.id ORDER BY p.id DESC LIMIT :lim";
    $stmt = $this->db->prepare($sql);
    $stmt->bindValue(':lim', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}
