# CouchToGuide — project guide

_Last updated: 2026-12-05. This file is kept in step with the code: when a feature changes, this guide is updated with it._

CouchToGuide is a marketplace where travelers book verified, in-person local tour guides across the Balkans, by city and by event or venue. This file explains how to run the project, who can log in, how the main flows work, and how to run the tests.

## 1. Running the project

Requirements: PHP 8.3 or newer (developed on 8.4), Composer, Node.js, PostgreSQL.

```bash
composer install
npm install
php artisan migrate --seed     # creates the tables and fills them with demo data
php artisan storage:link       # makes uploaded tour photos reachable
```

Then start three things, each in its own terminal:

```bash
php artisan serve              # the site, http://localhost:8000
npm run dev                    # CSS and JavaScript
php artisan schedule:work      # releases guide earnings every hour
```

`php artisan migrate:fresh --seed` wipes the database and re-creates the demo data. Use it only when you have nothing to keep.

### Demo data (Balkans only)

The seeders fill the site with Balkan content only:

- **15 cities:** Belgrade, Novi Sad, Niš, Sarajevo, Mostar, Zagreb, Split, Dubrovnik, Ljubljana, Kotor, Podgorica, Skopje, Ohrid, Tirana, Sofia. The list is in `database/seeders/CitySeeder.php`.
- **90 events and venues:** 4 real places and 2 events per city, in `database/seeders/VenueEventSeeder.php`. Event dates are set relative to today so there are always upcoming ones. Coordinates are approximate.
- **About 200 tours:** every approved guide gets 4 to 6 tours. Live tours are spread over the city's events and venues in turn, so every event and venue has at least one tour to book. Titles are in `database/seeders/TourSeeder.php`.
- **60 guides and 50 travelers**, plus 17 languages. Five guides out of every eight are approved and live (37 in total), so every city has two or three bookable guides.

The home page cards show featured cities only; the search bar and `/cities` always list all of them. The city box is the `x-city-picker` Blade component with `resources/js/modules/city-picker.js` (run `npm run dev` or `npm run build` after pulling so the script and styles are compiled).

To add a city, add it to `CitySeeder::CITIES` and give it venues and events under the same slug in `VenueEventSeeder`. If the seed data was changed and you want it in your database, run `php artisan migrate:fresh --seed` (this wipes everything in the database first).

## 2. Demo accounts

Every seeded account has the password `password`.

| Email | What it is |
|---|---|
| `admin@example.com` | Super admin: can do everything |
| `moderator@example.com` | Moderator: applications, travelers, reviews, cities, venues, content, tickets |
| `support@example.com` | Support: tickets, travelers, refunds and disputes |
| `guide1`, `guide2`, `guide4`, `guide5`, `guide7` `@example.com` (then the same pattern every 8: `guide9`, `guide10`, `guide12`, …) | Approved guides with tours, bookings and earnings. `guide1` is in Belgrade, `guide2` in Novi Sad, `guide4` in Sarajevo |
| `guide3`, `guide11`, `guide19`, … `@example.com` | Verified guides still waiting for approval |
| `guide6`, `guide8`, `guide14`, `guide16`, … `@example.com` | Guides who are not verified yet |
| `guide60@example.com` | Guide account with no profile yet |
| `user1@example.com` … `user50@example.com` | Travelers |
| `user10`, `user20`, `user30`, `user40`, `user50` | Travelers whose email is not verified |
| `user49`, `user50` | Suspended travelers (cannot log in) |

After logging in, everyone uses `/dashboard`. What it shows depends on the role: traveler bookings, the guide workspace, or the admin workspace.

## 3. Settings in `.env`

| Setting | What it is for |
|---|---|
| `DB_*` | PostgreSQL connection |
| `MAIL_*` | How emails are sent. With `MAIL_MAILER=log` nothing is sent; emails are written to `storage/logs/laravel.log` |
| `PAYPAL_MODE`, `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET` | PayPal checkout. Use `sandbox` keys from developer.paypal.com while developing |
| `PAYPAL_WEBHOOK_ID` | Optional. Lets PayPal finish a booking when the buyer closes the tab after paying |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Optional. Enables "Continue with Google" |
| `GEOIP_URL` | Optional. Service used for the guide "City & IP match" check |

Run `php artisan config:clear` after changing `.env`.

## 4. How the main flows work

