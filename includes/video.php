<?php
function video_embed_url(string $link): ?string {
    $link = trim($link);
    if (!preg_match('#^[a-z][a-z0-9+.-]*:#i', $link)) $link = "https://$link"; // pasted without http
    $p = parse_url($link);
    if (!$p || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true)) return null;
    $host = preg_replace('/^(www|m)\./', '', strtolower($p['host'] ?? ''));
    $path = $p['path'] ?? '';
    parse_str($p['query'] ?? '', $q);
    $id = fn($v) => is_string($v) && preg_match('/^[\w-]{6,}$/D', $v) ? $v : null;

    if ($host === 'drive.google.com') {
        $v = preg_match('#^(?:/u/\d+)?/file/d/([\w-]+)#', $path, $m) ? $m[1] : ($q['id'] ?? null);
        return $id($v) ? "https://drive.google.com/file/d/$v/preview" : null;
    }
    if ($host === 'youtu.be' || $host === 'youtube.com') {
        if ($host === 'youtu.be') $v = trim($path, '/');
        else $v = preg_match('#^/(?:embed|shorts|live)/([\w-]+)#', $path, $m) ? $m[1] : ($q['v'] ?? null);
        return $id($v) ? "https://www.youtube.com/embed/$v" : null;
    }
    if ($host === 'vimeo.com' || $host === 'player.vimeo.com') {
        if (preg_match('#^/(?:showcase|album)/[^/]+/?$#', $path)) return null; // a collection, not one video
        // The id ends the path, sometimes followed by the privacy hash of an unlisted video
        if (!preg_match('#/(\d{6,})(?:/([\da-f]{6,}))?/?$#D', $path, $m)) return null;
        $hash = $m[2] ?? $q['h'] ?? null;
        $private = is_string($hash) && preg_match('/^[\da-f]+$/D', $hash) ? "?h=$hash" : '';
        return "https://player.vimeo.com/video/{$m[1]}$private";
    }
    return null;
}
