/**
 * ============================================================================
 * Weave Games – Space Orbit: Spiel-Engine, Steuerung, Update-Loop & Overlays
 * ============================================================================
 */
(function (global) {
    'use strict';

    const SpaceOrbit = (global.SpaceOrbit = global.SpaceOrbit || {});

    function initSpaceOrbitGame() {
        const intro = document.getElementById('spaceOrbitIntro');
        const canvas = document.getElementById('spaceOrbitCanvas');
        if (!canvas) return;

        if (intro) intro.style.display = 'none';
        const initEndOverlay = document.getElementById('spaceOrbitEndOverlay');
        if (initEndOverlay) initEndOverlay.style.display = 'none';
        canvas.style.display = 'block';

        if (global.__spaceOrbitCleanup) {
            global.__spaceOrbitCleanup();
        }

        const ctx = canvas.getContext('2d');
        const width = (canvas.width = SpaceOrbit.WIDTH);
        const height = (canvas.height = SpaceOrbit.HEIGHT);
        const entities = SpaceOrbit.entities;

        const state = {
            player: {
                x: width / 2 - 18,
                y: height - 64,
                w: 36,
                h: 26,
                speed: 6.8,
                targetX: width / 2 - 18,
                targetY: height - 64,
                lives: 4,
                maxLives: 5,
                invulnerableFrames: 0,
                weaponType: 'laser',
                weaponLevel: 1,
                shotCooldown: 0
            },
            currentLevel: 1,
            levelState: 'waves', // 'waves', 'boss_warning', 'boss', 'level_cleared', 'victory'
            minionsKilled: 0,
            stateTimer: 0,
            activeBoss: null,
            levelLifeDropsSpawned: 0,
            levelLifeDropsMax: 2 + Math.floor(Math.random() * 3),
            worldScrollY: 0,
            frameCount: 0,
            nextTurretScroll: 140,
            nextGroundTurretScroll: 170,
            bullets: [],
            enemyBullets: [],
            enemies: [],
            edgeTurrets: [],
            groundTurrets: [],
            powerups: [],
            particles: [],
            score: 0,
            gameOver: false,
            victory: false,
            waveFocusX: width / 2,
            waveDirection: 1
        };

        const keys = {};
        let spacePressedLatch = false;
        let isMouseControlled = false;
        let rafId = null;
        let spawnTimer = null;
        let endOverlayShown = false;

        function setTargetFromPointer(clientX, clientY) {
            const rect = canvas.getBoundingClientRect();
            const scaleX = canvas.width / rect.width;
            const scaleY = canvas.height / rect.height;
            const canvasX = (clientX - rect.left) * scaleX;
            const canvasY = (clientY - rect.top) * scaleY;
            state.player.targetX = canvasX - state.player.w / 2;
            state.player.targetY = Math.max(58, Math.min(height - state.player.h - 10, canvasY - state.player.h / 2));
            isMouseControlled = true;
        }

        function onMouseMove(e) {
            setTargetFromPointer(e.clientX, e.clientY);
        }

        function onMouseDown() {
            if (!state.gameOver && !state.victory) {
                shoot();
            }
        }

        function onTouchMove(e) {
            if (e.touches && e.touches[0]) {
                setTargetFromPointer(e.touches[0].clientX, e.touches[0].clientY);
                e.preventDefault();
            }
        }

        function onTouchStart(e) {
            if (e.touches && e.touches[0]) {
                setTargetFromPointer(e.touches[0].clientX, e.touches[0].clientY);
                if (!state.gameOver && !state.victory) shoot();
                e.preventDefault();
            }
        }

        function onKeyDown(e) {
            const activeTag = document.activeElement ? document.activeElement.tagName : '';
            if (activeTag === 'INPUT' || activeTag === 'TEXTAREA') return;

            const isSpace = (e.key === ' ' || e.key === 'Spacebar' || e.code === 'Space');
            if (['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.key) || isSpace) {
                e.preventDefault();
            }

            if (['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'w', 'W', 'a', 'A', 's', 'S', 'd', 'D'].includes(e.key)) {
                keys[e.key] = true;
                isMouseControlled = false;
            }

            if (isSpace && !state.gameOver && !state.victory) {
                if (!e.repeat && !spacePressedLatch) {
                    spacePressedLatch = true;
                    shoot();
                }
            }
        }

        function onKeyUp(e) {
            keys[e.key] = false;
            if (e.key === ' ' || e.key === 'Spacebar' || e.code === 'Space') {
                spacePressedLatch = false;
            }
        }

        canvas.addEventListener('mousemove', onMouseMove);
        canvas.addEventListener('mousedown', onMouseDown);
        canvas.addEventListener('touchmove', onTouchMove, { passive: false });
        canvas.addEventListener('touchstart', onTouchStart, { passive: false });
        global.addEventListener('keydown', onKeyDown);
        global.addEventListener('keyup', onKeyUp);

        global.__spaceOrbitCleanup = function () {
            if (spawnTimer) clearInterval(spawnTimer);
            if (rafId) cancelAnimationFrame(rafId);
            canvas.removeEventListener('mousemove', onMouseMove);
            canvas.removeEventListener('mousedown', onMouseDown);
            canvas.removeEventListener('touchmove', onTouchMove);
            canvas.removeEventListener('touchstart', onTouchStart);
            global.removeEventListener('keydown', onKeyDown);
            global.removeEventListener('keyup', onKeyUp);
        };

        function shoot() {
            if (state.gameOver || state.victory) return;
            if (state.player.shotCooldown > 0) return;

            const wCfg = SpaceOrbit.getWeaponSpec(state.player.weaponType, state.player.weaponLevel);
            state.player.shotCooldown = wCfg.cooldown;
            const cx = state.player.x + state.player.w / 2;
            const topY = state.player.y;
            const lvl = wCfg.level;

            if (wCfg.id === 'laser') {
                const dmg = [1.2, 2.0, 3.0][lvl - 1];
                const vy = [-13.0, -14.2, -15.6][lvl - 1];
                const bw = lvl >= 2 ? 5 : 4;
                const bh = lvl >= 2 ? 17 : 15;
                state.bullets.push({ x: state.player.x + 4, y: topY, w: bw, h: bh, vx: 0, vy, dmg, color: wCfg.color, pierce: 1 });
                state.bullets.push({ x: state.player.x + state.player.w - 4 - bw, y: topY, w: bw, h: bh, vx: 0, vy, dmg, color: wCfg.color, pierce: 1 });
                if (lvl >= 2) {
                    state.bullets.push({ x: cx - 3, y: topY - 5, w: 6, h: 19, vx: 0, vy: vy - 0.8, dmg: dmg * 1.25, color: '#7dd3fc', pierce: 1 });
                }
                if (lvl >= 3) {
                    state.bullets.push({ x: state.player.x - 1, y: topY + 3, w: 5, h: 15, vx: -1.35, vy, dmg, color: '#e0f2fe', pierce: 1 });
                    state.bullets.push({ x: state.player.x + state.player.w - 4, y: topY + 3, w: 5, h: 15, vx: 1.35, vy, dmg, color: '#e0f2fe', pierce: 1 });
                }
            } else if (wCfg.id === 'spread') {
                const count = [3, 5, 9][lvl - 1];
                const dmg = [1.3, 2.0, 2.8][lvl - 1];
                const maxAngle = [0.28, 0.46, 0.65][lvl - 1];
                const bw = [6, 8, 9][lvl - 1];
                const bh = [12, 13, 14][lvl - 1];
                const pierce = lvl >= 3 ? 2 : 1;
                for (let i = 0; i < count; i++) {
                    const ratio = count === 1 ? 0 : (i / (count - 1)) * 2 - 1;
                    const ang = ratio * maxAngle;
                    state.bullets.push({
                        x: cx - bw / 2, y: topY, w: bw, h: bh,
                        vx: Math.sin(ang) * 11.4,
                        vy: -Math.cos(ang) * 11.6,
                        dmg, color: i % 2 === 0 ? wCfg.color : '#a7f3d0', pierce,
                        hitSet: pierce > 1 ? new Set() : null
                    });
                }
            } else if (wCfg.id === 'rail') {
                const dmg = [4.0, 5.5, 8.5][lvl - 1];
                const pierce = [3, 5, 8][lvl - 1];
                const w = [7, 8, 11][lvl - 1];
                const h = [28, 30, 34][lvl - 1];
                if (lvl === 2) {
                    state.bullets.push({ x: cx - 11, y: topY - 10, w, h, vx: 0, vy: -17.0, dmg, color: wCfg.color, pierce, hitSet: new Set() });
                    state.bullets.push({ x: cx + 3, y: topY - 10, w, h, vx: 0, vy: -17.0, dmg, color: '#e9d5ff', pierce, hitSet: new Set() });
                } else {
                    state.bullets.push({
                        x: cx - w / 2, y: topY - 10, w, h,
                        vx: 0, vy: -17.5, dmg, color: wCfg.color, pierce, hitSet: new Set()
                    });
                }
                if (lvl >= 3) {
                    state.bullets.push({ x: state.player.x + 1, y: topY, w: 6, h: 26, vx: -0.45, vy: -16.5, dmg: 4.5, color: '#e9d5ff', pierce, hitSet: new Set() });
                    state.bullets.push({ x: state.player.x + state.player.w - 7, y: topY, w: 6, h: 26, vx: 0.45, vy: -16.5, dmg: 4.5, color: '#e9d5ff', pierce, hitSet: new Set() });
                }
            } else if (wCfg.id === 'missile') {
                const count = [1, 2, 4][lvl - 1];
                const dmg = [2.8, 4.2, 6.0][lvl - 1];
                const splash = [44, 60, 80][lvl - 1];
                const offsets = count === 1 ? [0] : (count === 2 ? [-13, 13] : [-20, -7, 7, 20]);
                offsets.forEach((ox, idx) => {
                    state.bullets.push({
                        x: cx - 4 + ox, y: topY, w: 8, h: 16,
                        vx: ox * 0.08, vy: -8.5 - (idx % 2 === 1 ? 0.5 : 0),
                        dmg, color: wCfg.color, pierce: 1, homing: true, splashRadius: splash, life: 165
                    });
                });
            }
        }

        function damagePlayer() {
            if (state.player.invulnerableFrames > 0 || state.gameOver || state.victory) return;
            state.player.lives--;
            entities.createExplosion(state, state.player.x + state.player.w / 2, state.player.y + state.player.h / 2, '#38bdf8', 20);
            if (state.player.lives <= 0) {
                state.gameOver = true;
                if (spawnTimer) clearInterval(spawnTimer);
            } else {
                state.player.invulnerableFrames = 80;
            }
        }

        function advanceToNextLevel() {
            if (state.currentLevel < SpaceOrbit.TOTAL_LEVELS) {
                state.currentLevel++;
                state.levelState = 'waves';
                state.minionsKilled = 0;
                state.levelLifeDropsSpawned = 0;
                state.levelLifeDropsMax = 2 + Math.floor(Math.random() * 3);
                state.edgeTurrets = [];
                state.groundTurrets = [];
                state.enemyBullets = [];
                state.nextGroundTurretScroll = state.worldScrollY + 170;
                if (state.player.lives < state.player.maxLives) state.player.lives++;
                entities.createExplosion(state, state.player.x + state.player.w / 2, state.player.y + state.player.h / 2, '#22c55e', 26);
            } else {
                state.victory = true;
                state.levelState = 'victory';
                if (spawnTimer) clearInterval(spawnTimer);
                entities.createExplosion(state, width / 2, height / 2, '#eab308', 60);
            }
        }

        function restartCampaign() {
            state.currentLevel = 1;
            state.levelState = 'waves';
            state.minionsKilled = 0;
            state.levelLifeDropsSpawned = 0;
            state.levelLifeDropsMax = 2 + Math.floor(Math.random() * 3);
            state.stateTimer = 0;
            state.activeBoss = null;
            state.worldScrollY = 0;
            state.nextTurretScroll = 140;
            state.nextGroundTurretScroll = 170;

            state.player.x = width / 2 - 18;
            state.player.y = height - 64;
            state.player.targetX = state.player.x;
            state.player.targetY = state.player.y;
            state.player.lives = 4;
            state.player.invulnerableFrames = 0;
            state.player.weaponType = 'laser';
            state.player.weaponLevel = 1;
            state.player.shotCooldown = 0;

            const endOverlay = document.getElementById('spaceOrbitEndOverlay');
            if (endOverlay) endOverlay.style.display = 'none';

            state.bullets = [];
            state.enemyBullets = [];
            state.enemies = [];
            state.edgeTurrets = [];
            state.groundTurrets = [];
            state.powerups = [];
            state.particles = [];
            state.score = 0;
            state.gameOver = false;
            state.victory = false;
            spacePressedLatch = false;
            state.waveFocusX = width / 2;
            state.waveDirection = 1;

            if (spawnTimer) clearInterval(spawnTimer);
            spawnTimer = setInterval(() => entities.spawnMinion(state), 820);
            rafId = requestAnimationFrame(loop);
        }

        function update() {
            if (state.gameOver || state.victory) return;

            state.frameCount++;
            const currentLvlCfg = SpaceOrbit.LEVELS[state.currentLevel] || SpaceOrbit.LEVELS[1];
            state.worldScrollY += currentLvlCfg.scrollSpeed;

            if (state.player.invulnerableFrames > 0) state.player.invulnerableFrames--;
            if (state.player.shotCooldown > 0) state.player.shotCooldown--;

            if (isMouseControlled) {
                state.player.x += (state.player.targetX - state.player.x) * 0.24;
                state.player.y += (state.player.targetY - state.player.y) * 0.24;
            } else {
                if (keys['ArrowLeft'] || keys['a'] || keys['A']) {
                    state.player.x -= state.player.speed;
                    state.player.targetX = state.player.x;
                }
                if (keys['ArrowRight'] || keys['d'] || keys['D']) {
                    state.player.x += state.player.speed;
                    state.player.targetX = state.player.x;
                }
                if (keys['ArrowUp'] || keys['w'] || keys['W']) {
                    state.player.y -= state.player.speed;
                    state.player.targetY = state.player.y;
                }
                if (keys['ArrowDown'] || keys['s'] || keys['S']) {
                    state.player.y += state.player.speed;
                    state.player.targetY = state.player.y;
                }
            }

            const topLimit = (state.levelState === 'boss') ? 130 : 54;
            state.player.y = Math.max(topLimit, Math.min(height - state.player.h - 10, state.player.y));

            const playerBounds = SpaceOrbit.getCorridorBoundsAtScreenY(
                state.currentLevel,
                state.levelState,
                state.worldScrollY,
                state.player.y + state.player.h / 2
            );
            if (state.player.x < playerBounds.leftX + 4) {
                state.player.x = playerBounds.leftX + 4;
            } else if (state.player.x + state.player.w > playerBounds.rightX - 4) {
                state.player.x = playerBounds.rightX - state.player.w - 4;
            }

            if (state.levelState === 'waves' && state.worldScrollY >= state.nextTurretScroll) {
                entities.spawnEdgeTurret(state);
                state.nextTurretScroll = state.worldScrollY + Math.max(135, 250 - state.currentLevel * 22) + Math.random() * 80;
            }

            if (
                state.levelState === 'waves' &&
                currentLvlCfg.groundTurretInterval > 0 &&
                state.worldScrollY >= state.nextGroundTurretScroll
            ) {
                entities.spawnGroundTurret(state);
                state.nextGroundTurretScroll =
                    state.worldScrollY + currentLvlCfg.groundTurretInterval + Math.random() * 90;
            }

            // Spieler-Geschosse aktualisieren
            for (let bi = state.bullets.length - 1; bi >= 0; bi--) {
                const b = state.bullets[bi];
                if (b.life !== undefined) {
                    b.life--;
                    if (b.life <= 0) {
                        state.bullets.splice(bi, 1);
                        continue;
                    }
                }
                if (b.homing) {
                    let bestTarget = null;
                    let bestDistSq = Infinity;
                    if (state.activeBoss && state.activeBoss.y + state.activeBoss.h / 2 < b.y + 15) {
                        const tx = state.activeBoss.x + state.activeBoss.w / 2;
                        const ty = state.activeBoss.y + state.activeBoss.h / 2;
                        const d2 = (tx - b.x) * (tx - b.x) + (ty - b.y) * (ty - b.y);
                        if (d2 < bestDistSq) { bestDistSq = d2; bestTarget = { x: tx, y: ty }; }
                    }
                    for (let ei = 0; ei < state.enemies.length; ei++) {
                        const e = state.enemies[ei];
                        const ty = e.y + e.h / 2;
                        if (ty >= b.y + 15) continue;
                        const tx = e.x + e.w / 2;
                        const d2 = (tx - b.x) * (tx - b.x) + (ty - b.y) * (ty - b.y);
                        if (d2 < bestDistSq) { bestDistSq = d2; bestTarget = { x: tx, y: ty }; }
                    }
                    if (!bestTarget) {
                        for (let gi = 0; gi < state.groundTurrets.length; gi++) {
                            const g = state.groundTurrets[gi];
                            if (g.hatchProgress < 0.65) continue;
                            const ty = g.y + g.h / 2;
                            if (ty >= b.y + 15) continue;
                            const tx = g.x + g.w / 2;
                            const d2 = (tx - b.x) * (tx - b.x) + (ty - b.y) * (ty - b.y);
                            if (d2 < bestDistSq) { bestDistSq = d2; bestTarget = { x: tx, y: ty }; }
                        }
                    }
                    if (!bestTarget) {
                        for (let ti = 0; ti < state.edgeTurrets.length; ti++) {
                            const t = state.edgeTurrets[ti];
                            const ty = t.y + t.h / 2;
                            if (ty >= b.y + 15) continue;
                            const tx = t.x + t.w / 2;
                            const d2 = (tx - b.x) * (tx - b.x) + (ty - b.y) * (ty - b.y);
                            if (d2 < bestDistSq) { bestDistSq = d2; bestTarget = { x: tx, y: ty }; }
                        }
                    }
                    if (bestTarget && bestDistSq < 360 * 360) {
                        const dx = bestTarget.x - b.x;
                        const dy = bestTarget.y - b.y;
                        const len = Math.hypot(dx, dy) || 1;
                        const spd = Math.max(7.5, Math.hypot(b.vx || 0, b.vy));
                        b.vx = (b.vx || 0) * 0.84 + (dx / len) * spd * 0.16;
                        b.vy = b.vy * 0.84 + (dy / len) * spd * 0.16;
                    } else {
                        b.vx = (b.vx || 0) * 0.9;
                        b.vy = Math.min(b.vy, -7.5);
                    }
                }
                b.x += (b.vx || 0);
                b.y += b.vy;
                const wb = SpaceOrbit.getCorridorBoundsAtScreenY(state.currentLevel, state.levelState, state.worldScrollY, b.y);
                if (b.y < -20 || b.y > height + 20 || b.x < wb.leftX - 18 || b.x > wb.rightX + 18) {
                    state.bullets.splice(bi, 1);
                }
            }

            // Gegnerische Plasmageschosse
            for (let ebi = state.enemyBullets.length - 1; ebi >= 0; ebi--) {
                const eb = state.enemyBullets[ebi];
                eb.x += (eb.vx || 0);
                eb.y += eb.vy;

                if (
                    state.player.invulnerableFrames === 0 &&
                    eb.x < state.player.x + state.player.w - 4 &&
                    eb.x + eb.w > state.player.x + 4 &&
                    eb.y < state.player.y + state.player.h - 4 &&
                    eb.y + eb.h > state.player.y + 4
                ) {
                    state.enemyBullets.splice(ebi, 1);
                    damagePlayer();
                    if (state.gameOver) break;
                    continue;
                }

                if (eb.y > height + 25 || eb.y < -30 || eb.x < -25 || eb.x > width + 25) {
                    state.enemyBullets.splice(ebi, 1);
                }
            }

            // Boden-Klappgeschütze (Level 4 & 5)
            entities.updateGroundTurrets(state, currentLvlCfg);

            // Rand-Geschütztürme
            for (let ti = state.edgeTurrets.length - 1; ti >= 0; ti--) {
                const t = state.edgeTurrets[ti];
                t.y += currentLvlCfg.scrollSpeed;
                const wb = SpaceOrbit.getCorridorBoundsAtScreenY(state.currentLevel, state.levelState, state.worldScrollY, t.y + t.h / 2);
                t.x = (t.side === 'left') ? wb.leftX - 4 : wb.rightX - t.w + 4;

                if (t.y > 24 && t.y < height - 60) {
                    t.shootTimer--;
                    if (t.shootTimer <= 0) {
                        t.shootTimer = Math.max(58, 115 - state.currentLevel * 10);
                        entities.fireAimedBullet(state, t.x + t.w / 2, t.y + t.h / 2, 3.6 + state.currentLevel * 0.35, '#fb7185', 8);
                    }
                }

                if (
                    state.player.invulnerableFrames === 0 &&
                    t.x < state.player.x + state.player.w &&
                    t.x + t.w > state.player.x &&
                    t.y < state.player.y + state.player.h &&
                    t.y + t.h > state.player.y
                ) {
                    damagePlayer();
                }

                let destroyed = false;
                for (let bi = state.bullets.length - 1; bi >= 0; bi--) {
                    const b = state.bullets[bi];
                    if (b.x < t.x + t.w && b.x + b.w > t.x && b.y < t.y + t.h && b.y + b.h > t.y) {
                        if (b.hitSet) {
                            if (b.hitSet.has(t)) continue;
                            b.hitSet.add(t);
                        }
                        b.pierce = (b.pierce || 1) - 1;
                        if (b.pierce <= 0) state.bullets.splice(bi, 1);
                        if (b.splashRadius) {
                            entities.applyMissileSplash(state, b.x, b.y, b.splashRadius, (b.dmg || 1) * 0.55, null);
                        }
                        t.hp -= (b.dmg || 1);
                        entities.createExplosion(state, b.x, b.y, b.color || '#fbbf24', b.splashRadius ? 12 : 5);
                        if (t.hp <= 0) {
                            entities.createExplosion(state, t.x + t.w / 2, t.y + t.h / 2, '#f97316', 18);
                            entities.maybeDropPowerup(state, t.x + t.w / 2, t.y + t.h / 2, 0.28);
                            state.edgeTurrets.splice(ti, 1);
                            state.score += 180;
                            destroyed = true;
                            break;
                        }
                    }
                }

                if (!destroyed && t.y > height + 30) {
                    state.edgeTurrets.splice(ti, 1);
                }
            }

            // Power-Ups
            for (let pi = state.powerups.length - 1; pi >= 0; pi--) {
                const p = state.powerups[pi];
                p.y += p.vy;
                if (
                    p.x < state.player.x + state.player.w &&
                    p.x + p.w > state.player.x &&
                    p.y < state.player.y + state.player.h &&
                    p.y + p.h > state.player.y
                ) {
                    if (p.type === 'weapon') {
                        const kind = p.weaponKind || 'laser';
                        const sys = SpaceOrbit.WEAPON_SYSTEMS[kind] || SpaceOrbit.WEAPON_SYSTEMS.laser;
                        if (state.player.weaponType === kind) {
                            if (state.player.weaponLevel < 3) state.player.weaponLevel++;
                            else state.score += 400;
                        } else {
                            state.player.weaponType = kind;
                            state.player.weaponLevel = Math.max(1, state.player.weaponLevel);
                        }
                        entities.createExplosion(state, p.x + 11, p.y + 11, sys.color, 18);
                    } else {
                        if (state.player.lives < state.player.maxLives) state.player.lives++;
                        else state.score += 250;
                        state.score += 150;
                        entities.createExplosion(state, p.x + 11, p.y + 11, '#ef4444', 18);
                    }
                    state.powerups.splice(pi, 1);
                    continue;
                }
                if (p.y > height + 24) {
                    state.powerups.splice(pi, 1);
                }
            }

            // Minion-Wellen
            for (let ei = state.enemies.length - 1; ei >= 0; ei--) {
                const e = state.enemies[ei];
                if (!e) continue;
                if (e.hp <= 0) {
                    entities.createExplosion(state, e.x + e.w / 2, e.y + e.h / 2, '#f97316', 14);
                    entities.maybeDropPowerup(state, e.x + e.w / 2, e.y + e.h / 2, 0);
                    state.enemies.splice(ei, 1);
                    state.score += 120;
                    if (state.levelState === 'waves') state.minionsKilled++;
                    continue;
                }
                e.y += e.speed;
                e.x += (e.vx || 0);
                const eb = SpaceOrbit.getCorridorBoundsAtScreenY(state.currentLevel, state.levelState, state.worldScrollY, e.y + e.h / 2);
                if (e.x < eb.leftX + 8) {
                    e.x = eb.leftX + 8;
                    e.vx = Math.abs(e.vx || 0);
                } else if (e.x + e.w > eb.rightX - 8) {
                    e.x = eb.rightX - e.w - 8;
                    e.vx = -Math.abs(e.vx || 0);
                }

                if (e.y > 25 && e.y < height - 110) {
                    e.shootTimer--;
                    if (e.shootTimer <= 0) {
                        e.shootTimer = Math.max(80, 150 - state.currentLevel * 14);
                        entities.fireAimedBullet(state, e.x + e.w / 2, e.y + e.h, 3.6 + state.currentLevel * 0.25, '#f43f5e', 7);
                    }
                }

                if (
                    state.player.invulnerableFrames === 0 &&
                    e.x < state.player.x + state.player.w &&
                    e.x + e.w > state.player.x &&
                    e.y < state.player.y + state.player.h &&
                    e.y + e.h > state.player.y
                ) {
                    state.enemies.splice(ei, 1);
                    damagePlayer();
                    if (state.gameOver) break;
                    continue;
                }

                let enemyHit = false;
                for (let bi = state.bullets.length - 1; bi >= 0; bi--) {
                    const b = state.bullets[bi];
                    if (b.x < e.x + e.w && b.x + b.w > e.x && b.y < e.y + e.h && b.y + b.h > e.y) {
                        if (b.hitSet) {
                            if (b.hitSet.has(e)) continue;
                            b.hitSet.add(e);
                        }
                        b.pierce = (b.pierce || 1) - 1;
                        if (b.pierce <= 0) state.bullets.splice(bi, 1);
                        if (b.splashRadius) {
                            entities.applyMissileSplash(state, b.x, b.y, b.splashRadius, (b.dmg || 1) * 0.55, e);
                        }
                        e.hp -= (b.dmg || 1);
                        entities.createExplosion(state, b.x, b.y, b.color || '#fbbf24', b.splashRadius ? 12 : 5);
                        if (e.hp <= 0) {
                            entities.createExplosion(state, e.x + e.w / 2, e.y + e.h / 2, '#f97316', 14);
                            entities.maybeDropPowerup(state, e.x + e.w / 2, e.y + e.h / 2, 0);
                            state.enemies.splice(ei, 1);
                            state.score += 120;
                            if (state.levelState === 'waves') state.minionsKilled++;
                            enemyHit = true;
                            break;
                        }
                    }
                }

                if (!enemyHit && e.y > height + 30) {
                    state.enemies.splice(ei, 1);
                }
            }

            if (state.levelState === 'waves' && state.minionsKilled >= currentLvlCfg.minionsNeeded && state.enemies.length === 0) {
                state.levelState = 'boss_warning';
                state.stateTimer = 95;
            }

            if (state.levelState === 'boss_warning') {
                state.stateTimer--;
                if (state.stateTimer <= 0) {
                    entities.startBoss(state, currentLvlCfg.boss);
                }
            }

            // Endbosse
            if (state.levelState === 'boss' && state.activeBoss) {
                const boss = state.activeBoss;
                const enraged = boss.hp <= boss.maxHp * 0.5;
                boss.phase = enraged ? 2 : 1;
                const speedMult = enraged ? 1.38 : 1.0;

                boss.x += boss.vx * speedMult;
                boss.y = boss.baseY + Math.sin(state.frameCount * (enraged ? 0.055 : 0.032)) * (enraged ? 26 : 14);

                const bb = SpaceOrbit.getCorridorBoundsAtScreenY(state.currentLevel, state.levelState, state.worldScrollY, boss.y + boss.h / 2);
                if (boss.x < bb.leftX + 12) {
                    boss.x = bb.leftX + 12;
                    boss.vx = Math.abs(boss.vx);
                } else if (boss.x + boss.w > bb.rightX - 12) {
                    boss.x = bb.rightX - 12 - boss.w;
                    boss.vx = -Math.abs(boss.vx);
                }

                boss.timer++;
                const effectiveCd = enraged ? Math.max(16, Math.floor(boss.shootCooldown * 0.72)) : boss.shootCooldown;
                if (boss.timer >= effectiveCd) {
                    boss.timer = 0;
                    const bx = boss.x + boss.w / 2;
                    const by = boss.y + boss.h;

                    if (state.currentLevel === 1) {
                        entities.fireAimedBullet(state, boss.x + 18, by, boss.bulletSpeed, '#ef4444', 8);
                        entities.fireAimedBullet(state, boss.x + boss.w - 18, by, boss.bulletSpeed, '#ef4444', 8);
                        if (enraged) {
                            state.enemyBullets.push({ x: bx - 4, y: by, w: 9, h: 15, vx: 0, vy: boss.bulletSpeed + 0.8, color: '#fbbf24' });
                        }
                    } else if (state.currentLevel === 2) {
                        for (const vx of [-1.7, 0, 1.7]) {
                            state.enemyBullets.push({ x: bx - 4, y: by, w: 9, h: 14, vx, vy: boss.bulletSpeed, color: '#a855f7' });
                        }
                        if (enraged) {
                            entities.fireAimedBullet(state, boss.x + 16, by, boss.bulletSpeed + 0.5, '#f43f5e', 8);
                            entities.fireAimedBullet(state, boss.x + boss.w - 16, by, boss.bulletSpeed + 0.5, '#f43f5e', 8);
                        }
                    } else if (state.currentLevel === 3) {
                        for (const vx of [-2.4, -0.8, 0.8, 2.4]) {
                            state.enemyBullets.push({ x: bx - 4, y: by, w: 9, h: 15, vx, vy: boss.bulletSpeed, color: '#f59e0b' });
                        }
                        entities.fireAimedBullet(state, bx, by, boss.bulletSpeed + 0.7, '#ef4444', 10);
                    } else if (state.currentLevel === 4) {
                        for (const vx of [-2.8, -1.4, 0, 1.4, 2.8]) {
                            state.enemyBullets.push({ x: bx - 4, y: by, w: 9, h: 15, vx, vy: boss.bulletSpeed, color: '#38bdf8' });
                        }
                        if (enraged) {
                            entities.fireAimedBullet(state, boss.x + 20, by, boss.bulletSpeed + 0.8, '#fb7185', 9);
                            entities.fireAimedBullet(state, boss.x + boss.w - 20, by, boss.bulletSpeed + 0.8, '#fb7185', 9);
                        }
                    } else {
                        for (const vx of [-3.0, -1.5, 0, 1.5, 3.0]) {
                            state.enemyBullets.push({ x: bx - 5, y: by, w: 10, h: 16, vx, vy: boss.bulletSpeed, color: '#fbbf24' });
                        }
                        entities.fireAimedBullet(state, boss.x + 22, by, boss.bulletSpeed + 0.9, '#ef4444', 9);
                        entities.fireAimedBullet(state, boss.x + boss.w - 22, by, boss.bulletSpeed + 0.9, '#ef4444', 9);
                    }
                }

                if (state.currentLevel >= 3 && enraged) {
                    boss.specialTimer++;
                    if (boss.specialTimer >= 210 && state.enemies.length < 3) {
                        boss.specialTimer = 0;
                        state.enemies.push({
                            x: boss.x + boss.w / 2 - 14,
                            y: boss.y + boss.h,
                            w: 26, h: 20,
                            vx: (Math.random() < 0.5 ? -1.4 : 1.4),
                            speed: 2.1, hp: 2, maxHp: 2, shootTimer: 60, type: 'striker'
                        });
                    }
                }

                for (let bi = state.bullets.length - 1; bi >= 0; bi--) {
                    const b = state.bullets[bi];
                    if (b.x < boss.x + boss.w && b.x + b.w > boss.x && b.y < boss.y + boss.h && b.y + b.h > boss.y) {
                        if (b.hitSet) {
                            if (b.hitSet.has(boss)) continue;
                            b.hitSet.add(boss);
                        }
                        b.pierce = (b.pierce || 1) - 1;
                        if (b.pierce <= 0) state.bullets.splice(bi, 1);
                        if (b.splashRadius) {
                            entities.applyMissileSplash(state, b.x, b.y, b.splashRadius, (b.dmg || 1) * 0.55, null);
                        }
                        boss.hp -= (b.dmg || 1);
                        entities.createExplosion(state, b.x, b.y, b.color || '#f59e0b', b.splashRadius ? 12 : 6);
                        state.score += 40;

                        if (boss.hp <= 0) {
                            entities.createExplosion(state, boss.x + boss.w / 2, boss.y + boss.h / 2, '#ef4444', 45);
                            entities.maybeDropPowerup(state, boss.x + boss.w / 2, boss.y + boss.h / 2, 0.8);
                            state.score += state.currentLevel * 1200;
                            state.activeBoss = null;
                            state.levelState = 'level_cleared';
                            state.stateTimer = 115;
                            break;
                        }
                    }
                }
            }

            if (state.levelState === 'level_cleared') {
                state.stateTimer--;
                if (state.stateTimer <= 0) {
                    advanceToNextLevel();
                }
            }

            for (let pi = state.particles.length - 1; pi >= 0; pi--) {
                const p = state.particles[pi];
                p.x += p.vx;
                p.y += p.vy;
                p.life--;
                if (p.life <= 0) state.particles.splice(pi, 1);
            }
        }

        function showSpaceOrbitEndOverlay(isVictory) {
            if (endOverlayShown) return;
            endOverlayShown = true;
            if (spawnTimer) {
                clearInterval(spawnTimer);
                spawnTimer = null;
            }
            const overlay = document.getElementById('spaceOrbitEndOverlay');
            const titleEl = document.getElementById('spaceOrbitEndTitle');
            const summaryEl = document.getElementById('spaceOrbitEndSummary');
            const nickEl = document.getElementById('spaceOrbitNickname');
            const statusEl = document.getElementById('spaceOrbitSaveStatus');
            const saveBtn = document.getElementById('spaceOrbitSaveScoreBtn');
            const restartBtn = document.getElementById('spaceOrbitRestartBtn');
            if (!overlay) return;

            const i18n = global.WEAVE_GAMES_I18N || {};
            const wpn = SpaceOrbit.getWeaponSpec(state.player.weaponType, state.player.weaponLevel);
            if (titleEl) {
                titleEl.textContent = isVictory
                    ? (i18n.victory_title || '🏆 GLÜCKWUNSCH! SIEG! 🏆')
                    : (i18n.mission_failed || 'MISSION FEHLGESCHLAGEN');
                titleEl.style.color = isVictory ? '#eab308' : '#ef4444';
            }
            if (summaryEl) {
                summaryEl.textContent = 'Level ' + state.currentLevel + '/' + SpaceOrbit.TOTAL_LEVELS + ' • ' + state.score + ' ' + (i18n.points || 'Punkte') + ' • ' + wpn.label;
            }
            if (nickEl && !nickEl.value.trim()) {
                const siteAlias = (global.WEAVE_GAMES_PLAYER && (global.WEAVE_GAMES_PLAYER.nickname || global.WEAVE_GAMES_PLAYER.username)) || '';
                const savedNick = localStorage.getItem('weave_space_orbit_nick') || '';
                nickEl.value = siteAlias || savedNick || '';
            }
            const runEntryId = 'run_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);

            async function submitHighscore(isAuto) {
                const typed = nickEl ? nickEl.value.trim() : '';
                const siteAlias = (global.WEAVE_GAMES_PLAYER && (global.WEAVE_GAMES_PLAYER.nickname || global.WEAVE_GAMES_PLAYER.username)) || '';
                const finalNick = typed || siteAlias || 'Pilot';
                if (typed) localStorage.setItem('weave_space_orbit_nick', typed);
                if (saveBtn) saveBtn.disabled = true;
                if (statusEl) {
                    statusEl.style.color = '#94a3b8';
                    statusEl.textContent = i18n.saving_score || 'Speichere Highscore...';
                }
                try {
                    const resp = await fetch('api/games.php?action=save_highscore', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            game: 'space-orbit',
                            entry_id: runEntryId,
                            nickname: finalNick,
                            score: state.score,
                            level: state.currentLevel,
                            weapon: wpn.label,
                            victory: !!isVictory
                        })
                    });
                    const data = await resp.json();
                    if (data && data.success) {
                        if (statusEl) {
                            statusEl.style.color = '#4ade80';
                            const tpl = isAuto
                                ? (i18n.saved_auto || '✓ Automatisch gespeichert ({name})!')
                                : (i18n.saved_manual || '✓ Highscore gespeichert ({name})!');
                            statusEl.textContent = tpl.replace('{name}', finalNick);
                        }
                        if (typeof global.renderSpaceOrbitHighscores === 'function') {
                            global.renderSpaceOrbitHighscores(data.highscores || []);
                        }
                    } else {
                        if (statusEl) {
                            statusEl.style.color = '#ef4444';
                            statusEl.textContent = (data && data.error) ? data.error : (i18n.save_error || 'Fehler beim Speichern.');
                        }
                    }
                } catch (err) {
                    if (statusEl) {
                        statusEl.style.color = '#ef4444';
                        statusEl.textContent = i18n.save_network_error || 'Netzwerkfehler beim Speichern.';
                    }
                } finally {
                    if (saveBtn) saveBtn.disabled = false;
                }
            }

            if (statusEl) statusEl.textContent = '';
            if (saveBtn) {
                saveBtn.disabled = false;
                saveBtn.onclick = function () {
                    submitHighscore(false);
                };
            }
            if (state.score > 0) {
                submitHighscore(true);
            }
            if (restartBtn) {
                restartBtn.onclick = function () {
                    endOverlayShown = false;
                    restartCampaign();
                };
            }
            overlay.style.display = 'flex';
        }

        function loop() {
            update();
            SpaceOrbit.renderer.drawFrame(ctx, state);
            if (!state.gameOver && !state.victory) {
                rafId = requestAnimationFrame(loop);
            } else {
                SpaceOrbit.renderer.drawFrame(ctx, state);
                showSpaceOrbitEndOverlay(state.victory);
            }
        }

        if (spawnTimer) clearInterval(spawnTimer);
        spawnTimer = setInterval(() => entities.spawnMinion(state), 820);
        rafId = requestAnimationFrame(loop);
    }

    global.initSpaceOrbitGame = initSpaceOrbitGame;
})(window);
