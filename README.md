# Sparkhouse

Rich's home helper for the move to 2741 Spark St, Fitchburg (Veridian Gramercy plan). Built with Laravel 13 and Filament 5, SQLite, and runs on your Mac with Herd.

- **Matches**: every 2 hours from 7 AM to 9 PM Central it searches Madison-area Craigslist (25 miles around Fitchburg, including the free section) for everything on the wishlist. Each listing is scored on fit to the wishlist, price, quality signals (solid wood, good brands; marked down for particle board, stains, damage), whether its stated size fits the room it's for, and for the bunk bed the stated weight limit. Good new finds are pushed to your phone with ntfy.
- **Wishlist**: what to find, per room, with budget, search terms and max sizes. Items marked "Claude's guess" are suggestions. Each item has one-tap Facebook Marketplace and OfferUp searches.
- **Rooms**: Gramercy dimensions, ideas, and a style guide slot (notes, palette, materials, mockup images) for the design work.
- **Move plan**: the timeline from early access (Dec 2) to move-in (Dec 17). **Groceries**: the first stock-up.
- Installable as a PWA (Add to Home Screen) with an offline page.

## Set up on your Mac (Herd)

```sh
cd ~/Herd
git clone git@github.com:rjhankison/sparkhouse.git && cd sparkhouse
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed          # loads the wishlist, rooms, move plan and groceries
php artisan make:filament-user      # your login
php artisan storage:link
```

Herd serves it at http://sparkhouse.test. In `.env` set:

```
APP_URL=http://sparkhouse.test
NTFY_TOPIC=your-private-topic
```

**Alerts:** install the ntfy app on your phone and subscribe to the same topic name. Anyone who knows the topic can read it, so keep it unguessable.

**Schedule:** keep the scheduler running. Simplest is a terminal tab with `php artisan schedule:work`. To have it start on login, add a LaunchAgent that runs `php artisan schedule:run` every minute (Herd's PHP lives at `~/Library/Application Support/Herd/bin/php`). Alerts pause while the Mac sleeps.

**Phone access:** `herd share` (Expose) gives a public HTTPS link. Open it on your phone and use Share → Add to Home Screen to install the app. Everything sits behind your Filament login.

## Commands

- `php artisan sparkhouse:poll` searches now (also the **Search now** button on Matches).
- `php artisan sparkhouse:poll --dry` prints matches without saving or notifying.
- `php artisan sparkhouse:poll --item=bunk-bed` searches one wishlist item.
- `php artisan sparkhouse:rescore` re-scores saved listings after you change the wishlist (no alerts).
- `php artisan sparkhouse:fetch-images` fills in photos for matches found before photos were collected.
- `php artisan sparkhouse:fetch-house-photos` saves the listing photos and floor plan locally (The house page, room photos).
- `php artisan sparkhouse:import-design` reloads the design book and room images.
- `php artisan test` runs the tests (scoring, parsing, polling with faked Craigslist, every panel page).

## Notes

- Facebook Marketplace and OfferUp have no public API and block automated searching, so the app links to them instead of scraping. Save those searches in the Facebook app with notifications on.
- Craigslist has no API either; the app reads its plain HTML results slowly (2.5 s between requests). If it ever refuses, you'll get a push after three refused runs; if the page format changes, you'll get a push saying no listings could be read.
- Moving to Laravel Cloud later: connect this repo, add `NTFY_TOPIC`, and enable the scheduler. Craigslist may be less friendly to cloud servers than to home internet.
