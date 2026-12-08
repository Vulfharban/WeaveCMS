/**
 * ============================================================================
 * Weave Games – Space Orbit: Entitäten, Spawning, Boden-Klappgeschütze & Bosse
 * ============================================================================
 */
(function (global) {
    'use strict';

    const SpaceOrbit = (global.SpaceOrbit = global.SpaceOrbit || {});

    function createExplosion(state, x, y, color = '#f97316', count = 12) {
        for (let i = 0; i < count; i++) {
            if (state.particles.length >= 220) break;
            const angle = Math.random() * Math.PI * 2;
            const spd = Math.random() * 3.8 + 1;
            state.particles.push({
                x,
                y,
                vx: Math.cos(angle) * spd,
                vy: Math.sin(angle) * spd,
                life: 24 + Math.floor(Math.random() * 10),
                maxLife: 34,
                color
            });
        }
    }

    function maybeDropPowerup(state, x, y, bonusChance = 0) {
        const lvlCfg = SpaceOrbit.LEVELS[state.currentLevel] || SpaceOrbit.LEVELS[1];
        const lifeInterval = Math.max(4, Math.floor(lvlCfg.minionsNeeded / (state.levelLifeDropsMax + 1)));
        const milestoneReached =
            state.levelLifeDropsSpawned < state.levelLifeDropsMax &&
            state.minionsKilled + 1 >= (state.levelLifeDropsSpawned + 1) * lifeInterval;

        if (milestoneReached) {
            state.levelLifeDropsSpawned++;
            state.powerups.push({
                x: x - 11,
                y: y - 11,
                w: 22,
                h: 22,
                vy: 1.8,
                type: 'life',
                weaponKind: null
            });
            return;
        }

        const roll = Math.random();
        if (roll < 0.28 + bonusChance) {
            const weaponKind = SpaceOrbit.WEAPON_KEYS[Math.floor(Math.random() * SpaceOrbit.WEAPON_KEYS.length)];
            state.powerups.push({
                x: x - 11,
                y: y - 11,
                w: 22,
                h: 22,
                vy: 1.85,
                type: 'weapon',
                weaponKind
            });
        }
    }

    function fireAimedBullet(state, sx, sy, speed, color, size = 8) {
        const px = state.player.x + state.player.w / 2;
        const py = state.player.y + state.player.h / 2;
        const dx = px - sx;
        const dy = py - sy;
        const dist = Math.hypot(dx, dy) || 1;
        state.enemyBullets.push({
            x: sx - size / 2,
            y: sy - size / 2,
            w: size,
            h: size + 3,
            vx: (dx / dist) * speed,
            vy: (dy / dist) * speed,
            color
        });
    }

    function fireAngleBullet(state, sx, sy, angle, speed, color, size = 8) {
        state.enemyBullets.push({
            x: sx - size / 2,
            y: sy - size / 2,
            w: size,
            h: size,
            vx: Math.cos(angle) * speed,
            vy: Math.sin(angle) * speed,
            color
        });
    }

    function spawnEdgeTurret(state) {
        const cfg = SpaceOrbit.LEVELS[state.currentLevel] || SpaceOrbit.LEVELS[1];
        if (Math.random() > cfg.turretChance) return;
        const side = Math.random() < 0.5 ? 'left' : 'right';
        const bounds = SpaceOrbit.getCorridorBoundsAtScreenY(
            state.currentLevel,
            state.levelState,
            state.worldScrollY,
            -16
        );
        const hp = 2 + Math.floor(state.currentLevel * 0.7);
        state.edgeTurrets.push({
            side,
            y: -18,
            w: 24,
            h: 22,
            x: side === 'left' ? bounds.leftX - 4 : bounds.rightX - 20,
            hp,
            maxHp: hp,
            shootTimer: 35 + Math.floor(Math.random() * 45)
        });
    }

    function spawnGroundTurret(state) {
        if (state.currentLevel < 4) return;
        const w = 36;
        const h = 36;
        const bounds = SpaceOrbit.getCorridorBoundsAtScreenY(
            state.currentLevel,
            state.levelState,
            state.worldScrollY,
            -24
        );
        const minX = bounds.leftX + 42;
        const maxX = bounds.rightX - 42 - w;
        if (maxX <= minX) return;

        const x = minX + Math.random() * (maxX - minX);
        const hp = state.currentLevel === 4 ? 4 : 6;
        const px = state.player.x + state.player.w / 2;
        const py = state.player.y + state.player.h / 2;
        const initAngle = Math.atan2(py - (-24 + h / 2), px - (x + w / 2));

        state.groundTurrets.push({
            x,
            y: -h,
            w,
            h,
            hp,
            maxHp: hp,
            angle: initAngle,
            hatchProgress: 0,
            hatchState: 'closed', // 'closed' | 'opening' | 'open' | 'closing'
            stateTimer: 28 + Math.floor(Math.random() * 20),
            shootTimer: 36 + Math.floor(Math.random() * 25)
        });
    }

    function updateGroundTurrets(state, currentLvlCfg) {
        const px = state.player.x + state.player.w / 2;
        const py = state.player.y + state.player.h / 2;

        for (let gi = state.groundTurrets.length - 1; gi >= 0; gi--) {
            const g = state.groundTurrets[gi];
            g.y += currentLvlCfg.scrollSpeed;

            // Klappen-Zustandsautomat (zu -> öffnend -> offen -> schließend -> zu)
            if (g.hatchState === 'closed') {
                g.hatchProgress = 0;
                g.stateTimer--;
                if (g.stateTimer <= 0) {
                    g.hatchState = 'opening';
                    g.stateTimer = 22;
                }
            } else if (g.hatchState === 'opening') {
                g.hatchProgress = Math.min(1, g.hatchProgress + 1 / 22);
                g.stateTimer--;
                if (g.stateTimer <= 0) {
                    g.hatchState = 'open';
                    g.hatchProgress = 1;
                    g.stateTimer = state.currentLevel === 5 ? 125 : 110;
                }
            } else if (g.hatchState === 'open') {
                g.hatchProgress = 1;
                g.stateTimer--;
                if (g.stateTimer <= 0) {
                    g.hatchState = 'closing';
                    g.stateTimer = 22;
                }
            } else if (g.hatchState === 'closing') {
                g.hatchProgress = Math.max(0, g.hatchProgress - 1 / 22);
                g.stateTimer--;
                if (g.stateTimer <= 0) {
                    g.hatchState = 'closed';
                    g.hatchProgress = 0;
                    g.stateTimer = state.currentLevel === 5 ? 72 : 90;
                }
            }

            // 360°-Drehung der Kanone in Richtung Spieler
            const cx = g.x + g.w / 2;
            const cy = g.y + g.h / 2;
            const targetAngle = Math.atan2(py - cy, px - cx);
            const diff = Math.atan2(Math.sin(targetAngle - g.angle), Math.cos(targetAngle - g.angle));
            const turnSpeed = state.currentLevel === 5 ? 0.08 : 0.062;
            if (Math.abs(diff) <= turnSpeed) {
                g.angle = targetAngle;
            } else {
                g.angle += Math.sign(diff) * turnSpeed;
            }

            // Schießen nur bei geöffneter Klappe
            const isVulnerable = g.hatchProgress >= 0.65;
            if (g.hatchState === 'open' && g.y > 14 && g.y < SpaceOrbit.HEIGHT - 22) {
                g.shootTimer--;
                if (g.shootTimer <= 0) {
                    g.shootTimer = state.currentLevel === 5 ? 54 : 68;
                    const muzzleX = cx + Math.cos(g.angle) * 14;
                    const muzzleY = cy + Math.sin(g.angle) * 14;
                    fireAngleBullet(
                        state,
                        muzzleX,
                        muzzleY,
                        g.angle,
                        3.5 + state.currentLevel * 0.35,
                        '#f43f5e',
                        8
                    );
                }
            }

            // Treffbar NUR bei offener Klappe
            let destroyed = false;
            if (isVulnerable) {
                for (let bi = state.bullets.length - 1; bi >= 0; bi--) {
                    const b = state.bullets[bi];
                    if (
                        b.x < g.x + g.w &&
                        b.x + b.w > g.x &&
                        b.y < g.y + g.h &&
                        b.y + b.h > g.y
                    ) {
                        if (b.hitSet) {
                            if (b.hitSet.has(g)) continue;
                            b.hitSet.add(g);
                        }
                        b.pierce = (b.pierce || 1) - 1;
                        if (b.pierce <= 0) state.bullets.splice(bi, 1);
                        if (b.splashRadius) {
                            applyMissileSplash(state, b.x, b.y, b.splashRadius, (b.dmg || 1) * 0.55, null);
                        }
                        g.hp -= (b.dmg || 1);
                        createExplosion(state, b.x, b.y, b.color || '#38bdf8', b.splashRadius ? 12 : 5);
                        if (g.hp <= 0) {
                            createExplosion(state, cx, cy, '#f97316', 22);
                            maybeDropPowerup(state, cx, cy, 0.25);
                            state.groundTurrets.splice(gi, 1);
                            state.score += 240;
                            destroyed = true;
                            break;
                        }
                    }
                }
            }

            if (!destroyed && g.y > SpaceOrbit.HEIGHT + 36) {
                state.groundTurrets.splice(gi, 1);
            }
        }
    }

    function spawnMinion(state) {
        if (state.gameOver || state.victory || state.levelState !== 'waves') return;

        const bounds = SpaceOrbit.getCorridorBoundsAtScreenY(
            state.currentLevel,
            state.levelState,
            state.worldScrollY,
            0
        );
        const minX = bounds.leftX + 26;
        const maxX = bounds.rightX - 58;

        state.waveFocusX += (Math.random() * 65 + 35) * state.waveDirection;
        if (state.waveFocusX > maxX - 50) {
            state.waveFocusX = maxX - 50;
            state.waveDirection = -1;
        } else if (state.waveFocusX < minX + 50) {
            state.waveFocusX = minX + 50;
            state.waveDirection = 1;
        }

        const pattern = Math.random();
        const hp = state.currentLevel >= 4 ? 2 : 1;
        if (pattern < 0.45) {
            const sx = Math.max(minX, Math.min(maxX, state.waveFocusX + (Math.random() * 90 - 45)));
            state.enemies.push({
                x: sx,
                y: -26,
                w: 28,
                h: 22,
                vx: 0,
                speed: 1.9 + state.currentLevel * 0.22,
                hp,
                maxHp: hp,
                shootTimer: state.currentLevel >= 2 ? 75 + Math.floor(Math.random() * 55) : 9999,
                type: 'scout'
            });
        } else if (pattern < 0.80) {
            const base = Math.max(minX + 30, Math.min(maxX - 30, state.waveFocusX));
            state.enemies.push({
                x: base - 26,
                y: -26,
                w: 26,
                h: 22,
                vx: 0,
                speed: 2.0 + state.currentLevel * 0.18,
                hp,
                maxHp: hp,
                shootTimer: 110,
                type: 'wingman'
            });
            state.enemies.push({
                x: base + 26,
                y: -26,
                w: 26,
                h: 22,
                vx: 0,
                speed: 2.0 + state.currentLevel * 0.18,
                hp,
                maxHp: hp,
                shootTimer: 130,
                type: 'wingman'
            });
        } else {
            const sx = Math.max(minX + 20, Math.min(maxX - 20, state.waveFocusX));
            state.enemies.push({
                x: sx,
                y: -28,
                w: 32,
                h: 26,
                vx: (Math.random() < 0.5 ? -1 : 1) * (1.5 + state.currentLevel * 0.25),
                speed: 1.55 + state.currentLevel * 0.18,
                hp: hp + 1,
                maxHp: hp + 1,
                shootTimer: 65,
                type: 'striker'
            });
        }
    }

    function startBoss(state, cfg) {
        state.levelState = 'boss';
        state.activeBoss = {
            name: cfg.name,
            title: cfg.title,
            hp: cfg.maxHp,
            maxHp: cfg.maxHp,
            x: SpaceOrbit.WIDTH / 2 - cfg.w / 2,
            y: 44,
            baseY: 44,
            w: cfg.w,
            h: cfg.h,
            vx: cfg.speed,
            shootCooldown: cfg.shootCooldown,
            timer: 0,
            specialTimer: 0,
            bulletSpeed: cfg.bulletSpeed,
            color: cfg.color,
            phase: 1
        };
    }

    function applyMissileSplash(state, hx, hy, radius, splashDmg, directTarget) {
        const r2 = radius * radius;
        for (let i = 0; i < state.enemies.length; i++) {
            const target = state.enemies[i];
            if (!target || target === directTarget) continue;
            const cx = target.x + target.w / 2;
            const cy = target.y + target.h / 2;
            if ((cx - hx) * (cx - hx) + (cy - hy) * (cy - hy) <= r2) {
                target.hp -= splashDmg;
            }
        }
        for (let gi = state.groundTurrets.length - 1; gi >= 0; gi--) {
            const g = state.groundTurrets[gi];
            if (!g || g.hatchProgress < 0.65) continue;
            const cx = g.x + g.w / 2;
            const cy = g.y + g.h / 2;
            if ((cx - hx) * (cx - hx) + (cy - hy) * (cy - hy) <= r2) {
                g.hp -= splashDmg;
                if (g.hp <= 0) {
                    createExplosion(state, cx, cy, '#f97316', 22);
                    maybeDropPowerup(state, cx, cy, 0.25);
                    state.groundTurrets.splice(gi, 1);
                    state.score += 240;
                }
            }
        }
    }

    SpaceOrbit.entities = {
        createExplosion,
        maybeDropPowerup,
        fireAimedBullet,
        fireAngleBullet,
        spawnEdgeTurret,
        spawnGroundTurret,
        updateGroundTurrets,
        spawnMinion,
        startBoss,
        applyMissileSplash
    };
})(window);
