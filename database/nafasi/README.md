# Nafasi core (phase 1)

One database, no tenancy, nothing stored about the public.

    php artisan migrate
    php artisan nafasi:import areas database/nafasi/areas.example.csv
    php artisan nafasi:import providers database/nafasi/providers.example.csv
    php artisan nafasi:find health.birth --area="DEMO Area A"
    php artisan nafasi:check-release

The example files are invented. Copy them and fill in real, verified entries.

- Lists inside a cell are separated by `|`.
- A provider appears in results only once `verified_on` is set.
- Capabilities and need keys are listed in `config/nafasi.php`.
- Distances are straight-line, not road distance.
- Report a provider's status in code with `$provider->reportStatus('available')`
  (`busy`, `cannot_receive`). One-tap and SMS updates are phase 3.

Tests: `php artisan test --filter=Nafasi`

## Collecting real providers (field template)

Copy `providers.template.csv` to a spreadsheet and add one row per provider.
Leave `verified_on` empty until someone has **called the number and confirmed the details**; the
administrator then clicks "I checked these details today" (or fills the date). Unverified rows are never shown.

| Column | What to write |
|---|---|
| code | Short unique label, letters/digits/dash, e.g. `nakuru-plgh` |
| type | hospital, health_centre, dispensary, pharmacy, maternity_home, ambulance_service, fire_station, police_station, gbv_centre, mental_health, child_protection |
| latitude, longitude | Decimal degrees from a map pin at the entrance, e.g. `-0.3031` and `36.0800` |
| phone | A number answered at night for emergencies |
| capabilities | Separate with `|`. Allowed: emergency_department, delivery, c_section, child_outpatient, antivenom, pharmacy, mental_health, crisis_support, structural_fire, bush_fire, auto_extrication, water_rescue, police_response, post_rape_care, gbv_desk, child_protection |
| does_not_handle | Needs they refuse, e.g. `health.birth` (leave empty if none) |
| covers | Area names (as in the areas file) a fire or police post is responsible for, separated by `|` |
| open_24h / opens_at / closes_at | `1`, or `0` with times like `08:00` and `17:00` |
| overflow_code | Code of the place to send people when they cannot receive |
| status_phones | Mobile numbers allowed to text 1, 2 or 3 to update status, separated by `|` |

Import: `php artisan nafasi:import areas areas.csv` first, then `php artisan nafasi:import providers providers.csv`.
A file with any bad row imports nothing, and the error names the row.
