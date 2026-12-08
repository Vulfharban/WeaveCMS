/**
 * ============================================================================
 * Weave Games – Portal-Bootstrap, Highscores & UI-Bindings
 * ============================================================================
 * Die Space-Orbit-Spielmodule liegen unter assets/js/space-orbit/:
 *   - config.js   (Waffen-Systeme, Level-Daten, Korridor-Geometrie)
 *   - entities.js (Spawning, Power-Ups, Boden-Klappgeschütze, Bosse)
 *   - renderer.js (Canvas-Rendering, HUD & Overlays)
 *   - engine.js   (Spiel-Loop, Steuerung & Kampagnen-Steuerung)
 * ============================================================================
 */

window.renderSpaceOrbitHighscores = function (rows) {
    const el = document.getElementById('spaceOrbitHighscoreList');
    if (!el) return;
    const i18n = window.WEAVE_GAMES_I18N || {};
    if (!Array.isArray(rows) || rows.length === 0) {
        el.textContent = i18n.highscores_empty || 'Noch keine Highscores eingetragen — sei der Erste!';
        return;
    }
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let html = '<table style="width:100%; border-collapse:collapse; font-size:12.5px;">';
    html += '<thead><tr style="text-align:left; border-bottom:1px solid rgba(148,163,184,0.25);"><th style="padding:4px 6px;">#</th><th style="padding:4px 6px;">' + esc(i18n.col_pilot || 'Pilot') + '</th><th style="padding:4px 6px;">' + esc(i18n.col_score || 'Punkte') + '</th><th style="padding:4px 6px;">' + esc(i18n.col_level || 'Level') + '</th><th style="padding:4px 6px;">' + esc(i18n.col_weapon || 'Waffe') + '</th></tr></thead><tbody>';
    rows.forEach((r, i) => {
        const medal = i === 0 ? '🥇 ' : (i === 1 ? '🥈 ' : (i === 2 ? '🥉 ' : ''));
        html += '<tr style="border-bottom:1px solid rgba(148,163,184,0.12);">';
        html += '<td style="padding:4px 6px;">' + (i + 1) + '</td>';
        html += '<td style="padding:4px 6px; font-weight:600;">' + medal + esc(r.nickname || r.username || 'Pilot') + (r.victory ? ' 🏆' : '') + '</td>';
        html += '<td style="padding:4px 6px; font-weight:700;">' + Number(r.score || 0).toLocaleString() + '</td>';
        html += '<td style="padding:4px 6px;">Lv.' + Number(r.level || 1) + '</td>';
        html += '<td style="padding:4px 6px;">' + esc(r.weapon || '') + '</td>';
        html += '</tr>';
    });
    html += '</tbody></table>';
    el.innerHTML = html;
};

window.loadSpaceOrbitHighscores = async function () {
    const el = document.getElementById('spaceOrbitHighscoreList');
    if (!el) return;
    const i18n = window.WEAVE_GAMES_I18N || {};
    try {
        const resp = await fetch('api/games.php?action=get_highscores&game=space-orbit');
        const data = await resp.json();
        if (data && data.success) {
            window.renderSpaceOrbitHighscores(data.highscores || []);
        }
    } catch (e) {
        el.textContent = i18n.highscores_error || 'Highscores konnten nicht geladen werden.';
    }
};

document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('spaceOrbitContainer');
    if (container && container.dataset.player && !window.WEAVE_GAMES_PLAYER) {
        try {
            window.WEAVE_GAMES_PLAYER = JSON.parse(container.dataset.player);
        } catch (e) {}
    }
    if (container && container.dataset.i18n && !window.WEAVE_GAMES_I18N) {
        try {
            window.WEAVE_GAMES_I18N = JSON.parse(container.dataset.i18n);
        } catch (e) {}
    }

    document.querySelectorAll('[data-space-orbit-start]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (typeof window.initSpaceOrbitGame === 'function') {
                window.initSpaceOrbitGame();
            }
        });
    });

    document.querySelectorAll('[data-copy-target]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = document.getElementById(btn.dataset.copyTarget);
            if (target && navigator.clipboard) {
                navigator.clipboard.writeText(target.innerText);
                alert(btn.dataset.copyMsg || 'Kopiert!');
            }
        });
    });

    document.querySelectorAll('[data-iframe-start]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const f = document.getElementById(btn.dataset.iframeStart);
            if (f && btn.dataset.iframeSrc) {
                f.src = btn.dataset.iframeSrc;
                f.style.display = 'block';
            }
        });
    });

    document.querySelectorAll('[data-iframe-fullscreen]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const f = document.getElementById(btn.dataset.iframeFullscreen);
            if (f && f.requestFullscreen) {
                f.requestFullscreen();
            }
        });
    });

    document.querySelectorAll('[data-alert-text]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (btn.dataset.alertText) {
                alert(btn.dataset.alertText);
            }
        });
    });

    window.loadSpaceOrbitHighscores();
});
