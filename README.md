
<h3 align="center">Simple <strong>Admin</strong> Generation</h3>

<p align="center">⛵<code>simple-admin-generator</code> is a powerful and easy-to-use package for generating admin functionalities in your Laravel application. With a focus on simplicity and efficiency, this package streamlines the creation and management of admin panels, making it easier for developers to build robust backend systems.</p>
<p align="center">


<a href="https://packagist.org/packages/hoangphamdev/simple-admin-generator">
    <img src="https://img.shields.io/badge/version-v2.2.0-blue" alt="Version v2.2.0">
</a>
<a href="https://packagist.org/packages/hoangphamdev/simple-admin-generator">
    <img src="https://img.shields.io/badge/license-MIT-green" alt="Packagist">
</a>

Requirements
------------
 - PHP >= 8.1
 - Laravel >= 9.x

## Manual testing on Laravel 12

The [manual test app](manual-test/README.md) uses a Composer symlink to run the package directly from this checkout.

## Prerequisites

If you don't already have an Apache local environment with PHP and MySQL, use one of the following links:

- Windows: https://updivision.com/blog/post/beginner-s-guide-to-setting-up-your-local-development-environment-on-windows
- Linux: https://howtoubuntu.org/how-to-install-lamp-on-ubuntu
- Mac: https://wpshout.com/quick-guides/how-to-install-mamp-on-your-mac/

Also, you will need to install Composer: https://getcomposer.org/doc/00-intro.md   
And Laravel: https://laravel.com/docs/9.x/installation

Make sure all database connections are set up correctly in your .env file.

Installation
------------

Install package using command:
```
composer require hoangphamdev/simple-admin-generator
```


Run following command to install.
```
php artisan sag:install
```

Publish the package configuration:
```
php artisan vendor:publish --tag=sag-config
```

This creates `config/sag.php`, where you can customize values such as `page_name`.

Seed the default administrator account:
```
php artisan sag:seed-admin
```

Seed the default admin menus:
```
php artisan migrate
php artisan sag:seed-menu
```

The menu management screen is available at `/{sag.prefix}/menus` (by default, `/admin/menus`).

For existing installations, publish the menu's jsTree assets from the host application:

```sh
php artisan vendor:publish --provider="HoangPhamDev\SimpleAdminGenerator\PackageServiceProvider" --tag=sag-menu-assets --force
```

These assets are also included in `sag:install` and the `assets` publish tag.

Menu creation, updates, deletion, seeding, and reordering automatically export all
`AdminMenuItem` records to the host application's `resources/admin-menu-items.json`.
The JSON is a flat array ordered by `sort_order` and `id`, including inactive items,
with `parent_id` preserving the hierarchy. The directory and file are created when
missing; the file is replaced atomically after the database transaction commits.

To customize the absolute file path, publish the configuration with
`php artisan vendor:publish --tag=sag-config` and set this in `config/sag.php`:

```php
'menu_json_path' => resource_path('menus/admin.json'),
```

To replace **all existing menu records** with the configured JSON file:

```sh
php artisan sag:sync-menu-from-json
```

The command is registered automatically by the package provider and reads
`sag.menu_json_path` (default: `resources/admin-menu-items.json`). Use
`--connection=your_connection` to select a database connection. It prints the
imported item count and returns a nonzero exit code on failure.

You can also call the service directly:

```php
$count = app(\HoangPhamDev\SimpleAdminGenerator\Services\AdminMenuJsonService::class)
    ->syncFromJson();
```

This returns the number of imported items. The file must use the same flat array
format as the export, including unique `id`, `key`, and `title` fields. IDs and
parent relationships are preserved even if children appear before parents.
An empty array (`[]`) clears all menu records. Missing files, invalid JSON,
duplicate IDs/keys, missing parents, and cycles are rejected before deletion.
Database replacement runs in a transaction and rolls back on failure. Import
does not rewrite the source JSON. Pass a connection name to `syncFromJson()`
when importing into a non-default database connection.

Direct SQL, bulk Eloquent writes outside the menu service, and writes with model
events disabled bypass automatic export. After such writes, call
`app(\HoangPhamDev\SimpleAdminGenerator\Services\AdminMenuJsonService::class)->syncAfterCommit(
    (new \HoangPhamDev\SimpleAdminGenerator\Models\AdminMenuItem())->getConnection()
);` to refresh the file after commit.

