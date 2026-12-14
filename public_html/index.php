<?php
require_once dirname(__DIR__) . '/lib/youtube-chapters.php';

// Konfiguration
$rss_url_default = 'https://anchor.fm/s/10eb99934/podcast/rss';
$rss_url   = getenv('SAASKOBMAEND_RSS_URL') ?: $rss_url_default;
$site_url  = 'https://xn--saaskbmnd-m3a9q.dk/'; // saaskøbmænd.dk – din kanoniske base-URL (punycode)
$short_url = 'https://saaskoebmaend.dk';      // ASCII-domæne til korte del-links (uden æ/ø/å)
$youtube_channel_id = 'UCEPkljgNMsbW3lNYZ-j6VHw';
$youtube_feed_url_default = 'https://www.youtube.com/feeds/videos.xml?channel_id=' . $youtube_channel_id;
$youtube_feed_url = getenv('SAASKOBMAEND_YOUTUBE_FEED_URL') ?: $youtube_feed_url_default;
$youtube_page_url_default = 'https://www.youtube.com/channel/' . $youtube_channel_id . '/videos?hl=en&gl=US';
$youtube_page_url = getenv('SAASKOBMAEND_YOUTUBE_PAGE_URL') ?: $youtube_page_url_default;

// Valgfri: manuelt cover art pr. episode (fx et Spotify-cover).
// OBS: Spotifys eget custom episode-cover kommer IKKE med i RSS-feedet – feedet
// indeholder kun ét billedfelt (itunes:image), som er det vi viser i forvejen.
// Vil du alligevel vise et andet billede på en bestemt episode, så angiv det her
// som  episodenummer => billed-URL  (afkommentér og udfyld efter behov):
$episode_image_overrides = [
    // 63 => 'https://eksempel.dk/mit-spotify-cover.jpg',
];

// Navn + beskrivelse på podcasten (bruges til SEO, schema.org og llms.txt)
$site_name = 'SaaS Købmænd';
$series_description = 'Hør SaaS Købmænd: ærlige samtaler med danske SaaS-iværksættere om forretning, vækst og livet som software-entreprenør.';

// Værterne (bruges til schema.org Person + llms.txt)
$hosts = [
    [
        'name'         => 'Anders Eiler',
        'slug'         => 'anders-eiler',
        'url'          => 'https://anderseiler.com',
        'linkedin'     => 'https://www.linkedin.com/in/anderseiler/',
        'image'        => '/assets/hosts/anders-eiler.jpg',
        'image_width'  => 1024,
        'image_height' => 1024,
        'role'         => 'Medvært på SaaS Købmænd og founder af Herodesk',
        'bio'          => 'SaaS-iværksætter og podcastvært. Står bag Herodesk.',
        'long_bio'     => 'Anders Eiler er dansk SaaS-iværksætter, founder af kundeserviceplatformen Herodesk og medvært på SaaS Købmænd. I podcasten deler han erfaringer fra arbejdet med at bygge og skalere en international softwarevirksomhed — fra produkt og kunder til organisation og hverdagen som founder.',
        'newsletter'   => 'https://anderseiler.com',
        'knowsAbout'   => ['SaaS', 'kundeservice', 'produktudvikling', 'international vækst', 'iværksætteri'],
        'companies'    => [
            ['name' => 'Herodesk', 'url' => 'https://herodesk.io'],
        ],
        'sameAs'       => ['https://anderseiler.com', 'https://www.linkedin.com/in/anderseiler/'],
    ],
    [
        'name'         => 'Bo Møller',
        'slug'         => 'bo-moeller',
        'url'          => 'https://bandeja.org',
        'linkedin'     => 'https://www.linkedin.com/in/moelleren/',
        'image'        => '/assets/hosts/bo-moeller.jpg',
        'image_width'  => 225,
        'image_height' => 225,
        'role'         => 'Medvært på SaaS Købmænd og serieiværksætter',
        'bio'          => 'Serieiværksætter med fokus på SaaS (Alunta, resOS, AnyHOA, PingPuffin m.fl.).',
        'long_bio'     => 'Bo Møller er dansk serieiværksætter og medvært på SaaS Købmænd. Han bygger og driver softwarevirksomheder og deler konkrete erfaringer med produktudvikling, salg, automatisering, opkøb og drift af en portefølje af SaaS-forretninger.',
        'newsletter'   => 'https://confirmsubscription.com/h/t/6839F4FAFC2AB8F0',
        'knowsAbout'   => ['SaaS', 'serieiværksætteri', 'automatisering', 'opkøb', 'salg', 'produktudvikling'],
        'companies'    => [
            ['name' => 'Alunta', 'url' => 'https://alunta.com'],
            ['name' => 'idguard.dk', 'url' => 'https://idguard.dk'],
            ['name' => 'AnyHOA', 'url' => 'https://anyhoa.com'],
            ['name' => 'resOS', 'url' => 'https://resos.com'],
            ['name' => 'PingPuffin', 'url' => 'https://pingpuffin.com'],
            ['name' => 'Octoreports', 'url' => 'https://octoreports.com'],
            ['name' => 'Morningscore', 'url' => 'https://morningscore.io'],
            ['name' => 'Boligforeningsweb', 'url' => 'https://boligforeningsweb.dk'],
        ],
        'sameAs'       => ['https://bandeja.org', 'https://www.linkedin.com/in/moelleren/'],
    ],
];

// Lyt-platforme (bruges til del-links + llms.txt)
$platforms = [
    'Apple Podcasts' => $short_url . '/apple',
    'Spotify'        => $short_url . '/spotify',
    'YouTube'        => $short_url . '/youtube',
];

// Kanoniske platform-profiler (til schema.org sameAs – binder podcastens identitet
// sammen på tværs af platforme, vigtigt for GEO/entity-genkendelse)
$platform_profiles = [
    'https://open.spotify.com/show/3PwjiFpVxnHuY3E6ARS8YN',
    'https://podcasts.apple.com/us/podcast/saas-k%C3%B8bm%C3%A6nd/id1810152143',
    'https://www.youtube.com/@saask%C3%B8bm%C3%A6nd',
];

