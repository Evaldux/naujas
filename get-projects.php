<?php

header('Content-Type: application/json; charset=utf-8');

$worksDir = __DIR__ . '/images/works';

$projects = [];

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
        $beforeThumbs = [];
        $afterThumbs = [];

        $files = scandir($folderPath);

        foreach ($files as $file) {
            $fullPath = "images/works/$category/$folder/$file";
            if (preg_match('/^before-(\d+)\.webp$/i', $file)) {
                $before[] = $fullPath;
            }
            if (preg_match('/^thumb-before-(\d+)\.webp$/i', $file)) {
                $beforeThumbs[] = $fullPath;
            }
            if (preg_match('/^after-(\d+)\.webp$/i', $file)) {
                $after[] = $fullPath;
            }
            if (preg_match('/^thumb-after-(\d+)\.webp$/i', $file)) {
                $afterThumbs[] = $fullPath;
            }
        }

        // Skaityti tvarką iš order.json
        $orderFile = $folderPath . '/order.json';
        $order = ['before' => [], 'after' => []];
        if (file_exists($orderFile)) {
            $orderData = json_decode(file_get_contents($orderFile), true);
            $order['before'] = $orderData['before'] ?? [];
            $order['after'] = $orderData['after'] ?? [];
        }

        // Rikiuoti BEFORE nuotraukas pagal order.json
        $orderedBefore = [];
        if (!empty($order['before'])) {
            foreach ($order['before'] as $filename) {
                $fullPath = "images/works/$category/$folder/$filename";
                if (in_array($fullPath, $before)) {
                    $orderedBefore[] = $fullPath;
                }
            }
            foreach ($before as $img) {
                if (!in_array($img, $orderedBefore)) {
                    $orderedBefore[] = $img;
                }
            }
            $before = $orderedBefore;
        } else {
            usort($before, 'sortImages');
        }

        // Rikiuoti AFTER nuotraukas pagal order.json
        $orderedAfter = [];
        $orderedAfterThumbs = [];
        if (!empty($order['after'])) {
            foreach ($order['after'] as $filename) {
                $fullPath = "images/works/$category/$folder/$filename";
                if (in_array($fullPath, $after)) {
                    $orderedAfter[] = $fullPath;
                    // Pridedame atitinkamą thumbnail
                    $thumbFile = str_replace('after-', 'thumb-after-', $filename);
                    $thumbPath = "images/works/$category/$folder/$thumbFile";
                    if (in_array($thumbPath, $afterThumbs)) {
                        $orderedAfterThumbs[] = $thumbPath;
                    }
                }
            }
            // Pridėti likusias
            foreach ($after as $img) {
                if (!in_array($img, $orderedAfter)) {
                    $orderedAfter[] = $img;
                    $thumbFile = str_replace('after-', 'thumb-after-', basename($img));
                    $thumbPath = "images/works/$category/$folder/$thumbFile";
                    if (in_array($thumbPath, $afterThumbs)) {
                        $orderedAfterThumbs[] = $thumbPath;
                    }
                }
            }
            $after = $orderedAfter;
            $afterThumbs = $orderedAfterThumbs;
        } else {
            usort($after, 'sortImages');
            usort($afterThumbs, 'sortImages');
        }

        usort($beforeThumbs, 'sortImages');

        if (empty($before) && empty($after)) continue;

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

               $isActive = empty($after); // Jei nėra after nuotraukų - projektas vykdomas

        $projects[] = [
            'title' => $title,
            'category' => $category,
            'categoryPath' => str_replace('\\', '/', $categoryPath),
            'folder' => $folder,
            'description' => $description,
            'before' => $before,
            'after' => $after,
            'beforeThumbs' => $beforeThumbs,
            'afterThumbs' => $afterThumbs,
            'isActive' => $isActive
        ];
    }
}

echo json_encode($projects, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);