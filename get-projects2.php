<?php

header('Content-Type: application/json; charset=utf-8');

$worksDir = __DIR__ . '/images/works';

$projects = [];

/**
 * NATŪRALUS RŪŠIAVIMAS
 */
function sortImages($a, $b) {
    preg_match('/-(\d+)\./', $a, $ma);
    preg_match('/-(\d+)\./', $b, $mb);

    $na = $ma[1] ?? 0;
    $nb = $mb[1] ?? 0;

    return $na <=> $nb;
}

if (!is_dir($worksDir)) {
    echo json_encode([]);
    exit;
}

$categories = array_filter(scandir($worksDir), function($item) use ($worksDir) {
    return $item !== '.' && $item !== '..' && is_dir($worksDir . '/' . $item);
});

foreach ($categories as $category) {

    $categoryPath = $worksDir . '/' . $category;

    $projectsFolders = array_filter(scandir($categoryPath), function($item) use ($categoryPath) {
        return $item !== '.' && $item !== '..' && is_dir($categoryPath . '/' . $item);
    });

    foreach ($projectsFolders as $folder) {

        $folderPath = $categoryPath . '/' . $folder;

        $before = [];
        $after = [];

        $files = scandir($folderPath);

        foreach ($files as $file) {

            $fullPath = "images/works/$category/$folder/$file";

            if (preg_match('/^before.*\.(jpg|jpeg|png|webp)$/i', $file)) {
                $before[] = $fullPath;
            }

            if (preg_match('/^after.*\.(jpg|jpeg|png|webp)$/i', $file)) {
                $after[] = $fullPath;
            }
        }

        usort($before, 'sortImages');
        usort($after, 'sortImages');

        if (empty($before) && empty($after)) continue;

        // optional meta
        $title = ucwords(str_replace(['-', '_'], ' ', $folder));
        $description = 'Restauravimo projektas';

        $infoFile = $folderPath . '/info.json';

        if (file_exists($infoFile)) {
            $data = json_decode(file_get_contents($infoFile), true);

            if ($data) {
                $title = $data['title'] ?? $title;
                $description = $data['description'] ?? $description;
            }
        }

        $projects[] = [
            'title' => $title,
            'category' => $category,
            'folder' => $folder,
            'description' => $description,
            'before' => $before,
            'after' => $after
        ];
    }
}

echo json_encode($projects, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);