# Rhema Baptist Church website

The public website and admin backend for Rhema Baptist Church, Osogbo. It's written in plain PHP and uses an SQLite database, which is a single file in the `data` folder. There's no database server to set up and nothing to install or build.

## What's in it

The public site has:
- a homepage with the hero, service times and a first-visit guide with a "Tell us you're coming" form
- beliefs, pastors, the latest sermon with recent ones, and ministries with join forms
- upcoming events with RSVP, online giving through Paystack plus bank details, and a prayer request form
- a sermons archive with search and series filter, single sermon pages (YouTube or Facebook video, MP3 audio, PDF notes, WhatsApp share), an events calendar with "Add to calendar" downloads, and privacy and safeguarding pages

The admin at `/admin` has a dashboard, sermons, events with an RSVP list, ministries, pastors, an inbox, giving and site settings, plus admin users and My account:
- **Inbox:** prayer requests, first-time guests and ministry sign-ups. Each item has call and WhatsApp links and a status you can update.
- **Giving:** monthly totals by fund. Online gifts are recorded automatically, and you can add cash and transfer gifts by hand.
- **Site settings:** church details, homepage text, the announcement bar, service times, beliefs, giving and Paystack, and the policy text.
- **CSV downloads:** every list downloads as a CSV file that opens in Excel.

## Run it on your computer (Windows)

1. Install XAMPP from apachefriends.org (choose PHP 8.1 or newer).
2. Copy this `website` folder to `C:\xampp\htdocs\rhema`.
3. Open the XAMPP Control Panel and start **Apache**.
4. Visit http://localhost/rhema. The database is created on the first visit.
5. Visit http://localhost/rhema/admin and create the main admin account.

If PHP is already installed you can skip XAMPP instead: open a terminal in this folder and run `php -S localhost:8000`, then visit http://localhost:8000.

## Put it online (cPanel hosting: Whogohost, Truehost, Qservers, Hostinger, etc.)

1. Buy a domain and a basic Linux hosting plan with cPanel.
2. In cPanel, open **Select PHP Version** (or MultiPHP Manager) and choose PHP 8.1 or newer. Make sure the `pdo_sqlite`, `fileinfo`, `curl` and `mbstring` extensions are ticked.
3. Zip the contents of this folder, upload the zip to `public_html` with **File Manager**, and extract it there.
4. In **MultiPHP INI Editor**, set `upload_max_filesize` to `64M` and `post_max_size` to `70M` so sermon MP3s can upload.
5. Turn on free SSL (**SSL/TLS Status › Run AutoSSL**) so the site opens on `https://`.
6. Visit `https://yourdomain/admin`, create your account, then work through **Site settings**.

The `data` and `includes` folders are blocked from the web by the `.htaccess` files, and nothing in `uploads` can run as code. If your host uses Nginx rather than Apache, ask them to deny access to `/data/` and `/includes/`.

## Switch on online giving (Paystack)

1. Sign up at paystack.com as a registered organisation and complete the business verification.
2. In Paystack, go to **Settings › API Keys & Webhooks**.
3. Copy the public and secret keys into **Admin › Site settings › Giving**.
4. In Paystack, set the **Webhook URL** to `https://yourdomain/give.php?action=webhook`.
5. Try a gift with the test keys first (`pk_test_…`, `sk_test_…`), then swap in the live keys.

Until both keys are saved, the Give button shows your bank transfer details instead.

## Backups

Everything the admin changes lives in two places: `data/rhema.sqlite` (all text, forms and giving records) and the `uploads` folder (audio, PDFs and photos). Download both once a month, or turn on your host's automatic backups.

## Forgot the admin password

Another owner can reset it under **Admin users**. If you're the only owner, ask your developer to run this once from the site folder, replacing the email and password:

```
php -r "require 'includes/bootstrap.php'; q('UPDATE admins SET password_hash = ? WHERE email = ?', [password_hash('NewPassword123', PASSWORD_DEFAULT), 'you@example.com']);"
```

## Files

```
index.php          homepage
sermons.php        sermon archive        sermon.php   one sermon
events.php         events calendar       ics.php      "Add to calendar" download
page.php           privacy and safeguarding pages
submit.php         receives the public forms
give.php           Paystack checkout, verification and webhook
admin/             the admin backend
includes/          shared code, database tables and starter content (schema.php)
assets/            CSS, JavaScript, logo
data/              the SQLite database (created on first visit)
uploads/           files uploaded in the admin
```

Starter content (service times, beliefs, ministries, December events and four sample sermons) is added the first time the site runs. Edit or delete it from the admin.
