<?php

namespace Tests\Feature\Invoices;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoicePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoicePdfTest extends TestCase
{
    use BuildsInvoiceData;
    use RefreshDatabase;

    private User $user;

    private Client $client;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->user = User::factory()->create([
            'name' => 'Alex Morgan',
            'business_name' => 'Morgan Digital Studio',
            'business_address' => "12 Example Street\nAustin, TX",
            'payment_notes' => 'Pay by bank transfer.',
        ]);

        $this->client = Client::factory()->for($this->user)->create([
            'name' => 'Jamie Lee',
            'company' => 'Acme Co',
            'email' => 'jamie@example.com',
            'address' => "99 Sample Road\nDallas, TX",
        ]);

        // Stage 2 case: subtotal 10000, discount 1000, tax 743, total 9743.
        $this->invoice = $this->createInvoiceAs($this->user, $this->client);
    }

    /**
     * The HTML that DomPDF is given for an invoice.
     */
    private function html(Invoice $invoice): string
    {
        return app(InvoicePdf::class)->html($invoice->fresh());
    }

    private function setLogo(string $contents, string $path = 'logos/test-logo.png'): void
    {
        Storage::disk('public')->put($path, $contents);

        $this->user->forceFill(['logo_path' => $path])->save();
    }

    /**
     * Number of pages of a PDF (each page object is "/Type /Page", the page tree is "/Type /Pages").
     */
    private function pageCount(string $pdf): int
    {
        return preg_match_all('#/Type\s*/Page(?![a-z])#', $pdf);
    }

    // ---- The download ----

    public function test_the_owner_gets_a_pdf_named_after_the_invoice_number(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('invoices.pdf', $this->invoice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('INV-0001.pdf', $response->headers->get('Content-Disposition'));

        $pdf = $response->getContent();

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('%%EOF', substr($pdf, -32));
    }

    public function test_the_pdf_is_a4_portrait(): void
    {
        $pdf = $this->actingAs($this->user)->get(route('invoices.pdf', $this->invoice))->getContent();

        $this->assertMatchesRegularExpression('#/MediaBox\s*\[\s*0(\.0+)?\s+0(\.0+)?\s+595\.2\d*\s+841\.8\d*\s*\]#', $pdf);
    }

    public function test_a_paid_invoice_can_be_downloaded_too(): void
    {
        $this->actingAs($this->user)->post(route('invoices.mark-paid', $this->invoice));

        $this->actingAs($this->user)
            ->get(route('invoices.pdf', $this->invoice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_another_user_cannot_download_the_pdf(): void
    {
        $other = User::factory()->create();

        $response = $this->actingAs($other)
            ->get(route('invoices.pdf', $this->invoice))
            ->assertForbidden();

        $this->assertStringNotContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $this->assertStringNotContainsString('%PDF', $response->getContent());
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->app['auth']->forgetGuards();

        $this->get(route('invoices.pdf', $this->invoice))->assertRedirect(route('login'));
    }

    public function test_an_invoice_that_does_not_exist_gives_not_found(): void
    {
        $this->actingAs($this->user)->get(route('invoices.pdf', 99999))->assertNotFound();
    }

    public function test_the_pdf_route_only_accepts_get(): void
    {
        $this->actingAs($this->user)->post(route('invoices.pdf', $this->invoice))->assertStatus(405);
    }

    public function test_the_file_name_only_has_safe_characters(): void
    {
        $service = new InvoicePdf;

        $this->assertSame('INV-0001.pdf', $service->filename($this->invoice));
        $this->assertSame('INV-12345.pdf', $service->filename((new Invoice)->forceFill(['number' => 'INV-12345'])));
        $this->assertSame('INV-..-x.pdf', $service->filename((new Invoice)->forceFill(['number' => 'INV-../x'])));
        $this->assertSame('invoice.pdf', $service->filename(new Invoice));
    }

    // ---- The details page ----

    public function test_the_details_page_has_one_primary_button_and_it_is_download_pdf(): void
    {
        $html = $this->actingAs($this->user)
            ->get(route('invoices.show', $this->invoice))
            ->assertOk()
            ->assertSeeText('Download PDF')
            ->getContent();

        // The confirmation buttons inside the (closed) modals are not part of what the user sees on the page.
        $visible = preg_replace('#<div class="modal fade".*?</form>#s', '', $html);

        $this->assertSame(1, substr_count($visible, 'class="btn btn-primary"'));
        $this->assertMatchesRegularExpression(
            '#<a href="' . preg_quote(route('invoices.pdf', $this->invoice), '#') . '" class="btn btn-primary"[^>]*>Download PDF</a>#',
            $visible,
        );
    }

    public function test_a_paid_invoice_page_still_has_the_download_button(): void
    {
        $this->actingAs($this->user)->post(route('invoices.mark-paid', $this->invoice));

        $this->actingAs($this->user)
            ->get(route('invoices.show', $this->invoice))
            ->assertSee('<a href="' . route('invoices.pdf', $this->invoice) . '" class="btn btn-primary"', false)
            ->assertSeeText('Download PDF');
    }

    // ---- What is on the page ----

    public function test_the_pdf_shows_the_same_numbers_as_the_screen(): void
    {
        $html = $this->html($this->invoice);

        // Subtotal, discount (10%), tax (8.25%) and total, as saved on the invoice.
        $this->assertStringContainsString('$100.00', $html);
        $this->assertStringContainsString('Discount (10%)', $html);
        $this->assertStringContainsString('$10.00', $html);
        $this->assertStringContainsString('Tax (8.25%)', $html);
        $this->assertStringContainsString('$7.43', $html);
        $this->assertStringContainsString('$97.43', $html);

        // And the screen shows the same.
        $this->actingAs($this->user)
            ->get(route('invoices.show', $this->invoice))
            ->assertSeeText('$97.43')
            ->assertSeeText('$7.43')
            ->assertSeeText('$10.00');
    }

    public function test_the_pdf_uses_the_saved_amounts_and_does_not_calculate_again(): void
    {
        // If the PDF calculated again it would show 9743. It must show what was saved.
        Invoice::query()->whereKey($this->invoice->id)->update(['total' => 123456]);

        $html = $this->html($this->invoice);

        $this->assertStringContainsString('$1,234.56', $html);
        $this->assertStringNotContainsString('$97.43', $html);
    }

    public function test_the_pdf_has_all_the_parts_of_the_invoice(): void
    {
        $html = $this->html($this->invoice);

        $this->assertStringContainsString('INVOICE', $html);
        $this->assertStringContainsString('INV-0001', $html);
        $this->assertStringContainsString('Dec 1, 2026', $html);
        $this->assertStringContainsString('Dec 15, 2026', $html);

        // Business (top left) and client, from the copy saved on the invoice.
        $this->assertStringContainsString('Morgan Digital Studio', $html);
        // Line breaks are <br>. Spaces around it do not matter in HTML (and an editor may reformat the template).
        $this->assertMatchesRegularExpression('#12 Example Street\s*<br>\s*Austin, TX#', $html);
        $this->assertStringContainsString('Acme Co', $html);
        $this->assertStringContainsString('jamie@example.com', $html);
        $this->assertMatchesRegularExpression('#99 Sample Road\s*<br>\s*Dallas, TX#', $html);

        // Items table.
        $this->assertStringContainsString('Description', $html);
        $this->assertStringContainsString('Qty', $html);
        $this->assertStringContainsString('Unit price', $html);
        $this->assertStringContainsString('Amount', $html);
        $this->assertStringContainsString('Website design', $html);

        // Notes and payment details.
        $this->assertStringContainsString('Thank you!', $html);
        $this->assertStringContainsString('Payment details', $html);
        $this->assertStringContainsString('Pay by bank transfer.', $html);
    }

    public function test_notes_and_payment_details_are_left_out_when_empty(): void
    {
        $this->user->forceFill(['payment_notes' => null])->save();
        $invoice = $this->createInvoiceAs($this->user, $this->client, ['notes' => '']);

        $html = $this->html($invoice);

        $this->assertStringNotContainsString('Payment details', $html);
        $this->assertStringNotContainsString('>Notes<', $html);
    }

    public function test_user_text_is_escaped_in_the_pdf(): void
    {
        $this->user->forceFill([
            'business_name' => '<b>Evil</b> & Co',
            'business_address' => '<script>alert(2)</script>',
            'payment_notes' => '<img src=x onerror=alert(3)>',
        ])->save();
        $this->client->update(['company' => '<i>Client</i>', 'email' => 'x@example.com']);

        $invoice = $this->createInvoiceAs($this->user, $this->client, [
            'items' => [['description' => '<script>alert(1)</script>', 'quantity' => '1', 'unit_price' => '5']],
            'notes' => '<u>note</u>',
        ]);

        $html = $this->html($invoice);

        foreach (['<script>', '<b>Evil', '<i>Client', '<u>note', '<img src=x'] as $raw) {
            $this->assertStringNotContainsString($raw, $html);
        }

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;Evil&lt;/b&gt; &amp; Co', $html);

        // And the PDF is still made.
        $this->actingAs($this->user)->get(route('invoices.pdf', $invoice))->assertOk();
    }

    public function test_the_template_only_uses_escaped_output_and_a_simple_design(): void
    {
        foreach (glob(resource_path('views/pdf/*.blade.php')) as $file) {
            $this->assertStringNotContainsString('{!!', file_get_contents($file), basename($file));
        }

        $html = $this->html($this->invoice);

        // DomPDF cannot do these, and the PDF design has no rounded corners and no shadows.
        foreach (['border-radius', 'box-shadow', 'display: flex', 'display: grid', 'var(--', 'bootstrap'] as $unsupported) {
            $this->assertStringNotContainsString($unsupported, $html);
        }

        $this->assertStringContainsString('DejaVu Sans', $html);
        $this->assertStringContainsString('margin: 40px', $html);
        $this->assertStringContainsString('page-break-inside: avoid', $html);
        $this->assertStringContainsString('display: table-header-group', $html);
        $this->assertSame(1, substr_count($html, '<thead>'));
    }

    // ---- The old invoice does not change ----

    public function test_changing_the_profile_or_client_does_not_change_an_old_invoice(): void
    {
        $before = $this->html($this->invoice);

        $this->user->forceFill([
            'business_name' => 'Brand New Studio',
            'business_address' => 'New Address 9',
            'payment_notes' => 'New bank details',
        ])->save();
        $this->client->update(['name' => 'Someone Else', 'company' => 'Other Company', 'address' => 'Other road']);

        $after = $this->html($this->invoice);

        $this->assertSame($before, $after);
        $this->assertStringNotContainsString('Brand New Studio', $after);
        $this->assertStringNotContainsString('Other Company', $after);
        $this->assertStringContainsString('Morgan Digital Studio', $after);
    }

    public function test_a_locked_paid_invoice_keeps_its_content_after_the_profile_changes(): void
    {
        $this->actingAs($this->user)->post(route('invoices.mark-paid', $this->invoice));

        $before = $this->html($this->invoice);

        $this->user->forceFill(['business_name' => 'Brand New Studio', 'payment_notes' => 'New bank details'])->save();

        $this->assertSame($before, $this->html($this->invoice));

        $this->actingAs($this->user)->get(route('invoices.pdf', $this->invoice))->assertOk();
    }

    // ---- Logo ----

    public function test_the_pdf_is_made_without_a_logo_when_the_profile_has_none(): void
    {
        $this->assertNull($this->user->fresh()->logo_path);

        $this->assertStringNotContainsString('<img', $this->html($this->invoice));

        $this->actingAs($this->user)
            ->get(route('invoices.pdf', $this->invoice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_the_pdf_is_made_without_a_logo_when_the_file_is_missing(): void
    {
        $this->user->forceFill(['logo_path' => 'logos/deleted-file.png'])->save();

        $this->assertStringNotContainsString('<img', $this->html($this->invoice));

        $response = $this->actingAs($this->user)->get(route('invoices.pdf', $this->invoice))->assertOk();

        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_the_logo_of_the_profile_is_put_on_the_pdf(): void
    {
        $file = UploadedFile::fake()->image('logo.png', 600, 300);
        $this->setLogo(file_get_contents($file->getRealPath()));

        $html = $this->html($this->invoice);

        // The picture is inside the page as a data URI (nothing is fetched), scaled down to fit 180 x 72.
        $this->assertStringContainsString('<img src="data:image/png;base64,', $html);
        $this->assertStringContainsString('width="144" height="72"', $html);

        $this->actingAs($this->user)
            ->get(route('invoices.pdf', $this->invoice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_a_small_logo_is_not_made_bigger(): void
    {
        $file = UploadedFile::fake()->image('logo.png', 60, 30);
        $this->setLogo(file_get_contents($file->getRealPath()));

        $this->assertStringContainsString('width="60" height="30"', $this->html($this->invoice));
    }

    public function test_a_jpg_logo_works_too(): void
    {
        $file = UploadedFile::fake()->image('logo.jpg', 200, 200);
        $this->setLogo(file_get_contents($file->getRealPath()), 'logos/test-logo.jpg');

        $this->assertStringContainsString('<img src="data:image/jpeg;base64,', $this->html($this->invoice));
    }

    public function test_a_logo_that_is_not_a_jpg_or_png_is_left_out(): void
    {
        $this->setLogo('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'logos/evil.png');

        $html = $this->html($this->invoice);

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<svg', $html);

        $this->actingAs($this->user)->get(route('invoices.pdf', $this->invoice))->assertOk();
    }

    public function test_the_pdf_never_uses_the_logo_of_another_user(): void
    {
        $other = User::factory()->create();
        // Keep the fake file in a variable: it is deleted as soon as the object is gone.
        $file = UploadedFile::fake()->image('o.png', 50, 50);
        Storage::disk('public')->put('logos/other.png', file_get_contents($file->getRealPath()));
        $other->forceFill(['logo_path' => 'logos/other.png'])->save();

        $this->assertStringNotContainsString('<img', $this->html($this->invoice));
    }

    // ---- Many lines ----

    public function test_an_invoice_with_thirty_lines_gets_more_than_one_page_with_every_line(): void
    {
        $items = [];
        foreach (range(1, 30) as $i) {
            $items[] = ['description' => "Service line {$i}", 'quantity' => '1', 'unit_price' => '10'];
        }

        $invoice = $this->createInvoiceAs($this->user, $this->client, [
            'items' => $items,
            'discount_percent' => '',
            'tax_percent' => '',
        ]);

        $html = $this->html($invoice);

        $this->assertSame(30, substr_count($html, 'Service line '));
        // 30 x $10.00 = $300.00. The summary shows the saved total.
        $this->assertStringContainsString('$300.00', $html);

        $response = $this->actingAs($this->user)->get(route('invoices.pdf', $invoice))->assertOk();

        $this->assertGreaterThanOrEqual(2, $this->pageCount($response->getContent()));
    }

    public function test_long_descriptions_do_not_break_the_pdf(): void
    {
        $invoice = $this->createInvoiceAs($this->user, $this->client, [
            'items' => [
                ['description' => str_repeat('Word ', 50), 'quantity' => '1', 'unit_price' => '10'],
                ['description' => str_repeat('x', 255), 'quantity' => '1', 'unit_price' => '10'],
                ['description' => "Line one\nLine two\nLine three", 'quantity' => '1', 'unit_price' => '10'],
            ],
        ]);

        $this->assertMatchesRegularExpression('#Line one\s*<br>\s*Line two\s*<br>\s*Line three#', $this->html($invoice));

        $this->actingAs($this->user)
            ->get(route('invoices.pdf', $invoice))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
