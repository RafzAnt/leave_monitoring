<?php

return [

    /*
    |--------------------------------------------------------------------------
    | CS Form No. 6 Signatories
    |--------------------------------------------------------------------------
    |
    | Names printed above the signature lines of section 7 (Details of Action
    | on Application) of the printed leave form. Leave a value empty to print
    | a blank signature line.
    |
    */

    'signatories' => [
        'leave_credits_certifier' => env('LEAVE_FORM_CERTIFYING_OFFICER', 'JEROME JOHN J. GABIN'),
        'recommending_officer' => env('LEAVE_FORM_RECOMMENDING_OFFICER', ''),
        'approving_official' => env('LEAVE_FORM_APPROVING_OFFICIAL', 'VIERNA TERESA C. LIGAN'),
    ],

    /*
    |--------------------------------------------------------------------------
    | PDF Browser
    |--------------------------------------------------------------------------
    |
    | Employees download their reviewed leave form as a PDF drawn by headless
    | Google Chrome or Chromium on this server. Set the full path to the
    | browser here if it is not installed as google-chrome or chromium.
    |
    */

    'pdf_browser' => env('LEAVE_FORM_PDF_BROWSER'),

];
