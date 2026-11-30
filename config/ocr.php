<?php

return [
    'enabled' => (bool) env('OCR_ENABLED', false),
    'tesseract_path' => env('TESSERACT_PATH', 'tesseract'),
    'lang' => env('OCR_LANG', 'fra'),
];
