<?php
/* Template Name: Page Mon Compte */

// 1. SÉCURITÉ : Si pas connecté, on renvoie vers TA page "Se connecter"
if (! is_user_logged_in()) {
	wp_redirect(home_url('/login'));
	exit;
}

$current_user = wp_get_current_user();
$user_id      = $current_user->ID;
$acf_user_id  = 'user_' . $user_id; // ID pour les données CLIENT

// --- RECUPERATION DES MESSAGES SYSTEME (ACF) ---
// On les récupère AVANT le traitement du formulaire pour les utiliser dans les erreurs
$msg_sec_err      = get_field('msg_security_error') ?: 'Erreur de sécurité. Rafraîchissez la page.';
$msg_pass_wrong   = get_field('msg_pass_incorrect') ?: 'Le mot de passe actuel est incorrect.';
$msg_no_change    = get_field('msg_no_changes') ?: 'Aucune modification détectée.';
$msg_success_txt  = get_field('msg_success') ?: 'Vos modifications ont été enregistrées.';

$message_success = '';
$message_error   = '';

// Gestion URL Mot de passe oublié
$ispark_lostpass_page = get_pages([
	'meta_key'   => '_wp_page_template',
	'meta_value' => 'page-lost-password.php',
	'number'     => 1,
]);

$ispark_lostpass_url = home_url('/mot-de-passe-oublie/');
if (! empty($ispark_lostpass_page)) {
	$ispark_lostpass_url = get_permalink($ispark_lostpass_page[0]->ID);
}

// Gestion URL Suppression compte
$ispark_delete_account_url = wp_nonce_url(
	add_query_arg('ispark_action', 'delete_account', get_permalink()),
	'ispark_delete_account',
	'ispark_delete_nonce'
);

// Traitement Suppression Compte
if (isset($_GET['ispark_action']) && $_GET['ispark_action'] === 'delete_account') {
	if (! isset($_GET['ispark_delete_nonce']) || ! wp_verify_nonce($_GET['ispark_delete_nonce'], 'ispark_delete_account')) {
		$message_error = $msg_sec_err;
	} else {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user($user_id);
		wp_logout();
		wp_redirect(home_url('/'));
		exit;
	}
}

// 2. TRAITEMENT DU FORMULAIRE (Sauvegarde)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ispark_account_nonce'])) {

	if (! wp_verify_nonce($_POST['ispark_account_nonce'], 'ispark_update_account')) {
		$message_error = $msg_sec_err;
	} else {

		$changes_made = false;

		// --- A. VERIF MODIF INFOS (Nom/Email/Mdp) ---
		$fullname = sanitize_text_field($_POST['fullname']);
		$email    = sanitize_email($_POST['email']);

		$current_display_name = $current_user->display_name;
		if (empty($current_display_name)) {
			$current_display_name = trim($current_user->first_name . ' ' . $current_user->last_name);
		}

		if ($fullname !== $current_display_name || $email !== $current_user->user_email || !empty($_POST['password_new'])) {

			$name_parts = explode(' ', $fullname, 2);
			$user_data = array(
				'ID'           => $user_id,
				'user_email'   => $email,
				'first_name'   => $name_parts[0],
				'last_name'    => isset($name_parts[1]) ? $name_parts[1] : '',
				'display_name' => $fullname,
			);

			// Gestion Mot de passe
			if (! empty($_POST['password_new'])) {
				$current_pass = $_POST['password_current'];
				if (wp_check_password($current_pass, $current_user->user_pass, $user_id)) {
					$user_data['user_pass'] = $_POST['password_new'];
				} else {
					$message_error = $msg_pass_wrong;
				}
			}

			if (empty($message_error)) {
				$update = wp_update_user($user_data);
				if (is_wp_error($update)) {
					$message_error = $update->get_error_message(); // Erreurs natives WP (restent gérées par WP)
				} else {
					$changes_made = true;
				}
			}
		}

		// --- B. VERIF MODIF ADRESSE ---
		if (function_exists('update_field')) {
			$old_st_nb  = get_field('main_street_number', $acf_user_id);
			$old_st     = get_field('main_street', $acf_user_id);
			$old_city   = get_field('main_city', $acf_user_id);
			$old_postal = get_field('main_postal', $acf_user_id);
			$old_count  = get_field('main_country', $acf_user_id);

			if (
				sanitize_text_field($_POST['main_street_number']) !== $old_st_nb ||
				sanitize_text_field($_POST['main_street']) !== $old_st ||
				sanitize_text_field($_POST['main_city']) !== $old_city ||
				sanitize_text_field($_POST['main_postal']) !== $old_postal ||
				sanitize_text_field($_POST['main_country']) !== $old_count
			) {
				update_field('main_street_number', sanitize_text_field($_POST['main_street_number']), $acf_user_id);
				update_field('main_street', sanitize_text_field($_POST['main_street']), $acf_user_id);
				update_field('main_city', sanitize_text_field($_POST['main_city']), $acf_user_id);
				update_field('main_postal', sanitize_text_field($_POST['main_postal']), $acf_user_id);
				update_field('main_country', sanitize_text_field($_POST['main_country']), $acf_user_id);

				$changes_made = true;
			}
		}

		// --- C. MESSAGE FINAL ---
		if (empty($message_error)) {
			if ($changes_made) {
				$message_success = $msg_success_txt;
				$current_user = wp_get_current_user(); // Rafraîchir
			} else {
				$message_error = $msg_no_change;
			}
		}
	}
}

