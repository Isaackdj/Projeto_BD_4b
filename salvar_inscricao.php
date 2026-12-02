<?php
require "conexao.php";

function voltar(string $erro): void {
    header("Location: inscricao-copa-etec.html?erro=" . urlencode($erro));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") { header("Location: inscricao-copa-etec.html"); exit; }

// 1) Recebe e limpa os dados do formulário
$equipe     = trim($_POST["equipe"] ?? "");
$capitao    = trim($_POST["capitao"] ?? "");
$turma      = trim($_POST["turma"] ?? "");
$qtd        = (int)($_POST["qtd"] ?? 0);
$jogadores  = array_map("trim", (array)($_POST["jogadores"] ?? []));

// 2) Valida no servidor (o JavaScript do navegador pode ser burlado)
if ($equipe === "" || $capitao === "" || $turma === "") voltar("Preencha todos os campos.");
if ($qtd < 5 || $qtd > 22) voltar("O número de jogadores deve ser de 5 a 22.");
if (count($jogadores) !== $qtd || in_array("", $jogadores, true)) voltar("Informe o nome de todos os jogadores.");
$jogadores[0] = $capitao; // o capitão sempre é o jogador 1

if ((int)$pdo->query("SELECT COUNT(*) FROM equipes")->fetchColumn() >= 8)
    voltar("As 8 vagas da Copa ETEC já foram preenchidas.");

$st = $pdo->prepare("SELECT COUNT(*) FROM equipes WHERE nome = ?");
$st->execute([$equipe]);
if ($st->fetchColumn() > 0) voltar("Já existe uma equipe inscrita com o nome \"$equipe\".");

// 3) Grava a equipe e os jogadores juntos (transação: ou salva tudo, ou nada)
try {
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO equipes (nome, capitao, turma, num_jogadores) VALUES (?, ?, ?, ?)")
        ->execute([$equipe, $capitao, $turma, $qtd]);
    $equipeId = $pdo->lastInsertId();

    $ins = $pdo->prepare("INSERT INTO jogadores (equipe_id, numero, nome) VALUES (?, ?, ?)");
    foreach ($jogadores as $i => $nome) $ins->execute([$equipeId, $i + 1, $nome]);
    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    voltar("Não foi possível salvar a inscrição. Tente novamente.");
}

header("Location: chaveamento.php");
