<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CinemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_film_separate_editorial_reviews_from_reader_contributions(): void
    {
        $editor = User::factory()->create(['role' => 'admin']);
        $reader = User::factory()->create();

        $this->actingAs($editor)->postJson('/entries/3', ['review' => 'Editorial review'])->assertOk();
        $this->actingAs($reader)->postJson('/entries/3', ['review' => 'Reader review'])->assertOk();
        $this->post('/logout')->assertRedirect('/');

        foreach (['/', '/films/3'] as $path) {
            $this->get($path)->assertOk()->assertViewHas('state', fn (array $state): bool => $state['editorial']->pluck('body')->all() === ['Editorial review']
                && $state['community']->pluck('body')->all() === ['Reader review']
            );
        }
    }

    public function test_registration_login_and_logout(): void
    {
        $credentials = ['email' => 'member@example.org', 'password' => 'secure-demo-password'];
        $this->post('/register', $credentials + ['name' => 'سارا', 'password_confirmation' => $credentials['password'], 'role' => 'admin'])->assertRedirect('/');
        $this->assertDatabaseHas('users', ['role' => 'member']);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->post('/login', ['password' => 'wrong'] + $credentials)->assertSessionHasErrors('email');
        $this->post('/login', $credentials)->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_private_library_and_public_reviews(): void
    {
        $this->get('/library')->assertRedirect('/login');
        $this->postJson('/entries/0', ['saved' => true])->assertUnauthorized();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->postJson('/entries/0', ['saved' => true])->assertOk();
        $this->postJson('/entries/0', ['rating' => 4.3])->assertUnprocessable();
        $this->postJson('/entries/0', ['rating' => 4.5])->assertOk();
        $this->assertDatabaseHas('entries', ['user_id' => $user->id, 'saved' => false, 'rating' => 4.5]);
        $this->postJson('/entries/0', ['review' => 'excellent'])->assertOk();
        $this->post('/lists', ['title' => 'SecretList', 'films' => [0, 2]])->assertRedirect();
        $this->get('/library')->assertOk()->assertSee('SecretList');
        $this->actingAs($other)->get('/members/'.$user->id)->assertOk()->assertSee('excellent')->assertDontSee('SecretList');
        $this->post('/follow/'.$user->id, ['follow' => 1])->assertRedirect();
        $this->get('/')->assertOk()->assertSee('excellent');
        $this->post('/lists', ['key' => 1, 'title' => 'stolen', 'films' => [1]])->assertNotFound();
        $this->delete('/lists/1')->assertNotFound();
        $this->actingAs($user)->post('/lists', ['key' => 1, 'title' => 'updated', 'films' => [2]])->assertRedirect();
        $this->assertDatabaseHas('playlists', ['id' => 1, 'title' => 'updated', 'films' => '[2]']);
        $this->actingAs($other);
        $this->postJson('/entries/0', ['watched' => null])->assertOk();
        $this->assertDatabaseHas('entries', ['user_id' => $user->id, 'review' => 'excellent']);
        $this->get('/films/12')->assertNotFound();
    }

    public function test_staff_permissions(): void
    {
        $member = User::factory()->create();
        $mod = User::factory()->create(['role' => 'moderator']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($member)->get('/staff')->assertForbidden();
        $this->postJson('/entries/1', ['review' => 'test'])->assertOk();
        $this->delete('/reviews/'.$member->id.'/1')->assertForbidden();
        $this->actingAs($mod)->get('/staff')->assertOk()->assertDontSee($member->email);
        $this->post('/roles/'.$member->id, ['role' => 'admin'])->assertForbidden();
        $this->delete('/reviews/'.$member->id.'/1')->assertRedirect();
        $this->assertDatabaseHas('entries', ['review' => null]);
        $this->actingAs($admin)->get('/staff')->assertOk()->assertSee($member->email);
        $this->post('/roles/'.$member->id, ['role' => 'moderator'])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $member->id, 'role' => 'moderator']);
        $this->post('/roles/'.$admin->id, ['role' => 'member'])->assertForbidden();
    }
}
