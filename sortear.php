<?php
require "conexao.php";
if ($_SERVER["REQUEST_METHOD"] === "POST") sortear($pdo);