// ===== Hjælpefunktioner =====
function dk_slugify($str) {
    $str = mb_strtolower($str, 'UTF-8');
    $repl = ['æ'=>'ae','ø'=>'oe','å'=>'aa','é'=>'e','á'=>'a','ö'=>'o','ü'=>'u','ä'=>'a'];
    $str = strtr($str, $repl);
    $str = html_entity_decode($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $str = preg_replace('~[^a-z0-9]+~', '-', $str);
    $str = preg_replace('~-+~', '-', $str);
    $str = trim($str, '-');
    return $str ?: 'episode';
}
function short_title_for_slug($title, $max_words = 6, $max_len = 42) {
    $title = trim(preg_replace('/\s+/', ' ', $title));
    $words = preg_split('/\s+/', $title);
    $words = array_slice($words, 0, $max_words);
    $short = implode(' ', $words);
    if (mb_strlen($short, 'UTF-8') > $max_len) $short = mb_substr($short, 0, $max_len, 'UTF-8');
    return $short;
}
function get_audio_url_from_item($item) {
    if (isset($item->enclosure)) return (string)$item->enclosure['url'];
    if ($item->children('media', true)->content) {
        return (string)$item->children('media', true)->content->attributes()->url;
    }
    return null;
}
function extract_episode_number_from_title($title) {
    if (preg_match('/(?:^|\s)(?:episode|ep|#)\s*(\d+)\b/i', $title, $m)) return (int)$m[1];
    return null;
}
function parse_clock_duration($text) {
    if (!preg_match('/^\d+(?::[0-5]\d){1,2}$/D', $text)) return null;
    $seconds = 0;
    foreach (explode(':', $text) as $part) $seconds = $seconds * 60 + (int)$part;
    return $seconds;
}
function parse_duration_seconds($item) {
    $itunes = $item->children('itunes', true);
    if (!empty($itunes->duration)) {
        $raw = trim((string)$itunes->duration);
        if (ctype_digit($raw)) return (int)$raw;
        $parts = explode(':', $raw);
        if (count($parts) === 3) {
            return ((int)$parts[0])*3600 + ((int)$parts[1])*60 + (int)$parts[2];
        } elseif (count($parts) === 2) {
            return ((int)$parts[0])*60 + (int)$parts[1];
        }
    }
    $media = $item->children('media', true);
    if ($media && $media->content) {
        $dur = $media->content->attributes()->duration ?? null;
        if ($dur !== null && ctype_digit((string)$dur)) return (int)$dur;
    }
    return null;
}
function format_duration($seconds) {
    if ($seconds === null) return null;
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    if ($h > 0) return sprintf('%d:%02d:%02d', $h, $m, $s);
    return sprintf('%d:%02d', $m, $s);
}
function format_views($views) {
    $views = (int)$views;
    if ($views >= 1000000) return rtrim(rtrim(number_format($views / 1000000, 1, ',', '.'), '0'), ',') . ' mio.';
    if ($views >= 1000) return rtrim(rtrim(number_format($views / 1000, 1, ',', '.'), '0'), ',') . 'k';
    return number_format($views, 0, ',', '.');
}
function youtube_thumbnail_srcset($video_id, $primary_thumbnail = '') {
    if (!preg_match('/^[A-Za-z0-9_-]{11}$/', (string)$video_id)) return '';
    $base = 'https://i.ytimg.com/vi/' . rawurlencode($video_id) . '/';
    $candidates = $base . 'mqdefault.jpg 320w, ' . $base . 'hqdefault.jpg 480w';
    if ($primary_thumbnail === '' || strpos($primary_thumbnail, '/sddefault.jpg') !== false || strpos($primary_thumbnail, '/maxresdefault.jpg') !== false) {
        $candidates .= ', ' . $base . 'sddefault.jpg 640w';
    }
    if ($primary_thumbnail === '' || strpos($primary_thumbnail, '/maxresdefault.jpg') !== false) {
        $candidates .= ', ' . $base . 'maxresdefault.jpg 1280w';
    }
    return $candidates;
}
function youtube_thumbnail_dimensions($thumbnail) {
    if (strpos((string)$thumbnail, '/maxresdefault.jpg') !== false) return [1280, 720];
    if (strpos((string)$thumbnail, '/sddefault.jpg') !== false) return [640, 480];
    if (strpos((string)$thumbnail, '/hqdefault.jpg') !== false) return [480, 360];
    if (strpos((string)$thumbnail, '/mqdefault.jpg') !== false) return [320, 180];
    return [1280, 720];
}
// Atom-feedet og kanalsiden giver kun hqdefault (480×360 med sorte kanter),
// som ser pixeleret ud i fuld bredde. YouTube svarer 404 for størrelser, der
// ikke findes, så nye matches tjekker én gang om maxres/sd findes. Et fund
// gemmes permanent via runtime-kataloget; et fravær spørges igen efter 6 timer,
// da YouTube kan generere maxres et stykke tid efter upload.
function youtube_thumbnail_url_exists($url) {
    if (strpos($url, 'file://') === 0) return is_file(substr($url, 7));
    $ctx = stream_context_create(['http' => [
        'method' => 'HEAD',
        'timeout' => 3,
        'ignore_errors' => true,
        'user_agent' => 'saaskobmaend-web/1.0',
    ]]);
    $headers = @get_headers($url, 0, $ctx);
    return is_array($headers) && isset($headers[0]) && preg_match('/\s200\s/', $headers[0] . ' ');
}
function youtube_upgrade_thumbnail($video_id, $thumbnail, $ttl = 21600) {
    if (!preg_match('/^[A-Za-z0-9_-]{11}$/', (string)$video_id)) return $thumbnail;
    if (strpos((string)$thumbnail, '/maxresdefault.jpg') !== false) return $thumbnail;
    $probe_base = getenv('SAASKOBMAEND_YOUTUBE_THUMBNAIL_PROBE_URL') ?: 'https://i.ytimg.com/vi/';
    $cache_file = sys_get_temp_dir() . '/saaskobmaend_ytthumb_' . md5($video_id . '|' . $probe_base . '|' . (string)getenv('SAASKOBMAEND_CACHE_NAMESPACE')) . '.txt';
    if (is_file($cache_file) && (time() - (int)@filemtime($cache_file) < $ttl)) {
        $cached = trim((string)@file_get_contents($cache_file));
        return $cached !== '' ? $cached : $thumbnail;
    }
    $sizes = strpos((string)$thumbnail, '/sddefault.jpg') !== false ? ['maxresdefault'] : ['maxresdefault', 'sddefault'];
    $best = '';
    foreach ($sizes as $size) {
        if (youtube_thumbnail_url_exists($probe_base . rawurlencode($video_id) . '/' . $size . '.jpg')) {
            $best = 'https://i.ytimg.com/vi/' . rawurlencode($video_id) . '/' . $size . '.jpg';
            break;
        }
    }
    @file_put_contents($cache_file, $best, LOCK_EX);
    return $best !== '' ? $best : $thumbnail;
}
function image_mime_type_from_url($url) {
    $path = parse_url((string)$url, PHP_URL_PATH);
    $extension = strtolower(pathinfo((string)$path, PATHINFO_EXTENSION));
    $types = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
    ];
    return $types[$extension] ?? null;
}
function normalize_match_title($title) {
    $title = html_entity_decode((string)$title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $title = mb_strtolower($title, 'UTF-8');
    $title = strtr($title, ['æ'=>'ae','ø'=>'oe','å'=>'aa','é'=>'e','á'=>'a','ö'=>'o','ü'=>'u','ä'=>'a']);
    $title = preg_replace('/\bsaas\s+koebmaend\s*(?:(?:episode|ep)\s*)?#?\s*\d+\b/', ' ', $title);
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $title));
}
const YOUTUBE_EPISODE_NUMBER_PATTERN = '/(?:\b(?:episode|ep\.?)\s*#?\s*|\bsaas\s+k(?:ø|oe)b(?:mænd|maend)\s+#)(\d+)\b/iu';
function extract_youtube_episode_number($title) {
    if (preg_match(YOUTUBE_EPISODE_NUMBER_PATTERN, (string)$title, $m)) return (int)$m[1];
    return null;
}
function youtube_title_similarity($episode_title, $video_title) {
    // Episodenummeret er et separat signal og skal ikke forbedre titelscoren.
    $a = normalize_match_title(preg_replace(YOUTUBE_EPISODE_NUMBER_PATTERN, ' ', $episode_title));
    $b = normalize_match_title(preg_replace(YOUTUBE_EPISODE_NUMBER_PATTERN, ' ', $video_title));
    if ($a === '' || $b === '') return 0.0;
    if ($a === $b) return 1.0;

    $stop = ['saas', 'koebmaend', 'episode', 'ep', 'og', 'i', 'af', 'at', 'en', 'et', 'til', 'fra', 'med', 'vi', 'det', 'de', 'den', 'der', 'som', 'man', 'for', 'paa', 'er', 'har', 'om'];
    $tokens_a = array_values(array_diff(array_unique(explode(' ', $a)), $stop));
    $tokens_b = array_values(array_diff(array_unique(explode(' ', $b)), $stop));
    $intersection = count(array_intersect($tokens_a, $tokens_b));
    $union = count(array_unique(array_merge($tokens_a, $tokens_b)));
    $jaccard = $union ? $intersection / $union : 0.0;
    $containment = min(count($tokens_a), count($tokens_b))
        ? $intersection / min(count($tokens_a), count($tokens_b))
        : 0.0;
    similar_text($a, $b, $sequence_percent);
    return 0.35 * $jaccard + 0.35 * $containment + 0.30 * ($sequence_percent / 100);
}
function episode_topics($title, $content) {
    $haystack = mb_strtolower(html_entity_decode(strip_tags($title . ' ' . $content), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'UTF-8');
    $rules = [
        'AI' => '/\b(ai|llm|chatgpt|kunstig intelligens|open source|machine learning)\b/u',
        'Salg' => '/\b(salg|saelg|sælg|kunde|kunder|marketing|markedsføring|pipeline)\b/u',
        'Vækst' => '/\b(vækst|vaekst|skalering|skalere|scale|milliard|international)\b/u',
        'Exit' => '/\b(exit|opkøb|opkoeb|solgt|sælge firma|saelge firma)\b/u',
        'Produkt' => '/\b(produkt|software|valider|idé|ide|saas)\b/u',
        'Iværksætteri' => '/\b(iværksætter|ivaerksaetter|firma|forretning|founder|arbejdsdag|job)\b/u',
    ];
    $topics = [];
    foreach ($rules as $label => $pattern) {
        if (preg_match($pattern, $haystack)) $topics[] = $label;
    }
    return $topics ?: ['SaaS'];
}
// Ren tekst-teaser fra (evt. HTML-)indhold: fjern tags, fold whitespace, klip til længde
function teaser($html, $limit, $ellipsis = true) {
    $text = strip_tags(preg_replace('#</?(?:p|br|div|li|h[1-6])\b[^>]*>#i', ' ', (string)$html));
    // Afkod entiteter (&quot; &amp; …) til ren tekst – ellers lækker de i llms.txt
    // og dobbelt-encodes (&amp;quot;) når output senere køres gennem htmlspecialchars.
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    if ($limit === null || mb_strlen($text, 'UTF-8') <= $limit) return $text;
    return mb_substr($text, 0, $limit, 'UTF-8') . ($ellipsis ? '…' : '');
}
// ISO 8601-varighed (fx "PT1H2M3S") til schema.org timeRequired
function iso8601_duration($seconds) {
    if (!$seconds) return null;
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    $out = 'PT';
    if ($h) $out .= $h . 'H';
    if ($m) $out .= $m . 'M';
    if ($s) $out .= $s . 'S';
    return $out === 'PT' ? 'PT0S' : $out;
}
// Sanitér HTML fra RSS-feedet: tillad kun en whitelist af tags, fjern ALLE
// attributter undtagen sikre href'er på <a> (strip_tags fjerner tags, men ikke
// fx onclick="" eller href="javascript:" på tilladte tags – derfor DOM-rensning).
function render_episode_description($html) {
    $html = (string)$html;
    if (trim($html) === '') return '';

    $allowed = ['p','br','strong','em','b','i','ul','ol','li','a','blockquote','h2','h3','h4','code','pre'];

    $plain = strip_tags($html);
    if ($plain === $html || !class_exists('DOMDocument')) {
        $plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/\R(?:[\h\x{200B}\x{FEFF}]*\R)+/u', "\n", trim($plain));
        return nl2br(htmlspecialchars($plain, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<?xml encoding="UTF-8"><div id="__wrap">' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();

    $xpath = new DOMXPath($doc);
    foreach (iterator_to_array($xpath->query('//*')) as $el) {
        if (!$el->parentNode) continue; // allerede fjernet som del af et droppet subtræ
        $tag = strtolower($el->nodeName);
        if ($tag === 'div' && $el->getAttribute('id') === '__wrap') continue; // wrapper

        if (!in_array($tag, $allowed, true)) {
            if (in_array($tag, ['script','style','template','noscript'], true)) {
                // Drop hele subtræet inkl. tekstindhold (ikke bare tagget)
                if ($el->parentNode) $el->parentNode->removeChild($el);
            } else {
                // Andre ikke-tilladte tags: pak indholdet ud (behold teksten)
                while ($el->firstChild) $el->parentNode->insertBefore($el->firstChild, $el);
                $el->parentNode->removeChild($el);
            }
            continue;
        }

        // Fjern alle attributter undtagen en sikker href på <a>
        for ($i = $el->attributes->length - 1; $i >= 0; $i--) {
            $attr = $el->attributes->item($i);
            $keep = $tag === 'a'
                && strtolower($attr->name) === 'href'
                && preg_match('#^(https?:|mailto:|/|\#)#i', trim($attr->value));
            if (!$keep) $el->removeAttribute($attr->name);
        }
        if ($tag === 'a' && $el->getAttribute('href') !== '') {
            $el->setAttribute('rel', 'noopener nofollow ugc');
            $el->setAttribute('target', '_blank');
        }
    }

    $wrap = $xpath->query('//*[@id="__wrap"]')->item(0);
    if (!$wrap) return '';

    // Spotify bruger både tomme afsnit og gentagne <br> til blanke linjer.
    $blank = '/^[\s\x{200B}\x{FEFF}]*$/u';
    foreach ($xpath->query('.//p[not(ancestor::pre)]', $wrap) as $paragraph) {
        if (preg_match($blank, $paragraph->textContent)) $paragraph->parentNode->removeChild($paragraph);
    }

    $blocks = ['p', 'ul', 'ol', 'li', 'blockquote', 'h2', 'h3', 'h4', 'pre'];
    $start_of_block = true;
    $pending_break = null;
    foreach ($xpath->query('.//node()[not(ancestor::pre)]', $wrap) as $node) {
        if ($node->nodeName === 'br') {
            if ($start_of_block || $pending_break) $node->parentNode->removeChild($node);
            else $pending_break = $node;
        } elseif (in_array($node->nodeName, $blocks, true)) {
            if ($pending_break) $pending_break->parentNode->removeChild($pending_break);
            $pending_break = null;
            $start_of_block = true;
        } elseif ($node instanceof DOMText && !preg_match($blank, $node->textContent)) {
            $pending_break = null;
            $start_of_block = false;
        }
    }
    if ($pending_break) $pending_break->parentNode->removeChild($pending_break);

    $out = '';
    foreach ($wrap->childNodes as $c) $out .= $doc->saveHTML($c);
    return $out;
}
function read_episode_notes() {
    return json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/episode-notes.json'), true) ?? [];
}
function episode_rss_lead($content) {
    foreach (preg_split('~</(?:p|div)>|\R\h*\R~i', $content) as $block) {
        $text = teaser($block, null);
        if ($text === '') continue;
        if (mb_strlen($text, 'UTF-8') <= 320) return $text;
        $excerpt = mb_substr($text, 0, 320, 'UTF-8');
        return preg_replace('/\s+\S*$/u', '', $excerpt) . '…';
    }
    return '';
}
// Fjern tomme felter (null, '', []) rekursivt fra et JSON-LD-træ
function ld_clean($v) {
    if (!is_array($v)) return $v;
    $out = [];
    foreach ($v as $k => $val) {
        $val = ld_clean($val);
        if ($val === null || $val === '' || $val === []) continue;
        $out[$k] = $val;
    }
    return $out;
}

// Skriv en ny fallback atomisk, så et afbrudt write aldrig ødelægger den
// sidst kendte gode version. Fejl ignoreres: nogle webhoteller er read-only.
function save_atomic_file($path, $contents) {
    $directory = dirname($path);
    if (!is_dir($directory) || !is_writable($directory)) return false;
    $temporary = @tempnam($directory, '.rss-');
    if ($temporary === false) return false;
    $written = @file_put_contents($temporary, $contents, LOCK_EX);
    @chmod($temporary, 0644);
    if ($written === false || !@rename($temporary, $path)) {
        @unlink($temporary);
        return false;
    }
    return true;
}

function apple_episode_id($guid) {
    if ($guid === '') return null;
    $podcast_id = '1810152143';
    $lookup_url = getenv('SAASKOBMAEND_APPLE_LOOKUP_URL')
        ?: 'https://itunes.apple.com/lookup?id=' . $podcast_id . '&entity=podcastEpisode&limit=200&country=dk';
    $cache_file = sys_get_temp_dir() . '/saaskobmaend_apple_' . md5($lookup_url . '|' . getenv('SAASKOBMAEND_CACHE_NAMESPACE')) . '.json';
    $cached = json_decode((string)@file_get_contents($cache_file), true);
    $ids = $cached['episodes'] ?? [];
    if (isset($ids[$guid]) || time() - ($cached['checked_at'] ?? 0) < 900) return $ids[$guid] ?? null;

    $context = stream_context_create(['http' => ['timeout' => 3]]);
    $catalog = json_decode((string)@file_get_contents($lookup_url, false, $context), true);
    foreach (($catalog['results'] ?? []) as $episode) {
        if ((string)($episode['collectionId'] ?? '') !== $podcast_id || empty($episode['episodeGuid'])) continue;
        $id = (string)($episode['trackId'] ?? '');
        if (ctype_digit($id)) $ids[$episode['episodeGuid']] = $id;
    }
    save_atomic_file($cache_file, json_encode(['checked_at' => time(), 'episodes' => $ids]));
    return $ids[$guid] ?? null;
}

function episode_platform_links($episode) {
    $catalog = json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/podcast-platform-episodes.json'), true);
    $saved = $catalog[$episode['guid']] ?? [];
    $apple_id = $saved['apple'] ?? apple_episode_id($episode['guid']);
    $apple_url = 'https://podcasts.apple.com/dk/podcast/id1810152143';
    $platform_links = ['Apple Podcasts' => $apple_id ? $apple_url . '?i=' . $apple_id : $apple_url];
    if (!empty($saved['spotify'])) {
        $platform_links['Spotify'] = 'https://open.spotify.com/episode/' . $saved['spotify'];
    } elseif (preg_match('#^https://(?:podcasters\.spotify\.com/pod/show|creators\.spotify\.com/pod/profile)/saas-koebmaend/episodes/[^/]+$#D', $episode['rss_link'])) {
        $platform_links['Spotify'] = $episode['rss_link'];
    }
    if ($episode['youtube_id']) $platform_links['YouTube'] = 'https://www.youtube.com/watch?v=' . $episode['youtube_id'];
    return $platform_links;
}

// Tjek oftere omkring mandagens udgivelse. Dansk tid følger automatisk
// sommer-/vintertid og er uafhængig af webserverens standardtidszone.
function rss_cache_ttl($now = null) {
    $local_time = ($now ?: new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('Europe/Copenhagen'));
    $clock = $local_time->format('H:i');
    return $local_time->format('N') === '1' && $clock >= '06:55' && $clock < '07:15' ? 60 : 900;
}

// Hent RSS med to lag cache: hurtig system-cache og en permanent, deployet
// snapshot-fil. Sitet virker derfor også efter genstart, hvis Anchor er nede.
function fetch_rss_cached($rss_url, $ttl = 900, $fallback_file = null) {
    $cache_namespace = (string)getenv('SAASKOBMAEND_CACHE_NAMESPACE');
    $cache_file = sys_get_temp_dir() . '/saaskobmaend_rss_' . md5($rss_url . '|' . $cache_namespace) . '.xml';

    // 1) Frisk cache? Brug den.
    if (is_file($cache_file) && (time() - (int)@filemtime($cache_file) < $ttl)) {
        $xml = @file_get_contents($cache_file);
        if ($xml !== false) {
            $rss = @simplexml_load_string($xml);
            if ($rss) return $rss;
        }
    }

    // 2) Hent friskt feed (med timeout, så en langsom server ikke hænger sitet).
    $ctx = stream_context_create([
        'http' => ['timeout' => 8, 'user_agent' => 'saaskobmaend-web/1.0'],
        'https'=> ['timeout' => 8],
    ]);
    $xml = @file_get_contents($rss_url, false, $ctx);
    if ($xml !== false) {
        $rss = @simplexml_load_string($xml);
        if ($rss) {
            @file_put_contents($cache_file, $xml, LOCK_EX);
            if ($fallback_file) save_atomic_file($fallback_file, $xml);
            return $rss;
        }
    }

    // 3) Hentning fejlede – fald tilbage på (evt. forældet) cache.
    if (is_file($cache_file)) {
        $xml = @file_get_contents($cache_file);
        if ($xml !== false) {
            $rss = @simplexml_load_string($xml);
            if ($rss) return $rss;
        }
    }

    // 4) Også system-cachen er væk/defekt: brug den deployede sidste kendte
    // gode version. Det dækker bl.a. et server-restart under Anchor-nedetid.
    if ($fallback_file && is_file($fallback_file)) {
        $xml = @file_get_contents($fallback_file);
        if ($xml !== false) {
            $rss = @simplexml_load_string($xml);
            if ($rss) {
                @file_put_contents($cache_file, $xml, LOCK_EX);
                return $rss;
            }
        }
    }
    return false;
}

// Indlæs permanente episode→video-matches. Seed-filen deployes med sitet;
// runtime-filen opdateres af PHP og overlever servergenstart uden at blive
// overskrevet af senere deployments.
function read_youtube_catalog($catalog_file) {
    $payload = json_decode((string)@file_get_contents($catalog_file), true);
    return is_array($payload['episodes'] ?? null) ? $payload : ['episodes' => []];
}

function normalize_youtube_episode_catalog($entries) {
    $episodes = [];
    foreach ($entries as $episode_number => $video) {
        $episode_number = (int)$episode_number;
        if ($episode_number < 1 || !is_array($video) || empty($video['id']) || !preg_match('/^[A-Za-z0-9_-]{11}$/', $video['id'])) continue;
        $video['title'] = (string)($video['title'] ?? '');
        $video['title_key'] = normalize_match_title($video['title']);
        $video['thumbnail'] = (string)($video['thumbnail'] ?? ('https://i.ytimg.com/vi/' . rawurlencode($video['id']) . '/maxresdefault.jpg'));
        $video['date_iso'] = (string)($video['date_iso'] ?? '');
        $video['published_iso'] = (string)($video['published_iso'] ?? '');
        $video['views'] = (int)($video['views'] ?? 0);
        $episodes[$episode_number] = $video;
    }
    return $episodes;
}

function save_youtube_episode_catalog($catalog_file, $channel_id, $episodes, $original_episodes) {
    $lock_file = sys_get_temp_dir() . '/saaskobmaend_youtube_catalog_' . md5($catalog_file) . '.lock';
    $lock = @fopen($lock_file, 'c');
    if ($lock === false) return false;
    try {
        if (!flock($lock, LOCK_EX)) return false;
        $existing = read_youtube_catalog($catalog_file);
        $current = $existing['episodes'];
        // Et langsomt request må kun ændre poster, der stadig svarer til dets
        // udgangspunkt. Bevar uafhængige og nyere writes fra andre requests.
        $updates = [];
        foreach (array_keys($episodes + $original_episodes) as $number) {
            $original = $original_episodes[$number] ?? null;
            $updated = $episodes[$number] ?? null;
            if ($original == $updated || ($current[$number] ?? null) != $original) continue;
            if ($updated === null) {
                unset($current[$number]);
            } elseif (($updated['match'] ?? '') === 'seed-metadata') {
                $current[$number] = $updated;
            } else {
                $updates[$number] = $updated;
            }
        }
        $active_ids = [];
        foreach ($current as $number => $video) {
            if (isset($video['id']) && ($video['match'] ?? '') !== 'seed-metadata') $active_ids[$number] = $video['id'];
        }
        foreach ($updates as $number => $video) {
            $owner = array_search($video['id'], $active_ids, true);
            if ($owner !== false && $owner !== $number) continue;
            $current[$number] = $video;
            $active_ids[$number] = $video['id'];
        }
        if (($existing['channel_id'] ?? '') === $channel_id && $existing['episodes'] == $current) return true;
        ksort($current, SORT_NUMERIC);
        $payload = [
            'channel_id' => $channel_id,
            'updated_at' => date('c'),
            'episodes' => $current,
        ];
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        return $json !== false ? save_atomic_file($catalog_file, $json . "\n") : false;
    } finally {
        fclose($lock);
    }
}

function youtube_text_value($value) {
    if (!is_array($value)) return '';
    if (isset($value['simpleText'])) return trim((string)$value['simpleText']);
    if (isset($value['content'])) return trim((string)$value['content']);
    if (!empty($value['runs']) && is_array($value['runs'])) {
        $parts = [];
        foreach ($value['runs'] as $run) {
            if (is_array($run) && isset($run['text'])) $parts[] = (string)$run['text'];
        }
        return trim(implode('', $parts));
    }
    return '';
}

// YouTubes kanal-side indeholder data som JSON i ytInitialData. Udtræk JSON-
// objektet med en lille balanceret parser i stedet for en skrøbelig regex, da
// titler og metadata lovligt kan indeholde både klammer og citationstegn.
function youtube_initial_data_from_html($html) {
    $markers = ['var ytInitialData = ', 'window["ytInitialData"] = '];
    foreach ($markers as $marker) {
        $marker_pos = strpos((string)$html, $marker);
        if ($marker_pos === false) continue;
        $start = strpos((string)$html, '{', $marker_pos + strlen($marker));
        if ($start === false) continue;

        $depth = 0;
        $in_string = false;
        $escaped = false;
        $length = strlen((string)$html);
        for ($i = $start; $i < $length; $i++) {
            $char = $html[$i];
            if ($in_string) {
                if ($escaped) $escaped = false;
                elseif ($char === '\\') $escaped = true;
                elseif ($char === '"') $in_string = false;
                continue;
            }
            if ($char === '"') $in_string = true;
            elseif ($char === '{') $depth++;
            elseif ($char === '}' && --$depth === 0) {
                $data = json_decode(substr($html, $start, $i - $start + 1), true);
                if (is_array($data)) return $data;
                break;
            }
        }
    }
    return null;
}

function youtube_views_from_text($text, $is_view_count = false) {
    $text = strtolower(str_replace(["\xc2\xa0", ' '], ['', ''], trim((string)$text)));
    $pattern = $is_view_count ? '/^([0-9][0-9.,]*)([kmb]?)(?:views?)?$/' : '/([0-9][0-9.,]*)([kmb]?)views?/';
    if (!preg_match($pattern, $text, $match)) return 0;
    $number = $match[1];
    $suffix = $match[2];
    if ($suffix !== '') {
        $value = (float)str_replace(',', '.', $number);
        $multipliers = ['k' => 1000, 'm' => 1000000, 'b' => 1000000000];
        return (int)round($value * $multipliers[$suffix]);
    }
    return (int)preg_replace('/[^0-9]/', '', $number);
}

function youtube_relative_timestamp($text) {
    $text = strtolower(trim((string)$text));
    if ($text === 'today') return time();
    if ($text === 'yesterday') return strtotime('-1 day');
    if (!preg_match('/(?:streamed|premiered)?\s*(\d+)\s+(minute|min|hour|hr|day|week|month|year)s?\s+ago/u', $text, $match)) return null;
    $unit = ['min' => 'minute', 'hr' => 'hour'][$match[2]] ?? $match[2];
    $timestamp = strtotime('-' . (int)$match[1] . ' ' . $unit);
    return $timestamp === false ? null : $timestamp;
}

function youtube_is_shorts_url($url) {
    return strpos((string)parse_url($url, PHP_URL_PATH), '/shorts/') === 0;
}

function youtube_duration_matches($video, $audio_seconds) {
    $video_seconds = $video['duration_seconds'] ?? 0;
    if ($audio_seconds <= 0 || $video_seconds <= 0) return false;
    // Tillad fx forskellig intro/outro, men højst 4 % af lydsporet og højst 90 sekunder.
    return abs($video_seconds - $audio_seconds) <= min(90, $audio_seconds * 0.04);
}

function youtube_video_from_page_renderer($renderer) {
    if (!is_array($renderer)) return null;
    $endpoint = $renderer['navigationEndpoint'] ?? [];
    if (isset($endpoint['reelWatchEndpoint']) || youtube_is_shorts_url($endpoint['commandMetadata']['webCommandMetadata']['url'] ?? '')) return null;
    $video_id = trim((string)($renderer['videoId'] ?? ''));
    if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $video_id)) return null;
    $title = youtube_text_value($renderer['title'] ?? []);
    if ($title === '') return null;
    $published_text = youtube_text_value($renderer['publishedTimeText'] ?? []);
    $published_ts = youtube_relative_timestamp($published_text);
    return [
        'id' => $video_id,
        'title' => $title,
        'title_key' => normalize_match_title($title),
        'date_iso' => $published_ts ? gmdate('Y-m-d', $published_ts) : '',
        // Kanalsiden viser relative tider. Gem ved midnat, så samme "1 hour
        // ago" ikke omskriver runtime-kataloget ved hvert request.
        'published_iso' => $published_ts ? gmdate('Y-m-d\T00:00:00\Z', $published_ts) : '',
        'thumbnail' => 'https://i.ytimg.com/vi/' . rawurlencode($video_id) . '/hqdefault.jpg',
        'views' => youtube_views_from_text(youtube_text_value($renderer['viewCountText'] ?? [])),
        'duration_seconds' => parse_clock_duration(youtube_text_value($renderer['lengthText'] ?? [])),
    ];
}

function youtube_video_from_page_lockup($lockup) {
    if (!is_array($lockup)) return null;
    if (($lockup['contentType'] ?? 'LOCKUP_CONTENT_TYPE_VIDEO') !== 'LOCKUP_CONTENT_TYPE_VIDEO') return null;
    $video_id = trim((string)($lockup['contentId'] ?? ''));
    if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $video_id)) return null;
    $metadata = $lockup['metadata']['lockupMetadataViewModel'] ?? [];
    $title = youtube_text_value($metadata['title'] ?? []);
    if ($title === '') return null;

    $views = 0;
    $published_ts = null;
    $duration_seconds = null;
    foreach (($lockup['contentImage']['thumbnailViewModel']['overlays'] ?? []) as $overlay) {
        foreach (($overlay['thumbnailBottomOverlayViewModel']['badges'] ?? []) as $badge) {
            $duration_seconds = parse_clock_duration($badge['thumbnailBadgeViewModel']['text'] ?? '');
            if ($duration_seconds !== null) break 2;
        }
    }
    $rows = $metadata['metadata']['contentMetadataViewModel']['metadataRows'] ?? [];
    foreach ($rows as $row) {
        foreach (($row['metadataParts'] ?? []) as $part) {
            $text = youtube_text_value($part['text'] ?? []);
            if ($views === 0) {
                $is_view_count = ($part['leadingIcon']['name'] ?? '') === 'PLAY_ARROW_OUTLINED';
                $views = youtube_views_from_text($text, $is_view_count);
            }
            if ($published_ts === null) $published_ts = youtube_relative_timestamp($part['accessibilityLabel'] ?? $text);
        }
    }
    return [
        'id' => $video_id,
        'title' => $title,
        'title_key' => normalize_match_title($title),
        'date_iso' => $published_ts ? gmdate('Y-m-d', $published_ts) : '',
        'published_iso' => $published_ts ? gmdate('Y-m-d\T00:00:00\Z', $published_ts) : '',
        'thumbnail' => 'https://i.ytimg.com/vi/' . rawurlencode($video_id) . '/hqdefault.jpg',
        'views' => $views,
        'duration_seconds' => $duration_seconds,
    ];
}

