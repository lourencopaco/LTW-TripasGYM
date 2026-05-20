PRAGMA foreign_keys = ON;

-- ─────────────────────────────────────────
-- PLANOS DE SUBSCRIÇÃO
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS plano (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nome        TEXT    NOT NULL UNIQUE,          -- ex: "Low Cost", "Premium"
    preco_mensal REAL   NOT NULL,
    descricao   TEXT
);

-- ─────────────────────────────────────────
-- UTILIZADORES (SÓCIOS + ADMINS)
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS utilizador (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    username     TEXT    NOT NULL UNIQUE,
    password     TEXT    NOT NULL,                -- hash bcrypt / password_hash()
    nome         TEXT    NOT NULL,
    email        TEXT    NOT NULL UNIQUE,
    telemovel    TEXT,
    data_nasc    TEXT,                            -- formato ISO: YYYY-MM-DD
    tipo         TEXT    NOT NULL DEFAULT 'socio' CHECK(tipo IN ('socio','admin')),
    id_plano     INTEGER REFERENCES plano(id) ON DELETE SET NULL,
    data_registo TEXT    NOT NULL DEFAULT (date('now'))
);

-- ─────────────────────────────────────────
-- MODALIDADES (CYCLING, HIIT, ZUMBA…)
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS modalidade (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    nome      TEXT    NOT NULL UNIQUE,
    descricao TEXT,
    imagem    TEXT                                -- caminho ex: assets/images/classes/hiit.png
);

-- ─────────────────────────────────────────
-- INSTRUTORES
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS instrutor (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    nome      TEXT    NOT NULL,
    email     TEXT    UNIQUE,
    foto      TEXT
);

-- ─────────────────────────────────────────
-- AULAS (SESSÕES COM HORÁRIO)
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS aula (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    id_modalidade  INTEGER NOT NULL REFERENCES modalidade(id) ON DELETE CASCADE,
    id_instrutor   INTEGER REFERENCES instrutor(id) ON DELETE SET NULL,
    dia_semana     TEXT    NOT NULL CHECK(dia_semana IN ('Segunda','Terça','Quarta','Quinta','Sexta','Sábado','Domingo')),
    hora_inicio    TEXT    NOT NULL,              -- formato HH:MM
    duracao_min    INTEGER NOT NULL DEFAULT 60,
    capacidade_max INTEGER NOT NULL DEFAULT 20
);

-- ─────────────────────────────────────────
-- INSCRIÇÕES DE SÓCIOS EM AULAS
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS inscricao (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilizador  INTEGER NOT NULL REFERENCES utilizador(id) ON DELETE CASCADE,
    id_aula        INTEGER NOT NULL REFERENCES aula(id) ON DELETE CASCADE,
    data_inscricao TEXT    NOT NULL DEFAULT (date('now')),
    UNIQUE(id_utilizador, id_aula)               -- sem inscrições duplicadas
);

-- ─────────────────────────────────────────
-- MENSAGENS DE CONTACTO
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS mensagem_contacto (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nome        TEXT    NOT NULL,
    email       TEXT    NOT NULL,
    assunto     TEXT,
    mensagem    TEXT    NOT NULL,
    data_envio  TEXT    NOT NULL DEFAULT (datetime('now', 'localtime')),
    lida        INTEGER NOT NULL DEFAULT 0 -- 0 para não lida, 1 para lida
);


-- ═════════════════════════════════════════
-- DADOS DE EXEMPLO
-- ═════════════════════════════════════════

INSERT INTO plano (nome, preco_mensal, descricao) VALUES
    ('Low Cost',  19.99, 'Acesso ao ginásio em horas de menor afluência'),
    ('Standard',  29.99, 'Acesso ilimitado ao ginásio'),
    ('Premium',   49.99, 'Acesso ilimitado + aulas de grupo incluídas');

-- password de exemplo: "admin123" (em produção usa password_hash())
INSERT INTO utilizador (username, password, nome, email, tipo) VALUES
    ('admin', '$2y$10$exampleHashHere', 'Administrador', 'admin@tripasgym.pt', 'admin');

INSERT INTO utilizador (username, password, nome, email, telemovel, tipo, id_plano) VALUES
    ('joao.silva',  'hash_aqui', 'João Silva',  'joao@email.com',  '912000001', 'socio', 3),
    ('ana.costa',   'hash_aqui', 'Ana Costa',   'ana@email.com',   '912000002', 'socio', 2),
    ('rui.mendes',  'hash_aqui', 'Rui Mendes',  'rui@email.com',   '912000003', 'socio', 1);

INSERT INTO modalidade (nome, descricao, imagem) VALUES
    ('Cycling',  'Aula de ciclismo indoor de alta intensidade',        'assets/images/classes/cycling.png'),
    ('HIIT',     'High Intensity Interval Training — queima calorias', 'assets/images/classes/HIIT.png'),
    ('Zumba',    'Dança fitness ao ritmo latino',                      'assets/images/classes/zumba.png'),
    ('CrossFit', 'Treino funcional de alta intensidade',               'assets/images/classes/crossfit.png'),
    ('Pilates',  'Fortalecimento e flexibilidade',                     'assets/images/classes/pilates.png');

INSERT INTO instrutor (nome, email) VALUES
    ('Marta Rodrigues', 'marta@tripasgym.pt'),
    ('Carlos Fonseca',  'carlos@tripasgym.pt'),
    ('Sofia Lima',      'sofia@tripasgym.pt');

INSERT INTO aula (id_modalidade, id_instrutor, dia_semana, hora_inicio, duracao_min, capacidade_max) VALUES
    (2, 1, 'Segunda', '18:00', 60, 15),   -- HIIT à Segunda
    (3, 3, 'Segunda', '19:00', 60, 20),   -- Zumba à Segunda
    (3, 3, 'Quarta',  '18:00', 60, 20),   -- Zumba à Quarta
    (3, 3, 'Quarta',  '19:00', 60, 20),   -- Zumba à Quarta
    (3, 3, 'Sexta',   '18:00', 60, 20),   -- Zumba à Sexta
    (1, 2, 'Terça',   '07:00', 45, 12),   -- Cycling à Terça
    (5, 1, 'Quinta',  '10:00', 60, 10);   -- Pilates à Quinta

INSERT INTO inscricao (id_utilizador, id_aula) VALUES
    (2, 1), (2, 3),   -- João está no HIIT e Zumba
    (3, 3), (3, 7);   -- Ana está na Zumba e Pilates

