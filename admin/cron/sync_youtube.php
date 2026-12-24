<?php
/**
 * RP Beyond Limits — YouTube sync cron
 * Run via Hostinger Cron Jobs every 6 hours:
 *   0 */6 * * *  /usr/bin/php -f /home/u123456/public_html/admin/cron/sync_youtube.php
 *
 * Requires YOUTUBE_API_KEY + YOUTUBE_CHANNEL_ID in config.php.
 * If not configured, this script does nothing (feature is off).
 */

require __DIR__ . '/../includes/bootstrap.php';
use RPBL\DB;

$apiKey = \RPBL\Config::get('youtube_channel_id') ? \RPBL\Config::get('youtube_channel_id') : '';
$apiKeySetting = ''; // pulled below
// Fetch API key from app_settings if present
$apiKeySetting = \RPBL\Config::get('youtube_api_key') ?: \RPBL\Config::YOUTUBE_API_KEY;
$channelId = \RPBL\Config::get('youtube_channel_id');

if (!$apiKeySetting || !$channelId) {
    echo "YouTube sync not configured. Skipping.\n";
    exit;
}

try {
    // Use YouTube Data API v3 search.list to fetch recent videos for the channel
    $url = "https://www.googleapis.com/youtube/v3/search?key=" . urlencode($apiKeySetting)
         . "&channelId=" . urlencode($channelId)
         . "&part=snippet,id&order=date&maxResults=50&type=video";

    $ctx = stream_context_create(['http' => ['timeout' => 30, 'user_agent' => 'RPBL-YouTube-Sync']]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
        error_log("sync_youtube: HTTP error fetching API");
        exit(1);
    }
    $data = json_decode($body, true);
    if (!isset($data['items'])) {
        error_log("sync_youtube: invalid API response: " . substr($body, 0, 200));
        exit(1);
    }

    $inserted = 0; $updated = 0;
    foreach ($data['items'] as $item) {
        if (!isset($item['id']['videoId'])) continue;
        $ytId = $item['id']['videoId'];
        $title = $item['snippet']['title'] ?? '';
        $desc = $item['snippet']['description'] ?? '';
        $pubAt = isset($item['snippet']['publishedAt']) ? date('Y-m-d H:i:s', strtotime($item['snippet']['publishedAt'])) : null;

        $existing = DB::one("SELECT id, status FROM videos WHERE youtube_id=?", [$ytId]);
        if ($existing) {
            DB::pdo()->prepare("UPDATE videos SET title=?, description=?, published_at=? WHERE id=?")
                ->execute([$title, $desc, $pubAt, $existing['id']]);
            $updated++;
        } else {
            DB::pdo()->prepare("INSERT INTO videos (youtube_id, title, description, published_at, status) VALUES (?, ?, ?, ?, 'active')")
                ->execute([$ytId, $title, $desc, $pubAt]);
            $inserted++;
        }
    }
    echo "YouTube sync: $inserted new, $updated updated.\n";

} catch (\Throwable $e) {
    error_log("sync_youtube: " . $e->getMessage());
    exit(1);
}