function youtube_videos_from_page_html($html) {
    return youtube_videos_from_page_data(youtube_initial_data_from_html($html));
}

function youtube_videos_from_page_data($data) {
    if (!is_array($data)) return [];
    $videos = [];
    $walk = function ($value) use (&$walk, &$videos) {
        if (!is_array($value)) return;
        if (isset($value['videoRenderer'])) {
            $video = youtube_video_from_page_renderer($value['videoRenderer']);
            if ($video) $videos[$video['id']] = $video;
        }
        if (isset($value['lockupViewModel'])) {
            $video = youtube_video_from_page_lockup($value['lockupViewModel']);
            if ($video) $videos[$video['id']] = $video;
        }
        foreach ($value as $child) if (is_array($child)) $walk($child);
    };
    $walk($data);
    return array_values($videos);
}

function fetch_youtube_page_html_cached($page_url, $ttl = 900) {
    if (!$page_url) return false;
    $cache_namespace = (string)getenv('SAASKOBMAEND_CACHE_NAMESPACE');
    $cache_file = sys_get_temp_dir() . '/saaskobmaend_youtube_page_' . md5($page_url . '|' . $cache_namespace) . '.html';
    [$html] = fetch_youtube_resource_cached($page_url, $cache_file, $ttl, function ($html) {
        return youtube_videos_from_page_html($html) ? $html : false;
    });
    return $html;
}

function fetch_youtube_resource_cached($url, $cache_file, $ttl, $prepare, $timeout = 8) {
    $previous = @file_get_contents($cache_file);
    if ($previous !== false && time() - (int)@filemtime($cache_file) < $ttl) return [$previous, true];

    // Ét request opdaterer siden. Resten bruger den senest kendte version.
    // Forsøg også kun én gang i minuttet, hvis YouTube svarer med fejl.
    $lock = @fopen($cache_file . '.lock', 'c+');
    if ($lock === false) return [$previous, false];
    if (!flock($lock, LOCK_EX | LOCK_NB)) {
        fclose($lock);
        return [$previous, false];
    }
    try {
        $last_attempt = (int)stream_get_contents($lock);
        if (time() - $last_attempt < 60) {
            clearstatcache(true, $cache_file);
            return [@file_get_contents($cache_file), time() - (int)@filemtime($cache_file) < $ttl];
        }
        ftruncate($lock, 0);
        rewind($lock);
        fwrite($lock, (string)time());
        fflush($lock);
        $ctx = stream_context_create([
            'http' => [
                'timeout' => $timeout,
                'user_agent' => 'saaskobmaend-web/1.0',
                'header' => "Accept-Language: en-US,en;q=0.9\r\n",
            ],
            'https' => ['timeout' => $timeout],
        ]);
        $fresh = @file_get_contents($url, false, $ctx);
        $prepared = $fresh === false ? false : $prepare($fresh);
        if ($prepared !== false) {
            save_atomic_file($cache_file, $prepared);
            return [$prepared, true];
        }
    } finally {
        fclose($lock);
    }
    return [$previous, false];
}

function fetch_youtube_chapters($video_id) {
    $watch_url = (getenv('SAASKOBMAEND_YOUTUBE_WATCH_URL_PREFIX') ?: 'https://www.youtube.com/watch?v=') . rawurlencode($video_id);
    $cache_key = md5($watch_url . '|' . getenv('SAASKOBMAEND_CACHE_NAMESPACE'));
    $cache_file = sys_get_temp_dir() . '/saaskobmaend_youtube_chapters_' . $cache_key . '.json';
    [$json] = fetch_youtube_resource_cached($watch_url, $cache_file, 900, function ($html) use ($video_id) {
        $chapters = youtube_chapters_from_watch_page($html, $video_id);
        return $chapters === null ? false : json_encode($chapters, JSON_UNESCAPED_UNICODE);
    }, 3);
    return $json === false ? [] : (json_decode($json, true) ?? []);
}

function fetch_youtube_popular_views($page_url, $ttl = 21600) {
    $cache_namespace = (string)getenv('SAASKOBMAEND_CACHE_NAMESPACE');
    $cache_file = sys_get_temp_dir() . '/saaskobmaend_youtube_popular_' . md5($page_url . '|' . $cache_namespace) . '.json';
    $cached = is_file($cache_file) ? json_decode((string)@file_get_contents($cache_file), true) : null;
    if (is_array($cached) && time() - (int)@filemtime($cache_file) < $ttl) return $cached;
    $previous = $cached ?: json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/youtube-popular-views.json'), true);
    if (!is_array($previous)) $previous = [];

    // Ét request opdaterer cachen, mens samtidige besøg får sidst kendte tal.
    $lock = @fopen($cache_file . '.lock', 'c');
    if ($lock === false) return $previous;
    try {
        if (!flock($lock, LOCK_EX | LOCK_NB)) return $previous;
        clearstatcache(true, $cache_file);
        $refreshed = is_file($cache_file) && time() - (int)@filemtime($cache_file) < $ttl
            ? json_decode((string)@file_get_contents($cache_file), true)
            : null;
        if (is_array($refreshed)) return $refreshed;

        $views = fetch_youtube_popular_views_from_page($page_url, $ttl);
        // Behold sidste kendte topliste, hvis svaret har for få visningstal.
        $views = count($views) >= 4 ? $views : $previous;
        save_atomic_file($cache_file, json_encode($views));
        return $views;
    } finally {
        fclose($lock);
    }
}

function fetch_youtube_popular_views_from_page($page_url, $ttl) {
    // Genbrug fortsættelsestokenet bag kanalens offentlige Popular-knap.
    $html = fetch_youtube_page_html_cached($page_url, $ttl);
    $data = youtube_initial_data_from_html($html);
    $token = null;
    foreach (($data['contents']['twoColumnBrowseResultsRenderer']['tabs'] ?? []) as $tab) {
        $header = $tab['tabRenderer']['content']['richGridRenderer']['header'] ?? [];
        foreach (($header['chipBarViewModel']['chips'] ?? []) as $item) {
            $chip = $item['chipViewModel'] ?? [];
            if (($chip['text'] ?? '') !== 'Popular') continue;
            $token = $chip['tapCommand']['innertubeCommand']['continuationCommand']['token'] ?? null;
            break 2;
        }
    }

    if (!is_string($token) || $token === '' || !preg_match('/"INNERTUBE_CLIENT_VERSION"\s*:\s*"([\d.]+)"/', (string)$html, $version)) {
        return [];
    }
    $body = json_encode([
        'context' => ['client' => ['clientName' => 'WEB', 'clientVersion' => $version[1], 'hl' => 'en', 'gl' => 'US']],
        'continuation' => $token,
    ]);
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => $body,
        'timeout' => 4,
        'follow_location' => 0,
    ]]);
    $response = @file_get_contents('https://www.youtube.com/youtubei/v1/browse', false, $context);
    $views = [];
    foreach (youtube_videos_from_page_data(json_decode((string)$response, true)) as $video) {
        if ($video['views'] > 0) $views[$video['id']] = $video['views'];
    }
    return $views;
}

// Atom-feedet leverer præcise udgivelsesdatoer, mens videosiden leverer varigheder
// og kan finde hele afsnit, der er skubbet ud af Atom-feedet af Shorts.
function fetch_youtube_cached($feed_url, $ttl, $episode_catalog, $page_url, $needs_discovery) {
    $cache_namespace = (string)getenv('SAASKOBMAEND_CACHE_NAMESPACE');
    $cache_key = md5($feed_url . '|' . $cache_namespace);
    $cache_file = sys_get_temp_dir() . '/saaskobmaend_youtube_' . $cache_key . '.xml';
    // Den tidligere historik blev gemt uden at skelne mellem videoer og Shorts.
    $history_file = sys_get_temp_dir() . '/saaskobmaend_youtube_video_history_' . $cache_key . '.json';
    $feed_has_videos = false;
    $short_ids = [];
    $videos_by_id = [];

    // Genbrug tidligere fundne videoer, når de er faldet ud af Atom-feedet.
    if (is_file($history_file)) {
        $stored = json_decode((string)@file_get_contents($history_file), true);
        if (is_array($stored)) {
            foreach ($stored as $video) {
                if (is_array($video) && !empty($video['id']) && preg_match('/^[A-Za-z0-9_-]{11}$/', $video['id'])) {
                    $videos_by_id[$video['id']] = $video;
                }
            }
        }
    }
    // Det permanente katalog er autoritativt over ældre temp-data, bl.a. når
    // en konkret video kræver sddefault frem for en ikke-eksisterende maxres.
    foreach ($episode_catalog as $video) $videos_by_id[$video['id']] = $video;

    [$xml, $feed_fresh] = fetch_youtube_resource_cached($feed_url, $cache_file, $ttl, function ($content) {
        $feed = @simplexml_load_string($content);
        return $feed !== false && $feed->getName() === 'feed' ? $content : false;
    });
    $feed = $xml !== false ? @simplexml_load_string($xml) : false;
    if ($feed) {
        foreach ($feed->entry as $entry) {
            $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
            $media = $entry->children('http://search.yahoo.com/mrss/');
            $video_id = trim((string)$yt->videoId);
            if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $video_id)) continue;
            foreach ($entry->link as $link) {
                if (youtube_is_shorts_url((string)$link['href'])) {
                    $short_ids[$video_id] = true;
                    continue 2;
                }
            }
            $feed_has_videos = true;
            $published_ts = strtotime((string)$entry->published);
            $views = 0;
            if (isset($media->group->community->statistics)) {
                $views = (int)$media->group->community->statistics->attributes()->views;
            }
            $feed_thumbnail = '';
            if (isset($media->group->thumbnail)) {
                $thumbnail_attributes = $media->group->thumbnail->attributes();
                $feed_thumbnail = trim((string)($thumbnail_attributes['url'] ?? ''));
            }
            $feed_video = [
                'id' => $video_id,
                'title' => (string)$entry->title,
                'title_key' => normalize_match_title((string)$entry->title),
                'date_iso' => $published_ts ? gmdate('Y-m-d', $published_ts) : '',
                'published_iso' => $published_ts ? gmdate('c', $published_ts) : '',
                // Atom-feedets thumbnail eksisterer med sikkerhed. Højere opløsninger
                // kommer fra kataloget eller youtube_upgrade_thumbnail() ved match.
                'thumbnail' => $feed_thumbnail ?: ('https://i.ytimg.com/vi/' . rawurlencode($video_id) . '/hqdefault.jpg'),
                'views' => $views,
            ];
            $previous = $videos_by_id[$video_id] ?? [];
            foreach (['date_iso', 'published_iso', 'views'] as $field) {
                if (empty($feed_video[$field]) && !empty($previous[$field])) $feed_video[$field] = $previous[$field];
            }
            $videos_by_id[$video_id] = $feed_video + $previous;
        }
    }

    if ($needs_discovery || !$feed_fresh || !$feed_has_videos) {
        foreach (youtube_videos_from_page_html(fetch_youtube_page_html_cached($page_url, $ttl)) as $page_video) {
            $video_id = $page_video['id'];
            $merged_video = ($videos_by_id[$video_id] ?? []) + $page_video;
            foreach (['date_iso', 'published_iso', 'views'] as $key) {
                if (empty($merged_video[$key])) $merged_video[$key] = $page_video[$key];
            }
            if ($page_video['duration_seconds'] !== null) $merged_video['duration_seconds'] = $page_video['duration_seconds'];
            $videos_by_id[$video_id] = $merged_video;
        }
    }
    $videos_by_id = array_diff_key($videos_by_id, $short_ids);
    foreach ($episode_catalog as $episode_number => $video) {
        if (isset($short_ids[$video['id']])) unset($episode_catalog[$episode_number]);
    }
    $videos = array_values($videos_by_id);
    usort($videos, function ($a, $b) {
        return strcmp((string)($b['published_iso'] ?? ''), (string)($a['published_iso'] ?? ''));
    });
    @file_put_contents(
        $history_file,
        json_encode($videos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    );
    return ['videos' => $videos, 'episodes' => $episode_catalog];
}

// Episode thumbnail/cover-art (prioritér stort billede)
function get_episode_image_from_item($item, $fallback = '') {
    $itunes = $item->children('itunes', true);
    if ($itunes && isset($itunes->image)) {
        $attrs = $itunes->image->attributes();
        if ($attrs && !empty($attrs['href'])) return (string)$attrs['href'];
    }

    if (!empty($fallback)) return $fallback;

    $media = $item->children('media', true);
    if ($media && isset($media->thumbnail)) {
        $attrs = $media->thumbnail->attributes();
        if ($attrs && !empty($attrs['url'])) return (string)$attrs['url'];
    }

    return '';
}

// ===== Hent RSS (med cache) =====
$rss_snapshot_file = getenv('SAASKOBMAEND_RSS_SNAPSHOT_FILE') ?: (dirname(__DIR__) . '/data/podcast-rss-fallback.xml');
$rss = fetch_rss_cached($rss_url, rss_cache_ttl(), $rss_snapshot_file);
if (!$rss) { http_response_code(500); die('<h2>Kunne ikke hente podcast-feedet.</h2>'); }

// Podcast cover — preferér itunes:image (typisk stor) først
$cover_image = '';
$itunes_ch = $rss->channel->children('itunes', true);
if ($itunes_ch && isset($itunes_ch->image)) {
    $attrs = $itunes_ch->image->attributes();
    if ($attrs && !empty($attrs['href'])) $cover_image = (string)$attrs['href'];
}
if ($cover_image === '' && isset($rss->channel->image->url)) {
    $cover_image = (string)$rss->channel->image->url;
}

$request_uri = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
$path = rtrim($request_uri, '/');
$refresh_youtube = $path === '' || preg_match('#^/episode/[a-z0-9-]+$#D', $path);

// Det verificerede seed-katalog indeholder alle historiske episoder. Runtime-
// kataloget husker nye matches; Atom-feedet beriger de seneste med dato/views.
$youtube_disabled = getenv('SAASKOBMAEND_DISABLE_YOUTUBE') === '1';
$youtube_catalog_seed = dirname(__DIR__) . '/data/youtube-catalog-seed.json';
$youtube_catalog_runtime = getenv('SAASKOBMAEND_YOUTUBE_RUNTIME_FILE') ?: (dirname(__DIR__) . '/data/youtube-catalog-runtime.json');
$youtube_seed_catalog = $youtube_disabled ? [] : normalize_youtube_episode_catalog(read_youtube_catalog($youtube_catalog_seed)['episodes']);

$rss_items = iterator_to_array($rss->channel->item, false);
$rss_episode_numbers = [];
$rss_durations = [];
foreach ($rss_items as $idx => $item) {
    $item_itunes = $item->children('itunes', true);
    $rss_episode_numbers[$idx] = (int)$item_itunes->episode
        ?: extract_episode_number_from_title((string)$item->title)
        ?: (count($rss_items) - $idx);
    $rss_durations[$idx] = parse_duration_seconds($item);
}

