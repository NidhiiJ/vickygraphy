<?php
require_once __DIR__ . '/../includes/video.php';

test('drive, youtube and vimeo links become embed urls', function () {
    $drive = 'https://drive.google.com/file/d/1opcDWCSLE1_q8lMXqPLE4EBKDE_1gbt3/preview';
    same($drive, video_embed_url($drive));
    same($drive, video_embed_url(' https://drive.google.com/file/d/1opcDWCSLE1_q8lMXqPLE4EBKDE_1gbt3/view?usp=sharing '));
    same($drive, video_embed_url('https://drive.google.com/open?id=1opcDWCSLE1_q8lMXqPLE4EBKDE_1gbt3'));
    $yt = 'https://www.youtube.com/embed/dQw4w9WgXcQ';
    foreach (['https://youtu.be/dQw4w9WgXcQ?si=a', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=2', 'https://youtube.com/shorts/dQw4w9WgXcQ', $yt] as $in) same($yt, video_embed_url($in), $in);
    same('https://player.vimeo.com/video/76979871', video_embed_url('https://vimeo.com/76979871'));
});
test('other links are rejected', function () {
    foreach (['', 'hello', 'http://evil.com/file/d/abc', 'https://drive.google.com.evil.com/file/d/1opcDWCSLE1_q8lMXqPLE4EBKDE_1gbt3/view', 'javascript:alert(1)'] as $in) same(null, video_embed_url($in), $in);
});
test('vimeo links keep the video id and privacy hash', function () {
    $plain = 'https://player.vimeo.com/video/76979871';
    $private = "$plain?h=8272103f6e";
    foreach (['https://vimeo.com/76979871/8272103f6e', 'https://vimeo.com/76979871/8272103f6e/?share=copy', 'https://vimeo.com/76979871?h=8272103f6e', $private] as $in) same($private, video_embed_url($in), $in);
    same("$plain?h=1234567890", video_embed_url('https://vimeo.com/76979871/1234567890'), 'a hash of digits only');
    same('https://player.vimeo.com/video/123456789', video_embed_url('https://vimeo.com/showcase/7891011/video/123456789'));
    same('https://player.vimeo.com/video/123456789', video_embed_url('https://vimeo.com/album/7891011/video/123456789'));
    same($plain, video_embed_url('https://vimeo.com/channels/staffpicks/76979871'));
    same($plain, video_embed_url('https://vimeo.com/76979871?h=%22onload'), 'a bad hash is dropped');
    foreach (['https://vimeo.com/showcase/7891011', 'https://vimeo.com/album/7891011/'] as $in) same(null, video_embed_url($in), $in);
});
test('links without a scheme, in mixed case or from another drive account work', function () {
    $yt = 'https://www.youtube.com/embed/dQw4w9WgXcQ';
    foreach (['youtu.be/dQw4w9WgXcQ', 'www.youtube.com/watch?v=dQw4w9WgXcQ', 'HTTPS://youtu.be/dQw4w9WgXcQ', 'Http://YouTube.com/watch?v=dQw4w9WgXcQ'] as $in) same($yt, video_embed_url($in), $in);
    $drive = 'https://drive.google.com/file/d/1opcDWCSLE1_q8lMXqPLE4EBKDE_1gbt3/preview';
    same($drive, video_embed_url('https://drive.google.com/u/0/file/d/1opcDWCSLE1_q8lMXqPLE4EBKDE_1gbt3/view'));
    same($drive, video_embed_url('drive.google.com/file/d/1opcDWCSLE1_q8lMXqPLE4EBKDE_1gbt3/view'));
    foreach (['JavaScript:alert(1)', 'javascript://youtu.be/dQw4w9WgXcQ', 'ftp://youtu.be/dQw4w9WgXcQ', 'youtu.be.evil.com/dQw4w9WgXcQ', 'evil.com/youtu.be/dQw4w9WgXcQ',
        'drive.google.com.evil.com/file/d/1opcDWCSLE1_q8lMXqPLE4EBKDE_1gbt3/view', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ%0A'] as $in) same(null, video_embed_url($in), $in);
});
