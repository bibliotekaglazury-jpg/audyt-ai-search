<?php
/**
 * Audyt Sklepu pod kątem AI Search
 * Dashboard View (Shoper AppStore iframe)
 */
header_remove('X-Frame-Options');
header("Content-Security-Policy: frame-ancestors https://*.shoparena.pl https://*.shoper.pl https://booster-engine.pl 'self'");
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('X-LiteSpeed-Cache-Control: no-cache');

$shopUrl = rtrim($_GET['shop_url'] ?? $_GET['shop'] ?? '', '/');
?>
<!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Audyt Sklepu pod kątem AI Search</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root {
    --bg: #F5F7FB;
    --white: #FFFFFF;
    --text: #1A1A2E;
    --text-muted: #6B7280;
    --text-light: #9CA3AF;
    --blue: #2563EB;
    --blue-dark: #1D4ED8;
    --blue-light: #EFF6FF;
    --blue-glow: rgba(37,99,235,0.15);
    --green: #10B981;
    --green-bg: #ECFDF5;
    --border: #E5E7EB;
    --border-focus: #2563EB;
    --radius: 12px;
    --radius-sm: 8px;
    --shadow: 0 1px 3px rgba(0,0,0,0.08);
    --shadow-lg: 0 4px 24px rgba(0,0,0,0.08);
}

* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: 'Inter', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    -webkit-font-smoothing: antialiased;
    padding: 24px;
}

.layout {
    max-width: 1100px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 28px;
    align-items: stretch;
}

/* ── LEFT: HERO ── */
.hero {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.hero-card {
    background: var(--white);
    border-radius: 16px;
    padding: 40px 36px 36px;
    box-shadow: var(--shadow);
    position: relative;
    overflow: hidden;
    min-height: 300px;
}

/* ── Robot Illustration ── */
.hero-illustration-img {
    position: absolute;
    right: -20px; top: -20px;
    width: 260px; height: 260px;
    object-fit: contain;
    z-index: 1;
    pointer-events: none;
    opacity: 0.95;
    mix-blend-mode: multiply;
    filter: contrast(1.1) brightness(1.05);
}

.status-badge {
    display: inline-flex;
    align-items: center; gap: 8px;
    font-size: 11px; font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: var(--green);
    margin-bottom: 20px;
}
.status-dot {
    width: 10px; height: 10px;
    background: var(--green);
    border-radius: 50%;
    animation: pulse 2s ease infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.4; }
}

.hero-title {
    font-size: 52px;
    font-weight: 900;
    line-height: 1.0;
    letter-spacing: -2px;
    color: var(--text);
    margin-bottom: 22px;
}

.hero-desc {
    font-size: 16px;
    color: var(--text);
    line-height: 1.7;
    font-weight: 600;
}
.hero-sub {
    font-size: 15px;
    color: var(--text-light);
    margin-top: 10px;
    font-style: italic;
    font-weight: 400;
}

