<?php
header('Content-Type: application/json');
$projects = [];
$dir = 'projects/'; 

if (is_dir($dir)) {
    $folders = array_diff(scandir($dir), array('.', '..'));
    foreach ($folders as $folder) {
        $metaFile = $dir . $folder . '/info.json';
        if (file_exists($metaFile)) {
            $data = json_decode(file_get_contents($metaFile), true);
            $data['id'] = $folder; // Pridedame ID iš folderio pavadinimo
            
            // Patikriname, kokios nuotraukos yra aplanke
            $files = scandir($dir . $folder);
            $afterImages = [];
            $beforeImages = [];
            
            foreach ($files as $file) {
                if (strpos($file, 'after') !== false) $afterImages[] = $file;
                if (strpos($file, 'before') !== false) $beforeImages[] = $file;
            }
            
            $data['afterImages'] = $afterImages;
            $data['beforeImages'] = $beforeImages;
            
            // Jei info.json nėra kategorijos, priskiriame "Kita"
            if (!isset($data['category'])) $data['category'] = 'Kita';
            
            $projects[] = $data;
        }
    }
}
echo json_encode($projects);
?>