<?php

/*
|--------------------------------------------------------------------------
| Invoice PDF design values
|--------------------------------------------------------------------------
|
| DomPDF cannot read CSS variables, so the PDF cannot use resources/css/tokens.css.
| These are the same values as in docs/DESIGN.md (colors, typography, spacing),
| kept in this one file so that the Blade template has no raw values in it.
| Change a value here, not in resources/views/pdf.
|
*/

return [

    // Template PDF (invoice-pdf): A4, margin 40px, DejaVu Sans (bundled with DomPDF).
    'paper' => 'a4',
    'margin' => '40px',
    'font_family' => 'DejaVu Sans, Helvetica, Arial, sans-serif',

    // docs/DESIGN.md colors.
    'colors' => [
        'text' => '#040957',            // secondary (navy): titles and main text
        'accent' => '#0066CC',          // primary-strong: lines and accents
        'table_header' => '#F1F1F1',    // neutral: table header background
        'muted' => '#5B6078',           // text-muted
        'border' => '#DADCE6',          // border
        'surface' => '#FFFFFF',
    ],

    // docs/DESIGN.md typography: h2, h3, body-sm, caption.
    'font_sizes' => [
        'title' => '22px',
        'heading' => '18px',
        'body' => '14px',
        'small' => '12px',
    ],

    // docs/DESIGN.md spacing: xs, sm, md, lg, xl.
    'spacing' => [
        'xs' => '4px',
        'sm' => '8px',
        'md' => '16px',
        'lg' => '24px',
        'xl' => '32px',
    ],

    // The business logo is scaled down to fit in this box (pixels). It is never made bigger.
    'logo' => [
        'max_width' => 180,
        'max_height' => 72,
    ],

    // Only these image types are put on the PDF (the settings form accepts JPG and PNG only).
    'logo_mime_types' => ['image/jpeg', 'image/png'],

    // A logo file bigger than this is skipped (the settings form allows 1 MB).
    'logo_max_bytes' => 1048576,
];
