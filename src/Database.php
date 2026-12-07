<?php
final class Database {
    private static ?PDO $pdo = null;

    public static function pdo(): PDO {
        if (self::$pdo === null) {
            $c = config('db');
            $url = $c['url'] ?? '';

            if ($url !== '') {
                $parts = parse_url($url);
                if ($parts === false || empty($parts['host']) || empty($parts['path'])) {
                    throw new RuntimeException('DATABASE_URL must be a valid PostgreSQL connection URL.');
                }
                parse_str($parts['query'] ?? '', $query);
                $host = $parts['host'];
                $port = $parts['port'] ?? 5432;
                $name = ltrim($parts['path'], '/');
                $user = rawurldecode($parts['user'] ?? '');
                $pass = rawurldecode($parts['pass'] ?? '');
                $sslmode = $query['sslmode'] ?? 'require';
            } else {
                $host = $c['host'];
                $port = $c['port'];
                $name = $c['name'];
                $user = $c['user'];
                $pass = $c['pass'];
                $sslmode = $c['sslmode'];
            }

            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s;sslmode=%s', $host, $port, $name, $sslmode);
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    public static function all(string $sql, array $p = []): array { $s = self::pdo()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
    public static function one(string $sql, array $p = []): ?array { $s = self::pdo()->prepare($sql); $s->execute($p); return $s->fetch() ?: null; }
}
