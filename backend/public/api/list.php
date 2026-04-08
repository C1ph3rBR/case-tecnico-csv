<?php

require __DIR__ . '/bootstrap.php';

try {
    $search = isset($_GET['q']) ? trim($_GET['q']) : '';
    $sql = 'SELECT id, nome, cpf, endereco, data_nascimento, valor, created_at, updated_at FROM registros';
    $params = array();

    if ($search !== '') {
        $sql .= ' WHERE nome LIKE :search OR cpf LIKE :search OR endereco LIKE :search';
        $params[':search'] = '%' . $search . '%';
    }

    $sql .= ' ORDER BY id DESC LIMIT 500';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    json_response(true, 'Registros carregados com sucesso.', $stmt->fetchAll(), 200);
} catch (Exception $e) {
    json_response(false, 'Erro ao listar registros: ' . $e->getMessage(), null, 500);
}
