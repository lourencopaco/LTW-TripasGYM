<?php
require_once 'Database.inc.php';
session_start();

//segurança: Se não tem login,não é Admin nem Instrutor, kicka
$is_admin = (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === 1);
$is_instrutor = (isset($_SESSION['nivel']) && $_SESSION['nivel'] == 2);

if (!$is_admin && !$is_instrutor) {
    header("Location: index.php");
    exit;
}

//mega segurança kkkkkk: só pode apagar a aula quem tover logado - assim nao dá para apagar só a escrever o link
if (isset($_GET['id'])) {
    $id_aula = (int)$_GET['id'];
    $db = get_db();
    $user_id = $_SESSION['user_id'];

    //apaga primeiro as inscrições (para não dar erros de chaves estrangeiras na BD)
    $stmt_insc = $db->prepare("DELETE FROM inscricao WHERE id_aula = ?");
    $stmt_insc->execute([$id_aula]);

    //usar o delete do CRUD
    if ($is_admin) {
        //admin apaga qualquer aula
        $stmt_apagar = $db->prepare("DELETE FROM aula WHERE id = ?");
        $stmt_apagar->execute([$id_aula]);
    } else {
        //instrutor só pode apagar as próprias aulas
        $stmt = $db->prepare("SELECT id FROM instrutor WHERE id_utilizador = ?");
        $stmt->execute([$user_id]);
        $dados_instrutor = $stmt->fetch();

        if ($dados_instrutor) {
            $id_instrutor_real = $dados_instrutor['id'];

            //o AND id_instrutor garante a propriedade da aula
            $stmt_apagar = $db->prepare("DELETE FROM aula WHERE id = ? AND id_instrutor = ?");
            $stmt_apagar->execute([$id_aula, $id_instrutor_real]);
        }
    }
}

//manda para o sitio certo dependendo do nivel
if ($is_admin) {
    header("Location: admin_aulas.php");
} else {
    header("Location: instrutor.php");
}
exit;
?>