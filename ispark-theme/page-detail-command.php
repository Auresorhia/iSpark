<?php /* Template Name: Page Detail de la commande */ ?>

<?php
get_header();

// ==============================================================================
// 1. RÉCUPÉRATION DES TEXTES DE L'INTERFACE (ACF sur cette page)
// ==============================================================================

// Messages & Alertes
$msg_login      = get_field('msg_login_required') ?: 'Connectez-vous';
$btn_login_txt  = get_field('btn_go_login') ?: 'Aller à la page de connexion';
$msg_not_found  = get_field('msg_not_found') ?: 'Commande introuvable.';
$msg_no_access  = get_field('msg_no_access') ?: 'Vous n’avez pas accès à cette commande.';

// En-tête
$lbl_order_num  = get_field('label_order_number') ?: 'Numéro de commande :';
$lbl_order_date = get_field('label_order_date') ?: 'Date de commande';
$btn_track      = get_field('btn_track_package') ?: 'Suivre le colis';

// Actions Produits
$btn_return     = get_field('btn_return') ?: 'Effectuer un retour';
$btn_buy_again  = get_field('btn_buy_again') ?: 'Acheter à nouveau';

// Adresses & Paiement
$ti_deliv       = get_field('title_delivery_addr') ?: 'Adresse de livraison';
$ti_bill        = get_field('title_billing_addr') ?: 'Adresse de facturation';
$ti_pay         = get_field('title_payment_method') ?: 'Mode de paiement';
$txt_pay        = get_field('text_payment_method') ?: 'Carte Bancaire / Sécurisé';

// Totaux & Footer
$btn_invoice    = get_field('btn_download_invoice') ?: 'Télécharger la facture';
$lbl_ship       = get_field('label_shipping') ?: 'Livraison :';
$lbl_subtotal   = get_field('label_subtotal') ?: 'Sous-total :';
$lbl_total      = get_field('label_total') ?: 'Total :';
$info_tax       = get_field('info_tax') ?: 'TVA comprise';
$help_start     = get_field('help_text_start') ?: 'En cas de problème avec la commande, nous contacter';
$help_link      = get_field('help_link_text') ?: 'ici';


// ==============================================================================
// 2. LOGIQUE TECHNIQUE (URLS & SÉCURITÉ)
// ==============================================================================

// URL Page Login dynamique
$login_page = get_pages([
    'meta_key'   => '_wp_page_template',
    'meta_value' => 'page-login.php',
    'number'     => 1,
]);
$login_url = (!empty($login_page)) ? get_permalink($login_page[0]->ID) : wp_login_url();

// URL Page Contact dynamique
$contact_page = get_pages([
    'meta_key'   => '_wp_page_template',
    'meta_value' => 'page-contact.php',
    'number'     => 1,
]);
$contact_url = (!empty($contact_page)) ? get_permalink($contact_page[0]->ID) : home_url('/contact/');

// Vérification de l'ID Commande dans l'URL
$command_id = isset($_GET['command_id']) ? absint($_GET['command_id']) : 0;
$order_post = ($command_id) ? get_post($command_id) : null;

// Vérifications de sécurité
$is_valid_order = ($order_post && $order_post->post_type === 'commande');
$is_owner = false;

if ($is_valid_order && is_user_logged_in()) {
    $is_owner = ((int) $order_post->post_author === (int) get_current_user_id());
}

// Extraction du numéro de commande propre (ex: #20231010-154 -> 20231010154)
$order_title = $is_valid_order ? (string) get_the_title($command_id) : '';
$command_number = '';
if ($order_title && preg_match('/#(\d{8}-\d{6})/', $order_title, $m)) {
    $command_number = str_replace('-', '', $m[1]);
}
if ($command_number === '' && $command_id) {
    $command_number = (string) $command_id;
}

// Formatage Date
$command_date = '';
if ($is_valid_order && ! empty($order_post->post_date)) {
    $command_date = date_i18n('D. d/m/Y', strtotime($order_post->post_date));
}

