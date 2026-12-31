<?php
function video_embed_url(string $link): ?string {
    $p = parse_url(trim($link));
    if (!$p || !in_array($p['scheme'] ?? '', ['http', 'https'], true)) return null;
    $host = preg_replace('/^(www|m)\./', '', strtolower($p['host'] ?? ''));
    $path = $p['path'] ?? '';
    parse_str($p['query'] ?? '', $q);
    $id = fn($v) => is_string($v) && preg_match('/^[\w-]{6,}$/', $v) ? $v : null;

    if ($host === 'drive.google.com') {
        $v = preg_match('#^/file/d/([\w-]+)#', $path, $m) ? $m[1] : ($q['id'] ?? null);
        return $id($v) ? "https://drive.google.com/file/d/$v/preview" : null;
    }
    if ($host === 'youtu.be' || $host === 'youtube.com') {
        if ($host === 'youtu.be') $v = trim($path, '/');
        else $v = preg_match('#^/(?:embed|shorts|live)/([\w-]+)#', $path, $m) ? $m[1] : ($q['v'] ?? null);
        return $id($v) ? "https://www.youtube.com/embed/$v" : null;
    }
    if (($host === 'vimeo.com' || $host === 'player.vimeo.com') && preg_match('#(\d{6,})#', $path, $m)) {
        return "https://player.vimeo.com/video/{$m[1]}";
    }
    return null;
}
