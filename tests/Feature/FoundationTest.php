<?php

use App\Filament\Pages\ManageSite;
use App\Filament\Resources\Countries\Pages\ListCountries;
use App\Filament\Resources\Enquiries\Pages\ListEnquiries;
use App\Filament\Resources\Hosts\Pages\ListHosts;
use App\Filament\Resources\Islands\Pages\CreateIsland;
use App\Filament\Resources\Islands\Pages\EditIsland;
use App\Filament\Resources\Islands\Pages\ListIslands;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Http\Middleware\ForcePasswordChange;
use App\Models\Host;
use App\Models\Island;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed(RolesSeeder::class));

function userWithRole(string $role): User
{
    return tap(User::factory()->create(), fn (User $u) => $u->assignRole($role));
}

it('seeds the roles: super admin, admin, moderator, host, partner and user', function () {
    expect(Role::pluck('name')->sort()->values()->all())->toBe(['admin', 'host', 'moderator', 'partner', 'super_admin', 'user']);
});

it('renders the home page', function () {
    $this->get('/')->assertOk()->assertSee('Find an island of your own.');
});

it('seeds 30 flagged demo islands and purges them', function () {
    $this->seed([CountrySeeder::class, DemoSeeder::class]);

    expect(Island::where('is_demo', true)->count())->toBe(30);

    $this->artisan('demo:purge')->assertSuccessful();

    expect(Island::count())->toBe(0)->and(User::count())->toBe(0);
});

it('lets only admins into the admin panel', function () {
    $this->actingAs(userWithRole('user'))->get('/admin')->assertForbidden();
    $this->actingAs(userWithRole('host'))->get('/admin')->assertForbidden();
    $this->actingAs(userWithRole('admin'))->get('/admin')->assertOk();
});

it('forces a password change for flagged admins', function () {
    $admin = userWithRole('super_admin');
    $admin->forceFill(['must_change_password' => true])->save();

    $this->actingAs($admin)->get('/admin')->assertRedirect(route('filament.admin.auth.profile'));

    $admin->update(['password' => 'a-new-strong-password']);

    expect($admin->fresh()->must_change_password)->toBeFalse();
    expect($this->actingAs($admin->fresh())->get('/admin')->headers->get('Location'))->not->toBe(route('filament.admin.auth.profile'));
});

it('lets a flagged admin reach the two-factor set-up page instead of looping between it and the profile', function () {
    $admin = userWithRole('super_admin');
    $admin->forceFill(['must_change_password' => true])->save();
    $request = Request::create('/admin/multi-factor-authentication/set-up');
    $request->setUserResolver(fn () => $admin);
    $route = (new Route('GET', 'admin/multi-factor-authentication/set-up', fn () => null))->name('filament.admin.auth.multi-factor-authentication.set-up-required');
    $request->setRouteResolver(fn () => $route);

    $response = (new ForcePasswordChange)->handle($request, fn () => response('set-up'));

    expect($response->getContent())->toBe('set-up');
});

it('scopes island policy to the owning host', function () {
    $host = Host::factory()->create();
    $host->user->assignRole('host');
    $own = Island::factory()->create(['host_id' => $host->id]);
    $other = Island::factory()->create();

    expect($host->user->can('update', $own))->toBeTrue()
        ->and($host->user->can('update', $other))->toBeFalse()
        ->and(userWithRole('user')->can('viewAny', Island::class))->toBeFalse()
        ->and(userWithRole('admin')->can('update', $other))->toBeTrue();
});

it('lets an admin run island CRUD through Filament', function () {
    $this->seed(CountrySeeder::class);
    $this->actingAs(userWithRole('super_admin'));
    $island = Island::factory()->create(['status' => 'pending']);

    Livewire::test(ListIslands::class)->assertOk()->assertCanSeeTableRecords([$island]);

    Livewire::test(CreateIsland::class)
        ->fillForm(['title.en' => 'Coral Key', 'listing_type' => 'sale', 'status' => 'draft', 'country_code' => 'PH'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Island::latest('id')->first()->getTranslation('title', 'en'))->toBe('Coral Key');

    Livewire::test(EditIsland::class, ['record' => $island->getRouteKey()])
        ->fillForm(['region' => 'Palawan'])
        ->call('save')
        ->assertHasNoFormErrors();

    // Status is changed only through the approve/reject/change-status actions, never by editing the form.
    expect($island->fresh()->region)->toBe('Palawan')->and($island->fresh()->status)->toBe('pending');
});

it('approves a pending island from the table', function () {
    $this->actingAs(userWithRole('admin'));
    $island = Island::factory()->create(['status' => 'pending']);

    Livewire::test(ListIslands::class)->callTableAction('approve', $island);

    expect($island->fresh()->status)->toBe('live');
});

it('renders every admin list page and the settings page', function (string $page) {
    $this->actingAs(userWithRole('super_admin'));

    Livewire::test($page)->assertOk();
})->with([ListHosts::class, ListUsers::class, ListEnquiries::class, ListCountries::class, ManageSite::class]);