$original_runtime = $youtube_disabled ? [] : read_youtube_catalog($youtube_catalog_runtime)['episodes'];
$runtime_catalog = normalize_youtube_episode_catalog($original_runtime);
$seed_metadata = [];
foreach ($youtube_seed_catalog as $episode_number => &$video) {
    $previous = $runtime_catalog[$episode_number] ?? [];
    if (($previous['id'] ?? '') !== $video['id']) continue;
    $seed_metadata[$episode_number] = [
        'id' => $video['id'],
        'match' => 'seed-metadata',
    ];
    foreach (['date_iso', 'published_iso', 'views'] as $field) {
        if (empty($video[$field]) && !empty($previous[$field])) $video[$field] = $previous[$field];
        $seed_metadata[$episode_number][$field] = $video[$field];
    }
    if (!$video['date_iso'] && !$video['published_iso'] && !$video['views']) unset($seed_metadata[$episode_number]);
}
unset($video);
// Ældre automatisk gemte matches kan være klip. Det verificerede katalog
// dækker den eksisterende serie, og automatiske matches kræver målt varighed.
$runtime_catalog = array_filter($runtime_catalog, function ($video) {
    return ($video['match'] ?? '') !== 'seed-metadata' && !empty($video['duration_seconds']);
});
foreach ($rss_episode_numbers as $idx => $episode_number) {
    if (isset($runtime_catalog[$episode_number]) && $rss_durations[$idx] > 0
        && !youtube_duration_matches($runtime_catalog[$episode_number], $rss_durations[$idx])) {
        unset($runtime_catalog[$episode_number]);
    }
}
$known_matches = $youtube_seed_catalog + $runtime_catalog;
$youtube_data = !$youtube_disabled && $refresh_youtube
    ? fetch_youtube_cached($youtube_feed_url, 900, $known_matches, $youtube_page_url, (bool)array_diff($rss_episode_numbers, array_keys($known_matches)))
    : ['videos' => array_values($known_matches), 'episodes' => $known_matches];
$youtube_videos = $youtube_data['videos'];
$youtube_episode_catalog = $youtube_data['episodes'];
$youtube_by_id = [];
$youtube_by_title = [];
$youtube_by_episode_number = [];
foreach ($youtube_videos as $video) {
    $youtube_by_id[$video['id']] = $video;
    $youtube_by_title[$video['title_key']][] = $video;
    $video_episode_number = extract_youtube_episode_number($video['title']);
    if ($video_episode_number) $youtube_by_episode_number[$video_episode_number][] = $video;
}
$reserved_youtube_ids = [];
foreach ($youtube_episode_catalog as $catalog_video) $reserved_youtube_ids[$catalog_video['id']] = true;

// ===== Byg episodes =====
$editorial_by_guid = require dirname(__DIR__) . '/data/episode-editorial.php';
$episodes = [];
$slug_to_index = [];
foreach ($rss_items as $idx => $item) {
    $guid = (string)$item->guid;
    $title = (string)$item->title;
    $pub_ts = strtotime((string)$item->pubDate);
    $date_iso = $pub_ts ? date('Y-m-d', $pub_ts) : '';
    $date_iso_full = $pub_ts ? date('c', $pub_ts) : ''; // fuld ISO8601 til OG/schema
    $date_human = $pub_ts ? date('d.m.Y', $pub_ts) : '';
    $desc_raw = (string)$item->description;

    $content_ns = $item->children('http://purl.org/rss/1.0/modules/content/');
    $content_encoded = isset($content_ns->encoded) ? (string)$content_ns->encoded : '';

    $audio_url = get_audio_url_from_item($item);
    $ep_no = $rss_episode_numbers[$idx];

    $duration_seconds = $rss_durations[$idx];
    $duration_label = format_duration($duration_seconds);

    $ep_image = get_episode_image_from_item($item, $cover_image);
    $youtube = null;
    $youtube_match_method = null;
    $title_key = normalize_match_title($title);
    $episode_day = $date_iso === '' ? false : strtotime($date_iso . ' 12:00:00 UTC');

    // 1) Genbrug kataloget med opdaterede metadata, når varigheden stadig passer.
    if (isset($youtube_episode_catalog[$ep_no])) {
        $catalog_video = $youtube_episode_catalog[$ep_no];
        $catalog_id = $catalog_video['id'];
        $current_video = ($youtube_by_id[$catalog_id] ?? []) + $catalog_video;
        if (isset($youtube_seed_catalog[$ep_no]) || $duration_seconds <= 0 || youtube_duration_matches($current_video, $duration_seconds)) {
            $youtube = $current_video;
            $youtube['thumbnail'] = $catalog_video['thumbnail'];
            $youtube_match_method = $catalog_video['match'] ?? 'catalog';
        } else {
            unset($youtube_episode_catalog[$ep_no], $reserved_youtube_ids[$catalog_id]);
        }
    }
    $is_candidate = function ($video) use ($reserved_youtube_ids, $duration_seconds, $ep_no, $episode_day) {
        if (!empty($reserved_youtube_ids[$video['id']]) || !youtube_duration_matches($video, $duration_seconds)) return false;
        $video_day = $video['date_iso'] === '' ? false : strtotime($video['date_iso'] . ' 12:00:00 UTC');
        if ($episode_day && $video_day && $video_day < $episode_day - 2 * 86400) return false;
        $number = extract_youtube_episode_number($video['title']);
        return $number === null || $number === $ep_no;
    };

    // 2) Eksakt normaliseret titel blandt videoer af samme længde.
    if (!$youtube && isset($youtube_by_title[$title_key])) {
        $exact_candidates = array_values(array_filter($youtube_by_title[$title_key], $is_candidate));
        if (count($exact_candidates) === 1) {
            $youtube = $exact_candidates[0];
            $youtube_match_method = 'exact-title';
        }
    }

    // 3) Episodenummer i YouTube-titlen. Ved flere klip vælges kun en tydelig
    // titelvinder; ellers lader vi kataloget være urørt frem for at gætte.
    if (!$youtube && isset($youtube_by_episode_number[$ep_no])) {
        $ranked = [];
        foreach ($youtube_by_episode_number[$ep_no] as $candidate) {
            if (!$is_candidate($candidate)) continue;
            $video_day = $candidate['date_iso'] === '' ? false : strtotime($candidate['date_iso'] . ' 12:00:00 UTC');
            if ($episode_day && $video_day && abs($video_day - $episode_day) > 2 * 86400) continue;
            $ranked[] = ['score' => youtube_title_similarity($title, $candidate['title']), 'video' => $candidate];
        }
        usort($ranked, function ($a, $b) { return $b['score'] <=> $a['score']; });
        if (!empty($ranked) && $ranked[0]['score'] >= 0.22 && ($ranked[0]['score'] - ($ranked[1]['score'] ?? 0)) >= 0.06) {
            $youtube = $ranked[0]['video'];
            $youtube_match_method = 'episode-number';
        }
    }

    // 4) Dato ±2 dage kombineret med titellighed. Dato alene må ikke vælge
    // mellem et hovedafsnit og flere klip udgivet samme dag.
    if (!$youtube && $episode_day) {
        $date_ranked = [];
        foreach ($youtube_videos as $candidate) {
            if (!$is_candidate($candidate) || empty($candidate['date_iso'])) continue;
            $video_day = strtotime($candidate['date_iso'] . ' 12:00:00 UTC');
            $days_apart = abs((int)round(($video_day - $episode_day) / 86400));
            if ($days_apart > 2) continue;
            $similarity = youtube_title_similarity($title, $candidate['title']);
            if ($similarity < 0.20) continue;
            $score = $similarity + (2 - $days_apart) * 0.06;
            $date_ranked[] = ['score' => $score, 'video' => $candidate];
        }
        usort($date_ranked, function ($a, $b) { return $b['score'] <=> $a['score']; });
        if (!empty($date_ranked) && (count($date_ranked) === 1 || ($date_ranked[0]['score'] - $date_ranked[1]['score']) >= 0.06)) {
            $youtube = $date_ranked[0]['video'];
            $youtube_match_method = 'date-and-title';
        }
    }

    if ($youtube) {
        // Seed-thumbnails er kurateret; kun automatisk fundne matches opgraderes.
        if ($refresh_youtube && !isset($youtube_seed_catalog[$ep_no])) {
            $youtube['thumbnail'] = youtube_upgrade_thumbnail($youtube['id'], $youtube['thumbnail']);
        }
        $youtube['match'] = $youtube_match_method ?: 'catalog';
        $youtube_episode_catalog[$ep_no] = $youtube;
        $reserved_youtube_ids[$youtube['id']] = true;
    }

    $episode_content = $editorial_by_guid[$guid]['content'] ?? ($content_encoded ?: $desc_raw);

    $short_title = short_title_for_slug($title);
    $base_slug = $ep_no ? ($ep_no . '-' . $short_title) : $short_title;
    $slug = dk_slugify($base_slug);

    $original_slug = $slug; $dupe = 2;
    while (isset($slug_to_index[$slug])) { $slug = $original_slug . '-' . $dupe; $dupe++; }

    $episodes[] = [
        'title'       => $title,
        'slug'        => $slug,
        'date_human'  => $date_human,
        'date_iso'    => $date_iso,
        'date_iso_full' => $date_iso_full,
        'content'     => $episode_content,
        'audio_url'   => $audio_url,
        'guid'        => $guid,
        'rss_link'    => (string)$item->link,
        'ep_no'       => $ep_no,
        'duration_s'  => $duration_seconds,
        'duration'    => $duration_label,
        'image'       => $ep_image,
        'youtube_id'  => $youtube ? $youtube['id'] : null,
        'youtube_thumbnail' => $youtube ? $youtube['thumbnail'] : null,
        'youtube_views' => $youtube ? $youtube['views'] : 0,
        'youtube_published' => $youtube ? $youtube['published_iso'] : null,
        'youtube_duration_seconds' => $youtube['duration_seconds'] ?? null,
        'topics'      => episode_topics($title, $episode_content),
        'idx'         => $idx,
    ];
    $slug_to_index[$slug] = $idx;
}
$total = count($episodes);

$episodes_by_guid = array_column($episodes, null, 'guid');
$guides = require dirname(__DIR__) . '/data/listening-guides.php';
foreach ($guides as $guide_slug => &$guide_config) {
    $guide_config['episodes'] = [];
    foreach ($guide_config['sections'] as $section_slug => &$guide_section) {
        $guide_section['episodes'] = array_intersect_key($guide_section['episodes'], $episodes_by_guid);
        if ($guide_section['episodes']) $guide_config['episodes'] += $guide_section['episodes'];
        else unset($guide_config['sections'][$section_slug]);
    }
    unset($guide_section);
    if (!$guide_config['episodes']) unset($guides[$guide_slug]);
}
unset($guide_config);

// Anvend evt. manuelle billed-overrides (efter episodenumre er endeligt sat)
foreach ($episodes as &$ep_ref) {
    if (isset($episode_image_overrides[(int)$ep_ref['ep_no']])) {
        $ep_ref['image'] = $episode_image_overrides[(int)$ep_ref['ep_no']];
    }
}
unset($ep_ref);

// Gem den samlede, berigede tabel. Hvis webhotellet er read-only, fortsætter
// seed-kataloget og temp-cachen uændret med at virke.
if (!$youtube_disabled && $refresh_youtube) {
    // Gem kun historiske metadata for seed-id'er, så et slettet seed-match
    // ikke kan genopstå fra runtime.
    foreach ($seed_metadata as $episode_number => &$metadata) {
        $video = $youtube_episode_catalog[$episode_number] ?? [];
        foreach (['date_iso', 'published_iso', 'views'] as $field) {
            if (!empty($video[$field])) $metadata[$field] = $video[$field];
        }
    }
    unset($metadata);
    $youtube_runtime_only_catalog = array_diff_key($youtube_episode_catalog, $youtube_seed_catalog);
    save_youtube_episode_catalog($youtube_catalog_runtime, $youtube_channel_id, $youtube_runtime_only_catalog + $seed_metadata, $original_runtime);
}

$topic_order = ['AI', 'Salg', 'Vækst', 'Exit', 'Produkt', 'Iværksætteri', 'SaaS'];
$topic_counts = [];
foreach ($episodes as $ep) {
    foreach ($ep['topics'] as $topic) {
        $topic_counts[$topic] = ($topic_counts[$topic] ?? 0) + 1;
    }
}
$all_topics = array_values(array_filter($topic_order, function ($topic) use ($topic_counts) {
    return !empty($topic_counts[$topic]);
}));

// ===== Routing =====

$query_string = $_SERVER['QUERY_STRING'] ?? '';
$redirect_query = $query_string === '' ? '' : '?' . strtr($query_string, [
    "\r" => '%0D',
    "\n" => '%0A',
    '#' => '%23',
]);

// Én kanonisk form pr. URL: gamle links med afsluttende slash flyttes permanent.
if ($request_uri !== '/' && substr($request_uri, -1) === '/') {
    header('Location: ' . rtrim($site_url, '/') . $path . $redirect_query, true, 301);
    exit;
}

// --- SITEMAP ---
if (preg_match('#^/sitemap\.xml$#', $request_uri)) {
    header('Content-Type: application/xml; charset=UTF-8');
    $base = rtrim($site_url, '/');
    $notes_by_guid = read_episode_notes();
    $latest_iso = '';
    foreach ($episodes as $ep) {
        if ($ep['date_iso'] && $ep['date_iso'] > $latest_iso) $latest_iso = $ep['date_iso'];
    }
    if ($latest_iso === '') $latest_iso = date('Y-m-d');

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' .
         ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

    echo '  <url>' . "\n";
    echo '    <loc>' . htmlspecialchars($base . '/', ENT_XML1) . '</loc>' . "\n";
    echo '    <lastmod>' . htmlspecialchars($latest_iso) . '</lastmod>' . "\n";
    echo '    <changefreq>weekly</changefreq>' . "\n";
    echo '    <priority>1.0</priority>' . "\n";
    echo '  </url>' . "\n";

    foreach ($hosts as $h) {
        echo '  <url>' . "\n";
        echo '    <loc>' . htmlspecialchars($base . '/vaert/' . rawurlencode($h['slug']), ENT_XML1) . '</loc>' . "\n";
        echo '    <lastmod>' . htmlspecialchars($latest_iso) . '</lastmod>' . "\n";
        echo '    <changefreq>monthly</changefreq>' . "\n";
        echo '    <priority>0.7</priority>' . "\n";
        if (!empty($h['image'])) {
            echo '    <image:image>' . "\n";
            echo '      <image:loc>' . htmlspecialchars($base . $h['image'], ENT_XML1) . '</image:loc>' . "\n";
            echo '      <image:title>' . htmlspecialchars($h['name'] . ', podcastvært på ' . $site_name, ENT_XML1) . '</image:title>' . "\n";
            echo '    </image:image>' . "\n";
        }
        echo '  </url>' . "\n";
    }

    foreach (array_keys($guides) as $guide_slug) {
        echo '  <url><loc>' . htmlspecialchars($base . '/guide/' . $guide_slug, ENT_XML1) . '</loc></url>' . "\n";
    }

    foreach ($episodes as $ep) {
        $loc = $base . '/episode/' . rawurlencode($ep['slug']);
        $lastmod = max($ep['date_iso'], $notes_by_guid[$ep['guid']]['updated'] ?? '');
        echo '  <url>' . "\n";
        echo '    <loc>' . htmlspecialchars($loc, ENT_XML1) . '</loc>' . "\n";
        if ($lastmod !== '') echo '    <lastmod>' . htmlspecialchars($lastmod) . '</lastmod>' . "\n";
        echo '    <changefreq>monthly</changefreq>' . "\n";
        echo '    <priority>0.8</priority>' . "\n";
        $sitemap_image = $ep['youtube_thumbnail'] ?: $ep['image'];
        if (!empty($sitemap_image)) {
            echo '    <image:image>' . "\n";
            echo '      <image:loc>' . htmlspecialchars($sitemap_image, ENT_XML1) . '</image:loc>' . "\n";
            echo '      <image:title>' . htmlspecialchars($ep['title'], ENT_XML1) . '</image:title>' . "\n";
            echo '    </image:image>' . "\n";
        }
        echo '  </url>' . "\n";
    }
    echo '</urlset>';
    exit;
}

// --- LLMS.TXT (GEO / AI-crawlers) ---
if (preg_match('#^/llms\.txt$#', $request_uri)) {
    header('Content-Type: text/plain; charset=UTF-8');
    $base = rtrim($site_url, '/');
    $L = [];
    $L[] = '# ' . $site_name;
    $L[] = '';
    $L[] = '> ' . $series_description;
    $L[] = '';
    $L[] = 'SaaS Købmænd er en dansk podcast om SaaS, iværksætteri og forretning. '
         . 'Nye episoder udkommer (næsten) hver mandag. Sproget er dansk.';
    $L[] = '';
    $L[] = '## Værter';
    foreach ($hosts as $h) {
        $profile_url = $base . '/vaert/' . rawurlencode($h['slug']);
        $L[] = '- [' . $h['name'] . '](' . $profile_url . ') — ' . $h['long_bio'];
    }
    $L[] = '';
    if ($guides) {
        $L[] = '## Guides til købmænd';
        foreach ($guides as $guide_slug => $guide_config) {
            $L[] = '- [' . $guide_config['title'] . '](' . $base . '/guide/' . $guide_slug . '): ' . $guide_config['description'];
        }
        $L[] = '';
    }
    $L[] = '## Episoder';
    foreach ($episodes as $ep) {
        $loc = $base . '/episode/' . rawurlencode($ep['slug']);
        // Titel skal ikke kunne bryde markdown-linket: erstat []-tegn og fold whitespace
        $safe_title = trim(preg_replace('/\s+/', ' ', strtr($ep['title'], ['[' => '(', ']' => ')'])));
        $date_part = $ep['date_iso'] ? ' (' . $ep['date_iso'] . ')' : '';
        $L[] = '- [Episode ' . (int)$ep['ep_no'] . ': ' . $safe_title . '](' . $loc . ')' . $date_part . ': ' . teaser($ep['content'], 160);
    }
    $L[] = '';
    $L[] = '## Lyt';
    foreach ($platforms as $name => $url) {
        $L[] = '- ' . $name . ': ' . $url;
    }
    $L[] = '';
    echo implode("\n", $L);
    exit;
}

// --- Episode / vært / forside / 404 ---
$is_single = false; $requested_slug = null; $is_host = false; $host_profile = null; $is_404 = false;
$guide = null;

