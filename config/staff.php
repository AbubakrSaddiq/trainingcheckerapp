<?php

return [

    /*
    | Staff ID format: NAS/PS/ followed by four digits, e.g. NAS/PS/0042.
    | If the format ever changes, change it here only.
    */
    'id_pattern' => '/^NAS\/PS\/\d{4}$/',
    'id_example' => 'NAS/PS/0042',

    'genders' => ['Male', 'Female'],

    'statuses' => ['active', 'inactive'],
];
