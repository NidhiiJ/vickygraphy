<?php
require_once __DIR__ . '/db.php';

/** A rejected upload. The message is shown to the studio owner as it is. */
final class UploadError extends RuntimeException {}

/** Saves a WebP copy (JPEG if this PHP cannot write WebP) per long edge in uploads/<folder>/ and returns their paths in the same order. */
function save_photo(string $tmpFile, string $folder, array $longEdges): array {
    if (!preg_match('/^[a-z0-9-]+$/D', $folder)) throw new InvalidArgumentException('Bad upload folder');

    $type = upload_type($tmpFile, 25, 'This photo is larger than 25 MB. Export a smaller copy and try again.');
    $load = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'][$type] ?? null;
    if (!$load) throw new UploadError('Only JPEG, PNG and WebP photos can be added.');

    // Checked before decoding, because a very large image can run the server out of memory
    $size = @getimagesize($tmpFile);
    $damaged = 'This photo seems to be damaged. Export it again and retry.';
    if (!$size) throw new UploadError($damaged);
    if ($size[0] * $size[1] > 40_000_000) throw new UploadError('This photo is over 40 megapixels. Export a smaller copy and try again.');
    $limit = ini_get('memory_limit');
    $bytes = (int) $limit * (['K' => 1 << 10, 'M' => 1 << 20, 'G' => 1 << 30][strtoupper(substr($limit, -1))] ?? 1);
    if ($bytes >= 0 && $bytes < 512 << 20) @ini_set('memory_limit', '512M'); // -1 means no limit

    if (photo_cut_short((string) file_get_contents($tmpFile), $type)) throw new UploadError($damaged);

    $source = @$load($tmpFile);
    if (!$source) throw new UploadError($damaged);

    $orientation = $type === 'image/jpeg' && function_exists('exif_read_data') ? (@exif_read_data($tmpFile)['Orientation'] ?? 1) : 1;
    $turn = [3 => 180, 6 => 270, 8 => 90][$orientation] ?? 0; // imagerotate turns anticlockwise

    $webp = function_exists('imagewebp');
    $saved = [];
    try {
        foreach ($longEdges as $edge) {
            $scale = min(1, $edge / max($size[0], $size[1]));
            $w = max(1, (int) round($size[0] * $scale));
            $h = max(1, (int) round($size[1] * $scale));
            $out = imagecreatetruecolor($w, $h);
            imagefill($out, 0, 0, 0xffffff); // transparent areas end up white
            imagecopyresampled($out, $source, 0, 0, 0, 0, $w, $h, $size[0], $size[1]);
            if ($turn) $out = imagerotate($out, $turn, 0);
            $path = new_upload_path($folder, $webp ? 'webp' : 'jpg');
            if (!@($webp ? 'imagewebp' : 'imagejpeg')($out, ROOT . '/' . $path, 82)) throw new UploadError('The photo could not be saved. Please try again.');
            $saved[] = $path;
        }
    } catch (Throwable $ex) {
        array_map('delete_upload', $saved);
        throw $ex;
    }
    return $saved;
}

/** True when a file stops before its picture does, as a half-finished copy would. PHP still opens those, mostly grey. */
function photo_cut_short(string $bytes, string $type): bool {
    $length = strlen($bytes);
    if ($type === 'image/webp') return $length < 8 || unpack('V', $bytes, 4)[1] + 8 > $length;
    if ($type === 'image/png') { // blocks of length, name, data and checksum, ending with IEND
        for ($at = 8; $at + 12 <= $length; $at += 12 + unpack('N', $bytes, $at)[1]) {
            if (substr($bytes, $at + 4, 4) === 'IEND') return false;
        }
        return true;
    }
    // JPEG: step from marker to marker up to the end marker. Blocks are skipped whole, so the end
    // of a thumbnail inside one does not count, and anything after the end is ignored.
    for ($at = 2; ($at = strpos($bytes, "\xFF", $at)) !== false && $at + 1 < $length;) {
        $marker = ord($bytes[$at + 1]);
        if ($marker === 0xD9) return false;
        if ($marker === 0xFF) $at++;
        elseif ($marker <= 0x01 || ($marker >= 0xD0 && $marker <= 0xD8)) $at += 2; // no length follows
        elseif ($at + 4 > $length) break;
        else $at += 2 + unpack('n', $bytes, $at + 2)[1];
    }
    return true;
}

/** Saves a short preview clip as it is and returns its path. */
function save_clip(string $tmpFile): string {
    $type = upload_type($tmpFile, 15, 'This clip is larger than 15 MB. Export a shorter or smaller copy and try again.');
    if ($type !== 'video/mp4' && $type !== 'video/x-m4v') throw new UploadError('The preview clip must be an MP4 video.');
    $path = new_upload_path('clips', 'mp4');
    if (!@copy($tmpFile, ROOT . '/' . $path)) throw new UploadError('The clip could not be saved. Please try again.');
    return $path;
}

/** Deletes a file only if it is inside uploads/. Anything else is left alone. */
function delete_upload(?string $path): void {
    if ($path === null || $path === '') return;
    $uploads = realpath(ROOT . '/uploads');
    $file = realpath(ROOT . '/' . $path);
    if (!$uploads || !$file || !is_file($file) || !str_starts_with($file, $uploads . DIRECTORY_SEPARATOR)) return;
    if (str_starts_with(basename($file), '.')) return; // keeps uploads/.htaccess
    @unlink($file);
}

/** The file type read from the contents, after checking the file is there and not too large. */
function upload_type(string $file, int $maxMegabytes, string $tooLarge): string {
    if (!is_file($file)) throw new UploadError('The file did not arrive. Please try again.');
    if (filesize($file) > $maxMegabytes << 20) throw new UploadError($tooLarge);
    return (string) (new finfo(FILEINFO_MIME_TYPE))->file($file);
}

function new_upload_path(string $folder, string $extension): string {
    $dir = ROOT . "/uploads/$folder";
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) throw new UploadError('The server could not save the file. Please try again.');
    return "uploads/$folder/" . bin2hex(random_bytes(16)) . ".$extension";
}
