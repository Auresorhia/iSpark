<?php get_header(); ?>

<main id="primary" class="site-main">

    <?php
    // On récupère simplement les champs (sans valeur par défaut)
    $hero_desktop = get_field('hero_image_desktop');
    $hero_mobile = get_field('hero_image_mobile');
    ?>

    <section class="hero-section">
        <picture class="hero-media" aria-hidden="true">
            <source media="(min-width: 768px)" srcset="<?php echo esc_url($hero_desktop); ?>">

            <img class="hero-img" src="<?php echo esc_url($hero_mobile); ?>" alt="Bannière accueil">
        </picture>
    </section>

    <section class="categories-section">
        <h2 class="section-title">
            <?php
            $titre = get_field('envies_titre');
            echo $titre ? esc_html($titre) : 'Achetez selon votre envie';
            ?>
        </h2>

        <div class="categories-grid" data-card-stack>
            <?php
            // 1. URL Boutique (inchangé)
            $products_page = get_pages([
                'meta_key' => '_wp_page_template',
                'meta_value' => 'page-produits.php',
                'number' => 1,
            ]);
            $products_url = (!empty($products_page)) ? get_permalink($products_page[0]->ID) : home_url('/');

            // 2. Tableau 100% ACF
            $cards = array(
                array(
                    'slug' => 'protection',
                    'text' => get_field('cat_protection_texte') ?: "Je veux protéger et faire durer",
                    'icon' => get_field('cat_protection_icon'), // URL de l'image
                    'btn'  => get_field('cat_protection_btn') ?: 'Découvrir', // <--- CHAMP DYNAMIQUE
                    'url'  => add_query_arg(['cat[]' => 'protection'], $products_url),
                ),
                array(
                    'slug' => 'interieur',
                    'text' => get_field('cat_interieur_texte') ?: "Je veux un intérieur comme neuf",
                    'icon' => get_field('cat_interieur_icon'),
                    'btn'  => get_field('cat_interieur_btn') ?: 'Découvrir', // <--- CHAMP DYNAMIQUE
                    'url'  => add_query_arg(['cat[]' => 'interieur'], $products_url),
                ),
                array(
                    'slug' => 'carrosserie',
                    'text' => get_field('cat_carrosserie_texte') ?: "Je veux une carrosserie miroir",
                    'icon' => get_field('cat_carrosserie_icon'),
                    'btn'  => get_field('cat_carrosserie_btn') ?: 'Découvrir', // <--- CHAMP DYNAMIQUE
                    'url'  => add_query_arg(['cat[]' => 'carrosserie'], $products_url),
                ),
            );

            // 3. Boucle d'affichage
            foreach ($cards as $card) :
            ?>
                <div class="category-card category-card--<?php echo esc_attr($card['slug']); ?>" data-card tabindex="0">

                    <?php if ($card['icon']) : ?>
                        <img class="category-card__icon" src="<?php echo esc_url($card['icon']); ?>" alt="">
                    <?php else : ?>
                        <?php
                        $default_icon = '';
                        if ($card['slug'] == 'protection') $default_icon = 'BW_LOSANGE.webp';
                        if ($card['slug'] == 'interieur') $default_icon = 'BW_ASTERISK.webp';
                        if ($card['slug'] == 'carrosserie') $default_icon = 'BW_ARTIFICE.webp';
                        ?>
                        <img class="category-card__icon" src="<?php echo esc_url(get_template_directory_uri() . '/assets/icons/' . $default_icon); ?>" alt="">
                    <?php endif; ?>

                    <p class="category-card__text"><?php echo esc_html($card['text']); ?></p>

                    <a class="category-card__btn" href="<?php echo esc_url($card['url']); ?>">
                        <?php echo esc_html($card['btn']); ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="values-section">
        <h2 class="section-title">
            <?php
            $titre_valeurs = get_field('valeurs_titre');
            echo $titre_valeurs ? esc_html($titre_valeurs) : 'Les valeurs de ISpark';
            ?>
        </h2>

        <div class="values-grid">
            <?php
            // On prépare les données dans un tableau pour faire une boucle propre
            // Si le champ ACF est vide, on met le texte par défaut (Fallback)
            $valeurs = [
                1 => get_field('valeur_1_texte') ?: 'Transactions 100% sécurisées',
                2 => get_field('valeur_2_texte') ?: 'Livraison express garantie',
                3 => get_field('valeur_3_texte') ?: "Conseils d'experts",
            ];

            foreach ($valeurs as $index => $texte) :
                $icon_field = 'valeur_' . $index . '_icone';
                $acf_icon = get_field($icon_field);
                $icon_url = '';

                if (is_array($acf_icon) && !empty($acf_icon['url'])) {
                    $icon_url = $acf_icon['url'];
                } elseif (is_string($acf_icon) && $acf_icon) {
                    $icon_url = $acf_icon;
                }
            ?>
                <div class="value-item value-<?php echo $index; ?>" tabindex="0">
                    <?php if ($icon_url) : ?>
                        <img src="<?php echo esc_url($icon_url); ?>" alt="" loading="lazy">
                    <?php else : ?>
                        <span><?php echo $index; ?></span>
                    <?php endif; ?>
                    <p><?php echo esc_html($texte); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="products-section">
        <div class="products-panel">
            <div class="products-grid">
                <?php
                $products_page = get_pages([
                    'meta_key' => '_wp_page_template',
                    'meta_value' => 'page-produits.php',
                    'number' => 1,
                ]);
                $products_url = (!empty($products_page)) ? get_permalink($products_page[0]->ID) : home_url('/');

                $cta_text = get_field('produits_cta_texte');
                $btn_label = get_field('produits_btn_label');

                $action_products = get_field('home_action_products');
                if (empty($action_products)) {
                    $action_products = get_posts([
                        'post_type'      => ['product', 'produit'],
                        'post_status'    => 'publish',
                        'posts_per_page' => 3,
                        'orderby'        => 'date',
                        'order'          => 'DESC',
                        'no_found_rows'  => true,
                    ]);
                }
                ?>

                <div class="product-cta-card">
                    <p><?php echo $cta_text ? esc_html($cta_text) : 'Passez à l’action : explorez la gamme complète ISpark.'; ?></p>
                    <a href="<?php echo esc_url($products_url); ?>" class="button-white">
                        <?php echo $btn_label ? esc_html($btn_label) : 'Voir les produits'; ?>
                    </a>
                </div>

                <?php if (!empty($action_products)) : ?>
                    <?php $counter = 0; ?>
                    <?php foreach ($action_products as $post) : ?>
                        <?php
                        setup_postdata($post);

                        $counter++;

                        $product_id = get_the_ID();
                        $product_title = get_the_title();
                        $product_url = get_permalink();

                        $raw_price = get_field('prix_produit');
                        if ($raw_price === null || $raw_price === '') {
                            $raw_price = get_field('product_price');
                        }

                        $price_float = null;
                        if ($raw_price !== null && $raw_price !== '') {
                            $price_float = (float) str_replace(',', '.', (string) $raw_price);
                        }

                        $display_price = ($price_float !== null && $price_float > 0)
                            ? number_format($price_float, 2, ',', ' ') . ' €'
                            : 'Sur devis';

                        $image_url = '';
                        if (has_post_thumbnail()) {
                            $image_url = get_the_post_thumbnail_url($product_id, 'medium');
                        }
                        if (!$image_url) {
                            $image_url = get_template_directory_uri() . '/assets/images/produits/img8.webp';
                        }
                        ?>

                        <article class="product-card<?php echo ($counter === 3) ? ' is-mobile-hidden' : ''; ?>">
                            <a class="product-card__link" href="<?php echo esc_url($product_url); ?>">
                                <div class="product-image-container">
                                    <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($product_title); ?>" loading="lazy">
                                </div>

                                <div class="detail-product">
                                    <p class="product-name"><?php echo esc_html($product_title); ?></p>
                                    <p class="product-price"><?php echo esc_html($display_price); ?></p>
                                </div>
                            </a>

                            <button
                                class="archive-product-card__cart js-add-to-cart"
                                type="button"
                                aria-label="Ajouter au panier"
                                data-id="<?php echo esc_attr($product_id); ?>"
                                data-title="<?php echo esc_attr($product_title); ?>"
                                data-price="<?php echo esc_attr($price_float !== null ? $price_float : 0); ?>"
                                data-image="<?php echo esc_url($image_url); ?>"
                                data-variant=""
                                data-qty="1">
                                <img src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/icons/panier-add.svg" alt="" class="icon-add-product">
                            </button>
                        </article>

                    <?php endforeach; ?>
                    <?php wp_reset_postdata(); ?>
                <?php endif; ?>

            </div>
        </div>
    </section>

</main>

<?php get_footer(); ?>