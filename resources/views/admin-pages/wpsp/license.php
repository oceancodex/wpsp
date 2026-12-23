<form method="POST">
    <input name="action" value="save_license_key" type="hidden"/>
    <?php wp_nonce_field('wpsp_save_license_key'); ?>
    <div id="poststuff" class="row gx-3">
        <div class="col">
            <div class="meta-box-sortables ui-sortable">
                <div class="postbox">
                    <div class="postbox-header">
                        <h2 class="hndle ui-sortable-handle"><?php echo wpsp_trans('License key', null, true) ?></h2>
                        <div class="handle-actions">
                            <button type="button" class="handlediv" aria-expanded="true">
                                <span class="toggle-indicator"></span>
                            </button>
                        </div>
                    </div>
                    <div class="inside">
                        <label class="screen-reader-text" for="settings[license_key]"><?php echo wpsp_trans('messages.license_key') ?></label>
                        <input type="text" name="settings[license_key]" id="settings[license_key]" value="<?php echo esc_attr($settings['license_key'] ?? ''); ?>" style="margin-top: 5px; width: 100%;" placeholder="xxxx-xxxx-xxxx-xxxx-xxxx"/>
                    </div>
                </div>
                <button type="submit" class="button button-primary"><?php echo wpsp_trans('Save changes', null, true) ?></button>
            </div>
        </div>
    </div>
</form>