<?php

require_once __DIR__ . '/config.php';

/** Returns one shared PDO connection. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<h2>Database connection failed</h2><p>Start MySQL in XAMPP and import '
               . 'database/ai_freelance_platform.sql. Details: ' . htmlspecialchars($e->getMessage()) . '</p>');
        }
    }
    return $pdo;
}

/** Runs a SELECT and returns all rows. */
function db_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Runs a SELECT and returns the first row (or null). */
function db_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

/** Runs a SELECT and returns the first column of the first row. */
function db_value(string $sql, array $params = [])
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();
    return $value === false ? null : $value;
}

/** Runs INSERT / UPDATE / DELETE and returns the affected row count. */
function db_exec(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/**
 * Calls a stored procedure and returns the rows of its first result set.
 * The cursor is closed so the next query on the connection works.
 */
function db_call(string $procedure, array $params = []): array
{
    $placeholders = implode(',', array_fill(0, count($params), '?'));
    $stmt = db()->prepare("CALL {$procedure}({$placeholders})");
    $stmt->execute($params);
    $rows = $stmt->columnCount() > 0 ? $stmt->fetchAll() : [];
    while ($stmt->nextRowset()) { /* drain remaining result sets */ }
    $stmt->closeCursor();
    return $rows;
}

/**
 * Turns a PDOException into a message that is safe to show users.
 * Messages raised with SIGNAL in triggers/procedures are shown as-is;
 * anything else becomes a generic message.
 */
function db_error(PDOException $e): string
{
    $msg = $e->getMessage();
    if (preg_match('/1644 (.+)$/s', $msg, $m)) {          // SIGNAL SQLSTATE '45000'
        return trim($m[1]);
    }
    if (strpos($msg, '1062') !== false) {                  // duplicate key
        return 'That record already exists.';
    }
    if (strpos($msg, '4025') !== false || strpos($msg, '3819') !== false) {   // CHECK constraint
        return 'A value is outside the allowed range.';
    }
    if (strpos($msg, '1451') !== false) {                  // FK restrict
        return 'This record is in use and cannot be removed.';
    }
    error_log($msg);
    return 'Something went wrong while saving. Please check your input.';
}
