<?php

require __DIR__ . '/bootstrap.php';

try {
    if (!isset($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
        json_response(false, 'Envie um arquivo CSV valido.', null, 400);
    }

    $file = $_FILES['csv'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($extension !== 'csv') {
        json_response(false, 'O arquivo deve ter extensao .csv.', null, 400);
    }

    $handle = fopen($file['tmp_name'], 'r');

    if (!$handle) {
        json_response(false, 'Nao foi possivel ler o arquivo enviado.', null, 400);
    }

    $pdo = db();
    $pdo->beginTransaction();

    $insert = $pdo->prepare(
        'INSERT INTO registros (nome, cpf, endereco, data_nascimento, valor, created_at, updated_at)
         VALUES (:nome, :cpf, :endereco, :data_nascimento, :valor, :created_at, :updated_at)'
    );

    $lineNumber = 0;
    $imported = 0;
    $duplicated = 0;
    $invalid = 0;
    $blank = 0;
    $errors = array();

    while (($row = fgetcsv($handle, 0, ';')) !== false) {
        $lineNumber++;

        if ($lineNumber === 1) {
            continue;
        }

        $hasContent = false;
        foreach ($row as $field) {
            if (trim((string) $field) !== '') {
                $hasContent = true;
                break;
            }
        }

        if (!$hasContent) {
            $blank++;
            continue;
        }

        if (count($row) < 5) {
            $invalid++;
            $errors[] = 'Linha ' . $lineNumber . ': campos insuficientes.';
            continue;
        }

        list($valid, $message, $registro) = validate_registro(array(
            'nome' => $row[0],
            'cpf' => $row[1],
            'endereco' => $row[2],
            'data_nascimento' => $row[3],
            'valor' => $row[4],
        ));

        if (!$valid) {
            $invalid++;
            $errors[] = 'Linha ' . $lineNumber . ': ' . $message;
            continue;
        }

        try {
            $now = date('Y-m-d H:i:s');
            $insert->execute(array(
                ':nome' => $registro['nome'],
                ':cpf' => $registro['cpf'],
                ':endereco' => $registro['endereco'],
                ':data_nascimento' => $registro['data_nascimento'],
                ':valor' => $registro['valor'],
                ':created_at' => $now,
                ':updated_at' => $now,
            ));
            $imported++;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $duplicated++;
                continue;
            }

            throw $e;
        }
    }

    $data = array(
        'imported' => $imported,
        'duplicated' => $duplicated,
        'invalid' => $invalid,
        'blank' => $blank,
        'errors' => array_slice($errors, 0, 10),
        'total_errors' => count($errors),
    );

    fclose($handle);
    $pdo->commit();

    if ($invalid > 0) {
        $message = 'CSV importado parcialmente. Importados: ' . $imported . ', duplicados: ' . $duplicated . ', invalidos: ' . $invalid . ', linhas em branco ignoradas: ' . $blank . '.';
        json_response(false, $message, $data, 422);
    }

    json_response(true, 'Importacao concluida.', $data, 200);
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    json_response(false, 'Erro ao importar CSV: ' . $e->getMessage(), null, 500);
}
