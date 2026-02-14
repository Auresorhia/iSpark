<?php
/*
Plugin Name: Assistant de Choix iSpark
Description: Assistant de choix (Front + écran d'administration).
Version: 6.0
Author: Aurélie Lao
*/

if (!defined('ABSPATH')) exit; //si jamais ils veulent accéder au fichier dans passer par Wordpress, ABSPATH n'existera pas et le script s'arrêtera 

function adc_add_admin_menu()
{
    $hook = add_options_page('Assistant iSpark', 'Assistant iSpark', 'manage_options', 'assistant-ispark-config', 'adc_settings_page_html');

    add_action('admin_enqueue_scripts', function ($current_hook) use ($hook) {
        if ($current_hook !== $hook) return;

        wp_enqueue_style('adc-admin-css', plugin_dir_url(__FILE__)/*ça ecrit tout seul http://dev.shinecare.con/wp-content:plugins/assistant-de-choix*/ . 'admin-style.css'); //adresse du fichier admin-style.css
        wp_enqueue_script('adc-admin-js', plugin_dir_url(__FILE__) . 'admin-script.js', array()/*tableau si jamais j'utilisais une bibliothèque*/, '1.6'/*version du fichier*/, true/*dire qu'il faut me charger en bas dans le footer*/); // charger uniquement fichiers JS

        $base_url = site_url('/produits/');

        //Partie mapping
        $tax_mapping = [
            'product_cat'      => 'cat',
            'product_surface'  => 'surface',
            'product_action'   => 'action',
        ];

        $tax_data = [];

        $mes_taxonomies = [
            'product_surface' => 'Surfaces',
            'product_action'  => 'Actions',
            'product_cat'     => 'Familles',
        ];

        foreach ($mes_taxonomies as $slug => $label) {
            $terms = get_terms(array('taxonomy' => $slug, 'hide_empty' => false/*montre les catégories qui sont vides */));
            $term_list = [];

            if (!is_wp_error($terms) && !empty($terms)) {
                foreach ($terms as $term) {
                    $term_list[] = [
                        'slug' => $term->slug,
                        'name' => $term->name
                    ];
                }
            }

            $tax_data[$slug] = [
                'label'      => $label,
                'url_param'  => isset($tax_mapping[$slug]) ? $tax_mapping[$slug] : $slug,
                'terms'      => $term_list
            ];
        }

        $saved_json = get_option('adc_scenario_json', '{"start": {"question": "", "options": []}}');

        wp_localize_script('adc-admin-js', 'adcAdminConfig', array(
            'baseUrl'   => $base_url,
            'taxData'   => $tax_data,
            'savedJson' => $saved_json
        ));
    });
}
add_action('admin_menu', 'adc_add_admin_menu');

function adc_settings_init()
{
    register_setting('adc_plugin_settings', 'adc_scenario_json');
}
add_action('admin_init', 'adc_settings_init');

function adc_settings_page_html()
{
    if (!current_user_can('manage_options')) return;
?>
    <div class="adc-admin-wrapper">
        <header class="adc-header">
            <h1>Configuration Assistant iSpark</h1>
            <p>Créez votre parcours client simplement.</p>
        </header>

        <form action="options.php" method="post" id="adc-form">
            <?php settings_fields('adc_plugin_settings'); ?>
            <div id="adc-builder-container" class="adc-grid-container"></div>

            <div class="adc-actions-bar">
                <button type="button" class="button button-primary button-hero" id="adc-add-step-btn">+ Nouvelle Question</button>
                <?php submit_button('Enregistrer le scénario', 'secondary large'); ?>
            </div>

            <textarea name="adc_scenario_json" id="adc_scenario_json_hidden" style="display:none;"></textarea>
        </form>
    </div>
<?php
}

function adc_enqueue_scripts()
{
    $css_path = plugin_dir_path(__FILE__) . 'assistant.css';
    $js_path = plugin_dir_path(__FILE__) . 'assistant.js';
    $css_ver = file_exists($css_path) ? filemtime($css_path) : null;
    $js_ver = file_exists($js_path) ? filemtime($js_path) : '1.6';

    wp_enqueue_style('adc-style', plugin_dir_url(__FILE__) . 'assistant.css', array(), $css_ver);
    wp_enqueue_script('adc-script', plugin_dir_url(__FILE__) . 'assistant.js', array(), $js_ver, true);

    $saved_json = get_option('adc_scenario_json');
    $scenario_data = !empty($saved_json) ? json_decode($saved_json) : null; //transformation de l'objet en texte

    wp_localize_script('adc-script', 'adcConfig', array(
        'containerId'     => 'assistant-de-choix-widget-root',
        'scenarioData'    => $scenario_data,
        'pluginUrl'       => plugin_dir_url(__FILE__)
    ));
}
add_action('wp_enqueue_scripts', 'adc_enqueue_scripts');

function adc_render_widget_root()
{
    echo '<div id="assistant-de-choix-widget-root"></div>';
}
add_action('wp_footer', 'adc_render_widget_root');
