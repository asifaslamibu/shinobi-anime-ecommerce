<?php
/**
 * Database layer — PDO, prepared statements everywhere.
 * Nothing in this file ever concatenates user input into SQL.
 */

function config(?string $key = null)
{
    static $cfg;
    $cfg ??= require __DIR__ . '/config.php';
    return $key === null ? $cfg : ($cfg[$key] ?? null);
}

/**
 * @param bool $withDb  false connects to the server without selecting a
 *                      database — needed to CREATE DATABASE on first install.
 */
function db(bool $withDb = true): PDO
{
    static $pdo = [];
    $key = $withDb ? 'db' : 'server';
    if (isset($pdo[$key])) {
        return $pdo[$key];
    }

    $c   = config('db');
    $dsn = "mysql:host={$c['host']};port={$c['port']};charset={$c['charset']}";
    if ($withDb) {
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset={$c['charset']}";
    }

    $pdo[$key] = new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo[$key];
}

/** Run a query with bound params and return all rows. */
function q(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/** Run a query and return the first row, or null. */
function q1(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    return $row === false ? null : $row;
}

/** Escape for HTML output. Every echo of DB data goes through this. */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(?float $n): string
{
    return '$' . number_format((float) $n, 2);
}

function slugify(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/u', '-', $s);
    return trim($s, '-') ?: 'item';
}
