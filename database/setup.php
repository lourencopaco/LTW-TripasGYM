<?php
require_once 'Database.inc.php';
$db = get_db();

// Gerar uma hash real para a password "12345"
$nova_hash = password_hash('12345', PASSWORD_BCRYPT);

// Atualizar o utilizador João Silva
$stmt = $db->prepare("UPDATE utilizador SET password = ? WHERE username = 'joao.silva'");
$stmt->execute([$nova_hash]);

echo "Password do joao.silva atualizada para '12345'!";
?>