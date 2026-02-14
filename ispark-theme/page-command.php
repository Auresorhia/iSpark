<?php
/* Template Name: Page Commande */

get_header();

// 1. RÉCUPÉRATION DES CHAMPS ACF (Textes Interface)
$title          = get_field('orders_title') ?: 'Mes commandes';

// Cas Non connecté
$msg_not_logged = get_field('msg_not_logged') ?: 'Connectez-vous pour voir vos commandes';
$txt_login      = get_field('link_login_text') ?: 'Aller à la page de connexion';

// Cas Vide
$msg_no_orders  = get_field('msg_no_orders') ?: 'Vous n’avez pas encore de commande.';
$btn_shop       = get_field('btn_start_shopping') ?: 'Commencer mes achats'; // 🆕 Champ ajouté

// Carte Commande
$lbl_num        = get_field('label_order_number') ?: 'Commande n°';
$lbl_date       = get_field('label_order_date') ?: 'Commande effectuée le :';
$txt_details    = get_field('link_details_text') ?: 'Voir les détails';


// 2. URL DYNAMIQUE CONNEXION
$login_page = get_pages([
	'meta_key'   => '_wp_page_template',
	'meta_value' => 'page-login.php',
	'number'     => 1,
]);
$login_url = (!empty($login_page)) ? get_permalink($login_page[0]->ID) : wp_login_url();


// 3. URL DYNAMIQUE DÉTAIL COMMANDE
$detail_page = get_pages([
	'meta_key'   => '_wp_page_template',
	'meta_value' => 'page-detail-command.php',
	'number'     => 1,
]);
$detail_url = (!empty($detail_page)) ? get_permalink($detail_page[0]->ID) : home_url('/detail-command/');

?>

<main id="primary" class="site-main">
	<section class="ispark-page ispark-orders">

		<h1 class="page-title"><?php echo esc_html($title); ?></h1>

		<?php if (! is_user_logged_in()) : ?>
			<div class="ispark-orders__notice">
				<p><?php echo esc_html($msg_not_logged); ?></p>
				<a href="<?php echo esc_url($login_url); ?>" class="ispark-btn is-primary">
					<?php echo esc_html($txt_login); ?>
				</a>
			</div>

		<?php else : ?>
			<?php
			$current_user_id = get_current_user_id();

			// Requête pour récupérer les commandes de l'utilisateur
			$orders_query = new WP_Query([
				'post_type'      => 'commande',
				'post_status'    => 'publish',
				'author'         => $current_user_id,
				'posts_per_page' => -1,        // Toutes les commandes
				'orderby'        => 'date',
				'order'          => 'DESC',    // Les plus récentes en premier
			]);
			?>

			<?php if (! $orders_query->have_posts()) : ?>
				<div class="ispark-orders__empty">
					<p><?php echo esc_html($msg_no_orders); ?></p>
					<a href="<?php echo home_url('/produits/'); ?>" class="ispark-btn is-secondary">
						<?php echo esc_html($btn_shop); ?>
					</a>
				</div>

			<?php else : ?>
				<div class="ispark-orders__list">
					<?php while ($orders_query->have_posts()) : $orders_query->the_post(); ?>
						<?php
						$order_id = get_the_ID();
						$order_title = get_the_title();

						// 1. Extraction du numéro de commande (#123456)
						$command_number = '';
						if (preg_match('/#(\d{8}-\d{6})/', $order_title, $m)) {
							$command_number = str_replace('-', '', $m[1]);
						}
						if ($command_number === '') {
							$command_number = (string) $order_id; // Fallback sur l'ID
						}

						// 2. Date formatée
						$command_date = get_the_date('j F Y');

						// 3. Récupération du contenu du panier (JSON)
						// On vérifie d'abord via ACF (prioritaire), sinon via post_meta standard
						$cart_json = get_field('cmd_panier_json', $order_id);
						if (!$cart_json) {
							$cart_json = get_post_meta($order_id, 'cmd_panier_json', true);
						}

						$cart_items = [];
						if ($cart_json) {
							$decoded = is_array($cart_json) ? $cart_json : json_decode($cart_json, true);
							if (is_array($decoded)) {
								$cart_items = $decoded;
							}
						}

						// On prend juste les 2 premiers produits pour l'aperçu
						$cart_preview_items = array_slice($cart_items, 0, 2);

						// Lien vers le détail (on passe l'ID dans l'URL)
						$details_link = add_query_arg('command_id', $order_id, $detail_url);
						?>

						<article class="ispark-orders__item">
							<div class="ispark-orders__row">

								<div class="ispark-orders__products">
									<?php foreach ($cart_preview_items as $item) : ?>
										<?php
										$image = isset($item['image']) ? $item['image'] : '';
										$title_product = isset($item['title']) ? $item['title'] : '';
										?>
										<div class="ispark-orders__product">
											<?php if ($image) : ?>
												<img class="ispark-orders__product-image" src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($title_product); ?>">
											<?php else: ?>
												<div class="ispark-orders__product-placeholder"></div>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>

								</div>

								<div class="ispark-orders__info">
									<div class="ispark-orders__number">
										<?php echo esc_html($lbl_num . ' ' . $command_number); ?>
									</div>

									<div class="ispark-orders__date">
										<?php echo esc_html($lbl_date . ' ' . $command_date); ?>
									</div>

									<a class="ispark-orders__details" href="<?php echo esc_url($details_link); ?>">
										<?php echo esc_html($txt_details); ?> →
									</a>
								</div>

							</div>
						</article>

					<?php endwhile; ?>
				</div>
			<?php endif; ?>

			<?php wp_reset_postdata(); ?>
		<?php endif; ?>

	</section>
</main>

<?php get_footer(); ?>