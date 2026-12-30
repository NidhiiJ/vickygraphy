<?php

const VG_MAX_UPLOAD = 40 * 1024 * 1024;
const VG_MAX_PIXELS = 80_000_000;
const VG_MAX_EDGE = 2000;

/** A problem to show to the person using the panel. */
class VgUserError extends RuntimeException
{
}

/**
 * Check an uploaded picture, resize it for the web and store it.
 * Returns its path relative to the site root.
 */
function vg_store_upload(?array $file, string $folder): string
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > VG_MAX_UPLOAD) {
        throw new VgUserError('This picture is too large. The limit is 40 MB.');
    }
    if ($error === UPLOAD_ERR_NO_FILE) {
        throw new VgUserError('Choose a picture first.');
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new VgUserError('The upload was interrupted. Try again.');
    }

    $path = 'uploads/' . $folder . '/' . bin2hex(random_bytes(12)) . '.jpg';
    vg_resize($file['tmp_name'], BASE_PATH . '/' . $path, VG_MAX_EDGE, 86);
    return $path;
}

/** Write a JPEG copy of $source, upright and at most $edge pixels on its long side. */
function vg_resize(string $source, string $target, int $edge, int $quality): void
{
    $info = @getimagesize($source);
    $loaders = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($loaders[$info[2]])) {
        throw new VgUserError('Use a JPG, PNG or WebP picture.');
    }
    [$w, $h, $type] = $info;
    if ($w * $h > VG_MAX_PIXELS) {
        throw new VgUserError('This picture has too many pixels. Export it at 80 megapixels or less.');
    }
    @ini_set('memory_limit', '1024M');
    @set_time_limit(120);

    $image = @$loaders[$type]($source);
    if (!$image) {
        throw new VgUserError('This picture is damaged and could not be read.');
    }

    $scale = min(1, $edge / max($w, $h));
    $nw = max(1, (int) round($w * $scale));
    $nh = max(1, (int) round($h * $scale));
    $canvas = imagecreatetruecolor($nw, $nh);
    imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255)); // behind transparent PNGs
    imagecopyresampled($canvas, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
    unset($image);

    if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $orientation = (int) ((@exif_read_data($source) ?: [])['Orientation'] ?? 1);
        if (in_array($orientation, [2, 5, 7], true)) {
            imageflip($canvas, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($canvas, IMG_FLIP_VERTICAL);
        }
        $turn = [3 => 180, 5 => 90, 6 => -90, 7 => -90, 8 => 90][$orientation] ?? 0;
        if ($turn) {
            $canvas = imagerotate($canvas, $turn, 0);
        }
    }

    imageinterlace($canvas, true);
    ob_start();
    imagejpeg($canvas, null, $quality);
    $jpeg = ob_get_clean();
    if ($type === IMAGETYPE_JPEG) {
        // GD drops the colour profile, which would dull Adobe RGB and iPhone photos.
        $jpeg = substr($jpeg, 0, 2) . vg_icc_segments($source) . substr($jpeg, 2);
    }

    if (!is_dir(dirname($target)) && !@mkdir(dirname($target), 0755, true) && !is_dir(dirname($target))) {
        throw new RuntimeException('Cannot create ' . dirname($target));
    }
    // Write then rename, so a half-written file is never served.
    $temp = $target . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($temp, $jpeg) !== strlen($jpeg) || !rename($temp, $target)) {
        @unlink($temp);
        throw new RuntimeException('Cannot write ' . $target);
    }
}

/** The raw colour profile segments of a JPEG file ('' if it has none). */
function vg_icc_segments(string $file): string
{
    $data = file_get_contents($file);
    $found = '';
    $at = 2;
    while ($at + 4 <= strlen($data) && $data[$at] === "\xFF") {
        $marker = ord($data[$at + 1]);
        if ($marker === 0xDA || $marker === 0xD9) { // picture data starts, no more headers
            break;
        }
        $length = unpack('n', $data, $at + 2)[1];
        if ($marker === 0xE2 && substr($data, $at + 4, 12) === "ICC_PROFILE\0") {
            $found .= substr($data, $at, $length + 2);
        }
        $at += $length + 2;
    }
    return $found;
}

/** Delete an uploaded picture. Pictures that shipped with the site stay in the code. */
function vg_delete_upload(?string $path): void
{
    if (!$path || !str_starts_with($path, 'uploads/') || str_contains($path, '..')) {
        return;
    }
    @unlink(BASE_PATH . '/' . $path);
    @unlink(vg_thumb_file($path));
}

function vg_thumb_file(string $path): string
{
    return BASE_PATH . '/uploads/thumbs/' . sha1($path) . '.jpg';
}
