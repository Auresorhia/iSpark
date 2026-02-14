<?php
/* Template Name: Page Validation */

// 1. SÉCURITÉ
if (!is_user_logged_in()) {
    wp_redirect(home_url('/login?redirect_to=' . urlencode(get_permalink())));
    exit;
}

// 2. TRAITEMENT PHP (Moteur de commande)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'place_order') {

    // Sécurité
    if (!isset($_POST['checkout_nonce']) || !wp_verify_nonce($_POST['checkout_nonce'], 'process_checkout')) {
        wp_die('Erreur de sécurité.');
    }

    // Panier
    $cart_json = isset($_POST['cart_data']) ? stripslashes($_POST['cart_data']) : '';
    $cart_items = json_decode($cart_json, true);

    if (empty($cart_items) || !is_array($cart_items)) {
        wp_redirect(home_url('/panier?error=empty_cart'));
        exit;
    }

    // Calculs
    $calculated_total = 0;
    foreach ($cart_items as $item) {
        $price = isset($item['price']) ? floatval($item['price']) : 0;
        $qty = 1;
        if (isset($item['qty'])) {
            $qty = intval($item['qty']);
        } elseif (isset($item['quantity'])) {
            $qty = intval($item['quantity']);
        }
        $calculated_total += ($price * $qty);
    }
    $shipping_cost = 1.49;
    $final_total = $calculated_total + $shipping_cost;

    // Données Client
    $current_user = wp_get_current_user();
    $delivery_address = '';

    $street_number = isset($_POST['main_street_number']) ? sanitize_text_field($_POST['main_street_number']) : '';
    $street_name   = isset($_POST['main_street']) ? sanitize_text_field($_POST['main_street']) : '';
    $postal        = isset($_POST['main_postal']) ? sanitize_text_field($_POST['main_postal']) : '';
    $city          = isset($_POST['main_city']) ? sanitize_text_field($_POST['main_city']) : '';
    $country       = isset($_POST['main_country']) ? sanitize_text_field($_POST['main_country']) : '';

    $address_parts = [];
    $line1 = trim(trim($street_number) . ' ' . trim($street_name));
    if (!empty($line1)) $address_parts[] = $line1;
    $line2 = trim(trim($postal) . ' ' . trim($city));
    if (!empty($line2)) $address_parts[] = $line2;
    if (!empty($country)) $address_parts[] = trim($country);

    if (!empty($address_parts)) {
        $delivery_address = implode("\n", $address_parts);
    } else {
        $delivery_address = isset($_POST['address']) ? sanitize_textarea_field($_POST['address']) : '';
    }

    if (empty($delivery_address)) {
        $delivery_address = get_user_meta($current_user->ID, 'adresse_livraison', true);
        $delivery_address = $delivery_address ? sanitize_textarea_field($delivery_address) : '';
    }

    $client_phone     = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    if (empty($client_phone)) {
        $client_phone = get_user_meta($current_user->ID, 'telephone', true);
        $client_phone = $client_phone ? sanitize_text_field($client_phone) : '';
    }

    if (empty($delivery_address) || empty($client_phone)) {
        wp_die('Erreur : L\'adresse et le téléphone sont obligatoires.');
    }

    // Création Commande
    $order_data = array(
        'post_title'    => 'Commande #' . uniqid(),
        'post_type'     => 'commande',
        'post_status'   => 'publish',
        'post_author'   => $current_user->ID,
    );

    $order_id = wp_insert_post($order_data);

    if ($order_id) {
        $order_ref = '#' . date('Ymd') . '-' . $order_id;
        wp_update_post(['ID' => $order_id, 'post_title' => $order_ref]);

        update_field('cmd_panier_json', $cart_json, $order_id);
        update_field('cmd_total', $final_total, $order_id);
        update_field('cmd_client_id', $current_user->ID, $order_id);
        update_field('cmd_client_nom', $current_user->display_name, $order_id);
        update_field('cmd_client_adresse', $delivery_address, $order_id);
        update_field('cmd_client_phone', $client_phone, $order_id);
        update_field('cmd_livraison', $shipping_cost, $order_id);
        update_field('cmd_statut', 'En attente', $order_id);

        // Mise à jour User
        update_user_meta($current_user->ID, 'adresse_livraison', $delivery_address);
        update_user_meta($current_user->ID, 'telephone', $client_phone);

        // Redirection Succès
        wp_redirect(add_query_arg(['success' => '1', 'order_id' => $order_id], get_permalink()));
        exit;
    }
}

