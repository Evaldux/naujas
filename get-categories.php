<?php

header(
    'Content-Type: application/json; charset=utf-8'
);

/* =========================================
   CONFIG
========================================= */

$worksDir =
    __DIR__ . '/images/works';

/* =========================================
   CHECK
========================================= */

if (!is_dir($worksDir)) {

    echo json_encode([]);

    exit;
}

/* =========================================
   LOAD CATEGORIES
========================================= */

$items =
    scandir($worksDir);

$categories = [];

foreach ($items as $item) {

    if (
        $item === '.' ||
        $item === '..'
    ) {
        continue;
    }

    $path =
        $worksDir .
        '/' .
        $item;

    if (is_dir($path)) {

        $categories[] = $item;

    }

}

/* =========================================
   SORT
========================================= */

sort(
    $categories,
    SORT_NATURAL |
    SORT_FLAG_CASE
);

/* =========================================
   RESPONSE
========================================= */

echo json_encode(

    $categories,

    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES |
    JSON_PRETTY_PRINT

);