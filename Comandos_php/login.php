<?php
session_start();

$mensaje = '';
$codigoEstado = 405;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    $mensaje = 'Envía el formulario de inicio de sesión para continuar.';
} elseif (
    !isset($_POST['documento'], $_POST['password'])
    || !is_string($_POST['documento'])
    || !is_string($_POST['password'])
    || trim($_POST['documento']) === ''
    || $_POST['password'] === ''
) {
    $codigoEstado = 400;
    $mensaje = 'Ingresa tu documento y contraseña para iniciar sesión.';
} else {
    $documento = trim($_POST['documento']);
    $contrasena = $_POST['password'];
    $codigoEstado = 401;
    $mensaje = 'El documento o la contraseña no son correctos.';

    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require_once __DIR__ . '/conexion_bd.php';

        $consulta = $conexion->prepare(
            'SELECT u.id_usuario, u.contrasena, r.nombre_rol,
                    (c.idCliente IS NOT NULL) AS es_cliente
             FROM usuario u
             LEFT JOIN rol r ON r.id_rol = u.rol_id_rol
             LEFT JOIN cliente c ON c.usuario_id_usuario = u.id_usuario
             WHERE TRIM(u.documento) = ?
             LIMIT 1'
        );
        $consulta->bind_param('s', $documento);
        $consulta->execute();
        $usuario = $consulta->get_result()->fetch_assoc();
        $consulta->close();

        if ($usuario) {
            $contrasenaGuardada = (string) $usuario['contrasena'];
            $contrasenaValida = password_verify($contrasena, $contrasenaGuardada);
            $contrasenaSinHash = !$contrasenaValida
                && hash_equals($contrasenaGuardada, $contrasena);

            if ($contrasenaValida || $contrasenaSinHash) {
                if (
                    $contrasenaSinHash
                    || password_needs_rehash($contrasenaGuardada, PASSWORD_DEFAULT)
                ) {
                    $nuevoHash = password_hash($contrasena, PASSWORD_DEFAULT);
                    $actualizarContrasena = $conexion->prepare(
                        'UPDATE usuario SET contrasena = ? WHERE id_usuario = ?'
                    );
                    $idUsuario = (int) $usuario['id_usuario'];
                    $actualizarContrasena->bind_param('si', $nuevoHash, $idUsuario);
                    $actualizarContrasena->execute();
                    $actualizarContrasena->close();
                }

                $nombreRol = trim((string) ($usuario['nombre_rol'] ?? ''));
                $esCliente = (bool) $usuario['es_cliente']
                    || strcasecmp($nombreRol, 'Cliente') === 0;

                if (
                    $esCliente
                    || strcasecmp($nombreRol, 'Administrador') === 0
                ) {
                    session_regenerate_id(true);
                    $_SESSION['id_usuario'] = (int) $usuario['id_usuario'];
                    $_SESSION['rol'] = $esCliente ? 'Cliente' : $nombreRol;

                    if ($esCliente) {
                        header('Location: panel_cliente.php');
                        exit;
                    }

                    header('Location: ../visual_html/panel_administrador.html');
                    exit;
                }

                $codigoEstado = 403;
                $mensaje = 'Tu cuenta no tiene un panel disponible en este momento.';
            }
        }
    } catch (mysqli_sql_exception $error) {
        error_log('Error al iniciar sesión: ' . $error->getMessage());
        $codigoEstado = 500;
        $mensaje = 'No se pudo completar el inicio de sesión. Inténtalo más tarde.';
    }
}

http_response_code($codigoEstado);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Problema al iniciar sesión - Help Pets</title>
    <link rel="stylesheet" href="../estilos/inicio_sesion.css">
</head>
<body>
    <header class="header-banner">
        <div class="header-content">
            <h1>Inicio de Sesión</h1>
        </div>
    </header>
    <main class="main-container">
        <section class="login-card-container">
            <div class="login-card">
                <h2 class="card-title">No pudimos iniciar sesión</h2>
                <p><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></p>
                <div class="links-group">
                    <a href="../visual_html/index.html">Volver a intentar</a>
                    <a href="../visual_html/registro.html">Registrarme</a>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
