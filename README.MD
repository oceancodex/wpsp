# WPSP Framework - WordPress Starter Plugin
### A great framework that makes WordPress plugin development easier!

---
Before creating your first **WPSP** project, make sure you have the following applications installed on your local computer:

- PHP: **^8.3**
- PHP CLI: **^8.3**
- Composer
- Nodejs
- A WordPress website running on version **6.4 or higher**

> [!CAUTION]
> Please pay attention to whether the PHP version and PHP CLI running are suitable for the project WPSP will develop or not?!

After installing the above applications, go to the directory: `/wp-content/plugins` of the WordPress website to initialize a new WPSP project via the following Composer command:

```
composer create-project oceancodex/wpsp my-new-plugin
```

The plugin project with the folder name `my-new-plugin` will be initialized and the dependencies will be downloaded.

Then, run the commands below to install the complete project:

```
cd my-new-plugin
```

```
php bin/install
```

The installer will ask you for some project information, fill in that information like the following example:

- **Project name:** Project name `(eg: My New Plugin)`
- **Project short name:** Short project name `(eg: mnp)`
- **Root namespace:** Namespace of the project `(eg: MyNewPlugin)`
- **Prefix for environment key:** Prefix for variables in the .env file `(eg: MNP_)`
- **Text domain:** Text domain used for translation according to WordPress standards `(eg: my-new-plugin)`

> [!IMPORTANT]
> The above information must be declared correctly in writing style, uppercase and lowercase as in the example for the project to work best.\
> Declare the above information to limit plugin conflicts and create an independent operating environment for each project using WPSP running on the same website.

The installer will automatically set up the project, installing dependencies. If you created the `.env` file before running it, the values you changed and your own application key are kept.

If not, you can manually run the following commands to complete project setup:

```
composer update
```

```
npm install
```

```
npm run mix-production
```

That's it, you've completed setting up a new plugin project based on WPSP.

Go to the Plugins menu in `/wp-admin` to activate your: `My New Plugin` plugin.

### Use Laravel packages

Most Laravel packages work after `composer require`. Some of them need one more step:

- **Packages with their own URLs** (Livewire, Telescope, MCP...): WordPress does not know these URLs, so they must be listed in `package_routes` in `config/app.php`. The common ones are already there and do nothing until the package is installed. For any other package, run `php artisan route:list --only-vendor` and add its URLs:

  ```php
  'package_routes' => [
      'livewire*',                       // Everyone. The package checks the request itself.
      'telescope*' => $adminCapability,  // Only administrators (multisite: network administrators). Any WordPress capability works here.
      'graphiql*'  => false,             // Turned off.
  ],
  ```

  - Dashboards such as Telescope, Horizon, Pulse and Log Viewer also have their own check outside of the `local` environment. Allow your administrators in it, e.g. `Gate::define('viewTelescope', fn($user = null) => current_user_can(SharedDataCapability::name()));`. `App\Http\Middleware\SharedDataCapability` gives `manage_options`, or `manage_network_options` on multisite, where these packages store the data of the whole network.
  - Packages whose routes use the `auth` middleware (Laravel Filemanager...) need a user logged in to Laravel. Change the middleware in the config of the package if you want to rely on the WordPress capability only.
  - If you change the URL of a package in its config, change it in `package_routes` too. When several WPSP plugins on the same site use the same package, give each one its own URL.
  - Use a URL other than `admin` for a Filament panel and other than `login` for Fortify: WordPress uses them.
