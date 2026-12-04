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
