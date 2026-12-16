<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jane Freelancer',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_the_registration_page_is_shown_to_guests(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSeeText('Create your account')
            ->assertSee('name="_token"', false);
    }

    public function test_a_logged_in_user_is_sent_to_the_dashboard_instead_of_the_registration_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('register'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_a_user_can_register(): void
    {
        $response = $this->post(route('register'), $this->validData());

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'jane@example.com')->firstOrFail();

        $this->assertSame('Jane Freelancer', $user->name);
        $this->assertNotSame('password123', $user->password);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertFalse($user->is_demo);
        $this->assertSame(1, $user->next_invoice_number);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidRegistrationData(): array
    {
        return [
            'missing name' => [['name' => ''], 'name'],
            'name too long' => [['name' => str_repeat('a', 256)], 'name'],
            'missing email' => [['email' => ''], 'email'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'missing password' => [['password' => '', 'password_confirmation' => ''], 'password'],
            'password too short' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
            'password confirmation does not match' => [['password_confirmation' => 'different123'], 'password'],
        ];
    }

    /**
     * @param  array<string, string>  $overrides
     */
    #[DataProvider('invalidRegistrationData')]
    public function test_registration_fails_with_invalid_data(array $overrides, string $errorField): void
    {
        $response = $this->from(route('register'))
            ->post(route('register'), $this->validData($overrides));

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors($errorField);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_fails_when_the_email_is_already_used(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $this->from(route('register'))
            ->post(route('register'), $this->validData())
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_server_controlled_fields_cannot_be_set_from_the_register_form(): void
    {
        $this->post(route('register'), $this->validData([
            'is_demo' => '1',
            'next_invoice_number' => '500',
            'business_name' => 'Injected Business',
        ]));

        $user = User::where('email', 'jane@example.com')->firstOrFail();

        $this->assertFalse($user->is_demo);
        $this->assertSame(1, $user->next_invoice_number);
        $this->assertNull($user->business_name);
    }
}
