<?php
$host = "localhost";
$user = "u697019405_Avinashkale275";
$password = "vl&NgeI^0";
$database = "u697019405_mangaallrelate";

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Ensure essential columns exist (DB Healer)
function ensureColumnExists($conn, $table, $column, $definition) {
    $check = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($check && $check->num_rows == 0) {
        $conn->query("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
}

// Users table sync
ensureColumnExists($conn, 'users', 'level', "INT DEFAULT 1");
ensureColumnExists($conn, 'users', 'slug', "VARCHAR(255)");
ensureColumnExists($conn, 'users', 'profile_picture', "VARCHAR(255)");
ensureColumnExists($conn, 'users', 'background_image', "VARCHAR(255)");
ensureColumnExists($conn, 'users', 'is_admin', "TINYINT(1) DEFAULT 0");
ensureColumnExists($conn, 'users', 'google_id', "VARCHAR(255)");
ensureColumnExists($conn, 'users', 'discord_id', "VARCHAR(255)");
ensureColumnExists($conn, 'users', 'auth_provider', "VARCHAR(50) DEFAULT 'local'");

// Mangas table sync
ensureColumnExists($conn, 'mangas', 'views', "INT DEFAULT 0");
ensureColumnExists($conn, 'mangas', 'slug', "VARCHAR(255)");
ensureColumnExists($conn, 'mangas', 'cover_image', "VARCHAR(255)");
ensureColumnExists($conn, 'mangas', 'background_image', "VARCHAR(255)");
ensureColumnExists($conn, 'mangas', 'status', "VARCHAR(50) DEFAULT 'ongoing'");

// User interaction tables sync
ensureColumnExists($conn, 'library', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
ensureColumnExists($conn, 'bookmarks', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
ensureColumnExists($conn, 'favourites', 'created_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
ensureColumnExists($conn, 'user_history', 'visited_at', "TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

// Ensure essential tables exist
$conn->query("CREATE TABLE IF NOT EXISTS user_mangas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    manga_id INT,
    status VARCHAR(50) DEFAULT 'ongoing',
    has_reading_progress TINYINT(1) DEFAULT 0,
    started_at DATETIME,
    last_read_chapter INT,
    UNIQUE KEY (user_id, manga_id)
)");

$conn->query("CREATE TABLE IF NOT EXISTS library (user_id INT, manga_id INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY (user_id, manga_id))");
$conn->query("CREATE TABLE IF NOT EXISTS bookmarks (user_id INT, manga_id INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY (user_id, manga_id))");
$conn->query("CREATE TABLE IF NOT EXISTS favourites (user_id INT, manga_id INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY (user_id, manga_id))");
$conn->query("CREATE TABLE IF NOT EXISTS user_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    manga_id INT,
    visited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id),
    INDEX (manga_id)
)");

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/ad_helper.php';


if (file_exists(__DIR__ . '/maintenance.php') && strpos($_SERVER['REQUEST_URI'], '/admin') === false && strpos($_SERVER['REQUEST_URI'], '/maintenance.php') === false) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Maintenance']);
            exit;
        } else {
            include __DIR__ . '/maintenance.php';
            exit;
        }
    }
}

// Determine current protocol and host for dynamic redirect URIs
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 0) == 443) ? "https://" : "http://";
$current_host = $_SERVER['HTTP_HOST'] ?? 'mangalit.org';

define('GOOGLE_CLIENT_ID', '693797674617-v39eqhvmuv3ll67vtdbtuegqac4rrlh3.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', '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');
define('GOOGLE_REDIRECT_URI', $protocol . $current_host . '/auth_handler.php?action=callback&provider=google');

define('DISCORD_CLIENT_ID', '1375893345444040774');
define('DISCORD_CLIENT_SECRET', '3YL-Kb_YH-d8NN4EQXAPTeIjNcg3E0eZ');
define('DISCORD_REDIRECT_URI', $protocol . $current_host . '/auth_handler.php?action=callback&provider=discord');
define('DISCORD_WEBHOOK', 'https://discord.com/api/webhooks/1368227897420288011/qpM69eATcI8nu74gGO6Qvl6cRo4HSRqhOMBZadm-HwSPFbXoWPq22MqWXETDVmV49e7s');

// Telegram Notification Config
define('TELEGRAM_BOT_TOKEN', ''); // Add your Bot Token from @BotFather
define('TELEGRAM_CHAT_ID', '');    // Add your Channel/Group Chat ID (e.g., @mangalit_updates)

// Pinterest API Config (Placeholders)
define('PINTEREST_ACCESS_TOKEN', '');
define('PINTEREST_BOARD_ID', '');

define('MANGA_API_KEY', 'mangalit_1234567890_mySecretKey987654321');
