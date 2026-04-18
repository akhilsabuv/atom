<?php
// templates/admin-editor.php

global $wpdb;
$poll_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$poll = null;
$options = array();

// Defaults
// Defaults
$saved_defaults = get_option('atom_default_settings', array());

$defaults = array(
    'button_text' => 'Vote',
    'button_color' => '#2271b1',
    'button_text_color' => '#ffffff',
    'bg_color' => '#ffffff',
    'text_color' => '#333333',
    'question_color' => '#333333',
    'font_family' => 'inherit'
);

// Merge saved defaults if available
$defaults = array_merge($defaults, $saved_defaults);

$title = '';
$question = '';
$template = 'default';
$settings = array(
    'button_text' => $defaults['button_text'],
    'button_color' => $defaults['button_color'],
    'button_text_color' => $defaults['button_text_color'],
    'bg_color' => $defaults['bg_color'],
    'text_color' => $defaults['text_color'],
    'question_color' => $defaults['question_color'],
    'bg_type' => 'none',
    'bg_image_id' => '',
    'question_bg' => '',
    'options_bg' => '',
    'question_bg_image_id' => '',
    'options_bg_image_id' => '',
    'font_family' => $defaults['font_family'],
    'redirect' => false
);

// Fetch Existing Data if Edit Mode
if ($poll_id > 0) {
    // Get Poll
    $poll = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}atom_polls WHERE id = %d", $poll_id));
    
    if ($poll) {
        $title = $poll->title;
        $question = $poll->question;
        $template = $poll->template;
        
        // Parse Settings
        if (!empty($poll->settings)) {
            $db_settings = json_decode($poll->settings, true);
            if (is_array($db_settings)) {
                $settings = array_merge($settings, $db_settings);
            }
        }
        
        // Get Options
        $options = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->prefix}atom_options WHERE poll_id = %d ORDER BY ordering ASC, id ASC", $poll_id));
    }
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        <img src="<?php echo ATOM_PLUGIN_URL . 'assets/images/logo.png'; ?>" alt="Atom Polls" style="height: 32px; vertical-align: bottom; margin-right: 10px;">
        <?php echo $poll_id ? 'Edit Poll' : 'Add New Poll'; ?>
    </h1>
    <hr class="wp-header-end">

    <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
        <input type="hidden" name="action" value="atom_save_poll">
        <?php if ($poll_id) : ?>
            <input type="hidden" name="atom_poll_id" value="<?php echo $poll_id; ?>">
        <?php endif; ?>
        <?php wp_nonce_field('atom_save_poll_action', 'atom_nonce'); ?>
        
        <div class="atom-editor-wrapper">
            <!-- Left Column: Form -->
            <div class="atom-editor-main">
                <!-- General Options -->
                <div class="atom-editor-section">
                    <div class="atom-editor-header">General options</div>
                    <div class="atom-editor-content">
                        <table class="form-table" role="presentation">
                            <tbody>
                                <tr>
                                    <th scope="row"><label for="atom_title">Title </label></th>
                                    <td>
                                        <input name="atom_title" type="text" id="atom_title" value="<?php echo esc_attr($title); ?>" class="regular-text" style="width: 100%;" placeholder="Default title" required>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row"><label>Question</label></th>
                                    <td>
                                        <?php 
                                        wp_editor($question, 'atom_question', array(
                                            'media_buttons' => true,
                                            'textarea_rows' => 5,
                                            'teeny' => true
                                        )); 
                                        ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Options Section -->
                <div class="atom-editor-section">
                    <div class="atom-editor-header">Options</div>
                    <div class="atom-editor-content">
                        <button type="button" class="button atom-btn-blue" id="atom-add-option-btn">+ Add Option</button>
                        <div style="margin-top: 15px;">
                            <table class="atom-options-table">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">Ordering</th>
                                        <th>Option</th>
                                        <th style="width: 100px; text-align: center;">Image</th>
                                        <th style="width: 50px; text-align: center;">Delete</th>
                                    </tr>
                                </thead>
                                <tbody id="atom-options-tbody">
                                    <?php if (!empty($options)) : ?>
                                        <?php foreach ($options as $opt) : ?>
                                            <tr>
                                                <td style="text-align: center;"><span class="dashicons dashicons-move atom-drag-handle"></span></td>
                                                <td>
                                                    <input type="text" name="atom_options[]" class="widefat atom-input-option-text" value="<?php echo esc_attr($opt->text); ?>" placeholder="Option text">
                                                    <input type="hidden" name="atom_option_ids[]" value="<?php echo intval($opt->id); ?>">
                                                    <div class="atom-redirect-wrapper" style="margin-top: 5px; <?php echo $settings['redirect'] ? '' : 'display: none;'; ?>">
                                                        <input type="url" name="atom_redirects[]" class="widefat atom-redirect-input" value="<?php echo esc_url($opt->redirect_url); ?>" placeholder="Redirect URL">
                                                        <label style="font-size: 12px; display: block; margin-top: 3px;">
                                                            <input type="hidden" name="atom_redirects_disabled[]" value="<?php echo esc_attr($opt->redirect_disabled); ?>">
                                                            <input type="checkbox" class="atom-redirect-disabled-checkbox" <?php checked($opt->redirect_disabled, 1); ?>> Disable Redirect
                                                        </label>
                                                    </div>
                                                </td>
                                                <td style="text-align: center;">
                                                    <?php 
                                                    $img_style = '';
                                                    $has_img = !empty($opt->image_id);
                                                    if ($has_img) {
                                                        $img_url = wp_get_attachment_url($opt->image_id);
                                                        if($img_url) $img_style = "background-image: url('$img_url'); background-size: cover;";
                                                    }
                                                    ?>
                                                    <div class="atom-image-select" title="Select Image" style="<?php echo $img_style; ?> position: relative;">
                                                        <span class="dashicons dashicons-format-image" style="<?php echo $has_img ? 'display:none;' : ''; ?>"></span>
                                                        <span class="dashicons dashicons-dismiss atom-remove-image" title="Remove Image" style="<?php echo $has_img ? '' : 'display:none;'; ?>"></span>
                                                    </div>
                                                    <input type="hidden" name="atom_images[]" value="<?php echo esc_attr($opt->image_id); ?>">
                                                </td>
                                                <td style="text-align: center;">
                                                    <span class="dashicons dashicons-trash atom-delete-row"></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>


                <!-- Option Settings -->
                <div class="atom-editor-section">
                    <div class="atom-editor-header">Option Settings</div>
                    <div class="atom-editor-content">
                        <div class="atom-setting-row">
                            <div class="atom-setting-label">Answer Redirection</div>
                            <div><input type="checkbox" name="atom_toggle_redirect" id="atom-toggle-redirect" <?php checked($settings['redirect'], true); ?>></div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Right Column: Sidebar -->
            <div class="atom-editor-sidebar">
                <div class="atom-preview-sticky">
                    
                    <!-- 1. Publish (Top) -->
                    <div class="postbox">
                        <div class="postbox-header"><h2 class="hndle">Publish</h2></div>
                        <div class="inside">
                            <input type="submit" name="submit" id="submit" class="button button-primary button-large" value="<?php echo $poll_id ? 'Update Poll' : 'Save Poll'; ?>" style="width: 100%;">
                            
                            <div style="margin-top: 15px; border-top: 1px solid #f0f0f1; padding-top: 10px;">
                                <label for="atom_expiry_date" style="display:block; margin-bottom: 5px; font-weight: 600;">Poll Expiry:</label>
                                <input type="datetime-local" name="atom_expiry_date" id="atom_expiry_date" value="<?php echo !empty($settings['expiry_date']) ? esc_attr($settings['expiry_date']) : ''; ?>" style="width: 100%;">
                                <p class="description" style="margin-top: 5px;">Leave empty for no expiry.</p>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Live Preview -->
                    <div class="postbox">
                        <div class="postbox-header"><h2 class="hndle">Live Preview</h2></div>
                        <div class="inside" style="background: #f0f0f1; padding: 15px; display: flex; justify-content: center;">
                            <div class="atom-poll-container" id="atom-preview-container" style="width: 100%; max-width: 400px; background: white;">
                                <div class="atom-poll-question" id="preview-question"></div>
                                <div class="atom-poll-options" id="preview-options"></div>
                                <div class="atom-poll-footer">
                                    <button type="button" class="atom-btn-submit" id="preview-submit-btn" style="padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer;">Vote</button>
                                    <div style="margin-top:5px;"><span class="total-votes">0 Votes</span></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Template Selector -->
                    <div class="postbox">
                        <div class="postbox-header"><h2 class="hndle">TEMPLATE</h2></div>
                        <div class="inside">
                            <select name="atom_template" id="atom_template" style="width:100%;">
                                <option value="business" <?php selected($template, 'business'); ?>>Business Blue</option>
                                <option value="dark_void" <?php selected($template, 'dark_void'); ?>>Dark Void</option>
                                <option value="rounded_green" <?php selected($template, 'rounded_green'); ?>>Rounded Green</option>
                                <option value="soft_gradient" <?php selected($template, 'soft_gradient'); ?>>Soft Gradient</option>
                                <option value="news_list" <?php selected($template, 'news_list'); ?>>News List (Image Left)</option>
                                <option value="feedback" <?php selected($template, 'feedback'); ?>>Feedback (Centered)</option>
                                <option value="slider" <?php selected($template, 'slider'); ?>>Slider (Rating)</option>
                                <option value="cyberpunk" <?php selected($template, 'cyberpunk'); ?>>Cyberpunk (Neon)</option>
                                <option value="minimalist" <?php selected($template, 'minimalist'); ?>>Minimalist (Serif)</option>
                            </select>
                        </div>
                    </div>

                    <!-- 3. Visual Settings (Clean Design) -->
                    <div class="postbox">
                        <div class="postbox-header"><h2 class="hndle">VISUAL SETTINGS</h2></div>
                        <div class="inside" style="padding: 20px;">
                            
                            <!-- Vote Button Text -->
                            <div class="atom-visual-group">
                                <label class="atom-visual-label">Vote Button Text</label>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span class="description" style="font-size: 11px; color:#666;">Hidden on "Card"</span>
                                    <input type="text" name="atom_button_text" id="atom_button_text" value="<?php echo esc_attr($settings['button_text']); ?>" placeholder="Vote" style="width: 60%; font-size: 13px;">
                                </div>
                            </div>

                            <hr style="border: 0; border-top: 1px solid #f0f0f1; margin: 15px 0;">

                            <!-- Button Color -->
                            <div class="atom-visual-row">
                                <label class="atom-visual-label">Button Color</label>
                                <input type="color" name="atom_button_color" id="atom_button_color" value="<?php echo esc_attr($settings['button_color']); ?>" class="atom-color-input">
                            </div>

                            <hr style="border: 0; border-top: 1px solid #f0f0f1; margin: 15px 0;">

                            <!-- Button Text Color -->
                            <div class="atom-visual-row">
                                <label class="atom-visual-label">Btn Text Color</label>
                                <input type="color" name="atom_button_text_color" id="atom_button_text_color" value="<?php echo esc_attr($settings['button_text_color']); ?>" class="atom-color-input">
                            </div>

                             <hr style="border: 0; border-top: 1px solid #f0f0f1; margin: 15px 0;">

                            <!-- Background Color -->
                            <div class="atom-visual-row">
                                <label class="atom-visual-label">Bg Color</label>
                                <input type="color" name="atom_bg_color" id="atom_bg_color" value="<?php echo esc_attr($settings['bg_color']); ?>" class="atom-color-input">
                            </div>

                            <hr style="border: 0; border-top: 1px solid #f0f0f1; margin: 15px 0;">

                            <div class="atom-visual-row">
                                <label class="atom-visual-label">Question Bg</label>
                                <div style="display:flex; align-items:center;">
                                    <input type="color" name="atom_question_bg" id="atom_question_bg" value="<?php echo !empty($settings['question_bg']) ? esc_attr($settings['question_bg']) : '#ffffff'; ?>" class="atom-color-input" style="margin-right: 10px;">
                                    
                                    <?php 
                                    $q_bg_id = !empty($settings['question_bg_image_id']) ? $settings['question_bg_image_id'] : '';
                                    $q_bg_style = '';
                                    if($q_bg_id) {
                                        $url = wp_get_attachment_url($q_bg_id);
                                        if($url) $q_bg_style = "background-image: url('" . esc_url($url) . "'); background-size: cover;";
                                    }
                                    ?>
                                    <div class="atom-image-select atom-section-bg-select" title="Select Image" style="<?php echo $q_bg_style; ?> position: relative;">
                                        <span class="dashicons dashicons-format-image" style="<?php echo $q_bg_id ? 'display:none;' : ''; ?>"></span>
                                        <span class="dashicons dashicons-dismiss atom-remove-section-bg" title="Remove Image" style="<?php echo $q_bg_id ? '' : 'display:none;'; ?>"></span>
                                    </div>
                                    <input type="hidden" name="atom_question_bg_image_id" id="atom_question_bg_image_id" value="<?php echo esc_attr($q_bg_id); ?>">
                                </div>
                            </div>
                            
                            <div class="atom-visual-row" style="margin-top: 10px;">
                                <label class="atom-visual-label">Options Bg</label>
                                <div style="display:flex; align-items:center;">
                                    <input type="color" name="atom_options_bg" id="atom_options_bg" value="<?php echo !empty($settings['options_bg']) ? esc_attr($settings['options_bg']) : '#ffffff'; ?>" class="atom-color-input" style="margin-right: 10px;">

                                    <?php 
                                    $o_bg_id = !empty($settings['options_bg_image_id']) ? $settings['options_bg_image_id'] : '';
                                    $o_bg_style = '';
                                    if($o_bg_id) {
                                        $url = wp_get_attachment_url($o_bg_id);
                                        if($url) $o_bg_style = "background-image: url('" . esc_url($url) . "'); background-size: cover;";
                                    }
                                    ?>
                                    <div class="atom-image-select atom-section-bg-select" title="Select Image" style="<?php echo $o_bg_style; ?> position: relative;">
                                        <span class="dashicons dashicons-format-image" style="<?php echo $o_bg_id ? 'display:none;' : ''; ?>"></span>
                                        <span class="dashicons dashicons-dismiss atom-remove-section-bg" title="Remove Image" style="<?php echo $o_bg_id ? '' : 'display:none;'; ?>"></span>
                                    </div>
                                    <input type="hidden" name="atom_options_bg_image_id" id="atom_options_bg_image_id" value="<?php echo esc_attr($o_bg_id); ?>">
                                </div>
                            </div>

                            <hr style="border: 0; border-top: 1px solid #f0f0f1; margin: 15px 0;">

                            <!-- Background Image Presets -->
                            <div class="atom-visual-group">
                                <label class="atom-visual-label" style="display:block; margin-bottom: 10px;">Background</label>
                                <div class="atom-bg-grid">
                                    <label class="atom-bg-option"><input type="radio" name="atom_bg_type" value="none" <?php checked($settings['bg_type'], 'none'); ?>> <span class="bg-preview bg-none"></span></label>
                                    <label class="atom-bg-option"><input type="radio" name="atom_bg_type" value="bg_1" <?php checked($settings['bg_type'], 'bg_1'); ?>> <span class="bg-preview bg-1"></span></label>
                                    <label class="atom-bg-option"><input type="radio" name="atom_bg_type" value="bg_2" <?php checked($settings['bg_type'], 'bg_2'); ?>> <span class="bg-preview bg-2"></span></label>
                                    <label class="atom-bg-option"><input type="radio" name="atom_bg_type" value="bg_3" <?php checked($settings['bg_type'], 'bg_3'); ?>> <span class="bg-preview bg-3"></span></label>
                                    <label class="atom-bg-option"><input type="radio" name="atom_bg_type" value="bg_4" <?php checked($settings['bg_type'], 'bg_4'); ?>> <span class="bg-preview bg-4"></span></label>
                                    <label class="atom-bg-option" id="atom-bg-upload-trigger">
                                        <input type="radio" name="atom_bg_type" value="custom" <?php checked($settings['bg_type'], 'custom'); ?>> 
                                        <?php 
                                            // Show custom image if exists
                                            $custom_style = '';
                                            if ($settings['bg_type'] === 'custom' && $settings['bg_image_id']) {
                                                $bg_url = wp_get_attachment_url($settings['bg_image_id']);
                                                if ($bg_url) $custom_style = "background-image: url('" . esc_url($bg_url) . "'); background-size: cover; border: 2px solid #2271b1;";
                                            }
                                        ?>
                                            <span class="bg-preview bg-upload" style="<?php echo $custom_style; ?> position: relative;">
                                                <span class="dashicons dashicons-upload" style="<?php echo $custom_style ? 'display:none;' : ''; ?>"></span>
                                                <span class="dashicons dashicons-dismiss atom-remove-bg-image" title="Remove Image" style="<?php echo $custom_style ? '' : 'display:none;'; ?> position: absolute; top: -5px; right: -5px; background: #fff; border-radius: 50%; color: #d63638; box-shadow: 0 1px 2px rgba(0,0,0,0.2); width: 16px; height: 16px; font-size: 16px; line-height: 16px; z-index: 10;"></span>
                                            </span>
                                    </label>
                                </div>
                                <input type="hidden" name="atom_bg_image_id" id="atom_bg_image_id" value="<?php echo esc_attr($settings['bg_image_id']); ?>">
                            </div>
                             <hr style="border: 0; border-top: 1px solid #f0f0f1; margin: 15px 0;">
                            
                            <!-- 3b. Text Color -->
                            <div class="atom-visual-row">
                                <label class="atom-visual-label">Question Text Color</label>
                                <input type="color" name="atom_question_color" id="atom_question_color" value="<?php echo esc_attr($settings['question_color']); ?>" class="atom-color-input">
                            </div>
                            
                            <div class="atom-visual-row" style="margin-top: 10px;">
                                <label class="atom-visual-label">Options Text Color</label>
                                <input type="color" name="atom_text_color" id="atom_text_color" value="<?php echo esc_attr($settings['text_color']); ?>" class="atom-color-input">
                            </div>

                             <hr style="border: 0; border-top: 1px solid #f0f0f1; margin: 15px 0;">

                             <!-- 3c. Font Family -->
                            <div class="atom-visual-group">
                                <label class="atom-visual-label" style="display:block; margin-bottom: 5px;">Font Family</label>
                                <select name="atom_font_family" id="atom_font_family" style="width: 100%;">
                                    <option value="inherit" <?php selected($settings['font_family'], 'inherit'); ?>>Default (Theme)</option>
                                    <option value="Arial, sans-serif" <?php selected($settings['font_family'], 'Arial, sans-serif'); ?>>Arial</option>
                                    <option value="'Helvetica Neue', Helvetica, sans-serif" <?php selected($settings['font_family'], "'Helvetica Neue', Helvetica, sans-serif"); ?>>Helvetica Neue</option>
                                    <option value="'Times New Roman', serif" <?php selected($settings['font_family'], "'Times New Roman', serif"); ?>>Times New Roman</option>
                                    <option value="Georgia, serif" <?php selected($settings['font_family'], 'Georgia, serif'); ?>>Georgia</option>
                                    <option value="'Courier New', monospace" <?php selected($settings['font_family'], "'Courier New', monospace"); ?>>Courier New</option>
                                    <option value="Verdana, sans-serif" <?php selected($settings['font_family'], 'Verdana, sans-serif'); ?>>Verdana</option>
                                    <option value="Tahoma, sans-serif" <?php selected($settings['font_family'], 'Tahoma, sans-serif'); ?>>Tahoma</option>
                                </select>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Template for JS -->
