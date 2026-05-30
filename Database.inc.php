<?php

define('DB_PATH', __DIR__ . '/gym.db');

function get_db(): PDO {
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON;');
    }
    return $db;
}

// CORREÇÃO: Removido o 'int' antes de $id_plano e adicionada a lógica de conversão para null
function criar_utilizador(string $username, string $password, string $nome, string $email, string $telemovel, $id_plano): bool {
    $hash = password_hash($password, PASSWORD_BCRYPT);
    
    // Se o plano for 0 (Nenhum), guardamos como NULL na base de dados para não quebrar a Foreign Key
    $plano_val = ($id_plano === 0 || empty($id_plano)) ? null : (int)$id_plano;
    
    $stmt = get_db()->prepare(
        'INSERT INTO utilizador (username, password, nome, email, telemovel, id_plano) VALUES (?, ?, ?, ?, ?, ?)'
    );
    
    return $stmt->execute([$username, $hash, $nome, $email, $telemovel, $plano_val]);
}

function get_utilizador_by_username(string $username): array|false {
    $stmt = get_db()->prepare('SELECT * FROM utilizador WHERE username = ?');
    $stmt->execute([$username]);
    return $stmt->fetch();
}

function get_utilizador_by_id(int $id): array|false {
    $stmt = get_db()->prepare('SELECT * FROM utilizador WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function atualizar_utilizador(int $id, string $nome, string $email, ?string $foto): bool {
    $stmt = get_db()->prepare('UPDATE utilizador SET nome = ?, email = ?, foto = ? WHERE id = ?');
    return $stmt->execute([$nome, $email, $foto, $id]);
}

function apagar_utilizador(int $id): bool {
    $stmt = get_db()->prepare('DELETE FROM utilizador WHERE id = ?');
    return $stmt->execute([$id]);
}

function verificar_login(string $username, string $password): array|false {
    $user = get_utilizador_by_username($username);
    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    return false;
}

function get_modalidades(): array {
    return get_db()->query('SELECT * FROM modalidade ORDER BY nome')->fetchAll();
}

function get_modalidade_by_id(int $id): array|false {
    $stmt = get_db()->prepare('SELECT * FROM modalidade WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function criar_modalidade(string $nome, string $imagem, int $destaque): bool {
    $stmt = get_db()->prepare('INSERT INTO modalidade (nome, imagem, destaque) VALUES (?, ?, ?)');
    return $stmt->execute([$nome, $imagem, $destaque]);
}

function get_modalidades_destaque(): array {
    return get_db()->query('SELECT * FROM modalidade WHERE destaque = 1 ORDER BY nome LIMIT 3')->fetchAll();
}

function apagar_modalidade(int $id): bool {
    $stmt = get_db()->prepare('DELETE FROM modalidade WHERE id = ?');
    return $stmt->execute([$id]);
}

function get_aulas(): array {
    return get_db()->query('
        SELECT aula.*, modalidade.nome AS modalidade, instrutor.nome AS instrutor
        FROM aula
        LEFT JOIN modalidade ON aula.id_modalidade = modalidade.id
        LEFT JOIN instrutor  ON aula.id_instrutor  = instrutor.id
    ')->fetchAll();
}

function get_aula_by_id(int $id): array|false {
    $stmt = get_db()->prepare('
        SELECT aula.*, modalidade.nome AS modalidade, instrutor.nome AS instrutor
        FROM aula
        LEFT JOIN modalidade ON aula.id_modalidade = modalidade.id
        LEFT JOIN instrutor  ON aula.id_instrutor  = instrutor.id
        WHERE aula.id = ?
    ');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function inscrever_em_aula(int $id_utilizador, int $id_aula): bool {
    try {
        $stmt = get_db()->prepare('INSERT INTO inscricao (id_utilizador, id_aula) VALUES (?, ?)');
        return $stmt->execute([$id_utilizador, $id_aula]);
    } catch (PDOException $e) {
        return false;
    }
}

function cancelar_inscricao(int $id_utilizador, int $id_aula): bool {
    $stmt = get_db()->prepare('DELETE FROM inscricao WHERE id_utilizador = ? AND id_aula = ?');
    return $stmt->execute([$id_utilizador, $id_aula]);
}

function contar_inscritos(int $id_aula): int {
    $stmt = get_db()->prepare('SELECT COUNT(*) FROM inscricao WHERE id_aula = ?');
    $stmt->execute([$id_aula]);
    return (int) $stmt->fetchColumn();
}

function get_inscricoes_utilizador(int $id_utilizador): array {
    $stmt = get_db()->prepare('SELECT * FROM inscricao WHERE id_utilizador = ?');
    $stmt->execute([$id_utilizador]);
    return $stmt->fetchAll();
}

function get_planos(): array {
    return get_db()->query('SELECT * FROM plano')->fetchAll();
}

function get_plano_by_id(int $id): array|false {
    $stmt = get_db()->prepare('SELECT * FROM plano WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function atualizar_plano(int $id_plano, float $novo_preco): bool {
    $stmt = get_db()->prepare('UPDATE plano SET preco_mensal = ? WHERE id = ?');
    return $stmt->execute([$novo_preco, $id_plano]);
}

function atualizar_plano_completo(int $id_plano, string $nome, float $preco, string $descricao): bool {
    $stmt = get_db()->prepare('UPDATE plano SET nome = ?, preco_mensal = ?, descricao = ? WHERE id = ?');
    return $stmt->execute([$nome, $preco, $descricao, $id_plano]);
}

function get_planos_completo(): array {
    try {
        get_db()->exec("ALTER TABLE plano ADD COLUMN descricao TEXT DEFAULT ''");
    } catch (Exception $e) {
    }

    try {
        $db = get_db();
        $db->exec("UPDATE plano SET descricao = 'Acesso a todo o equipamento;Acesso Low Cost fora de Horas' WHERE id = 1 AND (descricao IS NULL OR descricao = '')");
        $db->exec("UPDATE plano SET descricao = 'Acesso Livre de Horário;Acesso de Base aos Equipamentos;1 Aula de Grupo por Semana' WHERE id = 2 AND (descricao IS NULL OR descricao = '')");
        $db->exec("UPDATE plano SET descricao = 'Acesso a Equipamento Premium;Acesso Ilimitado de Horário;Acesso a Todas as Aulas;Acompanhamento Mensal' WHERE id = 3 AND (descricao IS NULL OR descricao = '')");
    } catch (Exception $e) {
    }

    try {
        return get_db()->query('SELECT id, nome, preco_mensal, descricao FROM plano')->fetchAll();
    } catch (Exception $e) {
        return get_db()->query('SELECT id, nome, preco_mensal FROM plano')->fetchAll();
    }
}

function get_socios_com_planos(): array {
    $sql = "
        SELECT u.id, u.nome, u.email, u.telemovel, p.nome AS nome_plano, p.preco_mensal 
        FROM utilizador u 
        LEFT JOIN plano p ON u.id_plano = p.id 
        WHERE u.is_admin = 0 
        ORDER BY u.id DESC
    ";
    return get_db()->query($sql)->fetchAll();
}

function verificar_e_criar_sistema_treinadores(): void {
    $db = get_db();
    
    try {
        $db->query("SELECT is_treinador FROM utilizador LIMIT 1");
    } catch (Exception $e) {
        try {
            $db->exec("ALTER TABLE utilizador ADD COLUMN is_treinador INTEGER DEFAULT 0");
        } catch (Exception $ex) {}
    }
    
    try {
        $db->exec("
            CREATE TABLE IF NOT EXISTS instrutor (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nome TEXT NOT NULL,
                especialidade TEXT DEFAULT 'Treinador Geral',
                id_utilizador INTEGER UNIQUE DEFAULT NULL
            )
        ");
    } catch (Exception $e) {}

    try {
        $db->query("SELECT especialidade FROM instrutor LIMIT 1");
    } catch (Exception $e) {
        try {
            $db->exec("ALTER TABLE instrutor ADD COLUMN especialidade TEXT DEFAULT 'Treinador Geral'");
        } catch (Exception $ex) {}
    }

    try {
        $db->query("SELECT id_utilizador FROM instrutor LIMIT 1");
    } catch (Exception $e) {
        try {
            $db->exec("ALTER TABLE instrutor ADD COLUMN id_utilizador INTEGER DEFAULT NULL");
        } catch (Exception $ex) {}
    }
}
function get_todos_treinadores(): array {
    return get_db()->query('SELECT id, nome, especialidade FROM instrutor ORDER BY nome')->fetchAll();
}

function get_aulas_por_treinador(int $id_utilizador): array {
    $sql = "
        SELECT a.id, m.nome AS modalidade, a.dia_semana, a.hora_inicio, a.capacidade_max 
        FROM aula a
        JOIN instrutor i ON a.id_instrutor = i.id
        JOIN modalidade m ON a.id_modalidade = m.id
        WHERE i.id_utilizador = ?
        ORDER BY 
            CASE a.dia_semana 
                WHEN 'Segunda' THEN 1 
                WHEN 'Terca' THEN 2 
                WHEN 'Quarta' THEN 3 
                WHEN 'Quinta' THEN 4 
                WHEN 'Sexta' THEN 5 
                WHEN 'Sabado' THEN 6 
                WHEN 'Domingo' THEN 7 
            END ASC,
            a.hora_inicio ASC
    ";
    
    $stmt = get_db()->prepare($sql);
    $stmt->execute([$id_utilizador]);
    return $stmt->fetchAll();
}

function get_alunos_inscritos_na_aula(int $id_aula): array {
    $sql = "
        SELECT u.id, u.nome, u.email, u.telemovel
        FROM inscricao i
        JOIN utilizador u ON i.id_utilizador = u.id
        WHERE i.id_aula = ?
        ORDER BY u.nome ASC
    ";
    $stmt = get_db()->prepare($sql);
    $stmt->execute([$id_aula]);
    return $stmt->fetchAll();
}

function alterar_estatuto_treinador(int $id_utilizador, int $estado): bool {
    $db = get_db();
    $db->beginTransaction();

    try {
        $stmt = $db->prepare('UPDATE utilizador SET is_treinador = ? WHERE id = ?');
        $stmt->execute([$estado, $id_utilizador]);

        if ($estado === 1) {
            $stmt_nome = $db->prepare('SELECT nome FROM utilizador WHERE id = ?');
            $stmt_nome->execute([$id_utilizador]);
            $user_info = $stmt_nome->fetch();
            $nome_utilizador = $user_info ? $user_info['nome'] : 'Treinador Anónimo';

            $stmt_check = $db->prepare('SELECT id FROM instrutor WHERE id_utilizador = ?');
            $stmt_check->execute([$id_utilizador]);
            if (!$stmt_check->fetch()) {
                $stmt_insert = $db->prepare('INSERT INTO instrutor (nome, especialidade, id_utilizador) VALUES (?, ?, ?)');
                $stmt_insert->execute([$nome_utilizador, 'Treinador Geral', $id_utilizador]);
            }
        } else {
            $stmt_delete = $db->prepare('DELETE FROM instrutor WHERE id_utilizador = ?');
            $stmt_delete->execute([$id_utilizador]);
        }

        $db->commit();
        return true;
    } catch (Exception $e) {
        $db->rollBack();
        return false;
    }
}

function verificar_conflito_horario(int $id_utilizador, int $id_aula_alvo): bool {
    $db = get_db();
    
    $stmt = $db->prepare("SELECT dia_semana, hora_inicio FROM aula WHERE id = ?");
    $stmt->execute([$id_aula_alvo]);
    $aula_alvo = $stmt->fetch();
    
    if (!$aula_alvo) return false;
    
    $stmt = $db->prepare("
        SELECT a.hora_inicio 
        FROM inscricao i
        JOIN aula a ON i.id_aula = a.id
        WHERE i.id_utilizador = ? AND a.dia_semana = ?
    ");
    $stmt->execute([$id_utilizador, $aula_alvo['dia_semana']]);
    $aulas_inscritas = $stmt->fetchAll();
    
    $hora_alvo = strtotime($aula_alvo['hora_inicio']);
    
    foreach ($aulas_inscritas as $aula) {
        $hora_inscrita = strtotime($aula['hora_inicio']);
        
        $diferenca_horas = abs($hora_alvo - $hora_inscrita) / 3600;
        
        if ($diferenca_horas < 1) {
            return true;
        }
    }
    
    return false;
}

function cancelar_plano_utilizador(int $id_utilizador): bool {
    $db = get_db();
    $db->beginTransaction();

    try {
        $stmt_plano = $db->prepare('UPDATE utilizador SET id_plano = NULL WHERE id = ?');
        $stmt_plano->execute([$id_utilizador]);

        $stmt_aulas = $db->prepare('DELETE FROM inscricao WHERE id_utilizador = ?');
        $stmt_aulas->execute([$id_utilizador]);

        $db->commit();
        return true;
    } catch (Exception $e) {
        $db->rollBack();
        return false;
    }
}

function guardar_avaliacao_aula($id_user, $id_aula, $nota, $comentario) {
    $db = get_db();
    
    $stmt_check = $db->prepare("SELECT id FROM avaliacao_aula WHERE id_utilizador = ? AND id_aula = ?");
    $stmt_check->execute([$id_user, $id_aula]);
    $existe = $stmt_check->fetch();

    if ($existe) {
        $stmt = $db->prepare("UPDATE avaliacao_aula SET classificacao = ?, comentario = ?, data_avaliacao = CURRENT_TIMESTAMP WHERE id_utilizador = ? AND id_aula = ?");
        return $stmt->execute([$nota, $comentario, $id_user, $id_aula]);
    } else {
        $stmt = $db->prepare("INSERT INTO avaliacao_aula (id_utilizador, id_aula, classificacao, comentario) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$id_user, $id_aula, $nota, $comentario]);
    }
}

function obter_minha_avaliacao($id_user, $id_aula) {
    $db = get_db();
    $stmt = $db->prepare("SELECT classificacao, comentario FROM avaliacao_aula WHERE id_utilizador = ? AND id_aula = ?");
    $stmt->execute([$id_user, $id_aula]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function get_todas_avaliacoes() {
    $db = get_db();
    $query = "
        SELECT a.id, a.classificacao, a.comentario, a.data_avaliacao, 
               u.nome AS nome_socio, au.dia_semana, au.hora_inicio
        FROM avaliacao_aula a
        JOIN utilizador u ON a.id_utilizador = u.id
        JOIN aula au ON a.id_aula = au.id
        WHERE a.apagado_admin = 0
        ORDER BY a.data_avaliacao DESC
    ";
    return $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
}

function get_avaliacoes_por_treinador($id_utilizador_treinador) {
    $db = get_db();
    
    $query = "
        SELECT a.id, a.classificacao, a.comentario, a.data_avaliacao, 
               u.nome AS nome_socio, au.dia_semana, au.hora_inicio
        FROM avaliacao_aula a
        JOIN utilizador u ON a.id_utilizador = u.id
        JOIN aula au ON a.id_aula = au.id
        JOIN instrutor i ON au.id_instrutor = i.id
        WHERE i.id_utilizador = ? AND a.apagado_treinador = 0
        ORDER BY a.data_avaliacao DESC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$id_utilizador_treinador]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_aulas_por_treinador_para_gestao($id_utilizador_treinador) {
    $db = get_db();
    $query = "
        SELECT a.id, m.nome AS modalidade, a.dia_semana, a.hora_inicio, a.capacidade_max,
               (SELECT COUNT(*) FROM inscricao WHERE id_aula = a.id) AS vagas_ocupadas
        FROM aula a
        JOIN modalidade m ON a.id_modalidade = m.id
        JOIN instrutor i ON a.id_instrutor = i.id
        WHERE i.id_utilizador = ?
        ORDER BY a.dia_semana, a.hora_inicio
    ";
    $stmt = $db->prepare($query);
    $stmt->execute([$id_utilizador_treinador]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_aula_treinador_by_id($id_aula, $id_utilizador_treinador) {
    $db = get_db();
    $query = "
        SELECT a.*, m.nome AS modalidade
        FROM aula a
        JOIN modalidade m ON a.id_modalidade = m.id
        JOIN instrutor i ON a.id_instrutor = i.id
        WHERE a.id = ? AND i.id_utilizador = ?
    ";
    $stmt = $db->prepare($query);
    $stmt->execute([$id_aula, $id_utilizador_treinador]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function get_todos_instrutores() {
    $db = get_db();
    $query = "
        SELECT i.id, u.nome 
        FROM instrutor i
        JOIN utilizador u ON i.id_utilizador = u.id 
        WHERE u.is_treinador = 1 
        ORDER BY u.nome ASC
    ";
    return $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
}

function get_todas_aulas_com_detalhes() {
    $db = get_db();
    $query = "
        SELECT a.*, m.nome AS modalidade, u.nome AS instrutor
        FROM aula a
        INNER JOIN modalidade m ON a.id_modalidade = m.id
        INNER JOIN instrutor i ON a.id_instrutor = i.id
        INNER JOIN utilizador u ON i.id_utilizador = u.id
        ORDER BY 
            CASE a.dia_semana
                WHEN 'Segunda' THEN 1 WHEN 'Segunda-feira' THEN 1
                WHEN 'Terca' THEN 2   WHEN 'Terça-feira' THEN 2
                WHEN 'Quarta' THEN 3  WHEN 'Quarta-feira' THEN 3
                WHEN 'Quinta' THEN 4  WHEN 'Quinta-feira' THEN 4
                WHEN 'Sexta' THEN 5   WHEN 'Sexta-feira' THEN 5
                WHEN 'Sabado' THEN 6  WHEN 'Sábado' THEN 6
                ELSE 7
            END, a.hora_inicio ASC
    ";
    return $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
}

function admin_atualizar_utilizador(int $id, string $username, string $nome, string $email, string $telemovel, ?int $id_plano): bool {
    $db = get_db();
    $db->beginTransaction(); 
    
    try {
        $stmt = $db->prepare('UPDATE utilizador SET username = ?, nome = ?, email = ?, telemovel = ?, id_plano = ? WHERE id = ?');
        $stmt->execute([$username, $nome, $email, $telemovel, $id_plano, $id]);
        
        if ($id_plano === null) {
            $stmt_aulas = $db->prepare('DELETE FROM inscricao WHERE id_utilizador = ?');
            $stmt_aulas->execute([$id]);
        }
        
        $db->commit(); 
        return true;
    } catch (Exception $e) {
        $db->rollBack(); 
        return false;
    }
}

function verificar_e_criar_tabela_equipamentos(): void {
    $db = get_db();
    try {
        $db->exec("
            CREATE TABLE IF NOT EXISTS equipamento (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nome TEXT NOT NULL,
                categoria TEXT DEFAULT 'Geral',
                descricao TEXT,
                quantidade INTEGER DEFAULT 1,
                estado TEXT DEFAULT 'Disponível',
                imagem TEXT
            )
        ");
    } catch (Exception $e) {}
}
verificar_e_criar_tabela_equipamentos();

function get_equipamentos(): array {
    return get_db()->query('SELECT * FROM equipamento ORDER BY categoria ASC, nome ASC')->fetchAll();
}

function get_equipamento_by_id(int $id): array|false {
    $stmt = get_db()->prepare('SELECT * FROM equipamento WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function get_categorias_equipamentos(): array {
    $stmt = get_db()->query('SELECT DISTINCT categoria FROM equipamento WHERE categoria IS NOT NULL AND categoria != "" ORDER BY categoria ASC');
    $categorias = [];
    foreach ($stmt->fetchAll() as $row) {
        $categorias[] = $row['categoria'];
    }
    return $categorias;
}

function criar_equipamento(string $nome, string $categoria, string $descricao, int $quantidade, string $estado, string $imagem): bool {
    $stmt = get_db()->prepare('INSERT INTO equipamento (nome, categoria, descricao, quantidade, estado, imagem) VALUES (?, ?, ?, ?, ?, ?)');
    return $stmt->execute([$nome, $categoria, $descricao, $quantidade, $estado, $imagem]);
}

function editar_equipamento(int $id, string $nome, string $categoria, string $descricao, int $quantidade, string $estado, string $imagem): bool {
    $stmt = get_db()->prepare('UPDATE equipamento SET nome = ?, categoria = ?, descricao = ?, quantidade = ?, estado = ?, imagem = ? WHERE id = ?');
    return $stmt->execute([$nome, $categoria, $descricao, $quantidade, $estado, $imagem, $id]);
}

function apagar_equipamento(int $id): bool {
    $stmt = get_db()->prepare('DELETE FROM equipamento WHERE id = ?');
    return $stmt->execute([$id]);
}

function alterar_estado_equipamento(int $id, string $estado): bool {
    $stmt = get_db()->prepare('UPDATE equipamento SET estado = ? WHERE id = ?');
    return $stmt->execute([$estado, $id]);
}