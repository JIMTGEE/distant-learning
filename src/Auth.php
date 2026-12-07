<?php
final class Auth {
    public static function id(): ?int { return $_SESSION['uid'] ?? null; }
    public static function check(): bool { return self::id() !== null; }

    public static function user(): ?array {
        static $cache = null;
        if ($cache === null && self::check()) {
            $cache = Database::one(
                "SELECT u.id,u.email,u.role,p.display_name,p.avatar,p.theme,p.points,p.level_id
                   FROM users u JOIN profiles p ON p.user_id=u.id WHERE u.id=? AND u.status='active'",
                [self::id()]
            );
            if (!$cache) self::logout();
        }
        return $cache;
    }
    public static function isAdmin(): bool { return (self::user()['role'] ?? '') === 'admin'; }

    /** @return string|null error message, or null on success */
    public static function attempt(string $email, string $password): ?string {
        $u = Database::one('SELECT * FROM users WHERE email=?', [strtolower(trim($email))]);
        if (!$u || !password_verify($password, $u['password_hash'])) return 'Email or password is not correct.';
        if ($u['status'] !== 'active') return 'This account is paused. Contact support.';
        if ($u['consent_status'] === 'pending') return 'A parent or guardian still needs to approve this account.';
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        Database::pdo()->prepare('UPDATE users SET last_login_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$u['id']]);
        log_activity('auth', 'Signed in', (int)$u['id']);
        return null;
    }

    /** @return string|null error message, 'PENDING' when guardian approval is needed, or null on success */
    public static function register(array $d): ?string {
        $email = strtolower(trim($d['email'] ?? ''));
        $name  = trim($d['name'] ?? '');
        $pass  = $d['password'] ?? '';
        $guard = strtolower(trim($d['guardian_email'] ?? ''));
        try { $dob = new DateTimeImmutable($d['dob'] ?? ''); } catch (Throwable) { return 'Enter a valid date of birth.'; }
        $today = new DateTimeImmutable('today');
        $age = $dob->diff($today)->y;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Enter a valid email address.';
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) return 'Enter a name between 2 and 80 characters.';
        if (strlen($pass) < 8) return 'Use a password with at least 8 characters.';
        if ($dob > $today || $age > 110) return 'Enter a valid date of birth.';
        if ($age < 13 && !filter_var($guard, FILTER_VALIDATE_EMAIL)) return 'Learners under 13 need a parent or guardian email.';
        if (Database::one('SELECT id FROM users WHERE email=?', [$email])) return 'That email already has an account.';

        $level   = $age < 13 ? 'child' : ($age < 18 ? 'teen' : 'adult_beginner');
        $consent = $age < 13 ? 'pending' : 'not_required';
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $insertUser = $pdo->prepare('INSERT INTO users (email,password_hash,date_of_birth,guardian_email,consent_status) VALUES (?,?,?,?,?) RETURNING id');
            $insertUser->execute([$email, password_hash($pass, PASSWORD_DEFAULT), $dob->format('Y-m-d'), $age < 13 ? $guard : null, $consent]);
            $uid = (int)$insertUser->fetchColumn();
            $pdo->prepare('INSERT INTO profiles (user_id,display_name,reading_level) VALUES (?,?,?)')->execute([$uid, $name, $level]);
            if (!empty($d['interest'])) {
                $pdo->prepare('INSERT INTO user_interests (user_id,subject_id) SELECT ?, id FROM subjects WHERE slug=? ON CONFLICT (user_id,subject_id) DO NOTHING')
                    ->execute([$uid, $d['interest']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        log_activity('auth', 'New learner registered', $uid);

        if ($consent === 'pending') return 'PENDING';
        session_regenerate_id(true);
        $_SESSION['uid'] = $uid;
        return null;
    }

    public static function logout(): void {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) session_destroy();
    }
    public static function requireLogin(): void {
        if (!self::check()) { flash('Sign in to continue.'); redirect('login.php'); }
    }
    public static function requireAdmin(): void {
        self::requireLogin();
        if (!self::isAdmin()) { http_response_code(403); exit('Admins only.'); }
    }
}
