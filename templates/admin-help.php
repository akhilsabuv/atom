<?php
// templates/admin-help.php
?>

<div class="wrap atom-help-wrap">
    <h1 class="wp-heading-inline">
        <img src="<?php echo ATOM_PLUGIN_URL . 'assets/images/icon.png'; ?>" alt="Atom" style="height: 32px; vertical-align: bottom; margin-right: 10px;">
        Atom Polls Documentation
    </h1>
    <hr class="wp-header-end">

    <div class="atom-help-container">
        <!-- Quick Start -->
        <div class="atom-help-section">
            <h2>🚀 Getting Started</h2>
            <div class="atom-help-card">
                <h3>1. Create a Poll</h3>
                <p>Go to <strong>Atom Polls > New Poll</strong>. Enter your Question and add Options below. You can drag and drop options to reorder them.</p>
                
                <h3>2. Customize</h3>
                <p>Use the "Visual Settings" panel on the right to change colors, fonts, or select a pre-made <strong>Template</strong>.</p>
                
                <h3>3. Publish</h3>
                <p>Click "Save Poll". You will be redirected to the dashboard where you can copy the shortcode.</p>

                <h3>4. Embed</h3>
                <p>Paste the shortcode <code>[atom id="123"]</code> into any Post, Page, or Widget.</p>
            </div>
        </div>

        <!-- Templates -->
        <div class="atom-help-section">
            <h2>🎨 Templates & Styles</h2>
            <div class="atom-help-grid">
                <div class="atom-help-card">
                    <h3>Classic / Business</h3>
                    <p>Standard polling styles suitable for most websites. Clean, professional look.</p>
                </div>
                <div class="atom-help-card">
                    <h3>Cyberpunk</h3>
                    <p>Neon colors (Cyan/Pink) on a dark background. Great for gaming or tech sites.</p>
                </div>
                <div class="atom-help-card">
                    <h3>Minimalist</h3>
                    <p>Clean white background with serif fonts and elegant borders. Focus on content.</p>
                </div>
                <div class="atom-help-card">
                    <h3>Feedback (Stars)</h3>
                    <p>Options are displayed as centered boxes (or stars if updated). Perfect for ratings.</p>
                </div>
            </div>
        </div>

        <!-- Advanced Features -->
        <div class="atom-help-section">
            <h2>⚙️ Advanced Features</h2>
            <div class="atom-help-card">
                <h3>Redirects</h3>
                <p>You can redirect users to a specific URL after they vote for a specific option. Enable "Redirect Logic" in the editor to set URLs for each option.</p>
                
                <h3>Poll Expiry</h3>
                <p>Set a date in "Visual Settings" to automatically close the poll. Users will see the final results but cannot vote effectively.</p>

                <h3>Background Images</h3>
                <p>Select "Custom" background to upload an image. The plugin automatically scales it to <strong>Cover</strong> the container.</p>
            </div>
        </div>

        <!-- FAQ -->
        <div class="atom-help-section">
            <h2>❓ FAQ</h2>
            <div class="atom-help-card">
                <p><strong>Q: Are votes tracked by IP?</strong></p>
                <p>A: Yes, basic IP tracking and cookie checks prevent duplicate voting.</p>
                
                <p><strong>Q: Can I edit a poll after publishing?</strong></p>
                <p>A: Yes, you can edit text, colors, and add options. Removing options may affect stats.</p>
            </div>
        </div>

    </div>
</div>
