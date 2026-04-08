<?php

require __DIR__ . '/bootstrap.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(false, 'Metodo nao permitido.', null, 405);
    }

    $data = input_data();
    $id = isset($data['id']) ? (int) $data['id'] : 0;

    if ($id <= 0) {
        json_response(false, 'ID invalido.', null, 400);
    }

    list($valid, $message, $registro) = validate_registro($data);

    if (!$valid) {
        json_response(false, $message, null, 400);
    }

    $stmt = db()->prepare(
        'UPDATE registros
         SET nome = :nome, cpf = :cpf, endereco = :endereco, data_nascimento = :data_nascimento, valor = :valor, updated_at = :updated_at
         WHERE id = :id'
    );

    try {
        $stmt->execute(array(
            ':nome' => $registro['nome'],
            ':cpf' => $registro['cpf'],
            ':endereco' => $registro['endereco'],
            ':data_nascimento' => $registro['data_nascimento'],
            ':valor' => $registro['valor'],
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ));
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            json_response(false, 'Ja existe um registro com este CPF.', null, 409);
        }

        throw $e;
    }

    if ($stmt->rowCount() === 0) {
        $exists = db()->prepare('SELECT id FROM registros WHERE id = :id');
        $exists->execute(array(':id' => $id));

        if (!$exists->fetch()) {
            json_response(false, 'Registro nao encontrado.', null, 404);
        }
    }

    json_response(true, 'Registro atualizado com sucesso.', null, 200);
} catch (Exception $e) {
    json_response(false, 'Erro ao atualizar registro: ' . $e->getMessage(), null, 500);
}
