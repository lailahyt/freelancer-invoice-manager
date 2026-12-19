<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invoice;
use App\Models\User;
use App\Support\LogoSize;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Builds the PDF of an invoice.
 *
 * Every amount comes from the numbers saved on the invoice (cents), the same ones the
 * screen shows. Nothing is calculated again here. The business and client text comes
 * from the copy saved on the invoice, so an old invoice does not change when the profile does.
 * Only the logo is read from the current business profile.
 */
final class InvoicePdf
{
    /**
     * The invoice as an HTML string for DomPDF.
     */
    public function html(Invoice $invoice): string
    {
        $invoice->load(['items' => fn($query) => $query->orderBy('id')]);

        return view('pdf.invoice', [
            'invoice' => $invoice,
            'logo' => $this->logo($invoice->user),
            'pdf' => config('invoice_pdf'),
        ])->render();
    }

    /**
     * The PDF as a download named after the invoice number, for example INV-0001.pdf.
     */
    public function download(Invoice $invoice): Response
    {
        // DomPDF keeps its font cache in this folder. It is not in git, so make sure it exists.
        File::ensureDirectoryExists((string) config('dompdf.options.font_dir', storage_path('fonts')));

        return Pdf::loadHTML($this->html($invoice))
            ->setPaper(config('invoice_pdf.paper'), 'portrait')
            ->setOption($this->options())
            ->download($this->filename($invoice));
    }

    /**
     * Options for DomPDF.
     *
     * DomPDF writes every image (also our logo, which is a data URI) to a temporary file first.
     * By default that folder is the one PHP reports as "temp", and on some Windows setups the
     * web server reports C:\Windows, which is not writable. The logo is then silently left out.
     * So the temporary files go to a folder inside storage, which the app can always write to.
     *
     * @return array<string, mixed>
     */
    private function options(): array
    {
        $tempDir = storage_path('app/dompdf-tmp');

        File::ensureDirectoryExists($tempDir);

        return [
            // Nothing is fetched from the internet and no PHP is run from the template.
            'enable_remote' => false,
            'enable_php' => false,
            'enable_javascript' => false,
            'default_font' => 'DejaVu Sans',
            'temp_dir' => $tempDir,
        ];
    }

    public function filename(Invoice $invoice): string
    {
        // The number is made by the server (INV-0001), but only safe characters go in a file name anyway.
        $name = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $invoice->number);

        return ($name === '' || $name === null ? 'invoice' : $name) . '.pdf';
    }

    /**
     * The logo of the current business profile, or null when there is no usable logo
     * (no logo, file missing, not a JPG/PNG, too big). The PDF is made without it then.
     * The image is given as a data URI, so DomPDF does not have to open any file or address.
     *
     * @return array{src: string, width: int, height: int}|null
     */
    private function logo(?User $owner): ?array
    {
        $path = $owner?->logo_path;

        if (! is_string($path) || $path === '') {
            return null;
        }

        try {
            $disk = Storage::disk('public');

            if (! $disk->exists($path)) {
                return null;
            }

            $contents = $disk->get($path);
        } catch (Throwable) {
            return null;
        }

        if (! is_string($contents) || $contents === '' || strlen($contents) > (int) config('invoice_pdf.logo_max_bytes')) {
            return null;
        }

        $info = @getimagesizefromstring($contents);

        if ($info === false || ! in_array($info['mime'] ?? '', config('invoice_pdf.logo_mime_types'), true)) {
            return null;
        }

        [$width, $height] = LogoSize::fit(
            (int) $info[0],
            (int) $info[1],
            (int) config('invoice_pdf.logo.max_width'),
            (int) config('invoice_pdf.logo.max_height'),
        );

        return [
            'src' => 'data:' . $info['mime'] . ';base64,' . base64_encode($contents),
            'width' => $width,
            'height' => $height,
        ];
    }
}
