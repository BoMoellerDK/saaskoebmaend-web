<?php

function episode_transcript($guid) {
    if ($guid === '') return [];

    // Kladdemappen kan kun bruges i den lokale PHP-preview.
    $preview_dir = PHP_SAPI === 'cli-server' ? getenv('SAASKOBMAEND_TRANSCRIPT_PREVIEW_DIR') : false;
    $filename = rawurlencode($guid) . '.vtt';
    $reviewed_path = __DIR__ . '/transcripts/' . $filename;
    $preview_path = $preview_dir ? rtrim($preview_dir, '/') . '/' . $filename : null;
    $is_draft = $preview_path && is_readable($preview_path);
    $vtt = (string)@file_get_contents($is_draft ? $preview_path : $reviewed_path);
    if (!preg_match('/^(?:\xEF\xBB\xBF)?WEBVTT(?:[ \t]|\R|$)/', $vtt)) return [];

    $paragraphs = [];
    foreach (preg_split('/\R\h*\R/', $vtt) as $block) {
        if (!preg_match('/^(?:(\d{2,}):)?(\d{2}):(\d{2})\.\d{3}\h+-->[^\r\n]*\R(.+)$/ms', $block, $cue)) continue;
        $seconds = (int)$cue[1] * 3600 + (int)$cue[2] * 60 + (int)$cue[3];
        $line = preg_replace('/<v\h+([^>]+)>/i', '$1: ', $cue[4], -1, $named_speaker);
        $line = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($line), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if ($line === '') continue;

        $previous = count($paragraphs) - 1;
        if ($previous >= 0 && !$named_speaker && $seconds - $paragraphs[$previous]['seconds'] < 22) {
            $paragraphs[$previous]['text'] .= ' ' . $line;
        } else {
            $paragraphs[] = ['seconds' => $seconds, 'text' => $line];
        }
    }

    return $paragraphs ? ['draft' => $is_draft, 'paragraphs' => $paragraphs] : [];
}
