<?php
/*
    Plugin Name: ACOS - Custom Admin Color Scheme
    Plugin URI: https://github.com/cusmin/acos
    Description: Adds a custom color scheme to the user profile section below the default admin color schemes.
    Version: 1.2.3
    Author: Cusmin
    Author URI: https://cusmin.com
    License: GPLv2 or later
    Text Domain: acos
*/

class ACOS_Plugin
{
    private static $colors_meta_key = 'acos_colors';
    private static $version_meta_key = 'acos_version';
    private static $nonce_action = 'acos_nonce';

    private static $version = '1.2.3';

    public function __construct()
    {
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('show_user_profile', array($this, 'add_color_scheme_field'));
        add_action('edit_user_profile', array($this, 'add_color_scheme_field'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_dynamic_script'), 100);
        //add_action( 'wp_enqueue_scripts', array($this, 'enqueue_dynamic_script'), 100 ); //enable for public styles
        add_action('personal_options_update', array($this, 'save_color_scheme')); //on update
        add_action('edit_user_profile_update', array($this, 'save_color_scheme')); //on update
        add_filter( 'query_vars', array($this, 'query_vars') );
        add_action('init', array($this, 'add_rewrite_rule') );
        add_action('template_redirect', array($this, 'generate_css') );
    }


    public function add_rewrite_rule(){
        add_rewrite_endpoint( 'acos_css', EP_ROOT );
    }

    public function query_vars($qvars){
        $qvars[] = 'acos_css';
        return $qvars;
    }

    public function generate_css(){
        global $wp_query;

        if ( isset( $wp_query->query_vars['acos_css'] ) ) {
            $this->print_css();
            exit;
        }
    }

    public function print_css(){

        $is_template = isset($_GET['template']) && $_GET['template'] === 'true';
        $colors = self::get_custom_colors();
        if (!$is_template && empty($colors)) {
            exit;
        }

        $defaults = self::get_default_colors();
        $colors = is_array($colors) ? $colors : array();
        foreach ($defaults as $index => $default) {
            if ($is_template) {
                $colors[$index] = '$' . ($index + 1);
            } else {
                $value = isset($colors[$index]) && is_string($colors[$index]) ? $colors[$index] : '';
                $colors[$index] = sanitize_hex_color($value) ?: $default;
            }
        }

        $input_css = ABSPATH . 'wp-admin/css/colors/blue/colors.min.css';
        $css = file_get_contents($input_css);
        if ($css === false) {
            return;
        }

        $replacements = array_combine($defaults, $colors);
        // WordPress 7.2 changed the blue scheme's base, highlight and submenu colors.
        if (strpos($css, '#245278') !== false && strpos($css, '#437aa8') !== false) {
            $replacements['#245278'] = $colors[0];
            $replacements['#437aa8'] = $colors[2];
            $replacements['rgb(10.8868778281%,24.7978883861%,36.2895927602%)'] = $colors[6];
        }
        $css = strtr($css, $replacements);
        // Keep primary-button states consistent across WP versions.
        $css .= '.wp-core-ui .button-primary{background-color:' . $colors[3] . ';border-color:' . $colors[3] . ';}';
        $css .= '.wp-core-ui .button-primary:hover,.wp-core-ui .button-primary:focus,.wp-core-ui .button-primary:active{background-color:' . $colors[4] . ';border-color:' . $colors[4] . ';}';

        header('Content-Type: text/css; charset=utf-8');
        header('Cache-Control: public, max-age=31536000'); // 1 year cache

        // The source is WordPress core CSS and all substituted colors are validated hex values.
        echo $css;

    }


    /**
     * Get the default colors from 'blue' color scheme
     *
     * $scheme-name: "blue";
     * $base-color: #52accc;
     * $icon-color: #e5f8ff;
     * $highlight-color: #096484;
     * $notification-color: #e1a948;
     * $button-color: #e1a948;
     *
     * $menu-submenu-text: #e2ecf1;
     * $menu-submenu-focus-text: #fff;
     * $menu-submenu-background: #4796b3;
     * @return string[]
     */
    public static function get_default_colors()
    {
        return array('#52accc', '#e5f8ff', '#096484', '#e1a948', '#e3af55', '#e2ecf1', '#4796b3');
    }

    public function get_acos_css_url(){
        return site_url() . '?acos_css';
    }

    public function enqueue_dynamic_script()
    {
        if (!is_user_logged_in()) {
            return;
        }

        $userId = get_current_user_id();
        if (!empty($userId)) {
            $version = get_user_meta($userId, self::$version_meta_key, true);
            if (!empty($version)) {
                wp_enqueue_style('acos-dynamic', $this->get_acos_css_url(), array(), self::$version . '-' . $userId . '-' . $version);
            }
        }
    }

    public function enqueue_scripts($hook)
    {
        if ('profile.php' !== $hook && 'user-edit.php' !== $hook) return;

        wp_enqueue_style('wp-color-picker');
        wp_enqueue_style('acos', plugin_dir_url(__FILE__) . 'css/acos.css', array(), self::$version . '-2');

        wp_enqueue_script('wp-color-picker');
        wp_enqueue_script('acos', plugin_dir_url(__FILE__) . 'js/acos.js', array('jquery', 'wp-color-picker'), self::$version . '-2', true);

        wp_localize_script('acos', 'acos_data', array(
            'security' => wp_create_nonce(self::$nonce_action),
            'acos_css_template_url' => $this->get_acos_css_url() . '&template=true&v=' . self::$version,
        ));
    }

    public function add_color_scheme_field($user)
    {
        $color_scheme = get_user_meta($user->ID, self::$colors_meta_key, true);
        $has_custom_scheme = !empty($color_scheme);

        $colors = json_decode($color_scheme, true);
        if (!is_array($colors)) {
            $colors = self::get_default_colors();
        }
        $color_labels = array(
            __('Menu and toolbar background', 'acos'),
            __('Menu icons', 'acos'),
            __('Menu hover and active', 'acos'),
            __('Notifications and buttons', 'acos'),
            __('Button hover and active', 'acos'),
            __('Submenu text', 'acos'),
            __('Submenu background', 'acos'),
        );

        ?>
        <table class="form-table" style="display:none;">
            <tr id="acos-row" class="acos-section">
                <th scope="row">Custom Admin Color Scheme</th>
                <td>
                    <label for="enable_acos" id="enable_acos_label">
                        <input
                                type="checkbox"
                                id="enable_acos"
                                name="enable_acos"
                                class="acos-toggle"
                            <?php echo $has_custom_scheme ? 'checked="checked"' : ''; ?>
                                value="true">
                        Enable
                    </label>&nbsp;
                    <div class="acos-colors">
                    <?php for ($i = 1; $i <= 7; $i++) : ?>
                        <?php $color = isset($colors[$i - 1]) && is_string($colors[$i - 1]) ? sanitize_hex_color($colors[$i - 1]) : ''; ?>
                        <div class="acos-color-field">
                            <label for="acos_color_<?php echo esc_attr($i); ?>"><?php echo esc_html($color_labels[$i - 1]); ?></label>
                            <input type="text"
                                   class="acos-picker"
                                   id="acos_color_<?php echo esc_attr($i); ?>"
                                   name="acos_color_<?php echo esc_attr($i); ?>"
                                   data-acos-label="<?php echo esc_attr($color_labels[$i - 1]); ?>"
                                   value="<?php echo esc_attr($color ?: self::get_default_colors()[$i - 1]); ?>"/>
                        </div>
                    <?php endfor; ?>
                    </div>
                </td>
            </tr>
        </table>
        <?php
    }


    public function save_color_scheme($user_id)
    {
        if (!$user_id || !current_user_can('edit_user', $user_id)) {
            return;
        }

        $colors = array();
        $defaults = self::get_default_colors();
        $saved = json_decode(get_user_meta($user_id, self::$colors_meta_key, true), true);
        $saved = is_array($saved) ? $saved : array();
        for ($i = 1; $i <= 7; $i++) {
            $key = 'acos_color_' . $i;
            if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
                return;
            }
            $previous = isset($saved[$i - 1]) && is_string($saved[$i - 1]) ? sanitize_hex_color($saved[$i - 1]) : '';
            $colors[] = sanitize_hex_color(wp_unslash($_POST[$key])) ?: ($previous ?: $defaults[$i - 1]);
        }

        if (isset($_POST['enable_acos']) && $_POST['enable_acos'] === 'true') {
            update_user_meta($user_id, self::$colors_meta_key, wp_json_encode($colors));
        } else {
            delete_user_meta($user_id, self::$colors_meta_key);
        }
        $css_version = (int) get_user_meta($user_id, self::$version_meta_key, true);
        update_user_meta($user_id, self::$version_meta_key, $css_version + 1);
    }

    public static function get_custom_colors()
    {
        $user_id = get_current_user_id();
        $color_scheme = get_user_meta($user_id, self::$colors_meta_key, true);

        if (!$color_scheme) {
            return [];
        }

        return json_decode($color_scheme, true);
    }

}

new ACOS_Plugin();
