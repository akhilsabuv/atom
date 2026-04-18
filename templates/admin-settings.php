<?php
// templates/admin-settings.php

// Get current defaults
$defaults = get_option('atom_default_settings', array(
    'button_text' => 'Vote',
    'button_color' => '#2271b1',
    'button_text_color' => '#ffffff',
    'text_color' => '#333333',
    'question_color' => '#333333',
    'bg_color' => '#ffffff',
    'font_family' => 'inherit'
));
?>

<div class="wrap atom-settings-wrapper">
    <h1 class="wp-heading-inline">
        <img src="<?php echo ATOM_PLUGIN_URL . 'assets/images/logo.png'; ?>" alt="Atom Polls" style="height: 32px; vertical-align: bottom; margin-right: 10px;">
        Atom Settings
    </h1>
    <hr class="wp-header-end">
    
    <?php if (isset($_GET['message']) && $_GET['message'] === 'saved') : ?>
        <div id="message" class="updated notice is-dismissible"><p>Settings saved successfully.</p></div>
    <?php endif; ?>

    <div style="display: flex; gap: 20px; flex-wrap: wrap;">
        
        <!-- Left Column -->
        <div style="flex: 2; min-width: 400px;">
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                <input type="hidden" name="action" value="atom_save_settings">
                <?php wp_nonce_field('atom_save_settings_action', 'atom_settings_nonce'); ?>

                <!-- Timezone Settings -->
                <div class="postbox">
                    <div class="postbox-header"><h2 class="hndle">General Settings</h2></div>
                    <div class="inside">
                        <table class="form-table" role="presentation">
                            <tbody>
                                <tr>
                                    <th scope="row">Timezone</th>
                                    <td>
                                        <?php 
                                        $tz_string = get_option('timezone_string');
                                        if (!$tz_string) {
                                            $gmt_offset = get_option('gmt_offset');
                                            $tz_string = 'UTC' . ($gmt_offset >= 0 ? '+' : '') . $gmt_offset;
                                        }
                                        ?>
                                        <code><?php echo esc_html($tz_string); ?></code>
                                        <p class="description">Atom uses your WordPress Timezone setting. <a href="<?php echo admin_url('options-general.php'); ?>">Manage Timezone</a></p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Default Visual Settings -->
                <div class="postbox">
                     <div class="postbox-header"><h2 class="hndle">Default Visual Settings</h2></div>
                     <div class="inside">
                        <p class="description" style="margin-bottom: 20px;">These settings will be applied to all <strong>new</strong> polls you create.</p>
                        
                        <table class="form-table" role="presentation">
                            <tbody>
                                <tr>
                                    <th scope="row"><label for="atom_button_text">Button Text</label></th>
                                    <td><input type="text" name="atom_button_text" id="atom_button_text" value="<?php echo esc_attr($defaults['button_text']); ?>" class="regular-text"></td>
                                </tr>
                                <tr>
                                    <th scope="row"><label>Colors</label></th>
                                    <td>
                                        <div style="margin-bottom: 10px;">
                                            <input type="color" name="atom_button_color" value="<?php echo esc_attr($defaults['button_color']); ?>"> <label>Button Color</label>
                                        </div>
                                        <div style="margin-bottom: 10px;">
                                            <input type="color" name="atom_button_text_color" value="<?php echo esc_attr($defaults['button_text_color']); ?>"> <label>Button Text Color</label>
                                        </div>
                                        <div style="margin-bottom: 10px;">
                                            <input type="color" name="atom_bg_color" value="<?php echo esc_attr($defaults['bg_color']); ?>"> <label>Background Color</label>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row"><label>Typography</label></th>
                                    <td>
                                        <div style="margin-bottom: 10px;">
                                            <input type="color" name="atom_question_color" value="<?php echo esc_attr($defaults['question_color']); ?>"> <label>Question Color</label>
                                        </div>
                                        <div style="margin-bottom: 10px;">
                                            <input type="color" name="atom_text_color" value="<?php echo esc_attr($defaults['text_color']); ?>"> <label>Option Text Color</label>
                                        </div>
                                         <div style="margin-bottom: 10px;">
                                            <select name="atom_font_family">
                                                <option value="inherit" <?php selected($defaults['font_family'], 'inherit'); ?>>Inherit (Theme Folder)</option>
                                                <option value="Arial, sans-serif" <?php selected($defaults['font_family'], 'Arial, sans-serif'); ?>>Arial</option>
                                                <option value="Helvetica, sans-serif" <?php selected($defaults['font_family'], 'Helvetica, sans-serif'); ?>>Helvetica</option>
                                                <option value="'Times New Roman', serif" <?php selected($defaults['font_family'], "'Times New Roman', serif"); ?>>Times New Roman</option>
                                                <option value="'Courier New', monospace" <?php selected($defaults['font_family'], "'Courier New', monospace"); ?>>Courier New</option>
                                                <option value="Georgia, serif" <?php selected($defaults['font_family'], "Georgia, serif"); ?>>Georgia</option>
                                            </select>
                                            <label>Font Family</label>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                     </div>
                </div>

                <p class="submit"><input type="submit" name="submit" id="submit" class="button button-primary" value="Save Settings"></p>
            
        </div>

        <!-- Right Column: Developer Info & Permissions -->
        <div style="flex: 1; min-width: 250px; max-width: 300px;">
            
            <!-- Permissions -->
            <?php if (current_user_can('administrator')) : ?>
            <div class="postbox">
                <div class="postbox-header"><h2 class="hndle">Permissions</h2></div>
                <div class="inside">
                    <p>Select roles that can manage polls:</p>
                    
                    <?php 
                    $allowed_roles = get_option('atom_allowed_roles', array('administrator'));
                    if (!is_array($allowed_roles)) $allowed_roles = array('administrator');
                    
                    $roles = wp_roles()->roles;
                    
                    foreach ($roles as $slug => $details) {
                        $checked = in_array($slug, $allowed_roles) ? 'checked' : '';
                        $disabled = ($slug === 'administrator') ? 'disabled' : '';
                        echo '<div style="margin-bottom: 5px;">';
                        echo '<label><input type="checkbox" name="atom_allowed_roles[]" value="' . esc_attr($slug) . '" ' . $checked . ' ' . $disabled . '> ' . esc_html($details['name']) . '</label>';
                        echo '</div>';
                    }
                    ?>
                    <input type="hidden" name="atom_allowed_roles[]" value="administrator">
                    <p class="description" style="font-size: 11px;">Administrators always have access.</p>
                </div>
            </div>
            <?php endif; ?>

            <div class="postbox">
                <div class="postbox-header"><h2 class="hndle">Developer Details</h2></div>
                <div class="inside">
                    <div style="text-align: center; margin-bottom: 15px;">
                        <img src="<?php echo ATOM_PLUGIN_URL . 'assets/images/logo.png'; ?>" alt="Atom" style="max-width: 80px;">
                    </div>
                    <p><strong>Atom</strong> is a powerful WordPress polling plugin with Visual and Text options.</p>
                    <p>Developed by <a href="https://akhil.festahub.com" target="_blank">Akhil</a>.</p>
                    <hr>
                    <p><strong>Version:</strong> <?php echo ATOM_VERSION; ?></p>
                    <p><strong>Website:</strong> <a href="https://atom.festahub.com" target="_blank">atom.festahub.com</a></p>
                </div>
            </div>
        </div>
    </form>
    </div>
</div>
