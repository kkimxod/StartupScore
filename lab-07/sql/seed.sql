-- Демонстрационные данные (is_demo = 1). Баллы рассчитаны по формуле S = sum(w*r), риск инвертирован.
USE startupscore;

INSERT INTO categories (id, name) VALUES
(1, 'FinTech'),
(2, 'EdTech'),
(3, 'HealthTech'),
(4, 'AI'),
(5, 'SaaS'),
(6, 'E-commerce'),
(7, 'Cybersecurity');

INSERT INTO startups (id, category_id, name, description, founded_year, website, is_demo) VALUES
(1, 1, 'PayNova', 'Платёжный шлюз для малого бизнеса с антифрод-скорингом.', 2021, 'https://paynova.example', 1),
(2, 2, 'LearnWave', 'Платформа адаптивного обучения программированию для школ.', 2020, 'https://learnwave.example', 1),
(3, 3, 'MediSense', 'Носимые датчики и сервис удалённого мониторинга пациентов.', 2019, 'https://medisense.example', 1),
(4, 4, 'NeuroDesk', 'Ассистент для службы поддержки на основе больших языковых моделей.', 2022, 'https://neurodesk.example', 1),
(5, 5, 'CloudLedger', 'Облачная бухгалтерия и сверка счетов для IT-компаний.', 2018, 'https://cloudledger.example', 1),
(6, 6, 'ShopFlow', 'Конструктор интернет-магазинов с автоматизацией логистики.', 2020, 'https://shopflow.example', 1),
(7, 7, 'CyberShield', 'Платформа обнаружения аномалий в корпоративных сетях.', 2021, 'https://cybershield.example', 1),
(8, 1, 'CreditPulse', 'Скоринг заёмщиков по альтернативным данным.', 2022, 'https://creditpulse.example', 1),
(9, 2, 'TutorAI', 'ИИ-репетитор по математике с персональными планами.', 2023, 'https://tutorai.example', 1),
(10, 3, 'VitaTrack', 'Приложение для персональных планов питания и анализа крови.', 2023, 'https://vitatrack.example', 1);

INSERT INTO evaluations (startup_id, financial, market, team, innovation, competitiveness, scalability, risk, score, rating) VALUES
(1, 78, 82, 70, 68, 64, 80, 35, 74.25, 'B'),
(2, 62, 74, 66, 58, 55, 72, 40, 64.60, 'C'),
(3, 58, 80, 84, 86, 60, 64, 55, 70.65, 'B'),
(4, 54, 88, 76, 92, 58, 85, 50, 73.10, 'B'),
(5, 86, 70, 72, 56, 68, 78, 28, 72.90, 'B'),
(6, 70, 66, 60, 50, 48, 74, 45, 62.15, 'C'),
(7, 66, 84, 82, 80, 72, 70, 38, 74.90, 'B'),
(8, 52, 76, 64, 72, 50, 68, 62, 62.30, 'C'),
(9, 40, 72, 58, 78, 46, 70, 66, 58.10, 'C'),
(10, 36, 64, 52, 60, 42, 58, 70, 50.10, 'C');

-- Демо-пользователи. Пароль администратора: admin123, обычного: user1234.
-- В базе лежат только хеши, поэтому в SQL записаны уже готовые значения.
INSERT INTO users (name, email, password_hash, role) VALUES
('Администратор', 'admin@startupscore.test', '$2y$10$I5izHeAcigGlRv66OyCwjuKOFhg.i0Z8tvTGMVSxkCIVUuqTYA2iu', 'admin'),
('Иван Пользователь', 'user@startupscore.test', '$2y$10$Kh0DeTTge8jMKs/wP4w3VuwAyF7oBAtUzDJ/WIwp9qZsug4DnuLgu', 'user');


-- Демонстрационные отзывы (появятся, если есть пользователь 1).
INSERT IGNORE INTO reviews (startup_id, user_id, rating, text)
SELECT s.id, u.id, 5, 'Сильная команда и понятная бизнес-модель, рекомендую присмотреться.'
FROM startups s JOIN users u ON u.id = 1 WHERE s.id = 1 LIMIT 1;
INSERT IGNORE INTO reviews (startup_id, user_id, rating, text)
SELECT s.id, u.id, 4, 'Хороший продукт, но рынок очень конкурентный.'
FROM startups s JOIN users u ON u.id = 1 WHERE s.id = 2 LIMIT 1;
