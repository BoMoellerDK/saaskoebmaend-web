<?php
$root = dirname(__DIR__);
$fixtures = $root . '/tests/fixtures';
$temp = tempnam(sys_get_temp_dir(), 'sk-review-');
unlink($temp);
mkdir($temp);
$namespace = basename($temp);
$feed_url = 'file://' . $temp . '/atom.xml';
$page_url = 'file://' . $temp . '/channel.html';
$runtime_file = $temp . '/runtime.json';
$cache_prefix = sys_get_temp_dir() . '/saaskobmaend_youtube_';
$atom_key = md5($feed_url . '|' . $namespace);
$page_key = md5($page_url . '|' . $namespace);
$atom_cache = $cache_prefix . $atom_key . '.xml';
$page_cache = $cache_prefix . 'page_' . $page_key . '.html';
$failures = [];
$checks = 0;

function review_check($condition, $message) {
    global $checks, $failures;
    $checks++;
    if (!$condition) $failures[] = $message;
}

function run_review($code, $arg, $rss_file) {
    global $root, $fixtures, $feed_url, $page_url, $runtime_file, $namespace, $temp;
    $env = array_merge(getenv(), [
        'SAASKOBMAEND_RSS_URL' => 'file://' . $rss_file,
        'SAASKOBMAEND_RSS_SNAPSHOT_FILE' => $temp . '/snapshot.xml',
        'SAASKOBMAEND_YOUTUBE_FEED_URL' => $feed_url,
        'SAASKOBMAEND_YOUTUBE_PAGE_URL' => $page_url,
        'SAASKOBMAEND_YOUTUBE_RUNTIME_FILE' => $runtime_file,
        'SAASKOBMAEND_YOUTUBE_THUMBNAIL_PROBE_URL' => 'file://' . $fixtures . '/youtube-thumbnails/',
        'SAASKOBMAEND_APPLE_LOOKUP_URL' => 'file:///dev/null',
        'SAASKOBMAEND_CACHE_NAMESPACE' => $namespace,
    ]);
    $cmd = [PHP_BINARY, '-r', $code, $arg];
    $process = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['file', $temp . '/errors.log', 'a']], $pipes, $root, $env);
    $html = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    if (proc_close($process) !== 0) throw new RuntimeException(file_get_contents($temp . '/errors.log'));
    return $html;
}

function render_review($route, $rss_file) {
    return run_review('$_SERVER["REQUEST_URI"] = $argv[1]; require "public_html/index.php";', $route, $rss_file);
}

