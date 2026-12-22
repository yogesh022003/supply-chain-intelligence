<?php

return [
    'demo_auto_supplier_invoice' => env('DEMO_AUTO_SUPPLIER_INVOICE', false),
    'demo_quick_sign_in' => env('DEMO_QUICK_SIGN_IN', false),
    'pdf_text_command' => env('PDFTOTEXT_PATH', 'pdftotext'),
    'openai_key' => env('OPENAI_API_KEY'),
    'openai_model' => env('INVOICE_OPENAI_MODEL', 'gpt-4.1-mini'),
];
