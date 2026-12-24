const fs = require('fs');
const path = require('path');
const https = require('https');

const YT_CHANNEL_ID = 'UCAL0RSMSmps9eYXTa2CEVtg';
const YT_UPLOADS_PLAYLIST_ID = 'UUAL0RSMSmps9eYXTa2CEVtg';
const YT_API_KEY = process.env.YOUTUBE_API_KEY || '';

// In-memory cache for the serverless function (15 minutes)
let cache = {
  data: null,
  timestamp: 0
};
const CACHE_TTL_MS = 15 * 60 * 1000;

function fetchUrl(url, timeoutMs = 6000) {
  return new Promise((resolve, reject) => {
    const req = https.get(url, { headers: { 'User-Agent': 'RP-Beyond-Limits/1.0' } }, (res) => {
      let data = '';
      res.on('data', chunk => { data += chunk; });
      res.on('end', () => {
        if (res.statusCode >= 200 && res.statusCode < 300) {
          resolve(data);
        } else {
          reject(new Error(`HTTP ${res.statusCode}: ${data.slice(0, 100)}`));
        }
      });
    });
    req.on('error', reject);
    req.setTimeout(timeoutMs, () => {
      req.destroy();
      reject(new Error('Request timed out'));
    });
  });
}

function parseDurationToSeconds(duration) {
  if (!duration) return 0;
  const match = duration.match(/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/);
  if (!match) return 0;
  const hours = parseInt(match[1] || '0', 10);
  const minutes = parseInt(match[2] || '0', 10);
  const seconds = parseInt(match[3] || '0', 10);
  return (hours * 3600) + (minutes * 60) + seconds;
}

function parseRssFeed(xml) {
  const items = [];
  const entryRegex = /<entry>([\s\S]*?)<\/entry>/g;
  let match;
  while ((match = entryRegex.exec(xml)) !== null) {
    const entry = match[1];
    const idMatch = entry.match(/<yt:videoId>([^<]+)<\/yt:videoId>/);
    const titleMatch = entry.match(/<title>([^<]+)<\/title>/);
    const pubMatch = entry.match(/<published>([^<]+)<\/published>/);
    const descMatch = entry.match(/<media:description>([\s\S]*?)<\/media:description>/);
    
    if (idMatch && titleMatch) {
      const vid = idMatch[1];
      const title = titleMatch[1];
      const desc = descMatch ? descMatch[1].trim() : '';
      const isShort = (title + ' ' + desc).toLowerCase().includes('#short');
      items.push({
        youtube_id: vid,
        title: title,
        description: desc,
        thumbnail: `https://i.ytimg.com/vi/${vid}/hqdefault.jpg`,
        url: `https://www.youtube.com/watch?v=${vid}`,
        video_type: isShort ? 'Short' : 'Long',
        published_at: pubMatch ? pubMatch[1] : new Date().toISOString()
      });
    }
  }
  return items;
}

function getStaticFallback() {
  try {
    const filePath = path.join(process.cwd(), 'assets', 'data', 'videos.json');
    if (fs.existsSync(filePath)) {
      const raw = fs.readFileSync(filePath, 'utf8');
      return JSON.parse(raw);
    }
  } catch (err) {
    console.error('Failed to read static fallback:', err.message);
  }
  return { items: [], playlists: [], live_sessions: [] };
}

