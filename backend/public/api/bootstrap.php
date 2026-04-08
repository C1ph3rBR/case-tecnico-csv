<?php

header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('America/Sao_Paulo');

function db()
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ? getenv('DB_HOST') : 'db';
    $database = getenv('DB_DATABASE') ? getenv('DB_DATABASE') : 'csv_app';
    $user = getenv('DB_USERNAME') ? getenv('DB_USERNAME') : 'csv_user';
    $password = getenv('DB_PASSWORD') ? getenv('DB_PASSWORD') : 'csv_pass';

    $dsn = 'mysql:host=' . $host . ';dbname=' . $database . ';charset=utf8';
    $pdo = new PDO($dsn, $user, $password, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ));

    return $pdo;
}

function json_response($success, $message, $data, $statusCode)
{
    http_response_code($statusCode);
    $payload = array(
        'success' => $success,
        'message' => $message,
        'data' => $data,
    );

    if (defined('JSON_UNESCAPED_UNICODE')) {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode($payload);
    }

    exit;
}

function input_data()
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    if (!is_array($data)) {
        json_response(false, 'JSON invalido.', null, 400);
    }

    return $data;
}

function only_digits($value)
{
    return preg_replace('/\D+/', '', (string) $value);
}

function clean_text($value)
{
    $value = trim((string) $value);

    if ($value !== '' && function_exists('mb_check_encoding') && !mb_check_encoding($value, 'UTF-8')) {
        $value = utf8_encode($value);
    }

    return $value;
}

function parse_date_value($value)
{
    $value = trim((string) $value);

    if ($value === '') {
        return null;
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        $parts = explode('-', $value);

        if (!checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
            return false;
        }

        return $value;
    }

    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $value, $matches)) {
        if (!checkdate((int) $matches[2], (int) $matches[1], (int) $matches[3])) {
            return false;
        }

        return $matches[3] . '-' . $matches[2] . '-' . $matches[1];
    }

    return false;
}

function parse_money_value($value)
{
    $value = trim((string) $value);

    if ($value === '') {
        return 0;
    }

    $value = str_replace(array('R$', ' '), '', $value);

    if (strpos($value, ',') !== false) {
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);
    }

    if (!is_numeric($value)) {
        return false;
    }

    return number_format((float) $value, 2, '.', '');
}

function validate_registro($data)
{
    $nome = isset($data['nome']) ? clean_text($data['nome']) : '';
    $cpf = isset($data['cpf']) ? only_digits($data['cpf']) : '';
    $endereco = isset($data['endereco']) ? clean_text($data['endereco']) : '';
    $dataNascimento = isset($data['data_nascimento']) ? parse_date_value($data['data_nascimento']) : null;
    $valor = isset($data['valor']) ? parse_money_value($data['valor']) : 0;

    if ($nome === '' || $cpf === '' || $endereco === '') {
        return array(false, 'Nome, CPF e endereço são obrigatorios.', null);
    }

    if (strlen($cpf) < 11) {
        return array(false, 'CPF deve ter ao menos 11 digitos.', null);
    }

    if ($dataNascimento === false) {
        $receivedDate = isset($data['data_nascimento']) ? trim((string) $data['data_nascimento']) : '';
        return array(false, 'Data de nascimento invalida: "' . $receivedDate . '". Use uma data real no formato dd/mm/aaaa ou aaaa-mm-dd.', null);
    }

    if ($valor === false) {
        return array(false, 'Valor invalido.', null);
    }

    return array(true, '', array(
        'nome' => $nome,
        'cpf' => $cpf,
        'endereco' => $endereco,
        'data_nascimento' => $dataNascimento,
        'valor' => $valor,
    ));
}
