<?php

use App\Livewire\Finance\Analysis;
use App\Livewire\Finance\Categories;
use App\Livewire\Finance\Dashboard;
use App\Livewire\Finance\SavingsGoals;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('registers finance pages under their established Livewire names', function () {
    foreach ([
        Dashboard::class => 'dashboard',
        Analysis::class => 'analysis',
        Categories::class => 'categories',
        SavingsGoals::class => 'savings-goals',
    ] as $component => $name) {
        expect(app('livewire.finder')->normalizeName($component))->toBe($name);
    }
});

it('shows how much of the monthly budget remains after expenses', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $category = Category::create(['name' => 'Makan', 'type' => 'expense']);
    $account = Account::create(['name' => 'Dompet', 'type' => 'cash']);
    Budget::create(['category_id' => $category->id, 'amount' => 400_000, 'month' => now()->month, 'year' => now()->year]);
    Transaction::create(['account_id' => $account->id, 'category_id' => $category->id, 'type' => 'expense', 'amount' => 400_000, 'date' => today()]);
    DB::table('monthly_budget_limits')->insert([
        'user_id' => $user->id, 'month' => now()->month, 'year' => now()->year,
        'amount' => 1_000_000, 'created_at' => now(), 'updated_at' => now(),
    ]);

    Livewire::test(Dashboard::class)
        ->assertOk()
        ->assertSee('Sisa budget yang boleh dipakai')
        ->assertSee('IDR 600.000')
        ->assertSee('data-balance-value>IDR 600.000</span>', false)
        ->assertSee('data-fit-amount class="mt-1 text-xs">Sudah dipakai: <span data-balance-value>IDR 400.000</span>', false)
        ->assertDontSee('data-balance-value data-fit-amount class="mt-1 text-xs">Sisa budget', false);
});

it('applies the selected text color to the dashboard budget summary', function () {
    expect(file_get_contents(resource_path('css/features/finance.css')))
        ->toContain('html[data-text-color] .dashboard-budget-card { color: var(--user-text-color); }');
});

it('shows no unallocated amount before a monthly budget is configured', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(Dashboard::class)
        ->assertOk()
        ->assertDontSee('Sisa budget yang boleh dipakai');
});

it('uses the adaptive text color for the empty recent transactions state', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('<li class="p-3 text-sm text-dark/60">'.__('ui.no_transactions').'</li>', false);
});

it('embeds an owner-scoped finance snapshot for offline use', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    Account::create(['name' => 'Dompet offline', 'type' => 'cash', 'opening_balance' => 25_000]);
    $other = User::factory()->create();
    $this->actingAs($other);
    Account::create(['name' => 'Rahasia orang lain', 'type' => 'cash']);
    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee(asset('app/sound/mascot/cat001.mp3'), false)
        ->assertSee('"name":"Dompet offline"', false)
        ->assertDontSee('"name":"Rahasia orang lain"', false)
        ->assertSee('"summary"', false);
});

it('provides five bottom navigation destinations and dashboard shortcuts for chat and categories', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-bottom-nav-item="0"', false)
        ->assertSee('data-bottom-nav-item="4"', false)
        ->assertSee('data-bottom-nav-route="dashboard"', false)
        ->assertSee('data-bottom-nav-route="profile"', false)
        ->assertSee('x-persist="bottom-navigation"', false)
        ->assertSee('wire:transition.navigate', false)
        ->assertSee('data-bottom-nav-route="dashboard" aria-current="page"', false)
        ->assertDontSee('data-bottom-nav-item="5"', false)
        ->assertDontSee('data-bottom-nav-route="chat"', false)
        ->assertDontSee('data-bottom-nav-route="categories"', false)
        ->assertSee(route('chat'), false)
        ->assertSee(route('categories'), false);

    $this->get(route('profile'))
        ->assertOk()
        ->assertSee('x-persist="bottom-navigation"', false)
        ->assertSee('data-bottom-nav-route="profile" aria-current="page"', false);
});

it('shows the account avatar and balance visibility control in the dashboard header', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('profile'), false)
        ->assertSee('data-balance-toggle', false)
        ->assertSee('data-balance-value', false)
        ->assertSee('IDR 0')
        ->assertSee('data-hide-label="Sembunyikan saldo"', false)
        ->assertSee('data-show-label="Tampilkan saldo"', false);
});

it('renders the shared custom confirmation dialog in the app layout', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-confirm-modal', false)
        ->assertSee('role="alertdialog"', false)
        ->assertSee(__('ui.confirmation'))
        ->assertSee(__('ui.confirm'));
});

it('shows a closable PWA install prompt above the bottom navigation', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('id="pwa-install-prompt"', false)
        ->assertSee('bg-mint p-1 text-ink shadow-lg', false)
        ->assertSee('bg-main px-4 py-2 text-xs font-medium text-on-main', false)
        ->assertSee('hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink', false)
        ->assertSee('hover:bg-light focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink', false)
        ->assertSee('id="pwa-install-button"', false)
        ->assertSee('id="pwa-install-dismiss"', false)
        ->assertSee('x-persist="pwa-install-prompt"', false)
        ->assertSee('data-install-help', false);
});

it('limits the PWA install prompt to uninstalled apps and the active session', function () {
    $offlineScript = file_get_contents(public_path('offline.js'));
    $navigationStyles = file_get_contents(resource_path('css/layouts/navigation.css'));
    $screenStyles = file_get_contents(resource_path('css/layouts/screen.css'));

    expect($offlineScript)
        ->toContain("window.addEventListener('beforeinstallprompt'")
        ->toContain('installPrompt = event;')
        ->toContain('await pendingPrompt.prompt()')
        ->toContain("toggle('hidden', installed || isInstallPromptDismissed() || !installPrompt)")
        ->toContain('openInstallHelp(installButton)')
        ->toContain("['standalone', 'minimal-ui', 'fullscreen']")
        ->toContain("sessionStorage.setItem(installDismissalKey, '1')")
        ->toContain('sessionStorage.removeItem(installDismissalKey)')
        ->toContain("getAttribute('wire:click') === 'logout'");

    expect($navigationStyles)
        ->toContain('#pwa-install-prompt {')
        ->toContain('view-transition-name: app-pwa-install-prompt;');

    expect($screenStyles)
        ->toContain('::view-transition-new(app-pwa-install-prompt)')
        ->toContain('animation: none !important;');
});
