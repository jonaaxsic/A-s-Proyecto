<?php
require_once 'includes/init.php';
// No usar el modelo independiente. Usaremos consultas PDO seguras directamente.

// Verificar si está logueado
$logueado = isset($_SESSION['usuario_id']);
$usuario_id = $logueado ? $_SESSION['usuario_id'] : null;

// Obtener talleres
$database = new Database();
$db = $database->getConnection();

$talleres = [];
if ($db) {
    try {
        // Mostrar siempre todos los talleres (informativos)
        $sql = "SELECT id, titulo, descripcion, imagen, cupos_disponibles, fecha_inicio, registro_link, registro_url FROM talleres";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $talleres = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Error al obtener talleres en Index: ' . $e->getMessage());
        $talleres = [];
    }
}

// Enlace por defecto para registro externo (ejemplo proporcionado)
$default_registro_link = 'https://docs.google.com/forms/d/e/1FAIpQLSc12jEuDCK5Q3_KhfxybzNZxJnF633zDs3TUbR66X-WvwyAzQ/viewform';

// Nota: el registro se realiza mediante un enlace externo proporcionado en cada taller
// (campo 'registro_link' o 'registro_url'). Si no existe, se usa el enlace por defecto.

// Si no hay registros en la base, crear un fallback temporal de ejemplo para que
// las tarjetas siempre sean visibles en el front (puedes quitar esto cuando la
// tabla `talleres` tenga datos reales).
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
    // Nota: puedes eliminar este bloque cuando la BD tenga datos reales.
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="STGO Joven - Espacio de participación juvenil con talleres, actividades y noticias para jóvenes de Santiago">
    <title>STGO Joven - Impulsamos la participación juvenil</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./Css/Custom.css?v=3">
    <link rel="stylesheet" href="./Css/variables.css">
    <link rel="stylesheet" href="./Css/index.css">
</head>

