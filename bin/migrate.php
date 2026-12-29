#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * CLI Migration Runner — Bếp Sáng Việt (DATABASE_DESIGN.md §5 & EXECUTION_PLAN Task 1A.1)
 *
 * Cách dùng:
 *   php bin/migrate.php                              # Chạy các migration chưa áp dụng trên DB .env
 *   php bin/migrate.php --status                     # Xem trạng thái & kiểm SHA-256 checksum
 *   php bin/migrate.php --baseline                   # Ghi nhận các file hiện có vào schema_migrations không chạy DDL
 *   php bin/migrate.php --db=breakfast_nutrition_test # Chạy cô lập trên database khác (phục vụ kiểm thử)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$rootDir = dirname(__DIR__);
require_once $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/config/database.php';

use App\Core\Env;

Env::load($rootDir . '/.env');
date_default_timezone_set((string)($_ENV['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh'));

// Parse CLI flags
$statusOnly = false;
$baseline   = false;
$dbOverride = null;

foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--status') {
        $statusOnly = true;
    } elseif ($arg === '--baseline') {
        $baseline = true;
    } elseif (str_starts_with($arg, '--db=')) {
        $dbOverride = trim(substr($arg, 5));
        if ($dbOverride === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $dbOverride)) {
            fwrite(STDERR, "[ERROR] Ten database khong hop le: {$dbOverride}\n");
            exit(1);
        }
    } elseif ($arg === '--help' || $arg === '-h') {
        echo "Usage: php bin/migrate.php [--status] [--baseline] [--db=<database_name>]\n";
        exit(0);
    } else {
        fwrite(STDERR, "[ERROR] Tham so khong ho tro: {$arg}\n");
        exit(1);
    }
}

if ($statusOnly && $baseline) {
    fwrite(STDERR, "[ERROR] Khong the dung dong thoi --status va --baseline.\n");
    exit(1);
}

/**
 * Tách nội dung file .sql thành từng câu lệnh độc lập, tôn trọng chuỗi trích dẫn và comment.
 *
 * @return array<int, string>
 */
function splitSqlStatements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;
    $inBacktick = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
                $buffer .= "\n";
            }
            continue;
        }

        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if (!$inSingle && !$inDouble && !$inBacktick) {
            if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '#') {
                $inLineComment = true;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        if ($ch === "'" && !$inDouble && !$inBacktick) {
            if ($inSingle && $next === "'") {
                $buffer .= "''";
                $i++;
                continue;
            }
            $escaped = ($i > 0 && $sql[$i - 1] === '\\');
            if (!$escaped) {
                $inSingle = !$inSingle;
            }
        } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
            $escaped = ($i > 0 && $sql[$i - 1] === '\\');
            if (!$escaped) {
                $inDouble = !$inDouble;
            }
        } elseif ($ch === '`' && !$inSingle && !$inDouble) {
            $inBacktick = !$inBacktick;
        }

        if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $ch;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}

/**
 * Tính SHA-256 chuẩn hóa xuống dòng LF để tránh lệch checksum giữa Windows CRLF và Linux LF.
 */
function migrationChecksum(string $filePath): string
{
    $raw = (string)file_get_contents($filePath);
    $normalized = str_replace(["\r\n", "\r"], "\n", $raw);
    return hash('sha256', $normalized);
}

try {
    $pdo = Database::connection($dbOverride);
    $activeDb = $dbOverride ?? (string)($_ENV['DB_NAME'] ?? 'breakfast_nutrition');

    // Khởi tạo bảng kỹ thuật T1: schema_migrations
    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS schema_migrations (
            filename   VARCHAR(120)                                 NOT NULL,
            checksum   CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            applied_at DATETIME                                     NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (filename)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
    SQL);

    // Đọc các migration đã ghi nhận
    $stmt = $pdo->query("SELECT filename, checksum, applied_at FROM schema_migrations ORDER BY filename ASC");
    $applied = [];
    foreach ($stmt->fetchAll() as $row) {
        $applied[(string)$row['filename']] = [
            'checksum'   => (string)$row['checksum'],
            'applied_at' => (string)$row['applied_at'],
        ];
    }

    $migrationsDir = $rootDir . '/database/migrations';
    $files = glob($migrationsDir . '/*.sql') ?: [];
    sort($files, SORT_NATURAL);

    echo "Database: {$activeDb}\n";

    if ($files === []) {
        echo "[INFO] Khong tim thay file .sql nao trong database/migrations/.\n";
        exit(0);
    }

    $hasMismatch = false;
    $appliedCount = 0;
    $skippedCount = 0;
    $baselineCount = 0;

    foreach ($files as $filePath) {
        $filename = basename($filePath);
        $checksum = migrationChecksum($filePath);

        if (isset($applied[$filename])) {
            if (!hash_equals($applied[$filename]['checksum'], $checksum)) {
                $hasMismatch = true;
                fwrite(
                    STDERR,
                    "[CHECKSUM MISMATCH] {$filename} da bi chinh sua sau khi ap dung (DB: {$applied[$filename]['checksum']} != File: {$checksum})\n"
                );
                if (!$statusOnly) {
                    exit(1);
                }
                continue;
            }

            $skippedCount++;
            if ($statusOnly) {
                echo "[APPLIED]  {$filename} ({$applied[$filename]['applied_at']})\n";
            } else {
                echo "[SKIP]     {$filename} (checksum OK)\n";
            }
            continue;
        }

        if ($statusOnly) {
            echo "[PENDING]  {$filename}\n";
            continue;
        }

        if ($baseline) {
            $ins = $pdo->prepare("INSERT INTO schema_migrations (filename, checksum) VALUES (:filename, :checksum)");
            $ins->execute([':filename' => $filename, ':checksum' => $checksum]);
            $baselineCount++;
            echo "[BASELINE] {$filename} (ghi nhan khong chay DDL)\n";
            continue;
        }

        echo "[APPLYING] {$filename}...\n";
        $sqlContent = (string)file_get_contents($filePath);
        $statements = splitSqlStatements($sqlContent);

        foreach ($statements as $index => $statement) {
            try {
                $pdo->exec($statement);
            } catch (PDOException $e) {
                fwrite(
                    STDERR,
                    "[ERROR] Loi khi chay {$filename} (cau lenh #" . ($index + 1) . "): {$e->getMessage()}\n"
                );
                exit(1);
            }
        }

        $ins = $pdo->prepare("INSERT INTO schema_migrations (filename, checksum) VALUES (:filename, :checksum)");
        $ins->execute([':filename' => $filename, ':checksum' => $checksum]);
        $appliedCount++;
        echo "[APPLIED]  {$filename} (" . count($statements) . " statements)\n";
    }

    if ($hasMismatch) {
        exit(1);
    }

    if ($statusOnly) {
        echo "Tong ket: " . count($files) . " file(s).\n";
    } elseif ($baseline) {
        echo "Hoan tat baseline: {$baselineCount} moi, {$skippedCount} da co.\n";
    } else {
        echo "Hoan tat migrate: {$appliedCount} ap dung moi, {$skippedCount} bo qua.\n";
    }
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "[FATAL] {$e->getMessage()}\n");
    exit(1);
}
