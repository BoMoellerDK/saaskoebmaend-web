<?php

function draft_video_from_episode_page($html, $number, $audio_url) {
    if ($audio_url === '' || !preg_match('#<script type="application/ld\+json">\s*(.*?)</script>#s', $html, $match)) {
        return null;
    }

    $graph = json_decode($match[1], true)['@graph'] ?? [];
    $episode = null;
    $video = null;
    foreach ($graph as $node) {
        if (($node['@type'] ?? null) === 'PodcastEpisode') $episode = $node;
        if (($node['@type'] ?? null) === 'VideoObject') $video = $node;
    }
    if (($episode['episodeNumber'] ?? null) !== $number || ($episode['associatedMedia']['contentUrl'] ?? null) !== $audio_url) {
        return null;
    }
    if (!preg_match('#^https://www\.youtube-nocookie\.com/embed/([A-Za-z0-9_-]{11})$#D', $video['embedUrl'] ?? '', $match)) {
        return null;
    }
    return $match[1];
}

function draft_chapters_from_video_description($html) {
    // Læs kun tidskoder i den udgivne videobeskrivelse.
    if (!preg_match('~"shortDescription"\s*:\s*("(?:[^"\\\\]|\\\\.)*")~s', $html, $description)
        || !preg_match('/"lengthSeconds"\s*:\s*"(\d+)"/', $html, $duration)) {
        return [];
    }
    $duration_seconds = (int)$duration[1];
    $chapters = [];
    $previous = -10;
    foreach (preg_split('/\R/u', json_decode($description[1]) ?? '') as $line) {
        if (!preg_match('/^\s*[\[(]?(\d{1,2}:[0-5]\d(?::[0-5]\d)?)[\])]?\s*[-–—:·]?\s*(\S.*?)\s*$/u', $line, $match)) continue;
        $seconds = 0;
        foreach (explode(':', $match[1]) as $part) $seconds = $seconds * 60 + (int)$part;
        if ($seconds - $previous < 10 || $seconds >= $duration_seconds) return [];
        $chapters[$seconds] = $match[2];
        $previous = $seconds;
    }
    return count($chapters) >= 3 && isset($chapters[0]) && $previous >= min(90, $duration_seconds / 2)
        ? $chapters
        : [];
}

// Samler offentlige kilder til redigering. Skriver udkast til stdout.
$options = getopt('', ['feed:', 'site:', 'limit:', 'episode:', 'days:']);
$default_feed = 'https://anchor.fm/s/10eb99934/podcast/rss';
$feed = $options['feed'] ?? $default_feed;
$site = $options['site'] ?? ($feed === $default_feed ? 'https://xn--saaskbmnd-m3a9q.dk' : '');
$limit = (int)($options['limit'] ?? 10);
$days = (int)($options['days'] ?? 0);
$selected = array_map('intval', (array)($options['episode'] ?? []));
if ($limit < 1 || $days < 0 || in_array(0, $selected, true)) {
    fwrite(STDERR, "Brug positive værdier for --limit og --episode, og 0 eller flere for --days.\n");
    exit(1);
}

$data = dirname(__DIR__) . '/data/';
$read_json = static function ($file) use ($data) {
    return json_decode(file_get_contents($data . $file), true, 512, JSON_THROW_ON_ERROR);
};
$approved = $read_json('episode-notes.json');
$catalog = $read_json('youtube-catalog-seed.json')['episodes'];
$chapters_by_video = $read_json('youtube-chapters.json');
$editorial = require $data . 'episode-editorial.php';
$guides = require $data . 'listening-guides.php';

$context = stream_context_create(['http' => ['timeout' => 20]]);
$rss = @simplexml_load_string((string)@file_get_contents($feed, false, $context), SimpleXMLElement::class, LIBXML_NONET);
if (!$rss || !isset($rss->channel->item)) {
    fwrite(STDERR, "Kunne ikke læse et RSS-feed med episoder.\n");
    exit(1);
}

$cutoff = $days ? time() - $days * 86400 : 0;
$drafts = [];
$items = iterator_to_array($rss->channel->item, false);
foreach ($items as $index => $item) {
    $number = (int)$item->children('itunes', true)->episode;
    if (!$number && preg_match('/(?:^|\s)(?:episode|ep|#)\s*(\d+)\b/i', (string)$item->title, $match)) {
        $number = (int)$match[1];
    }
    $number = $number ?: count($items) - $index;
    $guid = trim((string)$item->guid);
    if (!$guid || isset($approved[$guid]) || ($selected && !in_array($number, $selected, true))) continue;
    if ($cutoff && strtotime((string)$item->pubDate) < $cutoff) continue;

    $encoded = (string)$item->children('http://purl.org/rss/1.0/modules/content/')->encoded;
    $source = $encoded ?: (string)$item->description;
    $paragraphs = preg_replace('#</(?:p|li|div|h[1-6])>|<br\s*/?>#i', "\n", $source);
    $plain = html_entity_decode(strip_tags($paragraphs), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $plain = preg_replace('/[^\S\n]+/u', ' ', $plain);
    $plain = trim(preg_replace('/ *\n[\s\n]*/u', "\n\n", $plain));
    $video = $catalog[$number]['id'] ?? null;
    if (!$video && $site) {
        $episode_page = (string)@file_get_contents(rtrim($site, '/') . '/e/' . $number, false, $context);
        $audio_url = (string)($item->enclosure['url'] ?? $item->children('media', true)->content->attributes()->url ?? '');
        $video = draft_video_from_episode_page($episode_page, $number, $audio_url);
    }
    $chapter_source = $editorial[$guid]['chapters'] ?? ($chapters_by_video[$video] ?? []);
    $youtube_url = $video ? "https://www.youtube.com/watch?v=$video" : null;
    if (!$chapter_source && $youtube_url && $site) {
        $chapter_source = draft_chapters_from_video_description((string)@file_get_contents($youtube_url, false, $context));
    }
    $guide_matches = [];
    foreach ($guides as $slug => $guide) {
        foreach ($guide['sections'] as $section) {
            if (isset($section['episodes'][$guid])) {
                $guide_matches[$slug] = $guide['title'];
                break;
            }
        }
    }
    $drafts[$guid] = [
        'episode' => $number,
        'title' => (string)$item->title,
        'published' => (string)$item->pubDate,
        'rss_description' => $plain,
        'youtube' => $youtube_url,
        'chapters' => (object)$chapter_source,
        'matching_guides' => (object)$guide_matches,
    ];
    if (count($drafts) >= $limit) break;
}

echo json_encode((object)$drafts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
