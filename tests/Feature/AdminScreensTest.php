<?php

use App\Actions\Islands\UndoStatus;
use App\Models\BuyerAlert;
use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\PriceProposal;
use App\Models\Task;
use App\Models\User;
use App\Support\ErrorLog;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['mail.default' => 'array']);
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('super_admin');
    $this->actingAs($this->admin);
    $island = Island::first() ?? Island::factory()->create();
    $host = $island->host ?? Host::factory()->create();
    $enquiry = Enquiry::first() ?? Enquiry::factory()->create(['island_id' => $island->id]);
    $deal = Deal::create(['island_id' => $island->id, 'host_id' => $host->id, 'enquiry_id' => $enquiry->id, 'buyer_name' => 'Sam', 'buyer_email' => 'sam@example.test', 'stage' => 'closed', 'currency' => 'USD', 'sale_value' => 1000, 'commission_percent' => 5]);
    Task::create(['title' => 'Call', 'due_on' => now(), 'deal_id' => $deal->id]);
    BuyerAlert::create(['name' => 'Sam', 'email' => 'sam@example.test']);
    PriceProposal::create(['island_id' => $island->id, 'host_id' => $host->id, 'new_price' => 10, 'currency' => 'USD']);
    MailMessage::create(['host_id' => $host->id, 'direction' => 'in', 'email' => 'sam@example.test', 'subject' => 'Hi', 'body' => 'Hello', 'sent_at' => now()]);
});

it('opens every admin screen and every button on the first row without an error', function () {
    $problems = [];
    $opened = 0;
    $this->get('/admin')->assertOk();
    $this->get('/admin/manage-site')->assertOk();
    foreach (Filament::getPanel('admin')->getResources() as $resource) {
        foreach (array_keys($resource::getPages()) as $name) {
            $record = in_array($name, ['edit', 'view'], true) ? $resource::getEloquentQuery()->first() : null;
            if (in_array($name, ['edit', 'view'], true) && ! $record) {
                continue;
            }
            $response = $this->get($resource::getUrl($name, $record ? ['record' => $record] : []));
            if ($response->status() !== 200 && ! ($name === 'create' && $response->status() === 403)) {
                $problems[] = class_basename($resource)." {$name}: HTTP {$response->status()}";
            }
        }
        $page = $resource::getPages()['index']->getPage();
        // The buttons above the list.
        config(['mail.mailers.smtp.password' => null]);
        $this->actingAs($this->admin);
        $headers = collect((fn () => $this->getHeaderActions())->call(Livewire::test($page)->instance()))
            ->flatMap(fn ($header) => $header instanceof Filament\Actions\ActionGroup ? array_values($header->getFlatActions()) : [$header]);
        foreach ($headers as $header) {
            if (! $header instanceof Filament\Actions\Action || $header->isHidden() || $header->getUrl()) {
                continue;
            }
            try {
                Livewire::test($page)->mountAction($header->getName())->assertOk();
                fwrite(STDERR, 'HEADER '.$header->getName()."\n");
                $opened++;
            } catch (Throwable $e) {
                $problems[] = class_basename($resource)." header {$header->getName()}: ".get_class($e).' '.str($e->getMessage())->limit(160);
            }
        }
        $record = $resource::getEloquentQuery()->first();
        $table = Livewire::test($page)->instance()->getTable();
        if (! $record) {
            continue;
        }
        foreach ($table->getFlatActions() as $action) {
            $name = $action->getName();
            try {
                // Buttons that open a window open it; the others do their work, in this throwaway database.
                $this->actingAs($this->admin);
                if (! $record = $resource::getEloquentQuery()->first()) {
                    break;
                }
                $component = Livewire::test($page);
                $row = $component->instance()->getTable()->getAction($name);
                if (! $row || $row->record($record)->isHidden() || $row->getUrl()) {
                    continue;
                }
                $component->mountTableAction($name, $record)->assertOk();
                $opened++;
            } catch (Throwable $e) {
                $problems[] = class_basename($resource)." button {$name}: ".get_class($e).' '.str($e->getMessage())->limit(160);
            }
        }
    }
    expect($problems)->toBe([])->and($opened)->toBeGreaterThan(30);
});

it('puts back the last hide, and records errors for the morning email', function () {
    $island = Island::factory()->create(['status' => 'live']);
    app(UndoStatus::class)->remember([$island]);
    $island->update(['status' => 'paused']);
    expect(app(UndoStatus::class)->undo())->toBe(1)->and($island->fresh()->status)->toBe('live');

    ErrorLog::take();
    report(new RuntimeException('visitor text'));
    $errors = ErrorLog::take();
    expect(array_keys($errors)[0])->toStartWith('RuntimeException at')->not->toContain('visitor text');
});
