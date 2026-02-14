<?php

/**
 * ispark-theme functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package ispark-theme
 */

if (! defined('_S_VERSION')) {
	// Replace the version number of the theme on each release.
	define('_S_VERSION', '1.0.0');
}

/**
 * Sets up theme defaults and registers support for various WordPress features.
 *
 * Note that this function is hooked into the after_setup_theme hook, which
 * runs before the init hook. The init hook is too late for some features, such
 * as indicating support for post thumbnails.
 */
function ispark_theme_setup()
{
	/*
		* Make theme available for translation.
		* Translations can be filed in the /languages/ directory.
		* If you're building a theme based on ispark-theme, use a find and replace
		* to change 'ispark-theme' to the name of your theme in all the template files.
		*/
	load_theme_textdomain('ispark-theme', get_template_directory() . '/languages');

	// Add default posts and comments RSS feed links to head.
	add_theme_support('automatic-feed-links');

	/*
		* Let WordPress manage the document title.
		* By adding theme support, we declare that this theme does not use a
		* hard-coded <title> tag in the document head, and expect WordPress to
		* provide it for us.
		*/
	add_theme_support('title-tag');

	/*
		* Enable support for Post Thumbnails on posts and pages.
		*
		* @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
		*/
	add_theme_support('post-thumbnails');

	// This theme uses wp_nav_menu() in one location.
	register_nav_menus(
		array(
			'menu-1' => esc_html__('Primary', 'ispark-theme'),
			'menu-auth' => esc_html__('Header Auth', 'ispark-theme'),
		)
	);

	/*
		* Switch default core markup for search form, comment form, and comments
		* to output valid HTML5.
		*/
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	// Set up the WordPress core custom background feature.
	add_theme_support(
		'custom-background',
		apply_filters(
			'ispark_theme_custom_background_args',
			array(
				'default-color' => 'ffffff',
				'default-image' => '',
			)
		)
	);

	// Add theme support for selective refresh for widgets.
	add_theme_support('customize-selective-refresh-widgets');

	/**
	 * Add support for core custom logo.
	 *
	 * @link https://codex.wordpress.org/Theme_Logo
	 */
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 250,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
}
add_action('after_setup_theme', 'ispark_theme_setup');

function ispark_auth_menu_fallback($args)
{
	$page_login = get_page_by_path('login');
	$page_register = get_page_by_path('register');

	$login_url = $page_login ? get_permalink($page_login->ID) : wp_login_url();
	$register_url = $page_register ? get_permalink($page_register->ID) : wp_registration_url();

	$menu_class = ! empty($args['menu_class']) ? $args['menu_class'] : '';

	echo '<ul class="' . esc_attr($menu_class) . '">';
	echo '<li><a href="' . esc_url($login_url) . '">' . esc_html__('Se connecter', 'ispark-theme') . '</a></li>';
	echo '<li><a href="' . esc_url($register_url) . '">' . esc_html__('Créer un compte', 'ispark-theme') . '</a></li>';
	echo '</ul>';
}

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 *
 * Priority 0 to make it available to lower priority callbacks.
 *
 * @global int $content_width
 */
function ispark_theme_content_width()
{
	$GLOBALS['content_width'] = apply_filters('ispark_theme_content_width', 640);
}
add_action('after_setup_theme', 'ispark_theme_content_width', 0);

/**
 * Register widget area.
 *
 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
 */
