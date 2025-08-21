<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, PUT");
header("Access-Control-Allow-Headers: Content-Type");

require_once("conexao.php");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["erro" => "Método não permitido! Utilize o método POST para esta requisição."], JSON_UNESCAPED_UNICODE);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(["erro" => "Dados inválidos ou ausentes!."], JSON_UNESCAPED_UNICODE);
    exit();
}

$campos = ["nome", "email", "senha", "telefone", "endereco", "estado", "data_nascimento"];
foreach ($campos as $campo) {
    if (empty($data[$campo])) {
        http_response_code(400);
        echo json_encode(["erro" => "O campo '$campo' é obrigatório!."], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

$nome            = $conexao->real_escape_string($data["nome"]);
$email           = $conexao->real_escape_string($data["email"]);
$senha           = $conexao->real_escape_string($data["senha"]);
$telefone        = $conexao->real_escape_string($data["telefone"]);
$endereco        = $conexao->real_escape_string($data["endereco"]);
$estado          = $conexao->real_escape_string($data["estado"]);
$data_nascimento = $conexao->real_escape_string($data["data_nascimento"]);

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["erro" => "O formato do e-mail está inválido!."], JSON_UNESCAPED_UNICODE);
    exit();
}

if (strlen($telefone) < 10 || strlen($telefone) > 15) {
    http_response_code(400);
    echo json_encode(["erro" => "O telefone deve ser escrito nesse formato: (DDD)****-****."], JSON_UNESCAPED_UNICODE);
    exit();
}

$check_email = $conexao->prepare("SELECT id FROM api_usuarios WHERE email = ?");
$check_email->bind_param("s", $email);
$check_email->execute();
$check_email->store_result();

if ($check_email->num_rows > 0) {
    http_response_code(409);
    echo json_encode(["erro" => "O e-mail informado já está cadastrado. Use outro ou recupere sua senha."], JSON_UNESCAPED_UNICODE);
    exit();
}
$check_email->close();

$senha_hash = password_hash($senha, PASSWORD_DEFAULT);

$stmt = $conexao->prepare("INSERT INTO api_usuarios (nome, email, senha, telefone, endereco, estado, data_nascimento) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("sssssss", $nome, $email, $senha_hash, $telefone, $endereco, $estado, $data_nascimento);

if ($stmt->execute()) {
    $id = $conexao->insert_id;

    $result = $conexao->query("SELECT id, nome, email, telefone, endereco, estado, data_nascimento, criado_em FROM api_usuarios WHERE id = $id");
    $cliente = $result->fetch_assoc();

    echo json_encode([
        "mensagem" => "Cliente cadastrado com sucesso!",
        "cliente" => $cliente
    ], JSON_UNESCAPED_UNICODE);
} else {
    http_response_code(500);
    echo json_encode(["erro" => "Ocorreu um erro ao tentar cadastrar o cliente. Tente novamente mais tarde."], JSON_UNESCAPED_UNICODE);
}

$stmt->close();
$conexao->close();
