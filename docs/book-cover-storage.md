# Book cover storage and upload configuration

Book covers are stored on Laravel's `public` filesystem disk under
`storage/app/public/book-covers`. The `books.cover_image` column contains the
relative file path, and `cover_image_mime` contains its MIME type. New uploads
are limited to 5 MB and JPG, PNG, or WEBP. The legacy `cover_image_data` BLOB
column remains available for compatibility and rollback; the migration command
does not clear or delete its data.

The public disk generates same-origin URLs with the `/storage` prefix. This
avoids baking `APP_URL`'s hostname or port into book image URLs when the app is
accessed through a different local or deployed host.

## Migrate existing covers

Back up the database and `storage/app/public` before migration. The command is
idempotent and keeps each database image intact:

```powershell
php artisan app:migrate-book-covers-to-storage --dry-run
php artisan app:migrate-book-covers-to-storage
```

The public storage link must point to `storage/app/public` (normally created by
`php artisan storage:link`). Verify a migrated cover from the admin catalog,
borrower catalog, dashboard, and borrowing history.

## MySQL packet limit

The development database reported `max_allowed_packet = 1,048,576` bytes (1 MiB),
which is smaller than the application's prior 5 MB upload limit and explains
the packet error when image bytes were written into MySQL. File-backed uploads
no longer send image bytes to the database. Increasing this setting is only
needed for legacy operations or a deliberate rollback to BLOB storage.

To raise the limit in XAMPP:

1. Stop MySQL in the XAMPP Control Panel.
2. Open `C:\xampp\mysql\bin\my.ini` (adjust the path if XAMPP is installed
   elsewhere).
3. Under `[mysqld]`, set `max_allowed_packet=16M`. Update an existing entry
   rather than adding a duplicate.
4. Save the file and restart MySQL in the Control Panel.
5. Verify the running server value with `SHOW VARIABLES LIKE 'max_allowed_packet';`.

MySQL must be restarted for the persistent option-file setting to take effect.

## PHP upload limits

The inspected PHP CLI configuration currently reports `upload_max_filesize=2M`
and `post_max_size=8M`. Check the PHP configuration used by the web server too;
XAMPP's Apache PHP may use a different file. For the 5 MB application limit,
set at least the following in XAMPP's `php.ini` (normally
`C:\xampp\php\php.ini`):

```ini
upload_max_filesize=6M
post_max_size=8M
memory_limit=128M
```

Restart Apache after changing `php.ini`. If running the app with PHP's built-in
server, restart that PHP process after changing the CLI configuration.

## Rollback

Migrated rows keep their original BLOBs, so the prior application version can
still serve covers migrated from MySQL. To prepare path-only covers (including
new uploads) for an application rollback, first back up the database and files,
set MySQL `max_allowed_packet` to at least 16M as above, and then run:

```powershell
php artisan app:restore-book-cover-blobs --dry-run
php artisan app:restore-book-cover-blobs
```

The restore command writes BLOB data without deleting the files. Confirm it
finishes successfully before rolling back application code. Files and database
records are intentionally retained in both directions so an interrupted
migration or rollback does not discard cover data.
