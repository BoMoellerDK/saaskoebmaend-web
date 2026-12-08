<?php
const BASE_URL = 'http://127.0.0.1:8877';

$checks = 0;
$failures = [];
$snapshot = @simplexml_load_file(dirname(__DIR__) . '/data/podcast-rss-fallback.xml');
$expected_episode_count = $snapshot ? count($snapshot->channel->item) : 0;
$seed_payload = json_decode((string)@file_get_contents(dirname(__DIR__) . '/data/youtube-catalog-seed.json'), true);
$seed_episodes = is_array($seed_payload) && isset($seed_payload['episodes']) ? $seed_payload['episodes'] : [];
$expected_episodes = [];

if ($snapshot) {
    $channel_itunes = $snapshot->channel->children('itunes', true);
    $channel_image = '';
    if ($channel_itunes && isset($channel_itunes->image)) {
        $channel_image_attributes = $channel_itunes->image->attributes();
        $channel_image = (string)($channel_image_attributes['href'] ?? '');
    }
    foreach ($snapshot->channel->item as $index => $item) {
        $item_itunes = $item->children('itunes', true);
        $episode_number = isset($item_itunes->episode)
            ? (int)$item_itunes->episode
            : ($expected_episode_count - $index);
        $rss_image = $channel_image;
        if (isset($item_itunes->image)) {
            $item_image_attributes = $item_itunes->image->attributes();
            $rss_image = (string)($item_image_attributes['href'] ?? $rss_image);
        }
        $expected_episodes[$episode_number] = [
            'guid' => (string)$item->guid,
            'title' => (string)$item->title . ' – SaaS Købmænd',
            'image' => isset($seed_episodes[(string)$episode_number]['thumbnail'])
                ? $seed_episodes[(string)$episode_number]['thumbnail']
                : $rss_image,
        ];
    }
}

function check($condition, $message) {
    global $checks, $failures;
    $checks++;
    if (!$condition) $failures[] = $message;
}

function request_path($path) {
    $context = stream_context_create(['http' => [
        'ignore_errors' => true,
        'timeout' => 10,
        'follow_location' => 0,
    ]]);
    $stream = @fopen(BASE_URL . $path, 'r', false, $context);
    $body = false;
    $headers = [];
    if ($stream !== false) {
        $metadata = stream_get_meta_data($stream);
        $headers = $metadata['wrapper_data'] ?? [];
        $body = stream_get_contents($stream);
        fclose($stream);
    }
    $status = 0;
    if (isset($headers[0]) && preg_match('/\s(\d{3})\s/', $headers[0], $match)) $status = (int)$match[1];
    return ['status' => $status, 'headers' => $headers, 'body' => $body === false ? '' : $body];
}

function meta_property($html, $property) {
    if ($html === '') return '';
    $dom = new DOMDocument();
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);
    $nodes = $xpath->query('//meta[@property="' . $property . '"]/@content');
    return $nodes->length ? $nodes->item(0)->nodeValue : '';
}

function expected_image_dimensions($url) {
    if (strpos($url, '/maxresdefault.jpg') !== false) return [1280, 720];
    if (strpos($url, '/sddefault.jpg') !== false) return [640, 480];
    if (strpos($url, '/hqdefault.jpg') !== false) return [480, 360];
    if (strpos($url, '/mqdefault.jpg') !== false) return [320, 180];
    return [1400, 1400];
}

