<?php
// sistema_hospitalar/config/conexao.php

$host = 'localhost';
$db   = 'sistema_hospitalar';
$user = 'root';
$pass = ''; // O padrão do XAMPP é vazio
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Ativa notificações de erro do MySQL
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Retorna os dados como arrays associativos
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Usa preparação real de queries para maior segurança
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Em produção, não deves mostrar o erro detalhado, mas para desenvolvimento ajuda muito
     die("Erro ao ligar à base de dados: " . $e->getMessage());
}
?>