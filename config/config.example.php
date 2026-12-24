<?php
/**
 * RP Beyond Limits — Configuration
 *
 * Copy this file to config.php on the production server and fill in real values.
 * NEVER commit config.php (with real credentials) to version control.
 */

namespace RPBL;

class Config {
    // ---- Database (Hostinger MySQL) ----
    // Replace these on production with values from Hostinger > MySQL Databases
    const DB_HOST = 'localhost';
    const DB_NAME = 'u123456789_rpbeyond';   // CHANGE on production
    const DB_USER = 'u123456789_rpbeyond';   // CHANGE on production
    const DB_PASS = 'CHANGE_ME_STRONG_PASSWORD';  // CHANGE on production
    const DB_CHARSET = 'utf8mb4';

    // ---- App / session secrets ----
    // Generate a random 32-char string on production:
    //   php -r "echo bin2hex(random_bytes(32));"
    const APP_KEY = 'CHANGE_ME_TO_RANDOM_32_CHAR_HEX_STRING';

    // ---- Session ----
    const SESSION_NAME = 'rpbbl_admin';
    const SESSION_LIFETIME = 43200; // 12 hours
    const SESSION_COOKIE_PATH = '/';

    // ---- CMS / auth ----
    const LOGIN_MAX_ATTEMPTS = 5;
    const LOGIN_LOCK_MINUTES = 15;
    const PASSWORD_MIN_LENGTH = 12;

    // ---- Site ----
    const SITE_URL = 'https://rpbeyondlimits.example';  // CHANGE on production
    const SITE_NAME = 'RP Beyond Limits';

    // ---- YouTube sync (optional) ----
    const YOUTUBE_API_KEY = '';      // Set to enable YouTube sync
    const YOUTUBE_CHANNEL_ID = '';

    // ---- Allowed admin origins (extra CSRF defense on prod) ----
    // Leave empty array to allow any same-origin request.
    const ALLOWED_ORIGINS = [];

    // ---- Feature flag defaults ----
    const DEFAULT_FEATURE_FLAGS = [
        'affiliate_catalogue' => false,
        'ai_assistant' => false,
        'trial_explorer' => true,
        'announcements' => true,
        'video_notifications' => false,
        'promotional_areas' => false,
        'subscriptions' => false,
    ];

    // ---- In-memory settings cache ----
    private static $settingsCache = null;

    /**
     * Load all settings from the database (with file fallback).
     */
    public static function getAllSettings(): array {
        if (self::$settingsCache !== null) return self::$settingsCache;
        $defaults = [
            'site_name' => self::SITE_NAME,
            'site_tagline' => 'Global RP resource directory & accessibility hub',
            'contact_email' => '',
            'youtube_channel_id' => self::YOUTUBE_CHANNEL_ID,
            'maintenance_message' => '',
            'homepage_hero_title' => 'Find RP resources anywhere in the world',
            'homepage_hero_subtitle' => 'A globally-searchable directory of Retinitis Pigmentosa organisations, services and clinical trials — built for people with low vision.',
            'default_country' => '',
            'review_interval_days' => '365',
        ];
        if (!self::dbReady()) {
            self::$settingsCache = $defaults;
            return self::$settingsCache;
        }
        try {
            $stmt = DB::pdo()->query("SELECT k, v FROM app_settings");
            $rows = $stmt ? $stmt->fetchAll(\PDO::FETCH_ASSOC) : [];
        } catch (\Throwable $e) { $rows = []; }
        foreach ($rows as $r) {
            $defaults[$r['k']] = $r['v'];
        }
        self::$settingsCache = $defaults;
        return self::$settingsCache;
    }

    public static function get(string $k, $default = null) {
        $s = self::getAllSettings();
        return $s[$k] ?? $default;
    }

    public static function setSetting(string $k, string $v): void {
        if (!self::dbReady()) return;
        $stmt = DB::pdo()->prepare(
            "INSERT INTO app_settings (k, v) VALUES (?, ?) "
            . "ON DUPLICATE KEY UPDATE v=VALUES(v), updated_at=NOW()"
        );
        $stmt->execute([$k, $v]);
        self::$settingsCache = null; // invalidate
    }

    public static function isFeatureEnabled(string $key): bool {
        $defaults = self::DEFAULT_FEATURE_FLAGS;
        $default = $defaults[$key] ?? false;
        if (!self::dbReady()) return $default;
        try {
            $stmt = DB::pdo()->prepare("SELECT is_enabled FROM feature_flags WHERE flag_key=?");
            $stmt->execute([$key]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return $row ? (bool)$row['is_enabled'] : $default;
        } catch (\Throwable $e) { return $default; }
    }

    public static function setFeature(string $key, bool $on): void {
        if (!self::dbReady()) return;
        $desc = '';
        $stmt = DB::pdo()->prepare(
            "INSERT INTO feature_flags (flag_key, is_enabled, description) VALUES (?, ?, '') "
            . "ON DUPLICATE KEY UPDATE is_enabled=VALUES(is_enabled)"
        );
        $stmt->execute([$key, $on ? 1 : 0]);
    }

    private static function dbReady(): bool {
        // Detect if DB config has been set (not the placeholder)
        return strpos(self::DB_PASS, 'CHANGE_ME') === false && self::DB_NAME !== 'u123456789_rpbeyond';
    }
}
