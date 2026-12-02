<?php
require "conexao.php";
// Apaga todas as equipes (os jogadores somem junto por causa do ON DELETE CASCADE).
if ($_SERVER["REQUEST_METHOD"] === "POST") $pdo->exec("DELETE FROM equipes");
