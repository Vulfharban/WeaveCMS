/**
 * ============================================================================
 * Weave Games – Space Orbit: Konfiguration, Waffen-Systeme & Level-Daten
 * ============================================================================
 */
(function (global) {
    'use strict';

    const SpaceOrbit = (global.SpaceOrbit = global.SpaceOrbit || {});

    SpaceOrbit.WIDTH = 800;
    SpaceOrbit.HEIGHT = 460;
    SpaceOrbit.TOTAL_LEVELS = 5;

    SpaceOrbit.WEAPON_SYSTEMS = {
        laser: {
            id: 'laser',
            name: 'Puls-Laser',
            shortName: 'Laser',
            badge: 'L',
            color: '#38bdf8',
            cooldowns: [9, 7, 5]
        },
        spread: {
            id: 'spread',
            name: 'Plasma-Schrot',
            shortName: 'Schrot',
            badge: 'S',
            color: '#34d399',
            cooldowns: [12, 10, 8]
        },
        rail: {
            id: 'rail',
            name: 'Railgun',
            shortName: 'Rail',
            badge: 'R',
            color: '#c084fc',
            cooldowns: [16, 13, 10]
        },
        missile: {
            id: 'missile',
            name: 'Zielraketen',
            shortName: 'Rakete',
            badge: 'M',
            color: '#fb923c',
            cooldowns: [15, 12, 9]
        }
    };

    SpaceOrbit.WEAPON_KEYS = ['laser', 'spread', 'rail', 'missile'];

    SpaceOrbit.LEVELS = {
        1: {
            name: 'Tiefraum & Nebel-Orbit',
            theme: 'space',
            minionsNeeded: 28,
            scrollSpeed: 1.9,
            wallBase: 36,
            wallAmp: 24,
            turretChance: 0.42,
            groundTurretInterval: 0,
            bgTop: '#020617',
            bgBot: '#0b1129',
            wallFill: '#1e293b',
            wallEdge: '#475569',
            minionColor: '#f97316',
            boss: {
                name: 'Viper Frigate',
                title: 'BOSS 1: VIPER FRIGATE',
                maxHp: 95,
                w: 104,
                h: 44,
                speed: 2.8,
                shootCooldown: 38,
                color: '#e11d48',
                bulletSpeed: 5.2
            }
        },
        2: {
            name: 'Asteroiden-Canyon',
            theme: 'asteroid',
            minionsNeeded: 36,
            scrollSpeed: 2.2,
            wallBase: 58,
            wallAmp: 38,
            turretChance: 0.52,
            groundTurretInterval: 0,
            bgTop: '#0c0a09',
            bgBot: '#1c1917',
            wallFill: '#44403c',
            wallEdge: '#78716c',
            minionColor: '#c084fc',
            boss: {
                name: 'Dreadnought Cruiser',
                title: 'BOSS 2: DREADNOUGHT CRUISER',
                maxHp: 150,
                w: 136,
                h: 50,
                speed: 3.1,
                shootCooldown: 32,
                color: '#9333ea',
                bulletSpeed: 5.6
            }
        },
        3: {
            name: 'Planeten-Oberfläche',
            theme: 'planet_surface',
            minionsNeeded: 44,
            scrollSpeed: 2.5,
            wallBase: 66,
            wallAmp: 46,
            turretChance: 0.60,
            groundTurretInterval: 0,
            bgTop: '#451a03',
            bgBot: '#7c2d12',
            wallFill: '#9a3412',
            wallEdge: '#ea580c',
            minionColor: '#fbbf24',
            boss: {
                name: 'Sandstorm Gunship',
                title: 'BOSS 3: SANDSTORM GUNSHIP',
                maxHp: 220,
                w: 148,
                h: 54,
                speed: 3.3,
                shootCooldown: 27,
                color: '#d97706',
                bulletSpeed: 6.0
            }
        },
        4: {
            name: 'Planeten-Basis (Bunkergraben)',
            theme: 'planet_base',
            minionsNeeded: 52,
            scrollSpeed: 2.7,
            wallBase: 74,
            wallAmp: 40,
            turretChance: 0.68,
            groundTurretInterval: 230,
            bgTop: '#0f172a',
            bgBot: '#1e293b',
            wallFill: '#334155',
            wallEdge: '#94a3b8',
            minionColor: '#38bdf8',
            boss: {
                name: 'Fortress Warden',
                title: 'BOSS 4: FORTRESS WARDEN',
                maxHp: 300,
                w: 168,
                h: 58,
                speed: 3.0,
                shootCooldown: 23,
                color: '#0284c7',
                bulletSpeed: 6.4
            }
        },
        5: {
            name: 'Orbital-Zitadelle (Kern)',
            theme: 'citadel',
            minionsNeeded: 64,
            scrollSpeed: 3.0,
            wallBase: 68,
            wallAmp: 48,
            turretChance: 0.74,
            groundTurretInterval: 185,
            bgTop: '#1a0414',
            bgBot: '#3b0724',
            wallFill: '#4c0519',
            wallEdge: '#f43f5e',
            minionColor: '#fb7185',
            boss: {
                name: 'Titan Mothership',
                title: 'FINAL BOSS 5: TITAN MOTHERSHIP',
                maxHp: 420,
                w: 196,
                h: 64,
                speed: 3.2,
                shootCooldown: 19,
                color: '#f59e0b',
                bulletSpeed: 6.8
            }
        }
    };

    SpaceOrbit.getWeaponSpec = function (weaponType, weaponLevel) {
        const sys = SpaceOrbit.WEAPON_SYSTEMS[weaponType] || SpaceOrbit.WEAPON_SYSTEMS.laser;
        const lvl = Math.max(1, Math.min(3, weaponLevel || 1));
        return {
            ...sys,
            level: lvl,
            cooldown: sys.cooldowns[lvl - 1],
            label: sys.name + ' Mk.' + lvl
        };
    };

    SpaceOrbit.getCorridorBoundsAtScreenY = function (currentLevel, levelState, worldScrollY, screenY) {
        const width = SpaceOrbit.WIDTH;
        const height = SpaceOrbit.HEIGHT;
        const cfg = SpaceOrbit.LEVELS[currentLevel] || SpaceOrbit.LEVELS[1];
        const wy = worldScrollY + (height - screenY);
        const bossFactor = (levelState === 'boss') ? 0.55 : 1.0;

        const leftWave =
            Math.sin(wy * 0.0085 + currentLevel * 1.1) * (cfg.wallAmp * 0.62) +
            Math.sin(wy * 0.021 + 0.7) * (cfg.wallAmp * 0.38);
        const rightWave =
            Math.cos(wy * 0.0078 + currentLevel * 1.7) * (cfg.wallAmp * 0.62) +
            Math.sin(wy * 0.019 + 2.3) * (cfg.wallAmp * 0.38);

        let leftX = Math.max(14, (cfg.wallBase + leftWave) * bossFactor);
        let rightX = width - Math.max(14, (cfg.wallBase + rightWave) * bossFactor);

        const minGap = 340;
        if (rightX - leftX < minGap) {
            const mid = (leftX + rightX) / 2;
            leftX = Math.max(14, mid - minGap / 2);
            rightX = Math.min(width - 14, mid + minGap / 2);
        }
        return { leftX, rightX };
    };
})(window);
