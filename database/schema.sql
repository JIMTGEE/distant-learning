-- Distant Learning — MySQL 8 / MariaDB 10.6+
-- mysql -u root -p distant_learning < database/schema.sql
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------- Accounts ----------
CREATE TABLE users (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email            VARCHAR(190) NOT NULL UNIQUE,
  password_hash    VARCHAR(255) NOT NULL,
  role             ENUM('learner','mentor','admin') NOT NULL DEFAULT 'learner',
  date_of_birth    DATE NOT NULL,
  guardian_email   VARCHAR(190) NULL,
  consent_status   ENUM('not_required','pending','granted') NOT NULL DEFAULT 'not_required', -- under-13 needs guardian consent
  status           ENUM('active','suspended') NOT NULL DEFAULT 'active',
  last_login_at    DATETIME NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE profiles (
  user_id        BIGINT UNSIGNED PRIMARY KEY,
  display_name   VARCHAR(80) NOT NULL,
  avatar         VARCHAR(16) NOT NULL DEFAULT '🦁',
  theme          VARCHAR(20) NOT NULL DEFAULT 'lagoon',
  bio            VARCHAR(280) NULL,
  country        VARCHAR(80) NULL,
  reading_level  ENUM('child','teen','adult_beginner') NOT NULL DEFAULT 'child', -- drives AI tutor tone
  points         INT UNSIGNED NOT NULL DEFAULT 0,
  level_id       TINYINT UNSIGNED NOT NULL DEFAULT 1,
  chat_enabled   TINYINT(1) NOT NULL DEFAULT 0,  -- off until safety rules are met
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Learning catalogue ----------
CREATE TABLE subjects (               -- "French", "Coding" … the interest a learner picks
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug        VARCHAR(60) NOT NULL UNIQUE,
  name        VARCHAR(80) NOT NULL,
  emoji       VARCHAR(16) NOT NULL DEFAULT '📘',
  category    ENUM('language','stem','creative','life_skills') NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  sort_order  SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE user_interests (
  user_id     BIGINT UNSIGNED NOT NULL,
  subject_id  INT UNSIGNED NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, subject_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE courses (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_id   INT UNSIGNED NOT NULL,
  creator_id   BIGINT UNSIGNED NULL,           -- NULL = platform course; set later for Creator Courses
  title        VARCHAR(160) NOT NULL,
  summary      VARCHAR(400) NULL,
  difficulty   ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
  age_band     ENUM('3-6','6-9','9-12','12-15','15+','all') NOT NULL DEFAULT 'all',
  status       ENUM('draft','review','published') NOT NULL DEFAULT 'draft',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (subject_id) REFERENCES subjects(id),
  FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (subject_id, status)
) ENGINE=InnoDB;

CREATE TABLE lessons (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id     INT UNSIGNED NOT NULL,
  position      SMALLINT UNSIGNED NOT NULL,
  title         VARCHAR(160) NOT NULL,
  kind          ENUM('reading','video','activity','quiz','project') NOT NULL DEFAULT 'reading',
  body          MEDIUMTEXT NULL,
  video_url     VARCHAR(255) NULL,
  quiz_json     JSON NULL,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  UNIQUE (course_id, position)
) ENGINE=InnoDB;

CREATE TABLE enrollments (
  user_id      BIGINT UNSIGNED NOT NULL,
  course_id    INT UNSIGNED NOT NULL,
  enrolled_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  PRIMARY KEY (user_id, course_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE lesson_progress (
  user_id      BIGINT UNSIGNED NOT NULL,
  lesson_id    INT UNSIGNED NOT NULL,
  score        TINYINT UNSIGNED NULL,
  completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, lesson_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Community & live ----------
CREATE TABLE study_groups (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_id  INT UNSIGNED NOT NULL,
  name        VARCHAR(120) NOT NULL,
  description VARCHAR(300) NULL,
  age_band    ENUM('3-6','6-9','9-12','12-15','15+','all') NOT NULL DEFAULT 'all', -- groups never mix young kids with adults
  created_by  BIGINT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (subject_id) REFERENCES subjects(id),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE study_group_members (
  group_id   INT UNSIGNED NOT NULL,
  user_id    BIGINT UNSIGNED NOT NULL,
  role       ENUM('member','moderator') NOT NULL DEFAULT 'member',
  joined_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (group_id, user_id),
  FOREIGN KEY (group_id) REFERENCES study_groups(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE messages (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_id     INT UNSIGNED NULL,               -- group message, or…
  recipient_id BIGINT UNSIGNED NULL,            -- …direct message between accepted friends
  sender_id    BIGINT UNSIGNED NOT NULL,
  body         VARCHAR(1000) NOT NULL,
  is_flagged   TINYINT(1) NOT NULL DEFAULT 0,   -- for moderation queue
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (group_id) REFERENCES study_groups(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (group_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE video_rooms (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  group_id     INT UNSIGNED NULL,
  host_id      BIGINT UNSIGNED NOT NULL,
  title        VARCHAR(160) NOT NULL,
  kind         ENUM('study_room','live_class') NOT NULL DEFAULT 'study_room',
  provider_ref VARCHAR(190) NULL,              -- room id at your video provider
  starts_at    DATETIME NULL,
  ends_at      DATETIME NULL,
  FOREIGN KEY (group_id) REFERENCES study_groups(id) ON DELETE SET NULL,
  FOREIGN KEY (host_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE friendships (
  requester_id BIGINT UNSIGNED NOT NULL,
  addressee_id BIGINT UNSIGNED NOT NULL,
  status       ENUM('pending','accepted','blocked') NOT NULL DEFAULT 'pending',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (requester_id, addressee_id),
  FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (addressee_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Games ----------
CREATE TABLE games (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_id  INT UNSIGNED NULL,
  slug        VARCHAR(60) NOT NULL UNIQUE,
  title       VARCHAR(120) NOT NULL,
  description VARCHAR(300) NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE game_scores (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  game_id    INT UNSIGNED NOT NULL,
  user_id    BIGINT UNSIGNED NOT NULL,
  score      INT NOT NULL,
  played_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (game_id, score)
) ENGINE=InnoDB;

-- ---------- AI tutor ----------
CREATE TABLE ai_conversations (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     BIGINT UNSIGNED NOT NULL,
  subject_id  INT UNSIGNED NULL,
  title       VARCHAR(160) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE ai_messages (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id  BIGINT UNSIGNED NOT NULL,
  role             ENUM('user','assistant') NOT NULL,
  content          MEDIUMTEXT NOT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (conversation_id) REFERENCES ai_conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Challenges & rewards ----------
CREATE TABLE levels (
  id          TINYINT UNSIGNED PRIMARY KEY,
  name        VARCHAR(40) NOT NULL,
  min_points  INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE badges (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug        VARCHAR(60) NOT NULL UNIQUE,
  name        VARCHAR(80) NOT NULL,
  emoji       VARCHAR(16) NOT NULL,
  description VARCHAR(200) NULL
) ENGINE=InnoDB;

CREATE TABLE learning_challenges (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_id    INT UNSIGNED NULL,
  title         VARCHAR(160) NOT NULL,
  description   VARCHAR(500) NULL,
  reward_points INT UNSIGNED NOT NULL DEFAULT 100,
  badge_id      INT UNSIGNED NULL,
  starts_on     DATE NOT NULL,
  ends_on       DATE NOT NULL,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
  FOREIGN KEY (badge_id) REFERENCES badges(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE challenge_submissions (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  challenge_id  INT UNSIGNED NOT NULL,
  user_id       BIGINT UNSIGNED NOT NULL,
  content       TEXT NULL,
  status        ENUM('submitted','approved','rejected') NOT NULL DEFAULT 'submitted',
  submitted_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (challenge_id, user_id),
  FOREIGN KEY (challenge_id) REFERENCES learning_challenges(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE user_badges (
  user_id    BIGINT UNSIGNED NOT NULL,
  badge_id   INT UNSIGNED NOT NULL,
  earned_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, badge_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (badge_id) REFERENCES badges(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE achievements (            -- points ledger: every point has a reason
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    BIGINT UNSIGNED NOT NULL,
  source     ENUM('lesson','game','challenge','streak','other') NOT NULL,
  source_id  BIGINT UNSIGNED NULL,
  points     INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (user_id, created_at)
) ENGINE=InnoDB;

-- ---------- Platform ----------
CREATE TABLE notifications (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    BIGINT UNSIGNED NOT NULL,
  type       VARCHAR(40) NOT NULL,
  message    VARCHAR(300) NOT NULL,
  link       VARCHAR(255) NULL,
  read_at    DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (user_id, read_at)
) ENGINE=InnoDB;

CREATE TABLE activity_logs (           -- feeds the admin monitor
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     BIGINT UNSIGNED NULL,
  category    ENUM('auth','course','game','chat','ai','profile','safety') NOT NULL,
  description VARCHAR(300) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (created_at), INDEX (category)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Seed data (no accounts; create admin with bin/create-admin.php) ----------
INSERT INTO levels (id, name, min_points) VALUES
 (1,'Learner',0),(2,'Explorer',200),(3,'Scholar',600),(4,'Innovator',1500),(5,'Master',3500);

INSERT INTO subjects (slug,name,emoji,category,sort_order) VALUES
 ('french','French','🇫🇷','language',1),('spanish','Spanish','🇪🇸','language',2),('english','English','📖','language',3),
 ('mathematics','Mathematics','🧮','stem',4),('science','Science','🔬','stem',5),('coding','Coding','💻','stem',6),
 ('robotics','Robotics','🤖','stem',7),('ai-basics','AI Basics','🧠','stem',8),
 ('graphic-design','Graphic Design','🎨','creative',9),('music','Music','🎵','creative',10),
 ('photography','Photography','📷','creative',11),('public-speaking','Public Speaking','🎤','life_skills',12);

INSERT INTO badges (slug,name,emoji,description) VALUES
 ('french-star','French Star','⭐','Finished a French challenge'),
 ('science-explorer','Science Explorer','🔭','Finished a science challenge'),
 ('coding-champion','Coding Champion','🏆','Built a project in Coding'),
 ('math-master','Math Master','🧮','Top score in a math game'),
 ('creator','Creator Badge','🛠️','Published something you made');
