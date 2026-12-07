<?php
function config(string $key, $default = null) {
    $v = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) return $default;
        $v = $v[$part];
    }
    return $v;
}
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return config('url') . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }

function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['_csrf'] ?? '')) {
        http_response_code(419); exit('Your session expired. Go back and try again.');
    }
}
function flash(?string $msg = null, string $type = 'info') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function log_activity(string $category, string $description, ?int $userId = null): void {
    try {
        $userId ??= Auth::id();
        Database::pdo()->prepare('INSERT INTO activity_logs (user_id, category, description) VALUES (?,?,?)')
            ->execute([$userId, $category, mb_substr($description, 0, 300)]);
    } catch (Throwable $e) { /* logging must never break a page */ }
}