/* ── CO OTRZYMASZ ── */
.features-card {
    background: var(--white);
    border-radius: 16px;
    padding: 28px 32px 24px;
    box-shadow: var(--shadow);
}
.features-title {
    font-size: 13px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: var(--blue);
    margin-bottom: 18px;
}
.features-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px 24px;
}
.feat {
    display: flex; align-items: center; gap: 10px;
    font-size: 14px; font-weight: 500; color: var(--text);
}
.feat-icon {
    width: 26px; height: 26px; border-radius: 50%;
    background: var(--blue);
    color: #fff; font-size: 12px; font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}

/* ── TRUST BADGES ── */
.trust-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.trust-card {
    background: var(--white);
    border-radius: 16px;
    padding: 22px 20px;
    box-shadow: var(--shadow);
    display: flex; align-items: flex-start; gap: 14px;
    position: relative;
}
.trust-icon {
    width: 48px; height: 48px; border-radius: 50%;
    background: var(--blue-light);
    border: 1.5px solid rgba(37,99,235,0.15);
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
}
.trust-icon svg {
    width: 22px; height: 22px;
    stroke: var(--blue);
    fill: none;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.trust-label {
    font-size: 12px; font-weight: 800; color: var(--text);
    text-transform: uppercase; letter-spacing: 0.5px;
    margin-bottom: 4px;
}
.trust-desc { font-size: 12px; color: var(--text-muted); line-height: 1.5; }
.trust-desc strong { color: var(--text); }

.trust-progress {
    grid-column: 1 / -1;
    display: flex; justify-content: center;
    padding-top: 4px;
}
.trust-progress-bar {
    width: 60px; height: 4px;
    background: var(--blue);
    border-radius: 2px;
}

/* ── RIGHT: FORM ── */
.form-card {
    background: var(--white);
    border-radius: var(--radius);
    padding: 32px 28px;
    box-shadow: var(--shadow-lg);
    border: 1px solid var(--border);
}

.form-section-title {
    font-size: 12px; font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: var(--text);
    margin-bottom: 16px;
    padding-bottom: 8px;
    border-bottom: 2px solid var(--blue);
    display: inline-block;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 14px;
}
.form-row.full { grid-template-columns: 1fr; }

.field { display: flex; flex-direction: column; gap: 4px; }
.field label {
    font-size: 11px; font-weight: 600; color: var(--text-muted);
    text-transform: uppercase; letter-spacing: 0.5px;
}

.input-wrap {
    position: relative;
    display: flex; align-items: center;
}
.input-icon {
    position: absolute; left: 12px;
    font-size: 14px; color: var(--text-light);
    pointer-events: none;
}
.input-wrap input,
.input-wrap select,
.input-wrap textarea {
    width: 100%;
    padding: 11px 14px 11px 38px;
    border: 1.5px solid var(--border);
    border-radius: var(--radius-sm);
    font-family: 'Inter', sans-serif;
    font-size: 13px;
    color: var(--text);
    background: var(--white);
    transition: border-color 0.2s, box-shadow 0.2s;
    outline: none;
}
.input-wrap input:focus,
.input-wrap select:focus,
.input-wrap textarea:focus {
    border-color: var(--border-focus);
    box-shadow: 0 0 0 3px var(--blue-glow);
}
.input-wrap input::placeholder,
.input-wrap textarea::placeholder {
    color: var(--text-light);
}
.input-wrap select {
    appearance: none;
    cursor: pointer;
    padding-right: 32px;
}
.select-arrow {
    position: absolute; right: 12px;
    font-size: 10px; color: var(--text-light);
    pointer-events: none;
}
.input-wrap textarea {
    resize: vertical;
    min-height: 72px;
    padding-left: 14px;
}
.input-wrap.no-icon input,
.input-wrap.no-icon select,
.input-wrap.no-icon textarea {
    padding-left: 14px;
}

.form-divider {
    margin: 20px 0 16px;
    border: none;
    border-top: 1px solid var(--border);
}

/* ── CHANNELS ── */
.channels-title {
    font-size: 12px; font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: var(--text);
    margin-bottom: 12px;
}
.channels-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}
.ch-item {
    display: flex; align-items: center; gap: 8px;
    cursor: pointer;
    font-size: 13px; font-weight: 500; color: var(--text);
    padding: 6px 0;
    user-select: none;
}
.ch-item input[type="checkbox"] {
    display: none;
}
.ch-box {
    width: 22px; height: 22px; border-radius: 5px;
    border: 2px solid var(--border);
    display: flex; align-items: center; justify-content: center;
    transition: all 0.15s;
    flex-shrink: 0;
    font-size: 12px; color: #fff; font-weight: 700;
}
.ch-item input:checked + .ch-box {
    background: var(--blue);
    border-color: var(--blue);
}
.ch-other-input {
    border: 1.5px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 6px 10px;
    font-size: 12px;
    font-family: 'Inter', sans-serif;
    color: var(--text);
    outline: none;
    width: 140px;
    transition: border-color 0.2s;
}
.ch-other-input:focus {
    border-color: var(--blue);
}

/* ── SUBMIT ── */
.submit-area { margin-top: 22px; }
.btn-submit {
    width: 100%;
    padding: 15px 24px;
    border: none;
    border-radius: var(--radius-sm);
    background: linear-gradient(135deg, var(--blue), var(--blue-dark));
    color: #fff;
    font-family: 'Inter', sans-serif;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    display: flex; align-items: center; justify-content: center; gap: 8px;
    transition: all 0.2s;
    box-shadow: 0 4px 16px rgba(37,99,235,0.3);
    letter-spacing: 0.5px;
}
.btn-submit:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 24px rgba(37,99,235,0.4);
}
.btn-submit:active { transform: translateY(0); }
.btn-submit:disabled {
    opacity: 0.6; cursor: not-allowed; transform: none;
}

