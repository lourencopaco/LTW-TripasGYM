<?php
// Recua uma pasta para encontrar o ficheiro de configuração na raiz
require_once '../Database.inc.php';
$db = get_db();

// 1. Definir password "123" para TODOS os sócios (joao.silva, ana.costa, rui.mendes)
$hash_socio = password_hash('123', PASSWORD_BCRYPT);
$stmt_socio = $db->prepare("UPDATE utilizador SET password = ? WHERE tipo = 'socio'");
$stmt_socio->execute([$hash_socio]);

// 2. Definir password "admin123" para o administrador
$hash_admin = password_hash('admin123', PASSWORD_BCRYPT);
$stmt_admin = $db->prepare("UPDATE utilizador SET password = ? WHERE tipo = 'admin'");
$stmt_admin->execute([$hash_admin]);

echo "<h3>Sucesso! Base de dados atualizada.</h3>";
echo "<p>Agora podes fazer login com:</p>";
echo "<ul>
        <li>Qualquer sócio (ex: <b>joao.silva</b>) com a password: <b>123</b></li>
        <li>Administrador (<b>admin</b>) com a password: <b>admin123</b></li>
      </ul>";
?>