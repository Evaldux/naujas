<?php

// Įjungiame buferizaciją, kad apsaugotume JSON atsako švarumą nuo bet kokių serverio Warning'ų
ob_start();

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);

// Padidiname limitus didelių nuotraukų apdorojimui (iki 5 minučių)
ini_set('memory_limit', '512M');
set_time_limit(300);

header('Content-Type: application/json; charset=utf-8');

/* =========================================
   CONFIG
========================================= */

$worksDir = __DIR__ . '/images/works';

/* =========================================
   HELPERS
========================================= */

function slugify($text)
{
    $text = strtolower($text);
    
    $replace = [
        'ą'=>'a', 'č'=>'c', 'ę'=>'e', 'ė'=>'e', 'į'=>'i', 
        'š'=>'s', 'ų'=>'u', 'ū'=>'u', 'ž'=>'z',
        'Ą'=>'a', 'Č'=>'c', 'Ę'=>'e', 'Ė'=>'e', 'Į'=>'i',
        'Š'=>'s', 'Ų'=>'u', 'Ū'=>'u', 'Ž'=>'z'
    ];
    
    $text = strtr($text, $replace);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    
    return trim($text, '-');
}

function ensureDir($path)
{
    if (!is_dir($path)) {
        mkdir($path, 0777, true);
    }
}

function deleteDirIfEmpty($path)
{
    if (is_dir($path)) {
        $files = array_diff(scandir($path), ['.', '..']);
        if (empty($files)) {
            rmdir($path);
        }
    }
}

/* =========================================
   WEBP CONVERTER & THUMBNAIL
========================================= */

function createWebp($source, $destination, $quality = 82)
{
    $info = getimagesize($source);
    if (!$info) return false;

    $mime = $info['mime'];

    if ($mime == 'image/jpeg') {
        $img = imagecreatefromjpeg($source);
    } elseif ($mime == 'image/png') {
        $img = imagecreatefrompng($source);
        imagepalettetotruecolor($img);
        imagealphablending($img, true);
        imagesavealpha($img, true);
    } elseif ($mime == 'image/webp') {
        $img = imagecreatefromwebp($source);
    } else {
        return false;
    }

    if (!$img) return false;

    $result = imagewebp($img, $destination, $quality);
    return $result;
}

function createThumbnail($source, $destination, $maxWidth = 600)
{
    $info = getimagesize($source);
    if (!$info) return false;
    
    [$width, $height] = $info;
    $ratio = $width / $height;
    $newWidth = min($maxWidth, $width);
    $newHeight = intval($newWidth / $ratio);
    
    switch ($info['mime']) {
        case 'image/jpeg': $src = imagecreatefromjpeg($source); break;
        case 'image/png': $src = imagecreatefrompng($source); break;
        case 'image/webp': $src = imagecreatefromwebp($source); break;
        default: return false;
    }
    
    if (!$src) return false;

    $thumb = imagecreatetruecolor($newWidth, $newHeight);
    
    imagealphablending($thumb, false);
    imagesavealpha($thumb, true);
    
    imagecopyresampled($thumb, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    $result = imagewebp($thumb, $destination, 80);
    
    return $result;
}

/* =========================================
   INPUTS
========================================= */

$oldCategory = trim($_POST['oldCategory'] ?? '');
$folder      = trim($_POST['folder'] ?? '');
$newCategory = trim($_POST['category'] ?? '');
$title       = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');

$categoryInput = $_POST['newCategory'] ? $_POST['newCategory'] : $newCategory;
$newCategorySlug = slugify($categoryInput);
if (!$newCategorySlug) $newCategorySlug = 'kiti';

$oldCategorySlug = slugify($oldCategory);
if (!$oldCategorySlug) $oldCategorySlug = 'kiti';

if (empty($folder) || empty($title)) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Užpildykite visus privalomus laukus.'
    ]);
    exit;
}

$oldPath = $worksDir . '/' . $oldCategorySlug . '/' . $folder;
$newCategoryPath = $worksDir . '/' . $newCategorySlug;
$newPath = $newCategoryPath . '/' . $folder;

