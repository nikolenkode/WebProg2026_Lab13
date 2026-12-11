CREATE TABLE student_groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(12) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fio VARCHAR(60) NOT NULL,
    group_id INT NOT NULL,
    UNIQUE (fio, group_id),
    FOREIGN KEY (group_id) REFERENCES student_groups(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    image_path VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE questions (
    code VARCHAR(10) PRIMARY KEY,
    title VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE answers (
    attempt_id INT NOT NULL,
    question_code VARCHAR(10) NOT NULL,
    value VARCHAR(500) NOT NULL,
    PRIMARY KEY (attempt_id, question_code, value),
    FOREIGN KEY (attempt_id) REFERENCES attempts(id),
    FOREIGN KEY (question_code) REFERENCES questions(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
