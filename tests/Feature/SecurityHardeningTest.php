<?php

use App\Exports\ArrayExport;
use App\Models\Island;
use App\Models\User;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('slows guessing per account and address without locking the account for everyone else', function () {
    User::factory()->create(['email' => 'victim@example.test', 'password' => 'the-right-password']);
    $try = fn (string $ip, string $password) => $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/login', ['email' => 'victim@example.test', 'password' => $password]);

    foreach (range(1, 5) as $i) {
        $try('10.0.0.1', 'wrong')->assertStatus(302);
    }
    $try('10.0.0.1', 'wrong')->assertStatus(429)->assertHeader('Retry-After');
    $try('10.0.0.2', 'the-right-password')->assertStatus(302);
    $this->assertAuthenticated();
});

it('asks for at least twelve characters', function () {
    $this->post('/register', ['name' => 'A', 'email' => 'a@example.test', 'password' => 'elevenchars', 'password_confirmation' => 'elevenchars'])->assertSessionHasErrors('password');
});

it('ends API tokens when the password changes and after thirty days', function () {
    $user = User::factory()->create();
    $user->createToken('phone');
    $user->update(['password' => 'a-brand-new-password']);

    expect($user->tokens()->count())->toBe(0)->and(config('sanctum.expiration'))->toBe(43200);
});

it('removes camera data from uploaded photos', function () {
    $path = tempnam(sys_get_temp_dir(), 'exif').'.jpg';
    imagejpeg(imagecreatetruecolor(600, 400), $path);
    $jpeg = File::get($path);
    $secret = "Exif\0\0SECRET-GPS";
    File::put($path, substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($secret) + 2).$secret.substr($jpeg, 2));
    expect(File::get($path))->toContain('SECRET-GPS');

    $island = Island::factory()->create();
    $media = $island->addMedia(new UploadedFile($path, 'gps.jpg', null, null, true))->toMediaCollection('photos');

    expect(File::get($media->getPath()))->not->toContain('SECRET-GPS')->and(getimagesize($media->getPath())[0])->toBe(600);
});

it('defuses spreadsheet formulas in exports but keeps numbers', function () {
    $rows = (new ArrayExport(['a'], [['=HYPERLINK("x")', '@cmd', -77.5, '-12.5', 'Coral Key']]))->array();

    expect($rows[0])->toBe(["'=HYPERLINK(\"x\")", "'@cmd", -77.5, '-12.5', 'Coral Key']);
});

it('sends the enforced content policy and hides the PHP version', function () {
    $response = $this->get('/')->assertOk();

    expect($response->headers->get('Content-Security-Policy'))->toContain("object-src 'none'")->and($response->headers->has('X-Powered-By'))->toBeFalse();
});

it('never passes a whole request into a model, so extra fields cannot be injected', function () {
    foreach (File::allFiles(app_path()) as $file) {
        expect(preg_match('/(create|update|fill|forceFill)\(\s*\$request->(all|input|post)\(\)/', $file->getContents()))->toBe(0, $file->getRelativePathname());
    }
});

it('enforces a content policy that only allows listed script sources', function () {
    $policy = $this->get('/')->assertOk()->headers->get('Content-Security-Policy');

    expect($policy)->toContain("script-src 'self'")->toContain("form-action 'self'")->toContain('report-uri /csp-report')
        ->not->toContain('script-src *');
});
