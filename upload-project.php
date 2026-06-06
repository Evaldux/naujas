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

$worksDir = __DIR__ . '/images/works';

$response = [
    'success' => false,
    'message' => ''
];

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

function createDirIfNotExists($path)
{
    if (!is_dir($path)) {
        mkdir($path, 0777, true);
    }
}

function createWebp($source, $destination, $quality = 82)
{
    $info = getimagesize($source);
    if (!$info) return false;
    
    $mime = $info['mime'];
    switch ($mime) {
        case 'image/jpeg': $image = imagecreatefromjpeg($source); break;
        case 'image/png': 
            $image = imagecreatefrompng($source); 
            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);
            break;
        case 'image/webp': $image = imagecreatefromwebp($source); break;
        default: return false;
    }
    
    if (!$image) return false;
    
    $result = imagewebp($image, $destination, $quality);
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

/* =====================================================
   VALIDATION
===================================================== */

$title = trim($_POST['title'] ?? '');
if (!$title) {
    ob_clean();
    $response['message'] = 'Nėra projekto pavadinimo';
    echo json_encode($response);
    exit;
}

$description = trim($_POST['description'] ?? '');
$selectedCategory = trim($_POST['category'] ?? '');
$newCategory = trim($_POST['newCategory'] ?? '');

/* =====================================================
   CATEGORY & PATH CREATION
===================================================== */

$category = $newCategory ? slugify($newCategory) : slugify($selectedCategory);
if (!$category) $category = 'kiti';

$categoryPath = $worksDir . '/' . $category;
createDirIfNotExists($categoryPath);

$projectFolder = slugify($title);
$projectPath = $categoryPath . '/' . $projectFolder;

if (is_dir($projectPath)) {
    $projectPath = $categoryPath . '/' . $projectFolder . '-' . uniqid();
}
createDirIfNotExists($projectPath);

/* =====================================================
   SAVE INFO.JSON (PATAISYTA)
===================================================== */

$info = [
    'title' => $title,
    'description' => $description,
    'category' => $category // Štai čia pridedame kategoriją, kurią jau apskaičiavai anksčiau
];
file_put_contents($projectPath . '/info.json', json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

/* =====================================================
   GAVIMAS TVARKOS IŠ JAVASCRIPT (JEI ATSIŲSTA)
===================================================== */

$beforeOrder = json_decode($_POST['beforeOrder'] ?? '[]', true);
$afterOrder  = json_decode($_POST['afterOrder'] ?? '[]', true);

/* =====================================================
   UPLOAD IMAGES
===================================================== */

$uploadedBeforeTemp = [];
if (isset($_FILES['before'])) {
    for ($i = 0; $i < count($_FILES['before']['name']); $i++) {
        if ($_FILES['before']['error'][$i] === UPLOAD_ERR_OK) {
            $origName = $_FILES['before']['name'][$i];
            $tmpPath = $_FILES['before']['tmp_name'][$i];
            
            $tempDest = $projectPath . '/temp_init_before_' . $i . '.webp';
            $tempThumb = $projectPath . '/temp_init_before_thumb_' . $i . '.webp';
            
            if (createWebp($tmpPath, $tempDest)) {
                createThumbnail($tmpPath, $tempThumb);
                $uploadedBeforeTemp[$origName] = [
                    'img' => $tempDest,
                    'thumb' => $tempThumb
                ];
            }
        }
    }
}

$uploadedAfterTemp = [];
if (isset($_FILES['after'])) {
    for ($i = 0; $i < count($_FILES['after']['name']); $i++) {
        if ($_FILES['after']['error'][$i] === UPLOAD_ERR_OK) {
            $origName = $_FILES['after']['name'][$i];
            $tmpPath = $_FILES['after']['tmp_name'][$i];
            
            $tempDest = $projectPath . '/temp_init_after_' . $i . '.webp';
            $tempThumb = $projectPath . '/temp_init_after_thumb_' . $i . '.webp';
            
            if (createWebp($tmpPath, $tempDest)) {
                createThumbnail($tmpPath, $tempThumb);
                $uploadedAfterTemp[$origName] = [
                    'img' => $tempDest,
                    'thumb' => $tempThumb
                ];
            }
        }
    }
}

/* =====================================================
   SURINKIMAS IR TIKSLUS IŠRIKIAVIMAS PAGAL SĄRAŠĄ
===================================================== */

$uploadedBefore = [];
$idx = 1;
// Jei JS atsiuntė rikiavimo masyvą, naudojam jį, kitu atveju imam tiesiog failų eiliškumą
$beforeLoop = !empty($beforeOrder) ? $beforeOrder : array_keys($uploadedBeforeTemp);

foreach ($beforeLoop as $filenameKey) {
    if (isset($uploadedBeforeTemp[$filenameKey])) {
        $finalImgName = "before-{$idx}.webp";
        $finalThumbName = "thumb-before-{$idx}.webp";
        
        rename($uploadedBeforeTemp[$filenameKey]['img'], $projectPath . '/' . $finalImgName);
        rename($uploadedBeforeTemp[$filenameKey]['thumb'], $projectPath . '/' . $finalThumbName);
        
        $uploadedBefore[] = $finalImgName;
        $idx++;
    }
}

$uploadedAfter = [];
$idx = 1;
$afterLoop = !empty($afterOrder) ? $afterOrder : array_keys($uploadedAfterTemp);

foreach ($afterLoop as $filenameKey) {
    if (isset($uploadedAfterTemp[$filenameKey])) {
        $finalImgName = "after-{$idx}.webp";
        $finalThumbName = "thumb-after-{$idx}.webp";
        
        rename($uploadedAfterTemp[$filenameKey]['img'], $projectPath . '/' . $finalImgName);
        rename($uploadedAfterTemp[$filenameKey]['thumb'], $projectPath . '/' . $finalThumbName);
        
        $uploadedAfter[] = $finalImgName;
        $idx++;
    }
}

// Išvalome šiukšles, jeigu kas nors liko
foreach (glob($projectPath . '/temp_init_*') as $f) {
    if (file_exists($f)) unlink($f);
}

/* =====================================================
   SAVE ORDER.JSON
===================================================== */

$orderData = [
    'before' => $uploadedBefore,
    'after' => $uploadedAfter,
    'all_before' => $uploadedBefore,
    'all_after' => $uploadedAfter
];
file_put_contents($projectPath . '/order.json', json_encode($orderData, JSON_PRETTY_PRINT));

$response['success'] = true;
$response['message'] = 'Projektas sėkmingai sukurtas.';

ob_clean();
echo json_encode($response);
exit;