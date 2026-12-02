<?php
// Conexão com o MySQL (padrão do XAMPP: usuário root, sem senha). Ajuste se precisar.
$pdo = new PDO(
    "mysql:host=localhost;dbname=copa_etec;charset=utf8mb4",
    "root",
    "",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

// Sorteia aleatoriamente a posição (1, 2, 3...) de cada equipe no chaveamento.
function sortear(PDO $pdo): void {
    $ids = $pdo->query("SELECT id FROM equipes")->fetchAll(PDO::FETCH_COLUMN);
    shuffle($ids);
    $pdo->beginTransaction();
    $pdo->exec("UPDATE equipes SET posicao = NULL");
    $st = $pdo->prepare("UPDATE equipes SET posicao = ? WHERE id = ?");
    foreach ($ids as $i => $id) $st->execute([$i + 1, $id]);
    $pdo->commit();
}

// Lista as equipes com a posição sorteada. Se entrou equipe nova (sem posição), sorteia de novo.
function buscarEquipes(PDO $pdo): array {
    $sql = "SELECT id, nome AS equipe, capitao, turma, posicao FROM equipes ORDER BY id";
    $lista = $pdo->query($sql)->fetchAll();
    if ($lista && in_array(null, array_column($lista, "posicao"), true)) {
        sortear($pdo);
        $lista = $pdo->query($sql)->fetchAll();
    }
    foreach ($lista as &$e) { $e["id"] = (int)$e["id"]; $e["posicao"] = (int)$e["posicao"]; }
    return $lista;
}