- **Private and presence channels** (Reverb, Pusher, Ably with Laravel Echo): add `'broadcasting/*'` to `package_routes` so that Echo can call `/broadcasting/auth`. Define the channels in `routes/original/channels.php`. `install:broadcasting` creates `routes/channels.php`, which is not loaded: move its content. The installer has already created your own Reverb ID, key and secret in `.env`; run `npm run mix-production` after you change them, because the key is also part of the built JavaScript. If several WPSP plugins on the same site use broadcasting, give yours its own address: add `Broadcast::routes(['prefix' => 'my-new-plugin'])` to `routes/original/web.php`, use `'my-new-plugin/broadcasting/*'` in `package_routes` and set `authEndpoint: '/my-new-plugin/broadcasting/auth'` in Laravel Echo.
- **Packages that create their own tables** (Laravel Wallet...): run `php artisan migrate` after `composer require`. Many packages register their migrations only on the command line, so Artisan also saves where they are in `bootstrap/cache/package-migrations.php`. With this file, the tables are created on your users' sites too. PHP-Scoper keeps it; if you package the plugin in another way, include it.
- **Packages that translate their messages in PHP** (Filament, Laravel Permission...): set `PACKAGE_TRANSLATIONS=true` (with your environment prefix, e.g. `MNP_PACKAGE_TRANSLATIONS=true`) in `.env`. Inside WordPress, `__()` belongs to WordPress and fails when a package passes an array to it. In your own code, keep using `Funcs::trans()`. The list is rebuilt whenever Composer changes the packages; you can also run `php artisan package:translations`.
- **Installers** (`fortify:install`, `telescope:install`...): the published files are moved from the `App\` namespace to your plugin's namespace automatically. Check the class names they use, e.g. the user model is `UsersModel`, not `User`. If a published config reads `env('DB_CONNECTION')` (Telescope), change it to your plugin's variable, e.g. `env('MNP_DB_CONNECTION')`.
- **`nwidart/laravel-modules`:** generated controllers extend `App\Http\Controllers\Controller`, which a WPSP plugin does not have. Create your own base `Controller` class and customize the module stubs to use it.

### Return values from your actions

As in Laravel, an action can return its result instead of printing it:

| You return | Rewrite and front pages, Ajax | REST API | Admin pages |
|---|---|---|---|
| A view or a string | Printed as HTML | A view is sent as HTML, a string as JSON | Printed inside `/wp-admin` |
| An array, a model, a collection | JSON | JSON | Ignored |
| A response, a redirect, a download, an API resource | Sent with its own status, headers and cookies | Same | Same, instead of the admin page |
| Nothing | What you printed is kept | Same | Same |

### Protect your forms (CSRF)

> [!IMPORTANT]
> Routes in `routes/RewriteFrontPages.php`, `FrontPages.php`, `Ajaxs.php`, `Apis.php` and `AdminPages.php` are **not** checked for CSRF unless you attach the check yourself. Only the routes in `routes/original/web.php` are checked by default, as in Laravel.

Without this check, another website can make the browser of a logged-in user send a request to your route. Attach `PreventRequestForgery` to every route that changes data:

```php
use MyNewPlugin\App\Http\Middleware\PreventRequestForgery;

Route::get('contact\/?$', [contact::class, 'index']);
Route::post('contact\/?$', [contact::class, 'store'])->middleware(PreventRequestForgery::class);

