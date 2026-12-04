<?php
// Ad Helper - Ad Management System
// Centered and Responsive Ad Helper using JSON for persistence
function get_ad_config() {
    $adsFile = __DIR__ . '/data/ads.json';
    if (!file_exists($adsFile)) {
        // Initial default structure
        $default_config = [
            'ad_mode' => 1, // 1: Provider 1, 2: Provider 2, 3: All Off
            'vpn_adblock_lock' => 0, // 0: Off, 1: On
            'ads' => [
                'Banner_300x250' => ['code1' => '', 'code2' => '', 'code3' => '', 'code4' => '', 'code5' => '', 'status' => 0],
                'Banner_728x90' => ['code1' => '', 'code2' => '', 'code3' => '', 'code4' => '', 'code5' => '', 'status' => 0],
                'Banner_160x600' => ['code1' => '', 'code2' => '', 'code3' => '', 'code4' => '', 'code5' => '', 'status' => 0],
                'Banner_160x300' => ['code1' => '', 'code2' => '', 'code3' => '', 'code4' => '', 'code5' => '', 'status' => 0],
                'Banner_468x60' => ['code1' => '', 'code2' => '', 'code3' => '', 'code4' => '', 'code5' => '', 'status' => 0],
                'Smartlink' => ['code1' => '', 'code2' => '', 'code3' => '', 'code4' => '', 'code5' => '', 'status' => 0],
                'Popunder' => ['code1' => '', 'code2' => '', 'code3' => '', 'code4' => '', 'code5' => '', 'status' => 0],
                'Social_Bar' => ['code1' => '', 'code2' => '', 'code3' => '', 'code4' => '', 'code5' => '', 'status' => 0],
                'Banner_320x50' => ['code1' => '', 'code2' => '', 'code3' => '', 'code4' => '', 'code5' => '', 'status' => 0],
                'Native_Banner_4_1' => ['code1' => '', 'code2' => '', 'code3' => '', 'code4' => '', 'code5' => '', 'status' => 0]
            ]
        ];

        // Migrate old data if it exists
        if (file_exists($adsFile)) {
            $oldData = json_decode(file_get_contents($adsFile), true);
            foreach ($oldData as $name => $data) {
                if (isset($default_config['ads'][$name])) {
                    $default_config['ads'][$name]['code1'] = $data['code'] ?? '';
                    $default_config['ads'][$name]['status'] = $data['status'] ?? 0;
                }
            }
        }

        if (!is_dir(__DIR__ . '/data')) mkdir(__DIR__ . '/data', 0777, true);
        file_put_contents($adsFile, json_encode($default_config, JSON_PRETTY_PRINT));
        return $default_config;
    }
    
    $configs = json_decode(file_get_contents($adsFile), true);
    if (!$configs || !is_array($configs)) {
        return ['ad_mode' => 1, 'vpn_adblock_lock' => 0, 'ads' => []];
    }
    
    // Ensure new structure
    if (!isset($configs['ad_mode']) && !empty($configs)) {
        $new_config = ['ad_mode' => 1, 'vpn_adblock_lock' => 0, 'ads' => []];
        foreach($configs as $k => $v) {
            if ($k === 'ad_mode' || $k === 'vpn_adblock_lock') continue;
            $new_config['ads'][$k] = [
                'code1' => $v['code'] ?? $v['code1'] ?? '', 
                'code2' => $v['code2'] ?? '', 
                'code3' => $v['code3'] ?? '', 
                'code4' => $v['code4'] ?? '', 
                'code5' => $v['code5'] ?? '', 
                'status' => $v['status'] ?? 0
            ];
        }
        file_put_contents($adsFile, json_encode($new_config, JSON_PRETTY_PRINT));
        return $new_config;
    }

    return $configs;
}

function get_ad($ad_name) {
    $config = get_ad_config();
    $mode = intval($config['ad_mode'] ?? 1);
    
    if ($mode === 99) return ''; 

    if (isset($config['ads'][$ad_name])) {
        $ad = $config['ads'][$ad_name];
        if (isset($ad['status']) && $ad['status'] == 1) {
            return $ad['code' . $mode] ?? '';
        }
    }
    return '';
}

