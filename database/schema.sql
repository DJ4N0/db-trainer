CREATE DATABASE IF NOT EXISTS db_trainer;
USE db_trainer;

-- Tabella utenti
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Tabella corsi
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    total_days INT DEFAULT 10,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabella moduli/giorni
CREATE TABLE modules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT,
    day_number INT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    content TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (course_id) REFERENCES courses(id),
    UNIQUE KEY unique_course_day (course_id, day_number)
);

-- Tabella tipi di esercizi
CREATE TABLE exercise_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    template_file VARCHAR(255) NOT NULL,
    description TEXT
);

-- Tabella esercizi
CREATE TABLE exercises (
    id INT AUTO_INCREMENT PRIMARY KEY,
    module_id INT,
    exercise_type_id INT,
    title VARCHAR(255) NOT NULL,
    question TEXT NOT NULL,
    data JSON, -- Dati specifici per il tipo di esercizio
    solution TEXT,
    points INT DEFAULT 10,
    difficulty ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (module_id) REFERENCES modules(id),
    FOREIGN KEY (exercise_type_id) REFERENCES exercise_types(id)
);

-- Tabella progressi utente
CREATE TABLE user_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    module_id INT,
    exercise_id INT,
    completed BOOLEAN DEFAULT FALSE,
    score INT DEFAULT 0,
    attempts INT DEFAULT 0,
    last_attempt TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (module_id) REFERENCES modules(id),
    FOREIGN KEY (exercise_id) REFERENCES exercises(id),
    UNIQUE KEY unique_user_exercise (user_id, exercise_id)
);

-- Tabella risposte utente
CREATE TABLE user_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    exercise_id INT,
    answer_data JSON,
    is_correct BOOLEAN,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (exercise_id) REFERENCES exercises(id)
);

-- Inserimento dati iniziali
INSERT INTO courses (title, description, total_days) VALUES 
('Database Relazionali - Percorso Completo', 'Dal modello relazionale a SQL avanzato in 10 giorni', 10);

INSERT INTO exercise_types (name, template_file, description) VALUES 
('multiple_choice', 'multiple_choice.php', 'Quiz a scelta multipla'),
('true_false', 'true_false.php', 'Vero o falso'),
('matching', 'matching.php', 'Abbinamento elementi'),
('sql_query', 'sql_query.php', 'Esecuzione query SQL'),
('code_analysis', 'code_analysis.php', 'Analisi di codice'),
('fill_blank', 'fill_blank.php', 'Completamento testo');

-- Inserimento moduli per il corso
INSERT INTO modules (course_id, day_number, title, description) VALUES
(1, 1, 'Modello Relazionale', 'Concetti fondamentali del modello relazionale'),
(1, 2, 'Algebra Relazionale', 'Operatori e operazioni dell''algebra relazionale'),
(1, 3, 'SQL Fondamentale', 'DDL e DML di base'),
(1, 4, 'SQL Avanzato', 'Query complesse e funzioni'),
(1, 5, 'Normalizzazione', 'Forme normali e dipendenze funzionali'),
(1, 6, 'Modello E-R', 'Entity-Relationship e UML'),
(1, 7, 'Indicizzazione', 'B-tree, Hashing e indici'),
(1, 8, 'Transazioni', 'ACID e controllo concorrenza'),
(1, 9, 'Tecnologie Avanzate', 'XML, ODBC/JDBC, OODB'),
(1, 10, 'Progetto Finale', 'Applicazione completa dei concetti appresi');