// ==============================================================================
// 3. RÉCUPÉRATION DES DONNÉES COMMANDE (ACF sur la commande ID)
// ==============================================================================
$status = '';
$client_name = '';
$address_complete = '';
$cart_json = '';
$total_amount = 0.0;

if ($is_valid_order && $is_owner) {
    // On cible l'ID de la commande ($command_id) pour ces champs là
    $status           = get_field('cmd_statut', $command_id) ?: get_post_meta($command_id, 'cmd_statut', true);
    $client_name      = get_field('cmd_client_nom', $command_id) ?: get_post_meta($command_id, 'cmd_client_nom', true);

    // Adresse : On utilise le champ unique sauvegardé
    $address_complete = get_field('cmd_client_adresse', $command_id) ?: get_post_meta($command_id, 'cmd_client_adresse', true);

    $cart_json        = get_field('cmd_panier_json', $command_id) ?: get_post_meta($command_id, 'cmd_panier_json', true);
    $total_amount     = (float) (get_field('cmd_total', $command_id) ?: get_post_meta($command_id, 'cmd_total', true));
}

if (empty($status)) $status = 'En attente';

// Décodage du Panier JSON
$cart_items = [];
if ($cart_json !== '') {
    $decoded = json_decode($cart_json, true);
    if (is_array($decoded)) $cart_items = $decoded;
}

// Calculs financiers
$shipping_amount = 1.49; // Tu pourras aussi le rendre dynamique plus tard si stocké dans la commande
$subtotal_amount = max(0, $total_amount - $shipping_amount);

// Helper format monétaire
$format_eur = static function ($amount) {
    if (! is_numeric($amount)) return '';
    return number_format((float) $amount, 2, ',', ' ') . ' €';
};

// Découpage adresse pour affichage ligne par ligne
$address_lines = [];
if ($address_complete !== '') {
    $address_lines = preg_split("/\r\n|\r|\n/", trim($address_complete));
    if (! is_array($address_lines)) $address_lines = [];
}
?>