// 3. RÉCUPÉRATION DES LABELS & BOUTONS (Textes stockés sur la PAGE)
$txt_title      = get_field('account_title') ?: 'Mon compte';
$txt_name       = get_field('label_fullname') ?: 'Nom complet';
$txt_email      = get_field('label_email') ?: 'Adresse mail';
$txt_pass_cur   = get_field('label_pass_current') ?: 'Mot de passe actuel';
$txt_pass_new   = get_field('label_pass_new') ?: 'Nouveau mot de passe';
$txt_forgot     = get_field('link_forgot_pass') ?: 'Mot de passe oublié';

$txt_sub_addr   = get_field('subtitle_address') ?: 'Mes adresses';
$txt_blk_addr   = get_field('title_block_address') ?: 'Adresse principale';

// Labels Adresses
$txt_st_nb      = get_field('main_street_number') ?: 'N° de rue';
$txt_st         = get_field('main_street') ?: 'Rue';
$txt_city       = get_field('main_city') ?: 'Ville';
$txt_postal     = get_field('main_postal') ?: 'Code postal';
$txt_country    = get_field('main_country') ?: 'Pays';

// Boutons & Liens
$txt_btn_save     = get_field('btn_save') ?: 'Enregistrer les modifications';
$txt_btn_info     = get_field('btn_save_info') ?: 'Enregistrer'; // Nouveau
$txt_btn_addr     = get_field('btn_save_address') ?: 'Modifier l\'adresse'; // Nouveau
$txt_logout       = get_field('txt_logout') ?: 'Se déconnecter'; // Nouveau
$txt_del_acc      = get_field('link_delete') ?: 'Supprimer mon compte';


// 4. RÉCUPÉRATION DES VALEURS (Données stockées sur le CLIENT)
$display_fullname = trim($current_user->first_name . ' ' . $current_user->last_name);
if (empty($display_fullname)) {
	$display_fullname = $current_user->display_name;
}

$val_st_nb  = get_field('main_street_number', $acf_user_id);
$val_st     = get_field('main_street', $acf_user_id);
$val_city   = get_field('main_city', $acf_user_id);
$val_postal = get_field('main_postal', $acf_user_id);
$val_count  = get_field('main_country', $acf_user_id);

get_header();
?>

