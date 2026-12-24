<?php
/**
 * /api/featured_videos - Featured YouTube videos
 *
 * Strategy (YouTube Data API v3):
 *   1. Try the CMS-managed `videos` table (DB must be ready)
 *   2. If DB not ready OR no videos in DB, fetch the 15 latest uploads using the channel's Uploads playlist.
 *   3. Batch fetch video durations to accurately identify Shorts (duration < 60s).
 *   4. Fetch channel playlists.
 *   5. Cache API response for 30 minutes to minimize quota usage.
 *
 * Returns: { items: [ {youtube_id, title, description, thumbnail, published_at, video_type} ], playlists: [...] }
 */

require __DIR__ . '/../includes/bootstrap.php';

use RPBL\DB;

// RP Beyond Limits YouTube channel
const YT_CHANNEL_ID = 'UCAL0RSMSmps9eYXTa2CEVtg';
const YT_UPLOADS_PLAYLIST_ID = 'UUAL0RSMSmps9eYXTa2CEVtg'; // Replace UC with UU
const YT_API_KEY = 'AIzaSyAtDy5RcKIv_SkA-SeGNn-DXC_khEpmGlc';

// Fallback list of known recent videos (used only if API fails)
const YT_FALLBACK_VIDEOS = [
    ['youtube_id' => '0G_4m3FGpGE', 'title' => 'What Is Retinitis Pigmentosa? The Rare Eye Disease Causing Vision Loss', 'description' => 'Have you ever struggled to see at night or noticed your vision slowly narrowing over time?'],
    ['youtube_id' => 'xcHucz2rHTM', 'title' => 'The First Sign of RP You Can\'t Ignore', 'description' => 'Have you ever wondered why some people just can\'t see well in the dark even when there\'s still some light around?'],
    ['youtube_id' => 'cVluPgTZkJo', 'title' => 'Why RP is a Rare but Global Condition', 'description' => 'Retinitis pigmentotosa or RP is often called a rare condition but in reality it affects people all over the world.'],
    ['youtube_id' => 'NHbXwesB7YU', 'title' => 'Why RP Awareness Matters More Than You Think', 'description' => 'Not all disabilities are visible and retinitis pigmentotosa or RP is a powerful example of that.'],
    ['youtube_id' => 'WGHsPWdhg48', 'title' => 'Living with RP: The Struggles They Don\'t Tell You', 'description' => 'In this video, we break down what every RP patient, family member, and advocate needs to know - with clarity, honesty, and hope.'],
    ['youtube_id' => 'eYospyTZ9KY', 'title' => 'Living with RP: The Fear of Going Out at Night', 'description' => 'For people living with retinitis pigmentotosa or RP, the hardest challenge isn\'t just losing vision, it\'s losing independence.'],
];

// File-based cache for API response (30 min)
function rpbbl_cache_get(string $key, int $ttl): ?array {
    $cacheFile = sys_get_temp_dir() . '/rpbbl_' . md5($key) . '.json';
    if (!is_file($cacheFile)) return null;
    if (time() - filemtime($cacheFile) > $ttl) return null;
    $data = @file_get_contents($cacheFile);
    if (!$data) return null;
    $arr = json_decode($data, true);
    return is_array($arr) ? $arr : null;
}

function rpbbl_cache_set(string $key, array $data): void {
    $cacheFile = sys_get_temp_dir() . '/rpbbl_' . md5($key) . '.json';
    @file_put_contents($cacheFile, json_encode($data));
}

// Helper for making GET requests
function fetch_url(string $url): string {
    $body = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_USERAGENT => 'RP-Beyond-Limits/1.0',
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode !== 200 || empty($body)) $body = '';
    }
    if (empty($body) && function_exists('stream_context_create')) {
        $ctx = stream_context_create(['http' => ['timeout' => 8]]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) $body = '';
    }
    return (string)$body;
}

