<?php
$flashMessages = [];
if (isset($this) && isset($this->session)) {
    $flashMap = [
        'success'  => 'success',
        'Loggedin' => 'success',
        'error'    => 'error',
        'warning'  => 'warning',
        'info'     => 'message',
    ];
    foreach ($flashMap as $key => $type) {
        $msg = $this->session->flashdata($key);
        if (!empty($msg)) {
            $flashMessages[] = [
                'type'    => $type,
                'message' => trim(strip_tags((string) $msg)),
            ];
        }
    }
}
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/alertify.min.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/themes/default.min.css" />
<script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/alertify.min.js"></script>
<script>
(function () {
    function fallbackToast(type, msg) {
        let host = document.getElementById('sd-fallback-notifier');
        if (!host) {
            host = document.createElement('div');
            host.id = 'sd-fallback-notifier';
            host.style.cssText = 'position:fixed;top:76px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;max-width:360px;';
            document.body.appendChild(host);
        }
        const el = document.createElement('div');
        el.className = 'sd-toast-fallback sd-toast-fallback--' + type;
        el.textContent = String(msg || '');
        host.appendChild(el);
        setTimeout(() => { el.remove(); }, 4000);
    }

    if (typeof window.alertify !== 'undefined') {
        alertify.set('notifier', 'position', 'top-right');
        alertify.set('notifier', 'delay', 4);
        alertify.defaults.transition = 'fade';
        alertify.defaults.glossary.title = 'Ticketing';
        alertify.defaults.glossary.ok = 'Confirm';
        alertify.defaults.glossary.cancel = 'Cancel';

        window.notify = {
            success: (msg, delay) => alertify.success(msg, delay),
            error:   (msg, delay) => alertify.error(msg, delay),
            warning: (msg, delay) => alertify.warning(msg, delay),
            info:    (msg, delay) => alertify.message(msg, delay),
            confirm: (title, msg, onOk, onCancel) => alertify.confirm(title, msg, onOk, onCancel || function () {}),
        };
    } else {
        window.notify = {
            success: (msg) => fallbackToast('success', msg),
            error:   (msg) => fallbackToast('error', msg),
            warning: (msg) => fallbackToast('warning', msg),
            info:    (msg) => fallbackToast('message', msg),
            confirm: (title, msg, onOk) => { if (window.confirm(msg)) onOk(); },
        };
    }

    const queued = <?= json_encode($flashMessages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    if (Array.isArray(queued) && queued.length) {
        const flush = function () {
            queued.forEach(function (item) {
                if (item.type === 'success') window.notify.success(item.message);
                else if (item.type === 'error') window.notify.error(item.message);
                else if (item.type === 'warning') window.notify.warning(item.message);
                else window.notify.info(item.message);
            });
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', flush);
        } else {
            flush();
        }
    }
})();
</script>
