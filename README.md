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

**Schedule:** searches run from the Laravel scheduler (every 2 hours, 7 AM to 9 PM Central). Herd has no daemon support, so a LaunchAgent keeps `php artisan schedule:work` running and restarts it on login:

```sh
cp deploy/com.sparkhouse.scheduler.plist ~/Library/LaunchAgents/
launchctl bootstrap gui/$(id -u) ~/Library/LaunchAgents/com.sparkhouse.scheduler.plist
```

Remove it with `launchctl bootout gui/$(id -u)/com.sparkhouse.scheduler`. Alerts pause while the Mac sleeps.

**Phone access:** an ngrok static domain gives the app one fixed HTTPS address. `deploy/com.sparkhouse.ngrok.plist` runs `ngrok http 127.0.0.1:80 --domain=<your domain> --host-header=sparkhouse.test` as a LaunchAgent (install steps are in the file; your authtoken stays in ngrok's own config). Set `SPARKHOUSE_PUBLIC_URL=https://<your domain>` in `.env` so alert links open it. On your phone, open that address and use Share → Add to Home Screen (a PWA needs HTTPS). Long-press the icon for a **Swipe** shortcut. Everything sits behind your Filament login. `herd share` still works for a quick temporary link.

**Swipe matches:** one match at a time. Right (or the heart) keeps it, left passes and asks why, with preset reasons and a note. Each swipe teaches the scorer: words you keep passing on for style or color lose points, price and size limits are learned per item, and towns you call too far drop. The Style page shows what it learned.

**Ask Claude:** each swipe card has an "Ask Claude about this" box. It sends the listing, up to 4 photos, the size and tall-fit checks, the room plans and your style to Claude (`claude-opus-5-5`, low effort) and saves the conversation on the match. Put `ANTHROPIC_API_KEY=...` in `.env`; it's billed per question (typically a few cents) and capped at `SPARKHOUSE_CHAT_DAILY_LIMIT` (40) questions a day. If Claude declines a question on policy grounds, the API's default fallback model answers instead.

**Size fit:** listing sizes (84"W x 36"D, "60 inches wide", 72 x 38 x 30) are checked against the planned spot in the design book's to-scale layouts, then the room, then the doors on the way in (36" front door, 30-32" bedroom doors, a guessed 30" basement door) and the stair turn. Things that come apart, like bunk beds, skip the door check.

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

**Examples and store ideas:** each wishlist item has *Shop for ideas* links (Pinterest, Etsy, Wayfair, IKEA, Ashley, Amazon, Target, Home Depot, Best Buy, depending on the item) and an *Examples to look for* list. Add an example from any product or pin link (the app reads the page's photo, price and size when the store allows it) or tap *Use as example* on a match. Thrift matches that share an example's colors, materials or size rank higher.
