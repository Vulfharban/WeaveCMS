            <!-- ──────────────── SEITEN-LISTE / TABELLE ──────────────── -->
            <?php if (empty($pages)): ?>
                <div style="text-align:center; padding: 3rem 1.5rem; background:rgba(255,255,255,0.02); border:1px dashed var(--border-color); border-radius:14px;">
                    <span class="material-icons" style="font-size:48px; color:var(--text-secondary); margin-bottom:0.5rem; opacity:0.6;">article</span>
                    <h3 style="margin:0 0 0.5rem 0; color:var(--text-primary);"><?php echo __a('admin.pages.empty_title'); ?></h3>
                    <p style="color:var(--text-secondary); font-size:0.95rem; margin-bottom:1.5rem;"><?php echo __a('admin.pages.empty_desc'); ?></p>
                    <button type="button" class="btn btn-primary" onclick="openPageEditor()">
                        <span class="material-icons" style="font-size:18px;">add_circle</span> <?php echo __a('admin.pages.empty_btn'); ?>
                    </button>
                </div>
            <?php else: ?>
                <div style="display:flex; flex-direction:column; gap:0.75rem;">
                    <?php foreach ($pages as $p): ?>
                        <?php 
                            $p_status = $p['status'] ?? 'published';
                            $p_publish_at = $p['publish_at'] ?? '';
                            $p_token = $p['preview_token'] ?? '';
                            $p_slug = $p['slug'] ?? '';
                            $p_url = '../?page=' . urlencode($p_slug);
                            $p_preview_url = '../?page=' . urlencode($p_slug) . ($p_token ? '&preview=' . urlencode($p_token) : '');
                            $p_nav = !empty($p['nav_label']) ? $p['nav_label'] : ($p['title'] ?? '');
                        ?>
                        <div class="card" style="padding:1.25rem 1.5rem; border-radius:12px; display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap;">
                            <div style="display:flex; align-items:center; gap:1rem; flex:1; min-width:280px;">
                                <div style="width:42px; height:42px; border-radius:8px; background:rgba(46,98,72,0.1); color:var(--primary); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                    <span class="material-icons"><?php echo htmlspecialchars(!empty($p['icon']) ? $p['icon'] : 'article'); ?></span>
                                </div>
                                <div>
                                    <h4 style="margin:0 0 4px 0; font-size:1.05rem; color:var(--text-primary); display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                        <span><?php echo htmlspecialchars($p['title'] ?? 'Unbenannt'); ?></span>
                                        <?php 
                                            $is_modular = ($p['page_type'] ?? 'content') === 'modular';
                                            $sec_count = count($p['page_sections'] ?? []);
                                        ?>
                                        <?php if ($is_modular): ?>
                                            <span style="font-size:0.7rem; font-weight:700; color:#8b5cf6; background:rgba(139,92,246,0.1); padding:2px 8px; border-radius:999px;">
                                                <?php echo str_replace('{count}', $sec_count, __a('admin.pages.badge_modular')); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="font-size:0.7rem; font-weight:600; color:var(--text-secondary); background:rgba(255,255,255,0.06); padding:2px 8px; border-radius:999px;">
                                                <?php echo __a('admin.pages.badge_standard'); ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($p_status === 'published'): ?>
                                            <span style="font-size:0.7rem; font-weight:700; color:#10b981; background:rgba(16,185,129,0.1); padding:2px 8px; border-radius:999px;"><?php echo __a('admin.pages.badge_published'); ?></span>
                                        <?php elseif ($p_status === 'scheduled'): ?>
                                            <span style="font-size:0.7rem; font-weight:700; color:#3b82f6; background:rgba(59,130,246,0.1); padding:2px 8px; border-radius:999px;" title="<?php echo htmlspecialchars(str_replace('{date}', $p_publish_at, __a('admin.pages.badge_scheduled'))); ?>">
                                                ⏱️ <?php echo htmlspecialchars(str_replace('{date}', date('d.m.Y H:i', strtotime($p_publish_at ?: 'now')), __a('admin.pages.badge_scheduled'))); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="font-size:0.7rem; font-weight:700; color:#f59e0b; background:rgba(245,158,11,0.1); padding:2px 8px; border-radius:999px;"><?php echo __a('admin.pages.badge_draft'); ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($p['in_nav'])): ?>
                                            <span style="font-size:0.7rem; font-weight:700; color:#3b82f6; background:rgba(59,130,246,0.1); padding:2px 8px; border-radius:999px;" title="Titel im Menü: <?php echo htmlspecialchars($p_nav); ?>">
                                                <?php echo str_replace('{label}', '<strong>' . htmlspecialchars($p_nav) . '</strong>', __a('admin.pages.badge_in_nav')); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="font-size:0.7rem; color:var(--text-secondary); background:rgba(255,255,255,0.05); padding:2px 8px; border-radius:999px;"><?php echo __a('admin.pages.badge_not_in_nav'); ?></span>
                                        <?php endif; ?>
                                    </h4>
                                    
                                    <div style="font-size:0.85rem; color:var(--text-secondary); display:flex; gap:14px; flex-wrap:wrap; align-items:center; margin-top:4px;">
                                        <span><?php echo __a('admin.pages.path_label'); ?> <code>?page=<?php echo htmlspecialchars($p_slug); ?></code></span>
                                        
                                        <!-- Sprach-Badges (Klickbar für Direktsprung zur Sprache) -->
                                        <span style="display:inline-flex; align-items:center; gap:4px;">
                                            <span style="font-size:0.75rem; color:var(--text-secondary);"><?php echo __a('admin.pages.languages_label'); ?></span>
                                            <span onclick="editPage(<?php echo htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8'); ?>, '<?php echo $primary_lang; ?>')" style="font-size:0.72rem; font-weight:700; background:rgba(16,185,129,0.15); color:#10b981; padding:2px 8px; border-radius:4px; cursor:pointer;" title="<?php echo htmlspecialchars($supported_langs[$primary_lang]['name']); ?> bearbeiten">
                                                <?php echo $supported_langs[$primary_lang]['flag'] . ' ' . strtoupper($primary_lang); ?>
                                            </span>
                                            <?php foreach ($active_langs as $al): if ($al === $primary_lang) continue; ?>
                                                <?php 
                                                    $has_trans = !empty($p['translations'][$al]['title']) || !empty($p['translations'][$al]['content']) || !empty($p['translations'][$al]['nav_label']); 
                                                ?>
                                                <span onclick="editPage(<?php echo htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8'); ?>, '<?php echo $al; ?>')" style="font-size:0.72rem; font-weight:700; background:<?php echo $has_trans ? 'rgba(16,185,129,0.15)' : 'rgba(255,255,255,0.05)'; ?>; color:<?php echo $has_trans ? '#10b981' : 'var(--text-secondary)'; ?>; padding:2px 8px; border-radius:4px; border:1px solid <?php echo $has_trans ? 'rgba(16,185,129,0.3)' : 'var(--border-color)'; ?>; cursor:pointer;" title="<?php echo $has_trans ? 'Übersetzung für ' . htmlspecialchars($supported_langs[$al]['name']) . ' bearbeiten' : 'Neue Übersetzung für ' . htmlspecialchars($supported_langs[$al]['name']) . ' anlegen'; ?>">
                                                    <?php echo $supported_langs[$al]['flag'] . ' ' . strtoupper($al); ?> <?php echo $has_trans ? '✓' : '+'; ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div style="display:flex; align-items:center; gap:8px;">
                                <a href="<?php echo htmlspecialchars($p_preview_url); ?>" target="_blank" class="btn btn-secondary" style="padding:6px 12px; font-size:0.82rem; text-decoration:none;" title="<?php echo htmlspecialchars(__a('admin.pages.btn_preview')); ?>">
                                    <span class="material-icons" style="font-size:16px;">visibility</span> <?php echo __a('admin.pages.btn_preview'); ?>
                                </a>
                                <button type="button" class="btn btn-secondary" onclick="openRevisionsModal('page', '<?php echo htmlspecialchars($p['id'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($p['title'] ?? '', ENT_QUOTES); ?>')" style="padding:6px 12px; font-size:0.82rem;" title="<?php echo htmlspecialchars(__a('admin.pages.btn_revisions')); ?>">
                                    <span class="material-icons" style="font-size:16px;">history</span> <?php echo __a('admin.pages.btn_revisions'); ?>
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="editPage(<?php echo htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8'); ?>)" style="padding:6px 12px; font-size:0.82rem;">
                                    <span class="material-icons" style="font-size:16px;">edit</span> <?php echo __a('admin.pages.btn_edit'); ?>
                                </button>
                                <form method="POST" action="" style="display:inline;" onsubmit="return confirm(<?php echo htmlspecialchars(json_encode(__a('admin.pages.confirm_delete'))); ?>);">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="action" value="delete_page">
                                    <input type="hidden" name="target_tab" value="tab-pages">
                                    <input type="hidden" name="id" value="<?php echo htmlspecialchars($p['id'] ?? ''); ?>">
                                    <button type="submit" class="btn btn-secondary" style="padding:6px 10px; color:#ef4444;" title="<?php echo htmlspecialchars(__a('admin.pages.btn_delete')); ?>">
                                        <span class="material-icons" style="font-size:16px;">delete</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