// Or for several routes. GET requests are never blocked.
Route::middleware(PreventRequestForgery::class)->group(function() {
	Route::get('profile\/?$', [profile::class, 'index']);
	Route::post('profile\/?$', [profile::class, 'update']);
});
```

Then send the token with the request. A request without a valid token receives the error page `419 Page Expired`:

- **Form:** put `@csrf` inside the `<form>`.
- **JavaScript:** send `csrf_token()` in the `_token` field, or in the header `<short name>-session-X-CSRF-TOKEN` (e.g. `mnp-session-X-CSRF-TOKEN`). The usual `X-CSRF-TOKEN` header is not read on these routes, because several WPSP plugins can run on the same site, each with its own session.

| Middleware or method | What it checks | Use it for |
|---|---|---|
| `PreventRequestForgery` | The token. A request that the browser marks as sent from your own site passes without it, as in Laravel | Forms on rewrite and front pages, Ajax |
| `PreventRequestForgeryWithoutOrigin` | The token, always | Same, when you want the token in every case |
| `VerifyWpNonce` | The WordPress nonce `wp_rest`, in the `X-WP-Nonce` header or the `_wpnonce` field | REST API |
| `$this->verifyAdminAction('save_settings')` | The nonce of `wp_nonce_field('save_settings')` and the capability of the user | The first line of an admin page action |

In the REST API, WordPress itself treats a request without the `wp_rest` nonce as sent by a guest. A user logged in to your plugin (`auth()`) does not have this protection: attach one of the middlewares above to those routes.

### Page cache plugins

A page that contains data of one visitor (a CSRF token, a user logged in to your plugin, a flash message...) is never saved by WP Super Cache, W3 Total Cache, WP Rocket or LiteSpeed Cache: the plugin sets `DONOTCACHEPAGE` and a `Cache-Control` header for it. All other pages can still be cached.

A visitor who is logged in to your plugin still receives the cached copy of those other pages. If your plugin prints something about the visitor on them (e.g. a "Log out" link in the menu), add the session cookie to the list of rejected cookies of the cache plugin. Its name is `<short name>-session`, e.g. `mnp-session`.

### Protect private files

The plugin folder contains files that must not be downloadable, such as `.env` and `storage/logs`.

- **Apache / LiteSpeed:** the included `.htaccess` already blocks everything except `public` and the built blocks.
- **Nginx:** `.htaccess` is ignored. Add this to your `server` block, **before** the `location ~ \.php$` block, and replace `my-new-plugin` with your plugin folder name:

```nginx
location ~ ^/wp-content/plugins/my-new-plugin/(?!public/|resources/views/blocks/build/) {
	deny all;
}

location ~ ^/wp-content/uploads/my-new-plugin/(?!app/public/) {
	deny all;
}
```

The second rule protects the storage folder, see below. Its name is the short name of your project (`mnp` in the example above): replace `my-new-plugin` in this rule with it.

### Run the queue

Emails, notifications and other queued work are only saved in the `jobs` table until a worker runs them. Without a worker, users never receive the emails for account verification and password reset. The included code uses these queues, and `queue:work` without `--queue` only runs `default`, so list them all:

```
php artisan queue:work --queue=verify_email,reset_password_link,event,emails,default
```

- Queues are run in the order of the list. Add the name of every queue that you use in `onQueue()`, `viaQueues()` or `$queue`.
- **On your own server:** keep the worker running with a process manager such as Supervisor, and run `php artisan queue:restart` after every update.
- **On shared hosting:** run it every minute with a cron job. It stops when there is nothing left to do:

  ```
  * * * * * cd /path/to/wp-content/plugins/my-new-plugin && php artisan queue:work --queue=verify_email,reset_password_link,event,emails,default --stop-when-empty --max-time=50 --memory=256
  ```

- **Memory:** WordPress and all active plugins are loaded together with the worker. It stops after one job when it uses more than `--memory` (128 MB by default), so use `--memory=256` or more on a site with many plugins, also on your own server. PHP's `memory_limit` must be higher than this value.

- **Without a worker:** set `QUEUE_CONNECTION=sync` (with your environment prefix, e.g. `MNP_QUEUE_CONNECTION=sync`) to do the work at once, inside the request. Pages that send emails become slower.

### Maintenance mode

`php artisan down` closes the front pages, REST API, Ajax actions and package URLs of your plugin with a `503` response. The rest of the WordPress site, the admin pages of your plugin and their Ajax calls (for users with `manage_options`) keep working. Run `php artisan up` to open them again.

- `--secret=your-secret`: open `https://domain.com/your-secret` to keep using the plugin during maintenance. Administrators need it too.
- `--retry`, `--refresh`, `--redirect`, `--render` and `--status` work as in Laravel. The REST API and Ajax always receive an error code, never a redirect or an HTML page.
- On multisite, it applies to every site of the network.
- A page cache plugin can keep showing cached pages: clear its cache after you run the command.

### Data on your users' sites

