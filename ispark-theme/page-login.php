<?php
/* Template Name: Page Se connecter */
get_header();

// 1. RÉCUPÉRATION DES CHAMPS ACF (Textes)
$titre          = get_field('login_title') ?: 'Se connecter';
$lbl_email      = get_field('label_email') ?: 'Adresse mail';
$lbl_pass       = get_field('label_pass') ?: 'Mot de passe';
$btn_login      = get_field('btn_login') ?: 'Se connecter';
$txt_forgot     = get_field('link_forgot') ?: 'Mot de passe oublié';
$txt_no_account = get_field('txt_no_account') ?: 'Pas de compte ?';
$txt_register   = get_field('link_register') ?: 'Créer un compte';
$msg_error      = get_field('msg_error_login') ?: 'Identifiants incorrects. Réessayez.';
$msg_logged     = get_field('msg_already_logged') ?: 'Tu es déjà connecté.';
$btn_account    = get_field('btn_go_account') ?: 'Aller à mon compte'; // 🆕 Ajouté

// 2. LOGIQUE URL CRÉATION DE COMPTE
$ispark_register_page = get_pages([
	'meta_key'   => '_wp_page_template',
	'meta_value' => 'page-register.php',
	'number'     => 1,
]);

$ispark_register_url = home_url('/creer-un-compte/');
if (! empty($ispark_register_page)) {
	$ispark_register_url = get_permalink($ispark_register_page[0]->ID);
}

// 3. LOGIQUE URL MOT DE PASSE OUBLIÉ
$ispark_lostpass_page = get_pages([
	'meta_key'   => '_wp_page_template',
	'meta_value' => 'page-lost-password.php',
	'number'     => 1,
]);
$lost_password_url = (!empty($ispark_lostpass_page)) ? get_permalink($ispark_lostpass_page[0]->ID) : wp_lostpassword_url();

?>

<main id="primary" class="site-main">
	<section class="ispark-auth">

		<h1 class="ispark-auth__title"><?php echo esc_html($titre); ?></h1>

		<?php
		// A. CAS : UTILISATEUR DÉJÀ CONNECTÉ
		if (is_user_logged_in()) :
			$current_user = wp_get_current_user();
		?>
			<div class="ispark-auth__logged-in">
				<p class="ispark-auth__notice">
					<?php echo esc_html($msg_logged); ?>
					<strong><?php echo esc_html($current_user->display_name); ?></strong>
				</p>
				<a href="<?php echo esc_url(home_url('/account/')); ?>" class="ispark-auth__btn-account">
					<?php echo esc_html($btn_account); ?>
				</a>
			</div>

		<?php
		// B. CAS : VISITEUR (Formulaire de connexion)
		else :
		?>

			<?php
			// Affichage de l'erreur si login échoué
			if (isset($_GET['login']) && $_GET['login'] == 'failed') :
			?>
				<div class="ispark-message-error">
					<?php echo esc_html($msg_error); ?>
				</div>
			<?php endif; ?>

			<form class="ispark-auth__form" method="post" action="<?php echo esc_url(site_url('wp-login.php', 'login_post')); ?>">

				<div class="ispark-auth__field">
					<label class="screen-reader-text" for="user_login"><?php echo esc_html($lbl_email); ?></label>
					<input id="user_login" name="log" type="text" placeholder="<?php echo esc_attr($lbl_email); ?>" required>
				</div>

				<div class="ispark-auth__field">
					<label class="screen-reader-text" for="user_pass"><?php echo esc_html($lbl_pass); ?></label>
					<input id="user_pass" name="pwd" type="password" placeholder="<?php echo esc_attr($lbl_pass); ?>" required>
				</div>

				<input type="hidden" name="redirect_to" value="<?php echo esc_url(home_url('/account/')); ?>">

				<p class="ispark-auth__links">
					<a href="<?php echo esc_url($lost_password_url); ?>"><?php echo esc_html($txt_forgot); ?></a>
				</p>

				<button class="ispark-auth__submit" type="submit"><?php echo esc_html($btn_login); ?></button>
			</form>

			<p class="ispark-auth__hint">
				<?php echo esc_html($txt_no_account); ?>
				<a href="<?php echo esc_url($ispark_register_url); ?>"><?php echo esc_html($txt_register); ?></a>
			</p>

		<?php endif; ?>

	</section>
</main>

<?php get_footer(); ?>