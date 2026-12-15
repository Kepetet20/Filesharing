# File Sharing Divisi Operational Control

A private Laravel workspace for sharing documents with members of a division. Members can sign in, browse and search shared files, upload documents, and download files. Only the member who uploaded a file can delete it. Public registration is disabled; accounts are created by an administrator.

## Requirements

- PHP 8.2+
- Composer
## Local setup

```bash
composer install
php artisan migrate
php artisan make:division-user "Nama Anggota" anggota@perusahaan.co.id
php artisan serve
```

Open the URL printed by `php artisan serve` and sign in with the account created above. The account-creation command asks for a password without displaying it. Add `--admin` when creating the first administrator:

```bash
php artisan make:division-user "Admin Divisi" admin@perusahaan.co.id --admin
```

If an account already exists, grant it administrator access with:

```bash
php artisan division:promote-admin anggota@perusahaan.co.id
```

Administrators can then open **Kelola anggota** in the sidebar to create member accounts. New accounts are always regular members; the admin sets a temporary password of at least 12 characters and gives it to the member privately.

Administrators can also edit member details, change access levels, reset passwords, delete accounts, and delete any shared file. Deleting an account permanently deletes the files uploaded by that account as well. The last administrator cannot be demoted or deleted. PDF, XLSX, PNG/JPEG, TXT, and CSV files can be previewed in the browser. XLSX preview includes worksheet tabs and a spreadsheet-style grid, with up to 10 sheets, 500 rows, and 40 columns per sheet; other supported formats can be downloaded.

Administrators can open **Penyimpanan** to review workspace file usage, server disk capacity and free space, usage by member, and the 10 largest files. This is a usage overview and does not configure per-member upload quotas.

Members can organize files in nested shared folders. File owners and administrators can create download links that are accessible without an account; links expire after 1, 7, or 30 days and can be revoked at any time.

By default, the app uses SQLite and stores uploads on Laravel's private local disk. Files are served only through authenticated download routes. There is no overall file-count limit; each file is limited to 20 MB and must use an accepted document, image, text, CSV, or ZIP format. Files can be selected individually or dragged in; selections are sent in batches of up to 20 files and 100 MB per request, with subfolder structure preserved. Uploads continue in the background so members can move to another page while files are being saved. ZIP files are stored as archives and are not extracted automatically.

For production, configure a production database and HTTPS, set a unique `APP_KEY`, and provision an account separately for each division member.

## Wasmer Edge deployment

The repository includes `app.yaml`, `wasmer.toml`, and `config/php.ini` for Wasmer Edge. The app uses a persistent `/data` volume for SQLite and uploaded files.

Before deploying, set `APP_KEY` in the Wasmer app environment. Keep it unchanged across deployments. The app also requires the production URL `https://filesharing.wasmer.app` and the database/storage paths already configured in `app.yaml`.

Deploy from the repository root:

```bash
wasmer deploy
```

After the first deploy, run migrations against the persistent database:

```bash
wasmer run . -e migrate
```

## Tests

```bash
php artisan test
```