if ($path === '' || $path === '/') {
    $popular_views = $youtube_disabled ? [] : fetch_youtube_popular_views($youtube_page_url);
    $popular_episodes = [];
    foreach ($episodes as $ep) {
        if (empty($ep['youtube_id'])) continue;
        $ep['youtube_views'] = $popular_views[$ep['youtube_id']] ?? $ep['youtube_views'];
        if ($ep['youtube_views'] > 0) $popular_episodes[] = $ep;
    }
    usort($popular_episodes, function ($a, $b) {
        return (int)$b['youtube_views'] <=> (int)$a['youtube_views'];
    });
    $popular_episodes = array_slice($popular_episodes, 0, 4);
} elseif (strpos($path, '/guide/') === 0 && isset($guides[substr($path, 7)])) {
    $guide = $guides[substr($path, 7)];
} elseif (preg_match('#^/e/(\d+)$#', $path, $m)) {
    // Kort del-link: /e/63 -> 301 til den fulde episode-URL
    $wanted = (int)$m[1];
    foreach ($episodes as $ep) {
        if ((int)$ep['ep_no'] === $wanted) {
            header('Location: ' . rtrim($site_url, '/') . '/episode/' . rawurlencode($ep['slug']) . $redirect_query, true, 301);
            exit;
        }
    }
    http_response_code(404);
    $is_404 = true;
} elseif (preg_match('#^/episode/([a-z0-9\-]+)$#', $path, $m)) {
    $requested_slug = $m[1];
    if (isset($slug_to_index[$requested_slug])) {
        $is_single = true;
    } else {
        // Slugs indeholder episodenummeret. Hvis en titel ændres i RSS, sender
        // vi alle tidligere titel-varianter permanent til den nye canonical URL.
        $legacy_episode_number = preg_match('/^(\d+)(?:-|$)/', $requested_slug, $legacy_match)
            ? (int)$legacy_match[1]
            : 0;
        $legacy_target = null;
        foreach ($episodes as $ep) {
            if ($legacy_episode_number > 0 && (int)$ep['ep_no'] === $legacy_episode_number) {
                $legacy_target = $ep;
                break;
            }
        }
        if ($legacy_target) {
            header('Location: ' . rtrim($site_url, '/') . '/episode/' . rawurlencode($legacy_target['slug']) . $redirect_query, true, 301);
            exit;
        } else {
            http_response_code(404);
            $is_404 = true;
        }
    }
} elseif (preg_match('#^/vaert/([a-z0-9\-]+)$#', $path, $m)) {
    foreach ($hosts as $host) {
        if ($host['slug'] === $m[1]) {
            $is_host = true;
            $host_profile = $host;
            break;
        }
    }
    if (!$is_host) {
        http_response_code(404);
        $is_404 = true;
    }
} else {
    http_response_code(404);
    $is_404 = true;
}

// ===== SEO / OG =====
$page_title = "SaaS Købmænd – Dansk podcast om SaaS og iværksætteri";
$page_description = $series_description;
$page_url = rtrim($site_url, '/') . '/';
$og_image = $cover_image;
$og_image_width = 1400;
$og_image_height = 1400;
$social_title = null;

$single = null; $prev_link = null; $prev_label = null; $next_link = null; $next_label = null;
$editorial = [];
$episode_series = [];
$chapters = [];
$episode_notes = [];

if ($is_single) {
    $i = $slug_to_index[$requested_slug];
    $single = $episodes[$i];

    $editorial = $editorial_by_guid[$single['guid']] ?? [];
    $notes_by_guid = read_episode_notes();
    $episode_notes = $notes_by_guid[$single['guid']] ?? [];
    if ($single['youtube_id']) {
        if (isset($editorial['chapters'])) {
            $chapters = $editorial['chapters'];
        } else {
            $youtube_chapters = json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/youtube-chapters.json'), true);
            $chapters = $youtube_chapters[$single['youtube_id']] ?? fetch_youtube_chapters($single['youtube_id']);
        }
    }
    if (empty($episode_notes['lead'])) {
        $episode_notes['lead'] = $editorial['description'] ?? episode_rss_lead($single['content']);
    }
    $note_moments = array_intersect_key($episode_notes['moments'] ?? [], $chapters);
    $note_topics = $episode_notes['topics'] ?? array_values($episode_notes['moments'] ?? []);
    $note_guide = $guides[$episode_notes['guide'] ?? ''] ?? null;
    foreach (require dirname(__DIR__) . '/data/episode-series.php' as $series_title => $member_guids) {
        if (in_array($single['guid'], $member_guids, true)) {
            $episode_series = ['title' => $series_title, 'members' => $member_guids];
            break;
        }
    }
    $page_title = ($editorial['title'] ?? $single['title']) . " – SaaS Købmænd";
    $social_title = $single['title'] . " – SaaS Købmænd";
    $page_description = $editorial['description'] ?? teaser($single['content'], 160);
    $page_url = rtrim($site_url, '/') . '/episode/' . rawurlencode($single['slug']);

    $og_image = !empty($single['youtube_thumbnail'])
        ? $single['youtube_thumbnail']
        : (!empty($single['image']) ? $single['image'] : $cover_image);
    if (!empty($single['youtube_thumbnail'])) {
        list($og_image_width, $og_image_height) = youtube_thumbnail_dimensions($single['youtube_thumbnail']);
    }

    $curr_no = (int)$single['ep_no'];
    $lower = null; $higher = null;
    foreach ($episodes as $ep) {
        if ((int)$ep['ep_no'] < $curr_no) {
            if ($lower === null || (int)$ep['ep_no'] > (int)$lower['ep_no']) $lower = $ep;
        } elseif ((int)$ep['ep_no'] > $curr_no) {
            if ($higher === null || (int)$ep['ep_no'] < (int)$higher['ep_no']) $higher = $ep;
        }
    }
    if ($lower) { $prev_link  = '/episode/' . htmlspecialchars($lower['slug']);  $prev_label = '← Episode ' . (int)$lower['ep_no']; }
    if ($higher){ $next_link  = '/episode/' . htmlspecialchars($higher['slug']); $next_label = 'Episode ' . (int)$higher['ep_no'] . ' →'; }
} elseif ($guide) {
    $page_title = $guide['title'] . ' – Guides til købmænd | SaaS Købmænd';
    $page_description = $guide['description'];
    $page_url = rtrim($site_url, '/') . $path;
} elseif ($is_host && $host_profile) {
    $page_title = $host_profile['name'] . ' – Podcastvært på SaaS Købmænd';
    $page_description = teaser($host_profile['long_bio'], 160);
    $page_url = rtrim($site_url, '/') . '/vaert/' . rawurlencode($host_profile['slug']);
    $og_image = rtrim($site_url, '/') . $host_profile['image'];
    $og_image_width = (int)$host_profile['image_width'];
    $og_image_height = (int)$host_profile['image_height'];
} elseif ($is_404) {
    $page_title = "404 – Den side er churnet · SaaS Købmænd";
    $page_description = "Den side er churnet. Anders og Bo holder krisemøde, mens du finder tilbage til SaaS Købmænd.";
    // $page_url bevares som forsiden (default) – en 404 skal ikke kanonisere til sig selv.
}
$social_title = $social_title ?: $page_title;
$og_image_type = image_mime_type_from_url($og_image);

// ===== JSON-LD (schema.org) =====
$ld_base = rtrim($site_url, '/');
$ld_persons = [];
$ld_person_by_slug = [];
foreach ($hosts as $h) {
    $profile_url = $ld_base . '/vaert/' . rawurlencode($h['slug']);
    $p = [
        '@type'       => 'Person',
        '@id'         => $profile_url . '#person',
        'name'        => $h['name'],
        'url'         => $profile_url,
        'description' => $h['long_bio'],
        'jobTitle'    => $h['role'],
        'image'       => [
            '@type'  => 'ImageObject',
            'url'    => $ld_base . $h['image'],
            'width'  => (int)$h['image_width'],
            'height' => (int)$h['image_height'],
        ],
        'knowsAbout'  => $h['knowsAbout'],
        'sameAs'      => $h['sameAs'],
        'affiliation' => array_map(function ($company) {
            return ['@type' => 'Organization', 'name' => $company['name'], 'url' => $company['url']];
        }, $h['companies']),
    ];
    $ld_persons[] = $p;
    $ld_person_by_slug[$h['slug']] = $p;
}
$ld_author_refs = array_map(function ($person) {
    return ['@type' => 'Person', '@id' => $person['@id'], 'name' => $person['name'], 'url' => $person['url']];
}, $ld_persons);
$ld_series_ref = ['@type' => 'PodcastSeries', '@id' => $ld_base . '/#podcast', 'name' => $site_name, 'url' => $ld_base . '/'];
$ld_website_ref = ['@type' => 'WebSite', '@id' => $ld_base . '/#website', 'name' => $site_name, 'url' => $ld_base . '/'];

$ld_graph = [];
if ($is_single && $single) {
    $episode_id = $page_url . '#episode';
    $webpage_id = $page_url . '#webpage';
    $episode_node = [
        '@type'         => 'PodcastEpisode',
        '@id'           => $episode_id,
        'url'           => $page_url,
        'name'          => $single['title'],
        'datePublished' => $single['date_iso_full'] ?: ($single['date_iso'] ?: null),
        'episodeNumber' => (int)$single['ep_no'],
        'timeRequired'  => iso8601_duration($single['duration_s']),
        'description'   => $page_description,
        'image'         => $og_image ?: null,
        'inLanguage'    => 'da-DK',
        'partOfSeries'  => $ld_series_ref,
        'author'        => $ld_author_refs,
        'mainEntityOfPage' => ['@id' => $webpage_id],
    ];
    if (!empty($single['audio_url'])) {
        $episode_node['associatedMedia'] = [
            '@type'          => 'AudioObject',
            'contentUrl'     => $single['audio_url'],
            'encodingFormat' => 'audio/mpeg',
        ];
    }
    $ld_graph[] = $episode_node;
    $ld_graph[] = [
        '@type'       => 'WebPage',
        '@id'         => $webpage_id,
        'url'         => $page_url,
        'name'        => $page_title,
        'description' => $page_description,
        'inLanguage'  => 'da-DK',
        'isPartOf'    => $ld_website_ref,
        'mainEntity'  => ['@id' => $episode_id],
    ];
    if (!empty($single['youtube_id'])) {
        $video_node = [
            '@type'        => 'VideoObject',
            '@id'          => $page_url . '#video',
            'name'         => $single['title'],
            'description'  => $page_description,
            'thumbnailUrl' => $single['youtube_thumbnail'],
            'uploadDate'   => $single['youtube_published'] ?: ($single['date_iso_full'] ?: $single['date_iso']),
            'duration'     => iso8601_duration($single['youtube_duration_seconds']),
            'embedUrl'     => 'https://www.youtube-nocookie.com/embed/' . rawurlencode($single['youtube_id']),
            'url'          => 'https://www.youtube.com/watch?v=' . rawurlencode($single['youtube_id']),
            'inLanguage'   => 'da-DK',
            'isPartOf'     => ['@id' => $episode_id],
        ];
        if ((int)$single['youtube_views'] > 0) {
            $video_node['interactionStatistic'] = [
                '@type' => 'InteractionCounter',
                'interactionType' => ['@type' => 'WatchAction'],
                'userInteractionCount' => (int)$single['youtube_views'],
            ];
        }
        $ld_graph[] = $video_node;
    }
    $ld_graph[] = [
        '@type'           => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Forside', 'item' => $ld_base . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Episode ' . (int)$single['ep_no'], 'item' => $page_url],
        ],
    ];
} elseif ($is_host && $host_profile) {
    $profile_person = $ld_person_by_slug[$host_profile['slug']];
    $profile_episodes = [];
    foreach (array_slice($episodes, 0, 12) as $ep) {
        $profile_episodes[] = [
            '@type' => 'PodcastEpisode',
            '@id' => $ld_base . '/episode/' . rawurlencode($ep['slug']) . '#episode',
            'name' => $ep['title'],
            'url' => $ld_base . '/episode/' . rawurlencode($ep['slug']),
            'datePublished' => $ep['date_iso_full'] ?: $ep['date_iso'],
            'author' => ['@id' => $profile_person['@id']],
        ];
    }
    $ld_graph[] = [
        '@type'       => 'ProfilePage',
        '@id'         => $page_url . '#profilepage',
        'url'         => $page_url,
        'name'        => $page_title,
        'description' => $page_description,
        'inLanguage'  => 'da-DK',
        'isPartOf'    => $ld_website_ref,
        'mainEntity'  => $profile_person,
        'hasPart'     => $profile_episodes,
    ];
    $ld_graph[] = [
        '@type'           => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Forside', 'item' => $ld_base . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Værter', 'item' => $ld_base . '/#vaerterne'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $host_profile['name'], 'item' => $page_url],
        ],
    ];
} elseif ($guide) {
    $ld_graph[] = [
        '@type' => 'CollectionPage',
        '@id' => $page_url . '#webpage',
        'url' => $page_url,
        'name' => $guide['title'],
        'description' => $page_description,
        'inLanguage' => 'da-DK',
        'isPartOf' => $ld_website_ref,
        'hasPart' => array_map(function ($guid) use ($episodes_by_guid, $ld_base) {
            return ['@id' => $ld_base . '/episode/' . rawurlencode($episodes_by_guid[$guid]['slug']) . '#episode'];
        }, array_keys($guide['episodes'])),
    ];
} elseif (!$is_404) {
    $ld_graph[] = [
        '@type'       => 'WebSite',
        '@id'         => $ld_base . '/#website',
        'name'        => $site_name,
        'url'         => $ld_base . '/',
        'description' => $series_description,
        'inLanguage'  => 'da-DK',
        'about'       => $ld_series_ref,
    ];
    $ld_graph[] = [
        '@type'       => 'PodcastSeries',
        '@id'         => $ld_base . '/#podcast',
        'name'        => $site_name,
        'url'         => $ld_base . '/',
        'description' => $series_description,
        'inLanguage'  => 'da-DK',
        'image'       => $cover_image ?: null,
        'webFeed'     => $rss_url,
        'sameAs'      => $platform_profiles,
        'author'      => $ld_author_refs,
    ];
    foreach ($ld_persons as $person) $ld_graph[] = $person;
}

