<?php

class Atom_Renderer {

	public function __construct() {
		add_shortcode( 'atom', array( $this, 'render_poll' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

    public function enqueue_assets() {
        wp_enqueue_style( 'atom-frontend-css', ATOM_PLUGIN_URL . 'assets/css/atom.css', array(), ATOM_VERSION, 'all' );
        wp_enqueue_script( 'atom-frontend-js', ATOM_PLUGIN_URL . 'assets/js/atom.js', array( 'jquery' ), ATOM_VERSION, false );
        wp_localize_script( 'atom-frontend-js', 'atom_ajax', array( 
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce('atom_vote_nonce')
        ) );
    }

	public function render_poll( $atts ) {
        global $wpdb;
		$atts = shortcode_atts( array(
			'id' => 0,
		), $atts, 'atom' );

        // Smart quote fix
        $poll_id = intval(preg_replace('/[^0-9]/', '', $atts['id']));
        if (!$poll_id) return 'Poll ID invalid.';

        $table_polls = $wpdb->prefix . 'atom_polls';
        $table_options = $wpdb->prefix . 'atom_options';
        $table_votes = $wpdb->prefix . 'atom_votes';

        $poll = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table_polls WHERE id = %d", $poll_id ) );
        if (!$poll) return 'Poll not found.';

        $options = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table_options WHERE poll_id = %d ORDER BY ordering ASC, id ASC", $poll_id ) );
        
        // Calculate percentages
        $total_votes = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table_votes WHERE poll_id = %d", $poll_id ) );
        
        // Check if user has voted (Cookie Check)
        $has_voted = isset($_COOKIE['atom_voted_' . $poll_id]);
        
        // Initial class definition
        $container_class = 'atom-poll-container';
        if ($has_voted) $container_class .= ' has-voted';

        // Parse Settings
        $settings = array();
        if (!empty($poll->settings)) {
            $db_settings = json_decode($poll->settings, true);
            if (is_array($db_settings)) {
                $settings = array_merge($settings, $db_settings);
            }
        }

        // Build Inline Styles
        $style = '';
        if (!empty($settings['bg_color'])) $style .= "--atom-bg: {$settings['bg_color']}; background-color: {$settings['bg_color']}; ";
        if (!empty($settings['button_color'])) $style .= "--atom-btn: {$settings['button_color']}; ";
        if (!empty($settings['button_text_color'])) $style .= "--atom-btn-text: {$settings['button_text_color']}; ";
        if (!empty($settings['question_color'])) $style .= "--atom-question-color: {$settings['question_color']}; ";
        if (!empty($settings['text_color'])) $style .= "--atom-text: {$settings['text_color']}; ";
        
        if (!empty($settings['question_bg'])) $style .= "--atom-question-bg: {$settings['question_bg']}; --atom-question-padding: 15px; ";
        if (!empty($settings['options_bg'])) $style .= "--atom-options-bg: {$settings['options_bg']}; --atom-options-padding: 15px; ";
        
        // Section Images
        if (!empty($settings['question_bg_image_id'])) {
            $q_url = wp_get_attachment_url($settings['question_bg_image_id']);
            if($q_url) $style .= "--atom-question-bg-img: url('$q_url'); --atom-question-padding: 15px; ";
        }
        if (!empty($settings['options_bg_image_id'])) {
            $o_url = wp_get_attachment_url($settings['options_bg_image_id']);
            if($o_url) $style .= "--atom-options-bg-img: url('$o_url'); --atom-options-padding: 15px; ";
        }

        // Template Class
        
        // Template Class
        $template = !empty($poll->template) ? $poll->template : 'default';
        $container_class .= ' atom-template-' . $template;

        // Background Image & Presets
        if (!empty($settings['bg_type']) && $settings['bg_type'] === 'custom' && !empty($settings['bg_image_id'])) {
            $bg_url = wp_get_attachment_url($settings['bg_image_id']);
            if ($bg_url) $style .= "background-image: url('$bg_url'); background-size: cover; background-position: center; ";
            // Preset Gradient
            $container_class .= ' atom-' . str_replace('_', '-', $settings['bg_type']);
        }

        // Check Expiry
        $is_expired = false;
        if (!empty($settings['expiry_date'])) {
            $expiry_timestamp = strtotime($settings['expiry_date']);
            if (current_time('timestamp') > $expiry_timestamp) {
                $is_expired = true;
                $container_class .= ' atom-expired';
                if (!$has_voted) {
                    $has_voted = true; 
                    $container_class .= ' has-voted'; // Force results view
                }
            }
        }

        ob_start();
        ?>
        <div class="<?php echo $container_class; ?>" id="atom-poll-<?php echo $poll_id; ?>" data-id="<?php echo $poll_id; ?>" style="<?php echo esc_attr($style); ?>">
            <div class="atom-poll-question"><?php echo $poll->question; ?></div>
            
            <div class="atom-poll-options">
                <?php if ($template === 'slider'): ?>
                    <div class="atom-slider-track">
                        <div class="atom-slider-fill"></div>
                    </div>
                <?php endif; ?>

                <?php foreach ($options as $option): 
                    $vote_count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table_votes WHERE option_id = %d", $option->id ) );
                    $percent = ($total_votes > 0) ? round(($vote_count / $total_votes) * 100) : 0;
                    
                    // Image URL
                    $img_url = '';
                    if (!empty($option->image_id)) {
                        $img_src = wp_get_attachment_image_src($option->image_id, 'medium'); // or full/thumbnail
                        if ($img_src) $img_url = $img_src[0];
                    }
                ?>
                <?php 
                    $redirect_attr = (!empty($option->redirect_url) && empty($option->redirect_disabled)) ? 'data-redirect="' . esc_url($option->redirect_url) . '"' : ''; 
                    $disabled_class = $is_expired ? 'atom-disabled' : '';
                ?>
                <div class="atom-poll-option <?php echo $disabled_class; ?>" data-option-id="<?php echo $option->id; ?>" <?php echo $redirect_attr; ?>>
                    <?php if ($img_url): ?>
                        <div class="atom-option-image" style="background-image: url('<?php echo esc_url($img_url); ?>');"></div>
                    <?php endif; ?>
                    
                    <span class="atom-option-text"><?php echo esc_html($option->text); ?></span>
                    
                    <?php if ($template !== 'slider'): // Hide generic bars for slider ?>
                        <div class="atom-progress-bar" style="width: <?php echo $percent; ?>%;"></div>
                        <span class="atom-option-percent"><?php echo $percent; ?>%</span>
                    <?php endif; ?>

                    <?php if ($template === 'slider'): // Slider Dot ?>
                        <div class="atom-slider-dot"></div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="atom-poll-footer">
                <?php if ($is_expired): ?>
                    <span class="atom-expired-msg" style="color: #d63638; font-weight: bold; margin-right: auto;">Poll Ended</span>
                <?php endif; ?>

                <?php if ($template !== 'card' && !$is_expired && !$has_voted): ?>
                    <button class="atom-vote-btn" style="<?php echo esc_attr("background-color: {$settings['button_color']}; color: {$settings['button_text_color']};"); ?>">
                        <?php echo !empty($settings['button_text']) ? esc_html($settings['button_text']) : 'Vote'; ?>
                    </button>
                <?php endif; ?>
                <span class="total-votes"><?php echo $total_votes; ?> Votes</span>
            </div>
        </div>
        <?php
        return ob_get_clean();
	}
}
