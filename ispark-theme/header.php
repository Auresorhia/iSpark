<?php

/**
 * The header for our theme
 * Modified for ACF Options
 */
?>
<!doctype html>
<html <?php language_attributes(); ?>>

<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="icon" href="<?php echo get_template_directory_uri(); ?>/assets/images/favicon.png" type="image/png">

    <link rel="profile" href="https://gmpg.org/xfn/11">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
    <?php wp_body_open(); ?>

    <div id="page" class="site">
        <a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e('Skip to content', 'ispark-theme'); ?></a>

        <header id="masthead" class="site-header">
            <div class="site-branding">
                <?php
                $home_id = 6;
                $acf_logo_mobile = get_field('logo_mobile', $home_id);
                $logo_mobile_url = '';

                if (is_array($acf_logo_mobile) && !empty($acf_logo_mobile['url'])) {
                    $logo_mobile_url = $acf_logo_mobile['url'];
                } elseif (is_string($acf_logo_mobile) && $acf_logo_mobile) {
                    $logo_mobile_url = $acf_logo_mobile;
                }
                ?>

                <div class="site-logo site-logo--desktop">
                    <?php
                    if (has_custom_logo()) :
                        the_custom_logo();
                    else :
                    ?>
                        <h1 class="site-title"><a href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a></h1>
                    <?php
                    endif;
                    ?>
                </div>

                <?php if ($logo_mobile_url) : ?>
                    <a class="site-logo site-logo--mobile" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
                        <img src="<?php echo esc_url($logo_mobile_url); ?>" alt="" width="152" height="38" loading="eager" decoding="async">
                    </a>
                <?php endif; ?>
            </div>

            <nav id="site-navigation" class="main-navigation">
                <?php
                wp_nav_menu(
                    array(
                        'theme_location' => 'menu-1',
                        'container'      => false,
                        'menu_class'     => 'nav-list',
                        'fallback_cb'    => false,
                    )
                );
                ?>
            </nav>

            <div class="header-tools">
                <?php
                /* --- RÉCUPÉRATION DES ICÔNES (CORRIGÉ AVEC TES VRAIS NOMS) --- */

                // 1. On garde l'ID 6 (ta page d'accueil)
                $home_id = 6;

                // 2. RÉCUPÉRATION ACF (Avec tes noms exacts !)
                $acf_icon_account = get_field('icon_account', $home_id);       // Ton nom : icone_account
                $acf_link_account = get_field('header_link_account', $home_id); // Ton nom : header_link_account

                $acf_icon_cart    = get_field('icon_panier', $home_id);         // Ton nom : icon_panier
                $acf_link_cart    = get_field('header_link_cart', $home_id);    // Ton nom : header_link_cart

                // 3. LOGIQUE : SÉCURITÉ IMAGE
                // On vérifie si c'est bien un tableau (image chargée)
                if ($acf_icon_account && is_array($acf_icon_account)) {
                    $img_account = $acf_icon_account['url'];
                } else {
                    // Image de secours si champ vide
                    $img_account = get_template_directory_uri() . '/assets/icons/compte.webp';
                }

                if ($acf_icon_cart && is_array($acf_icon_cart)) {
                    $img_cart = $acf_icon_cart['url'];
                } else {
                    // Image de secours si champ vide
                    $img_cart = get_template_directory_uri() . '/assets/icons/panier.webp';
                }

                // 4. LOGIQUE : SÉCURITÉ LIENS
                $url_account = $acf_link_account ? $acf_link_account : home_url('/account/');
                $url_cart    = $acf_link_cart    ? $acf_link_cart    : home_url('/panier/');
                ?>

                <a href="<?php echo esc_url($url_account); ?>" class="nav-icon nav-icon--account">
                    <img src="<?php echo esc_url($img_account); ?>" alt="Mon compte" width="24" height="24" class="nav-icon-img--24">
                </a>

                <?php
                wp_nav_menu(
                    array(
                        'theme_location' => 'menu-auth',
                        'container'      => false,
                        'menu_class'     => 'header-auth',
                        'fallback_cb'    => false,
                    )
                );
                ?>

                <a href="<?php echo esc_url($url_cart); ?>" class="nav-icon">
                    <img src="<?php echo esc_url($img_cart); ?>" alt="Panier" width="24" height="24" class="nav-icon-img">
                </a>

                <button class="menu-toggle" aria-controls="site-navigation" aria-expanded="false">
                    <span class="screen-reader-text"><?php esc_html_e('Menu', 'ispark-theme'); ?></span>
                    <span class="burger-line"></span>
                    <span class="burger-line"></span>
                    <span class="burger-line"></span>
                </button>
            </div>
    </div>
    </header>