<?php
    //só quero isto para encriptar palavras passes
    $password_desejada = "123"; 
    echo password_hash($password_desejada, PASSWORD_DEFAULT);
    // para poupar trabalho ao me eu futuro, est eé o link http://localhost:8000//gerar_hash.php
?>