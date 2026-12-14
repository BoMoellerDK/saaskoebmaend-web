<?php

// null betyder, at YouTube ikke leverede metadata for den forventede video.
function youtube_chapters_from_watch_page($html, $video_id) {
    if (!preg_match('~\bytInitialPlayerResponse\s*=\s*(\{.*?\})\s*;\s*</script>~s', $html, $match)) {
        return null;
    }

    $details = json_decode($match[1], true)['videoDetails'] ?? [];
    $seconds_value = $details['lengthSeconds'] ?? null;
    $description = $details['shortDescription'] ?? '';
    if (($details['videoId'] ?? null) !== $video_id || !is_string($description)
        || !(is_int($seconds_value) || (is_string($seconds_value) && ctype_digit($seconds_value)))
        || (int)$seconds_value <= 0) {
        return null;
    }
    $duration = (int)$seconds_value;

    // Brug udgiverens tidskoder og YouTubes regler for kapitelstart.
    $chapters = [];
    $previous = -10;
    foreach (preg_split('/\R/u', $description) as $line) {
        if (!preg_match('/^\s*[\[(]?(\d{1,2}:[0-5]\d(?::[0-5]\d)?+)(?!:\d)[\])]?(?>\s*[-–—:·]\s*|\s+)(\S.*?)\s*$/u', $line, $match)) continue;
        $seconds = 0;
        foreach (explode(':', $match[1]) as $part) $seconds = $seconds * 60 + (int)$part;
        if ($seconds - $previous < 10 || $seconds >= $duration) return [];
        $chapters[$seconds] = $match[2];
        $previous = $seconds;
    }

    return count($chapters) >= 3 && isset($chapters[0]) && $duration - $previous >= 10
        ? $chapters
        : [];
}