if (!is_dir($oldPath)) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Projektas nerastas sename aplanke.'
    ]);
    exit;
}

/* =========================================
   MOVE CATEGORY IF CHANGED
========================================= */

if ($oldCategorySlug !== $newCategorySlug) {
    ensureDir($newCategoryPath);
    rename($oldPath, $newPath);
    $oldCategoryFullPath = $worksDir . '/' . $oldCategorySlug;
    deleteDirIfEmpty($oldCategoryFullPath);
} else {
    $newPath = $oldPath;
}

/* =========================================
   UPDATE INFO.JSON
========================================= */

$info = [
    'title' => $title,
    'description' => $description
];

file_put_contents(
    $newPath . '/info.json',
    json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
);

/* =====================================================
   GAVIMAS TVARKOS IŠ JAVASCRIPT
===================================================== */

$beforeOrder = json_decode($_POST['beforeOrder'] ?? '[]', true);
$afterOrder  = json_decode($_POST['afterOrder'] ?? '[]', true);

$existingBeforeFilenames = json_decode($_POST['existingBeforeFilenames'] ?? '[]', true);
$existingAfterFilenames  = json_decode($_POST['existingAfterFilenames'] ?? '[]', true);

if (!is_array($beforeOrder)) $beforeOrder = [];
if (!is_array($afterOrder)) $afterOrder = [];
if (!is_array($existingBeforeFilenames)) $existingBeforeFilenames = [];
if (!is_array($existingAfterFilenames)) $existingAfterFilenames = [];

/* =====================================================
   IŠTRINAME ADMINISTRATORIAUS PAŠALINTAS NUOTRAUKAS
===================================================== */

foreach (glob($newPath . '/before-*.webp') as $file) {
    $filename = basename($file);
    if (!in_array($filename, $existingBeforeFilenames)) {
        unlink($file);
        $thumb = $newPath . '/thumb-' . $filename;
        if (file_exists($thumb)) unlink($thumb);
    }
}

foreach (glob($newPath . '/after-*.webp') as $file) {
    $filename = basename($file);
    if (!in_array($filename, $existingAfterFilenames)) {
        unlink($file);
        $thumb = $newPath . '/thumb-' . $filename;
        if (file_exists($thumb)) unlink($thumb);
    }
}

/* =====================================================
   APDIRBAME IR LAIKINAI ĮRAŠOME NAUJUS FAILUS
===================================================== */

$newBeforeFilesTemp = [];
if (isset($_FILES['before'])) {
    for ($i = 0; $i < count($_FILES['before']['name']); $i++) {
        if ($_FILES['before']['error'][$i] === UPLOAD_ERR_OK) {
            $origName = $_FILES['before']['name'][$i];
            $tmpPath = $_FILES['before']['tmp_name'][$i];
            
            $tempDest = $newPath . '/temp_new_before_' . $i . '.webp';
            $tempThumb = $newPath . '/temp_new_before_thumb_' . $i . '.webp';
            
            if (createWebp($tmpPath, $tempDest)) {
                createThumbnail($tmpPath, $tempThumb);
                $newBeforeFilesTemp[$origName] = [
                    'img' => $tempDest,
                    'thumb' => $tempThumb
                ];
            }
        }
    }
}

$newAfterFilesTemp = [];
if (isset($_FILES['after'])) {
    for ($i = 0; $i < count($_FILES['after']['name']); $i++) {
        if ($_FILES['after']['error'][$i] === UPLOAD_ERR_OK) {
            $origName = $_FILES['after']['name'][$i];
            $tmpPath = $_FILES['after']['tmp_name'][$i];
            
            $tempDest = $newPath . '/temp_new_after_' . $i . '.webp';
            $tempThumb = $newPath . '/temp_new_after_thumb_' . $i . '.webp';
            
            if (createWebp($tmpPath, $tempDest)) {
                createThumbnail($tmpPath, $tempThumb);
                $newAfterFilesTemp[$origName] = [
                    'img' => $tempDest,
                    'thumb' => $tempThumb
                ];
            }
        }
    }
}

/* =====================================================
   REIKŠMINGAS FAILŲ PERVARDINIMAS PAGAL NAUJĄ SEKĄ
===================================================== */

