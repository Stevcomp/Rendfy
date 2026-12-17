<?php
// Garante que a conexão com o banco seja importada junto com o CRUD
require_once __DIR__ . '/../security/erros.php';
require_once __DIR__ . '/conexao.php';

const COLUNAS_TABELAS = [
    'usuarios' => ['id', 'nome', 'contato', 'cpf', 'senha', 'foto_perfil', 'criado_em'],
    'ativos' => ['id', 'usuario_id', 'nome', 'categoria', 'tipo_fundo', 'quantidade', 'vPago', 'vRecebido', 'criado_em', 'atualizado_em'],
];

function validarTabelaCrud(string $tabela): void
{
    if (!array_key_exists($tabela, COLUNAS_TABELAS)) {
        throw new InvalidArgumentException('Tabela não permitida nas operações CRUD.');
    }
}

function validarColunasCrud(string $tabela, array $colunas): void
{
    validarTabelaCrud($tabela);
    foreach ($colunas as $coluna) {
        if (!in_array($coluna, COLUNAS_TABELAS[$tabela], true)) {
            throw new InvalidArgumentException('Coluna não permitida nas operações CRUD.');
        }
    }
}

// Funções CRUD genéricas reutilizáveis para qualquer tabela

function create($pdo, $table, array $data)
{
    validarColunasCrud($table, array_keys($data));
    if ($data === []) {
        throw new InvalidArgumentException('Não é possível inserir um registro sem campos.');
    }
    // Monta e executa um INSERT dinâmico com base nos dados recebidos
    $columns      = implode(', ', array_keys($data));
    $placeholders = implode(', ', array_fill(0, count($data), '?'));
    $sql          = "INSERT INTO $table ($columns) VALUES ($placeholders)";
    $stmt         = $pdo->prepare($sql);
    $stmt->execute(array_values($data));
    return $pdo->lastInsertId();
}

function readAll($pdo, $table, $where = null, $params = [])
{
    validarTabelaCrud($table);
    // Busca múltiplos registros com condição opcional
    $sql = "SELECT * FROM $table";
    if ($where) $sql .= " WHERE $where";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function read($pdo, $table, $where = null, $params = [])
{
    validarTabelaCrud($table);
    // Busca um único registro
    $sql = "SELECT * FROM $table";
    if ($where) $sql .= " WHERE $where";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function update($pdo, $table, array $data, $where, $params = [])
{
    validarColunasCrud($table, array_keys($data));
    if ($data === []) {
        throw new InvalidArgumentException('Não é possível atualizar um registro sem campos.');
    }
    // Atualiza campos dinamicamente com base nos dados informados
    $set = [];
    foreach ($data as $column => $value) {
        $set[] = "$column = ?";
    }
    $set  = implode(', ', $set);
    $sql  = "UPDATE $table SET $set WHERE $where";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge(array_values($data), $params));
    return $stmt->rowCount();
}

function delete($pdo, $table, $where, $params = [])
{
    validarTabelaCrud($table);
    // Remove registros com base em uma condição
    $sql  = "DELETE FROM $table WHERE $where";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}
