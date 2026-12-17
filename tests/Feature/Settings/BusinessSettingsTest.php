<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BusinessSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAADElEQVQImWNgYGAAAAAEAAGjChXjAAAAAElFTkSuQmCC';

    private const JPEG_BASE64 = '/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gNTAK/9sAQwAQCwwODAoQDg0OEhEQExgoGhgWFhgxIyUdKDozPTw5Mzg3QEhcTkBEV0U3OFBtUVdfYmdoZz5NcXlwZHhcZWdj/9sAQwEREhIYFRgvGhovY0I4QmNjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2NjY2Nj/8AAEQgAAQABAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A8/ooooA//9k=';

    private FilesystemAdapter $disk;

    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Keep the fake disk in a property: it has the assert methods used below.
        $this->disk = Storage::fake('public');
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            @unlink($path);
        }

        parent::tearDown();
    }

    /**
     * A real uploaded file. Laravel's fake files take their type from the file name,
     * but a browser upload is checked on its real content, so these tests use real files.
     */
    private function makeUpload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, $content);
        $this->temporaryFiles[] = $path;

        return new UploadedFile($path, $name, null, null, true);
    }

    /**
     * A real PNG, padded with zero bytes up to the wanted size.
     */
    private function pngFile(string $name = 'my-logo.png', int $bytes = 0): UploadedFile
    {
        $content = base64_decode(self::PNG_BASE64);

        if ($bytes > strlen($content)) {
            $content .= str_repeat("\0", $bytes - strlen($content));
        }

        return $this->makeUpload($name, $content);
    }

    private function jpegFile(string $name = 'my-logo.jpg'): UploadedFile
    {
        return $this->makeUpload($name, base64_decode(self::JPEG_BASE64));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'business_name' => 'Studio Nova',
            'business_address' => "12 Example Street\nSpringfield",
            'payment_notes' => 'Bank transfer to the fictional account 000-000.',
        ], $overrides);
    }

    public function test_guests_cannot_open_or_save_the_settings(): void
    {
        $this->get(route('settings.edit'))->assertRedirect(route('login'));
        $this->put(route('settings.update'), $this->validData())->assertRedirect(route('login'));
    }

    public function test_the_settings_page_shows_the_form(): void
    {
        $user = User::factory()->create(['business_name' => 'Studio Nova']);

        $this->actingAs($user)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('value="Studio Nova"', false)
            ->assertSee('name="logo"', false)
            ->assertDontSee('Remove logo');
    }

    public function test_the_settings_page_has_a_logout_button_for_phones(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('settings.edit'))
            ->assertSee('settings-logout', false)
            ->assertSee('d-lg-none', false);
    }

    public function test_a_user_can_update_the_business_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.update'), $this->validData())
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('success');

        $user->refresh();

        $this->assertSame('Studio Nova', $user->business_name);
        $this->assertSame("12 Example Street\nSpringfield", $user->business_address);
        $this->assertSame('Bank transfer to the fictional account 000-000.', $user->payment_notes);
    }

    public function test_empty_fields_clear_the_profile(): void
    {
        $user = User::factory()->create(['business_name' => 'Old Name']);

        $this->actingAs($user)->put(route('settings.update'), [
            'business_name' => '',
            'business_address' => '',
            'payment_notes' => '',
        ])->assertRedirect(route('settings.edit'));

        $this->assertNull($user->fresh()->business_name);
        $this->assertSame($user->name, $user->fresh()->displayName());
    }

    public function test_fields_that_are_not_part_of_the_form_cannot_be_changed(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);
        $other = User::factory()->create();

        $this->actingAs($user)->put(route('settings.update'), $this->validData([
            'name' => 'Hacker',
            'email' => 'hacker@example.com',
            'is_demo' => '1',
            'next_invoice_number' => '900',
            'user_id' => $other->id,
            'id' => $other->id,
        ]));

        $user->refresh();

        $this->assertSame('jane@example.com', $user->email);
        $this->assertNotSame('Hacker', $user->name);
        $this->assertFalse($user->is_demo);
        $this->assertSame(1, $user->next_invoice_number);
        $this->assertNull($other->fresh()->business_name);
    }

    public function test_the_demo_account_can_change_the_business_profile(): void
    {
        $this->seed(DemoSeeder::class);
        $demo = User::where('is_demo', true)->firstOrFail();

        $this->actingAs($demo)
            ->put(route('settings.update'), $this->validData(['business_name' => 'Demo Studio']))
            ->assertRedirect(route('settings.edit'));

        $this->assertSame('Demo Studio', $demo->fresh()->business_name);
    }

    public function test_text_fields_have_a_maximum_length(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('settings.edit'))
            ->put(route('settings.update'), $this->validData([
                'business_name' => str_repeat('a', 256),
                'business_address' => str_repeat('a', 1001),
                'payment_notes' => str_repeat('a', 2001),
            ]))
            ->assertSessionHasErrors(['business_name', 'business_address', 'payment_notes']);
    }

    public function test_a_png_logo_is_stored_on_the_public_disk_with_a_random_name(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.update'), $this->validData(['logo' => $this->pngFile('my-logo.png')]))
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHasNoErrors();

        $path = $user->fresh()->logo_path;

        $this->assertNotNull($path);
        $this->assertStringStartsWith('logos/', $path);
        $this->assertStringEndsWith('.png', $path);
        $this->assertStringNotContainsString('my-logo', $path);
        $this->disk->assertExists($path);
    }

    public function test_a_jpg_logo_is_accepted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.update'), $this->validData(['logo' => $this->jpegFile()]))
            ->assertSessionHasNoErrors();

        $this->assertNotNull($user->fresh()->logo_path);
        $this->disk->assertExists($user->fresh()->logo_path);
    }

    public function test_a_logo_of_exactly_one_megabyte_is_accepted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('settings.update'), $this->validData(['logo' => $this->pngFile('big.png', 1024 * 1024)]))
            ->assertSessionHasNoErrors();

        $this->assertNotNull($user->fresh()->logo_path);
    }

    public function test_the_logo_is_shown_on_the_settings_page_with_a_remove_option(): void
    {
        $user = User::factory()->create(['logo_path' => 'logos/example.png']);

        $this->actingAs($user)
            ->get(route('settings.edit'))
            ->assertSee('storage/logos/example.png', false)
            ->assertSee('name="remove_logo"', false)
            ->assertSeeText('Remove logo');
    }

    public function test_replacing_the_logo_deletes_the_old_file(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('settings.update'), $this->validData(['logo' => $this->pngFile()]));
        $oldPath = $user->fresh()->logo_path;

        $this->actingAs($user)->put(route('settings.update'), $this->validData(['logo' => $this->jpegFile()]));
        $newPath = $user->fresh()->logo_path;

        $this->assertNotSame($oldPath, $newPath);
        $this->disk->assertMissing($oldPath);
        $this->disk->assertExists($newPath);
    }

    public function test_saving_without_a_new_file_keeps_the_current_logo(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('settings.update'), $this->validData(['logo' => $this->pngFile()]));
        $path = $user->fresh()->logo_path;

        $this->actingAs($user)->put(route('settings.update'), $this->validData(['business_name' => 'Renamed']));

        $this->assertSame($path, $user->fresh()->logo_path);
        $this->disk->assertExists($path);
    }

    public function test_the_logo_can_be_removed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('settings.update'), $this->validData(['logo' => $this->pngFile()]));
        $path = $user->fresh()->logo_path;

        $this->actingAs($user)
            ->put(route('settings.update'), $this->validData(['remove_logo' => '1']))
            ->assertRedirect(route('settings.edit'));

        $this->assertNull($user->fresh()->logo_path);
        $this->disk->assertMissing($path);
    }

    public function test_a_new_file_wins_when_remove_logo_is_also_checked(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('settings.update'), $this->validData([
            'logo' => $this->pngFile(),
            'remove_logo' => '1',
        ]));

        $this->assertNotNull($user->fresh()->logo_path);
    }

    public function test_changing_the_logo_never_touches_another_users_logo(): void
    {
        $other = User::factory()->create();
        $this->actingAs($other)->put(route('settings.update'), $this->validData(['logo' => $this->pngFile()]));
        $otherPath = $other->fresh()->logo_path;

        $user = User::factory()->create();
        $this->actingAs($user)->put(route('settings.update'), $this->validData(['logo' => $this->jpegFile()]));
        $this->actingAs($user)->put(route('settings.update'), $this->validData(['remove_logo' => '1']));

        $this->assertSame($otherPath, $other->fresh()->logo_path);
        $this->disk->assertExists($otherPath);
    }

    public function test_a_file_that_is_not_an_image_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('settings.edit'))
            ->put(route('settings.update'), $this->validData([
                'logo' => $this->makeUpload('notes.pdf', "%PDF-1.4\nnot an image"),
            ]))
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHasErrors(['logo' => 'The logo must be a JPG or PNG image.']);

        $this->assertNull($user->fresh()->logo_path);
        $this->assertSame([], $this->disk->allFiles());
    }

    public function test_a_text_file_renamed_to_png_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('settings.edit'))
            ->put(route('settings.update'), $this->validData([
                'logo' => $this->makeUpload('logo.png', 'just some text'),
            ]))
            ->assertSessionHasErrors('logo');
    }

    public function test_an_svg_logo_is_rejected(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        $this->actingAs(User::factory()->create())
            ->from(route('settings.edit'))
            ->put(route('settings.update'), $this->validData([
                'logo' => $this->makeUpload('logo.svg', $svg),
            ]))
            ->assertSessionHasErrors('logo');

        // The same content with a .png name is refused too: the real content is checked.
        $this->actingAs(User::factory()->create())
            ->from(route('settings.edit'))
            ->put(route('settings.update'), $this->validData([
                'logo' => $this->makeUpload('logo.png', $svg),
            ]))
            ->assertSessionHasErrors('logo');

        $this->assertSame([], $this->disk->allFiles());
    }

    public function test_a_logo_larger_than_one_megabyte_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('settings.edit'))
            ->put(route('settings.update'), $this->validData([
                'logo' => $this->pngFile('huge.png', 1024 * 1024 + 1024),
            ]))
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHasErrors(['logo' => 'The logo must not be larger than 1 MB.']);

        $this->assertNull($user->fresh()->logo_path);
        $this->assertSame([], $this->disk->allFiles());
    }

    public function test_a_failed_upload_keeps_the_old_logo_and_the_typed_text(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('settings.update'), $this->validData(['logo' => $this->pngFile()]));
        $path = $user->fresh()->logo_path;

        $this->actingAs($user)
            ->from(route('settings.edit'))
            ->put(route('settings.update'), $this->validData([
                'business_name' => 'Typed Name',
                'logo' => $this->makeUpload('bad.pdf', '%PDF'),
            ]))
            ->assertSessionHasErrors('logo');

        $this->assertSame($path, $user->fresh()->logo_path);
        $this->disk->assertExists($path);

        $this->followingRedirects()
            ->actingAs($user)
            ->from(route('settings.edit'))
            ->put(route('settings.update'), $this->validData([
                'business_name' => 'Typed Name',
                'logo' => $this->makeUpload('bad.pdf', '%PDF'),
            ]))
            ->assertSee('value="Typed Name"', false);
    }
}
