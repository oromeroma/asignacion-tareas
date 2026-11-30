<?php

require_once __DIR__ . '/../../config/config.php';

class Seguridad {
    public static function iniciarSesion() {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }

    public static function metodoSolicitud() {
        return $_SERVER['REQUEST_METHOD'] ?? 'GET';
    }

    public static function tokenCSRF() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function validarCSRF() {
        $token = $_POST['csrf_token'] ?? '';
        $tokenSesion = $_SESSION['csrf_token'] ?? '';

        if (!$tokenSesion || !$token || !hash_equals($tokenSesion, $token)) {
            http_response_code(403);
            if ((!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
                || (isset($_POST['ajax']) && $_POST['ajax'] === '1')) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => 'error', 'message' => 'Token de seguridad inválido o sesión expirada.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            exit('Solicitud no válida.');
        }
    }

    public static function enteroPositivo($valor) {
        return filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
    }

    public static function fechaISO($valor) {
        $fecha = DateTime::createFromFormat('Y-m-d', $valor);
        return $fecha && $fecha->format('Y-m-d') === $valor;
    }

    public static function horaISO($valor) {
        if (preg_match('/^\d{2}:\d{2}$/', $valor) === 1) {
            $hora = DateTime::createFromFormat('H:i', $valor);
            return $hora && $hora->format('H:i') === $valor;
        }

        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $valor) === 1) {
            $hora = DateTime::createFromFormat('H:i:s', $valor);
            return $hora && $hora->format('H:i:s') === $valor;
        }

        return false;
    }

    public static function fechaHoraEntregaValida($fecha, $hora, ?DateTimeImmutable $ahora = null) {
        if (!self::fechaISO($fecha) || !self::horaISO($hora)) {
            return false;
        }

        $zonaHoraria = new DateTimeZone(APP_TIMEZONE);
        $horaNormalizada = preg_match('/^\d{2}:\d{2}:\d{2}$/', $hora) ? $hora : $hora . ':00';
        $formato = 'Y-m-d H:i:s';
        $fechaHora = DateTimeImmutable::createFromFormat('!' . $formato, $fecha . ' ' . $horaNormalizada, $zonaHoraria);

        if ($fechaHora === false) {
            return false;
        }

        $ahora = ($ahora ?? new DateTimeImmutable('now', $zonaHoraria))->setTimezone($zonaHoraria);
        return $fechaHora >= $ahora;
    }
}

?>