<body>

    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#inicio">
                <img src="img/logoPrincipal.png" alt="Logo STGO Joven" class="brand-logo me-2">
                <span class="brand-text-main">STGO JOVEN</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="#inicio">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="#sobre">Sobre Nosotros</a></li>
                    <li class="nav-item"><a class="nav-link" href="#talleres">Talleres</a></li>
                    <li class="nav-item"><a class="nav-link" href="#noticias">Noticias</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contacto">Contacto</a></li>
                </ul>

                <?php if (isset($logueado) && $logueado): ?>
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

    <section class="hero-section" id="inicio">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <h1 class="hero-title">Impulsamos la participación</h1>
                    <p class="hero-subtitle">Un espacio abierto para aprender, crear y conectar.</p>
                    <?php if (isset($logueado) && !$logueado): ?>
                        <a href="auth/register.php" class="btn btn-primary-custom">Únete ahora</a>
                        <a href="#talleres" class="btn btn-secondary-custom">Ver talleres</a>
                    <?php else: ?>
                        <a href="perfil.php" class="btn btn-primary-custom">Mi Perfil</a>
                        <a href="#talleres" class="btn btn-secondary-custom">Ver talleres</a>
                    <?php endif; ?>
                </div>
                <div class="col-lg-6">
                    <div class="carousel-wrapper">
                        <div class="carousel-container">
                            <div class="carousel-slide active">
                                <img src="img/imagenPrincipal .png" alt="STGO Joven">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="about-section" id="sobre">
        <div class="container">
            <div class="row align-items-center gy-4">
                <div class="col-lg-7">
                    <h2 class="section-title">Sobre STGO JOVEN</h2>
                    <p class="about-text">STGO Joven apoya a las juventudes de la comuna, promoviendo participación y formación mediante talleres, orientación y espacios de encuentro.</p>
                </div>
                <div class="col-lg-5">
                    <div class="about-image-frame">
                        <img src="img/About.png" alt="Jóvenes en taller" class="about-image">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="icons-section">
        <div class="container">
            <div class="row text-center g-4">
                <div class="col-6 col-md">
                    <div class="icon-card">
                        <div class="icon-circle"><i class="fas fa-palette"></i></div>
                        <p class="icon-label">Arte Cultura</p>
                    </div>
                </div>
                <div class="col-6 col-md">
                    <div class="icon-card">
                        <div class="icon-circle"><i class="fas fa-heart-pulse"></i></div>
                        <p class="icon-label">Autocuidado</p>
                    </div>
                </div>
                <div class="col-6 col-md">
                    <div class="icon-card">
                        <div class="icon-circle"><i class="fas fa-laptop-code"></i></div>
                        <p class="icon-label">Tecnología</p>
                    </div>
                </div>
                <div class="col-6 col-md">
                    <div class="icon-card">
                        <div class="icon-circle"><i class="fas fa-users-cog"></i></div>
                        <p class="icon-label">Participación</p>
                    </div>
                </div>
                <div class="col-6 col-md">
                    <div class="icon-card">
                        <div class="icon-circle"><i class="fas fa-running"></i></div>
                        <p class="icon-label">Deporte</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="talleres-section" id="talleres">
        <div class="container">
            <h2 class="section-title">Talleres</h2>

            <?php if (isset($mensaje)): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show">
                    <?php echo $mensaje; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <?php if (!empty($talleres)): ?>
                    <?php foreach ($talleres as $taller): ?>
                        <div class="col-md-6 col-lg-3">
                            <div class="taller-card">
                                <div class="taller-image">
                                    <img src="<?php echo htmlspecialchars($taller['imagen']); ?>"
                                        alt="<?php echo htmlspecialchars($taller['titulo']); ?>">
                                </div>
                                <div class="taller-body">
                                    <div>
                                        <h3 class="taller-title"><?php echo esc($taller['titulo']); ?></h3>
                                        <p class="taller-desc"><?php echo esc(substr($taller['descripcion'], 0, 80) . '...'); ?></p>

                                        <div class="mt-2">
                                            <small class="text-muted">
                                                <i class="fas fa-users"></i>
                                                <?php echo $taller['cupos_disponibles']; ?> cupos disponibles
                                            </small>
                                        </div>

                                        <?php if ($taller['fecha_inicio']): ?>
                                            <div class="mt-1">
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar"></i>
                                                    Inicio: <?php echo date('d/m/Y', strtotime($taller['fecha_inicio'])); ?>
                                                </small>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <?php
                                    // Determinar enlace de registro por taller; puede venir del modelo
                                    $registro_link = isset($taller['registro_link']) && !empty($taller['registro_link'])
                                        ? $taller['registro_link']
                                        : (isset($taller['registro_url']) && !empty($taller['registro_url'])
                                            ? $taller['registro_url']
                                            : $default_registro_link);
                                    ?>

                                    <div class="mt-3">
                                        <!-- Siempre mostrar 'Más información' en el index -->
                                        <a href="taller.php?id=<?php echo urlencode($taller['id']); ?>" class="btn btn-mas-info">
                                            <i class="fas fa-info-circle"></i> Más información
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center w-100">No hay talleres disponibles en este momento.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="noticias-section" id="noticias">
        <div class="container">
            <h2 class="section-title">Noticias y Participación</h2>
            <div class="row g-4">
                <div class="col-12 col-md-6 col-lg-3">
                    <article class="news-card">
                        <div class="news-media">
                            <img src="img/18oct.png" alt="18 Oct">
                        </div>
                        <div class="news-body">
                            <h3 class="news-title">Participación juvenil en talleres comunitarios</h3>
                            <p class="news-excerpt">El 18 de octubre tuvimos una jornada de formación y diálogo con jóvenes de distintos barrios.</p>
                            <div class="news-meta">Santiago • 18 Oct</div>
                        </div>
                    </article>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <article class="news-card">
                        <div class="news-media">
                            <img src="img/21oct.png" alt="21 Oct">
                        </div>
                        <div class="news-body">
                            <h3 class="news-title">Nuevas iniciativas culturales</h3>
                            <p class="news-excerpt">El 21 de octubre se presentaron proyectos culturales impulsados por estudiantes locales.</p>
                            <div class="news-meta">Santiago • 21 Oct</div>
                        </div>
                    </article>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <article class="news-card">
                        <div class="news-media">
                            <img src="img/22otc.png" alt="22 Oct">
                        </div>
                        <div class="news-body">
                            <h3 class="news-title">Encuentros de educación popular</h3>
                            <p class="news-excerpt">El 22 de octubre se realizó un encuentro para compartir metodologías y experiencias educativas.</p>
                            <div class="news-meta">Santiago • 22 Oct</div>
                        </div>
                    </article>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <article class="news-card">
                        <div class="news-media">
                            <img src="img/23oct.png" alt="23 Oct">
                        </div>
                        <div class="news-body">
                            <h3 class="news-title">Talleres y participación ciudadana</h3>
                            <p class="news-excerpt">El 23 de octubre se realizaron talleres de formación en liderazgo juvenil.</p>
                            <div class="news-meta">Santiago • 23 Oct</div>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer" id="contacto">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="footer-brand">
                        <div class="footer-icon">
                            <img src="img/logoPrincipal.png" alt="STGO Joven" class="footer-logo-square">
                        </div>
                        <div>
                            <div>Stgo Joven</div>
                            <div>Ilustre Municipalidad de Santiago</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <h4 class="footer-section-title">Contacto</h4>
                    <a href="#" class="footer-link">
                        <i class="fas fa-map-marker-alt me-2"></i>Dirección Municipal
                    </a>
                </div>
                <div class="col-md-4 mb-4">
                    <h4 class="footer-section-title">Síguenos</h4>
                    <div class="social-icons">
                        <a href="#" class="social-icon" aria-label="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="social-icon" aria-label="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="social-icon" aria-label="TikTok">
                            <i class="fab fa-tiktok"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>

</html>