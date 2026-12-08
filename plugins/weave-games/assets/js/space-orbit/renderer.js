/**
 * ============================================================================
 * Weave Games – Space Orbit: Canvas-Renderer (Hintergründe, Boden-Kanonen, HUD)
 * ============================================================================
 */
(function (global) {
    'use strict';

    const SpaceOrbit = (global.SpaceOrbit = global.SpaceOrbit || {});

    function drawBackground(ctx, cfg, worldScrollY, width, height) {
        const grad = ctx.createLinearGradient(0, 0, 0, height);
        grad.addColorStop(0, cfg.bgTop);
        grad.addColorStop(1, cfg.bgBot);
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, width, height);

        if (cfg.theme === 'space') {
            const neb = ctx.createRadialGradient(
                width * 0.72,
                ((worldScrollY * 0.12) % (height + 200)) - 80,
                15,
                width * 0.72,
                ((worldScrollY * 0.12) % (height + 200)) - 80,
                190
            );
            neb.addColorStop(0, 'rgba(99, 102, 241, 0.24)');
            neb.addColorStop(1, 'transparent');
            ctx.fillStyle = neb;
            ctx.fillRect(0, 0, width, height);

            ctx.fillStyle = 'rgba(255,255,255,0.55)';
            for (let i = 0; i < 45; i++) {
                const sx = (i * 97) % width;
                const sy = (i * 61 + worldScrollY * (i % 2 === 0 ? 0.45 : 0.9)) % height;
                ctx.fillRect(sx, sy, i % 3 === 0 ? 2.5 : 1.5, i % 3 === 0 ? 2.5 : 1.5);
            }
        } else if (cfg.theme === 'asteroid') {
            ctx.fillStyle = 'rgba(255,255,255,0.28)';
            for (let i = 0; i < 30; i++) {
                const sx = (i * 113) % width;
                const sy = (i * 73 + worldScrollY * 0.5) % height;
                ctx.fillRect(sx, sy, 2, 2);
            }
            ctx.fillStyle = 'rgba(120, 113, 108, 0.22)';
            for (let i = 0; i < 8; i++) {
                const ax = 120 + ((i * 173) % (width - 240));
                const ay = ((i * 130 + worldScrollY * 0.65) % (height + 80)) - 40;
                ctx.beginPath();
                ctx.arc(ax, ay, 14 + (i % 3) * 7, 0, Math.PI * 2);
                ctx.fill();
            }
        } else if (cfg.theme === 'planet_surface') {
            ctx.strokeStyle = 'rgba(251, 146, 60, 0.16)';
            ctx.lineWidth = 2;
            const offset = worldScrollY % 64;
            for (let y = -64 + offset; y < height + 64; y += 64) {
                ctx.beginPath();
                ctx.moveTo(0, y);
                ctx.bezierCurveTo(width * 0.3, y + 18, width * 0.7, y - 18, width, y);
                ctx.stroke();
            }
            ctx.fillStyle = 'rgba(67, 20, 7, 0.38)';
            for (let i = 0; i < 7; i++) {
                const cx = 140 + ((i * 149) % (width - 280));
                const cy = ((i * 110 + worldScrollY * 0.85) % (height + 90)) - 45;
                ctx.beginPath();
                ctx.ellipse(cx, cy, 26 + (i % 3) * 8, 16 + (i % 2) * 6, 0, 0, Math.PI * 2);
                ctx.fill();
            }
        } else if (cfg.theme === 'planet_base') {
            const step = 48;
            const off = worldScrollY % step;
            ctx.strokeStyle = 'rgba(148, 163, 184, 0.12)';
            ctx.lineWidth = 1;
            for (let x = 0; x < width; x += step) {
                ctx.beginPath();
                ctx.moveTo(x, 0);
                ctx.lineTo(x, height);
                ctx.stroke();
            }
            for (let y = -step + off; y < height + step; y += step) {
                ctx.beginPath();
                ctx.moveTo(0, y);
                ctx.lineTo(width, y);
                ctx.stroke();
            }
            ctx.fillStyle = 'rgba(56, 189, 248, 0.14)';
            ctx.fillRect(width / 2 - 6, 0, 12, height);
        } else {
            const step = 56;
            const off = worldScrollY % step;
            ctx.strokeStyle = 'rgba(244, 63, 94, 0.18)';
            ctx.lineWidth = 1.5;
            for (let y = -step + off; y < height + step; y += step) {
                ctx.beginPath();
                ctx.moveTo(0, y);
                ctx.lineTo(width, y);
                ctx.stroke();
            }
            ctx.fillStyle = 'rgba(245, 158, 11, 0.14)';
            ctx.fillRect(width * 0.35, 0, 4, height);
            ctx.fillRect(width * 0.65, 0, 4, height);
        }
    }

    function drawCorridorWalls(ctx, cfg, state, width, height) {
        const step = 12;

        ctx.beginPath();
        ctx.moveTo(0, 0);
        for (let y = 0; y <= height; y += step) {
            const b = SpaceOrbit.getCorridorBoundsAtScreenY(state.currentLevel, state.levelState, state.worldScrollY, y);
            ctx.lineTo(b.leftX, y);
        }
        ctx.lineTo(0, height);
        ctx.closePath();
        ctx.fillStyle = cfg.wallFill;
        ctx.fill();

        ctx.beginPath();
        ctx.moveTo(width, 0);
        for (let y = 0; y <= height; y += step) {
            const b = SpaceOrbit.getCorridorBoundsAtScreenY(state.currentLevel, state.levelState, state.worldScrollY, y);
            ctx.lineTo(b.rightX, y);
        }
        ctx.lineTo(width, height);
        ctx.closePath();
        ctx.fillStyle = cfg.wallFill;
        ctx.fill();

        ctx.strokeStyle = cfg.wallEdge;
        ctx.lineWidth = 3;
        ctx.beginPath();
        for (let y = 0; y <= height; y += step) {
            const b = SpaceOrbit.getCorridorBoundsAtScreenY(state.currentLevel, state.levelState, state.worldScrollY, y);
            if (y === 0) ctx.moveTo(b.leftX, y);
            else ctx.lineTo(b.leftX, y);
        }
        ctx.stroke();

        ctx.beginPath();
        for (let y = 0; y <= height; y += step) {
            const b = SpaceOrbit.getCorridorBoundsAtScreenY(state.currentLevel, state.levelState, state.worldScrollY, y);
            if (y === 0) ctx.moveTo(b.rightX, y);
            else ctx.lineTo(b.rightX, y);
        }
        ctx.stroke();
    }

    function drawGroundTurrets(ctx, groundTurrets) {
        groundTurrets.forEach(g => {
            const cx = g.x + g.w / 2;
            const cy = g.y + g.h / 2;
            const innerX = g.x + 3;
            const innerY = g.y + 3;
            const innerW = g.w - 6;
            const innerH = g.h - 6;
            const open = g.hatchProgress;

            // Äußerer Bunker-Rahmen im Boden
            ctx.fillStyle = '#1e293b';
            ctx.fillRect(g.x, g.y, g.w, g.h);
            ctx.strokeStyle = open >= 0.65 ? '#f43f5e' : '#64748b';
            ctx.lineWidth = 1.5;
            ctx.strokeRect(g.x + 0.5, g.y + 0.5, g.w - 1, g.h - 1);

            // Dunkler Schacht im Boden
            ctx.fillStyle = '#020617';
            ctx.fillRect(innerX, innerY, innerW, innerH);

            // 360°-Kanone im Inneren (nur sichtbar, wenn Klappe sich öffnet)
            if (open > 0.05) {
                ctx.save();
                ctx.beginPath();
                ctx.rect(innerX, innerY, innerW, innerH);
                ctx.clip();

                ctx.translate(cx, cy);
                const scale = 0.5 + 0.5 * open;
                ctx.scale(scale, scale);

                // Geschütz-Sockel
                ctx.fillStyle = '#475569';
                ctx.beginPath();
                ctx.arc(0, 0, 10, 0, Math.PI * 2);
                ctx.fill();
                ctx.strokeStyle = '#94a3b8';
                ctx.lineWidth = 1.2;
                ctx.stroke();

                // 360°-drehbares Geschützrohr
                ctx.rotate(g.angle);
                ctx.fillStyle = '#e2e8f0';
                ctx.fillRect(0, -3, 15, 6);
                ctx.fillStyle = '#f43f5e';
                ctx.fillRect(12, -2.5, 4, 5);
                ctx.fillStyle = open >= 0.65 ? '#fb7185' : '#64748b';
                ctx.beginPath();
                ctx.arc(0, 0, 4.5, 0, Math.PI * 2);
                ctx.fill();

                ctx.restore();
            }

            // Zweiteilige Bodenklappen, die nach links/rechts auffahren
            const halfW = innerW / 2;
            const doorW = Math.max(0, halfW * (1 - open));
            if (doorW > 0.5) {
                ctx.fillStyle = '#334155';
                ctx.fillRect(innerX, innerY, doorW, innerH);
                ctx.fillRect(innerX + innerW - doorW, innerY, doorW, innerH);

                // Panzerungs-Naht & Status-LED
                ctx.strokeStyle = '#64748b';
                ctx.lineWidth = 1;
                ctx.strokeRect(innerX, innerY, doorW, innerH);
                ctx.strokeRect(innerX + innerW - doorW, innerY, doorW, innerH);

                if (open < 0.2) {
                    ctx.fillStyle = g.hatchState === 'opening' ? '#fbbf24' : '#475569';
                    ctx.fillRect(cx - 2, cy - 2, 4, 4);
                }
            }

            // HP-Balken nur anzeigen, wenn Klappe offen & Geschütz treffbar ist
            if (open >= 0.65) {
                const ratio = Math.max(0, g.hp / g.maxHp);
                ctx.fillStyle = '#0f172a';
                ctx.fillRect(g.x, g.y - 6, g.w, 4);
                ctx.fillStyle = '#f43f5e';
                ctx.fillRect(g.x, g.y - 6, g.w * ratio, 4);
            }
        });
    }

    function drawEdgeTurrets(ctx, edgeTurrets) {
        edgeTurrets.forEach(t => {
            ctx.fillStyle = '#475569';
            ctx.fillRect(t.x, t.y, t.w, t.h);
            ctx.fillStyle = '#ef4444';
            ctx.beginPath();
            ctx.arc(t.x + t.w / 2, t.y + t.h / 2, 6, 0, Math.PI * 2);
            ctx.fill();
            const ratio = Math.max(0, t.hp / t.maxHp);
            ctx.fillStyle = '#0f172a';
            ctx.fillRect(t.x, t.y - 6, t.w, 4);
            ctx.fillStyle = '#fbbf24';
            ctx.fillRect(t.x, t.y - 6, t.w * ratio, 4);
        });
    }

    function drawPowerups(ctx, powerups) {
        powerups.forEach(p => {
            const sys = p.type === 'weapon' ? (SpaceOrbit.WEAPON_SYSTEMS[p.weaponKind] || SpaceOrbit.WEAPON_SYSTEMS.laser) : null;
            const cx = p.x + p.w / 2;
            const cy = p.y + p.h / 2;
            const baseColor = sys ? sys.color : '#ef4444';

            ctx.save();
            ctx.globalAlpha = 0.28;
            ctx.fillStyle = baseColor;
            ctx.beginPath();
            ctx.arc(cx, cy, 15, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();

            ctx.fillStyle = baseColor;
            ctx.beginPath();
            ctx.arc(cx, cy, 11, 0, Math.PI * 2);
            ctx.fill();
            ctx.strokeStyle = '#ffffff';
            ctx.lineWidth = 1.8;
            ctx.stroke();
            ctx.fillStyle = sys ? '#0f172a' : '#ffffff';
            ctx.font = 'bold 12px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(sys ? sys.badge : '♥', cx, cy + 4);
        });
    }

    function drawBullets(ctx, bullets, enemyBullets) {
        bullets.forEach(b => {
            ctx.fillStyle = b.color || '#38bdf8';
            ctx.fillRect(b.x, b.y, b.w, b.h);
        });

        enemyBullets.forEach(eb => {
            ctx.fillStyle = eb.color || '#ef4444';
            ctx.fillRect(eb.x, eb.y, eb.w, eb.h);
        });
    }

    function drawEnemies(ctx, enemies, cfg) {
        enemies.forEach(e => {
            ctx.fillStyle = e.type === 'striker' ? '#ef4444' : cfg.minionColor;
            ctx.beginPath();
            ctx.moveTo(e.x + e.w / 2, e.y + e.h);
            ctx.lineTo(e.x, e.y);
            ctx.lineTo(e.x + e.w / 2, e.y + 6);
            ctx.lineTo(e.x + e.w, e.y);
            ctx.closePath();
            ctx.fill();
            ctx.fillStyle = '#fef08a';
            ctx.fillRect(e.x + e.w / 2 - 2, e.y + e.h / 2 - 2, 4, 4);
        });
    }

    function drawBoss(ctx, activeBoss, width) {
        if (!activeBoss) return;
        ctx.fillStyle = activeBoss.color;
        ctx.beginPath();
        ctx.moveTo(activeBoss.x, activeBoss.y);
        ctx.lineTo(activeBoss.x + activeBoss.w, activeBoss.y);
        ctx.lineTo(activeBoss.x + activeBoss.w - 16, activeBoss.y + activeBoss.h - 10);
        ctx.lineTo(activeBoss.x + activeBoss.w / 2, activeBoss.y + activeBoss.h);
        ctx.lineTo(activeBoss.x + 16, activeBoss.y + activeBoss.h - 10);
        ctx.closePath();
        ctx.fill();

        ctx.fillStyle = activeBoss.phase === 2 ? '#ef4444' : '#38bdf8';
        ctx.fillRect(activeBoss.x + activeBoss.w / 2 - 10, activeBoss.y + 10, 20, 16);

        ctx.fillStyle = '#0f172a';
        ctx.fillRect(activeBoss.x + 14, activeBoss.y + activeBoss.h - 10, 10, 10);
        ctx.fillRect(activeBoss.x + activeBoss.w - 24, activeBoss.y + activeBoss.h - 10, 10, 10);

        const barW = 300;
        const barH = 12;
        const barX = width / 2 - barW / 2;
        const barY = 10;
        const hpRatio = Math.max(0, activeBoss.hp / activeBoss.maxHp);

        ctx.fillStyle = 'rgba(15, 23, 42, 0.85)';
        ctx.fillRect(barX - 6, barY - 4, barW + 12, barH + 24);
        ctx.fillStyle = '#334155';
        ctx.fillRect(barX, barY + 13, barW, barH);
        ctx.fillStyle = activeBoss.phase === 2 ? '#f59e0b' : '#ef4444';
        ctx.fillRect(barX, barY + 13, barW * hpRatio, barH);

        ctx.fillStyle = '#f8fafc';
        ctx.font = 'bold 11px sans-serif';
        ctx.textAlign = 'center';
        const pTag = activeBoss.phase === 2 ? ' [ENRAGE]' : '';
        ctx.fillText(activeBoss.title + pTag + ' [' + Math.ceil(activeBoss.hp) + '/' + activeBoss.maxHp + ']', width / 2, barY + 9);
    }

    function drawPlayer(ctx, player, curWpn) {
        if (player.invulnerableFrames % 6 >= 3) return;
        ctx.fillStyle = '#0284c7';
        ctx.beginPath();
        ctx.moveTo(player.x + player.w / 2, player.y);
        ctx.lineTo(player.x, player.y + player.h);
        ctx.lineTo(player.x + player.w / 2, player.y + player.h - 6);
        ctx.lineTo(player.x + player.w, player.y + player.h);
        ctx.closePath();
        ctx.fill();

        ctx.fillStyle = curWpn.color;
        ctx.fillRect(player.x + player.w / 2 - 4, player.y + 4, 8, player.h - 8);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(player.x + player.w / 2 - 2, player.y + 8, 4, 6);
        ctx.fillStyle = '#fbbf24';
        ctx.fillRect(player.x + player.w / 2 - 3, player.y + player.h - 2, 6, 4 + Math.random() * 5);
    }

    function drawHudAndOverlays(ctx, state, cfg, width, height) {
        const hudWpn = SpaceOrbit.getWeaponSpec(state.player.weaponType, state.player.weaponLevel);
        ctx.fillStyle = 'rgba(2, 6, 23, 0.65)';
        ctx.fillRect(8, 8, 285, 62);
        ctx.fillStyle = '#f8fafc';
        ctx.font = 'bold 13px sans-serif';
        ctx.textAlign = 'left';
        ctx.fillText('LEVEL ' + state.currentLevel + '/' + SpaceOrbit.TOTAL_LEVELS + ': ' + cfg.name, 16, 25);
        ctx.font = '11.5px sans-serif';
        ctx.fillStyle = '#cbd5e1';
        ctx.fillText('PUNKTE: ' + state.score + ' | WAFFE: ' + hudWpn.label, 16, 43);
        if (state.levelState === 'waves') {
            ctx.fillStyle = '#94a3b8';
            ctx.fillText('ZIEL: ' + state.minionsKilled + '/' + cfg.minionsNeeded + ' Gegner (Rand-Türme zerstörbar)', 16, 60);
        }

        // HUD oben rechts (Schilde)
        let hearts = '';
        for (let l = 0; l < state.player.lives; l++) hearts += '❤️ ';
        ctx.textAlign = 'right';
        ctx.fillStyle = '#f8fafc';
        ctx.font = 'bold 13px sans-serif';
        ctx.fillText('SCHILD: ' + hearts, width - 14, 25);

        // Waffen-Leiste unten links (sichtbare Übersicht aller 4 Systeme)
        const barStartX = 10;
        const barY = height - 30;
        const slotW = 74;
        const slotH = 22;
        SpaceOrbit.WEAPON_KEYS.forEach((key, idx) => {
            const sys = SpaceOrbit.WEAPON_SYSTEMS[key];
            const isActive = state.player.weaponType === key;
            const sx = barStartX + idx * (slotW + 5);
            ctx.fillStyle = isActive ? 'rgba(15, 23, 42, 0.92)' : 'rgba(2, 6, 23, 0.62)';
            ctx.fillRect(sx, barY, slotW, slotH);
            ctx.strokeStyle = isActive ? sys.color : 'rgba(148, 163, 184, 0.35)';
            ctx.lineWidth = isActive ? 2 : 1;
            ctx.strokeRect(sx, barY, slotW, slotH);

            ctx.fillStyle = sys.color;
            ctx.fillRect(sx + 4, barY + 4, 14, 14);
            ctx.fillStyle = '#0f172a';
            ctx.font = 'bold 10px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(sys.badge, sx + 11, barY + 14.5);

            ctx.fillStyle = isActive ? '#f8fafc' : '#94a3b8';
            ctx.font = isActive ? 'bold 10px sans-serif' : '10px sans-serif';
            ctx.textAlign = 'left';
            const label = isActive ? (sys.shortName + ' ' + state.player.weaponLevel) : sys.shortName;
            ctx.fillText(label, sx + 22, barY + 14.5);
        });

        if (state.levelState === 'boss_warning') {
            ctx.fillStyle = 'rgba(2, 6, 23, 0.72)';
            ctx.fillRect(0, height / 2 - 40, width, 80);
            ctx.fillStyle = (Date.now() % 400 < 200) ? '#ef4444' : '#fbbf24';
            ctx.font = 'bold 23px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('⚠️ ALARM: SEKTOR-BOSS NÄHERT SICH! ⚠️', width / 2, height / 2 + 8);
        }

        if (state.levelState === 'level_cleared') {
            ctx.fillStyle = 'rgba(2, 6, 23, 0.78)';
            ctx.fillRect(0, height / 2 - 45, width, 90);
            ctx.fillStyle = '#22c55e';
            ctx.font = 'bold 25px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('✓ LEVEL ' + state.currentLevel + ' BEFREIT!', width / 2, height / 2 - 5);
            ctx.fillStyle = '#38bdf8';
            ctx.font = '14px sans-serif';
            ctx.fillText('+1 Schild-Reparatur erhalten! Sprung in nächsten Sektor...', width / 2, height / 2 + 24);
        }

        if (state.gameOver) {
            ctx.fillStyle = 'rgba(2, 6, 23, 0.88)';
            ctx.fillRect(0, 0, width, height);
            ctx.fillStyle = '#ef4444';
            ctx.font = 'bold 30px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('MISSION FEHLGESCHLAGEN', width / 2, height / 2 - 25);
            ctx.fillStyle = '#f8fafc';
            ctx.font = '16px sans-serif';
            ctx.fillText('Erreicht: Level ' + state.currentLevel + '/' + SpaceOrbit.TOTAL_LEVELS + ' (' + cfg.name + ')', width / 2, height / 2 + 10);
            ctx.fillText('Endpunktestand: ' + state.score, width / 2, height / 2 + 36);
            ctx.fillStyle = '#38bdf8';
            ctx.font = '14px sans-serif';
            ctx.fillText('Klicke oder drücke LEERTASTE / ENTER für Neustart', width / 2, height / 2 + 72);
        }

        if (state.victory) {
            ctx.fillStyle = 'rgba(2, 6, 23, 0.92)';
            ctx.fillRect(0, 0, width, height);
            ctx.fillStyle = '#eab308';
            ctx.font = 'bold 34px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('🏆 GLÜCKWUNSCH! SIEG! 🏆', width / 2, height / 2 - 40);
            ctx.fillStyle = '#22c55e';
            ctx.font = 'bold 19px sans-serif';
            ctx.fillText('Alle 5 Level gemeistert & das Titan Mothership zerstört!', width / 2, height / 2 + 5);
            ctx.fillStyle = '#f8fafc';
            ctx.font = '16px sans-serif';
            ctx.fillText('Galaktischer Highscore: ' + state.score + ' Punkte', width / 2, height / 2 + 36);
            ctx.fillStyle = '#38bdf8';
            ctx.font = '14px sans-serif';
            ctx.fillText('Klicke oder drücke LEERTASTE / ENTER um erneut zu spielen', width / 2, height / 2 + 74);
        }
    }

    function drawFrame(ctx, state) {
        const width = SpaceOrbit.WIDTH;
        const height = SpaceOrbit.HEIGHT;
        const cfg = SpaceOrbit.LEVELS[state.currentLevel] || SpaceOrbit.LEVELS[1];

        drawBackground(ctx, cfg, state.worldScrollY, width, height);
        drawGroundTurrets(ctx, state.groundTurrets);
        drawCorridorWalls(ctx, cfg, state, width, height);

        state.particles.forEach(p => {
            ctx.fillStyle = p.color;
            ctx.globalAlpha = Math.max(0, p.life / p.maxLife);
            ctx.fillRect(p.x, p.y, 3.5, 3.5);
            ctx.globalAlpha = 1.0;
        });

        drawEdgeTurrets(ctx, state.edgeTurrets);
        drawPowerups(ctx, state.powerups);
        drawBullets(ctx, state.bullets, state.enemyBullets);
        drawEnemies(ctx, state.enemies, cfg);
        if (state.levelState === 'boss') {
            drawBoss(ctx, state.activeBoss, width);
        }
        drawPlayer(ctx, state.player, SpaceOrbit.getWeaponSpec(state.player.weaponType, state.player.weaponLevel));
        drawHudAndOverlays(ctx, state, cfg, width, height);
    }

    SpaceOrbit.renderer = {
        drawFrame
    };
})(window);
