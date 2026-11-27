<?php
session_start();

function mostrarResultadoMascota(string $mensaje, bool $exitoso = false, int $codigoEstado = 400): never
{
    http_response_code($codigoEstado);
    $titulo = $exitoso ? 'Registro completado' : 'No pudimos registrar la mascota';
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?> - Help Pets</title>
        <link rel="stylesheet" href="../estilos/registro_mascota.css">
    </head>
    <body class="bg-pattern">
        <div class="web-page-container">
            <header class="top-bar">
                <div class="options-title"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></div>
            </header>
            <main class="main-content">
                <section class="form-card-container">
                    <h2 class="form-heading"><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></h2>
                    <a class="btn-submit" href="<?= $exitoso ? 'panel_cliente.php' : '../visual_html/registro_mascota.html' ?>">
                        <?= $exitoso ? 'Volver al panel' : 'Volver al formulario' ?>
                    </a>
                </section>
            </main>
        </div>
    </body>
    </html>
    <?php
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../visual_html/registro_mascota.html');
    exit;
}

if (
    empty($_SESSION['id_usuario'])
    || !isset($_SESSION['rol'])
    || strcasecmp((string) $_SESSION['rol'], 'Cliente') !== 0
) {
    header('Location: ../visual_html/index.html');
    exit;
}

$nombre = $_POST['nombre'] ?? '';
$raza = $_POST['raza'] ?? '';
$especie = $_POST['especie'] ?? '';
$sexo = $_POST['sexo'] ?? '';
$peso = $_POST['peso'] ?? '';
$descripcion = $_POST['descripcion'] ?? '';
$datosExtra = $_POST['datos_extra'] ?? '';

if (
    !is_string($nombre)
    || !is_string($raza)
    || !is_string($especie)
    || !is_string($sexo)
    || !is_string($peso)
    || !is_string($descripcion)
    || !is_string($datosExtra)
) {
    mostrarResultadoMascota('Revisa los datos enviados e inténtalo de nuevo.');
}

$nombre = trim($nombre);
$razaId = filter_var($raza, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$especie = strtolower(trim($especie));
$sexo = trim($sexo);
$peso = filter_var($peso, FILTER_VALIDATE_FLOAT);
$descripcion = trim($descripcion);
$datosExtra = trim($datosExtra);

if (
    $nombre === ''
    || mb_strlen($nombre, 'UTF-8') > 45
    || $razaId === false
    || !in_array($especie, ['canino', 'felino'], true)
    || !in_array($sexo, ['Macho', 'Hembra'], true)
    || $peso === false
    || $peso <= 0
    || $peso > 999.99
    || $descripcion === ''
    || mb_strlen($descripcion, 'UTF-8') > 45
) {
    mostrarResultadoMascota('Completa los campos correctamente. El nombre y la descripción admiten hasta 45 caracteres.');
}

try {
    require_once __DIR__ . '/conexion_bd.php';

    $consultaCliente = $conexion->prepare(
        'SELECT idCliente FROM cliente WHERE usuario_id_usuario = ? LIMIT 1'
    );
    $idUsuario = (int) $_SESSION['id_usuario'];
    $consultaCliente->bind_param('i', $idUsuario);
    $consultaCliente->execute();
    $cliente = $consultaCliente->get_result()->fetch_assoc();
    $consultaCliente->close();

    if (!$cliente) {
        mostrarResultadoMascota('Tu cuenta no tiene un perfil de cliente asociado.', false, 403);
    }

    $consultaRaza = $conexion->prepare(
        'SELECT r.idraza
         FROM raza r
         JOIN especie e ON e.idespecie = r.especie_idespecie
         WHERE r.idraza = ? AND LOWER(e.nombre_especie) = ?
         LIMIT 1'
    );
    $consultaRaza->bind_param('is', $razaId, $especie);
    $consultaRaza->execute();
    $razaValida = $consultaRaza->get_result()->fetch_assoc();
    $consultaRaza->close();

    if (!$razaValida) {
        mostrarResultadoMascota('La raza seleccionada no corresponde a la especie indicada.');
    }

    $clienteId = (int) $cliente['idCliente'];
    $datosExtra = $datosExtra === '' ? null : $datosExtra;
    $insertarMascota = $conexion->prepare(
        'INSERT INTO mascota (nombre, sexo, observaciones, peso, datos_extra, raza_idraza, Cliente_idCliente)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $insertarMascota->bind_param(
        'sssdsii',
        $nombre,
        $sexo,
        $descripcion,
        $peso,
        $datosExtra,
        $razaId,
        $clienteId
    );
    $insertarMascota->execute();
    $insertarMascota->close();

    header('Location: ../visual_html/registro_mascota_exitoso.html');
    exit;
} catch (mysqli_sql_exception $error) {
    error_log('Error al registrar una mascota: ' . $error->getMessage());
    mostrarResultadoMascota('No se pudo guardar la mascota. Inténtalo más tarde.', false, 500);
}