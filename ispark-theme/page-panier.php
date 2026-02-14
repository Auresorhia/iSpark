<?php
/* Template Name: Page Panier */

get_header();

// 1. RÉCUPÉRATION DES CHAMPS ACF
$titre          = get_field('cart_title') ?: 'Panier';
$msg_vide       = get_field('msg_empty_cart') ?: 'Aucun article dans le panier pour le moment,<br>commencez vos achats';
$lien_retour    = get_field('link_back_shop') ?: 'Retourner à la page produits';

// Labels Totaux
$ph_promo       = get_field('ph_promo_code') ?: 'Code promo';
$lbl_livraison  = get_field('label_shipping') ?: 'Livraison :';
$lbl_sous_total = get_field('label_subtotal') ?: 'Sous-total :';
$lbl_total      = get_field('label_total') ?: 'Total :';
$info_taxe      = get_field('info_tax') ?: 'TVA comprise';
$btn_commander  = get_field('btn_checkout') ?: 'Commander';

// 2. URL DYNAMIQUE BOUTIQUE
// On cherche la page qui utilise le template 'page-produits.php'
$products_page = get_pages([
    'meta_key'   => '_wp_page_template',
    'meta_value' => 'page-produits.php',
    'number'     => 1,
]);
// Si on la trouve, on prend son lien, sinon on renvoie vers l'accueil
$products_url = (!empty($products_page)) ? get_permalink($products_page[0]->ID) : home_url('/');
?>

<main id="primary" class="site-main">
    <div class="ispark-cart-page">

        <h1 class="ispark-cart-title"><?php echo esc_html($titre); ?></h1>

        <div id="cart-empty-state" class="cart-empty-state is-hidden">
            <p class="cart-empty-msg">
                <?php echo wp_kses_post($msg_vide); // wp_kses_post autorise les <br> et <strong> 
                ?>
            </p>
            <a href="<?php echo esc_url($products_url); ?>" class="cart-empty-link">
                <?php echo esc_html($lien_retour); ?>
            </a>
        </div>

        <div id="cart-full-state" class="cart-full-state is-hidden">

            <div class="cart-grid">

                <div class="cart-items-column">
                    <div id="cart-items-container"></div>
                </div>

                <div class="cart-summary-column">

                    <div class="cart-promo">
                        <input type="text" id="promo-code-input" placeholder="<?php echo esc_attr($ph_promo); ?>">
                    </div>

                    <div class="cart-totals">
                        <div class="cart-row">
                            <span><?php echo esc_html($lbl_livraison); ?></span>
                            <span id="cart-shipping-cost">1,49 €</span>
                        </div>
                        <div class="cart-row">
                            <span><?php echo esc_html($lbl_sous_total); ?></span>
                            <span id="cart-subtotal">0,00 €</span>
                        </div>
                        <div class="cart-row total-row">
                            <span><?php echo esc_html($lbl_total); ?></span>
                            <span id="cart-total-ttc">0,00 €</span>
                        </div>
                        <div class="cart-tax-info"><?php echo esc_html($info_taxe); ?></div>
                    </div>

                    <button type="button" id="btn-checkout" class="cart-checkout-btn">
                        <?php echo esc_html($btn_commander); ?>
                    </button>
                </div>
            </div>

        </div>

    </div>
</main>

<template id="cart-item-template">
    <div class="cart-item">
        <button class="cart-remove-btn" aria-label="Supprimer">×</button>

        <div class="cart-item-content">
            <div class="cart-item-image">
                <img src="" alt="" class="img-product">
            </div>

            <div class="cart-item-details">
                <h3 class="cart-item-title"></h3>
                <div class="cart-item-variant"></div>
                <div class="cart-item-price"></div>
            </div>
        </div>

        <div class="cart-item-actions">
            <div class="quantity-selector">
                <button class="qty-btn qty-minus">-</button>
                <input type="number" class="qty-input" value="1" min="1" readonly>
                <button class="qty-btn qty-plus">+</button>
            </div>
        </div>
    </div>
</template>

<?php get_footer(); ?>