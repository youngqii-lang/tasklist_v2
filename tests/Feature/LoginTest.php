<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Division;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_app_heading(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('CereList');
        $response->assertSee('Masuk untuk melanjutkan');
        $response->assertSee('src="'.asset('images/logo.png').'"', false);
    }

    public function test_login_page_has_password_visibility_toggle(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-password-toggle="password"', false)
            ->assertSee('aria-label="Tampilkan password"', false);
    }

    public function test_guest_is_redirected_to_login_from_home(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_home_redirects_to_the_tasklist(): void
    {
        $account = Account::factory()->create();

        $this->actingAs($account)->get(route('home'))->assertRedirect(route('tasks.index'));
    }

    public function test_account_can_login_with_valid_username_and_password(): void
    {
        $account = Account::factory()->create(['username' => 'budi']);

        $response = $this->post(route('login.store'), [
            'username' => 'budi',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('tasks.index'));
        $this->assertAuthenticatedAs($account);
    }

    public function test_account_cannot_login_with_wrong_password(): void
    {
        Account::factory()->create(['username' => 'budi']);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'username' => 'budi',
            'password' => 'salah',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_sidebar_shows_role_and_division(): void
    {
        $account = Account::factory()
            ->for(Role::factory()->state(['name' => 'Manager']))
            ->for(Division::factory()->state(['name' => 'Keuangan']))
            ->create(['fullname' => 'Budi Santoso']);

        $this->actingAs($account)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Manager')
            ->assertSee('Keuangan');
    }

    public function test_sidebar_renders_for_account_without_division(): void
    {
        $account = Account::factory()->withoutDivision()->create();

        $this->actingAs($account)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Tanpa Divisi');
    }

    public function test_sidebar_shows_navigation_and_active_account(): void
    {
        $account = Account::factory()->create(['username' => 'budi']);

        $this->actingAs($account)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('href="'.route('tasks.index').'"', false)
            ->assertDontSee('Dashboard')
            ->assertSee('aria-current="page"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('src="'.asset('images/logo.png').'"', false)
            ->assertSee('Akun Aktif')
            ->assertSee('@budi');
    }

    public function test_account_can_logout(): void
    {
        $account = Account::factory()->create();

        $this->actingAs($account)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_seeded_default_manager_account_can_login(): void
    {
        $this->seed();

        $this->post(route('login.store'), [
            'username' => 'manager',
            'password' => 'password',
        ])->assertRedirect(route('tasks.index'));

        $manager = Account::where('username', 'manager')->first();

        $this->assertAuthenticatedAs($manager);
        $this->assertTrue($manager->isManager());
    }

    /**
     * Send a wrong password for the username the given number of times.
     */
    protected function failLogin(string $username, int $times): void
    {
        for ($attempt = 0; $attempt < $times; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), ['username' => $username, 'password' => 'salah']);
        }
    }

    public function test_five_failed_logins_lock_the_username_for_thirty_seconds(): void
    {
        $this->freezeTime();
        Account::factory()->create(['username' => 'budi']);

        $this->failLogin('budi', 4);

        $this->from(route('login'))->post(route('login.store'), ['username' => 'budi', 'password' => 'salah'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => 'Terlalu banyak percobaan login. Coba lagi dalam 30 detik.']);

        // Even the right password waits until the lockout ends.
        $this->from(route('login'))->post(route('login.store'), ['username' => 'budi', 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Coba lagi dalam', false)
            ->assertSee('wait: 30', false)
            ->assertSee('Tunggu 30 detik');

        $this->travel(31)->seconds();

        $this->post(route('login.store'), ['username' => 'budi', 'password' => 'password'])
            ->assertRedirect(route('tasks.index'));
        $this->assertAuthenticated();
    }

    public function test_the_lockout_only_applies_to_that_username(): void
    {
        Account::factory()->create(['username' => 'budi']);
        Account::factory()->create(['username' => 'sari']);

        $this->failLogin('budi', 5);

        $this->post(route('login.store'), ['username' => 'sari', 'password' => 'password'])
            ->assertRedirect(route('tasks.index'));
    }

    public function test_a_successful_login_clears_the_failed_attempts(): void
    {
        $account = Account::factory()->create(['username' => 'budi']);

        $this->failLogin('budi', 4);
        $this->post(route('login.store'), ['username' => 'budi', 'password' => 'password'])->assertRedirect(route('tasks.index'));
        $this->post(route('logout'));

        $this->failLogin('budi', 4);
        $this->post(route('login.store'), ['username' => 'budi', 'password' => 'password'])->assertRedirect(route('tasks.index'));
        $this->assertAuthenticatedAs($account);
    }

    public function test_register_route_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
