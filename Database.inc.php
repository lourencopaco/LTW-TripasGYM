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

// ==========================================
// UTILIZADORES (C.R.U.D COMPLETO)
// ==========================================

// C - CREATE
function criar_utilizador(string $username, string $password, string $nome, string $email, string $telemovel, int $id_plano): bool {
    $hash = password_hash($password, PASSWORD_BCRYPT);
    
    // Agora o SQL já inclui o campo telemovel
    $stmt = get_db()->prepare(
        'INSERT INTO utilizador (username, password, nome, email, telemovel, id_plano) VALUES (?, ?, ?, ?, ?, ?)'
    );
    
    return $stmt->execute([$username, $hash, $nome, $email, $telemovel, $id_plano]);
}

// R - READ (Por Username)
function get_utilizador_by_username(string $username): array|false {
    $stmt = get_db()->prepare('SELECT * FROM utilizador WHERE username = ?');
    $stmt->execute([$username]);
    return $stmt->fetch();
}

// R - READ (Por ID)
function get_utilizador_by_id(int $id): array|false {
    $stmt = get_db()->prepare('SELECT * FROM utilizador WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// U - UPDATE
function atualizar_utilizador(int $id, string $nome, string $email, ?string $foto): bool {
    $stmt = get_db()->prepare('UPDATE utilizador SET nome = ?, email = ?, foto = ? WHERE id = ?');
    return $stmt->execute([$nome, $email, $foto, $id]);
}

// D - DELETE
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

// ==========================================
// MODALIDADES:
// ==========================================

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

// Aproveita e adiciona também esta função nova, que vai ser usada na Homepage:
function get_modalidades_destaque(): array {
    return get_db()->query('SELECT * FROM modalidade WHERE destaque = 1 ORDER BY nome LIMIT 3')->fetchAll();
}

function apagar_modalidade(int $id): bool {
    // Nota: Como usas PRAGMA foreign_keys = ON, se tentares apagar uma modalidade
    // que já está associada a uma aula ativa, o SQLite vai bloquear automaticamente
    // para proteger a integridade dos dados!
    $stmt = get_db()->prepare('DELETE FROM modalidade WHERE id = ?');
    return $stmt->execute([$id]);
}

// ==========================================
// AULAS:
// ==========================================

function get_aulas(): array {
    return get_db()->query('
        SELECT aula.*, modalidade.nome AS modalidade, instrutor.nome AS instrutor
        FROM aula
        LEFT JOIN modalidade ON aula.id_modalidade = modalidade.id
        LEFT JOIN instrutor  ON aula.id_instrutor  = instrutor.id
        ORDER BY dia_semana, hora_inicio
    ')->fetchAll();
}

function get_aulas_por_dia(string $dia): array {
    $stmt = get_db()->prepare('
        SELECT aula.*, modalidade.nome AS modalidade, instrutor.nome AS instrutor
        FROM aula
        LEFT JOIN modalidade ON aula.id_modalidade = modalidade.id
        LEFT JOIN instrutor  ON aula.id_instrutor  = instrutor.id
        WHERE aula.dia_semana = ?
        ORDER BY hora_inicio
    ');
    $stmt->execute([$dia]);
    return $stmt->fetchAll();
}

function contar_inscritos(int $id_aula): int {
    $stmt = get_db()->prepare('SELECT COUNT(*) FROM inscricao WHERE id_aula = ?');
    $stmt->execute([$id_aula]);
    return (int) $stmt->fetchColumn();
}

// ==========================================
// INSCRIÇÕES:
// ==========================================

function get_inscricoes_utilizador(int $id_utilizador): array {
    $stmt = get_db()->prepare('
        SELECT inscricao.*, modalidade.nome AS modalidade, aula.dia_semana, aula.hora_inicio
        FROM inscricao
        JOIN aula       ON inscricao.id_aula       = aula.id
        JOIN modalidade ON aula.id_modalidade       = modalidade.id
        WHERE inscricao.id_utilizador = ?
        ORDER BY aula.dia_semana, aula.hora_inicio
    ');
    $stmt->execute([$id_utilizador]);
    return $stmt->fetchAll();
}

function inscrever_em_aula(int $id_utilizador, int $id_aula): bool {
    $stmt = get_db()->prepare('SELECT capacidade_max FROM aula WHERE id = ?');
    $stmt->execute([$id_aula]);
    $aula = $stmt->fetch();
    if (!$aula || contar_inscritos($id_aula) >= $aula['capacidade_max']) {
        return false;
    }
    $stmt = get_db()->prepare('INSERT OR IGNORE INTO inscricao (id_utilizador, id_aula) VALUES (?, ?)');
    return $stmt->execute([$id_utilizador, $id_aula]);
}

function cancelar_inscricao(int $id_utilizador, int $id_aula): bool {
    $stmt = get_db()->prepare('DELETE FROM inscricao WHERE id_utilizador = ? AND id_aula = ?');
    return $stmt->execute([$id_utilizador, $id_aula]);
}

// ==========================================
// PLANOS:
// ==========================================

function get_planos(): array {
    return get_db()->query('SELECT * FROM plano ORDER BY preco_mensal')->fetchAll();
}

// ==============================================================================
// GESTÃO DE PLANOS (PAINEL ADMIN)
// ==============================================================================

// 1. Atualizar o nome e o preço mensal de um plano existente
function atualizar_plano(int $id, string $nome, float $preco_mensal): bool {
    $stmt = get_db()->prepare('UPDATE plano SET nome = ?, preco_mensal = ? WHERE id = ?');
    return $stmt->execute([$nome, $preco_mensal, $id]);
}

// 2. Obter todos os sócios e associar o respetivo nome do plano e preço ativo
function get_socios_com_planos(): array {
    try {
        return get_db()->query('
            SELECT u.id, u.nome, u.email, u.telemovel, p.nome AS nome_plano, p.preco_mensal
            FROM utilizador u
            LEFT JOIN plano p ON u.id_plano = p.id
            WHERE u.is_admin = 0
            ORDER BY u.nome ASC
        ')->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// ==============================================================================
// GESTÃO AVANÇADA DE PLANOS (INCLUINDO CARACTERÍSTICAS)
// ==============================================================================

// Garante que a coluna 'descricao' existe na tabela 'plano' sem estragar os teus dados
function verificar_e_criar_coluna_descricao() {
    $db = get_db();
    try {
        $db->query("SELECT descricao FROM plano LIMIT 1");
    } catch (Exception $e) {
        try {
            $db->exec("ALTER TABLE plano ADD COLUMN descricao TEXT DEFAULT ''");
            
            // Popula os planos com os detalhes originais separados por ponto e vírgula (;)
            $db->exec("UPDATE plano SET descricao = 'Acesso à sala de musculação;Horário restrito (até às 17h);Balneários e cacifos diários;Acesso à app do ginásio' WHERE id = 1");
            $db->exec("UPDATE plano SET descricao = 'Horário livre;Acesso à sala de musculação;Acesso a todas as aulas de grupo;Avaliação física mensal' WHERE id = 2");
            $db->exec("UPDATE plano SET descricao = 'Tudo o que o Plano Base inclui;1 Treino Personalizado por semana;Acesso ao SPA e Sauna;Toalhas incluídas' WHERE id = 3");
        } catch (Exception $ex) {
            // Falha segura em caso de execução simultânea
        }
    }
}

// Procura os planos incluindo a nova coluna de descrição
function get_planos_completo(): array {
    verificar_e_criar_coluna_descricao();
    return get_db()->query('SELECT id, nome, preco_mensal, descricao FROM plano ORDER BY id ASC')->fetchAll();
}

// Atualiza o nome, o preço e as características de um plano
function atualizar_plano_completo(int $id, string $nome, float $preco_mensal, string $descricao): bool {
    verificar_e_criar_coluna_descricao();
    $stmt = get_db()->prepare('UPDATE plano SET nome = ?, preco_mensal = ?, descricao = ? WHERE id = ?');
    return $stmt->execute([$nome, $preco_mensal, $descricao, $id]);
}