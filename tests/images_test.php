<?php
require_once __DIR__ . '/../includes/images.php';

function make_image(int $w, int $h, string $fn = 'imagejpeg'): string {
    $f = tempnam(sys_get_temp_dir(), 'vg');
    $fn(imagecreatetruecolor($w, $h), $f);
    return $f;
}
function temp_file(string $bytes): string {
    $f = tempnam(sys_get_temp_dir(), 'vg');
    file_put_contents($f, $bytes);
    return $f;
}
function mp4_bytes(): string { return "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom\x00\x00\x00\x08mdat"; }
function rejected(callable $fn): string {
    try { $fn(); } catch (UploadError $ex) { return $ex->getMessage(); }
    throw new Exception('accepted');
}
/** A wide JPEG, red on the left and blue on the right, tagged with an EXIF orientation. */
function exif_jpeg(int $orientation): string {
    $img = imagecreatetruecolor(400, 200);
    imagefilledrectangle($img, 0, 0, 199, 199, 0xff0000);
    imagefilledrectangle($img, 200, 0, 399, 199, 0x0000ff);
    ob_start(); imagejpeg($img, null, 95); $jpeg = ob_get_clean();
    $tiff = 'II' . pack('vV', 42, 8) . pack('v', 1) . pack('vvVvv', 0x0112, 3, 1, $orientation, 0) . pack('V', 0);
    $app1 = "Exif\0\0" . $tiff;
    return temp_file("\xFF\xD8\xFF\xE1" . pack('n', strlen($app1) + 2) . $app1 . substr($jpeg, 2));
}
function colour_at(string $path, int $x, int $y): string {
    $img = imagecreatefromstring(file_get_contents(ROOT . '/' . $path));
    $c = imagecolorsforindex($img, imagecolorat($img, $x, $y));
    $hi = fn(int $v) => $v > 200 ? '1' : ($v < 60 ? '0' : '?');
    return $hi($c['red']) . $hi($c['green']) . $hi($c['blue']);
}

test('photo is saved at each size with new names', function () {
    [$full, $thumb] = save_photo(make_image(3000, 1500), 'test', [2000, 900]);
    ok(str_starts_with($full, 'uploads/test/') && str_ends_with($full, '.webp'));
    ok(preg_match('#^uploads/test/[0-9a-f]{32}\.webp$#', $full), $full);
    ok($full !== $thumb);
    same([2000, 1000], array_slice(getimagesize(ROOT . '/' . $full), 0, 2));
    same([900, 450], array_slice(getimagesize(ROOT . '/' . $thumb), 0, 2));
    delete_upload($full); delete_upload($thumb);
    ok(!is_file(ROOT . '/' . $full));
});
test('small png is not upscaled and becomes webp', function () {
    [$p] = save_photo(make_image(300, 200, 'imagepng'), 'test', [2000]);
    same([300, 200], array_slice(getimagesize(ROOT . '/' . $p), 0, 2));
    same(IMAGETYPE_WEBP, getimagesize(ROOT . '/' . $p)[2]);
    delete_upload($p);
});
test('a webp upload is accepted', function () {
    [$p] = save_photo(make_image(120, 80, 'imagewebp'), 'test', [900]);
    same(IMAGETYPE_WEBP, getimagesize(ROOT . '/' . $p)[2]);
    delete_upload($p);
});
test('transparency becomes white', function () {
    $true = imagecreatetruecolor(100, 100);
    imagealphablending($true, false); imagesavealpha($true, true);
    imagefill($true, 0, 0, imagecolorallocatealpha($true, 0, 0, 0, 127));
    $palette = imagecreate(100, 100);
    imagecolortransparent($palette, imagecolorallocate($palette, 0, 0, 0));
    foreach (['truecolor' => $true, 'palette' => $palette] as $kind => $img) {
        $f = tempnam(sys_get_temp_dir(), 'vg');
        imagepng($img, $f);
        foreach (save_photo($f, 'test', [100, 50]) as $p) {
            same('111', colour_at($p, 20, 20), $kind);
            delete_upload($p);
        }
    }
});
test('phone photos are turned upright', function () {
    // orientation => [width, height, colour near top left, colour near bottom right]
    foreach ([3 => [400, 200, '001', '100'], 6 => [200, 400, '100', '001'], 8 => [200, 400, '001', '100']] as $o => [$w, $h, $first, $last]) {
        [$p] = save_photo(exif_jpeg($o), 'test', [900]);
        same([$w, $h], array_slice(getimagesize(ROOT . '/' . $p), 0, 2), "orientation $o");
        same($first, colour_at($p, 20, 20), "orientation $o start");
        same($last, colour_at($p, $w - 20, $h - 20), "orientation $o end");
        delete_upload($p);
    }
});
test('a disguised file is rejected', function () {
    rejected(fn() => save_photo(temp_file('<?php echo 1;'), 'test', [900]));
    rejected(fn() => save_photo(make_image(10, 10, 'imagegif'), 'test', [900]));
    rejected(fn() => save_photo(temp_file("\xFF\xD8\xFF\xE0broken"), 'test', [900]));
    rejected(fn() => save_photo(sys_get_temp_dir() . '/vg-no-such-file', 'test', [900]));
});
test('huge photos are rejected before decoding', function () {
    $png = fn(int $w, int $h) => "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('NN', $w, $h) . "\x08\x02\0\0\0" . pack('N', 0);
    ok(str_contains(rejected(fn() => save_photo(temp_file($png(8000, 5001)), 'test', [900])), 'megapixels'));
    $big = make_image(10, 10);
    $h = fopen($big, 'r+'); ftruncate($h, 25 * 1024 * 1024 + 1); fclose($h);
    ok(str_contains(rejected(fn() => save_photo($big, 'test', [900])), '25 MB'));
    unlink($big);
});
test('folder names cannot escape uploads', function () {
    foreach (['', '..', 'a/b', '../assets', "test\n", 'Test'] as $folder) {
        try { save_photo(make_image(10, 10), $folder, [900]); ok(false, 'accepted ' . $folder); }
        catch (InvalidArgumentException) { ok(true); }
    }
});
test('clips must be mp4 and at most 15 MB', function () {
    $p = save_clip(temp_file(mp4_bytes()));
    ok(preg_match('#^uploads/clips/[0-9a-f]{32}\.mp4$#', $p), $p);
    same(mp4_bytes(), file_get_contents(ROOT . '/' . $p));
    delete_upload($p);
    ok(!is_file(ROOT . '/' . $p));
    rejected(fn() => save_clip(make_image(10, 10)));
    $big = temp_file(mp4_bytes());
    $h = fopen($big, 'r+'); ftruncate($h, 15 * 1024 * 1024 + 1); fclose($h);
    ok(str_contains(rejected(fn() => save_clip($big)), '15 MB'));
    unlink($big);
});
test('an m4v flavoured mp4 is accepted as a clip', function () {
    $f = temp_file("\x00\x00\x00\x18ftypM4V \x00\x00\x00\x00M4V mp42\x00\x00\x00\x08mdat");
    same('video/x-m4v', (new finfo(FILEINFO_MIME_TYPE))->file($f));
    $p = save_clip($f);
    ok(str_ends_with($p, '.mp4'), $p);
    delete_upload($p);
});
test('delete_upload ignores files outside uploads', function () {
    delete_upload('index.php'); delete_upload('uploads/../index.php'); delete_upload('uploads/.htaccess');
    delete_upload(null); delete_upload(''); delete_upload('uploads/test/missing.jpg');
    ok(is_file(ROOT . '/index.php'));
    ok(is_file(ROOT . '/uploads/.htaccess'));
});

