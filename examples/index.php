<?php

/*
 * Demo cart. "Pay" opens the Lidio payment page in a popup (iframe);
 * "pay on a full page" redirects the browser instead.
 */

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$product = product();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cart – Lidio PHP SDK demo</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <div class="top">
        <div class="logo">mug<span>.</span>shop</div>
        <span class="badge"><?= lidio()->getConfig()->isProduction() ? 'Live' : 'Test environment' ?></span>
    </div>
</header>

<main>
    <h1>Your cart</h1>
    <div id="notice" class="notice" role="status" aria-live="polite"></div>

    <div class="layout">
        <section class="card item" aria-label="Cart item">
            <div class="thumb" aria-hidden="true">
                <svg viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg">
                    <ellipse cx="54" cy="100" rx="38" ry="6" fill="#c9d6ec"/>
                    <path d="M86 46h6a14 14 0 0 1 0 28h-6" fill="none" stroke="#2b5fb3" stroke-width="7" stroke-linecap="round"/>
                    <path d="M20 34h68v48a18 18 0 0 1-18 18H38a18 18 0 0 1-18-18z" fill="#2f6bc9"/>
                    <path d="M20 34h68v12c-10 6-24 6-34 0s-24-6-34 0z" fill="#4a86e0"/>
                    <ellipse cx="54" cy="34" rx="34" ry="6" fill="#1f4f9a"/>
                </svg>
            </div>
            <div>
                <h2><?= e($product['name']) ?></h2>
                <p>Stoneware, 350 ml. Dishwasher safe.</p>
                <div class="qty" aria-label="Quantity">
                    <button type="button" id="minus" aria-label="Decrease quantity">−</button>
                    <output id="qty">1</output>
                    <button type="button" id="plus" aria-label="Increase quantity">+</button>
                </div>
            </div>
            <div class="price">
                <div class="unit">Unit: <?= number_format($product['price'], 2) ?> TL</div>
                <div class="line-total" data-total></div>
            </div>
        </section>

        <aside class="card summary" aria-label="Order summary">
            <h2>Order summary</h2>
            <dl>
                <dt>Subtotal</dt><dd data-total></dd>
                <dt>Shipping</dt><dd class="free">Free</dd>
                <dt class="total">Total</dt><dd class="total" data-total></dd>
            </dl>
            <button type="button" class="pay" id="pay">Pay</button>
            <form method="post" action="start-payment.php" id="fullPage">
                <input type="hidden" name="quantity" id="qtyField" value="1">
                <button type="submit" class="alt">or pay on a full page</button>
            </form>
        </aside>
    </div>
</main>

<div class="overlay" id="overlay" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal-head">
            <h2 id="modalTitle">Secure payment</h2>
            <button type="button" class="close" id="close" aria-label="Close">×</button>
        </div>
        <div class="modal-body">
            <div class="loading" id="loading">Preparing the payment page…</div>
            <iframe id="frame" title="Lidio payment page" allow="payment"></iframe>
        </div>
    </div>
</div>

<script>
(function () {
    var UNIT_MINOR = <?= (int) round($product['price'] * 100) ?>; // display only; the server computes the amount
    var qty = 1;
    var $ = function (id) { return document.getElementById(id); };
    var overlay = $('overlay'), frame = $('frame'), loading = $('loading'), pay = $('pay'), notice = $('notice');

    function money(minor) {
        return (minor / 100).toLocaleString('tr-TR', { minimumFractionDigits: 2 }) + ' TL';
    }
    function render() {
        $('qty').textContent = qty;
        $('qtyField').value = qty;
        $('minus').disabled = qty <= 1;
        $('plus').disabled = qty >= 10;
        document.querySelectorAll('[data-total]').forEach(function (el) { el.textContent = money(UNIT_MINOR * qty); });
    }
    function showNotice(state, title, text) {
        notice.className = 'notice show ' + state;
        notice.textContent = '';
        var strong = document.createElement('strong');
        strong.textContent = title;
        notice.appendChild(strong);
        notice.appendChild(document.createTextNode(text));
    }
    function openModal() {
        loading.classList.remove('hidden');
        frame.style.height = '560px';
        overlay.classList.add('open');
        overlay.setAttribute('aria-hidden', 'false');
    }
    function closeModal() {
        overlay.classList.remove('open');
        overlay.setAttribute('aria-hidden', 'true');
        frame.removeAttribute('src');
        pay.disabled = false;
        pay.textContent = 'Pay';
    }

    $('minus').onclick = function () { if (qty > 1) { qty--; render(); } };
    $('plus').onclick = function () { if (qty < 10) { qty++; render(); } };
    $('close').onclick = closeModal;
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && overlay.classList.contains('open')) closeModal(); });
    frame.addEventListener('load', function () {
        if (frame.getAttribute('src')) { loading.classList.add('hidden'); pay.textContent = 'Payment window open'; }
    });

    pay.onclick = function () {
        pay.disabled = true;
        pay.textContent = 'Preparing…';
        notice.className = 'notice';
        openModal();
        fetch('start-payment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ quantity: qty })
        })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.ok) throw new Error(res.error || 'Payment could not be started.');
                frame.src = res.redirectUrl;
            })
            .catch(function (err) {
                closeModal();
                showNotice('error', 'Payment could not be started', ' ' + err.message);
            });
    };

    function fromLidio(origin) {
        try {
            var host = new URL(origin).hostname;
            return host === 'lidio.com' || host.slice(-10) === '.lidio.com';
        } catch (e) { return false; }
    }

    window.addEventListener('message', function (e) {
        var d = e.data || {};
        // Result posted by our own return.php (same origin) from inside the iframe.
        if (e.origin === window.location.origin && d.type === 'lidio-result') {
            closeModal();
            var titles = { paid: 'Payment successful', failed: 'Payment failed', pending: 'Payment pending', error: 'Something went wrong' };
            var text = ' ' + (d.message || '');
            if (d.charged) text += ' Charged: ' + d.charged + '.';
            if (d.orderId) text += ' Order: ' + d.orderId;
            showNotice(d.state, titles[d.state] || 'Payment result', text);
            if (d.state === 'paid') {
                pay.disabled = true; pay.textContent = 'Paid';
                $('minus').disabled = true; $('plus').disabled = true;
            }
            return;
        }
        // Messages from the Lidio payment page (documented: HeightChanged, ErrorOccurred, ...).
        if (!fromLidio(e.origin) || typeof d !== 'object') return;
        if (d.message === 'HeightChanged' && d.height) frame.style.height = (Number(d.height) + 20) + 'px';
        if (d.message === 'ErrorOccurred') console.warn('Lidio error', d.ErrorCode, d.ErrorMsg);
    });

    render();
})();
</script>
</body>
</html>