.submit-note {
    font-size: 10px;
    color: var(--text-light);
    text-align: center;
    margin-top: 10px;
    display: flex; align-items: center; justify-content: center; gap: 4px;
}

/* ── SUCCESS STATE ── */
.success-overlay {
    display: none;
    position: absolute; inset: 0;
    background: var(--white);
    border-radius: var(--radius);
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 16px;
    z-index: 10;
    padding: 40px;
    text-align: center;
}
.success-overlay.active { display: flex; }
.success-icon {
    width: 64px; height: 64px; border-radius: 50%;
    background: var(--green-bg); color: var(--green);
    font-size: 28px; display: flex; align-items: center; justify-content: center;
}
.success-title { font-size: 18px; font-weight: 700; }
.success-desc { font-size: 13px; color: var(--text-muted); line-height: 1.5; max-width: 320px; }

/* ── RESPONSIVE ── */
@media (max-width: 768px) {
    .layout { grid-template-columns: 1fr; }
    .hero-title { font-size: 32px; }
    .features-grid { grid-template-columns: 1fr; }
    .form-row { grid-template-columns: 1fr; }
    .channels-grid { grid-template-columns: 1fr; }
    .trust-row { grid-template-columns: 1fr; }
}
</style>
</head>
<body>

<div class="layout">

    <!-- LEFT: HERO -->
    <div class="hero">
        <div class="hero-card">
            <!-- Robot Illustration -->
            <img src="chart.png" alt="AI Network" class="hero-illustration-img">

            <div class="status-badge">
                <span class="status-dot"></span>
                Zamówienie potwierdzone
            </div>
            <h1 class="hero-title">AI SEARCH<br>AUDIT</h1>
            <p class="hero-desc">
                Audyt AI Search został zamówiony.<br>
                Twój sklep został dodany do kolejki analizy.
            </p>
            <p class="hero-sub">Prześlij dane sklepu, aby rozpocząć analizę.</p>
        </div>

        <div class="features-card">
            <div class="features-title">Co otrzymasz?</div>
            <div class="features-grid">
                <div class="feat"><span class="feat-icon">✓</span> Audyt AI Search</div>
                <div class="feat"><span class="feat-icon">✓</span> Analizę treści i kategorii</div>
                <div class="feat"><span class="feat-icon">✓</span> Analizę techniczną SEO</div>
                <div class="feat"><span class="feat-icon">✓</span> Raport PDF</div>
                <div class="feat"><span class="feat-icon">✓</span> Analizę Google Search Console</div>
                <div class="feat"><span class="feat-icon">✓</span> Plan działań krok po kroku</div>
            </div>
        </div>

        <div class="trust-row">
            <div class="trust-card">
                <div class="trust-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <div>
                    <div class="trust-label">Bezpieczeństwo danych</div>
                    <div class="trust-desc">Twoje dane są bezpieczne. Wykorzystujemy je wyłącznie do realizacji audytu.</div>
                </div>
            </div>
            <div class="trust-card">
                <div class="trust-icon">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div>
                    <div class="trust-label">Czas realizacji</div>
                    <div class="trust-desc"><strong>2–5 dni roboczych</strong><br>Otrzymasz e-mail z informacją o postępach prac.</div>
                </div>
            </div>
            <div class="trust-progress"><div class="trust-progress-bar"></div></div>
        </div>
    </div>

    <!-- RIGHT: FORM -->
    <div class="form-card" style="position:relative;">
        <div class="success-overlay" id="successOverlay">
            <div class="success-icon">✓</div>
            <div class="success-title">Audyt rozpoczęty!</div>
            <div class="success-desc">Twoje dane zostały zapisane. Otrzymasz e-mail z wynikami audytu w ciągu 2–5 dni roboczych.</div>
        </div>

        <form id="auditForm" autocomplete="off">
            <div class="form-section-title">Dane do realizacji audytu</div>

            <div class="form-row">
                <div class="field">
                    <label>Adres sklepu</label>
                    <div class="input-wrap">
                        <span class="input-icon">🌐</span>
                        <input type="url" name="shop_url" id="fShopUrl" placeholder="https://twojsklep.pl" required>
                    </div>
                </div>
                <div class="field">
                    <label>E-mail kontaktowy</label>
                    <div class="input-wrap">
                        <span class="input-icon">✉️</span>
                        <input type="email" name="email" id="fEmail" placeholder="kontakt@twojsklep.pl" required>
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div class="field">
                    <label>Telefon kontaktowy</label>
                    <div class="input-wrap">
                        <span class="input-icon">📞</span>
                        <input type="tel" name="phone" id="fPhone" placeholder="+48 123 456 789">
                    </div>
                </div>
                <div class="field">
                    <label>Branża</label>
                    <div class="input-wrap">
                        <span class="input-icon">📦</span>
                        <select name="branza" id="fBranza">
                            <option value="">Wybierz branżę</option>
                            <option value="moda">Moda i odzież</option>
                            <option value="elektronika">Elektronika</option>
                            <option value="dom">Dom i ogród</option>
                            <option value="zdrowie">Zdrowie i uroda</option>
                            <option value="sport">Sport i rekreacja</option>
                            <option value="dziecko">Dziecko</option>
                            <option value="auto">Motoryzacja</option>
                            <option value="food">Żywność i napoje</option>
                            <option value="b2b">B2B / Hurtownia</option>
                            <option value="inne">Inna</option>
                        </select>
                        <span class="select-arrow">▼</span>
                    </div>
                </div>
            </div>

            <hr class="form-divider">

            <div class="form-section-title">Dodatkowe informacje</div>

            <div class="form-row">
                <div class="field">
                    <label>Główni konkurenci</label>
                    <div class="input-wrap no-icon">
                        <input type="text" name="competitors" id="fCompetitors" placeholder="np. konkurent1.pl, konkurent2.pl">
                    </div>
                </div>
                <div class="field">
                    <label>Największy problem sklepu</label>
                    <div class="input-wrap no-icon">
                        <textarea name="problem" id="fProblem" placeholder="Opisz krótko, z czym się zmagasz i co chcesz poprawić..."></textarea>
                    </div>
                </div>
            </div>

            <hr class="form-divider">

            <div class="channels-title">Kanały sprzedaży</div>
            <div class="channels-grid">
                <label class="ch-item">
                    <input type="checkbox" name="channels[]" value="shoper" checked>
                    <span class="ch-box">✓</span> Shoper
                </label>
                <label class="ch-item">
                    <input type="checkbox" name="channels[]" value="google_shopping" checked>
                    <span class="ch-box">✓</span> Google Shopping
                </label>
                <label class="ch-item">
                    <input type="checkbox" name="channels[]" value="allegro" checked>
                    <span class="ch-box">✓</span> Allegro
                </label>
                <label class="ch-item">
                    <input type="checkbox" name="channels[]" value="facebook" checked>
                    <span class="ch-box">✓</span> Facebook
                </label>
                <label class="ch-item">
                    <input type="checkbox" name="channels[]" value="amazon">
                    <span class="ch-box">✓</span> Amazon
                </label>
                <label class="ch-item" style="gap:6px;">
                    <input type="checkbox" name="channels[]" value="inne" id="chInne">
                    <span class="ch-box">✓</span> Inne
                    <input type="text" class="ch-other-input" name="channels_other" id="fChannelsOther" placeholder="Podaj inne kanały" disabled>
                </label>
            </div>

            <div class="submit-area">
                <button type="submit" class="btn-submit" id="btnSubmit">
                    ✈️ ROZPOCZNIJ AUDYT
                </button>
                <div class="submit-note">
                    🔒 Klikając przycisk, zapiszesz swoje dane i rozpoczniesz proces audytu.
                </div>
            </div>
        </form>

        <div style="margin-top: 28px; padding-top: 20px; border-top: 1px solid var(--border); text-align: center;">
            <p style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-light); margin-bottom: 8px;">Skontaktuj się z nami</p>
            <div style="display: flex; align-items: center; justify-content: center; gap: 16px; font-size: 13px; color: var(--text-muted); font-weight: 500;">
                <a href="https://booster-engine.pl" target="_blank" style="color: var(--blue); text-decoration: none; display: flex; align-items: center; gap: 6px;">
                    <span>🌐</span> booster-engine.pl
                </a>
                <span>•</span>
                <a href="mailto:kontakt@booster-engine.pl" style="color: var(--text-muted); text-decoration: none; display: flex; align-items: center; gap: 6px;">
                    <span>✉️</span> kontakt@booster-engine.pl
                </a>
                <span>•</span>
                <span style="display: flex; align-items: center; gap: 6px;">
                    <span>📞</span> +48 789 102 722
                </span>
            </div>
        </div>
    </div>