<main id="primary" class="site-main">
    <section class="ispark-page ispark-command-detail">

        <?php if (! is_user_logged_in()) : ?>
            <div class="ispark-command-detail__notice">
                <p><?php echo esc_html($msg_login); ?></p>
                <a href="<?php echo esc_url($login_url); ?>"><?php echo esc_html($btn_login_txt); ?></a>
            </div>

        <?php elseif (! $command_id || ! $is_valid_order) : ?>
            <div class="ispark-command-detail__notice">
                <p><?php echo esc_html($msg_not_found); ?></p>
            </div>

        <?php elseif (! $is_owner) : ?>
            <div class="ispark-command-detail__notice">
                <p><?php echo esc_html($msg_no_access); ?></p>
            </div>

        <?php else : ?>

            <header class="ispark-command-detail__header">
                <h1 class="ispark-command-detail__title">
                    <?php echo esc_html($lbl_order_num); ?><br>
                    <span class="ispark-command-detail__number"><?php echo esc_html($command_number); ?></span>
                </h1>

                <div class="ispark-command-detail__meta">
                    <div class="ispark-command-detail__meta-block">
                        <div class="ispark-command-detail__meta-label"><?php echo esc_html($lbl_order_date); ?></div>
                        <div class="ispark-command-detail__meta-value"><?php echo esc_html($command_date); ?></div>
                    </div>
                    <div class="ispark-command-detail__meta-block">
                        <div class="ispark-command-detail__meta-label"><?php echo esc_html($status); ?></div>
                        <a class="ispark-command-detail__meta-link" href="#"><?php echo esc_html($btn_track); ?></a>
                    </div>
                </div>
            </header>

            <div class="ispark-command-detail__products">
                <?php foreach ($cart_items as $item) : ?>
                    <?php
                    $image = isset($item['image']) ? (string) $item['image'] : '';
                    $title_product = isset($item['title']) ? (string) $item['title'] : '';

                    // Gestion quantité
                    $qty = 1;
                    if (isset($item['qty'])) $qty = (int)$item['qty'];
                    elseif (isset($item['quantity'])) $qty = (int)$item['quantity'];

                    $price = isset($item['price']) ? (float) $item['price'] : 0;
                    ?>
                    <div class="ispark-command-detail__product-card">
                        <?php if ($image) : ?>
                            <img class="ispark-command-detail__product-image" src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($title_product); ?>">
                        <?php endif; ?>
                        <div class="ispark-command-detail__product-info">
                            <div class="ispark-command-detail__product-title"><?php echo esc_html($title_product); ?></div>
                            <div class="ispark-command-detail__product-bottom">
                                <div class="ispark-command-detail__product-price"><?php echo esc_html($format_eur($price)); ?></div>
                                <div class="ispark-command-detail__product-qty">x<?php echo esc_html((string) $qty); ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="ispark-command-detail__actions">
                    <a class="ispark-command-detail__action" href="#"><?php echo esc_html($btn_return); ?></a>
                    <a class="ispark-command-detail__action" href="<?php echo esc_url(home_url('/produits/')); ?>"><?php echo esc_html($btn_buy_again); ?></a>
                </div>
            </div>

            <div class="ispark-command-detail__grid">

                <div class="ispark-command-detail__block">
                    <div class="ispark-command-detail__block-title"><?php echo esc_html($ti_deliv); ?></div>
                    <div class="ispark-command-detail__block-text">
                        <?php if ($client_name) : ?>
                            <div><?php echo esc_html($client_name); ?></div>
                        <?php endif; ?>
                        <?php foreach ($address_lines as $line) : ?>
                            <div><?php echo esc_html($line); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="ispark-command-detail__block">
                    <div class="ispark-command-detail__block-title"><?php echo esc_html($ti_bill); ?></div>
                    <div class="ispark-command-detail__block-text">
                        <?php if ($client_name) : ?>
                            <div><?php echo esc_html($client_name); ?></div>
                        <?php endif; ?>
                        <?php foreach ($address_lines as $line) : ?>
                            <div><?php echo esc_html($line); ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="ispark-command-detail__block">
                    <div class="ispark-command-detail__block-title"><?php echo esc_html($ti_pay); ?></div>
                    <div class="ispark-command-detail__block-text"><?php echo esc_html($txt_pay); ?></div>
                </div>

                <div class="ispark-command-detail__block ispark-command-detail__block--totals">
                    <a class="ispark-command-detail__invoice" href="#"><?php echo esc_html($btn_invoice); ?></a>
                    <div class="ispark-command-detail__totals">
                        <div class="ispark-command-detail__total-row">
                            <span><?php echo esc_html($lbl_ship); ?></span>
                            <span><?php echo esc_html($format_eur($shipping_amount)); ?></span>
                        </div>
                        <div class="ispark-command-detail__total-row">
                            <span><?php echo esc_html($lbl_subtotal); ?></span>
                            <span><?php echo esc_html($format_eur($subtotal_amount)); ?></span>
                        </div>
                        <div class="ispark-command-detail__total-row ispark-command-detail__total-row--strong">
                            <span><?php echo esc_html($lbl_total); ?></span>
                            <span><?php echo esc_html($format_eur($total_amount)); ?></span>
                        </div>
                        <div class="ispark-command-detail__tax"><?php echo esc_html($info_tax); ?></div>
                    </div>
                </div>
            </div>

            <div class="ispark-command-detail__help">
                <?php echo esc_html($help_start); ?>
                <a href="<?php echo esc_url($contact_url); ?>"><?php echo esc_html($help_link); ?></a>.
            </div>

        <?php endif; ?>
    </section>
</main>

<?php get_footer(); ?>