function expected_image_type($url) {
    $extension = strtolower(pathinfo((string)parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
    $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
    return $types[$extension] ?? '';
}

$runtime_file = getenv('SAASKOBMAEND_YOUTUBE_RUNTIME_FILE');
check((bool)$runtime_file, 'Testserveren mangler en isoleret runtime-fil');
if ($runtime_file) {
    file_put_contents($runtime_file, json_encode([
        'channel_id' => 'UCEPkljgNMsbW3lNYZ-j6VHw',
        'updated_at' => '2000-01-01T00:00:00+00:00',
        'episodes' => [
            '10' => [
                'id' => 'TAlehw-gM-s',
                'title' => 'Forkert runtime-værdi',
                'thumbnail' => 'https://i.ytimg.com/vi/TAlehw-gM-s/maxresdefault.jpg',
                'views' => 0,
                'match' => 'runtime-test',
            ],
        ],
    ], JSON_PRETTY_PRINT));
}

$home = request_path('/');
check($home['status'] === 200, 'Forsiden svarer ikke 200');
check($expected_episode_count >= 72, 'RSS-snapshot indeholder færre end 72 episoder');
check(substr_count($home['body'], 'class="episode-card-v2"') === $expected_episode_count, 'Forsiden indeholder ikke alle RSS-episoder');
$popular_snapshot = json_decode((string)file_get_contents(dirname(__DIR__) . '/data/youtube-popular-views.json'), true);
$expected_popular = [];
foreach ($expected_episodes as $number => $episode) {
    $video_id = $seed_episodes[$number]['id'] ?? '';
    if (!empty($popular_snapshot[$video_id])) $expected_popular[$number] = $popular_snapshot[$video_id];
}
arsort($expected_popular, SORT_NUMERIC);
preg_match_all('/class="popular-card" href="\/episode\/(\d+)-/', $home['body'], $popular_matches);
$expected_popular_views = array_slice(array_values($expected_popular), 0, 4);
$actual_popular_views = array_map(function ($number) use ($expected_popular) {
    return $expected_popular[$number] ?? 0;
}, $popular_matches[1]);
check(count($actual_popular_views) === 4 && $actual_popular_views === $expected_popular_views, 'Forsiden viser ikke de fire matchede afsnit med flest visninger fra det gemte YouTube-øjebliksbillede');
check(strpos($home['body'], 'id="episode-search"') !== false, 'Søgning mangler');
check(strpos($home['body'], 'href="/assets/icons/podcast-cover-96.png"') !== false, 'Forsiden bruger ikke podcastcoveret som favicon');
check(strpos($home['body'], '/assets/site-v2.js?v=5') !== false, 'JavaScript mangler');
check(strpos($home['body'], '</html>') !== false, 'HTML-outputtet er afkortet, sandsynligvis pga. en PHP-fatal');

foreach (['/den-her-side-findes-ikke', '/episode/findes-ikke', '/vaert/findes-ikke', '/guide/findes-ikke', '/e/999999'] as $missing_path) {
    $missing = request_path($missing_path);
    $missing_dom = new DOMDocument();
    @$missing_dom->loadHTML($missing['body']);
    $missing_xpath = new DOMXPath($missing_dom);
    check($missing['status'] === 404, $missing_path . ' svarer ikke 404');
    check($missing_xpath->query('//meta[@name="robots" and @content="noindex"]')->length === 1, $missing_path . ' mangler noindex');
    check($missing_xpath->query('//link[@rel="canonical"]')->length === 0, $missing_path . ' har en canonical URL');
    check($missing_xpath->query('//button[@id="not-found-meeting"]')->length === 1, $missing_path . ' mangler krisemødet');
    check($missing_xpath->query('//div[@id="not-found-dialogue" and @aria-live="polite"]')->length === 1, $missing_path . ' mangler tilgængelige talebobler');
    check($missing_xpath->query('//header | //footer')->length === 0, $missing_path . ' viser header eller footer');
    check($missing_xpath->query('//main//a[@href="/"]')->length === 1, $missing_path . ' mangler link tilbage til forsiden');
    check(strpos($missing['body'], '</html>') !== false, $missing_path . ' har afkortet HTML');
}
check(strpos($home['body'], '/assets/not-found.') === false, '404-assets indlæses på forsiden');
check(strpos($home['body'], '<header class="site-header">') !== false && strpos($home['body'], '<footer class="site-footer">') !== false, 'Forsiden mangler header eller footer');

$episode_72 = request_path('/episode/72-er-du-blevet-traet-af-dit');
check($episode_72['status'] === 200, 'Episode 72 svarer ikke 200');
check(meta_property($episode_72['body'], 'og:title') === 'Er du blevet træt af dit eget firma? Her er (den lovlige) løsning. – SaaS Købmænd', 'Episode 72 har ikke en fuld, meningsfuld OG-titel');
check(meta_property($episode_72['body'], 'og:image') === 'https://i.ytimg.com/vi/t0M0lAR4WcY/maxresdefault.jpg', 'Episode 72 har forkert OG-image');
check(meta_property($episode_72['body'], 'og:image:secure_url') === meta_property($episode_72['body'], 'og:image'), 'OG-image mangler secure_url');
check(meta_property($episode_72['body'], 'og:image:width') === '1280', 'Episode 72 har forkert OG-billedbredde');
check(meta_property($episode_72['body'], 'og:image:height') === '720', 'Episode 72 har forkert OG-billedhøjde');
check(strpos($episode_72['body'], 'VideoObject') !== false, 'Episode 72 mangler VideoObject-schema');
check(strpos($episode_72['body'], 'AudioObject') !== false, 'Episode 72 mangler AudioObject-schema');
check(strpos($episode_72['body'], '</html>') !== false, 'Episodesidens HTML er afkortet');

$episode_12 = request_path('/episode/12-saadan-saelger-man-en-virksomhed-for');
$notes_dom = new DOMDocument();
@$notes_dom->loadHTML($episode_12['body']);
$notes_xpath = new DOMXPath($notes_dom);
$notes_section = '//section[@id="episode-notes"]';
check($episode_12['status'] === 200 && $notes_xpath->query($notes_section)->length === 1, 'Episode 12 mangler sine episodenoter');
check($notes_xpath->query($notes_section . '//time')->length === 3, 'Episode 12 mangler de tre udvalgte kapitler');
check($notes_xpath->query($notes_section . '//a[@href="/guide/saelg-en-virksomhed"]')->length === 1, 'Episode 12 mangler linket til salgsguiden');

$episode_10 = request_path('/episode/10-update-paa-firmaerne-vi-ringer');
check($episode_10['status'] === 200, 'Episode 10 svarer ikke 200');
check(strpos($episode_10['body'], 'class="episode-notes-topics"') !== false, 'Episode 10 mangler sine emner i tekstform');
check(strpos($episode_10['body'], 'id="chapters-title"') === false, 'Episode 10 viser de fejlbehæftede YouTube-tidskoder');
check(meta_property($episode_10['body'], 'og:image') === 'https://i.ytimg.com/vi/TAlehw-gM-s/sddefault.jpg', 'Seed-thumbnailen vinder ikke over runtime');
check(meta_property($episode_10['body'], 'og:image:width') === '640', 'SD-thumbnailen har forkert OG-billedbredde');
check(meta_property($episode_10['body'], 'og:image:height') === '480', 'SD-thumbnailen har forkert OG-billedhøjde');
check(strpos($episode_10['body'], 'TAlehw-gM-s/maxresdefault.jpg 1280w') === false, 'Den defekte maxres-thumbnail findes stadig i srcset');

$host = request_path('/vaert/anders-eiler');
check($host['status'] === 200 && strpos($host['body'], 'Anders Eiler') !== false, 'Værtssiden virker ikke');

$short = request_path('/e/72');
check($short['status'] === 301, 'Kortlinket giver ikke 301');
check((bool)array_filter($short['headers'], function ($header) {
    return stripos($header, 'Location: https://xn--saaskbmnd-m3a9q.dk/episode/72-') === 0;
}), 'Kortlinket mangler korrekt Location-header');

$episode_path = '/episode/72-er-du-blevet-traet-af-dit';
$campaign_query = '?utm_source=nyhedsbrev&utm_content=Bo%20M%C3%B8ller';
foreach (['/e/72', $episode_path . '/', '/episode/72-tidligere-titel'] as $redirect_path) {
    $campaign_redirect = request_path($redirect_path . $campaign_query);
    check($campaign_redirect['status'] === 301, $redirect_path . ' giver ikke 301 med kampagneparametre');
    check(in_array('Location: https://xn--saaskbmnd-m3a9q.dk' . $episode_path . $campaign_query, $campaign_redirect['headers'], true),
        $redirect_path . ' bevarer ikke kampagneparametrene i omdirigeringen');
}

$sitemap = request_path('/sitemap.xml');
check($sitemap['status'] === 200, 'Sitemap svarer ikke 200');
$sitemap_xml = simplexml_load_string($sitemap['body']);
$sitemap_dates = [];
foreach ($sitemap_xml->url as $entry) {
    $sitemap_dates[(string)$entry->loc] = (string)$entry->lastmod;
}
$sitemap_urls = [];
preg_match_all('#<loc>([^<]+)</loc>#', $sitemap['body'], $sitemap_matches);
$sitemap_urls = $sitemap_matches[1];
$episode_urls = array_values(array_filter($sitemap_urls, function ($url) {
    return strpos($url, '/episode/') !== false;
}));
check(count($episode_urls) === $expected_episode_count, 'Sitemap indeholder ikke alle episodesider');
$guide_paths = ['/guide/saelg-en-virksomhed', '/guide/danske-saas-founderhistorier', '/guide/foerste-saas-kunder', '/guide/ai-i-saas'];
check(count($sitemap_urls) === $expected_episode_count + 3 + count($guide_paths), 'Sitemap mangler forside, værtssider eller lytteguider');
foreach ($guide_paths as $guide_path) {
    $guide_page = request_path($guide_path);
    check($guide_page['status'] === 200, $guide_path . ' svarer ikke 200');
    $guide_url = 'https://xn--saaskbmnd-m3a9q.dk' . $guide_path;
    check(in_array($guide_url, $sitemap_urls, true), $guide_path . ' mangler i sitemap');
    $guide_dom = new DOMDocument();
    @$guide_dom->loadHTML($guide_page['body']);
    $guide_xpath = new DOMXPath($guide_dom);
    check($guide_xpath->evaluate('string(//link[@rel="canonical"]/@href)') === $guide_url, $guide_path . ' har forkert canonical');
    $recommended = $guide_xpath->query('//ol[@class="guide-episodes"]//a/@href');
    check($recommended->length >= 4, $guide_path . ' mangler anbefalede afsnit');
    foreach ($recommended as $link) {
        check(in_array('https://xn--saaskbmnd-m3a9q.dk' . $link->nodeValue, $episode_urls, true), $guide_path . ' linker til en episode uden for sitemap');
    }
}
check(strpos($home['body'], 'href="/guide/saelg-en-virksomhed"') !== false, 'Forsiden linker ikke til lytteguiden om salg');
check(strpos($home['body'], '<h2 id="guides-title">Guides til købmænd</h2>') !== false, 'Guides til købmænd har forkert overskrift');
$clerk = request_path('/episode/20-fra-ingenting-150-mand');
check(strpos($clerk['body'], '<title>Hans-Kristian Bjerregaard om at bygge Clerk (del 1 af 3)') !== false, 'Clerk del 1 mangler den særskilte sidetitel');
check(strpos($clerk['body'], 'href="/episode/22-fra-ingenting-150-mand"') !== false, 'Clerk del 1 linker ikke til del 3');
$clerk_part_two = request_path('/episode/21-fra-ingenting-150-mand');
check(strpos($clerk_part_two['body'], 'id="chapters-title"') !== false, 'Clerk del 2 mangler de importerede YouTube-kapitler');
$dhh = request_path('/episode/53-david-heinemeier-hansson-saas-som-vi');
check(strpos($dhh['body'], 'watch?v=lv8iqirB28w&amp;t=494s') !== false, 'Det redaktionelle Basecamp-kapitel mangler');

$rendered_og_titles = [];
$rendered_og_images = [];
$approved_notes = json_decode(file_get_contents(dirname(__DIR__) . '/data/episode-notes.json'), true, 512, JSON_THROW_ON_ERROR);
foreach ($episode_urls as $episode_url) {
    $path = parse_url($episode_url, PHP_URL_PATH);
    $episode = request_path($path);
    $og_title = meta_property($episode['body'], 'og:title');
    $og_image = meta_property($episode['body'], 'og:image');
    preg_match('#/episode/(\d+)-#', $path, $episode_number_match);
    $episode_number = isset($episode_number_match[1]) ? (int)$episode_number_match[1] : 0;
    $expected = $expected_episodes[$episode_number] ?? ['title' => '', 'image' => ''];
    list($expected_width, $expected_height) = expected_image_dimensions($expected['image']);
    check($episode['status'] === 200, $path . ' svarer ikke 200');
    check($og_title === $expected['title'], $path . ' har ikke episodens fulde OG-titel');
    check($og_image === $expected['image'] && strpos($og_image, 'https://') === 0, $path . ' har ikke episodens forventede OG-image');
    check(meta_property($episode['body'], 'og:image:secure_url') === $og_image, $path . ' mangler korrekt secure OG-image');
    check(meta_property($episode['body'], 'og:image:type') === expected_image_type($og_image), $path . ' har forkert OG-billedtype');
    check((int)meta_property($episode['body'], 'og:image:width') === $expected_width, $path . ' har forkert OG-billedbredde');
    check((int)meta_property($episode['body'], 'og:image:height') === $expected_height, $path . ' har forkert OG-billedhøjde');
    check(strpos($episode['body'], '</html>') !== false, $path . ' har afkortet HTML');
    $notes = $approved_notes[$expected['guid'] ?? ''] ?? [];
    if ($notes) {
        check(strpos($episode['body'], htmlspecialchars($notes['lead'])) !== false, $path . ' mangler sit godkendte resumé');
    }
    if (!empty($notes['updated'])) {
        check(($sitemap_dates[$episode_url] ?? '') >= $notes['updated'], $path . ' mangler redaktionsdato i sitemap');
    }
    $rendered_og_titles[] = $og_title;
    $rendered_og_images[] = $og_image;
}
check(count(array_unique($rendered_og_titles)) === $expected_episode_count, 'Episodesiderne har ikke unikke OG-titler');
$expected_unique_images = count(array_unique(array_column($expected_episodes, 'image')));
check(
    count(array_unique($rendered_og_images)) === $expected_unique_images,
    'Episodesidernes antal unikke OG-images svarer ikke til katalog og RSS-fallbacks'
);

if ($runtime_file && is_file($runtime_file)) {
    $after_first_request = file_get_contents($runtime_file);
    $runtime_payload = json_decode($after_first_request, true);
    check(empty($runtime_payload['episodes']), 'Runtime-kataloget indeholder kopier af seed-episoder');
    usleep(1100000);
    request_path('/');
    $after_second_request = file_get_contents($runtime_file);
    check($after_first_request === $after_second_request, 'Runtime-kataloget omskrives ved uændrede requests');
    @unlink($runtime_file);
}

echo json_encode([
    'checks' => $checks,
    'episodes' => $expected_episode_count,
    'failures' => $failures,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;

exit($failures ? 1 : 0);
