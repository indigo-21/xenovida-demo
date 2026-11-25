<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_with_theme_assets(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('theme/css/styles.css', false)
            ->assertSee('theme/js/main.js', false)
            ->assertSee('id="mealGrid"', false);
    }

    public function test_athletes_page_renders_with_calculator_script(): void
    {
        $this->get(route('athletes'))
            ->assertOk()
            ->assertSee('id="proteinForm"', false)
            ->assertSee('theme/js/athletes.js', false);
    }

    public function test_my_account_menu_item_points_to_the_login_page(): void
    {
        foreach ([route('home'), route('athletes')] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSeeInOrder(['class="nav-link', 'href="'.route('login').'"', 'My Account'], false);
        }
    }

    public function test_navigation_marks_the_current_page_active(): void
    {
        $this->get(route('athletes'))
            ->assertSee('aria-current="page"', false);
    }

    public function test_login_page_keeps_the_existing_authentication_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('action="'.route('login').'"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('name="_token"', false)
            ->assertSee(route('password.request'), false);
    }

    public function test_login_shows_validation_errors_and_still_redirects_to_dashboard(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_authenticated_app_loads_the_theme_bridge_stylesheet(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('theme/css/app.css', false);
    }

    public function test_theme_assets_are_published_under_public(): void
    {
        foreach (['css/styles.css', 'css/app.css', 'js/common.js', 'js/main.js', 'js/athletes.js'] as $file) {
            $this->assertFileExists(public_path('theme/'.$file));
        }
    }
}