Open `http://localhost/admin/login` in browser,use email `admin@sag.com` and password `secret` to login.

Edit your dashboard at `resources/views/sag/dashboard.blade.php`

Documentation
------------

### Generate new UI
This feature will generate a basic UI for you so that you can quickly create your own CRUD functionality.

Run following command:
```
php artisan sag:generate_ui <Your functionnalities name>
```
Example: `php artisan sag:generate_ui Blog`

Then open `http://localhost/admin/blog` to see your new UI.
Your functionality files will be generated following the structure below. Open and edit them as you wish.
#### File Structure
```
┣ 📂Http
   ┗📂Controllers
     ┗📂SAG
       ┗📜BlogController.php
┣ 📂recources
   ┗ 📂views
      ┗ 📂sag
         ┗ 📂blog
            ┣📜create.blade.php
            ┣📜edit.blade.php
            ┣📜edit.blade.php
            ┣📜index.blade.php
```

### Generate CRUD from a model or table

Generate a complete controller, routes, views, and (for a table source) an
Eloquent model. The generated form selects `x-sag-form.*` controls from the
database column types and supports list, search, create, edit, update, and
delete operations.

```bash
php artisan sag:generate_crud --model=Employee
php artisan sag:generate_crud --table=employees
php artisan sag:generate_crud --table=employees --route-name=staff-members --controller=StaffMemberController --model-class=App\Models\StaffMember
```

Use exactly one of `--model` or `--table`. Optional `--route-name` must be
kebab-case; `--controller` must be a StudlyCase name ending in `Controller`;
and `--model-class` is available only with `--table`. Existing generated files
are protected unless `--force` is passed. Add `--skip-menu` to omit the admin
menu item.

### CAPTCHA for admin login

Set `SAG_LOGIN_CAPTCHA_ENABLE=true` to enable CAPTCHA for admin login with either provider.
CAPTCHA is disabled by default. Set `SAG_LOGIN_CAPTCHA_PROVIDER` to `recaptcha` or `turnstile`.
When CAPTCHA is enabled, the provider and its site key and secret key are required.
The package throws a configuration exception if the provider is missing or unsupported,
or if either key for the selected provider is missing or blank.
Use `SAG_LOGIN_CAPTCHA_ENABLE` when upgrading. The previous spelling, `SAG_LOGIN_CAPCHA_ENABLE`, is used as a fallback only when the corrected variable is unset.

If the host application already has a published `config/sag.php`, merge the login CAPTCHA
settings and plural hostname variables from the package configuration.

#### reCAPTCHA v3

Set these variables in the host application's `.env` to enable reCAPTCHA v3.
Register the login domain with Google reCAPTCHA and use the corresponding v3 keys.
For the local test app, set the hostname to `package-development.test` and use keys registered for that hostname.

```dotenv
SAG_LOGIN_CAPTCHA_ENABLE=true
SAG_LOGIN_CAPTCHA_PROVIDER=recaptcha
SAG_RECAPTCHA_SITE_KEY=
SAG_RECAPTCHA_SECRET_KEY=
SAG_RECAPTCHA_HOSTNAMES=package-development.test,admin-alt.example.com
SAG_RECAPTCHA_MIN_SCORE=0.5
```

`SAG_RECAPTCHA_HOSTNAMES` accepts a comma-separated list of exact login hostnames.
Set `SAG_RECAPTCHA_HOSTNAMES=` to skip the hostname check.
If it is unset, the package uses the legacy `SAG_RECAPTCHA_HOSTNAME` value, then the hostname from `APP_URL`.
Run `php artisan config:clear` after changing these settings if the configuration is cached.

#### Cloudflare Turnstile

Create a widget for the login domain in Cloudflare and set the following in the host application's `.env`.

```dotenv
SAG_LOGIN_CAPTCHA_ENABLE=true
SAG_LOGIN_CAPTCHA_PROVIDER=turnstile
SAG_TURNSTILE_SITE_KEY=
SAG_TURNSTILE_SECRET_KEY=
SAG_TURNSTILE_THEME=auto
SAG_TURNSTILE_APPEARANCE=
SAG_TURNSTILE_HOSTNAMES=package-development.test,admin-alt.example.com
```