function render_ad($desktop_ad, $mobile_ad = null) {
    $config = get_ad_config();
    if (intval($config['ad_mode'] ?? 1) === 99) return '';

    $desktop_code = get_ad($desktop_ad);
    $mobile_code = $mobile_ad ? get_ad($mobile_ad) : $desktop_code;

    // Fallback if the requested mobile slot doesn't exist but the desktop one does
    if ($mobile_ad && empty($mobile_code) && !empty($desktop_code)) {
        $mobile_code = $desktop_code;
    }

    if (empty($desktop_code) && empty($mobile_code)) return '';

    static $style_rendered = false;
    $html = '';
    
    if (!$style_rendered) {
        $html .= '<style>
            .mangalit-ad-wrapper .ad-desktop-only, .ad-desktop-only { display: block !important; }
            .mangalit-ad-wrapper .ad-mobile-only, .ad-mobile-only { display: none !important; }
            @media (max-width: 768px) {
                .mangalit-ad-wrapper .ad-desktop-only, .ad-desktop-only { display: none !important; }
                .mangalit-ad-wrapper .ad-mobile-only, .ad-mobile-only { display: block !important; }
            }
        </style>';
        $style_rendered = true;
    }

    $html .= '<div class="mangalit-ad-wrapper" style="display: flex; justify-content: center; align-items: center; margin: 20px 0; width: 100%; overflow: hidden; position: relative; z-index: 10;">';
    
    if (!empty($desktop_code)) {
        $html .= '<div class="ad-desktop-only">' . $desktop_code . '</div>';
    }
    
    // Only render mobile div if it differs from desktop or was explicitly requested
    if (!empty($mobile_code) && ($mobile_code !== $desktop_code || $mobile_ad)) {
        $html .= '<div class="ad-mobile-only">' . $mobile_code . '</div>';
    }
    
    $html .= '</div>';
    return $html;
}

// Helper for Smartlink (URL only)
function get_smartlink_url() {
    $config = get_ad_config();
    $mode = intval($config['ad_mode'] ?? 1);
    if ($mode === 99) return '';
    return $config['ads']['Smartlink']['code' . $mode] ?? '';
}

// Render Popunder with 1-hour frequency check
function render_popunder() {
    $config = get_ad_config();
    $mode = intval($config['ad_mode'] ?? 1);
    if ($mode === 99) return '';
    
    if (!isset($config['ads']['Popunder'])) return '';
    $ad = $config['ads']['Popunder'];
    if (isset($ad['status']) && $ad['status'] == 0) return '';

    $code = $ad['code' . $mode] ?? '';
    if (empty($code)) return '';

    return '
    <script>
    (function() {
        function setCookie(n, v, d) {
            var e = "";
            if (d) {
                var date = new Date();
                date.setTime(date.getTime() + (d * 24 * 60 * 60 * 1000));
                e = "; expires=" + date.toUTCString();
            }
            document.cookie = n + "=" + (v || "") + e + "; path=/; SameSite=Lax";
        }
        function getCookie(n) {
            var nameEQ = n + "=";
            var ca = document.cookie.split(";");
            for(var i=0;i < ca.length;i++) {
                var c = ca[i];
                while (c.charAt(0)==" ") c = c.substring(1,c.length);
                if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length,c.length);
            }
            return null;
        }
        if (!getCookie("mng_pop_f")) {
            var div = document.createElement("div");
            div.innerHTML = ' . json_encode($code) . ';
            var script = div.querySelector("script");
            if (script) {
                var newScript = document.createElement("script");
                if (script.src) newScript.src = script.src;
                else newScript.textContent = script.textContent;
                document.body.appendChild(newScript);
            } else {
                document.body.appendChild(div);
            }
            setCookie("mng_pop_f", "1", 1/48); // 30 mins
        }
    })();
    </script>';
}

// Render Social Bar Ad
function render_social_bar() {
    $config = get_ad_config();
    $mode = intval($config['ad_mode'] ?? 1);
    if ($mode === 99) return '';
    
    if (!isset($config['ads']['Social_Bar'])) return '';
    $ad = $config['ads']['Social_Bar'];
    if (isset($ad['status']) && $ad['status'] == 0) return '';

    return $ad['code' . $mode] ?? '';
}

// Render Sticky Footer Ad
function render_sticky_footer() {
    $config = get_ad_config();
    $mode = intval($config['ad_mode'] ?? 1);
    if ($mode === 99) return '';
    
    if (!isset($config['ads']['Sticky_Footer'])) return '';
    $ad = $config['ads']['Sticky_Footer'];
    if (isset($ad['status']) && $ad['status'] == 0) return '';

    $code = $ad['code' . $mode] ?? '';
    if (empty($code)) return '';

    return '
    <div id="mangalit-sticky-footer" style="position: fixed; bottom: 0; left: 0; right: 0; z-index: 9999; display: flex; justify-content: center; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); border-top: 1px solid rgba(255,255,255,0.1); transition: transform 0.3s ease;">
        <div style="position: relative; max-width: 100%; overflow: hidden;">
            <button onclick="this.parentElement.parentElement.style.display=\'none\'" style="position: absolute; top: 0; right: 0; width: 25px; height: 25px; background: #ef4444; color: white; border: none; cursor: pointer; z-index: 10001; font-weight: bold;">×</button>
            <div class="mangalit-ad-wrapper">' . $code . '</div>
        </div>
    </div>';
}