</div>

<script>
const API_URL = 'https://booster-engine.pl/apps/audyt-ai-search/api.php';
let SHOP_URL = <?= json_encode($shopUrl) ?>;

document.addEventListener('DOMContentLoaded', () => {
    if (SHOP_URL) {
        document.getElementById('fShopUrl').value = SHOP_URL;
    }

    // Toggle "Inne" channel input
    document.getElementById('chInne').addEventListener('change', function() {
        document.getElementById('fChannelsOther').disabled = !this.checked;
        if (this.checked) document.getElementById('fChannelsOther').focus();
    });
});

document.getElementById('auditForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmit');
    btn.disabled = true;
    btn.textContent = '⏳ Wysyłanie...';

    const formData = new FormData(this);
    const data = {};
    formData.forEach((v, k) => {
        if (k === 'channels[]') {
            if (!data.channels) data.channels = [];
            data.channels.push(v);
        } else {
            data[k] = v;
        }
    });

    try {
        const res = await fetch(API_URL + '?action=submit_audit', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const result = await res.json();

        if (result.success) {
            document.getElementById('successOverlay').classList.add('active');
            if (window.globalShopApp) {
                setTimeout(() => window.globalShopApp.adjustIframeSize(), 300);
            }
        } else {
            btn.textContent = '✗ ' + (result.message || 'Błąd');
            btn.disabled = false;
        }
    } catch(err) {
        btn.textContent = '✗ Błąd sieci';
        btn.disabled = false;
        console.error(err);
    }
});
</script>
<!-- SHOPER SDK -->
<script src="https://dcsaascdn.net/js/dc-sdk-1.0.5.min.js"></script>
<script>
(function(){
    'use strict';
    if (typeof ShopApp !== 'undefined') {
        var shopApp = new ShopApp(function(app){
            window.globalShopApp = app;
            app.init(null, function(params, app){
                app.show(null, function(){
                    app.adjustIframeSize();
                    window.addEventListener('resize', function(){ app.adjustIframeSize(); });
                    setTimeout(function(){ app.adjustIframeSize(); }, 500);
                    setTimeout(function(){ app.adjustIframeSize(); }, 1500);
                });
            }, function(errmsg){ console.error('ShopApp init error:', errmsg); });
        });
    }
})();
</script>
</body>
</html>
