CREATE DATABASE IF NOT EXISTS tripasgym;
USE tripasgym;

CREATE TABLE IF NOT EXISTS planos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    preco DECIMAL(5,2) NOT NULL,
    descricao TEXT
);

CREATE TABLE IF NOT EXISTS utilizadores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    id_plano INT, 
    nivel INT DEFAULT 0, 
    foto TEXT,
    data_registo TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_plano) REFERENCES planos(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS aulas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(50) NOT NULL,
    descricao TEXT,
    instrutor VARCHAR(50),
    capacidade_max INT DEFAULT 20
);

CREATE TABLE IF NOT EXISTS horarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_aula INT,
    dia_semana VARCHAR(20) NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fim TIME NOT NULL,
    FOREIGN KEY (id_aula) REFERENCES aulas(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS inscricoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_utilizador INT,
    id_aula INT,
    data_inscricao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilizador) REFERENCES utilizadores(id) ON DELETE CASCADE,
    FOREIGN KEY (id_aula) REFERENCES aulas(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS mensagens_contacto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    assunto VARCHAR(150),
    mensagem TEXT NOT NULL,
    lida BOOLEAN DEFAULT FALSE,
    data_envio TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


INSERT INTO planos (nome, preco, descricao) VALUES 
('Livre-Trânsito', 35.00, 'Acesso total a todas as aulas e máquinas.'),
('Fim de Semana', 20.00, 'Acesso apenas Sábado e Domingo.'),
('Aulas de Grupo', 25.00, 'Acesso exclusivo ao mapa de aulas.');

INSERT INTO utilizadores (nome, email, password, id_plano, nivel) VALUES 
('Admin Tripas', 'admin@tripasgym.pt', 'admin123', NULL, 1),
('Gonçalo Estudante', 'goncalo@email.com', 'cliente123', 1, 0);

INSERT INTO aulas (titulo, descricao, instrutor) VALUES 
('Cross Training', 'Treino de alta intensidade.', 'Ricardo Jorge'),
('Yoga', 'Mobilidade e respiração.', 'Ana Sofia');

INSERT INTO horarios (id_aula, dia_semana, hora_inicio, hora_fim) VALUES 
(1, 'Segunda', '18:00:00', '19:00:00'),
(2, 'Quarta', '08:00:00', '09:00:00');