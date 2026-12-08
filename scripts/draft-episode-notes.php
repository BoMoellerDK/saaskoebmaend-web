<?php

// Samler offentlige kilder til redigering. Skriver udkast til stdout.
$options = getopt('', ['feed:', 'limit:', 'episode:', 'days:']);
$feed = $options['feed'] ?? 'https://anchor.fm/s/10eb99934/podcast/rss';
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
    $chapter_source = $editorial[$guid]['chapters'] ?? ($chapters_by_video[$video] ?? []);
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
        'youtube' => $video ? "https://www.youtube.com/watch?v=$video" : null,
        'chapters' => (object)$chapter_source,
        'matching_guides' => (object)$guide_matches,
    ];
    if (count($drafts) >= $limit) break;
}

echo json_encode((object)$drafts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), "\n";
