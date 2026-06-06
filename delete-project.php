<?php

header('Content-Type: application/json; charset=utf-8');

/* =====================================================
   RESPONSE
===================================================== */

$response = [
    'success' => false,
    'message' => ''
];

/* =====================================================
   HELPERS
===================================================== */

function deleteFolder($folder)
{
    if (!is_dir($folder)) {
        return;
    }

    $files = scandir($folder);

    foreach ($files as $file) {

        if ($file === '.' || $file === '..') {
            continue;
        }

        $path = $folder . '/' . $file;

        if (is_dir($path)) {

            deleteFolder($path);

        } else {

            unlink($path);

        }
    }

    rmdir($folder);
}

function deleteDirIfEmpty($path)
{
    if (is_dir($path)) {
        $files = array_diff(scandir($path), ['.', '..']);
        if (empty($files)) {
            rmdir($path);
            return true;
        }
    }
    return false;
}

/* =====================================================
   INPUT
===================================================== */

$input = json_decode(file_get_contents('php://input'), true);

if ($input) {
    // Jei ateina JSON formatu (iš admin.js)
    $folder = trim($input['folder'] ?? '');
    $category = trim($input['category'] ?? '');
} else {
    // Jei ateina POST forma
    $folder = trim($_POST['folder'] ?? '');
    $category = trim($_POST['category'] ?? '');
}

if (!$folder || !$category) {

    $response['message'] = 'Trūksta projekto duomenų';

    echo json_encode($response);
    exit;
}

/* =====================================================
   PATH
===================================================== */

$projectPath = __DIR__ . '/images/works/' . basename($category) . '/' . basename($folder);
$categoryPath = __DIR__ . '/images/works/' . basename($category);

/* =====================================================
   DELETE
===================================================== */

if (!is_dir($projectPath)) {

    $response['message'] = 'Projektas nerastas';

    echo json_encode($response);
    exit;
}

deleteFolder($projectPath);

// Patikriname ar kategorijos folderis tuščias - jei taip, ištriname
deleteDirIfEmpty($categoryPath);

/* =====================================================
   SUCCESS
===================================================== */

$response['success'] = true;
$response['message'] = 'Projektas ištrintas';

echo json_encode($response);