### Sign-up
- **Traveler:** `/register`.
- **Guide:** `/become-a-guide`. A visitor creates an account and sends an application in one form. The account stays a traveler until an admin approves the application.
- A logged-in user who has not verified their email only sees the "Verify your email" screen.

### Booking and payment
1. The traveler opens a guide page (`/guide/{id}`) and clicks **Book this tour**.
2. They pick a free time and the number of guests, then pay on PayPal.
3. The booking is saved only after PayPal confirms the payment. Its status is `pending`.
4. The guide accepts (`confirmed`) or declines. Declining refunds the traveler through PayPal.

### Cancelling, problems and refunds
- A traveler can cancel for free until 24 hours before the tour.
- From the start of the tour until 24 hours after it ends, a traveler can report a problem. The booking becomes `disputed`, the money is frozen, and a support ticket is opened.
- An admin can refund a booking or resolve a dispute.

### Reviews
- A traveler can review a tour once its booking is `completed` (24 hours after the tour ended), one review per booking.
- Where: log in as the traveler, open `/dashboard`, and in **My bookings** click **Leave a review** in the Actions column. Pick 1 to 5 stars and optionally write a comment.
- The review appears on the guide's public page and in the guide's Reviews tab, where the guide can reply. Admins can remove flagged reviews.

### Match me with a guide
- `/match` asks six questions: city, interest, language, budget per hour, group size, and date plus what matters most. Every question can be left open.
- Each answered question is worth points: city 30, interest 25, language 15, budget 15, group size 10, date 5. A guide earns all, half or none of them. Half is given for a guide in another city of the same country, and for a price up to 25% over the budget.
- The score is the points earned out of the points asked for, shown as a percentage. 100% means the guide fits every answer. When nobody does, the closest guide is shown as "Your closest match" with a list of what fits and what does not, plus up to three other close matches.
- Equal scores are settled by the last answer: best rated, best price or most reviews.
- Only live guides with at least one live tour are suggested. The result links to a suggested tour that fits the group size.
- Code: `app/Services/GuideMatcher.php` (scoring, change `WEIGHTS` there), `app/Http/Controllers/MatchController.php`, `resources/views/pages/match.blade.php`, `resources/js/modules/match-quiz.js`. Without JavaScript the quiz shows all six questions on one page.

### Guide earnings
- A payment is on hold until 24 hours after the tour ends.
- If nobody refunded or disputed it by then, the booking becomes `completed` and the guide's share (price minus commission) appears in their **Available balance**. This happens automatically every hour.
- The guide withdraws from the balance whenever they want. A withdrawal needs no admin approval; an admin only sends the bank transfer and clicks **Mark paid**.

### Booking statuses

| Status | Meaning |
|---|---|
| `pending` | Paid, waiting for the guide to accept |
| `confirmed` | Accepted by the guide |
| `completed` | The tour is over and the 24-hour hold has passed |
| `cancelled` | Cancelled by the traveler or declined by the guide |
| `disputed` | The traveler reported a problem; money is frozen |
| `refunded` | Money was sent back to the traveler |

## 5. Main pages

| Address | Page |
|---|---|
| `/` | Home |
| `/search` | Search guides, tours and events. The City box is a search box: click it to see every city, type to narrow the list (a name, part of a name or a country all work) |
| `/match` | Match me with a guide: a six-question quiz that suggests the best fitting guide |
| `/cities` | Every city, with a search box that filters by city or country |
| `/guide/{id}`, `/city/{slug}`, `/event/{id}` | Public guide, city and event pages |
| `/tours/{id}/book` | Booking and payment (login required) |
| `/login`, `/register`, `/become-a-guide` | Log in and the two sign-ups |
| `/dashboard` | Traveler, guide or admin workspace, depending on the role |
| `/about`, `/safety`, `/help`, `/contact`, `/terms`, `/privacy` | Information pages. Their text is edited in the admin Content tab. A line starting with `## ` becomes a section heading; a blank line starts a new paragraph |

## 6. Where the code is

