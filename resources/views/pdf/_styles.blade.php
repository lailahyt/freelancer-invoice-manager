{{--
    Styles of the invoice PDF. DomPDF only understands simple CSS 2.1: tables, no flexbox, no grid,
    no CSS variables. All values come from config/invoice_pdf.php (the docs/DESIGN.md values).
    No rounded corners and no shadows in the PDF.
--}}
@page {
margin: {{ $pdf['margin'] }};
}

body {
margin: 0;
padding: 0;
background-color: {{ $pdf['colors']['surface'] }};
color: {{ $pdf['colors']['text'] }};
font-family: {{ $pdf['font_family'] }};
font-size: {{ $pdf['font_sizes']['small'] }};
line-height: 1.5;
}

table {
width: 100%;
border-collapse: collapse;
}

th,
td {
padding: 0;
text-align: left;
vertical-align: top;
}

.right {
text-align: right;
}

.muted {
color: {{ $pdf['colors']['muted'] }};
}

/* Top: business on the left, number and dates on the right */
.header {
border-bottom: 2px solid {{ $pdf['colors']['accent'] }};
}

.header-left {
width: 55%;
padding-bottom: {{ $pdf['spacing']['md'] }};
}

.header-right {
width: 45%;
padding-bottom: {{ $pdf['spacing']['md'] }};
}

.logo {
margin-bottom: {{ $pdf['spacing']['sm'] }};
}

.business-name {
margin: 0;
font-size: {{ $pdf['font_sizes']['heading'] }};
font-weight: bold;
line-height: 1.3;
}

.doc-title {
margin: 0 0 {{ $pdf['spacing']['sm'] }} 0;
color: {{ $pdf['colors']['accent'] }};
font-size: {{ $pdf['font_sizes']['title'] }};
font-weight: bold;
letter-spacing: 1px;
}

.meta {
width: auto;
margin-left: auto;
}

.meta td {
padding: 1px 0 1px {{ $pdf['spacing']['md'] }};
}

.meta .label {
color: {{ $pdf['colors']['muted'] }};
}

.meta .value {
font-weight: bold;
}

/* Client */
.section-label {
margin: {{ $pdf['spacing']['lg'] }} 0 {{ $pdf['spacing']['xs'] }} 0;
color: {{ $pdf['colors']['accent'] }};
font-size: {{ $pdf['font_sizes']['small'] }};
font-weight: bold;
letter-spacing: 1px;
text-transform: uppercase;
}

.client-name {
margin: 0;
font-size: {{ $pdf['font_sizes']['body'] }};
font-weight: bold;
}

/* Items. The header row is printed again on every page and a row is never cut in the middle. */
.items {
margin-top: {{ $pdf['spacing']['lg'] }};
table-layout: fixed;
}

.items thead {
display: table-header-group;
}

.items tr {
page-break-inside: avoid;
}

.items th {
padding: {{ $pdf['spacing']['sm'] }};
background-color: {{ $pdf['colors']['table_header'] }};
border-bottom: 1px solid {{ $pdf['colors']['accent'] }};
font-weight: bold;
}

.items td {
padding: {{ $pdf['spacing']['sm'] }};
border-bottom: 1px solid {{ $pdf['colors']['border'] }};
word-wrap: break-word;
}

.col-description {
width: 46%;
}

.col-quantity {
width: 14%;
}

.col-price {
width: 20%;
}

.col-amount {
width: 20%;
}

/* Summary: a small table on the right side, kept together on one page */
.summary-wrap {
margin-top: {{ $pdf['spacing']['md'] }};
page-break-inside: avoid;
}

.summary-spacer {
width: 55%;
}

.summary td {
padding: {{ $pdf['spacing']['xs'] }} {{ $pdf['spacing']['sm'] }};
}

.summary .total td {
padding-top: {{ $pdf['spacing']['sm'] }};
padding-bottom: {{ $pdf['spacing']['sm'] }};
border-top: 2px solid {{ $pdf['colors']['accent'] }};
font-size: {{ $pdf['font_sizes']['heading'] }};
font-weight: bold;
}

/* Notes and payment details */
.text-block {
margin-top: {{ $pdf['spacing']['lg'] }};
page-break-inside: avoid;
}

.text-block p {
margin: 0;
word-wrap: break-word;
}
