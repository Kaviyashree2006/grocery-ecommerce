<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
try {
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=ecommerce_store;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:40px;text-align:center">
            <h2 style="color:#ef4444">Database Connection Failed</h2>
            <p style="color:#6b7280">Could not connect to MySQL. Please check your settings in <code>config/database.php</code>.</p>
            <p style="color:#9ca3af;font-size:.85rem">' . htmlspecialchars($e->getMessage()) . '</p>
         </div>');
}
