<?php
/** @var array $actions */
?>
<div class="quickactions-widget-container" style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 20px; padding: 1.5rem 1.75rem; margin-bottom: 2.25rem; box-shadow: 0 4px 20px rgba(0,0,0,0.02); position: relative;">
            
            <!-- Header-Bereich -->
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.85rem;">
                <div style="display:flex; align-items:center; gap:10px;">
                    <div style="width: 34px; height: 34px; border-radius: 10px; background: rgba(46,98,72,0.1); color: var(--primary); display: flex; align-items: center; justify-content: center;">
                        <span class="material-icons" style="font-size: 20px;">bolt</span>
                    </div>
                    <div>
                        <h4 style="margin:0; font-size: 1.05rem; font-weight: 700; color: var(--text-primary); letter-spacing: -0.2px;">
                            <?php echo __a('admin.quickactions.title', 'Schnellzugriffe & Workflows'); ?>
                        </h4>
                        <span style="font-size: 0.8rem; color: var(--text-secondary);">
                            <?php echo __a('admin.quickactions.subtitle', 'Deine persönlichen Favoriten für den schnellen Arbeitsalltag ({count} aktiv)', null, ['count' => count($actions)]); ?>
                        </span>
                    </div>
                </div>

                <button type="button" class="btn btn-outline" onclick="openQuickActionsModal()" style="padding: 6px 14px; font-size: 0.82rem; display: inline-flex; align-items: center; gap: 6px; border-radius: 10px;" title="<?php echo htmlspecialchars(__a('admin.quickactions.customize', 'Anpassen')); ?>">
                    <span class="material-icons" style="font-size: 16px; color: var(--primary);">tune</span> <?php echo __a('admin.quickactions.customize', 'Anpassen'); ?>
                </button>
            </div>

            <!-- Kachel-Grid -->
            <div class="quickactions-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 14px;">
                <?php foreach ($actions as $act): ?>
                    <?php
                    $isUrl = ($act['action_type'] === 'url');
                    $targetTab = $act['target'] ?? 'tab-dashboard';
                    $openBlank = !empty($act['open_blank']);
                    $triggerJs = $act['trigger_js'] ?? '';
                    $badge = $act['badge'] ?? null;
                    ?>
                    <?php if ($isUrl): ?>
                        <a href="<?php echo htmlspecialchars($act['target']); ?>" <?php if ($openBlank): ?>target="_blank" rel="noopener noreferrer"<?php endif; ?> class="quickaction-card" style="text-decoration:none;">
                    <?php else: ?>
                        <div class="quickaction-card" onclick="handleQuickActionClick('<?php echo htmlspecialchars($targetTab); ?>', '<?php echo htmlspecialchars($triggerJs); ?>')">
                    <?php endif; ?>
                            <div class="quickaction-icon-wrap" style="background: <?php echo htmlspecialchars($act['color']); ?>15; color: <?php echo htmlspecialchars($act['color']); ?>;">
                                <span class="material-icons" style="font-size: 24px;"><?php echo htmlspecialchars($act['icon']); ?></span>
                                <?php if ($badge): ?>
                                    <span class="quickaction-badge" title="<?php echo htmlspecialchars($badge['title']); ?>" style="background: <?php echo htmlspecialchars($badge['color']); ?>;">
                                        <?php echo htmlspecialchars($badge['text']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="quickaction-text-wrap">
                                <span class="quickaction-title"><?php echo htmlspecialchars($act['title']); ?></span>
                                <span class="quickaction-desc"><?php echo htmlspecialchars($act['description']); ?></span>
                            </div>
                            <span class="material-icons quickaction-arrow" style="font-size: 16px;">arrow_forward</span>
                    <?php if ($isUrl): ?>
                        </a>
                    <?php else: ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <style>
        .quickaction-card {
            background: rgba(255, 255, 255, 0.7);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            position: relative;
            transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
            user-select: none;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        .quickaction-card:hover {
            transform: translateY(-3px);
            border-color: var(--primary);
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.06);
            background: #fff;
        }
        .quickaction-icon-wrap {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            position: relative;
            transition: transform 0.2s ease;
        }
        .quickaction-card:hover .quickaction-icon-wrap {
            transform: scale(1.08);
        }
        .quickaction-badge {
            position: absolute;
            top: -4px;
            right: -4px;
            color: #fff;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 10px;
            border: 2px solid #fff;
            line-height: 1;
            box-shadow: 0 2px 6px rgba(0,0,0,0.15);
        }
        .quickaction-text-wrap {
            display: flex;
            flex-direction: column;
            gap: 2px;
            flex: 1;
            min-width: 0;
        }
        .quickaction-title {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .quickaction-desc {
            font-size: 0.76rem;
            color: var(--text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .quickaction-arrow {
            color: var(--text-secondary);
            opacity: 0.35;
            transition: all 0.2s ease;
            margin-left: auto;
            flex-shrink: 0;
        }
        .quickaction-card:hover .quickaction-arrow {
            opacity: 1;
            color: var(--primary);
            transform: translateX(3px);
        }
        </style>
