<?php

namespace App\Core;

use PDO;
use PDOException;

/**
 * Database Class
 *
 * Connects to MySQL using PHP PDO and gives simple methods to run SQL safely.
 * Always uses "?" placeholders (prepared statements) to prevent SQL injection.
 */
class Database
{
    // Stores one shared connection so we don't reconnect on every query
    private static $connection = null;

    // Connect to MySQL (or return existing connection)
    public static function connect()
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $config = config('database');

        $dsn = $config['driver']
            . ':host=' . $config['host']
            . ';port=' . $config['port']
            . ';dbname=' . $config['database']
            . ';charset=' . $config['charset'];

        try {
            self::$connection = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,         // Throw errors clearly
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,    // Return associative arrays
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            app_log('Database connection failed: ' . $e->getMessage());
            throw $e;
        }

        return self::$connection;
    }

    // Run any SQL query with optional parameters
    public static function query($sql, $params = [])
    {
        $pdo = self::connect();
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    // Get ONE row from the database (returns null if not found)
    public static function fetch($sql, $params = [])
    {
        $stmt = self::query($sql, $params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // Get MANY rows from the database as an array
    public static function fetchAll($sql, $params = [])
    {
        $stmt = self::query($sql, $params);
        return $stmt->fetchAll();
    }

    // Insert a row and return its new auto-increment ID
    public static function insert($sql, $params = [])
    {
        self::query($sql, $params);
        return (int) self::connect()->lastInsertId();
    }

    // Run UPDATE or DELETE and return how many rows changed
    public static function execute($sql, $params = [])
    {
        $stmt = self::query($sql, $params);
        return $stmt->rowCount();
    }

    // Transaction helpers (used during checkout so everything succeeds or cancels together)
    public static function beginTransaction()
    {
        return self::connect()->beginTransaction();
    }

    public static function commit()
    {
        return self::connect()->commit();
    }

    public static function rollBack()
    {
        return self::connect()->rollBack();
    }
}
