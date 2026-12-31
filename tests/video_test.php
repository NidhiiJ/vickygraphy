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
