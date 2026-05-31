<?php
require_once '../Database.inc.php';
$db = get_db();

$hash_socio = password_hash('123', PASSWORD_BCRYPT);
$stmt_socio = $db->prepare("UPDATE utilizador SET password = ? WHERE tipo = 'socio'");
$stmt_socio->execute([$hash_socio]);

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