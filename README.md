# Business Starter

Laravel 13 starter: **Basic** (Auth + Admin panel) + optional **theme packages** (`packages/<name>`).

## Setup

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate                      # creates the master admin + default settings
php artisan serve                        # no theme yet: domain.com goes to /login
```

### Add a theme

Themes live in [business-themes](https://github.com/usarabiul/business-themes), one branch per theme (`packages/*` is git-ignored here).

```bash
# client site: one-time copy, no git link
git clone -b travel --depth 1 https://github.com/usarabiul/business-themes.git packages/travel
rm -rf packages/travel/.git

# theme development: keep the git link and work on the dev branch
git clone -b travel-dev-rabiul https://github.com/usarabiul/business-themes.git packages/travel

php artisan package:install travel       # or: school | news | none
```

Admin login: `admin@gmail.com` / `123456789` → `/admin/dashboard`

| Command | What it does |
|---|---|
| `php artisan package:list` | List packages (`*` = active) |
| `php artisan package:install <name>` | Copy assets to `public/themes/<name>`, activate it, install demo content (safe to run again) |
| `php artisan package:install none` | No theme: `domain.com` goes to `/login`, only the admin panel works |
| `php artisan package:remove <name>` | Undo the install: deletes the rows it added, all content of the theme's types/terms/inquiries (also added later), restores the settings it changed, deletes `public/themes/<name>`. Shows what will be deleted and asks first (`--force` = no question). `packages/<name>` source is kept |

## Packages

| Package | Content (Admin > package menu) | User panel | Demo login |
|---|---|---|---|
| `travel` | Tours, Destinations, Tour Types, Booking form | My Bookings | traveller@example.com / 12345678 |
| `school` | Courses, Departments, Teachers, Notices (PDF), Events, Downloads, Admission form | My Admission | student@example.com / 12345678 |
| `news` | Posts with breaking / lead / video / subtitle, Ad Manager, Reporter → Editor approval | — | editor@example.com, reporter@example.com / 12345678 |

## Package structure

```
packages/<name>/
  package.php   # name, user_panel, menu, types (content), terms, inquiries (forms), post_fields, templates, user_menu
  views/        # theme:: views — layouts/app, index, <type>/index|show, blog/*, pages/*, user/* (optional)
  assets/       # copied to public/themes/<name> (css, js, images)
  helpers.php   # theme helper functions (optional)
  routes.php    # extra frontend routes (optional)
  install.php   # demo content: return function ($command) { ... } using App\Support\PackageDemo
  demo/         # demo images
```

- **Content types** (`types`) are stored in `posts` (`type` = the id in package.php). Extra fields go to `post_extras` and are read with `$post->meta('field')`. A type with a `slug` gets `/slug` and `/slug/{item}` pages automatically.
- **Terms** (`terms`) are stored in `attributes` and get `/slug/{term}` pages.
- **Forms** (`inquiries`) add types to the inquiry form (`@include('frontend.inquiryForm', ['formType' => 1])`). Field types: text, textarea, number, email, url, tel, date (`future`), time, select (`options` array or `posts:<type>`), checkbox, file.
- **User panel** (`user_panel => true`) enables `/register` and `/user/*`. Views come from `theme::user.*`, or the shared `frontend/user/*` with the theme layout.
- Views missing in a theme fall back to `resources/views/frontend/*` (`themeView()`), and login/register can be overridden with `theme::auth.*`.
- Permissions: each content type becomes a module in Roles & Permissions. Posts saved by a role without **posts.publish** become *Pending*.

## Tests

```bash
php artisan test     # uses database/testing.sqlite (created automatically)
```

`tests/Feature/BasicTest.php` covers Basic (no theme). Each theme brings its own tests in `packages/<name>/tests` (fresh database + package install, then pages, forms and roles).
