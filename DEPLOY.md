# Deploying the site and admin

## Server needs

- PHP 8.1 or newer with `gd`, `exif`, `fileinfo` and `pdo_mysql`. Photos are saved as WebP if `gd` can write it, otherwise as JPEG.
- A MySQL or MariaDB database
- Apache or LiteSpeed with `.htaccess` enabled, and the site at the domain root

## First deploy

Do these in order.

1. Create the database and its user in hPanel.
2. Copy `config.example.php` to `config.php`, fill in the database details, and set `setup_key` to a long random string. Upload `config.php` to the site root.
3. Deploy the files. Include the hidden ones: `.htaccess`, `admin/.htaccess`, `admin/.user.ini` and `uploads/.htaccess`.
4. **Open `/admin/setup` straight away** and create the login. The work sections of the site stay empty until this step has imported the existing content.
5. Turn on Force HTTPS in the hosting panel. `.htaccess` redirects to HTTPS too.

## Every later deploy

Never delete or overwrite `uploads/` or `config.php`. They exist only on the server. Be careful with "clean" or "mirror" deploy options.

## Check on Hostinger

- Add a photo in the admin, then open it on the website.
- Add a photo straight from the camera. Its address on the website should end in `.webp`.
- Add a film with a preview clip over 8 MB (under 15 MB). This confirms `admin/.user.ini` is being read. Wait 5 minutes after the first deploy before trying. Photos do not test this, because the browser shrinks them before sending.
- Deploy again, then confirm that photo still shows and you can still log in. That proves `uploads/` and `config.php` survived.
- Open `/config.php`. It must say 403 Forbidden.

## Tell the studio

- **Reviews start hidden.** The imported ones are placeholders: delete them and add real ones.
- Photos can be added straight from the camera as JPEG, PNG or WebP. RAW and HEIC files are not accepted. The admin keeps a smaller web copy only, so keep your originals.

## Backups

Back up both, together: the database (phpMyAdmin, Export) and the `uploads/` folder. Neither is in git.

## Forgotten password

1. In phpMyAdmin, delete the row in the `users` table.
2. Open `/admin/setup` again, enter the `setup_key` from `config.php`, and create a new login.

Existing content is kept and is not imported again.

Do this in one go: while there is no login, anyone with the setup key can create one.

## Cleanup, after checking the live site

The import is only needed once. Keep it until the live galleries, films, home page and reviews look right.

1. In `admin/setup.php`, delete these two lines:
   - `require_once __DIR__ . '/../includes/import.php';`
   - `if (!has_content()) run_import();`

   Also change the sentence on that page that says setup brings in the existing photos and films.
2. Delete these files:
   - `includes/import.php`
   - `includes/seed-data.php`
   - `website-data/work-data.php`
   - `website-data/review-data.php`
   - `tests/import_test.php`
3. In `tests/auth_test.php`, remove the checks for imported content from the setup test.
4. Search the code for `import.php`, `run_import`, `has_content`, `seed-data`, `work-data` and `review-data`. Nothing should still load any of them. Then run the tests.

Keep the rest of `website-data/` (the site menu uses it) and everything in `assets/`. The imported galleries still use those photos.

## Known issue

`assets/img/work/images_sorted/satara-sangam-mahuli/ssm10.jpg` is listed in the imported content but the file is missing, so that gallery has one broken photo. Delete it in the admin, or add the photo again.
