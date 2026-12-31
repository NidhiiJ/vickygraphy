<?php
// The JSON endpoint behind the admin's buttons and uploads. The contract is described in _layout.php.
require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/store.php';

// PHP can print a warning before this runs (an oversized request), which would spoil the reply
ini_set('display_errors', '0');
if (ob_get_level()) ob_clean();

function reply(int $status, ?string $error = null): never {
    http_response_code($status);
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode($error === null ? ['ok' => true] : ['ok' => false, 'error' => $error]);
    exit;
}

function posted_id(string $name): int {
    $value = posted($name);
    if (!ctype_digit($value)) reply(400, 'Something was missing. Reload the page and try again.');
    return (int) $value;
}

const TOO_LARGE = 'This file is too large for the website to accept. Export a smaller copy and add it again.';

/** The temporary path of the one file sent as `file`, or a refusal in plain words. */
function uploaded_file(): string {
    $file = $_FILES['file'] ?? null;
    $code = is_int($file['error'] ?? null) ? $file['error'] : UPLOAD_ERR_NO_FILE;
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) reply(413, TOO_LARGE);
    if ($code === UPLOAD_ERR_PARTIAL || $code === UPLOAD_ERR_NO_FILE) reply(400, 'The file did not arrive. Please try again.');
    if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        error_log("Upload failed with PHP error $code");
        reply(500, 'The server could not save the file. Please try again.');
    }
    return $file['tmp_name'];
}

require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(405, 'That is not possible.');
// PHP throws the whole request away when it is over post_max_size
if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) reply(413, TOO_LARGE);
if (!check_csrf(is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : null)) {
    reply(403, 'This page had been open for a while. Reload it and try again.');
}
session_write_close(); // resizing is slow and other tabs should not wait for it

try {
    switch (posted('action')) {
        case 'upload_photo':
            $id = posted_id('gallery_id');
            if (!find_row('galleries', $id)) reply(404, 'This album has been deleted.');
            photo_upload($id, uploaded_file());
            break;
        case 'delete_photo':
            photo_delete(posted_id('id'));
            break;
        case 'set_cover':
            gallery_set_cover(posted_id('gallery_id'), posted_id('id'));
            break;
        case 'reorder':
            // One comma-joined field: max_input_vars would cut a list of over 1000 short
            $ids = posted('ids');
            if ($ids === '') reply(400, 'Something was missing. Reload the page and try again.');
            reorder(posted('list'), explode(',', $ids));
            break;
        case 'delete_gallery':
            gallery_delete(posted_id('id'));
            break;
        case 'add_slide':
        case 'remove_slide':
            $id = posted_id('id');
            if (!find_row('galleries', $id)) reply(404, 'This album has been deleted.');
            gallery_set_slider($id, posted('action') === 'add_slide');
            break;
        case 'delete_film':
            film_delete(posted_id('id'));
            break;
        case 'upload_home':
            home_photo_upload(uploaded_file());
            break;
        case 'delete_home':
            home_photo_delete(posted_id('id'));
            break;
        case 'delete_review':
            review_delete(posted_id('id'));
            break;
        default:
            reply(400, 'That is not possible. Reload the page and try again.');
    }
} catch (UploadError $ex) {
    reply(422, $ex->getMessage());
} catch (InvalidArgumentException $ex) {
    error_log('Admin action refused: ' . $ex->getMessage());
    reply(422, 'The page is out of date. Reload it and try again.');
}
// Anything else is logged and reported generically by admin_failure()
reply(200);
