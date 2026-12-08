<?php
declare(strict_types=1);

function lb_db(): PDO
{
    $path = getenv('LAPAKBAE_DATABASE') ?: dirname(__DIR__, 2) . '/storage/lapakbae.sqlite';
    if ($path !== ':memory:' && !is_dir(dirname($path)) && !mkdir(dirname($path), 0700, true) && !is_dir(dirname($path))) {
        throw new RuntimeException('Penyimpanan LapakBae tidak dapat dibuka.');
    }
    $db = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA busy_timeout = 5000; PRAGMA foreign_keys = ON');
    if ($path !== ':memory:') {
        $db->exec('PRAGMA journal_mode = WAL');
    }
    if ((int) $db->query('PRAGMA user_version')->fetchColumn() === 0) {
        $db->beginTransaction();
        try {
            $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
            $db->exec('PRAGMA user_version = 1');
            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }
    return $db;
}

function lb_stmt(PDO $db, string $sql, array $params = []): PDOStatement
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function lb_rows(PDO $db, string $sql, array $params = []): array
{
    return lb_stmt($db, $sql, $params)->fetchAll();
}

function lb_row(PDO $db, string $sql, array $params = []): ?array
{
    return lb_stmt($db, $sql, $params)->fetch() ?: null;
}

function lb_wib_date(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
}

function lb_date_label(string $date): string
{
    static $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $d = new DateTimeImmutable($date, new DateTimeZone('Asia/Jakarta'));
    return $d->format('j') . ' ' . $months[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
}

function lb_initials(string $name): string
{
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    return mb_strtoupper(implode('', array_map(static fn(string $part): string => mb_substr($part, 0, 1), array_slice($words, 0, 2))));
}

function lb_media(?string $name): ?string
{
    if ($name && preg_match('/^[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/D', $name)) {
        if (preg_match('/^[0-9a-f]{32}\.(jpg|png|webp)$/D', $name)
            && is_file(dirname(__DIR__, 2) . '/storage/uploads/' . $name)) {
            return '/media/' . rawurlencode($name);
        }
        if (is_file(dirname(__DIR__, 2) . '/public/assets/images/' . $name)) {
            return '/assets/images/' . rawurlencode($name);
        }
    }
    return null;
}

function lb_install_default_schedule(PDO $db, int $storeId): void
{
    $insert = $db->prepare('INSERT OR IGNORE INTO schedules (store_id, hari, status, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?, ?)');
    for ($day = 1; $day <= 7; ++$day) {
        $insert->execute([$storeId, $day, $day <= 6 ? 1 : 0, '08:00', '17:00']);
    }
}
