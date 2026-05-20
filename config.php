<?php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'tripasgym';

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    die("Erro na ligação: " . mysqli_connect_error());
}
?>