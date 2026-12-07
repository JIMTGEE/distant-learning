<?php
return [
    'name' => $_ENV['APP_NAME'] ?? 'Distant Learning',
    'env'  => $_ENV['APP_ENV'] ?? 'production',
    'url'  => rtrim($_ENV['APP_URL'] ?? $_ENV['RENDER_EXTERNAL_URL'] ?? '', '/'),
    'db'   => [
        'url'    => $_ENV['DATABASE_URL'] ?? '',
        'host'   => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port'   => $_ENV['DB_PORT'] ?? '5432',
        'name'   => $_ENV['DB_NAME'] ?? 'postgres',
        'user'   => $_ENV['DB_USER'] ?? 'postgres',
        'pass'   => $_ENV['DB_PASS'] ?? '',
        'sslmode'=> $_ENV['DB_SSLMODE'] ?? 'require',
    ],
    // Navigation: key => [label, emoji, file, who sees it: all | auth | admin]
    'nav' => [
        'home'       => ['Home',         '🏠', 'index.php',      'all'],
        'learn'      => ['Learn',        '📚', 'learn.php',      'all'],
        'tutor'      => ['AI Tutor',     '🤖', 'tutor.php',      'auth'],
        'games'      => ['Games',        '🎮', 'games.php',      'all'],
        'community'  => ['Community',    '👥', 'community.php',  'auth'],
        'live'       => ['Live Classes', '🎥', 'live.php',       'auth'],
        'challenges' => ['Challenges',   '🏆', 'challenges.php', 'all'],
        'profile'    => ['Profile',      '👤', 'profile.php',    'auth'],
        'admin'      => ['Admin',        '🛡️', 'admin.php',      'admin'],
    ],
];
