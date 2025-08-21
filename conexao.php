<?php
$host = "localhost";
$user = "root";
$pass = "aluno";
$db   = "sistema_api";

$conexao = new mysqli($host, $user, $pass, $db);

if ($conexao->connect_error) {
    http_response_code(500);
    echo json_encode(["erro" => "Falha na conexão com o banco de dados"], JSON_UNESCAPED_UNICODE);
    exit();
}

$conexao->set_charset("utf8mb4");