| Folder or file | What is in it |
|---|---|
| `routes/web.php` | Every address of the site |
| `app/Http/Controllers/Auth` | Login, sign-up, Google login, guide application |
| `app/Http/Controllers/BrowseController.php` | Search and the public pages |
| `app/Http/Controllers/BookingController.php` | Booking, PayPal checkout and webhook |
| `app/Http/Controllers/TravelerController.php` | Traveler cancel, report a problem, review |
| `app/Http/Controllers/Guide` | Guide workspace actions |
| `app/Http/Controllers/Admin` | Admin workspace actions |
| `app/Services/PayPal.php` | Talks to PayPal |
| `app/Services/Checkout.php` | Turns a PayPal payment into a booking |
| `app/Services/PayoutReleaser.php` | The 24-hour hold and guide balances |
| `app/Services/Notifier.php` | In-app notifications and emails |
| `resources/views` | The pages (`guide/`, `admin/`, `pages/`, `account/`) |
| `database/migrations`, `database/seeders` | Tables and demo data |
| `tests/Feature` | Automated tests |

## 7. Tests

The tests never touch your real database, never contact PayPal and never send email.

### Where the test data comes from and where it goes

- **Separate database.** `phpunit.xml` switches the app to an in-memory SQLite database for the test run. Your PostgreSQL database is not opened at all.
- **Fake data.** At the start of a run the tables are created and filled by the seeders in `database/seeders`, which use Faker to invent users, guides, tours, bookings and so on. Each run gets fresh random names and numbers.
- **Cleaned up after every test.** Each test runs inside a database transaction that is rolled back when the test ends, so one test never sees another test's changes.
- **Gone at the end.** The in-memory database only exists while the tests are running. When the run finishes, nothing is left behind.
- **PayPal, geo-IP and email are simulated.** No request leaves your computer and no email is sent.
- **Safety net.** `tests/TestCase.php` refuses to start if the app is pointed at anything other than the in-memory test database. This matters if you ever run `php artisan config:cache`: a cached config ignores `phpunit.xml`, and without the check the tests would wipe your real database. If you see "Refusing to run tests on …", run `php artisan config:clear`.

### The crucial tests

```bash
php artisan test --filter=CrucialTest
```

`tests/Feature/CrucialTest.php` has 21 short tests. Each one does a real action and checks the result:

| Area | What is checked |
|---|---|
| Logins | A traveler, a guide and an admin can log in and each sees the right dashboard |
| Logins | A wrong password is rejected; `/dashboard` needs a login; an unverified user is sent to the verify screen |
| Sign-up | A traveler can register; a guide application is saved as `pending` and does not make the person a guide |
| Search | The home page loads; search lists active guides; a keyword finds a tour in upper or lower case; a nonsense keyword finds nothing |
| Public pages | A guide page shows the guide's tour with a Book button; an unknown guide gives a 404 |
| Bookings | The booking page needs a login; a traveler can book and pay, and the booking, the payment and the taken time slot are saved |
| Approvals | A guide can accept a pending booking but not another guide's; an admin can approve a guide application; a traveler cannot use admin actions |
| Money | Earnings reach the guide's balance only after the 24-hour hold |

A passing run ends with a line like `Tests: 21 passed`.

### All tests

```bash
php artisan test
```

This also runs the larger test files (`FlowTest`, `AdminTest`, `PayoutTest`, `SignupAndPaypalTest`, `MoreTest`, `VerifiedTest`), which cover every dashboard tab and action in detail.

### If the tests do not start
- `Refusing to run tests on …`: run `php artisan config:clear` (see the safety net above).
- `could not find driver`: the tests use SQLite by default. Enable the `pdo_sqlite` extension in your `php.ini`.
- `ExampleTest` fails: that is Laravel's default sample test, not part of this project. Delete `tests/Feature/ExampleTest.php`.

## 8. Known limits

- **No real bank transfers.** A withdrawal is a record; an admin sends the money and marks it paid.
- **PayPal** has been tested against a simulated PayPal. Do a real sandbox payment before relying on it.
- **Messages** between travelers and guides are not built yet.
- **Terms and Privacy** have real first-version text that matches how the site works, but no company name, address, governing law, contact email or commission percentage. Add those and have a lawyer check both pages before launch. The starting text is in the migration `2026_12_06_000026_add_static_page_content_blocks.php`; it is only inserted when the page does not exist yet, so on an existing database edit the pages in the admin Content tab or run `migrate:fresh --seed`.
- **The scheduler** must run on the server (`php artisan schedule:run` every minute from cron), otherwise earnings never clear.
- **Admin role limits** are enforced on the server only: an admin without permission still sees the button and gets a 403 page.
