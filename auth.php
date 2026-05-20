<?php
include 'config.php'; // Liga à base de dados
session_start();      // Inicia a sessão para o site "lembrar" quem és

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Procura o utilizador na base de dados
    $sql = "SELECT * FROM utilizadores WHERE email = '$email' AND password = '$password'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        // Sucesso! Guarda o nome do utilizador na sessão
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user_nome'] = $user['nome'];
        header("Location: index.php"); // Vai para a página inicial
    } else {
        // Falhou! Volta para o login com erro
        header("Location: login.php?erro=1");
    }
}
?>