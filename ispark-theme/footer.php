<?php

/**
 * The template for displaying the footer
 *
 * @package ispark-theme
 */

// 1. Récupération de l'ID de la page d'accueil (là où sont stockés les champs ACF)
$home_id = get_option('page_on_front');

// 2. Récupération des champs ACF
$title_col1 = get_field('footer_title_col1', $home_id) ?: 'INFORMATIONS';
$title_col2 = get_field('footer_title_col2', $home_id) ?: 'CONTACT';
$email      = get_field('footer_contact_email', $home_id) ?: 'shinecare.france@gmail.com';
$title_col3 = get_field('footer_title_col3', $home_id) ?: 'PARTENAIRES LIVRAISONS';

// Images Partenaires
$logo_part1 = get_field('footer_partner_1', $home_id);
$logo_part2 = get_field('footer_partner_2', $home_id);

// Réseaux sociaux & Copyright
$link_insta  = get_field('footer_social_insta', $home_id);
$link_tiktok = get_field('footer_social_tiktok', $home_id);
$copyright   = get_field('footer_copyright_text', $home_id) ?: '© ISpark';

?>

<footer id="colophon" class="site-footer">
	<div class="footer-container">

		<div class="footer-column">
			<h3 class="footer-title"><?php echo esc_html($title_col1); ?></h3>
			<nav class="footer-nav">
				<?php
				// On appelle le menu WordPress "Menu Footer"
				wp_nav_menu(array(
					'menu'           => 'Menu Footer', // Le nom exact donné dans l'admin
					'container'      => false,         // Pas de div autour
					'items_wrap'     => '%3$s',        // Juste les liens, pas de <ul>
					'fallback_cb'    => false,         // Si pas de menu, ne rien afficher
					'depth'          => 1,
				));
				?>
			</nav>
		</div>

		<div class="footer-column">
			<h3 class="footer-title"><?php echo esc_html($title_col2); ?></h3>
			<?php if ($email): ?>
				<p class="footer-contact">
					<a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
				</p>
			<?php endif; ?>
		</div>

		<div class="footer-column">
			<h3 class="footer-title"><?php echo esc_html($title_col3); ?></h3>
			<div class="footer-partners">
				<?php if ($logo_part1): ?>
					<img src="<?php echo esc_url($logo_part1); ?>" alt="Partenaire 1">
				<?php endif; ?>

				<?php if ($logo_part2): ?>
					<img src="<?php echo esc_url($logo_part2); ?>" alt="Partenaire 2">
				<?php endif; ?>
			</div>
		</div>

		<?php
		// On récupère les labels (textes)
		$label_1 = get_field('footer_label_1', $home_id) ?: 'Instagram';
		$label_2 = get_field('footer_label_2', $home_id) ?: 'Tiktok';
		?>

		<?php
		// 1. Récupération des textes via ACF
		// Le Préfixe (ex: © ISpark)
		$copy_prefix = get_field('footer_copyright_text', $home_id) ?: '© ISpark';

		// Le Suffixe (ex: — Tous droits réservés)
		$copy_suffix = get_field('footer_copyright_suffix', $home_id) ?: '— Tous droits réservés';

		// Les Labels Réseaux (Si tu as ajouté les champs optionnels dont on a parlé)
		$label_1 = get_field('footer_label_1', $home_id) ?: 'Instagram';
		$label_2 = get_field('footer_label_2', $home_id) ?: 'Tiktok';
		?>

		<div class="footer-bottom">
			<p class="copyright">
				<?php
				// On assemble : Préfixe + Année auto + Suffixe
				echo esc_html($copy_prefix) . ' ' . date('Y') . ' ' . esc_html($copy_suffix);
				?>
			</p>

			<div class="social-links">
				<?php if ($link_insta): ?>
					<a href="<?php echo esc_url($link_insta); ?>" target="_blank" rel="noopener noreferrer" class="social-tag">
						<?php echo esc_html($label_1); ?>
					</a>
				<?php endif; ?>

				<?php if ($link_tiktok): ?>
					<a href="<?php echo esc_url($link_tiktok); ?>" target="_blank" rel="noopener noreferrer" class="social-tag">
						<?php echo esc_html($label_2); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>

	</div>
</footer>

</div><?php wp_footer(); ?>

</body>

</html>