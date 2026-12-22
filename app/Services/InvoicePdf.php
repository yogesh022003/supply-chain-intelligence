<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

class InvoicePdf
{
    public static function render(string $template, array $data): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $renderer = new Dompdf($options);
        $renderer->loadHtml(view($template, $data)->render(), 'UTF-8');
        $renderer->setPaper('A4');
        $renderer->render();

        return $renderer->output();
    }
}
