<?php

require __DIR__ . '/bootstrap.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(false, 'Metodo não permitido.', null, 405);
    }

    $data = input_data();
    $id = isset($data['id']) ? (int) $data['id'] : 0;

    if ($id <= 0) {
        json_response(false, 'ID invalido.', null, 400);
    }

    $stmt = db()->prepare('DELETE FROM registros WHERE id = :id');
    $stmt->execute(array(':id' => $id));

    if ($stmt->rowCount() === 0) {
        json_response(false, 'Registro não encontrado.', null, 404);
    }

    json_response(true, 'Registro excluido com sucesso.', null, 200);
} catch (Exception $e) {
    json_response(false, 'Erro ao excluir registro: ' . $e->getMessage(), null, 500);
}