/** Real-sized picture bytes, noisy enough that cutting them leaves a visible hole. */
function picture_bytes(string $fn, bool $progressive = false): string {
    $img = imagecreatetruecolor(300, 200);
    for ($x = 0; $x < 300; $x += 10) for ($y = 0; $y < 200; $y += 10) imagefilledrectangle($img, $x, $y, $x + 9, $y + 9, ($x * 977 + $y * 131) % 0xffffff);
    if ($progressive) imageinterlace($img, true);
    ob_start(); $fn($img); return ob_get_clean();
}
test('a half-copied photo is rejected', function () {
    $jpeg = picture_bytes('imagejpeg');
    // An EXIF thumbnail has its own end marker, which must not count as the end of the photo
    $app1 = "Exif\0\0" . picture_bytes('imagejpeg');
    $withThumbnail = "\xFF\xD8\xFF\xE1" . pack('n', strlen($app1) + 2) . $app1 . substr($jpeg, 2);
    $half = fn(string $b) => substr($b, 0, (int) (strlen($b) * 0.6));
    $cut = [
        'jpeg' => $half($jpeg),
        'progressive jpeg' => $half(picture_bytes('imagejpeg', true)),
        'jpeg with thumbnail' => substr($withThumbnail, 0, strlen($withThumbnail) - 200),
        'jpeg padded with zeros' => $half($jpeg) . str_repeat("\0", 5000),
        'png' => $half(picture_bytes('imagepng')),
        'webp' => $half(picture_bytes('imagewebp')),
    ];
    foreach ($cut as $kind => $bytes) {
        try { $saved = save_photo(temp_file($bytes), 'test', [900]); } catch (UploadError) { continue; }
        array_map('delete_upload', $saved);
        throw new Exception("accepted a cut-short $kind");
    }
});
test('whole photos with extra bytes after the picture are still accepted', function () {
    // Cameras and phones append previews and video clips after the end marker
    foreach ([picture_bytes('imagejpeg', true), picture_bytes('imagejpeg') . str_repeat('x', 5000), picture_bytes('imagepng') . 'x', picture_bytes('imagewebp') . 'x'] as $bytes) {
        array_map('delete_upload', save_photo(temp_file($bytes), 'test', [900]));
    }
});