async function fetchFromYouTubeApi() {
  // 1. Fetch 15 latest uploads
  const uploadsUrl = `https://www.googleapis.com/youtube/v3/playlistItems?part=snippet,contentDetails&playlistId=${YT_UPLOADS_PLAYLIST_ID}&maxResults=15&key=${YT_API_KEY}`;
  const uploadsRaw = await fetchUrl(uploadsUrl);
  const uploadsData = JSON.parse(uploadsRaw);

  const items = [];
  const videoIds = [];
  for (const item of (uploadsData.items || [])) {
    const vid = item.contentDetails?.videoId;
    if (vid) {
      videoIds.push(vid);
      const thumb = item.snippet?.thumbnails?.maxres?.url || 
                    item.snippet?.thumbnails?.high?.url || 
                    item.snippet?.thumbnails?.default?.url || 
                    `https://i.ytimg.com/vi/${vid}/hqdefault.jpg`;
      items.push({
        youtube_id: vid,
        title: item.snippet.title,
        description: item.snippet.description || '',
        thumbnail: thumb,
        url: `https://www.youtube.com/watch?v=${vid}`,
        video_type: 'Long',
        published_at: item.snippet.publishedAt
      });
    }
  }

  // 2. Fetch video durations for Shorts detection
  if (videoIds.length > 0) {
    try {
      const vidUrl = `https://www.googleapis.com/youtube/v3/videos?part=contentDetails&id=${videoIds.join(',')}&key=${YT_API_KEY}`;
      const vidRaw = await fetchUrl(vidUrl);
      const vidData = JSON.parse(vidRaw);
      const durationMap = {};
      for (const v of (vidData.items || [])) {
        durationMap[v.id] = parseDurationToSeconds(v.contentDetails?.duration);
      }
      for (const it of items) {
        const secs = durationMap[it.youtube_id];
        if (secs && secs <= 61) {
          it.video_type = 'Short';
        }
      }
    } catch (e) {
      // Continue even if duration classification fails
    }
  }

  // 3. Fetch playlists
  let playlists = [];
  try {
    const plUrl = `https://www.googleapis.com/youtube/v3/playlists?part=snippet,contentDetails&channelId=${YT_CHANNEL_ID}&maxResults=50&key=${YT_API_KEY}`;
    const plRaw = await fetchUrl(plUrl);
    const plData = JSON.parse(plRaw);
    playlists = (plData.items || []).map(pl => {
      const thumb = pl.snippet?.thumbnails?.maxres?.url || 
                    pl.snippet?.thumbnails?.high?.url || 
                    pl.snippet?.thumbnails?.default?.url || 
                    'https://i.ytimg.com/vi/hqdefault.jpg';
      return {
        playlist_id: pl.id,
        title: pl.snippet?.title || '',
        description: pl.snippet?.description || '',
        thumbnail: thumb,
        item_count: pl.contentDetails?.itemCount || 0
      };
    });
  } catch (e) {
    // Continue without playlists
  }

  // 4. Fetch past live sessions
  let liveSessions = [];
  try {
    const liveUrl = `https://www.googleapis.com/youtube/v3/search?part=snippet&channelId=${YT_CHANNEL_ID}&eventType=completed&type=video&maxResults=3&order=date&key=${YT_API_KEY}`;
    const liveRaw = await fetchUrl(liveUrl);
    const liveData = JSON.parse(liveRaw);
    liveSessions = (liveData.items || []).map(item => {
      const vid = item.id?.videoId || '';
      const thumb = item.snippet?.thumbnails?.maxres?.url || 
                    item.snippet?.thumbnails?.high?.url || 
                    item.snippet?.thumbnails?.default?.url || 
                    `https://i.ytimg.com/vi/${vid}/hqdefault.jpg`;
      return {
        youtube_id: vid,
        title: item.snippet?.title || '',
        description: item.snippet?.description || '',
        thumbnail: thumb,
        published_at: item.snippet?.publishedAt || ''
      };
    }).filter(v => Boolean(v.youtube_id));
  } catch (e) {
    // Continue without live sessions
  }

  return { items, playlists, live_sessions: liveSessions };
}

async function fetchFromRss() {
  const rssUrl = `https://www.youtube.com/feeds/videos.xml?channel_id=${YT_CHANNEL_ID}`;
  const xml = await fetchUrl(rssUrl);
  const items = parseRssFeed(xml);
  const staticFallback = getStaticFallback();
  return {
    items,
    playlists: staticFallback.playlists || [],
    live_sessions: staticFallback.live_sessions || []
  };
}

module.exports = async (req, res) => {
  res.setHeader('Access-Control-Allow-Origin', '*');
  res.setHeader('Access-Control-Allow-Methods', 'GET, OPTIONS');
  res.setHeader('Cache-Control', 'public, s-maxage=900, stale-while-revalidate=86400');
  res.setHeader('Content-Type', 'application/json; charset=utf-8');

  if (req.method === 'OPTIONS') {
    return res.status(200).end();
  }

  const now = Date.now();
  if (cache.data && (now - cache.timestamp < CACHE_TTL_MS)) {
    return res.status(200).json(cache.data);
  }

  // 1. Try YouTube Data API v3 only if YOUTUBE_API_KEY env var is configured
  if (YT_API_KEY) {
    try {
      const result = await fetchFromYouTubeApi();
      if (result.items && result.items.length > 0) {
        cache = { data: result, timestamp: now };
        return res.status(200).json(result);
      }
    } catch (apiErr) {
      console.warn('YouTube Data API failed, trying RSS feed fallback:', apiErr.message);
    }
  }

  // 2. Try YouTube Channel RSS Feed
  try {
    const rssResult = await fetchFromRss();
    if (rssResult.items && rssResult.items.length > 0) {
      cache = { data: rssResult, timestamp: now };
      return res.status(200).json(rssResult);
    }
  } catch (rssErr) {
    console.warn('YouTube RSS feed failed, falling back to static JSON:', rssErr.message);
  }

  // 3. Fallback to static bundled data
  const fallback = getStaticFallback();
  return res.status(200).json(fallback);
};
