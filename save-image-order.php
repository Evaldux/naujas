<?php

header(
    'Content-Type: application/json; charset=utf-8'
);

$data =
    json_decode(
        file_get_contents("php://input"),
        true
    );

if (!$data) {

    echo json_encode([
        'success' => false
    ]);

    exit;
}

$category =
    $data['category'] ?? '';

$folder =
    $data['folder'] ?? '';

$type =
    $data['type'] ?? '';

$images =
    $data['images'] ?? [];

$projectPath =
    __DIR__ .
    '/images/works/' .
    $category .
    '/' .
    $folder;

if (!is_dir($projectPath)) {

    echo json_encode([
        'success' => false
    ]);

    exit;
}

/* =========================================
   TEMP RENAME
========================================= */

$tempFiles = [];

foreach ($images as $index => $image) {

    $basename =
        basename($image);

    $oldPath =
        $projectPath .
        '/' .
        $basename;

    if (!file_exists($oldPath)) {
        continue;
    }

    $extension =
        pathinfo(
            $oldPath,
            PATHINFO_EXTENSION
        );

    $tempName =
        '__temp__' .
        $index .
        '.' .
        $extension;

    $tempPath =
        $projectPath .
        '/' .
        $tempName;

    rename(
        $oldPath,
        $tempPath
    );

    $tempFiles[] = [

        'temp' =>
            $tempPath,

        'index' =>
            $index + 1,

        'extension' =>
            $extension

    ];

}

/* =========================================
   FINAL RENAME
========================================= */

foreach ($tempFiles as $file) {

    $newName =

        strtolower($type) .

        '-' .

        $file['index'] .

        '.' .

        $file['extension'];

    $newPath =
        $projectPath .
        '/' .
        $newName;

    rename(
        $file['temp'],
        $newPath
    );

}

echo json_encode([
    'success' => true
]);