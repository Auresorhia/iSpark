<?php
/* Template Name: Page Créer un compte */

// 1. RECUPERATION DES CHAMPS ACF
$titre          = get_field('register_title') ?: 'Créer un compte';
$btn_submit     = get_field('btn_register') ?: 'Créer mon compte';
$txt_already    = get_field('txt_already_account') ?: 'Déjà un compte ?';
$txt_login      = get_field('link_login') ?: 'Se connecter';

// Labels
$lbl_nom        = get_field('label_lastname') ?: 'Nom';
$lbl_prenom     = get_field('label_firstname') ?: 'Prénom';
$lbl_email      = get_field('label_email') ?: 'Adresse mail';
$lbl_pass       = get_field('label_pass') ?: 'Mot de passe';

// Messages d'erreurs dynamiques
$err_nonce      = 'Session expirée. Rechargez la page.';
$err_empty      = get_field('msg_err_empty') ?: 'Tous les champs sont obligatoires.';
$err_format     = get_field('msg_err_email_format') ?: 'Format email invalide.';
$err_exists     = get_field('msg_err_email_exists') ?: 'Cet email existe déjà.';
$err_short      = get_field('msg_err_pass_short') ?: 'Mot de passe trop court (min 8 caractères).';

// NOUVEAU : Erreur format nom
$err_name_fmt   = get_field('msg_err_name_format') ?: 'Le nom ou le prénom contient des caractères invalides.';

$error_message = '';

// 2. TRAITEMENT DU FORMULAIRE
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

	// Récupération brute
	$last_name_raw  = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
	$first_name_raw = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
	$email_raw      = isset($_POST['email']) ? trim($_POST['email']) : '';
	$password_raw   = isset($_POST['password']) ? $_POST['password'] : '';

	// Vérification Nonce
	if (! isset($_POST['ispark_register_nonce']) || ! wp_verify_nonce($_POST['ispark_register_nonce'], 'ispark_register_action')) {
		$error_message = $err_nonce;
	} else {

		// Nettoyage
		$last_name  = sanitize_text_field($last_name_raw);
		$first_name = sanitize_text_field($first_name_raw);
		$email      = sanitize_email($email_raw);
		$password   = $password_raw;

		// --- VERIFICATIONS ---

		// 1. Est-ce que c'est vide ?
		if (empty($last_name_raw) || empty($first_name_raw) || empty($email_raw) || empty($password_raw)) {
			$error_message = $err_empty;

			// 2. NOUVEAU : Vérification du format Nom et Prénom (Regex)
			// Autorise : Lettres (a-z), Accents (à-ÿ), Espaces (\s), Tirets (-), Apostrophes (')
		} elseif (!preg_match('/^[a-zA-ZÀ-ÿ\s\'-]+$/', $last_name) || !preg_match('/^[a-zA-ZÀ-ÿ\s\'-]+$/', $first_name)) {
			$error_message = $err_name_fmt;

			// 3. Email valide ?
		} elseif (! is_email($email)) {
			$error_message = $err_format;

			// 4. Email existe déjà ?
		} elseif (email_exists($email)) {
			$error_message = $err_exists;

			// 5. Mot de passe assez long ?
		} elseif (strlen($password) < 8) {
			$error_message = $err_short;
		} else {
			// Tout est bon, on crée le compte
			$user_id = wp_create_user($email, $password, $email);

			if (is_wp_error($user_id)) {
				$error_message = $user_id->get_error_message();
			} else {
				update_user_meta($user_id, 'first_name', $first_name);
				update_user_meta($user_id, 'last_name', $last_name);

				wp_set_current_user($user_id);
				wp_set_auth_cookie($user_id);

				wp_redirect(home_url('/?register=success'));
				exit;
			}
		}
	}
}

get_header();
?>
<main id="primary" class="site-main">
	<section class="ispark-auth">

		<h1 class="ispark-auth__title">
			<?php echo esc_html($titre); ?>
		</h1>

		<?php if (! empty($error_message)) : ?>
			<div class="ispark-message-error">
				<?php echo esc_html($error_message); ?>
			</div>
		<?php endif; ?>

		<form class="ispark-auth__form" method="post" action="<?php echo esc_url(get_permalink()); ?>">

			<?php wp_nonce_field('ispark_register_action', 'ispark_register_nonce'); ?>

			<?php
			// Lien Login
			$ispark_login_page = get_pages([
				'meta_key'   => '_wp_page_template',
				'meta_value' => 'page-login.php',
				'number'     => 1,
			]);
			$ispark_login_url = wp_login_url();
			if (! empty($ispark_login_page)) {
				$ispark_login_url = get_permalink($ispark_login_page[0]->ID);
			}
			?>

			<div class="ispark-auth__row">
				<div class="ispark-auth__field">
					<label class="screen-reader-text" for="ispark-register-last-name"><?php echo esc_html($lbl_nom); ?></label>
					<input
						id="ispark-register-last-name"
						name="last_name"
						type="text"
						placeholder="<?php echo esc_attr($lbl_nom); ?>"
						value="<?php echo isset($_POST['last_name']) ? esc_attr($_POST['last_name']) : ''; ?>"
						required>
				</div>

				<div class="ispark-auth__field">
					<label class="screen-reader-text" for="ispark-register-first-name"><?php echo esc_html($lbl_prenom); ?></label>
					<input
						id="ispark-register-first-name"
						name="first_name"
						type="text"
						placeholder="<?php echo esc_attr($lbl_prenom); ?>"
						value="<?php echo isset($_POST['first_name']) ? esc_attr($_POST['first_name']) : ''; ?>"
						required>
				</div>
			</div>

			<div class="ispark-auth__field">
				<label class="screen-reader-text" for="ispark-register-email"><?php echo esc_html($lbl_email); ?></label>
				<input
					id="ispark-register-email"
					name="email"
					type="email"
					placeholder="<?php echo esc_attr($lbl_email); ?>"
					value="<?php echo isset($_POST['email']) ? esc_attr($_POST['email']) : ''; ?>"
					required>
				<span class="ispark-auth__field-eye" aria-hidden="true"></span>
			</div>

			<div class="ispark-auth__field">
				<label class="screen-reader-text" for="ispark-register-password"><?php echo esc_html($lbl_pass); ?></label>
				<input
					id="ispark-register-password"
					name="password"
					type="password"
					placeholder="<?php echo esc_attr($lbl_pass); ?>"
					autocomplete="new-password"
					required>
				<span class="ispark-auth__field-eye" aria-hidden="true"></span>
			</div>

			<button class="ispark-auth__submit" type="submit" name="ispark_register_submit">
				<?php echo esc_html($btn_submit); ?>
			</button>

			<p class="ispark-auth__hint">
				<?php echo esc_html($txt_already); ?>
				<a href="<?php echo esc_url($ispark_login_url); ?>"><?php echo esc_html($txt_login); ?></a>
			</p>
		</form>

	</section>
</main>

<?php get_footer(); ?>