Set `SAG_TURNSTILE_THEME` or the `turnstile.theme` entry in `config/sag.php` to `auto` (follow the visitor's system theme), `light`, or `dark`. Missing or unsupported values use `auto`. Set `light` to keep the widget light on a light login form. [Cloudflare widget theme options](https://developers.cloudflare.com/turnstile/get-started/client-side-rendering/widget-configurations/#theme-options)

Use `SAG_TURNSTILE_APPEARANCE` or `turnstile.appearance` in `config/sag.php` to control when the widget appears. Supported values are `always`, `execute`, and `interaction-only`. When the value is blank, unset, or unsupported, the widget uses Cloudflare's default appearance. [Cloudflare widget appearance modes](https://developers.cloudflare.com/turnstile/get-started/client-side-rendering/widget-configurations/#appearance-modes)

`SAG_TURNSTILE_HOSTNAMES` accepts a comma-separated list of exact login hostnames.
Set `SAG_TURNSTILE_HOSTNAMES=` to skip the hostname check.
If it is unset, the package uses the legacy `SAG_TURNSTILE_HOSTNAME` value, then the hostname from `APP_URL`.
The login sends the token to Cloudflare Siteverify and checks the `admin_login` action and any configured hostnames.
Run `php artisan config:clear` after changing these settings if the configuration is cached.

### Restrict host routes to super users

The package registers the `sag.super_user` middleware alias automatically.
Apply it to routes in your Laravel application's `routes/web.php`.

```php
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/admin/reports', [ReportController::class, 'index'])
    ->middleware('sag.super_user');
```

To protect a group, use `Route::middleware('sag.super_user')->group(...)`.
You can also pass
`\HoangPhamDev\SimpleAdminGenerator\Http\Middleware\RequireSuperUser::class`
directly to `middleware()`.

The middleware checks the session on the package's `admin` guard. Guests are
redirected to the SAG login page, and authenticated admins without
`is_super_user = 1` receive HTTP 403. Use the `web` middleware group when
registering these routes outside `routes/web.php` so the session is available.

### Layout customization

Layouts are loaded directly from the package as `sag::layouts.*`; `sag:install`
does not copy them into the application. To override them, publish a copy and
edit it under `resources/views/vendor/sag/layouts`:

```bash
php artisan vendor:publish --tag=sag-layouts
```

### Form components

The package includes server-rendered Bootstrap/AdminLTE form components. They
work immediately after installing the package:

```blade
<x-sag-form.input name="email" label="Email" type="email" :value="$user->email ?? null" required />
<x-sag-form.select name="role_id" label="Role" :options="$roles" placeholder="-- Choose a role --" />
<x-sag-form.multi-select name="role_ids" label="Roles" :options="$roles" :selected="$user->roles->pluck('id')" />
<x-sag-form.checkbox name="active" label="Active" :checked="$user->active" />
<x-sag-form.file name="avatar" label="Avatar" accept="image/*" />
<x-sag-form.datetime name="published_at" label="Published at" :value="$post->published_at?->format('Y-m-d H:i')" />
```

Available controls are `field`, `input`, `textarea`, `select`, `multi-select`,
`checkbox`, `radio`, `file`, and `datetime`. Controls use Laravel `old()` input
before their provided value, render the first validation error, and preserve
custom HTML attributes. Options must be a value-to-label array or Collection;
optgroups and object mappings are not supported in this phase. File upload
forms must use `enctype="multipart/form-data"`.

`datetime` lazily loads bundled Flatpickr assets and submits `Y-m-d H:i`
(`Y-m-d H:i:S` when `enable-seconds` is set). Assets are installed by
`php artisan sag:install`; without that installer publish them with:

```bash
php artisan vendor:publish --tag=assets --force
```

To customize component markup, publish the views and edit the corresponding
file under `resources/views/components/sag-form`:

```bash
php artisan vendor:publish --tag=sag-form-components
```


## Admin notifications

Run `php artisan migrate` in the application to enable database notifications.
The package can share Laravel's standard `notifications` table with the application.

```php
use HoangPhamDev\SimpleAdminGenerator\Notifications\AdminNotification;
use HoangPhamDev\SimpleAdminGenerator\Services\AdminNotificationSender;

$notification = new AdminNotification(
    title: 'New order',
    routeName: 'admin.orders.show',
    routeParameters: ['order' => $order->getKey()],
);

$sender = app(AdminNotificationSender::class);
// Choose one audience per send:
$sender->sendToAll($notification);
$sender->sendToSuperUsers($notification);
$sender->sendToAdmin($adminId, $notification);
```

The dropdown shows the latest ten notifications for the signed-in admin.
Clicking a notification marks it as read and opens its destination. The
dropdown also lets admins mark the displayed notifications as read or
permanently delete the displayed notifications that have been read. The
badge counts all unread notifications for the signed-in admin.
The destination route controls its own access permissions. For a customized
navbar, replace the old notification markup with
`@include('sag::notifications.dropdown')`.

Super users can open **Manage notifications** from the dropdown to view
notifications for all recipients and permanently delete package notifications
older than 1, 3, 7, or 30 days. Choose whether to delete only read
notifications or both read and unread notifications. The application can run
or schedule the same cleanup with any positive retention period.

```sh
# Delete both read and unread notifications
php artisan sag:notifications:prune --days=90

# Delete only read notifications
php artisan sag:notifications:prune --days=90 --read-only
```


Other
------------
`simple-admin-generator` based on following plugins or services:

+ [Laravel](https://laravel.com/)
+ [AdminLTE](https://adminlte.io/)
+ [font-awesome](http://fontawesome.io)
+ [toastr](http://codeseven.github.io/toastr/)
+ [sweetalert2](https://github.com/sweetalert2/sweetalert2)

### Navbar and sidebar search

Search is disabled by default. The navbar offers AJAX suggestions; the sidebar
and results page submit a normal GET request. Both use the same registered
providers and the `admin` guard. Existing CRUD list searches remain independent.

Generate an empty provider:

```bash
php artisan sag:generate_search_provider Product
```

Or generate an Eloquent query starting point (model, columns and detail route
must already exist):

```bash
php artisan sag:generate_search_provider Product \
  --model='App\Models\Product' --columns=name,sku --title=name \
  --route=sag.product.detail --route-parameter=product
```

The command creates `app/Admin/Search/ProductSearchProvider.php`. Complete its
label, authorization and tenant scope **before registering it**. Providers
receive the authenticated admin, trimmed keyword and result limit. They return
`SearchResult` DTOs; the manager attaches each provider's nonempty `label()`.
Queries must filter permissions/tenant before fetching records. Detail pages
must enforce their own authorization too. The generated LIKE query retains
model global scopes and groups OR conditions; assess performance on real data.

Add this to `config/sag.php`:

```php
'search' => [
    'enabled' => true,
    'providers' => [App\Admin\Search\ProductSearchProvider::class],
    'min_length' => 2,
    'max_length' => 200,
    'limit_per_provider' => 10,
    'suggestions' => [
        'enabled' => true,
        'debounce_ms' => 300,
        'limit_per_provider' => 3,
        'max_results' => 10,
    ],
],
```

Include the complete search configuration when using an existing published
config. Empty providers or disabled search hide both forms and return 404 from
search endpoints. Disabling only suggestions preserves GET search. Routes
`sag.search` and `sag.search.suggestions` follow the configured SAG prefix and
middleware. Invalid queries return 422; unauthenticated JSON requests return 401.

Providers may implement `Contracts\SearchProvider` directly for API sources, or
extend `Search\AbstractEloquentSearchProvider` and declare `routeName()` and
`routeParameters()`. Use model objects to respect custom route keys, or explicit
column values for binding fields such as `{product:slug}`. The generator handles
one route placeholder automatically; multi-parameter routes produce an inert
skeleton requiring explicit mapping. Missing query options also produce an
empty skeleton. Invalid model/column/route options fail before writing.
`--force` is required to overwrite a provider. The command never edits config,
models, routes or migrations.

Result links accept local absolute paths and HTTP(S) URLs. Titles, descriptions
and provider labels are escaped. Results are a single list ordered by provider
configuration, limited per provider, without pagination or relevance ranking.
The application can override the results view at
`resources/views/vendor/sag/search/index.blade.php`.

After upgrading, republish assets and review published layout overrides:

```bash
php artisan vendor:publish --tag=assets --force
php artisan vendor:publish --tag=sag-layouts --force
```

Back up customized layouts before republishing. Applications using generated
`resources/views/sag/layouts` should copy the updated navbar/sidebar form markup
and include `sag/js/navbar-search.js` once in their app layout. The source and
layout stubs both include the integration; sidebar typing does not send AJAX.

<!-- Add new README sections above License. -->

## License

`simple-admin-generator` is licensed under [The MIT License (MIT)](license.md).
