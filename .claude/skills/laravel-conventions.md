# Laravel conventions (load when writing backend code)
- Controllers thin; business logic in `app/Actions/`
- Form Requests for all validation
- API resources in `app/Http/Resources/`
- Filament resources follow the pattern in `app/Filament/Resources/IslandResource.php`
- Tests: one feature test per endpoint in `tests/Feature/Api/`
