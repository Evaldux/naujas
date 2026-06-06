<?php

header(
    'Content-Type: application/json; charset=utf-8'
);

/* =========================================
   INPUTS
========================================= */

$image =
    trim(
        $_POST['image'] ?? ''
    );

/* =========================================
   VALIDATION
========================================= */

if (empty($image)) {

    echo json_encode([

        'success' => false,

        'message' =>
            'Nenurodytas paveikslėlis.'

    ]);

    exit;
}

/* =========================================
   SECURITY
========================================= */

$image =
    str_replace(
        ['../', '..\\'],
        '',
        $image
    );

$fullPath =
    __DIR__ .
    '/' .
    $image;

/* =========================================
   DELETE FILE
========================================= */

if (
    file_exists($fullPath)
) {

    unlink($fullPath);

    echo json_encode([

        'success' => true,

        'message' =>
            'Nuotrauka ištrinta.'

    ]);

    exit;

}

/* =========================================
   NOT FOUND
========================================= */

echo json_encode([

    'success' => false,

    'message' =>
        'Nuotrauka nerasta.'

]);