function ispark_theme_widgets_init()
{
	register_sidebar(
		array(
			'name'          => esc_html__('Sidebar', 'ispark-theme'),
			'id'            => 'sidebar-1',
			'description'   => esc_html__('Add widgets here.', 'ispark-theme'),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action('widgets_init', 'ispark_theme_widgets_init');

/**
 * Enqueue scripts and styles.
 */
function ispark_theme_scripts()
{
	$stylesheet_version = _S_VERSION;
	$stylesheet_path = get_stylesheet_directory() . '/style.css';
	if (file_exists($stylesheet_path)) {
		$stylesheet_version = (string) filemtime($stylesheet_path);
	}

	wp_enqueue_style('ispark-theme-style', get_stylesheet_uri(), array(), $stylesheet_version);
	wp_style_add_data('ispark-theme-style', 'rtl', 'replace');

	wp_enqueue_script('ispark-theme-navigation', get_template_directory_uri() . '/js/navigation.js', array(), _S_VERSION, true);

	// --- ICI C'EST LE MOMENT IMPORTANT ---

	// 1. On charge ton script JS
	wp_enqueue_script('ispark-custom-js', get_template_directory_uri() . '/js/custom.js', array(), time(), true);

	// 2. 🔥 ON AJOUTE LA VARIABLE GLOBALE POUR LE JS 🔥
	wp_localize_script('ispark-custom-js', 'isparkData', array(
		'ajax_url' => admin_url('admin-ajax.php'), // L'adresse officielle du serveur
		'site_url' => home_url('/'),               // L'adresse de l'accueil (utile pour les redirections)
	));

	if (is_singular() && comments_open() && get_option('thread_comments')) {
		wp_enqueue_script('comment-reply');
	}
}
add_action('wp_enqueue_scripts', 'ispark_theme_scripts');

/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . '/inc/custom-header.php';

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . '/inc/template-tags.php';

/**
 * Functions which enhance the theme by hooking into WordPress.
 */
require get_template_directory() . '/inc/template-functions.php';

/**
 * Customizer additions.
 */
require get_template_directory() . '/inc/customizer.php';

if (file_exists(get_template_directory() . '/inc/acf.php')) {
	require get_template_directory() . '/inc/acf.php';
}

/**
 * Load Jetpack compatibility file.
 */
if (defined('JETPACK__VERSION')) {
	require get_template_directory() . '/inc/jetpack.php';
}

function ispark_enqueue_scripts()
{
	wp_enqueue_script(
		'ispark-menu',
		get_template_directory_uri() . '/js/menu-burger.js',
		array(),
		null,
		true // ← chargé dans le footer
	);
}
add_action('wp_enqueue_scripts', 'ispark_enqueue_scripts');

function ispark_get_page_field($page_id, $field_name, $default = '')
{
	$page_id = (int) $page_id;
	$field_name = is_string($field_name) ? $field_name : '';

	if ($page_id <= 0 || $field_name === '') {
		return $default;
	}

	if (function_exists('get_field')) {
		$value = call_user_func('get_field', $field_name, $page_id);
		if ($value !== null && $value !== '') {
			return $value;
		}
	}

	$value = get_post_meta($page_id, $field_name, true);
	return $value !== '' ? $value : $default;
}

add_action('admin_post_ispark_contact_submit', 'ispark_contact_submit');
add_action('admin_post_nopriv_ispark_contact_submit', 'ispark_contact_submit');

function ispark_register_contact_messages_cpt()
{
	$labels = array(
		'name'               => 'Formulaires',
		'singular_name'      => 'Formulaire',
		'menu_name'          => 'Formulaires',
		'add_new_item'       => 'Ajouter un message',
		'edit_item'          => 'Voir le message',
		'new_item'           => 'Nouveau message',
		'view_item'          => 'Voir le message',
		'search_items'       => 'Rechercher un message',
		'not_found'          => 'Aucun message trouvé',
		'not_found_in_trash' => 'Aucun message dans la corbeille',
	);

	$args = array(
		'labels'             => $labels,
		'public'             => false,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'menu_position'      => 6,
		'menu_icon'          => 'dashicons-email',
		'supports'           => array('title', 'editor'),
		'capability_type'    => 'post',
		'map_meta_cap'       => true,
	);

	register_post_type('ispark_form', $args);
}
add_action('init', 'ispark_register_contact_messages_cpt');

function ispark_form_messages_columns($columns)
{
	$columns = array(
		'cb'    => isset($columns['cb']) ? $columns['cb'] : '<input type="checkbox" />',
		'title' => 'Email',
		'name'  => 'Nom',
		'phone' => 'Téléphone',
		'date'  => isset($columns['date']) ? $columns['date'] : 'Date',
	);

	return $columns;
}
add_filter('manage_ispark_form_posts_columns', 'ispark_form_messages_columns');

function ispark_form_messages_column_content($column, $post_id)
{
	if ($column === 'name') {
		echo esc_html((string) get_post_meta($post_id, 'ispark_form_name', true));
		return;
	}

	if ($column === 'phone') {
		echo esc_html((string) get_post_meta($post_id, 'ispark_form_phone', true));
		return;
	}
}
add_action('manage_ispark_form_posts_custom_column', 'ispark_form_messages_column_content', 10, 2);

function ispark_contact_submit()
{
	if (! isset($_POST['_wpnonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'ispark_contact_submit')) {
		wp_safe_redirect(wp_get_referer() ? wp_get_referer() : home_url('/'));
		exit;
	}

	$name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
	$phone = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
	$email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
	$message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';
	$consent = isset($_POST['consent']) ? '1' : '0';

	$referer = wp_get_referer() ? wp_get_referer() : home_url('/');

	if (! is_email($email) || $message === '' || $consent !== '1') {
		wp_safe_redirect(add_query_arg('contact_status', 'error', $referer));
		exit;
	}

	$form_id = wp_insert_post(array(
		'post_title'   => $email,
		'post_content' => $message,
		'post_type'    => 'ispark_form',
		'post_status'  => 'publish',
	));

	if ($form_id && ! is_wp_error($form_id)) {
		update_post_meta($form_id, 'ispark_form_email', $email);
		update_post_meta($form_id, 'ispark_form_name', $name);
		update_post_meta($form_id, 'ispark_form_phone', $phone);
		update_post_meta($form_id, 'ispark_form_consent', $consent);
		update_post_meta($form_id, 'ispark_form_ip', isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '');
	}

	$page_id = isset($_POST['page_id']) ? (int) $_POST['page_id'] : 0;
	$to = (string) ispark_get_page_field($page_id, 'ispark_contact_email_to', '');
	if (! is_email($to)) {
		$to = (string) get_option('admin_email');
	}

	$subject = sprintf('Contact - %s', get_bloginfo('name'));
	$body = "Nom: {$name}\nTéléphone: {$phone}\nEmail: {$email}\n\nMessage:\n{$message}\n";
	$headers = array('Reply-To: ' . $email);

	$sent = wp_mail($to, $subject, $body, $headers);

	wp_safe_redirect(add_query_arg('contact_status', $sent ? 'success' : 'error', $referer));
	exit;
}


/* ---------------------------------------------------------
   DÉCLARATION DES PRODUITS ET DES FILTRES (Taxonomies)
--------------------------------------------------------- */
function ispark_register_content()
{

	// 1. D'ABORD, ON CRÉE LE TYPE "PRODUIT"
	$labels = array(
		'name'               => 'Produits',
		'singular_name'      => 'Produit',
		'menu_name'          => 'Produits',
		'add_new'            => 'Ajouter un produit',
		'edit_item'          => 'Modifier le produit',
		'all_items'          => 'Tous les produits',
		'view_item'          => 'Voir le produit',
		'search_items'       => 'Rechercher des produits',
		'not_found'          => 'Aucun produit trouvé',
	);

	$args = array(
		'labels'             => $labels,
		'public'             => true,
		'has_archive'        => false,
		'menu_icon'          => 'dashicons-cart',
		'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
		'rewrite'            => array('slug' => 'produits'),
		'show_in_rest'       => true,
	);

	register_post_type('product', $args);


	// 2. ENSUITE, ON CRÉE TOUS LES FILTRES (TAXONOMIES)

	// A. Catégories principales
	register_taxonomy('product_cat', 'product', [
		'labels' => ['name' => 'Catégories', 'singular_name' => 'Catégorie', 'add_new_item' => 'Ajouter une catégorie'],
		'hierarchical' => true,
		'show_ui' => true,
		'show_in_rest' => true,
	]);

	// B. Action (nouveau)
	register_taxonomy('product_action', 'product', [
		'labels' => ['name' => 'Actions', 'singular_name' => 'Action', 'add_new_item' => 'Ajouter une action'],
		'hierarchical' => true,
		'show_ui' => true,
		'show_in_rest' => true,
	]);

	// C. Filtres / Autres (nouveau)
	register_taxonomy('product_filter_type', 'product', [
		'labels' => ['name' => 'Types de filtre', 'singular_name' => 'Type de filtre', 'add_new_item' => 'Ajouter un type'],
		'hierarchical' => true,
		'show_ui' => true,
		'show_in_rest' => true,
	]);

	// D. Surfaces (nouveau)
	register_taxonomy('product_surface', 'product', [
		'labels' => ['name' => 'Surfaces', 'singular_name' => 'Surface', 'add_new_item' => 'Ajouter une surface'],
		'hierarchical' => true,
		'show_ui' => true,
		'show_in_rest' => true,
	]);

	// E. Disponibilités (nouveau)
	register_taxonomy('product_availability', 'product', [
		'labels' => ['name' => 'Disponibilités', 'singular_name' => 'Disponibilité', 'add_new_item' => 'Ajouter une dispo'],
		'hierarchical' => true,
		'show_ui' => true,
		'show_in_rest' => true,
	]);
}
// IMPORTANT : On accroche cette fonction au démarrage de WordPress
add_action('init', 'ispark_register_content');


/* =========================================================
   1. MESSAGE FLOTTANT (TOAST) SUCCÈS INSCRIPTION
========================================================= */
function ispark_register_success_toast()
{
	// On vérifie si l'URL contient ?register=success
	if (isset($_GET['register']) && $_GET['register'] === 'success') {
?>
		<div id="ispark-toast" class="ispark-toast">
			<div class="ispark-toast__icon">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
					<polyline points="20 6 9 17 4 12"></polyline>
				</svg>
			</div>
			<div>
				Compte créé avec succès ! Tu es connecté.
			</div>
		</div>

		<script>
			document.addEventListener('DOMContentLoaded', function() {
				const toast = document.getElementById('ispark-toast');
				if (toast) {
					// Apparition
					setTimeout(() => toast.classList.add('is-active'), 100);

					// Disparition après 5 secondes
					setTimeout(() => {
						toast.classList.remove('is-active');
						const url = new URL(window.location);
						url.searchParams.delete('register');
						window.history.replaceState({}, '', url);
						setTimeout(() => toast.remove(), 500);
					}, 5000);
				}
			});
		</script>
<?php
	}
}
add_action('wp_footer', 'ispark_register_success_toast');


/* =========================================================
   2. MASQUER LA BARRE ADMIN POUR LES CLIENTS
========================================================= */
function ispark_disable_admin_bar()
{
	// Si l'utilisateur n'est PAS administrateur
	if (! current_user_can('administrator')) {
		show_admin_bar(false);
	}
}
add_action('after_setup_theme', 'ispark_disable_admin_bar');


/* =========================================================
   4. CRÉATION DU TYPE DE CONTENU "COMMANDES"
========================================================= */
function ispark_register_orders_cpt()
{
	$labels = array(
		'name'                  => 'Commandes',
		'singular_name'         => 'Commande',
		'menu_name'             => 'Commandes',
		'add_new'               => 'Ajouter manuellement',
		'add_new_item'          => 'Ajouter une commande',
		'edit_item'             => 'Détails de la commande',
		'new_item'              => 'Nouvelle commande',
		'view_item'             => 'Voir la commande',
		'search_items'          => 'Rechercher une commande',
		'not_found'             => 'Aucune commande trouvée',
		'not_found_in_trash'    => 'Aucune commande dans la corbeille',
	);

	$args = array(
		'labels'             => $labels,
		'public'             => false, // Pas visible sur le site (pas d'URL publique)
		'show_ui'            => true,  // Visible dans l'admin
		'show_in_menu'       => true,
		'menu_position'      => 5,     // En haut du menu
		'menu_icon'          => 'dashicons-cart', // Icône panier
		'supports'           => array('title'), // Juste le titre (ex: Commande #123)
		'capability_type'    => 'post',
		'map_meta_cap'       => true,
	);

	register_post_type('commande', $args);
}
add_action('init', 'ispark_register_orders_cpt');


/* =========================================================
   5. AJAX : TRAITEMENT DE LA COMMANDE
========================================================= */
add_action('wp_ajax_ispark_save_order', 'ispark_save_order_func');
add_action('wp_ajax_nopriv_ispark_save_order', 'ispark_save_order_func');

function ispark_save_order_func()
{
	// 1. Récupération et nettoyage des données
	$nom     = isset($_POST['fullname']) ? sanitize_text_field($_POST['fullname']) : '';
	$tel     = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
	$adresse = isset($_POST['address']) ? sanitize_textarea_field($_POST['address']) : '';

	// Pour le JSON, on utilise stripslashes car AJAX ajoute parfois des slashes
	$panier  = isset($_POST['cart_json']) ? stripslashes($_POST['cart_json']) : '[]';
	$total   = isset($_POST['total']) ? sanitize_text_field($_POST['total']) : '0';

	// Infos utilisateur connecté
	$user_id = get_current_user_id();
	$email   = '';

	if ($user_id) {
		$user_info = get_userdata($user_id);
		$email = $user_info->user_email;
	}

	// 2. Création de la Commande (Post Type)
	$titre_commande = 'Commande #' . date('Ymd-His') . ($nom ? ' - ' . $nom : '');

	$order_id = wp_insert_post(array(
		'post_title'    => $titre_commande,
		'post_type'     => 'commande', // Vérifie que c'est bien le slug créé au début
		'post_status'   => 'publish',
		'post_author'   => $user_id,
	));

	if ($order_id) {
		// 3. Remplissage des champs ACF
		// Utilise les clés de tes champs ACF (slugs)
		update_field('cmd_client_nom', $nom, $order_id);
		update_field('cmd_client_email', $email, $order_id);
		update_field('cmd_client_tel', $tel, $order_id);
		update_field('cmd_adresse_complete', $adresse, $order_id);
		update_field('cmd_panier_json', $panier, $order_id);
		update_field('cmd_total', $total, $order_id);
		update_field('cmd_statut', 'En attente', $order_id);

		// On renvoie un succès au JS
		wp_send_json_success(array('message' => 'Commande validée', 'id' => $order_id));
	} else {
		wp_send_json_error(array('message' => 'Impossible de créer la commande dans la base.'));
	}

	wp_die(); // Indispensable pour fermer la connexion AJAX proprement
}


/* =============================================================
   AJAX : SYSTÈME DE NOTATION (RATING)
   ============================================================= */
add_action('wp_ajax_ispark_submit_rating', 'ispark_submit_rating_func');
add_action('wp_ajax_nopriv_ispark_submit_rating', 'ispark_submit_rating_func');

function ispark_submit_rating_func()
{

	// 1. Récupération des données
	$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
	$rating     = isset($_POST['rating']) ? intval($_POST['rating']) : 0;

	// Vérifications basiques
	if ($product_id === 0 || $rating < 1 || $rating > 5) {
		wp_send_json_error(['message' => 'Données invalides.']);
	}

	// Vérification Cookie (Anti-Spam basique)
	if (isset($_COOKIE['voted_' . $product_id])) {
		wp_send_json_error(['message' => 'Vous avez déjà noté ce produit.']);
	}

	// 2. Récupération des anciennes valeurs en base de données
	$current_count = get_post_meta($product_id, 'ispark_rating_count', true);
	$current_sum   = get_post_meta($product_id, 'ispark_rating_sum', true);

	// Initialisation si vide
	if (!$current_count) $current_count = 0;
	if (!$current_sum)   $current_sum   = 0;

	// 3. Calculs
	$new_count = $current_count + 1;
	$new_sum   = $current_sum + $rating;

	// Mise à jour en base de données
	update_post_meta($product_id, 'ispark_rating_count', $new_count);
	update_post_meta($product_id, 'ispark_rating_sum', $new_sum);

	// Calcul de la nouvelle moyenne pour l'affichage
	$new_average = round($new_sum / $new_count, 1);
	$text_result = "{$new_average}/5 ({$new_count} avis)";

	// 4. Poser un cookie pour bloquer ce navigateur (Expiration 30 jours)
	setcookie('voted_' . $product_id, '1', time() + (86400 * 30), "/");

	// 5. Réponse succès
	wp_send_json_success([
		'message'  => 'Merci pour votre note de ' . $rating . '/5 !',
		'new_text' => $text_result
	]);
}
