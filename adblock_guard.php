<?php
function adblock_get_ip() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_REAL_IP'])) return $_SERVER['HTTP_X_REAL_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

function adblock_check_server_side() {
    // Force re-check if testing OR session not set
    if (isset($_GET['adb_test']) || !isset($_SESSION['__adb_vpn_status'])) {
        $suspicious = false;
        $ip = adblock_get_ip();
        
        // 1. Streamlined Header Scan (Focusing on obvious proxies only)
        $proxy_headers = [
            'HTTP_PROXY_CONNECTION', 'HTTP_X_PROXY_ID', 'HTTP_X_BLUECOAT_VIA', 'HTTP_X_SP_CLIENT_IP'
        ];
        foreach ($proxy_headers as $h) {
            if (!empty($_SERVER[$h])) {
                $suspicious = true; break;
            }
        }

        // 2. Proxy Detection (API with cURL fallback) - Removing 'hosting' as it flags many residential ISPs
        if (!$suspicious && $ip && $ip !== '127.0.0.1' && $ip !== '::1') {
            $url = "http://ip-api.com/json/{$ip}?fields=status,proxy,countryCode";
            $res = null;
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 2);
                $res = curl_exec($ch);
                curl_close($ch);
            } elseif (ini_get('allow_url_fopen')) {
                $ctx = stream_context_create(['http' => ['timeout' => 2]]);
                $res = @file_get_contents($url, false, $ctx);
            }
            
            if ($res) {
                $data = json_decode($res, true);
                if ($data && $data['status'] === 'success') {
                    if (!empty($data['proxy'])) {
                        $suspicious = true;
                    }
                    $_SESSION['__adb_country'] = $data['countryCode'] ?? '';
                }
            }
        }
        $_SESSION['__adb_vpn_status'] = $suspicious;
    }
    return $_SESSION['__adb_vpn_status'];
}

$_adb_vpn_detected = adblock_check_server_side();

$_adb_config = function_exists('get_ad_config') ? get_ad_config() : [];
$_adb_lock_enabled = intval($_adb_config['vpn_adblock_lock'] ?? 0) === 1;
$_adb_allow_dismiss = intval($_adb_config['adb_allow_dismiss'] ?? 1) === 1;


$_adb_chars = 'abcdefghijklmnopqrstuvwxyz';
$_adb_rand = function($len) use ($_adb_chars) {
    $out = '';
    for ($i = 0; $i < $len; $i++) $out .= $_adb_chars[mt_rand(0, 25)];
    return $out;
};

$_adb_bait_id    = $_adb_rand(6) . '_' . $_adb_rand(4);
$_adb_bait_class = 'ad-unit-' . $_adb_rand(5) . ' adsbox';
$_adb_bait_id2   = 'AdSense_' . $_adb_rand(6);
$_adb_bait_class2= 'ad-placement ' . $_adb_rand(4) . '-banner';
$_adb_overlay_id = 'adb_gate_' . $_adb_rand(8);
?>
<div id="<?php echo $_adb_overlay_id; ?>" style="display:none;position:fixed;inset:0;z-index:2147483647;overflow:hidden;" aria-modal="true" role="dialog">
    <div style="position:absolute;inset:0;backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);background:rgba(0,0,0,0.88);"></div>
    <div style="position:relative;z-index:1;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:1.5rem;">
        <div style="position:relative;background:linear-gradient(135deg,#18181b 0%,#111113 100%);border:1px solid rgba(239,68,68,0.25);border-radius:1.5rem;padding:2.5rem 2rem;max-width:480px;width:100%;text-align:center;box-shadow:0 25px 60px rgba(0,0,0,0.7);">
            <div style="width:72px;height:72px;background:rgba(239,68,68,0.12);border:1px solid rgba(239,68,68,0.3);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                </svg>
            </div>
            <h2 style="color:#fff;font-size:1.35rem;font-weight:900;letter-spacing:-0.03em;text-transform:uppercase;margin-bottom:0.75rem;">Ad Blocker Detected</h2>
            <p style="color:#a1a1aa;font-size:0.875rem;line-height:1.7;margin-bottom:2rem;">Ads help keep this website free. Please disable your ad blocker or VPN to continue.</p>
            <div style="background:rgba(239,68,68,0.07);border:1px solid rgba(239,68,68,0.15);border-radius:0.75rem;padding:0.9rem 1rem;margin-bottom:1.75rem;">
                <p style="color:#fca5a5;font-size:0.78rem;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;margin:0;">
                    How to disable: Click your browser extension icon → Turn off for this site → Reload
                </p>
            </div>
            <div style="display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap;">
                <button onclick="window.location.href=window.location.pathname+'?adb_test='+Date.now()" style="background:#ef4444;color:#fff;border:none;border-radius:0.875rem;padding:0.75rem 1.75rem;font-weight:800;font-size:0.85rem;text-transform:uppercase;letter-spacing:0.07em;cursor:pointer;transition:background 0.2s;" onmouseover="this.style.background='#dc2626'" onmouseout="this.style.background='#ef4444'">
                    Reload Page
                </button>
                <button onclick="window.location.href=window.location.pathname+'?adb_test='+Date.now()" style="background:rgba(255,255,255,0.07);color:#d4d4d8;border:1px solid rgba(255,255,255,0.12);border-radius:0.875rem;padding:0.75rem 1.75rem;font-weight:800;font-size:0.85rem;text-transform:uppercase;letter-spacing:0.07em;cursor:pointer;" onmouseover="this.style.background='rgba(255,255,255,0.13)'" onmouseout="this.style.background='rgba(255,255,255,0.07)'">
                    Retry Check
                </button>
            </div>
            <?php if ($_adb_allow_dismiss): ?>
            <button onclick="hideGate(true)" style="position:absolute;top:1rem;right:1rem;background:rgba(255,255,255,0.05);color:#71717a;border:1px solid rgba(255,255,255,0.1);width:32px;height:32px;border-radius:0.75rem;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all 0.2s;z-index:10;" onmouseover="this.style.background='rgba(239,68,68,0.1)';this.style.color='#ef4444';this.style.borderColor='rgba(239,68,68,0.3)'" onmouseout="this.style.background='rgba(255,255,255,0.05)';this.style.color='#71717a';this.style.borderColor='rgba(255,255,255,0.1)'">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
            <button onclick="hideGate(true)" style="background:transparent;color:#71717a;border:none;font-size:0.75rem;font-weight:600;text-decoration:underline;cursor:pointer;margin-top:2rem;width:100%;text-align:center;letter-spacing:0.05em;opacity:0.6;transition:opacity 0.2s;" onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.6'">
                CONTINUE TO SITE WITHOUT DISABLING
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<div id="<?php echo $_adb_bait_id; ?>" class="<?php echo $_adb_bait_class; ?>" style="width:1px;height:1px;position:absolute;left:-9999px;top:-9999px;pointer-events:none;" aria-hidden="true"></div>
<div id="<?php echo $_adb_bait_id2; ?>" class="<?php echo $_adb_bait_class2; ?>" style="width:1px;height:1px;position:absolute;left:-9999px;top:-9999px;pointer-events:none;" aria-hidden="true"></div>