// Fetch YouTube Data API
function fetch_youtube_api_data(): array {
    $cacheKey = 'yt_api_data_v3';
    $cached = rpbbl_cache_get($cacheKey, 1800); // 30 mins
    if ($cached !== null) return $cached;

    // 1. Fetch latest 15 uploads
    $uploadsUrl = "https://www.googleapis.com/youtube/v3/playlistItems?part=snippet,contentDetails&playlistId=" . YT_UPLOADS_PLAYLIST_ID . "&maxResults=15&key=" . YT_API_KEY;
    $uploadsData = json_decode(fetch_url($uploadsUrl), true);
    
    $items = [];
    if (!empty($uploadsData['items'])) {
        $videoIds = [];
        foreach ($uploadsData['items'] as $item) {
            $vid = $item['contentDetails']['videoId'] ?? '';
            if ($vid) {
                $videoIds[] = $vid;
                $thumb = $item['snippet']['thumbnails']['maxres']['url'] ?? $item['snippet']['thumbnails']['high']['url'] ?? $item['snippet']['thumbnails']['default']['url'] ?? '';
                if (empty($thumb)) $thumb = 'https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg';
                
                $items[$vid] = [
                    'youtube_id' => $vid,
                    'title' => $item['snippet']['title'],
                    'description' => $item['snippet']['description'],
                    'thumbnail' => $thumb,
                    'published_at' => $item['snippet']['publishedAt'],
                    'video_type' => 'long', // Default, will update below
                    'source' => 'api',
                ];
            }
        }
        
        // 2. Fetch durations for Shorts detection
        if (!empty($videoIds)) {
            $videosUrl = "https://www.googleapis.com/youtube/v3/videos?part=contentDetails&id=" . implode(',', $videoIds) . "&key=" . YT_API_KEY;
            $videosData = json_decode(fetch_url($videosUrl), true);
            if (!empty($videosData['items'])) {
                foreach ($videosData['items'] as $vItem) {
                    $vid = $vItem['id'];
                    $duration = $vItem['contentDetails']['duration'] ?? '';
                    // Duration format is ISO 8601 (e.g. PT59S, PT1M, PT1H2M10S)
                    try {
                        $interval = new DateInterval($duration);
                        $totalSeconds = ($interval->h * 3600) + ($interval->i * 60) + $interval->s;
                        // Shorts are typically under 61 seconds
                        if ($totalSeconds <= 61) {
                            $items[$vid]['video_type'] = 'short';
                        }
                    } catch (Exception $e) {
                        // Ignore parse errors, default to long
                    }
                }
            }
        }
    }

    // 3. Fetch channel playlists
    $playlistsUrl = "https://www.googleapis.com/youtube/v3/playlists?part=snippet&channelId=" . YT_CHANNEL_ID . "&maxResults=10&key=" . YT_API_KEY;
    $playlistsData = json_decode(fetch_url($playlistsUrl), true);
    
    $playlists = [];
    if (!empty($playlistsData['items'])) {
        foreach ($playlistsData['items'] as $pl) {
            $thumb = $pl['snippet']['thumbnails']['maxres']['url'] ?? $pl['snippet']['thumbnails']['high']['url'] ?? $pl['snippet']['thumbnails']['default']['url'] ?? '';
            $playlists[] = [
                'playlist_id' => $pl['id'],
                'title' => $pl['snippet']['title'],
                'description' => $pl['snippet']['description'],
                'thumbnail' => $thumb,
            ];
        }
    }

    // 4. Fetch past live sessions
    $liveUrl = "https://www.googleapis.com/youtube/v3/search?part=snippet&channelId=" . YT_CHANNEL_ID . "&eventType=completed&type=video&maxResults=3&order=date&key=" . YT_API_KEY;
    $liveData = json_decode(fetch_url($liveUrl), true);
    
    $live_sessions = [];
    if (!empty($liveData['items'])) {
        foreach ($liveData['items'] as $item) {
            $vid = $item['id']['videoId'] ?? '';
            if ($vid) {
                $thumb = $item['snippet']['thumbnails']['maxres']['url'] ?? $item['snippet']['thumbnails']['high']['url'] ?? $item['snippet']['thumbnails']['default']['url'] ?? '';
                if (empty($thumb)) $thumb = 'https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg';
                
                $live_sessions[] = [
                    'youtube_id' => $vid,
                    'title' => $item['snippet']['title'],
                    'description' => $item['snippet']['description'],
                    'thumbnail' => $thumb,
                    'published_at' => $item['snippet']['publishedAt'],
                ];
            }
        }
    }

    $result = [
        'items' => array_values($items),
        'playlists' => $playlists,
        'live_sessions' => $live_sessions
    ];

    if (!empty($items) || !empty($playlists)) {
        rpbbl_cache_set($cacheKey, $result);
        return $result;
    }
    
    return [];
}

try {
    // Step 1: Try DB-managed featured videos (if DB is ready)
    $dbItems = [];
    if (DB::isReady()) {
        try {
            $rows = DB::all(
                "SELECT youtube_id, title, description, playlist, topic_category, published_at
                 FROM videos WHERE status = 'active' AND is_featured = 1
                 ORDER BY published_at DESC LIMIT 6"
            );
            foreach ($rows as $r) {
                $dbItems[] = [
                    'youtube_id' => $r['youtube_id'],
                    'title' => $r['title'] ?: 'Untitled video',
                    'description' => $r['description'],
                    'thumbnail' => 'https://i.ytimg.com/vi/' . $r['youtube_id'] . '/hqdefault.jpg',
                    'published_at' => $r['published_at'],
                    'video_type' => 'long',
                    'source' => 'cms',
                ];
            }
        } catch (\Throwable $e) {}
    }

    $apiData = fetch_youtube_api_data();
    $items = !empty($apiData['items']) ? $apiData['items'] : [];
    $playlists = !empty($apiData['playlists']) ? $apiData['playlists'] : [];
    
    // Fallback if API totally failed
    if (empty($items) && empty($dbItems)) {
        $fallback = array_slice(YT_FALLBACK_VIDEOS, 0, 6);
        foreach ($fallback as &$v) {
            $v['thumbnail'] = 'https://i.ytimg.com/vi/' . $v['youtube_id'] . '/hqdefault.jpg';
            $v['source'] = 'fallback';
            $v['video_type'] = 'long';
        }
        $items = $fallback;
    } else if (empty($items) && !empty($dbItems)) {
        $items = $dbItems;
    }

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: public, max-age=1800'); // cache 30 min at CDN
    echo json_encode(['items' => $items, 'playlists' => $playlists, 'live_sessions' => ($apiData['live_sessions'] ?? [])], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;

} catch (\Throwable $e) {
    // Last-resort fallback
    $fallback = array_slice(YT_FALLBACK_VIDEOS, 0, 6);
    foreach ($fallback as &$v) {
        $v['thumbnail'] = 'https://i.ytimg.com/vi/' . $v['youtube_id'] . '/hqdefault.jpg';
        $v['source'] = 'fallback';
        $v['video_type'] = 'long';
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['items' => $fallback, 'playlists' => [], 'live_sessions' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
