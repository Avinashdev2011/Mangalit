<?php
session_start();
if (!isset($_SESSION["is_admin"]) || $_SESSION["is_admin"] !== true) {
    header("Location: login");
    exit();
}

$presetsFile = '../data/presets.json';
if (!file_exists($presetsFile)) {
    if (!is_dir('../data')) {
        mkdir('../data', 0777, true);
    }
    file_put_contents($presetsFile, json_encode(['avatars' => [], 'backgrounds' => []]));
}

$presets = json_decode(file_get_contents($presetsFile), true);

$action = $_POST['action'] ?? '';
$type = $_POST['type'] ?? '';

if ($action === 'add' && !empty($_POST['url'])) {
    $url = filter_var($_POST['url'], FILTER_SANITIZE_URL);
    if ($type === 'avatar') {
        $presets['avatars'][] = $url;
        $presets['avatars'] = array_values(array_unique($presets['avatars']));
    } elseif ($type === 'background') {
        $presets['backgrounds'][] = $url;
        $presets['backgrounds'] = array_values(array_unique($presets['backgrounds']));
    }
} elseif ($action === 'delete') {
    $index = intval($_POST['index'] ?? -1);
    if ($index !== -1) {
        if ($type === 'avatar' && isset($presets['avatars'][$index])) {
            unset($presets['avatars'][$index]);
            $presets['avatars'] = array_values($presets['avatars']);
        } elseif ($type === 'background' && isset($presets['backgrounds'][$index])) {
            unset($presets['backgrounds'][$index]);
            $presets['backgrounds'] = array_values($presets['backgrounds']);
        }
    }
}

file_put_contents($presetsFile, json_encode($presets, JSON_PRETTY_PRINT));

header("Location: index.php?tab=ui_presets");
exit();
