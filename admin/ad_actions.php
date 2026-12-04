<?php
session_start();
require_once '../ad_helper.php';

// Check if user is logged in as admin
if (!isset($_SESSION["user_id"]) || !isset($_SESSION["is_admin"]) || $_SESSION["is_admin"] != true) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$action = $_POST['action'] ?? '';
$adsFile = '../data/ads.json';
$config = get_ad_config();

if ($action === 'set_ad_mode') {
    $mode = intval($_POST['mode'] ?? 1);
    $config['ad_mode'] = $mode;
    file_put_contents($adsFile, json_encode($config, JSON_PRETTY_PRINT));
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'save_ad') {
    $ad_name = $_POST['ad_name'] ?? '';
    if (isset($config['ads'][$ad_name])) {
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'code') === 0) {
                $config['ads'][$ad_name][$key] = $value;
            }
        }
        file_put_contents($adsFile, json_encode($config, JSON_PRETTY_PRINT));
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Ad configuration not found']);
    }
    exit;
}

if ($action === 'toggle_ad') {
    $ad_name = $_POST['ad_name'] ?? '';
    $status = isset($_POST['status']) ? intval($_POST['status']) : 0;
    
    if (isset($config['ads'][$ad_name])) {
        $config['ads'][$ad_name]['status'] = $status;
        file_put_contents($adsFile, json_encode($config, JSON_PRETTY_PRINT));
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Ad configuration not found']);
    }
    exit;
}

if ($action === 'toggle_detection') {
    $status = intval($_POST['status'] ?? 0);
    $config['vpn_adblock_lock'] = $status;
    file_put_contents($adsFile, json_encode($config, JSON_PRETTY_PRINT));
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'add_slot') {
    $slot_name = preg_replace('/[^a-zA-Z0-9_]/', '_', $_POST['slot_name'] ?? '');
    if (!empty($slot_name) && !isset($config['ads'][$slot_name])) {
        $config['ads'][$slot_name] = [
            'code1' => '', 'code2' => '', 'code3' => '', 'code4' => '', 'code5' => '', 'status' => 0
        ];
        file_put_contents($adsFile, json_encode($config, JSON_PRETTY_PRINT));
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid or duplicate slot name']);
    }
    exit;
}

if ($action === 'delete_slot') {
    $slot_name = $_POST['slot_name'] ?? '';
    if (isset($config['ads'][$slot_name])) {
        unset($config['ads'][$slot_name]);
        file_put_contents($adsFile, json_encode($config, JSON_PRETTY_PRINT));
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Slot not found']);
    }
    exit;
}

if ($action === 'add_provider') {
    $max = 0;
    foreach ($config['ads'] as $ad) {
        foreach ($ad as $k => $v) {
            if (preg_match('/code(\d+)/', $k, $m)) {
                $max = max($max, (int)$m[1]);
            }
        }
    }
    $newIdx = $max + 1;
    foreach ($config['ads'] as $name => $ad) {
        $config['ads'][$name]['code'.$newIdx] = '';
    }
    file_put_contents($adsFile, json_encode($config, JSON_PRETTY_PRINT));
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'delete_provider') {
    $targetIdx = intval($_POST['index'] ?? 0);
    if ($targetIdx > 0) {
        foreach ($config['ads'] as $name => &$ad) {
            $newAd = ['status' => $ad['status']];
            $innerIdx = 1;
            // Iterate up to 99 to be safe with dynamic keys
            for ($i = 1; $i <= 99; $i++) {
                if ($i == $targetIdx) continue;
                if (isset($ad['code'.$i])) {
                    $newAd['code'.$innerIdx] = $ad['code'.$i];
                    $innerIdx++;
                }
            }
            $ad = $newAd;
        }
        if ($config['ad_mode'] == $targetIdx) $config['ad_mode'] = 1;
        else if ($config['ad_mode'] > $targetIdx && $config['ad_mode'] != 99) $config['ad_mode']--;
        
        file_put_contents($adsFile, json_encode($config, JSON_PRETTY_PRINT));
        echo json_encode(['success' => true]);
    }
    exit;
}

echo json_encode(['success' => false, 'error' => 'Invalid action']);
?>