<script type="text/template" id="tmpl-atom-option-row">
    <tr>
        <td style="text-align: center;"><span class="dashicons dashicons-move atom-drag-handle"></span></td>
        <td>
            <input type="text" name="atom_options[]" class="widefat atom-input-option-text" placeholder="Option text">
            <input type="hidden" name="atom_option_ids[]" value="0">
            <div class="atom-redirect-wrapper" style="margin-top: 5px; display: none;">
                <input type="url" name="atom_redirects[]" class="widefat atom-redirect-input" placeholder="Redirect URL">
                <label style="font-size: 12px; display: block; margin-top: 3px;">
                     <!-- Hidden input keeps index alignment with options array -->
                    <input type="hidden" name="atom_redirects_disabled[]" value="0">
                    <input type="checkbox" class="atom-redirect-disabled-checkbox"> Disable Redirect
                </label>
            </div>
        </td>
        <td style="text-align: center;">
            <div class="atom-image-select" title="Select Image" style="position: relative;">
                <span class="dashicons dashicons-format-image"></span>
                <span class="dashicons dashicons-dismiss atom-remove-image" title="Remove Image" style="display:none;"></span>
            </div>
            <input type="hidden" name="atom_images[]" value="">
        </td>
        <td style="text-align: center;">
            <span class="dashicons dashicons-trash atom-delete-row"></span>
        </td>
    </tr>
</script>
