CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

INSERT INTO users (username, password) VALUES ('admin', '$2y$12$8/x47Ooy8DfakZAEeSBSuOGPCCVIYHS0zgG7XuRCVgX77Vxf4OSF2');
-- Ganti $2y$10$examplehashpassword dengan hasil password_hash('admin', PASSWORD_DEFAULT)
