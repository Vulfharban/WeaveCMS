        <!-- ======================================================================
             MODAL: RESPONSIVE BREAKPOINT-VORSCHAU (PHASE 27.3)
             ====================================================================== -->
        <div id="page-preview-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(15,23,42,0.82); z-index:4000; align-items:center; justify-content:center; backdrop-filter:blur(6px); -webkit-backdrop-filter:blur(6px); padding:1rem;" onclick="if(event.target===this) closePageLivePreview();">
            <div style="background:var(--bg-card); border:1px solid var(--border-color); border-radius:18px; width:100%; max-width:1300px; height:92vh; display:flex; flex-direction:column; box-shadow:0 25px 60px rgba(0,0,0,0.5); overflow:hidden;">
                
                <!-- Modal-Header: Titel, Breakpoint-Buttons & Schließen -->
                <div style="display:flex; align-items:center; justify-content:space-between; padding:0.85rem 1.25rem; border-bottom:1px solid var(--border-color); background:rgba(255,255,255,0.02); flex-wrap:wrap; gap:10px;">
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span class="material-icons" style="font-size:22px; color:var(--primary);">devices</span>
                        <h3 style="margin:0; font-size:1.1rem; color:var(--text-primary); font-weight:700;">
                            <?php echo __a('admin.pages.preview_title'); ?>
                        </h3>
                    </div>

                    <!-- Breakpoint-Buttons: Desktop (1200px), Tablet (768px), Smartphone (375px) -->
                    <div role="group" aria-label="Breakpoints" style="display:inline-flex; align-items:center; gap:6px; background:rgba(0,0,0,0.2); padding:4px 6px; border-radius:12px; border:1px solid var(--border-color);">
                        <button type="button" class="btn btn-primary page-breakpoint-btn" id="bp-btn-desktop" onclick="setPreviewBreakpoint('1200px')" style="padding:4px 10px; font-size:0.8rem; display:inline-flex; align-items:center; gap:5px; border-radius:8px;">
                            <span class="material-icons" style="font-size:16px;">desktop_windows</span>
                            <span><?php echo __a('admin.pages.preview_desktop'); ?></span>
                        </button>
                        <button type="button" class="btn btn-secondary page-breakpoint-btn" id="bp-btn-tablet" onclick="setPreviewBreakpoint('768px')" style="padding:4px 10px; font-size:0.8rem; display:inline-flex; align-items:center; gap:5px; border-radius:8px;">
                            <span class="material-icons" style="font-size:16px;">tablet_mac</span>
                            <span><?php echo __a('admin.pages.preview_tablet'); ?></span>
                        </button>
                        <button type="button" class="btn btn-secondary page-breakpoint-btn" id="bp-btn-mobile" onclick="setPreviewBreakpoint('375px')" style="padding:4px 10px; font-size:0.8rem; display:inline-flex; align-items:center; gap:5px; border-radius:8px;">
                            <span class="material-icons" style="font-size:16px;">smartphone</span>
                            <span><?php echo __a('admin.pages.preview_mobile'); ?></span>
                        </button>
                    </div>

                    <button type="button" class="btn btn-secondary" onclick="closePageLivePreview()" style="padding:5px 10px; border-radius:8px;" title="<?php echo htmlspecialchars(__a('admin.pages.preview_close')); ?>">
                        <span class="material-icons" style="font-size:18px;">close</span>
                    </button>
                </div>

                <!-- Iframe-Bühne -->
                <div style="flex:1; background:#0b0f17; display:flex; align-items:center; justify-content:center; padding:1rem; overflow:auto; position:relative;">
                    <div id="page-preview-loading" style="display:none; position:absolute; top:50%; left:50%; transform:translate(-50%, -50%); color:#94a3b8; font-size:0.95rem; display:flex; align-items:center; gap:8px;">
                        <span class="material-icons" style="animation:spin 1s linear infinite;">sync</span>
                        <span><?php echo __a('admin.pages.preview_loading'); ?></span>
                    </div>
                    <iframe id="page-preview-iframe" style="width:1200px; max-width:100%; height:100%; border:1px solid rgba(255,255,255,0.1); border-radius:12px; background:#fcfbf9; transition:width 0.25s ease; box-shadow:0 10px 30px rgba(0,0,0,0.5);"></iframe>
                </div>
            </div>
        </div>