<script src="/ads.js"></script>
<script>
(function(){
    var OVERLAY_ID = '<?php echo $_adb_overlay_id; ?>';
    var BAIT_ID    = '<?php echo $_adb_bait_id; ?>';
    var BAIT_ID2   = '<?php echo $_adb_bait_id2; ?>';
    var LOCK       = <?php echo $_adb_lock_enabled ? 'true' : 'false'; ?>;
    var VPN_FLAG   = <?php echo $_adb_vpn_detected ? 'true' : 'false'; ?>;
    var DB_COUNTRY = '<?php echo $_SESSION['__adb_country'] ?? ''; ?>';
    var TEST_MODE  = <?php echo isset($_GET['adb_test']) ? 'true' : 'false'; ?>;
    var detected   = false;
    var dismissed  = false;
    var fail_count = 0;
    var max_fails  = 3; // Trigger only after 3 consecutive failures

    function showGate(reason) {
        if (!LOCK || detected || dismissed) return;
        fail_count++;
        if (fail_count < max_fails && !reason.includes('VPN')) {
            console.log('Adblock check warning (' + fail_count + '/' + max_fails + '): ' + reason);
            return;
        }
        
        detected = true;
        var el = document.getElementById(OVERLAY_ID);
        if (el) {
            el.style.display = 'block';
            document.body.style.overflow = 'hidden';
            document.body.style.pointerEvents = 'none';
            el.style.pointerEvents = 'all';
            console.warn('Access restricted due to: ' + reason);
        }
    }

    function hideGate(userDismissed) {
        if (userDismissed) dismissed = true;
        var el = document.getElementById(OVERLAY_ID);
        if (el) el.style.display = 'none';
        document.body.style.overflow = '';
        document.body.style.pointerEvents = '';
        if (userDismissed) {
            detected = false;
            fail_count = 0;
        }
    }

    window.hideGate = hideGate;
    window.showGate = showGate;

    function checkBaitElement() {
        var b1 = document.getElementById(BAIT_ID);
        var b2 = document.getElementById(BAIT_ID2);
        if (!b1 || !b2) return true;
        var s1 = window.getComputedStyle(b1);
        var s2 = window.getComputedStyle(b2);
        return (
            s1.display === 'none' || s1.visibility === 'hidden' || s1.opacity === '0' ||
            s2.display === 'none' || s2.visibility === 'hidden' || s2.opacity === '0' ||
            b1.offsetParent === null || b1.offsetHeight === 0 ||
            b2.offsetParent === null || b2.offsetHeight === 0
        );
    }

    function checkBaitHeight(callback) {
        var bait = document.createElement('div');
        bait.className = 'ad-banner ads adsbygoogle pub_300x250 pub_728x90 text-ads';
        bait.style.cssText = 'width:1px !important;height:1px !important;position:absolute !important;left:-9000px !important;top:-9000px !important;';
        document.body.appendChild(bait);
        setTimeout(function() {
            var s = window.getComputedStyle(bait);
            var blocked = (s.display === 'none' || s.visibility === 'hidden' || bait.offsetHeight === 0);
            document.body.removeChild(bait);
            callback(blocked);
        }, 300);
    }

    function runChecks() {
        if (!LOCK || detected || dismissed) return;

        // 1. VPN PHP Check
        if (VPN_FLAG === true) {
            showGate('VPN/Proxy Filter');
            return;
        }

        // 2. Script Bait
        if (window.__adb_loaded === undefined) {
            showGate('Script Blocked');
            return;
        }

        // 3. Static Elements
        if (checkBaitElement()) {
            showGate('Bait Elements Hidden');
            return;
        }

        // 4. Dynamic Height
        checkBaitHeight(function(isBlocked) {
            if (isBlocked) {
                showGate('Dynamic Height Block');
            } else {
                // If all passed, reset fail count
                fail_count = 0;
                hideGate();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(runChecks, 1500); // Wait for things to settle
            setInterval(runChecks, 12000);
        });
    } else {
        setTimeout(runChecks, 1500);
        setInterval(runChecks, 12000);
    }
})();
</script>