$json_ld = null;
if ($ld_graph) {
    $doc = (count($ld_graph) === 1)
        ? array_merge(['@context' => 'https://schema.org'], $ld_graph[0])
        : ['@context' => 'https://schema.org', '@graph' => $ld_graph];
    // Slashes escapes IKKE-unescaped, så "</script>" i data ikke kan bryde ud af <script>.
    $json_ld = json_encode(ld_clean($doc), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

// ===== View =====
?>
<!DOCTYPE html>
<html lang="da">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($page_title) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= htmlspecialchars($page_description) ?>">
    <?php if ($is_single): ?><meta name="author" content="<?= htmlspecialchars(implode(', ', array_column($hosts, 'name'))) ?>"><?php endif; ?>
    <?php if ($is_host && $host_profile): ?><meta name="author" content="<?= htmlspecialchars($host_profile['name']) ?>"><?php endif; ?>
    <?php if ($is_404): ?>
    <meta name="robots" content="noindex">
    <?php else: ?>
    <meta name="robots" content="index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1">
    <link rel="canonical" href="<?= htmlspecialchars($page_url) ?>">
    <?php endif; ?>

    <?php if ($is_single && $prev_link): ?><link rel="prev" href="<?= $prev_link ?>"><?php endif; ?>
    <?php if ($is_single && $next_link): ?><link rel="next" href="<?= $next_link ?>"><?php endif; ?>

    <link rel="icon" href="/favicon.ico" sizes="16x16 32x32 48x48 96x96">
    <link rel="icon" href="/assets/icons/podcast-cover-96.png" type="image/png" sizes="96x96">
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png" sizes="180x180">
    <link rel="manifest" href="/site.webmanifest">
    <?php if ($youtube_videos): ?><link rel="preconnect" href="https://i.ytimg.com" crossorigin><?php endif; ?>
    <?php if ($cover_image): ?><link rel="preconnect" href="https://d3t3ozftmdmh3i.cloudfront.net" crossorigin><?php endif; ?>
    <meta name="theme-color" content="#ff8b4d">

    <!-- Podcast-feed (gør RSS-feedet synligt for feed-læsere og podcast-crawlere) -->
    <link rel="alternate" type="application/rss+xml" title="<?= htmlspecialchars($site_name) ?>" href="<?= htmlspecialchars($rss_url) ?>">

    <!-- Open Graph -->
    <meta property="og:type" content="<?= $is_single ? 'article' : ($is_host ? 'profile' : 'website') ?>">
    <meta property="og:site_name" content="<?= htmlspecialchars($site_name) ?>">
    <meta property="og:locale" content="da_DK">
    <meta property="og:url" content="<?= htmlspecialchars($page_url) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($social_title) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($page_description) ?>">
    <?php if (!empty($og_image)): ?>
      <meta property="og:image" content="<?= htmlspecialchars($og_image) ?>">
      <meta property="og:image:secure_url" content="<?= htmlspecialchars($og_image) ?>">
      <?php if ($og_image_type): ?><meta property="og:image:type" content="<?= htmlspecialchars($og_image_type) ?>"><?php endif; ?>
      <meta property="og:image:alt" content="<?= htmlspecialchars($social_title) ?>">
      <meta property="og:image:width" content="<?= (int)$og_image_width ?>"><meta property="og:image:height" content="<?= (int)$og_image_height ?>">
    <?php endif; ?>
    <?php if ($is_single && $single): ?>
      <?php $pub_og = $single['date_iso_full'] ?: $single['date_iso']; ?>
      <?php if (!empty($pub_og)): ?><meta property="article:published_time" content="<?= htmlspecialchars($pub_og) ?>"><?php endif; ?>
      <?php foreach ($hosts as $h): ?><meta property="article:author" content="<?= htmlspecialchars(rtrim($site_url, '/') . '/vaert/' . $h['slug']) ?>"><?php endforeach; ?>
      <?php if (!empty($single['audio_url'])): ?><meta property="og:audio" content="<?= htmlspecialchars($single['audio_url']) ?>"><meta property="og:audio:type" content="audio/mpeg"><?php endif; ?>
      <?php if (!empty($single['youtube_id'])): ?><meta property="og:video" content="<?= htmlspecialchars('https://www.youtube.com/embed/' . $single['youtube_id']) ?>"><meta property="og:video:type" content="text/html"><meta property="og:video:width" content="1280"><meta property="og:video:height" content="720"><?php endif; ?>
    <?php endif; ?>

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($social_title) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($page_description) ?>">
    <?php if (!empty($og_image)): ?><meta name="twitter:image" content="<?= htmlspecialchars($og_image) ?>"><?php endif; ?>
    <meta name="twitter:image:alt" content="<?= htmlspecialchars($social_title) ?>">

    <?php if ($json_ld): ?>
    <script type="application/ld+json">
<?= $json_ld ?>
</script>
    <?php endif; ?>

    <?php if (false): // Legacy-CSS beholdes kun midlertidigt i kilden; det sendes ikke til browseren. ?>
    <style>
        html, body { background:#fff; color:#111; font-family:'Inter', Arial, sans-serif; margin:0; padding:0; }
        .container { max-width:680px; margin:40px auto; padding:24px; }

        /* Forside-cover */
        .podcast-cover { width:160px; height:160px; object-fit:cover; border-radius:18px; box-shadow:0 4px 24px rgba(0,0,0,0.07); display:block; margin:0 auto 18px; }

        /* ✅ Links (forsiden) – tilbage til oprindelig styling */
        .links { text-align:center; margin-bottom:34px; }
        .plink { display:inline-block; margin:0 6px; padding:8px 18px; border-radius:999px; border:1px solid #eee; background:#fafafd; color:#111; text-decoration:none; font-size:1rem; transition:background .18s; font-weight:500; }
        .plink:hover { background:#f3f3f9; }

        /* Episode-cover på single (fuld bredde) */
        .episode-hero-wrap { display:flex; justify-content:flex-start; margin:14px 0 12px; }
        .episode-hero {
            width:100%;
            aspect-ratio:1 / 1;
            object-fit:cover;
            border-radius:20px;
            box-shadow:0 10px 40px rgba(0,0,0,0.10);
            border:1px solid rgba(0,0,0,0.06);
            background:#fff;
            display:block;
        }

        h1 { font-size:2.3rem; margin-bottom:6px; font-weight:600; letter-spacing:-1px; text-align:center; }
        .desc { color:#555; font-size:1.1rem; margin-bottom:32px; text-align:center; }

        /* Episode-listen: hele kortet klikbart */
        .episode { margin:0; padding:0; border-bottom:1px solid #eee; }
        .episode:last-child { border-bottom:none; }
        .episode-card { display:block; padding:18px 14px; text-decoration:none; color:inherit; transition: transform .15s ease, box-shadow .15s ease, background .15s ease; border-radius:12px; margin:6px -6px; }
        .episode-card:hover { background:#fafbff; box-shadow:0 6px 24px rgba(30,60,150,0.07); transform: translateY(-1px); }
        .episode-title { font-size:1.18rem; font-weight:600; margin:0 0 6px; }
        .episode-date { color:#888; font-size:.96rem; margin-bottom:6px; }
        .teaser { margin-top:2px; color:#333; font-size:1.0rem; }

        /* Single */
        .single h1 { text-align:left; font-size:1.9rem; }
        .back { display:inline-block; margin-bottom:14px; text-decoration:none; color:#2546af; }
        .back:hover { text-decoration:underline; }

        /* Brødkrummesti */
        .crumbs { font-size:.92rem; color:#888; margin-bottom:12px; }
        .crumbs a { color:#2546af; text-decoration:none; }
        .crumbs a:hover { text-decoration:underline; }
        .crumbs span { margin:0 2px; }

        /* Relaterede episoder */
        .related { margin-top:34px; }
        .related h2 { font-size:1.15rem; font-weight:600; margin:0 0 12px; }
        .related-item { display:flex; align-items:baseline; gap:10px; padding:10px 12px; margin:6px 0; border:1px solid #eee; border-radius:12px; text-decoration:none; color:inherit; transition:background .15s ease, border-color .15s ease; }
        .related-item:hover { background:#fafbff; border-color:#d4dcff; }
        .related-no { flex:0 0 auto; font-weight:600; color:#2546af; font-size:.92rem; }
        .related-title { color:#222; font-size:1rem; }
        .single .meta { color:#666; margin-bottom:6px; }
        .single .content { margin-top:12px; color:#333; font-size:1.03rem; line-height:1.55; }

        /* Del-link (kort URL) */
        .share-row { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin:8px 0 4px; color:#666; font-size:.95rem; }
        .share-url { font-family:ui-monospace, SFMono-Regular, Menlo, monospace; background:#f4f6ff; border:1px solid #d3e2ff; border-radius:8px; padding:4px 10px; color:#2546af; }
        .copy-btn { cursor:pointer; border:1px solid #d3e2ff; background:#fff; color:#2546af; border-radius:8px; padding:4px 10px; font-size:.9rem; font-weight:600; transition:background .15s ease; }
        .copy-btn:hover { background:#eef2ff; }

        /* Player + platform links på én linje */
        .player-row{
          display:flex;
          align-items:center;
          gap:12px;
          margin:12px 0 12px;
          padding:10px 12px;
          border:1px solid #e5e7eb;
          background:#fafbff;
          border-radius:16px;
          box-shadow:0 1px 10px rgba(30,60,150,0.05);
        }
        .player-row audio{
          flex:1;
          width:100%;
          height:34px;
        }
        .platform-links{
          display:flex;
          gap:8px;
          flex-wrap:nowrap;
        }
        .pill{
          display:inline-flex;
          align-items:center;
          gap:8px;
          padding:8px 12px;
          border-radius:999px;
          border:1px solid #e5e7eb;
          background:#fff;
          color:#111;
          text-decoration:none;
          font-weight:600;
          font-size:.95rem;
          line-height:1;
          transition: background .15s ease, transform .15s ease, box-shadow .15s ease;
          box-shadow:0 1px 6px rgba(0,0,0,0.04);
        }
        .pill:hover{
          background:#f3f6ff;
          transform: translateY(-1px);
        }
        .pill .dot{
          width:9px;
          height:9px;
          border-radius:99px;
          background:#2546af;
          display:inline-block;
          box-shadow:0 0 0 3px rgba(37,70,175,0.10);
        }

        /* Nav-knapper 50/50 */
        .nav-ep { display:flex; gap:10px; margin-top:22px; }
        .nav-btn { flex:1; display:block; text-decoration:none; padding:12px 14px; border-radius:12px; border:1px solid #e5e7eb; background:#f9fafb; color:#2546af; font-weight:500; transition: background .15s ease, border-color .15s ease; }
        .nav-btn:hover { background:#eef2ff; border-color:#d4dcff; }
        .nav-btn.disabled { color:#5f6368; background:#f9fafb; pointer-events:none; }
        .nav-btn.left { text-align:left; }
        .nav-btn.right { text-align:right; }

        /* CTA og Bio */
        .newsletter-cta { width:100%; margin:32px 0 18px; padding:14px 0 7px; border-radius:16px; background:#f4f6ff; border:1px solid #d3e2ff; box-shadow:0 1px 8px rgba(80,100,200,0.04); text-align:center; }
        .cta-title { font-size:1.17rem; font-weight:600; color:#2546af; margin-bottom:10px; }
        .cta-buttons { margin-bottom:7px; }
        .cta-btn { display:inline-block; margin:0 10px 7px; padding:9px 20px; background:#2546af; color:#fff; border:none; border-radius:999px; font-size:1rem; font-weight:500; text-decoration:none; transition:background .17s; box-shadow:0 1px 5px rgba(80,100,200,0.03); }
        .cta-btn:hover { background:#112477; }
        .cta-desc { color:#325; font-size:1.01rem; margin-top:5px; opacity:.88; }

        .hosts-bio { margin:52px auto 24px; padding:22px 18px 10px; max-width:660px; border-radius:14px; background:#fafbfc; border:1px solid #eee; font-size:1.06rem; color:#444; box-shadow:0 1px 8px rgba(20,30,60,0.04); display:flex; flex-wrap:wrap; gap:30px; justify-content:space-between; }
        .host { flex:1 1 260px; min-width:200px; margin-bottom:8px; }
        .host-name { font-weight:600; font-size:1.12rem; margin-bottom:3px; color:#222; }
        .host-desc a { color:#2a77ff; text-decoration:none; border-bottom:1px dotted #b0d1ff; transition:border-color .2s; }
        .host-desc a:hover { border-bottom:1px solid #2a77ff; }

        /* 404 side */
        .http404 { text-align:center; padding:8px 0 2px; }
        .http404 h1 { font-size:2.1rem; }
        .oops { font-size:4.2rem; line-height:1; margin:10px 0 0; letter-spacing:-2px; }
        .joke { color:#444; font-size:1.08rem; margin:10px auto 18px; max-width:540px; }
        .home-btn { display:inline-block; margin-top:6px; padding:10px 18px; border-radius:12px; border:1px solid #e5e7eb; background:#f9fafb; text-decoration:none; color:#2546af; font-weight:500; }
        .home-btn:hover { background:#eef2ff; border-color:#d4dcff; }
        .suggest { margin-top:20px; color:#666; }
        .suggest-list a { display:inline-block; margin:6px 6px 0 0; padding:6px 10px; border-radius:999px; border:1px solid #eee; text-decoration:none; color:#333; }
        .suggest-list a:hover { background:#fafbff; }

        @media (max-width:700px){
            .container { padding:12px; }
            .podcast-cover { width:110px; height:110px; }
            h1 { font-size:1.5rem; }
            .hosts-bio { flex-direction:column; gap:18px; padding:14px 6px 7px; }
            .newsletter-cta { padding:7px 0 4px; }
            .cta-title { font-size:1.04rem; }
            .cta-btn { padding:7px 12px; font-size:.98rem; }

            .player-row{ flex-direction:column; align-items:stretch; }
            .platform-links{ flex-wrap:wrap; justify-content:flex-start; }

            .episode-hero{ height:240px; }
        }
    </style>
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/site-v2.css?v=12">
    <?php if ($is_404): ?><link rel="stylesheet" href="/assets/not-found.css?v=2"><?php endif; ?>

<!-- OctoReports Tracking -->
<script>!function(k,u){function E(s){return encodeURIComponent(s||"")}var q=new URLSearchParams(location.search),G=n=>q.get(n)||"",D=/iPad|Tablet|Android(?!.*Mobile)/i.test(navigator.userAgent)?2:/Mobi|Android.+Mobile|iPhone/i.test(navigator.userAgent)?1:3,N=(performance.getEntriesByType&&performance.getEntriesByType("navigation")[0])||{},P=location.pathname+location.search;P.length>1800&&(P=P.slice(0,1790)+"…");var Q="?k="+E(k)+"&h="+E(location.hostname)+"&p="+E(P)+"&r="+E(document.referrer||"")+"&pt="+E((document.title||"").slice(0,300))+"&us="+E(G("utm_source"))+"&um="+E(G("utm_medium"))+"&uc="+E(G("utm_campaign"))+"&ut="+E(G("utm_term"))+"&uu="+E(G("utm_content"))+"&dv="+D+"&tf="+(N.responseStart&&N.requestStart?Math.round(N.responseStart-N.requestStart):"")+"&dc="+(N.domContentLoadedEventEnd?Math.round(N.domContentLoadedEventEnd-(N.startTime||0)):"")+"&ld="+(N.loadEventEnd?Math.round(N.loadEventEnd-(N.startTime||0)):"")+"&t="+Date.now();(new Image).src=u+Q}("26f4922196b86eddde8fc78b553fd927457448a8","https://track.octoreports.com/track.php");</script>

</head>
<body>
<div class="site-shell">
  <?php if (!$is_404): ?>
  <header class="site-header">
    <a class="brand" href="/" aria-label="SaaS Købmænd – forside">
      <img class="brand-mark" src="/assets/icons/podcast-cover-96.png" width="42" height="42" alt="">
      <span>SaaS Købmænd</span>
    </a>
    <nav class="site-nav" aria-label="Hovednavigation">
      <a href="/#episoder">Episoder</a>
      <a href="/#vaerterne">Værterne</a>
      <?php foreach ($platforms as $name => $url): ?>
        <a href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($name) ?></a>
      <?php endforeach; ?>
    </nav>
  </header>
  <?php endif; ?>

  <main class="container <?= $is_single || $guide ? 'single' : ($is_host ? 'host-page' : ($is_404 ? 'not-found-page' : '')) ?>">
  <?php if (!$is_single && !$is_host && !$is_404 && !$guide): ?>
    <?php $latest = $episodes[0] ?? null; ?>
    <section class="home-hero" aria-labelledby="show-title">
      <div class="hero-copy">
        <span class="hero-kicker">Nye episoder næsten hver mandag</span>
        <h1 id="show-title">SaaS <span>Købmænd</span></h1>
        <p class="hero-intro">Ærlige samtaler om at bygge, drive og sælge softwarevirksomheder — med danske founders, der har prøvet det selv.</p>
        <div class="hero-actions">
          <?php if ($latest): ?><a class="button button-primary" href="<?= '/episode/' . htmlspecialchars($latest['slug']) ?>">Se seneste episode <span aria-hidden="true">→</span></a><?php endif; ?>
          <a class="button button-secondary" href="#episoder">Find en episode</a>
        </div>
      </div>

      <?php if ($latest): ?>
      <article class="latest-panel">
        <?php if (!empty($latest['youtube_id'])): ?>
          <button class="video-facade" type="button" data-video-id="<?= htmlspecialchars($latest['youtube_id']) ?>" data-video-title="<?= htmlspecialchars($latest['title']) ?>" aria-label="Afspil <?= htmlspecialchars($latest['title']) ?>">
            <img src="<?= htmlspecialchars($latest['youtube_thumbnail']) ?>" srcset="<?= htmlspecialchars(youtube_thumbnail_srcset($latest['youtube_id'], $latest['youtube_thumbnail'])) ?>" sizes="(max-width: 650px) 320px, 520px" width="1280" height="720" fetchpriority="high" alt="">
            <span class="play-button" aria-hidden="true">▶</span>
          </button>
        <?php else: ?>
          <div class="audio-visual">
            <img src="<?= htmlspecialchars($latest['image'] ?: $cover_image) ?>" width="600" height="600" fetchpriority="high" alt="Cover for <?= htmlspecialchars($latest['title']) ?>">
            <span class="audio-only-badge">♪ Lyt til episoden</span>
          </div>
        <?php endif; ?>
        <div class="latest-panel-copy">
          <div class="latest-label">Seneste episode</div>
          <h2><?= htmlspecialchars($latest['title']) ?></h2>
          <div class="latest-meta">Episode <?= (int)$latest['ep_no'] ?> · <?= htmlspecialchars($latest['date_human']) ?><?php if ($latest['duration']): ?> · <?= htmlspecialchars($latest['duration']) ?><?php endif; ?></div>
          <a class="latest-link" href="<?= '/episode/' . htmlspecialchars($latest['slug']) ?>">Åbn episoden →</a>
        </div>
      </article>
      <?php endif; ?>
    </section>

    <?php if ($popular_episodes): ?>
    <section class="section section-dark" aria-labelledby="popular-title">
      <div class="section-header">
        <div>
          <div class="eyebrow">Seernes favoritter</div>
          <h2 id="popular-title">Mest sete på YouTube</h2>
          <p>Rangeret efter afsnittenes samlede visninger.</p>
        </div>
      </div>
      <div class="popular-grid">
        <?php foreach ($popular_episodes as $rank => $ep): ?>
        <a class="popular-card" href="<?= '/episode/' . htmlspecialchars($ep['slug']) ?>">
          <img src="<?= htmlspecialchars($ep['youtube_thumbnail']) ?>" srcset="<?= htmlspecialchars(youtube_thumbnail_srcset($ep['youtube_id'], $ep['youtube_thumbnail'])) ?>" sizes="(max-width: 650px) calc(50vw - 24px), (max-width: 900px) calc(50vw - 32px), 275px" loading="lazy" decoding="async" width="1280" height="720" alt="">
          <div class="popular-rank">#<?= $rank + 1 ?> populær</div>
          <h3><?= htmlspecialchars($ep['title']) ?></h3>
          <div class="popular-views"><?= htmlspecialchars(format_views($ep['youtube_views'])) ?> visninger</div>
        </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if ($guides): ?>
    <section class="section guides-section" id="lytteguider" aria-labelledby="guides-title">
      <h2 id="guides-title">Guides til købmænd</h2>
      <div class="guide-grid">
        <?php foreach ($guides as $guide_slug => $guide_config): ?>
        <a class="guide-card" href="<?= '/guide/' . htmlspecialchars($guide_slug) ?>">
          <div><h3><?= htmlspecialchars($guide_config['title']) ?></h3>
          <p><?= htmlspecialchars($guide_config['summary']) ?></p></div>
          <span class="guide-arrow" aria-hidden="true">→</span>
        </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="section episode-archive" id="episoder" aria-labelledby="episodes-title">
      <div class="section-header">
        <div>
          <div class="eyebrow"><?= count($episodes) ?> samtaler om SaaS</div>
          <h2 id="episodes-title">Find din næste episode</h2>
          <p>Søg på gæst, virksomhed eller det problem, du står med.</p>
        </div>
      </div>
      <div class="episode-tools">
        <label class="search-wrap">
          <span aria-hidden="true">⌕</span>
          <span class="sr-only">Søg i episoder</span>
          <input class="episode-search" id="episode-search" type="search" placeholder="Søg i alle episoder…" autocomplete="off">
        </label>
        <div class="result-count" id="result-count" aria-live="polite"><?= count($episodes) ?> episoder</div>
      </div>
      <div class="filters" role="group" aria-label="Filtrér efter emne">
        <button class="filter-btn" type="button" data-topic="all" aria-pressed="true">Alle</button>
        <?php foreach ($all_topics as $topic): ?>
          <button class="filter-btn" type="button" data-topic="<?= htmlspecialchars(mb_strtolower($topic, 'UTF-8')) ?>" aria-pressed="false"><?= htmlspecialchars($topic) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="episode-grid" id="episode-grid">
        <?php foreach ($episodes as $ep): ?>
        <?php $thumb = $ep['youtube_thumbnail'] ?: ($ep['image'] ?: $cover_image); ?>
        <a class="episode-card-v2" href="<?= '/episode/' . htmlspecialchars($ep['slug']) ?>"
           data-search="<?= htmlspecialchars($ep['title'] . ' ' . teaser($ep['content'], null)) ?>"
           data-topics="<?= htmlspecialchars(mb_strtolower(implode('|', $ep['topics']), 'UTF-8')) ?>">
          <div class="card-media">
            <?php if ($thumb): ?><img class="<?= empty($ep['youtube_thumbnail']) ? 'is-cover' : '' ?>" src="<?= htmlspecialchars($thumb) ?>"<?php if ($ep['youtube_id']): ?> srcset="<?= htmlspecialchars(youtube_thumbnail_srcset($ep['youtube_id'], $ep['youtube_thumbnail'])) ?>" sizes="(max-width: 650px) 126px, (max-width: 900px) calc(50vw - 30px), 370px"<?php endif; ?> loading="lazy" decoding="async" width="640" height="360" alt=""><?php endif; ?>
            <?php if (!empty($ep['youtube_id'])): ?><span class="video-badge">▶ Video</span><?php endif; ?>
          </div>
          <div class="card-body">
            <div class="card-topics"><?php foreach (array_slice($ep['topics'], 0, 2) as $topic): ?><span class="topic"><?= htmlspecialchars($topic) ?></span><?php endforeach; ?></div>
            <h3><?= htmlspecialchars($ep['title']) ?></h3>
            <div class="card-teaser"><?= htmlspecialchars(teaser($ep['content'], 150)) ?></div>
            <div class="card-meta">Ep. <?= (int)$ep['ep_no'] ?> · <?= htmlspecialchars($ep['date_human']) ?><?php if ($ep['duration']): ?> · <?= htmlspecialchars($ep['duration']) ?><?php endif; ?></div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
      <div class="empty-state" id="empty-state">Ingen episoder matcher din søgning endnu.</div>
    </section>

  <?php elseif ($guide): ?>
    <article aria-labelledby="guide-title">
      <header class="guide-hero">
        <nav class="crumbs" aria-label="Brødkrummesti"><a href="/#lytteguider">Guides til købmænd</a><span aria-hidden="true">›</span><span><?= htmlspecialchars($guide['title']) ?></span></nav>
        <h1 id="guide-title"><?= htmlspecialchars($guide['title']) ?></h1>
        <p class="guide-description"><?= htmlspecialchars($guide['description']) ?></p>
      </header>
      <nav class="guide-topics" aria-label="Emner i guiden">
        <?php foreach ($guide['sections'] as $section_slug => $guide_section): ?>
        <a href="<?= '#' . htmlspecialchars($section_slug) ?>"><?= htmlspecialchars($guide_section['title']) ?></a>
        <?php endforeach; ?>
      </nav>
      <?php foreach ($guide['sections'] as $section_slug => $guide_section): ?>
      <section class="guide-topic" id="<?= htmlspecialchars($section_slug) ?>" aria-labelledby="<?= htmlspecialchars($section_slug . '-title') ?>">
      <h2 id="<?= htmlspecialchars($section_slug . '-title') ?>"><?= htmlspecialchars($guide_section['title']) ?></h2>
      <ol class="guide-episodes" role="list">
        <?php foreach ($guide_section['episodes'] as $episode_guid => $recommendation): ?>
        <?php
          $guide_episode = $episodes_by_guid[$episode_guid];
          $guide_thumbnail = $guide_episode['youtube_thumbnail'] ?: $guide_episode['image'];
        ?>
        <li>
          <div><h3><?= htmlspecialchars($recommendation['question']) ?></h3>
          <p><?= htmlspecialchars($recommendation['recommendation']) ?></p></div>
          <a class="guide-episode-link" href="<?= '/episode/' . htmlspecialchars($guide_episode['slug']) ?>">
            <?php if ($guide_thumbnail): ?><img src="<?= htmlspecialchars($guide_thumbnail) ?>"<?php if ($guide_episode['youtube_id']): ?> srcset="<?= htmlspecialchars(youtube_thumbnail_srcset($guide_episode['youtube_id'], $guide_thumbnail)) ?>" sizes="160px"<?php endif; ?> width="160" height="90" loading="lazy" decoding="async" alt=""><?php endif; ?>
            <span class="guide-episode-copy"><span class="related-no">Episode <?= (int)$guide_episode['ep_no'] ?><?php if ($guide_episode['duration']): ?> · <?= htmlspecialchars($guide_episode['duration']) ?><?php endif; ?></span>
            <span><?= htmlspecialchars($guide_episode['title']) ?></span>
            <span class="guide-episode-action">Åbn episoden <span aria-hidden="true">→</span></span></span>
          </a>
        </li>
        <?php endforeach; ?>
      </ol>
      </section>
      <?php endforeach; ?>
    </article>
  <?php elseif ($is_single && $single): ?>
    <article>
      <header class="single-head">
        <nav class="crumbs" aria-label="Brødkrummesti"><a href="/">Forside</a><span aria-hidden="true">›</span><span>Episode <?= (int)$single['ep_no'] ?></span></nav>
        <div class="single-topics"><?php foreach ($single['topics'] as $topic): ?><span class="single-topic"><?= htmlspecialchars($topic) ?></span><?php endforeach; ?></div>
        <h1><?= htmlspecialchars($single['title']) ?></h1>
        <div class="single-meta">
          <span>Episode <?= (int)$single['ep_no'] ?></span><span><?= htmlspecialchars($single['date_human']) ?></span>
          <?php if ($single['duration']): ?><span><?= htmlspecialchars($single['duration']) ?></span><?php endif; ?>
          <?php if ($single['youtube_views']): ?><span><?= htmlspecialchars(format_views($single['youtube_views'])) ?> YouTube-visninger</span><?php endif; ?>
        </div>
      </header>

      <?php if (!empty($single['youtube_id'])): ?>
      <div class="single-video">
        <iframe src="<?= htmlspecialchars('https://www.youtube-nocookie.com/embed/' . $single['youtube_id']) ?>"
            title="<?= htmlspecialchars($single['title']) ?>" width="1280" height="720" loading="lazy"
            referrerpolicy="strict-origin-when-cross-origin" allow="encrypted-media; picture-in-picture; web-share" allowfullscreen></iframe>
      </div>
      <?php elseif (!empty($single['image'])): ?>
      <div class="single-video"><div class="audio-visual"><img src="<?= htmlspecialchars($single['image']) ?>" width="600" height="600" alt="Cover for <?= htmlspecialchars($single['title']) ?>"><span class="audio-only-badge">♪ Denne episode er tilgængelig som lyd</span></div></div>
      <?php endif; ?>

      <div class="single-audio">
        <span class="single-audio-label">Lyt som podcast</span>
        <?php if (!empty($single['audio_url'])): ?><audio controls preload="none"><source src="<?= htmlspecialchars($single['audio_url']) ?>" type="audio/mpeg">Din browser understøtter ikke afspilning.</audio><?php endif; ?>
        <?php $episode_platforms = episode_platform_links($single); ?>
        <nav class="platform-links" aria-label="Lyt på andre platforme">
          <?php foreach ($episode_platforms as $name => $url): ?><a class="pill" href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($name) ?></a><?php endforeach; ?>
        </nav>
      </div>

      <?php $share_link = rtrim($short_url, '/') . '/e/' . (int)$single['ep_no']; ?>
      <div class="share-row"><span>Del episoden:</span><span class="share-url"><?= htmlspecialchars(preg_replace('#^https?://#', '', $share_link)) ?></span><button type="button" class="copy-btn" data-link="<?= htmlspecialchars($share_link) ?>" onclick="copyShareLink(this)">Kopiér link</button></div>

      <?php if (!empty($episode_notes['lead'])): ?>
      <section id="episode-notes" class="episode-notes episode-guide-links" aria-labelledby="episode-notes-title">
        <h2 id="episode-notes-title">Kort fortalt</h2>
        <p class="episode-notes-lead"><?= htmlspecialchars($episode_notes['lead']) ?></p>
        <?php if ($note_moments): ?>
        <h3>Udvalgte kapitler</h3>
        <ul class="episode-chapters">
          <?php foreach ($note_moments as $seconds => $label): ?>
          <li><a href="<?= htmlspecialchars('https://www.youtube.com/watch?v=' . $single['youtube_id'] . '&t=' . $seconds . 's') ?>"><time datetime="PT<?= $seconds ?>S"><?= str_pad(format_duration($seconds), 5, '0', STR_PAD_LEFT) ?></time><span><?= htmlspecialchars($label) ?></span></a></li>
          <?php endforeach; ?>
        </ul>
        <?php elseif ($note_topics): ?>
        <h3>Det hører du om</h3>
        <ul class="episode-notes-topics">
          <?php foreach ($note_topics as $topic): ?>
          <li><?= htmlspecialchars($topic) ?></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if ($note_guide && !empty($episode_notes['next'])): ?>
        <p class="episode-notes-next"><a href="/guide/<?= htmlspecialchars($episode_notes['guide']) ?>"><?= htmlspecialchars($episode_notes['next']) ?> <span aria-hidden="true">→</span></a></p>
        <?php endif; ?>
      </section>
      <?php endif; ?>

      <?php if ($chapters): ?>
      <section class="episode-guide-links" aria-labelledby="chapters-title">
        <h2 id="chapters-title">Kapitler på YouTube</h2>
        <ul class="episode-chapters">
          <?php foreach ($chapters as $seconds => $label): ?>
          <li><a href="<?= htmlspecialchars('https://www.youtube.com/watch?v=' . $single['youtube_id'] . '&t=' . $seconds . 's') ?>"><time datetime="PT<?= $seconds ?>S"><?= str_pad(format_duration($seconds), 5, '0', STR_PAD_LEFT) ?></time><span><?= htmlspecialchars($label) ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>

      <div class="episode-content-wrap">
        <div>
          <div class="content-label">Om episoden</div>
          <div class="content">
            <?= render_episode_description($single['content']) ?>
          </div>
        </div>
        <aside class="episode-aside">
          <strong>Fortsæt samtalen</strong>
          <?php if (!empty($single['youtube_id'])): ?><a href="<?= htmlspecialchars('https://www.youtube.com/watch?v=' . $single['youtube_id']) ?>" target="_blank" rel="noopener">Kommentér på YouTube ↗</a><?php endif; ?>
          <a href="<?= htmlspecialchars($short_url . '/spotify') ?>" target="_blank" rel="noopener">Følg på Spotify ↗</a>
          <a href="<?= htmlspecialchars($short_url . '/apple') ?>" target="_blank" rel="noopener">Følg på Apple ↗</a>
        </aside>
      </div>

      <?php if ($episode_series): ?>
      <section class="episode-guide-links" aria-labelledby="series-title">
        <h2 id="series-title"><?= htmlspecialchars($episode_series['title']) ?></h2>
        <ol>
          <?php foreach ($episode_series['members'] as $part => $member_guid): ?>
          <?php if (isset($episodes_by_guid[$member_guid])): $member = $episodes_by_guid[$member_guid]; ?>
          <li>
            <?php if ($member_guid === $single['guid']): ?>
              <span aria-current="page">Del <?= $part + 1 ?> · Dette afsnit</span>
            <?php else: ?>
              <a href="<?= '/episode/' . htmlspecialchars($member['slug']) ?>">Del <?= $part + 1 ?> · Episode <?= (int)$member['ep_no'] ?></a>
            <?php endif; ?>
          </li>
          <?php endif; ?>
          <?php endforeach; ?>
        </ol>
      </section>
      <?php endif; ?>

      <?php foreach ($guides as $guide_slug => $guide_config): ?>
      <?php if (isset($guide_config['episodes'][$single['guid']])): ?>
        <p class="episode-guide-links"><a href="<?= '/guide/' . htmlspecialchars($guide_slug) ?>"><?= htmlspecialchars($guide_config['title']) ?> · Guides til købmænd</a></p>
      <?php endif; ?>
      <?php endforeach; ?>

      <div class="nav-ep">
        <?= $prev_link ? '<a class="nav-btn left" href="' . $prev_link . '">' . htmlspecialchars($prev_label) . '</a>' : '<span class="nav-btn left disabled">Ingen tidligere</span>' ?>
        <?= $next_link ? '<a class="nav-btn right" href="' . $next_link . '">' . htmlspecialchars($next_label) . '</a>' : '<span class="nav-btn right disabled">Ingen næste</span>' ?>
      </div>

      <?php
        $related = [];
        foreach ($episodes as $rep) {
            if ((int)$rep['ep_no'] === (int)$single['ep_no']) continue;
            if (array_intersect($single['topics'], $rep['topics'])) $related[] = $rep;
            if (count($related) >= 4) break;
        }
        if (count($related) < 4) {
            foreach ($episodes as $rep) {
                if ((int)$rep['ep_no'] === (int)$single['ep_no']) continue;
                if (!in_array($rep, $related, true)) $related[] = $rep;
                if (count($related) >= 4) break;
            }
        }
      ?>
      <?php if ($related): ?>
      <section class="related" aria-labelledby="related-title">
        <div class="eyebrow">Mere i samme spor</div><h2 id="related-title">Se også</h2>
        <div class="related-grid">
          <?php foreach ($related as $rep): $rthumb = $rep['youtube_thumbnail'] ?: ($rep['image'] ?: $cover_image); ?>
          <a class="related-item-v2" href="<?= '/episode/' . htmlspecialchars($rep['slug']) ?>">
            <?php if ($rthumb): ?><img class="<?= empty($rep['youtube_thumbnail']) ? 'is-cover' : '' ?>" src="<?= htmlspecialchars($rthumb) ?>"<?php if ($rep['youtube_id']): ?> srcset="<?= htmlspecialchars(youtube_thumbnail_srcset($rep['youtube_id'], $rep['youtube_thumbnail'])) ?>" sizes="116px"<?php endif; ?> loading="lazy" width="320" height="180" alt=""><?php endif; ?>
            <span class="related-copy"><span class="related-no">Episode <?= (int)$rep['ep_no'] ?></span><span class="related-title"><?= htmlspecialchars($rep['title']) ?></span></span>
          </a>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>
    </article>

  <?php elseif ($is_host && $host_profile): ?>
    <article class="host-profile">
      <nav class="crumbs" aria-label="Brødkrummesti"><a href="/">Forside</a><span aria-hidden="true">›</span><a href="/#vaerterne">Værter</a><span aria-hidden="true">›</span><span><?= htmlspecialchars($host_profile['name']) ?></span></nav>
      <header class="host-hero">
        <div class="host-portrait-frame"><img class="host-portrait" src="<?= htmlspecialchars($host_profile['image']) ?>" width="<?= (int)$host_profile['image_width'] ?>" height="<?= (int)$host_profile['image_height'] ?>" alt="<?= htmlspecialchars($host_profile['name']) ?>, podcastvært på SaaS Købmænd" fetchpriority="high"></div>
        <div>
          <div class="eyebrow">Podcastvært på SaaS Købmænd</div>
          <h1><?= htmlspecialchars($host_profile['name']) ?></h1>
          <p class="host-role"><?= htmlspecialchars($host_profile['role']) ?></p>
          <p class="host-long-bio"><?= htmlspecialchars($host_profile['long_bio']) ?></p>
          <div class="hero-actions">
            <a class="button button-primary" href="<?= htmlspecialchars($host_profile['url']) ?>" target="_blank" rel="me noopener">Besøg website ↗</a>
            <a class="button button-secondary" href="<?= htmlspecialchars($host_profile['linkedin']) ?>" target="_blank" rel="me noopener">LinkedIn ↗</a>
            <a class="button button-secondary" href="<?= htmlspecialchars($host_profile['newsletter']) ?>" target="_blank" rel="noopener">Tilmeld nyhedsbrev</a>
          </div>
        </div>
      </header>

      <div class="host-facts">
        <section aria-labelledby="expertise-title">
          <div class="eyebrow">Arbejder med</div>
          <h2 id="expertise-title">Erfaringsområder</h2>
          <ul class="expertise-list">
            <?php foreach ($host_profile['knowsAbout'] as $topic): ?><li><?= htmlspecialchars($topic) ?></li><?php endforeach; ?>
          </ul>
        </section>
        <section aria-labelledby="companies-title">
          <div class="eyebrow">Virksomheder og projekter</div>
          <h2 id="companies-title">Tilknytninger</h2>
          <ul class="company-list">
            <?php foreach ($host_profile['companies'] as $company): ?><li><a href="<?= htmlspecialchars($company['url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($company['name']) ?> <span aria-hidden="true">↗</span></a></li><?php endforeach; ?>
          </ul>
        </section>
      </div>

      <section class="section host-episodes" aria-labelledby="host-episodes-title">
        <div class="section-header"><div><div class="eyebrow">Fra podcasten</div><h2 id="host-episodes-title">Seneste episoder med <?= htmlspecialchars($host_profile['name']) ?></h2><p>Begge værter medvirker i og er redaktionelt ansvarlige for podcastens episoder.</p></div></div>
        <div class="episode-grid">
          <?php foreach (array_slice($episodes, 0, 6) as $ep): $thumb = $ep['youtube_thumbnail'] ?: ($ep['image'] ?: $cover_image); ?>
          <a class="episode-card-v2" href="<?= '/episode/' . htmlspecialchars($ep['slug']) ?>">
            <div class="card-media"><?php if ($thumb): ?><img class="<?= empty($ep['youtube_thumbnail']) ? 'is-cover' : '' ?>" src="<?= htmlspecialchars($thumb) ?>"<?php if ($ep['youtube_id']): ?> srcset="<?= htmlspecialchars(youtube_thumbnail_srcset($ep['youtube_id'], $ep['youtube_thumbnail'])) ?>" sizes="(max-width: 650px) 126px, (max-width: 900px) calc(50vw - 30px), 330px"<?php endif; ?> loading="lazy" width="640" height="360" alt=""><?php endif; ?><?php if ($ep['youtube_id']): ?><span class="video-badge">▶ Video</span><?php endif; ?></div>
            <div class="card-body"><div class="card-topics"><?php foreach (array_slice($ep['topics'], 0, 2) as $topic): ?><span class="topic"><?= htmlspecialchars($topic) ?></span><?php endforeach; ?></div><h3><?= htmlspecialchars($ep['title']) ?></h3><div class="card-meta">Ep. <?= (int)$ep['ep_no'] ?> · <?= htmlspecialchars($ep['date_human']) ?><?php if ($ep['duration']): ?> · <?= htmlspecialchars($ep['duration']) ?><?php endif; ?></div></div>
          </a>
          <?php endforeach; ?>
        </div>
        <p class="all-episodes-link"><a href="/#episoder">Se alle <?= count($episodes) ?> episoder →</a></p>
      </section>
    </article>

  <?php else: ?>
    <section class="not-found" aria-labelledby="not-found-title">
      <div class="not-found-hero">
        <div class="not-found-copy">
          <span class="not-found-kicker">404 · Udsolgt på denne hylde · saaskøbmænd.dk</span>
          <h1 id="not-found-title">Den side<br>er <span>churnet.</span></h1>
          <p class="not-found-intro">Anders og Bo leder efter siden. Indtil videre har de mest fundet på nye forretningsidéer.</p>
          <div class="not-found-actions">
            <a class="button button-primary" href="/">Tilbage til pod'en <span aria-hidden="true">↗</span></a>
            <button class="not-found-meeting" id="not-found-meeting" type="button" aria-controls="not-found-dialogue" hidden>Indkald til krisemøde <span aria-hidden="true">↻</span></button>
          </div>
        </div>

        <div class="not-found-scene">
          <div class="not-found-stage">
            <div class="not-found-number" aria-hidden="true">404</div>
            <div class="not-found-dialogue" id="not-found-dialogue" role="status" aria-live="polite" aria-atomic="true">
              <p class="not-found-bubble not-found-bubble-anders"><span class="sr-only">Anders: </span><span id="not-found-anders">Vi skal bare finde product-market fit.</span></p>
              <p class="not-found-bubble not-found-bubble-bo"><span class="sr-only">Bo: </span><span id="not-found-bo">Skal vi ikke starte med at finde siden?</span></p>
            </div>
            <div class="not-found-host not-found-host-anders">
              <div class="not-found-portrait"><img src="<?= htmlspecialchars($hosts[0]['image']) ?>" alt="Anders Eiler" width="1024" height="1024"></div>
              <span class="not-found-name">Anders</span>
            </div>
            <div class="not-found-host not-found-host-bo">
              <div class="not-found-portrait"><img src="<?= htmlspecialchars($hosts[1]['image']) ?>" alt="Bo Møller" width="225" height="225"></div>
              <span class="not-found-name">Bo</span>
            </div>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <?php if (!$is_404): ?>
    <section class="newsletter-cta" aria-label="Nyhedsbreve">
      <div><div class="cta-title">Mere SaaS. Mindre varm luft.</div><p class="cta-desc">Få erfaringer om SaaS, iværksætteri og forretning direkte fra værterne.</p></div>
      <div class="cta-buttons"><a class="cta-btn" href="https://anderseiler.com" target="_blank" rel="noopener">Anders' nyhedsbrev</a><a class="cta-btn" href="https://confirmsubscription.com/h/t/6839F4FAFC2AB8F0" target="_blank" rel="noopener">Bo's nyhedsbrev</a></div>
    </section>
    <?php if (!$is_host): ?>
    <section class="hosts-bio" id="vaerterne" aria-labelledby="hosts-title">
      <h2 id="hosts-title" class="hosts-heading">Værterne bag mikrofonerne</h2>
      <?php foreach ($hosts as $host): ?>
      <article class="host">
        <div class="host-card-head"><a href="<?= '/vaert/' . htmlspecialchars($host['slug']) ?>" rel="author" aria-label="Læs profilen for <?= htmlspecialchars($host['name']) ?>"><img class="host-card-portrait" src="<?= htmlspecialchars($host['image']) ?>" width="<?= (int)$host['image_width'] ?>" height="<?= (int)$host['image_height'] ?>" loading="lazy" alt=""></a><div><div class="host-name"><a href="<?= '/vaert/' . htmlspecialchars($host['slug']) ?>" rel="author"><?= htmlspecialchars($host['name']) ?></a></div><div class="host-role-small"><?= htmlspecialchars($host['role']) ?></div></div></div>
        <div class="host-desc"><?= htmlspecialchars($host['long_bio']) ?></div>
        <div class="host-companies">Tilknyttet: <?php foreach ($host['companies'] as $idx => $company): ?><?= $idx ? ', ' : '' ?><a href="<?= htmlspecialchars($company['url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($company['name']) ?></a><?php endforeach; ?>.</div>
        <a class="host-profile-link" href="<?= '/vaert/' . htmlspecialchars($host['slug']) ?>" rel="author">Læs hele profilen →</a>
      </article>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>
  <?php endif; ?>
  </main>
  <?php if (!$is_404): ?>
  <footer class="site-footer">
    <div><strong>SaaS Købmænd</strong><span>En dansk podcast om SaaS, iværksætteri og forretning.</span></div>
    <nav aria-label="Praktiske links"><?php foreach ($platforms as $name => $url): ?><a href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($name) ?></a><?php endforeach; ?><a href="<?= htmlspecialchars($rss_url) ?>">RSS-feed</a><a href="/sitemap.xml">Sitemap</a><a href="/llms.txt">llms.txt</a><a href="https://app.pingpuffin.com/status/index.php?s=8vvWAEH3Uv">Driftsinformation</a></nav>
  </footer>
  <?php endif; ?>
</div>

<?php if (false): // Gammelt view beholdes midlertidigt som reference, men renderes ikke. ?>
<div class="container <?= ($is_single ? 'single' : '') ?>">

    <?php if (!$is_single && !$is_404): ?>
        <?php if (!empty($cover_image)): ?>
            <img src="<?= htmlspecialchars($cover_image) ?>" class="podcast-cover" width="160" height="160" decoding="async" alt="SaaS Købmænd podcast cover">
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($is_single && !$is_404): ?>
        <nav class="crumbs" aria-label="Brødkrummesti">
            <a href="/">Forside</a>
            <span aria-hidden="true">›</span>
            <span>Episode <?= (int)$single['ep_no'] ?></span>
        </nav>
        <h1><?= htmlspecialchars($single['title']) ?></h1>
        <div class="meta">
            <?= htmlspecialchars($single['date_human']) ?> · Episode <?= (int)$single['ep_no'] ?>
            <?php if (!empty($single['duration'])): ?> · ⏱ <?= htmlspecialchars($single['duration']) ?><?php endif; ?>
        </div>

        <?php $share_link = rtrim($short_url, '/') . '/e/' . (int)$single['ep_no']; ?>
        <div class="share-row">
            <span>Del:</span>
            <span class="share-url" id="share-url"><?= htmlspecialchars(preg_replace('#^https?://#', '', $share_link)) ?></span>
            <button type="button" class="copy-btn" data-link="<?= htmlspecialchars($share_link) ?>"
                    onclick="copyShareLink(this)">Kopiér link</button>
        </div>

        <div class="player-row">
          <?php if (!empty($single['audio_url'])): ?>
              <audio controls preload="none">
                  <source src="<?= htmlspecialchars($single['audio_url']) ?>" type="audio/mpeg">
                  Din browser understøtter ikke afspilning.
              </audio>
          <?php else: ?>
              <div style="flex:1;color:#666;">Ingen audio fundet i feedet.</div>
          <?php endif; ?>

          <nav class="platform-links" aria-label="Lyt på platforme">
            <?php foreach ($platforms as $name => $url): ?>
            <a class="pill" href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener">
              <span class="dot" aria-hidden="true"></span> <?= htmlspecialchars(strtok($name, ' ')) ?>
            </a>
            <?php endforeach; ?>
          </nav>
        </div>

        <?php $hero = !empty($single['image']) ? $single['image'] : $cover_image; ?>
        <?php if (!empty($hero)): ?>
          <div class="episode-hero-wrap">
            <img src="<?= htmlspecialchars($hero) ?>" class="episode-hero" loading="lazy" decoding="async" width="600" height="600" alt="Cover for episode <?= (int)$single['ep_no'] ?>: <?= htmlspecialchars($single['title']) ?>">
          </div>
        <?php endif; ?>

        <div class="content">
            <?= render_episode_description($single['content']) ?>
        </div>

        <div class="nav-ep">
            <?php if ($prev_link): ?>
              <a class="nav-btn left" href="<?= $prev_link ?>"><?= htmlspecialchars($prev_label) ?></a>
            <?php else: ?>
              <span class="nav-btn left disabled">Ingen tidligere</span>
            <?php endif; ?>
            <?php if ($next_link): ?>
              <a class="nav-btn right" href="<?= $next_link ?>"><?= htmlspecialchars($next_label) ?></a>
            <?php else: ?>
              <span class="nav-btn right disabled">Ingen næste</span>
            <?php endif; ?>
        </div>

        <?php
          // Relaterede episoder: de nyeste andre episoder (god intern linkbuilding)
          $related = [];
          foreach ($episodes as $rep) {
              if ((int)$rep['ep_no'] === (int)$single['ep_no']) continue;
              $related[] = $rep;
              if (count($related) >= 4) break;
          }
        ?>
        <?php if ($related): ?>
        <section class="related" aria-label="Flere episoder">
            <h2>Flere episoder</h2>
            <?php foreach ($related as $rep): ?>
            <a class="related-item" href="<?= '/episode/' . htmlspecialchars($rep['slug']) ?>">
                <span class="related-no">Ep <?= (int)$rep['ep_no'] ?></span>
                <span class="related-title"><?= htmlspecialchars($rep['title']) ?></span>
            </a>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <!-- CTA -->
        <div class="newsletter-cta">
          <div class="cta-title">Tilmeld dig værternes nyhedsbreve om SaaS & forretning</div>
          <div class="cta-buttons">
            <a class="cta-btn" href="https://anderseiler.com" target="_blank" rel="noopener">Anders' nyhedsbrev</a>
            <a class="cta-btn" href="https://confirmsubscription.com/h/t/6839F4FAFC2AB8F0" target="_blank" rel="noopener">Bo's nyhedsbrev</a>
          </div>
          <div class="cta-desc">Begge nyhedsbreve handler om SaaS, iværksætteri og forretning – direkte fra værterne bag podcasten.</div>
        </div>

        <!-- Bio -->
        <div class="hosts-bio">
          <div class="host">
            <div class="host-name">Anders Eiler</div>
            <div class="host-desc">Anders Eiler er SaaS-iværksætter og podcastvært. Han står bag <a href="https://herodesk.io" target="_blank" rel="noopener">Herodesk</a> og har sin egen side på <a href="https://anderseiler.com" target="_blank" rel="noopener">anderseiler.com</a>.<br/><br/><br/><a href="https://app.pingpuffin.com/status/index.php?s=8vvWAEH3Uv">Driftsinformation</a>.</div>
          </div>
          <div class="host">
            <div class="host-name">Bo Møller</div>
            <div class="host-desc">Bo Møller er serieiværksætter med fokus på SaaS. Han driver <a href="https://alunta.com" target="_blank">Alunta</a>, <a href="https://idguard.dk" target="_blank">idguard.dk</a>, <a href="https://anyhoa.com" target="_blank" rel="noopener">AnyHOA</a>, <a href="https://resos.com" target="_blank" rel="noopener">resOS</a>, <a href="https://pingpuffin.com" target="_blank" rel="noopener">PingPuffin</a>, <a href="https://octoreports.com" target="_blank" rel="noopener">Octoreports</a>, <a href="https://morningscore.io" target="_blank" rel="noopener">Morningscore</a> og <a href="https://boligforeningsweb.dk" target="_blank" rel="noopener">Boligforeningsweb</a>. Læs mere på <a href="https://bandeja.org" target="_blank" rel="noopener">bandeja.org</a>.</div>
          </div>
        </div>

    <?php elseif ($is_404): ?>
        <div class="http404">
            <div class="oops">404</div>
            <h1>Siden findes ikke</h1>
            <p class="joke">
                Det ligner en klassisk SaaS-fejl: <em>Feature not found</em> 🙈<br>
                Maybe it’s on the <strong>Enterprise plan</strong>?
            </p>
            <a class="home-btn" href="/">← Til forsiden</a>
            <div class="suggest">Eller prøv en af de nyeste episoder:</div>
            <div class="suggest-list">
                <?php
                $max = min(5, count($episodes));
                for ($i = 0; $i < $max; $i++):
                    $ep = $episodes[$i];
                ?>
                    <a href="<?= '/episode/' . htmlspecialchars($ep['slug']) ?>">Ep <?= (int)$ep['ep_no'] ?>: <?= htmlspecialchars(mb_substr($ep['title'], 0, 40, 'UTF-8')) ?><?= (mb_strlen($ep['title'],'UTF-8')>40 ? '…' : '') ?></a>
                <?php endfor; ?>
            </div>
        </div>

    <?php else: ?>
        <h1>SaaS Købmænd Podcast</h1>
        <div class="desc">Alle episoder fra SaaS Købmænd. Udkommer (næsten) hver mandag.</div>

        <!-- ✅ Forside-links tilbage til præcis original markup (ingen inline style) -->
        <div class="links">
            <?php foreach ($platforms as $name => $url): ?>
            <a class="plink" href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($name) ?></a>
            <?php endforeach; ?>
        </div>

        <?php foreach ($episodes as $ep): ?>
        <div class="episode">
            <a class="episode-card" href="<?= '/episode/' . htmlspecialchars($ep['slug']) ?>">
                <h2 class="episode-title"><?= htmlspecialchars($ep['title']) ?></h2>
                <div class="episode-date">
                    Episode <?= (int)$ep['ep_no'] ?> · <?= htmlspecialchars($ep['date_human']) ?>
                    <?php if (!empty($ep['duration'])): ?> · ⏱ <?= htmlspecialchars($ep['duration']) ?><?php endif; ?>
                </div>
                <div class="teaser">
                    <?= htmlspecialchars(teaser($ep['content'], 110)) ?>
                </div>
            </a>
        </div>
        <?php endforeach; ?>

        <!-- CTA -->
        <div class="newsletter-cta">
          <div class="cta-title">Tilmeld dig værternes nyhedsbreve om SaaS & forretning</div>
          <div class="cta-buttons">
            <a class="cta-btn" href="https://anderseiler.com" target="_blank" rel="noopener">Anders' nyhedsbrev</a>
            <a class="cta-btn" href="https://confirmsubscription.com/h/t/6839F4FAFC2AB8F0" target="_blank" rel="noopener">Bo's nyhedsbrev</a>
          </div>
          <div class="cta-desc">Begge nyhedsbreve handler om SaaS, iværksætteri og forretning – direkte fra værterne bag podcasten.</div>
        </div>

        <!-- Bio -->
        <div class="hosts-bio">
          <div class="host">
            <div class="host-name">Anders Eiler</div>
            <div class="host-desc">Anders Eiler er SaaS-iværksætter og podcastvært. Han står bag <a href="https://herodesk.io" target="_blank" rel="noopener">Herodesk</a> og har sin egen side på <a href="https://anderseiler.com" target="_blank" rel="noopener">anderseiler.com</a>.<br/><br/><br/><a href="https://app.pingpuffin.com/status/index.php?s=8vvWAEH3Uv">Driftsinformation</a>.</div>
          </div>
          <div class="host">
            <div class="host-name">Bo Møller</div>
            <div class="host-desc">Bo Møller er serieiværksætter med fokus på SaaS. Han driver <a href="https://alunta.com" target="_blank">Alunta</a>, <a href="https://idguard.dk" target="_blank">idguard.dk</a>, <a href="https://anyhoa.com" target="_blank" rel="noopener">AnyHOA</a>, <a href="https://resos.com" target="_blank" rel="noopener">resOS</a>, <a href="https://pingpuffin.com" target="_blank" rel="noopener">PingPuffin</a>, <a href="https://octoreports.com" target="_blank" rel="noopener">Octoreports</a>, <a href="https://morningscore.io" target="_blank" rel="noopener">Morningscore</a> og <a href="https://boligforeningsweb.dk" target="_blank" rel="noopener">Boligforeningsweb</a>. Læs mere på <a href="https://bandeja.org" target="_blank" rel="noopener">bandeja.org</a>.</div>
          </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<script>
// Kopiér del-link. Bruger Clipboard API i secure context (HTTPS), ellers
// en execCommand-fallback, så knappen også virker uden HTTPS.
function copyShareLink(btn){
  var link = btn.getAttribute('data-link');
  function done(){
    var t = btn.textContent;
    btn.textContent = 'Kopieret ✓';
    setTimeout(function(){ btn.textContent = t; }, 1500);
  }
  function fallback(){
    var ta = document.createElement('textarea');
    ta.value = link; ta.setAttribute('readonly','');
    ta.style.position = 'fixed'; ta.style.left = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch(e){}
    document.body.removeChild(ta);
    if (ok) done();
  }
  if (navigator.clipboard && navigator.clipboard.writeText){
    navigator.clipboard.writeText(link).then(done, fallback);
  } else {
    fallback();
  }
}
</script>
<script src="/assets/site-v2.js?v=5"></script>
<?php if ($is_404): ?><script src="/assets/not-found.js?v=1"></script><?php endif; ?>
</body>
</html>
