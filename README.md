# Nafasi

**Nafasi tells you who can help, before you waste time going to the wrong place.**

A person taps what they need (health, fire, security), says where they are, and gets
emergency lines, the best provider to call, two backups and directions.

- No account for the public. No names, numbers, locations or patient records are saved.
- No diagnosis. No paid ranking.
- Only providers an administrator has verified are shown.
- The public pages set no cookies. English and Kiswahili. Small enough for weak networks.

## Run it locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan nafasi:import areas database/nafasi/areas.example.csv      # invented demo data
php artisan nafasi:import providers database/nafasi/providers.example.csv
php artisan nafasi:make-admin you@example.com
php artisan serve
```

Public pages are at `/`, staff sign-in at `/staff/login`. Tests: `php artisan test`.

## Before any server: update the dependencies

The locked versions were carried over from the old app and have published security
advisories (the `composer audit` step in CI lists them and fails until this is done):

```bash
composer update && composer audit && php artisan test
git add composer.lock && git commit -m "Update dependencies"
```

## Put it on a server

1. Use HTTPS. Point the web root at `public/` only.
2. In `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`,
   `SESSION_SECURE_COOKIE=true`, and a real database.
3. `composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan optimize`
4. Add the cron entry `* * * * * php /path/to/artisan schedule:run` (clears old statuses).
5. Back up the database daily.
6. If a proxy or load balancer sits in front, configure trusted proxies first.
   Otherwise every visitor looks like one address and HTTPS is not detected.
7. Run `php artisan nafasi:check-release` and fix everything it lists before telling the public.

## Staff

- An **administrator** adds providers, verifies them, creates and removes sign-ins and reads the gap list.
- A **facility administrator** (one per facility, made by the administrator) keeps their phone, location, abilities, hours and
  SMS phones current and adds or removes their own staff. Changing the phone, location or abilities hides the listing until
  an administrator checks it again.
- A **provider** (staff) sign-in can only send its own status: can receive, busy, cannot receive.

## SMS and USSD (Africa's Talking)

Both are off until a secret is set in `.env` (24+ random characters each, for example
`php -r "echo bin2hex(random_bytes(16));"`): `NAFASI_SMS_SECRET` and `NAFASI_USSD_SECRET`.

- **USSD:** set the callback URL to `https://your-domain/ussd/<NAFASI_USSD_SECRET>`. It keeps nothing, and never reads the caller's number. Test in their simulator first.
- **SMS status:** set the incoming-message callback to `https://your-domain/sms/in/<NAFASI_SMS_SECRET>`. Only phones registered on a provider can change its status, by texting 1, 2 or 3. No reply is sent back.

## Poster and "did they help?"

- `/poster` is a printable A4 page (English and Kiswahili) with the site's QR code, the USSD code and 922 / 999.
  Set `NAFASI_USSD_CODE` (for example `*384*123#`) and `APP_URL` first, then open it and print. The QR is drawn in the
  browser with the MIT-licensed `qrcode-generator` kept in `public/vendor/`.
- Every result card has an anonymous "Did they help?" tap: helped, not really, turned away. Only daily counts per provider are
  kept. They never change who is ranked first. Three "turned away" answers in 14 days flag the provider on the admin list.
  Answers are limited to 20 per visitor per hour.
- Listings waiting for verification (new, or after a critical change) are listed in a banner on the admin provider page.

## Dispatch (hospital desk)

A **dispatcher** sign-in (made by an administrator on a provider's page) runs the desk at `/staff/dispatch`:

1. **New incident:** what is needed, how urgent, the area and a landmark. No names or symptoms are asked for or stored.
2. **Nearest units:** free units of the right kind (ambulance, fire engine or police vehicle) nearest first, with a straight-line
   distance and a rough time. One tap sends a unit; a unit can only be on one incident, and wrong-kind units are refused.
3. **Crew steps:** assigned, en route, on scene, transporting, at hospital, free. Every step is timed.
4. **Take the patient to:** nearby facilities able to handle the case, with live status. Choosing one means the desk calls ahead.
5. **Response times** shows the median time from opened to a unit assigned and on to the scene.

Administrators add units (`/staff/units/new`). Place details on an incident are cleared after 7 days and the incident is deleted
after 90 (`config/nafasi.php`, run by the daily scheduler). Crew are updated by phone for now; the desk records the steps.

## Not built yet

SMS sent by the server (crew alerts, hospital pre-alerts, "Send to my phone"), a driver phone page, the public "request help" button, two-step sign-in for administrators.

## History

This replaces the earlier multi-tenant application, which remains in git history.
It starts with a fresh database. If an old copy is still deployed anywhere, take it
offline or change its seeded administrator password.

## Request-help alerts (off by default)

Set `NAFASI_ALERTS=true`, `NAFASI_SMS_DRIVER=africastalking`, `AT_USERNAME`, `AT_API_KEY`, `AT_SENDER_ID` and a 24+ character `NAFASI_SMS_SECRET`. `php artisan nafasi:check-release` lists what is missing.

A caller who asks for help gives a phone number and a place. Nafasi texts the nearest capable stations that have a duty phone, three at a time. Stations reply `YES CODE`, `NO CODE` or `FALSE CODE`. A NO or three minutes of silence moves on to the next stations. The caller is texted once, when the first station says YES. Dispatchers see every public request with the number, who was texted and who answered.

Privacy: the caller's number is sent to the alerted stations, stored encrypted, and deleted 24 hours later. Exact places are cleared after 7 days and incidents after 90. Per-visitor, per-number and all-callers hourly limits apply. Duty phones are the same numbers that can text status updates.

## Missing child alerts (off by default)

Set `NAFASI_MISSING=true`. An admin creates officer sign-ins (Staff > Officers) only after checking the person's ID and agency. Only police and child-protection officers can issue an alert, and each sees only their own.

The public sees active alerts at `/missing` (not indexed by search engines) and can send an anonymous sighting: place, time, short note. No name, number, IP or location is stored. Only the issuing officer reads sightings, and is texted at most every ten minutes per case. A picture or description of a person police want to speak to is shown only if the officer marks it authorised, and the page never calls them a suspect.

Retention: photos are re-encoded (location data dropped). Marking a child found, withdrawing, or the alert lapsing (14 days, extendable to 30) deletes the name, description, photos and sightings immediately. A bare record is kept 90 days for statistics. Review with a data-protection adviser before going live: a child's photo is sensitive personal data.

## Crew page and hospital pre-alert (off by default)

Set `NAFASI_CREW=true` (and the SMS settings above). Every unit has a private crew link, shown to dispatchers under Units > Crew link. When a unit is assigned, its crew phone gets a text with the place, a map link and that link. The crew page has one big button for the next step (on my way, arrived, taking the patient to hospital, arrived at the hospital) and "I am free". The unit's ambulance can say when it is free without a call to the desk.

When the dispatcher sets a destination, the hospital's duty phones are texted that an ambulance is coming and what kind of case it is; they get a second text with an ETA when the crew starts transport. No name, age or condition is ever sent or stored. The ETA is a straight-line estimate, not live tracking.

Anyone with a crew link can update that unit, so treat links like keys: give them to the crew only, and regenerate a link by recreating the unit if a phone is lost.
