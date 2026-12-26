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

The installer will automatically set up the project, installing dependencies.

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

- **Packages with their own URLs** (Livewire, Telescope, MCP...): add the URL patterns to `package_routes` in `config/app.php`.
- **Private and presence channels** (Reverb, Pusher, Ably with Laravel Echo): add `'broadcasting/*'` to `package_routes` so that Echo can call `/broadcasting/auth`. Define the channels in `routes/original/channels.php`. `install:broadcasting` creates `routes/channels.php`, which is not loaded: move its content. If several WPSP plugins on the same site use broadcasting, give yours its own address: add `Broadcast::routes(['prefix' => 'my-new-plugin'])` to `routes/original/web.php`, use `'my-new-plugin/broadcasting/*'` in `package_routes` and set `authEndpoint: '/my-new-plugin/broadcasting/auth'` in Laravel Echo.
- **Packages that translate their messages in PHP** (Filament, Laravel Permission...): set `PACKAGE_TRANSLATIONS=true` (with your environment prefix, e.g. `MNP_PACKAGE_TRANSLATIONS=true`) in `.env`. Inside WordPress, `__()` belongs to WordPress and fails when a package passes an array to it. In your own code, keep using `Funcs::trans()`. The list is rebuilt whenever Composer changes the packages; you can also run `php artisan package:translations`.
- **Installers** (`fortify:install`, `telescope:install`...): the published files are moved from the `App\` namespace to your plugin's namespace automatically. Check the class names they use, e.g. the user model is `UsersModel`, not `User`. If a published config reads `env('DB_CONNECTION')` (Telescope), change it to your plugin's variable, e.g. `env('MNP_DB_CONNECTION')`.
- **`nwidart/laravel-modules`:** generated controllers extend `App\Http\Controllers\Controller`, which a WPSP plugin does not have. Create your own base `Controller` class and customize the module stubs to use it.

### Protect private files

The plugin folder contains files that must not be downloadable, such as `.env` and `storage/logs`.

- **Apache / LiteSpeed:** the included `.htaccess` already blocks everything except `public` and the built blocks.
- **Nginx:** `.htaccess` is ignored. Add this to your `server` block, **before** the `location ~ \.php$` block, and replace `my-new-plugin` with your plugin folder name:

```nginx
location ~ ^/wp-content/plugins/my-new-plugin/(?!public/|resources/views/blocks/build/) {
	deny all;
}
```
___
Docs: https://docs.oceancodex.com/tai-lieu/wpsp-wordpress-starter-plugin

OCEANCODEX.COM