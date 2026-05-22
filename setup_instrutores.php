<?php
require_once 'Database.inc.php';
$db = get_db();

try {
    $db->exec("ALTER TABLE instrutor ADD COLUMN username TEXT UNIQUE");
    $db->exec("ALTER TABLE instrutor ADD COLUMN password TEXT");
    $db->exec("ALTER TABLE instrutor ADD COLUMN especialidade TEXT");
    $db->exec("ALTER TABLE instrutor ADD COLUMN bio TEXT");
    $db->exec("ALTER TABLE instrutor ADD COLUMN certificacoes TEXT");

    $hash = password_hash('instrutor123', PASSWORD_BCRYPT);
    $stmt = $db->prepare("
        UPDATE instrutor 
        SET username = 'marta.rodrigues', 
            password = ?, 
            especialidade = 'HIIT • Pilates', 
            bio = 'Apaixonada por ajudar as pessoas a atingir os seus objetivos. Com 8 anos de experiência em treino funcional e pilates.', 
            certificacoes = 'Certificada ACSM • CPT • PMA-CPT' 
        WHERE id = 1
    ");
    $stmt->execute([$hash]);

    echo "<h3>Sucesso! Base de dados atualizada.</h3>";
    echo "<p>A Marta já tem conta! Utilizador: <b>marta.rodrigues</b> | Senha: <b>instrutor123</b></p>";
} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage();
}
?>