try {
    $rss_file = $fixtures . '/synthetic-rss.xml';
    copy($fixtures . '/synthetic-youtube.xml', $temp . '/atom.xml');
    file_put_contents($temp . '/channel.html', 'Service unavailable');

    render_review('/vaert/anders-eiler', $rss_file);
    render_review('/sitemap.xml', $rss_file);
    review_check(!is_file($page_cache . '.lock') && !is_file($atom_cache . '.lock'), 'Vært og sitemap må ikke hente YouTube-data');

    $home = render_review('/', $rss_file);
    review_check(strpos($home, 'Lyt til episoden') !== false && is_file($page_cache . '.lock'), 'En fejlet kanalopdatering gemmer ikke et videomatch');
    copy($fixtures . '/synthetic-youtube-durations.html', $temp . '/channel.html');
    $home = render_review('/', $rss_file);
    review_check(strpos($home, 'data-video-id="AbCdEfGhI_1"') === false, 'YouTube-kanalen forsøges igen i cooldown-perioden');
    file_put_contents($page_cache . '.lock', (string)(time() - 61));
    $home = render_review('/', $rss_file);
    review_check(strpos($home, 'data-video-id="AbCdEfGhI_1"') !== false, 'Efter cooldown hentes den komplette video');
    preg_match('#href="(/episode/92-[^"]+)"#', $home, $episode_link);
    preg_match('#href="(/episode/72-[^"]+)"#', $home, $seed_link);

    $rss = file_get_contents($rss_file);
    $missing_duration = $temp . '/rss-uden-varighed.xml';
    file_put_contents($missing_duration, str_replace('<itunes:duration>00:30:00</itunes:duration>', '', $rss));
    $episode = render_review($episode_link[1], $missing_duration);
    $saved = json_decode(file_get_contents($runtime_file), true)['episodes'];
    review_check(strpos($episode, '/embed/AbCdEfGhI_1') !== false && ($saved[92]['id'] ?? '') === 'AbCdEfGhI_1', 'RSS uden varighed taber et valideret videomatch');

    file_put_contents($runtime_file, json_encode(['episodes' => [72 => [
        'id' => 't0M0lAR4WcY',
        'date_iso' => '2026-08-03',
        'published_iso' => '2026-08-03T05:00:15+00:00',
        'views' => 4142,
    ]]]));
    unlink($atom_cache);
    unlink($atom_cache . '.lock');
    file_put_contents($temp . '/atom.xml', 'Service unavailable');
    unlink($page_cache);
    file_put_contents($temp . '/channel.html', 'Service unavailable');
    $seed_path = $seed_link[1];
    $first = render_review($seed_path, $rss_file);
    $second = render_review($seed_path, $rss_file);
    foreach ([$first, $second] as $body) {
        review_check(strpos($body, '4,1k YouTube-visninger') !== false && strpos($body, '2026-08-03T05:00:15+00:00') !== false, 'Migrering til seed mister dato eller visninger');
    }

    // Atom-udfald skal heller ikke gentage HTTP-forsøget før cooldown.
    copy($fixtures . '/synthetic-youtube.xml', $temp . '/atom.xml');
    render_review('/', $rss_file);
    review_check(!is_file($atom_cache), 'Atom-feedet hentes igen i cooldown-perioden');
    file_put_contents($atom_cache . '.lock', (string)(time() - 61));
    file_put_contents($temp . '/atom.xml', '<feed xmlns="http://www.w3.org/2005/Atom" xmlns:yt="http://www.youtube.com/xml/schemas/2015"><entry><yt:videoId>t0M0lAR4WcY</yt:videoId><title>Episode 72</title></entry></feed>');
    $episode = render_review($seed_path, $rss_file);
    review_check(strpos($episode, '4,1k YouTube-visninger') !== false && strpos($episode, '2026-08-03T05:00:15+00:00') !== false, 'Tomme Atom-felter erstatter kendte værdier fra kataloget');
    unlink($atom_cache);
    file_put_contents($atom_cache . '.lock', (string)(time() - 61));

    // Brug en frisk historik, så testen ikke genfinder det tidligere verificerede id.
    @unlink($cache_prefix . 'video_history_' . $atom_key . '.json');
    unlink($runtime_file);
    $unrelated = [
        ['id' => 'StaleExact1', 'title' => 'Episode 92: Automatiseret testepisode om video', 'date' => '2026-04-14'],
        ['id' => 'OldSeries92', 'title' => 'Testepisode om video og lyd #92', 'date' => '2026-04-14'],
        ['id' => 'SameDayNo92', 'title' => 'Produktdemo #92: Månedens dashboard', 'date' => '2026-12-14'],
        ['id' => 'WrongPart91', 'title' => 'Episode 91: Automatiseret testepisode om video', 'date' => '2026-12-14'],
    ];
    $entries = '';
    $renderers = [];
    foreach ($unrelated as $video) {
        $entries .= '<entry><yt:videoId>' . $video['id'] . '</yt:videoId><title>' . $video['title']
            . '</title><published>' . $video['date'] . 'T05:00:00Z</published></entry>';
        $renderers[] = ['videoRenderer' => [
            'videoId' => $video['id'],
            'title' => ['simpleText' => $video['title']],
            'lengthText' => ['simpleText' => '30:00'],
        ]];
    }
    file_put_contents($temp . '/atom.xml', '<feed xmlns="http://www.w3.org/2005/Atom" xmlns:yt="http://www.youtube.com/xml/schemas/2015">' . $entries . '</feed>');
    file_put_contents($temp . '/channel.html', '<script>var ytInitialData = ' . json_encode(['contents' => $renderers]) . ';</script>');
    file_put_contents($page_cache . '.lock', (string)(time() - 61));
    $home = render_review('/', $rss_file);
    review_check(strpos($home, 'Lyt til episoden') !== false, 'En kandidat uden relevant titel, dato eller nummer blev valgt');
    $saved = json_decode(file_get_contents($runtime_file), true)['episodes'];
    review_check(!isset($saved[92]), 'En uvedkommende video blev gemt som episode 92');

    unlink($atom_cache);
    unlink($page_cache);
    file_put_contents($atom_cache . '.lock', (string)(time() - 61));
    file_put_contents($page_cache . '.lock', (string)(time() - 61));
    $hashtag_title = '#1 på Google: Sådan gør du';
    $hashtag_rss = $temp . '/rss-hashtag.xml';
    file_put_contents($hashtag_rss, str_replace('Episode 92: Automatiseret testepisode om video', $hashtag_title, $rss));
    file_put_contents($temp . '/atom.xml', '<feed xmlns="http://www.w3.org/2005/Atom" xmlns:yt="http://www.youtube.com/xml/schemas/2015"><entry><yt:videoId>Hashtag0001</yt:videoId><title>' . $hashtag_title . '</title><published>2026-12-14T05:00:00Z</published></entry></feed>');
    file_put_contents($temp . '/channel.html', '<script>var ytInitialData = ' . json_encode(['videoRenderer' => [
        'videoId' => 'Hashtag0001',
        'title' => ['simpleText' => $hashtag_title],
        'lengthText' => ['simpleText' => '30:00'],
    ]]) . ';</script>');
    $home = render_review('/', $hashtag_rss);
    review_check(strpos($home, 'data-video-id="Hashtag0001"') !== false, 'Et almindeligt hashtag i titlen blev fejltolket som et episodenummer');

    // To requests læser samme version, hvorefter det ældste afslutter sidst.
    $catalog = run_review('
        $_SERVER["REQUEST_URI"] = "/vaert/anders-eiler";
        ob_start(); require "public_html/index.php"; ob_end_clean();
        $file = getenv("SAASKOBMAEND_YOUTUBE_RUNTIME_FILE");
        $original = read_youtube_catalog($file)["episodes"];
        $first = [92 => ["id" => "SecondVid01"]] + $original;
        $later = [92 => ["id" => "StaleVideo1"], 93 => ["id" => "AnotherVid1"], 94 => ["id" => "SecondVid01"]] + $original;
        save_youtube_episode_catalog($file, "test", $first, $original);
        save_youtube_episode_catalog($file, "test", $later, $original);
        echo json_encode(read_youtube_catalog($file)["episodes"]);
    ', '', $rss_file);
    $concurrent = json_decode($catalog, true);
    review_check(($concurrent[92]['id'] ?? '') === 'SecondVid01' && ($concurrent[93]['id'] ?? '') === 'AnotherVid1', 'Det ældre runtime-write overskrev opdateret metadata eller tabte et uafhængigt match');
    review_check(!isset($concurrent[94]), 'To samtidige writes gemte samme video til to episoder');
} finally {
    $catalog_lock = $cache_prefix . 'catalog_' . md5($runtime_file) . '.lock';
    foreach (array_merge(glob($temp . '/*'), [$atom_cache, $page_cache, $atom_cache . '.lock', $page_cache . '.lock', $cache_prefix . 'video_history_' . $atom_key . '.json', $catalog_lock]) as $file) {
        if (is_file($file)) unlink($file);
    }
    rmdir($temp);
}

echo json_encode(['checks' => $checks, 'failures' => $failures], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
exit($failures ? 1 : 0);