<main id="primary" class="site-main">
	<section class="ispark-account">
		<div class="ispark-account__container">
			<h1 class="ispark-account__title"><?php echo esc_html($txt_title); ?></h1>

			<?php if ($message_success) : ?>
				<div class="ispark-message-success">
					<?php echo esc_html($message_success); ?>
				</div>
			<?php endif; ?>
			<?php if ($message_error) : ?>
				<div class="ispark-message-error">
					<?php echo esc_html($message_error); ?>
				</div>
			<?php endif; ?>

			<form class="ispark-account__form" method="post" action="">
				<?php wp_nonce_field('ispark_update_account', 'ispark_account_nonce'); ?>

				<div class="ispark-account__section">
					<div class="ispark-account__fields">

						<div class="ispark-account__field">
							<label class="screen-reader-text" for="ispark-account-fullname"><?php echo esc_html($txt_name); ?></label>
							<input id="ispark-account-fullname" name="fullname" type="text"
								placeholder="<?php echo esc_attr($txt_name); ?>"
								value="<?php echo esc_attr($display_fullname); ?>" required>
						</div>

						<div class="ispark-account__field">
							<label class="screen-reader-text" for="ispark-account-email"><?php echo esc_html($txt_email); ?></label>
							<input id="ispark-account-email" name="email" type="email"
								placeholder="<?php echo esc_attr($txt_email); ?>"
								value="<?php echo esc_attr($current_user->user_email); ?>" required>
						</div>

						<div class="ispark-account__passwords">
							<div class="ispark-account__field">
								<label class="screen-reader-text" for="ispark-account-password-current"><?php echo esc_html($txt_pass_cur); ?></label>
								<input id="ispark-account-password-current" name="password_current" type="password"
									placeholder="<?php echo esc_attr($txt_pass_cur); ?>">
							</div>

							<div class="ispark-account__field">
								<label class="screen-reader-text" for="ispark-account-password-new"><?php echo esc_html($txt_pass_new); ?></label>
								<input id="ispark-account-password-new" name="password_new" type="password"
									placeholder="<?php echo esc_attr($txt_pass_new); ?>">
							</div>
						</div>

						<a class="ispark-account__forgot" href="<?php echo esc_url($ispark_lostpass_url); ?>"><?php echo esc_html($txt_forgot); ?></a>
					</div>

					<button class="ispark-account__btn is-small" type="submit" name="save_info"><?php echo esc_html($txt_btn_info); ?></button>
				</div>

				<div class="ispark-account__section is-addresses">
					<h2 class="ispark-account__subtitle"><?php echo esc_html($txt_sub_addr); ?></h2>

					<div class="ispark-account__address-block">
						<h3 class="ispark-account__block-title"><?php echo esc_html($txt_blk_addr); ?></h3>
						<div class="ispark-account__address-grid">

							<div class="ispark-account__field">
								<label class="screen-reader-text" for="ispark-main-street-number"><?php echo esc_html($txt_st_nb); ?></label>
								<input id="ispark-main-street-number" name="main_street_number" type="text"
									placeholder="<?php echo esc_attr($txt_st_nb); ?>"
									value="<?php echo esc_attr($val_st_nb); ?>">
							</div>

							<div class="ispark-account__field">
								<label class="screen-reader-text" for="ispark-main-street"><?php echo esc_html($txt_st); ?></label>
								<input id="ispark-main-street" name="main_street" type="text"
									placeholder="<?php echo esc_attr($txt_st); ?>"
									value="<?php echo esc_attr($val_st); ?>">
							</div>

							<div class="ispark-account__field">
								<label class="screen-reader-text" for="ispark-main-city"><?php echo esc_html($txt_city); ?></label>
								<input id="ispark-main-city" name="main_city" type="text"
									placeholder="<?php echo esc_attr($txt_city); ?>"
									value="<?php echo esc_attr($val_city); ?>">
							</div>

							<div class="ispark-account__field">
								<label class="screen-reader-text" for="ispark-main-postal"><?php echo esc_html($txt_postal); ?></label>
								<input id="ispark-main-postal" name="main_postal" type="text"
									placeholder="<?php echo esc_attr($txt_postal); ?>"
									value="<?php echo esc_attr($val_postal); ?>">
							</div>

							<div class="ispark-account__field">
								<label class="screen-reader-text" for="ispark-main-country"><?php echo esc_html($txt_country); ?></label>
								<input id="ispark-main-country" name="main_country" type="text"
									placeholder="<?php echo esc_attr($txt_country); ?>"
									value="<?php echo esc_attr($val_count); ?>">
							</div>
						</div>
					</div>

					<button class="ispark-account__btn is-small" type="submit" name="update_address"><?php echo esc_html($txt_btn_addr); ?></button>
				</div>

				<button class="ispark-account__btn is-primary" type="submit">
					<?php echo esc_html($txt_btn_save); ?>
				</button>

				<a class="ispark-account__btn is-logout" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">
					<?php echo esc_html($txt_logout); ?>
				</a>

				<a class="ispark-account__danger" href="<?php echo esc_url($ispark_delete_account_url); ?>">
					<?php echo esc_html($txt_del_acc); ?>
				</a>

			</form>
		</div>
	</section>
</main>

<?php get_footer(); ?>