get_header();

// 3. PRÉPARATION AFFICHAGE
$current_user = wp_get_current_user();
$user_id = $current_user->ID;

// A. Récupération Adresse
$saved_address = get_user_meta($user_id, 'adresse_livraison', true);
$saved_phone   = get_user_meta($user_id, 'telephone', true);

// B. Fallback sur ACF User si vide
if (empty($saved_address)) {
    $acf_user_id = 'user_' . $user_id;
    $st_nb  = get_field('main_street_number', $acf_user_id);
    $st     = get_field('main_street', $acf_user_id);
    $city   = get_field('main_city', $acf_user_id);
    $postal = get_field('main_postal', $acf_user_id);
    $count  = get_field('main_country', $acf_user_id);

    if ($st || $city) {
        $parts = [];
        if ($st_nb || $st) $parts[] = trim("$st_nb $st");
        if ($postal || $city) $parts[] = trim("$postal $city");
        if ($count) $parts[] = $count;
        $saved_address = implode("\n", $parts);
    }
}

// Textes ACF
$step1_label = get_field('step_1_label') ?: 'Adresse';
$step2_label = get_field('step_2_label') ?: 'Paiement';
$step3_label = get_field('step_3_label') ?: 'Validation';
$title_addr  = get_field('title_address') ?: 'Adresse';
$is_success  = isset($_GET['success']) && $_GET['success'] == '1';
?>