- **Files** are stored in `wp-content/uploads/<short name>` (uploads, logs, cache, sessions), because WordPress deletes the whole plugin folder on every update. To use another folder, change `storagePath()` in `WPSP.php`. On Apache and LiteSpeed the folder is protected by its own `.htaccess`; only `app/public` can be opened in a browser.
- **Tables** are created when the plugin is activated and updated when a new version is installed (migrations run once per version). If it fails, administrators see a notice and the plugin tries again a few minutes later. Set `DB_AUTO_MIGRATE=false` (with your environment prefix) to run the migrations yourself.
- **Application key:** each site creates its own key and keeps it in the database (on multisite, one key for the whole installation), so the key in your `.env` cannot be used to forge links or cookies on your users' sites. To set it by hand, define `MNP_APP_KEY` in `wp-config.php`. To replace it, run `php artisan key:generate --site`: users are logged out and data encrypted with the old key can no longer be read. `APP_KEY_PER_SITE=false` always uses the key in `.env`.
- **Several networks (multi-network):** the command line does not know which domain it runs for. If `DOMAIN_CURRENT_SITE` is not defined in `wp-config.php`, `php artisan` stops with `Error establishing a database connection`. Set the domain first: `HTTP_HOST=domain.com php artisan migrate`, or `$env:HTTP_HOST = 'domain.com'` in PowerShell.
- **Configuration:** `.env` belongs to the plugin folder, so an update replaces it with yours. Save the settings of a site in the database, not in `.env`.
- **Updates:** upload `public/plugin.json` (with your own version and download URL) to your server and set `UPDATER_PACKAGE_URL` (with your environment prefix) to its address. WordPress then offers new versions on the Plugins page. If it is empty, the plugin does not check for updates.
- **Uninstall:** files and data are deleted only if the user chose to delete the data when deactivating the plugin. On multisite, a choice made in the network admin applies to every site, and a site that activates the plugin again keeps its data unless it chooses otherwise. With several networks, each site follows its own network, and a network that still uses the plugin keeps its data. Data shared by the whole network, such as tables and uploaded files, is deleted only if the main site chose to delete it and no other site chose to keep it.

### Package your plugin with PHP-Scoper

Two plugins that ship different versions of the same package cannot run on the same site: PHP loads each class only once, so one of them breaks. [PHP-Scoper](https://github.com/humbug/php-scoper) solves this by giving every class in `vendor` a prefix of its own. The included `scoper.inc.php` is ready to use: the prefix list is built from your `vendor` folder, so you do not need to edit it when you add packages. WordPress, WooCommerce and other plugins keep their names.

Install PHP-Scoper once, outside of your plugin:

```
composer global require humbug/php-scoper
```

Then, for every release, run these commands in the plugin folder:

```
composer install --no-dev --optimize-autoloader
```

```
php -d memory_limit=-1 "$(composer global config bin-dir --absolute --quiet)/php-scoper" scope --force
```

```
composer dump-autoload --working-dir=../my-new-plugin-bundled --classmap-authoritative --no-dev --no-scripts
```

The result is in `wp-content/plugins/my-new-plugin-bundled`. Test it (activate it instead of the original plugin, never both), then rename the folder to `my-new-plugin` and zip it. Run `composer install` again to get your development packages back.

- Development files, caches, logs and uploaded files are left out. The application key is removed from `.env`, because every website creates its own (set one yourself if you serve `public/index.php` on its own domain without WordPress); check that the file contains nothing else that your users must not see, such as `REVERB_APP_SECRET` or a mail password.
- The packaged plugin needs at least the PHP version that Composer chose the packages for. To support PHP 8.3 while you develop on a newer version, run `composer config platform.php 8.3.0` and then `composer update` before you package.
- Always run all three commands. Do not run `composer install` or `composer update` in the packaged folder.
- Queued jobs and cached objects contain class names. Before you switch a website between the original and the packaged plugin, let the queue finish and clear the cache of the plugin.
- In Blade views, write the full name of Laravel classes (`\Illuminate\Support\Str`) or import them with `@use`. Short aliases such as `Str::` are shared by the whole site.
- In strings that are built from pieces, PHP-Scoper cannot always see a class name. If a class is not found in the packaged plugin, use `Example::class` instead of a string.
___
Docs: https://docs.oceancodex.com/tai-lieu/wpsp-wordpress-starter-plugin

OCEANCODEX.COM