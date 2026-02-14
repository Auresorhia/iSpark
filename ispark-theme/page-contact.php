<?php
/* Template Name: Page Contact */

// 1. TRAITEMENT PHP (ENVOI DU MAIL)
$feedback_msg = '';
$feedback_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_contact_form') {

	// A. Vérification Sécurité (Nonce)
	if (!isset($_POST['contact_nonce']) || !wp_verify_nonce($_POST['contact_nonce'], 'process_contact_form')) {
		$feedback_msg = 'Erreur de sécurité. Veuillez rafraîchir la page.';
		$feedback_class = 'ispark-auth__notice--error';
	} else {
		// B. Récupération & Nettoyage
		$name    = sanitize_text_field($_POST['name']);
		$phone   = sanitize_text_field($_POST['phone']);
		$email   = sanitize_email($_POST['email']);
		$message = sanitize_textarea_field($_POST['message']);
		$consent = isset($_POST['consent']); // Checkbox

		// C. Validation basique
		if (!$consent) {
			$feedback_msg = 'Veuillez accepter la politique de confidentialité.';
			$feedback_class = 'ispark-auth__notice--error';
		} elseif (empty($name) || empty($email) || empty($message)) {
			$feedback_msg = 'Veuillez remplir tous les champs obligatoires.';
			$feedback_class = 'ispark-auth__notice--error';
		} else {
			// D. Préparation de l'email
			$to = get_field('contact_email_to');
			if (!$to) {
				$to = get_option('admin_email'); // Fallback vers l'email admin
			}

			$subject = 'Nouveau message de ' . $name . ' (Site Web)';
			$headers = array('Content-Type: text/html; charset=UTF-8');
			$headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';

			$body  = "<h3>Nouveau contact depuis le site</h3>";
			$body .= "<p><strong>Nom :</strong> $name</p>";
			$body .= "<p><strong>Email :</strong> $email</p>";
			$body .= "<p><strong>Téléphone :</strong> $phone</p>";
			$body .= "<hr>";
			$body .= "<p><strong>Message :</strong><br>" . nl2br($message) . "</p>";

			// E. Envoi
			if (wp_mail($to, $subject, $body, $headers)) {
				$success_txt = get_field('msg_success') ?: 'Message envoyé avec succès.';
				$feedback_msg = $success_txt;
				$feedback_class = 'ispark-auth__notice--success';
				// On vide les champs pour l'affichage
				$name = $phone = $email = $message = '';
			} else {
				$error_txt = get_field('msg_error') ?: 'Erreur lors de l’envoi. Réessayez plus tard.';
				$feedback_msg = $error_txt;
				$feedback_class = 'ispark-auth__notice--error';
			}
		}
	}
}

get_header();

// 2. RÉCUPÉRATION DES CHAMPS ACF
$title       = get_field('contact_title') ?: 'Nous contacter';
$intro       = get_field('contact_intro');

$lbl_name    = get_field('label_name') ?: 'Nom';
$ph_name     = get_field('placeholder_name') ?: 'Nom';

$lbl_phone   = get_field('label_phone') ?: 'Téléphone';
$ph_phone    = get_field('placeholder_phone') ?: 'Téléphone';

$lbl_email   = get_field('label_email') ?: 'Adresse mail';
$ph_email    = get_field('placeholder_email') ?: 'Adresse mail';

$lbl_msg     = get_field('label_message') ?: 'Message';
$ph_msg      = get_field('placeholder_message') ?: 'Message';

$txt_consent = get_field('consent_text') ?: 'Je confirme avoir pris connaissance de la politique de confidentialité.';
$btn_submit  = get_field('label_submit') ?: 'Envoyer';
?>

<main id="primary" class="site-main">
	<section class="ispark-auth">

		<h1 class="ispark-auth__title"><?php echo esc_html($title); ?></h1>

		<?php if ($intro): ?>
			<p class="ispark-auth__subtitle" style="text-align:center; margin-bottom:20px;">
				<?php echo nl2br(esc_html($intro)); ?>
			</p>
		<?php endif; ?>

		<?php if ($feedback_msg) : ?>
			<p class="ispark-auth__notice <?php echo esc_attr($feedback_class); ?>">
				<?php echo esc_html($feedback_msg); ?>
			</p>
		<?php endif; ?>

		<form class="ispark-auth__form" method="post" action="">
			<?php wp_nonce_field('process_contact_form', 'contact_nonce'); ?>
			<input type="hidden" name="action" value="send_contact_form">

			<label class="screen-reader-text" for="ispark-contact-name"><?php echo esc_html($lbl_name); ?></label>
			<input id="ispark-contact-name" name="name" type="text"
				placeholder="<?php echo esc_attr($ph_name); ?>"
				value="<?php echo isset($name) ? esc_attr($name) : ''; ?>"
				autocomplete="name" required>

			<label class="screen-reader-text" for="ispark-contact-phone"><?php echo esc_html($lbl_phone); ?></label>
			<input id="ispark-contact-phone" name="phone" type="tel"
				placeholder="<?php echo esc_attr($ph_phone); ?>"
				value="<?php echo isset($phone) ? esc_attr($phone) : ''; ?>"
				autocomplete="tel">

			<label class="screen-reader-text" for="ispark-contact-email"><?php echo esc_html($lbl_email); ?></label>
			<input id="ispark-contact-email" name="email" type="email"
				placeholder="<?php echo esc_attr($ph_email); ?>"
				value="<?php echo isset($email) ? esc_attr($email) : ''; ?>"
				required>

			<label class="screen-reader-text" for="ispark-contact-message"><?php echo esc_html($lbl_msg); ?></label>
			<textarea id="ispark-contact-message" name="message"
				placeholder="<?php echo esc_attr($ph_msg); ?>"
				required><?php echo isset($message) ? esc_textarea($message) : ''; ?></textarea>

			<label class="ispark-auth__consent">
				<input type="checkbox" name="consent" value="1" required>
				<span><?php echo wp_kses_post($txt_consent); ?></span>
			</label>

			<button class="ispark-auth__submit" type="submit"><?php echo esc_html($btn_submit); ?></button>
		</form>

		<?php
		// Contenu de l'éditeur WordPress classique (si utilisé en bas de page)
		if (have_posts()) :
			while (have_posts()) : the_post();
		?>
				<div class="ispark-page-content" style="margin-top:40px;">
					<?php the_content(); ?>
				</div>
		<?php
			endwhile;
		endif;
		?>
	</section>
</main>

<?php get_footer(); ?>