// Saugiai laikinai pervadiname likusius senus failus, kad perrašant nesidubliuotų
foreach (glob($newPath . '/before-*.webp') as $f) {
    rename($f, str_replace('before-', 'backup_before-', $f));
}
foreach (glob($newPath . '/thumb-before-*.webp') as $f) {
    rename($f, str_replace('thumb-before-', 'backup_thumb_before-', $f));
}
foreach (glob($newPath . '/after-*.webp') as $f) {
    rename($f, str_replace('after-', 'backup_after-', $f));
}
foreach (glob($newPath . '/thumb-after-*.webp') as $f) {
    rename($f, str_replace('thumb-after-', 'backup_thumb_after-', $f));
}

// Sugeneruojame galutinę "Prieš" seką pagal JS nurodymą
$finalBefore = [];
$idx = 1;
foreach ($beforeOrder as $wantedFilename) {
    $finalImgName = "before-{$idx}.webp";
    $finalThumbName = "thumb-before-{$idx}.webp";
    
    if (strpos($wantedFilename, 'before-') === 0) {
        $backupImg = $newPath . '/' . str_replace('before-', 'backup_before-', $wantedFilename);
        $backupThumb = $newPath . '/' . str_replace('before-', 'backup_thumb_before-', $wantedFilename);
        
        if (file_exists($backupImg)) {
            rename($backupImg, $newPath . '/' . $finalImgName);
            if (file_exists($backupThumb)) rename($backupThumb, $newPath . '/' . $finalThumbName);
            $finalBefore[] = $finalImgName;
            $idx++;
        }
    } elseif (isset($newBeforeFilesTemp[$wantedFilename])) {
        rename($newBeforeFilesTemp[$wantedFilename]['img'], $newPath . '/' . $finalImgName);
        rename($newBeforeFilesTemp[$wantedFilename]['thumb'], $newPath . '/' . $finalThumbName);
        $finalBefore[] = $finalImgName;
        $idx++;
    }
}

// Sugeneruojame galutinę "Po" seką pagal JS nurodymą
$finalAfter = [];
$idx = 1;
foreach ($afterOrder as $wantedFilename) {
    $finalImgName = "after-{$idx}.webp";
    $finalThumbName = "thumb-after-{$idx}.webp";
    
    if (strpos($wantedFilename, 'after-') === 0) {
        $backupImg = $newPath . '/' . str_replace('after-', 'backup_after-', $wantedFilename);
        $backupThumb = $newPath . '/' . str_replace('after-', 'backup_thumb_after-', $wantedFilename);
        
        if (file_exists($backupImg)) {
            rename($backupImg, $newPath . '/' . $finalImgName);
            if (file_exists($backupThumb)) rename($backupThumb, $newPath . '/' . $finalThumbName);
            $finalAfter[] = $finalImgName;
            $idx++;
        }
    } elseif (isset($newAfterFilesTemp[$wantedFilename])) {
        rename($newAfterFilesTemp[$wantedFilename]['img'], $newPath . '/' . $finalImgName);
        rename($newAfterFilesTemp[$wantedFilename]['thumb'], $newPath . '/' . $finalThumbName);
        $finalAfter[] = $finalImgName;
        $idx++;
    }
}

// Išvalome šiukšles, jeigu kas nors liko
foreach (glob($newPath . '/backup_*') as $f) {
    if (file_exists($f)) unlink($f);
}
foreach (glob($newPath . '/temp_new_*') as $f) {
    if (file_exists($f)) unlink($f);
}

/* =========================================
   IŠSAUGOME NAUJĄ TVARKĄ (ORDER.JSON)
========================================= */

$orderData = [
    'before' => $finalBefore,
    'after' => $finalAfter,
    'all_before' => $finalBefore,
    'all_after' => $finalAfter
];

file_put_contents(
    $newPath . '/order.json',
    json_encode($orderData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
);

/* =========================================
   RESPONSE
========================================= */

ob_clean();
echo json_encode([
    'success' => true,
    'message' => 'Projektas sėkmingai atnaujintas.'
]);
exit;