<main id="primary" class="site-main checkout-page">

    <div class="checkout-steps">
        <div class="step-line"></div>
        <div class="step active" id="step-indic-1"><span>1</span> <?php echo esc_html($step1_label); ?></div>
        <div class="step" id="step-indic-2"><span>2</span> <?php echo esc_html($step2_label); ?></div>
        <div class="step" id="step-indic-3"><span>3</span> <?php echo esc_html($step3_label); ?></div>
    </div>

    <?php if (!$is_success): ?>

        <form id="checkout-form" method="post" action="">
            <?php wp_nonce_field('process_checkout', 'checkout_nonce'); ?>
            <input type="hidden" name="action" value="place_order">
            <input type="hidden" name="cart_data" id="hidden-cart-data">

            <?php
            $sub_delivery   = get_field('subtitle_delivery') ?: 'Adresse de livraison';
            $btn_edit       = get_field('btn_edit') ?: 'Modifier';
            $lbl_name       = get_field('label_fullname') ?: 'Nom complet';
            $lbl_addr       = get_field('label_address') ?: 'Adresse postale';
            $btn_save       = get_field('btn_save_local') ?: 'Enregistrer';
            $lbl_phone      = get_field('label_phone') ?: 'Téléphone';
            $ph_phone       = get_field('placeholder_phone') ?: 'Numéro de téléphone (ex: 06...)';
            $err_phone      = get_field('msg_error_phone') ?: 'Numéro de téléphone invalide.';
            $sub_billing    = get_field('subtitle_billing') ?: 'Adresse de facturation';
            $txt_same       = get_field('text_same_address') ?: 'Identique à l’adresse de livraison';
            $ph_bill_name   = get_field('placeholder_billing_name') ?: 'Nom ou Entreprise';
            $btn_next       = get_field('btn_next_step') ?: 'Continuer';
            ?>

            <section id="step-1-address" class="checkout-section active">
                <h1 class="checkout-title"><?php echo esc_html($title_addr); ?></h1>

                <div id="address-form-container">
                    <div class="checkout-card" id="card-delivery">
                        <div class="card-header">
                            <h2><?php echo esc_html($sub_delivery); ?></h2>
                            <button type="button" class="btn-modify" id="btn-edit-address"><?php echo esc_html($btn_edit); ?></button>
                        </div>
                        <div class="card-body">
                            <div id="address-static-view">
                                <div class="address-display">
                                    <strong><?php echo esc_html($current_user->display_name); ?></strong><br>
                                    <?php echo $saved_address ? nl2br(esc_html($saved_address)) : '<em class="checkout-muted">...</em>'; ?>
                                </div>
                            </div>
                            <div id="address-edit-view" class="is-hidden">
                                <div class="form-group">
                                    <label for="input-fullname"><?php echo esc_html($lbl_name); ?></label>
                                    <input type="text" name="fullname" id="input-fullname" value="<?php echo esc_attr($current_user->display_name); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="input-address"><?php echo esc_html($lbl_addr); ?></label>
                                    <textarea name="address" id="input-address" rows="3"><?php echo esc_textarea($saved_address); ?></textarea>
                                </div>
                                <button type="button" id="btn-save-local" class="btn-save-small"><?php echo esc_html($btn_save); ?></button>
                            </div>
                            <div class="form-group phone-group checkout-phone-group">
                                <label for="input-phone"><?php echo esc_html($lbl_phone); ?></label>
                                <input type="tel" name="phone" id="input-phone" placeholder="<?php echo esc_attr($ph_phone); ?>" value="<?php echo esc_attr($saved_phone); ?>" <?php echo $saved_phone ? 'disabled' : ''; ?> required>
                                <div id="phone-error" class="error-msg is-hidden"><?php echo esc_html($err_phone); ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="checkout-card" id="card-billing">
                        <div class="card-header">
                            <h2><?php echo esc_html($sub_billing); ?></h2>
                            <button type="button" class="btn-modify" id="btn-edit-billing"><?php echo esc_html($btn_edit); ?></button>
                        </div>
                        <div class="card-body">
                            <div id="billing-static-view">
                                <p class="same-address-text" id="billing-text-display"><?php echo esc_html($txt_same); ?></p>
                            </div>
                            <div id="billing-edit-view" class="is-hidden">
                                <label class="checkout-same-address-label">
                                    <input type="checkbox" id="cb-same-address" checked>
                                    <span class="checkout-same-address-text"><?php echo esc_html($txt_same); ?></span>
                                </label>
                                <div id="billing-manual-fields" class="is-hidden">
                                    <div class="form-group">
                                        <label for="input-billing-name"><?php echo esc_html($lbl_name); ?></label>
                                        <input type="text" name="billing_fullname" id="input-billing-name" placeholder="<?php echo esc_attr($ph_bill_name); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label for="input-billing-address"><?php echo esc_html($lbl_addr); ?></label>
                                        <textarea name="billing_address" id="input-billing-address" rows="3"></textarea>
                                    </div>
                                </div>
                                <button type="button" id="btn-save-billing" class="btn-save-small"><?php echo esc_html($btn_save); ?></button>
                            </div>
                        </div>
                    </div>

                    <button type="button" id="btn-next-step" class="btn-primary btn-next"><?php echo esc_html($btn_next); ?></button>
                </div>
            </section>

            <?php
            $title_pay    = get_field('title_payment') ?: 'Validation';
            $lbl_ship     = get_field('label_shipping') ?: 'Livraison :';
            $lbl_total    = get_field('label_total') ?: 'Total :';
            $btn_pay      = get_field('btn_final_pay') ?: 'Payer';
            $btn_back     = get_field('btn_back') ?: 'Retour';
            $shipping_price = get_field('prix_livraison');
            if ($shipping_price === '' || $shipping_price === null) $shipping_price = 1.49;
            ?>

            <section id="step-2-payment" class="checkout-section is-hidden">
                <h1 class="checkout-title"><?php echo esc_html($title_pay); ?></h1>

                <button type="submit" class="btn-primary btn-pay checkout-pay-top">
                    <?php echo esc_html($btn_pay); ?>
                </button>

                <?php
                $delivery_title = get_field('delivery_box_title') ?: 'Date de livraison prévue';
                $delivery_date  = get_field('delivery_box_date');
                $delivery_method = get_field('delivery_box_method') ?: 'Livraison standard';
                $delivery_price = get_field('delivery_box_price');
                if ($delivery_price === '' || $delivery_price === null) $delivery_price = number_format((float)$shipping_price, 2, ',', ' ') . ' €';
                $recap_title = get_field('order_recap_title') ?: 'Récapitulatif de la commande';
                $shipping_section_title = get_field('shipping_section_title') ?: 'Livraison';
                $promo_placeholder = get_field('promo_placeholder') ?: 'Code promo';
                $tax_info = get_field('info_tax') ?: 'TVA comprise';
                ?>

                <div class="checkout-delivery-box">
                    <div class="checkout-delivery-title"><?php echo esc_html($delivery_title); ?></div>
                    <div class="checkout-delivery-meta">
                        <div><?php echo esc_html($delivery_date); ?></div>
                        <div><?php echo esc_html($delivery_method); ?></div>
                        <div><?php echo esc_html($delivery_price); ?></div>
                    </div>
                </div>

                <h2 class="checkout-section-title"><?php echo esc_html($recap_title); ?></h2>
                <div class="checkout-recap-box">
                    <div id="checkout-cart-list"></div>
                </div>

                <h2 class="checkout-section-title"><?php echo esc_html($shipping_section_title); ?></h2>
                <div class="checkout-shipping-grid">
                    <div class="checkout-card checkout-summary-card" id="checkout-delivery-summary">
                        <div class="card-header">
                            <h2><?php echo esc_html($sub_delivery); ?></h2>
                            <button type="button" class="btn-modify" id="btn-edit-address-step2"><?php echo esc_html($btn_edit); ?></button>
                        </div>
                        <div class="card-body">
                            <div class="address-display">
                                <strong><?php echo esc_html($current_user->display_name); ?></strong><br>
                                <?php echo $saved_address ? nl2br(esc_html($saved_address)) : '<em class="checkout-muted">...</em>'; ?>
                            </div>
                            <div class="form-group phone-group checkout-phone-group">
                                <label for="input-phone-step2"><?php echo esc_html($lbl_phone); ?></label>
                                <input type="tel" id="input-phone-step2" value="<?php echo esc_attr($saved_phone); ?>" placeholder="<?php echo esc_attr($ph_phone); ?>" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="checkout-card checkout-summary-card" id="checkout-billing-summary">
                        <div class="card-header">
                            <h2><?php echo esc_html($sub_billing); ?></h2>
                            <button type="button" class="btn-modify" id="btn-edit-billing-step2"><?php echo esc_html($btn_edit); ?></button>
                        </div>
                        <div class="card-body">
                            <p class="same-address-text"><?php echo esc_html($txt_same); ?></p>
                        </div>
                    </div>
                </div>

                <div class="checkout-bottom-grid">
                    <div class="checkout-promo">
                        <input type="text" id="promo-code-input" placeholder="<?php echo esc_attr($promo_placeholder); ?>">
                    </div>
                    <div class="checkout-bottom-totals">
                        <div class="checkout-bottom-row">
                            <span><?php echo esc_html($lbl_ship); ?></span>
                            <span><?php echo number_format((float)$shipping_price, 2, ',', ' '); ?> €</span>
                        </div>
                        <div class="checkout-bottom-row">
                            <span><?php echo esc_html(get_field('label_subtotal') ?: 'Sous-total :'); ?></span>
                            <span id="checkout-subtotal-amount"></span>
                        </div>
                        <div class="checkout-bottom-row checkout-bottom-total">
                            <span><?php echo esc_html($lbl_total); ?></span>
                            <span id="checkout-total-amount-bottom"></span>
                        </div>
                        <div class="checkout-tax-info"><?php echo esc_html($tax_info); ?></div>
                    </div>
                </div>

                <button type="submit" id="btn-final-pay" class="btn-primary btn-pay">
                    <?php echo esc_html($btn_pay); ?>
                </button>

                <button type="button" class="btn-link" id="btn-back-to-address">
                    <?php echo esc_html($btn_back); ?>
                </button>
            </section>

        </form> <?php endif; ?>

    <?php if ($is_success): ?>
        <?php
        $title_success = get_field('title_success') ?: 'Commande passée.';
        $btn_view      = get_field('btn_view_order') ?: 'Voir ma commande';
        ?>
        <section id="step-3-success" class="checkout-section u-text-center active">
            <div class="success-container">
                <div class="success-seal">
                    <div class="success-check"></div>
                </div>
                <h1><?php echo esc_html($title_success); ?></h1>
                <a href="<?php echo home_url('/command'); ?>" class="btn-primary btn-success-link">
                    <?php echo esc_html($btn_view); ?>
                </a>
            </div>
        </section>
    <?php endif; ?>

</main>

<?php get_footer(); ?>