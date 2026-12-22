<?php
declare(strict_types=1);

namespace Tawtheeq;

use PDO;

/** All database access. One SQLite file, created on first use. */
final class Store
{
    /** No 0/O, 1/I/L or U, so a code can be read aloud or typed from paper. */
    public const ALPHABET = '23456789ABCDEFGHJKMNPQRSTVWXYZ';
    public const CODE_LENGTH = 12;
    public const MAX_NAMES = 500;

    private PDO $db;

    public function __construct(string $file)
    {
        $this->db = new PDO('sqlite:' . $file, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;');
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS settings (name TEXT PRIMARY KEY, value TEXT NOT NULL);
             CREATE TABLE IF NOT EXISTS courses (
                id INTEGER PRIMARY KEY, title TEXT NOT NULL, hours INTEGER NOT NULL DEFAULT 0,
                completed_on TEXT NOT NULL, trainer TEXT NOT NULL DEFAULT \'\',
                lang TEXT NOT NULL DEFAULT \'ar\', created_at TEXT NOT NULL);
             CREATE TABLE IF NOT EXISTS certificates (
                id INTEGER PRIMARY KEY, course_id INTEGER NOT NULL REFERENCES courses(id),
                code TEXT NOT NULL UNIQUE, name TEXT NOT NULL,
                issued_at TEXT NOT NULL, revoked_at TEXT);
             CREATE INDEX IF NOT EXISTS certificates_course ON certificates(course_id);
             CREATE TABLE IF NOT EXISTS attempts (ip TEXT NOT NULL, at INTEGER NOT NULL);'
        );
    }

    public function setting(string $name, string $default = ''): string
    {
        $v = $this->run('SELECT value FROM settings WHERE name = ?', [$name])->fetchColumn();
        return $v === false ? $default : (string) $v;
    }

    public function saveSetting(string $name, string $value): void
    {
        $this->run('INSERT INTO settings (name, value) VALUES (?, ?)
                    ON CONFLICT(name) DO UPDATE SET value = excluded.value', [$name, $value]);
    }

    public function addCourse(string $title, int $hours, string $date, string $trainer, string $lang): int
    {
        $this->run(
            'INSERT INTO courses (title, hours, completed_on, trainer, lang, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$title, max(0, $hours), $date, $trainer, $lang === 'en' ? 'en' : 'ar', gmdate('c')]
        );
        return (int) $this->db->lastInsertId();
    }

    /** @return array<int, array<string, mixed>> */
    public function courses(): array
    {
        return $this->run('SELECT c.*, COUNT(x.id) AS issued, COUNT(x.revoked_at) AS revoked
            FROM courses c LEFT JOIN certificates x ON x.course_id = c.id
            GROUP BY c.id ORDER BY c.completed_on DESC, c.id DESC')->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function course(int $id): ?array
    {
        return $this->run('SELECT * FROM courses WHERE id = ?', [$id])->fetch() ?: null;
    }

    /**
     * Issues one certificate per non-empty line. Names already holding a valid
     * certificate for the course are skipped, so pasting a list twice is harmless.
     *
     * @return array{issued: int, skipped: int}
     */
    public function issue(int $courseId, string $names): array
    {
        $clean = [];
        foreach (preg_split('/\R/u', $names) ?: [] as $line) {
            $line = trim((string) preg_replace('/\s+/u', ' ', $line));
            if ($line !== '') {
                $clean[] = mb_substr($line, 0, 120);
            }
        }
        if (count($clean) > self::MAX_NAMES) {
            throw new \LengthException('Too many names.');
        }
        $issued = 0;
        $this->db->beginTransaction();
        try {
            foreach ($clean as $name) {
                $exists = $this->run(
                    'SELECT 1 FROM certificates WHERE course_id = ? AND name = ? AND revoked_at IS NULL',
                    [$courseId, $name]
                )->fetchColumn();
                if ($exists) {
                    continue;
                }
                $this->run(
                    'INSERT INTO certificates (course_id, code, name, issued_at) VALUES (?, ?, ?, ?)',
                    [$courseId, self::newCode(), $name, gmdate('c')]
                );
                $issued++;
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return ['issued' => $issued, 'skipped' => count($clean) - $issued];
    }

    /** @return array<int, array<string, mixed>> */
    public function certificates(int $courseId): array
    {
        return $this->run('SELECT * FROM certificates WHERE course_id = ? ORDER BY id', [$courseId])->fetchAll();
    }

    /** @return array<string, mixed>|null certificate joined with its course */
    public function find(string $code): ?array
    {
        $code = self::normalizeCode($code);
        if (strlen($code) !== self::CODE_LENGTH) {
            return null;
        }
        return $this->run('SELECT x.*, c.title, c.hours, c.completed_on, c.trainer, c.lang
            FROM certificates x JOIN courses c ON c.id = x.course_id WHERE x.code = ?', [$code])->fetch() ?: null;
    }

    public function setRevoked(int $id, bool $revoked): void
    {
        $this->run('UPDATE certificates SET revoked_at = ? WHERE id = ?', [$revoked ? gmdate('c') : null, $id]);
    }

    /** Failed logins are limited to 8 per address in 15 minutes. */
    public function loginBlocked(string $ip): bool
    {
        $this->run('DELETE FROM attempts WHERE at < ?', [time() - 900]);
        return (int) $this->run('SELECT COUNT(*) FROM attempts WHERE ip = ?', [$ip])->fetchColumn() >= 8;
    }

    public function recordFailure(string $ip): void
    {
        $this->run('INSERT INTO attempts (ip, at) VALUES (?, ?)', [$ip, time()]);
    }

    public static function newCode(): string
    {
        $code = '';
        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        return $code;
    }

    /** Accepts spaces, dashes, lower case and Arabic or Persian digits. */
    public static function normalizeCode(string $input): string
    {
        $digits = [];
        foreach (['٠١٢٣٤٥٦٧٨٩', '۰۱۲۳۴۵۶۷۸۹'] as $set) {
            foreach (mb_str_split($set) as $i => $d) {
                $digits[$d] = (string) $i;
            }
        }
        return (string) preg_replace('/[^0-9A-Z]/', '', strtoupper(strtr($input, $digits)));
    }

    public static function formatCode(string $code): string
    {
        return implode('-', str_split($code, 4));
    }

    /** @param array<int, mixed> $args */
    private function run(string $sql, array $args = []): \PDOStatement
    {
        $s = $this->db->prepare($sql);
        $s->execute($args);
        return $s;
    }
}
