<?php
include 'config.php'; 
session_start();      

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM utilizadores WHERE email = '$email' AND password = '$password'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user_nome'] = $user['nome'];
        header("Location: index.php"); 
    } else {
        header("Location: login.php?erro=1");
    }
}
?>