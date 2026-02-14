<?php /* Template Name: Page Produits */ ?>
<?php get_header(); ?>

<main class="products-page">
    <header class="products-header">
        <h1 class="page-title"><?php the_field('titre_page_produits'); ?></h1>

        <div class="search-container">
            <form action="<?php echo get_permalink(); ?>" method="GET">
                <input type="text" name="s" id="recherche-produits" value="<?php echo get_search_query(); ?>" placeholder="<?php echo esc_attr(get_field('placeholder_recherche')); ?>">
                <button class="search-submit" aria-label="Rechercher"></button>
            </form>
        </div>
    </header>

    <div class="products-layout">

        <form class="products-sidebar" method="GET" action="<?php echo get_permalink(); ?>">

            <div class="filters-wrapper">
                <button class="filters-toggle" type="button" id="toggle-filters">
                    <?php the_field('label_bouton_filtres'); ?>
                    <span class="arrow"></span>
                </button>

                <div class="filters-content" id="filters-content">

                    <div class="filter-group">
                        <h3><?php the_field('titre_filtre_categories'); ?></h3>
                        <?php
                        // Récupération des choix actuels dans l'URL pour garder les cases cochées
                        $current_cats = isset($_GET['cat']) ? $_GET['cat'] : array();
                        if (!is_array($current_cats)) {
                            $current_cats = array($current_cats);
                        }

                        $categories = get_terms(array(
                            'taxonomy'   => 'product_cat',
                            'hide_empty' => true,
                        ));

                        if (!empty($categories) && !is_wp_error($categories)) :
                            foreach ($categories as $cat) :
                                // On vérifie si cette catégorie est dans l'URL
                                $is_checked = in_array($cat->slug, $current_cats) ? 'checked' : '';
                        ?>
                                <label>
                                    <input
                                        type="checkbox"
                                        class="filter-category"
                                        name="cat[]"
                                        value="<?php echo esc_attr($cat->slug); ?>"
                                        <?php echo $is_checked; ?>>
                                    <?php echo esc_html($cat->name); ?>
                                </label>
                        <?php endforeach;
                        endif; ?>
                    </div>

                    <div class="filter-group">
                        <h3><?php the_field('titre_filtre_action'); ?></h3>
                        <?php
                        $current_actions = isset($_GET['action']) ? $_GET['action'] : array();
                        if (!is_array($current_actions)) {
                            $current_actions = array($current_actions);
                        } // FIX ANTI-CRASH
                        $actions = get_terms(['taxonomy' => 'product_action', 'hide_empty' => true]);

                        if (!empty($actions) && !is_wp_error($actions)) :
                            foreach ($actions as $term) :
                                $is_checked = in_array($term->slug, $current_actions) ? 'checked' : '';
                        ?>
                                <label>
                                    <input type="checkbox" name="action[]" value="<?php echo esc_attr($term->slug); ?>" <?php echo $is_checked; ?>>
                                    <?php echo esc_html($term->name); ?>
                                </label>
                        <?php endforeach;
                        endif; ?>
                    </div>

                    <div class="filter-group">
                        <h3><?php the_field('titre_filtre_autre'); ?></h3>
                        <?php
                        $current_types = isset($_GET['type']) ? $_GET['type'] : array();
                        if (!is_array($current_types)) {
                            $current_types = array($current_types);
                        } // FIX ANTI-CRASH
                        $filters = get_terms(['taxonomy' => 'product_filter_type', 'hide_empty' => true]);

                        if (!empty($filters) && !is_wp_error($filters)) :
                            foreach ($filters as $term) :
                                $is_checked = in_array($term->slug, $current_types) ? 'checked' : '';
                        ?>
                                <label>
                                    <input type="checkbox" name="type[]" value="<?php echo esc_attr($term->slug); ?>" <?php echo $is_checked; ?>>
                                    <?php echo esc_html($term->name); ?>
                                </label>
                        <?php endforeach;
                        endif; ?>
                    </div>

                    <div class="filter-group">
                        <h3><?php the_field('titre_filtre_surface'); ?></h3>
                        <?php
                        $current_surface = isset($_GET['surface']) ? $_GET['surface'] : array();
                        if (!is_array($current_surface)) {
                            $current_surface = array($current_surface);
                        } // FIX ANTI-CRASH
                        $surfaces = get_terms(['taxonomy' => 'product_surface', 'hide_empty' => true]);

                        if (!empty($surfaces) && !is_wp_error($surfaces)) :
                            foreach ($surfaces as $term) :
                                $is_checked = in_array($term->slug, $current_surface) ? 'checked' : '';
                        ?>
                                <label>
                                    <input type="checkbox" name="surface[]" value="<?php echo esc_attr($term->slug); ?>" <?php echo $is_checked; ?>>
                                    <?php echo esc_html($term->name); ?>
                                </label>
                        <?php endforeach;
                        endif; ?>
                    </div>

                    <div class="filter-group">
                        <h3><?php the_field('titre_filtre_dispo'); ?></h3>
                        <?php
                        $current_dispo = isset($_GET['dispo']) ? $_GET['dispo'] : array();
                        if (!is_array($current_dispo)) {
                            $current_dispo = array($current_dispo);
                        } // FIX ANTI-CRASH
                        $dispos = get_terms(array(
                            'taxonomy'   => 'product_availability',
                            'hide_empty' => true,
                        ));

                        if (!empty($dispos) && !is_wp_error($dispos)) :
                            foreach ($dispos as $term) :
                                $is_checked = in_array($term->slug, $current_dispo) ? 'checked' : '';
                        ?>
                                <label>
                                    <input type="checkbox" class="filter-dispo" name="dispo[]" value="<?php echo esc_attr($term->slug); ?>" <?php echo $is_checked; ?>>
                                    <?php echo esc_html($term->name); ?>
                                </label>
                        <?php endforeach;
                        endif; ?>
                    </div>

                    <?php
                    // --- LOGIQUE PRIX MIN / MAX (VERSION PROPRE) ---

                    // 1. Récupérer le produit le plus cher (Max)
                    $max_query = new WP_Query(array(
                        'post_type'      => 'product',
                        'posts_per_page' => 1,
                        'meta_key'       => 'prix_produit',
                        'orderby'        => 'meta_value_num',
                        'order'          => 'DESC', // Du plus grand au plus petit
                        'fields'         => 'ids'
                    ));

                    // Valeur par défaut si aucun produit
                    $global_max_price = 100;

                    if ($max_query->have_posts()) {
                        $raw_max = get_field('prix_produit', $max_query->posts[0]);
                        // On force en entier pour être sûr que le slider HTML comprenne bien "19"
                        $global_max_price = (int) $raw_max;
                    }

                    // 2. Récupérer le produit le moins cher (Min)
                    $min_query = new WP_Query(array(
                        'post_type'      => 'product',
                        'posts_per_page' => 1,
                        'meta_key'       => 'prix_produit',
                        'orderby'        => 'meta_value_num',
                        'order'          => 'ASC', // Du plus petit au plus grand
                        'fields'         => 'ids'
                    ));

                    $global_min_price = 0; // Valeur par défaut

                    if ($min_query->have_posts()) {
                        $raw_min = get_field('prix_produit', $min_query->posts[0]);
                        $global_min_price = (int) $raw_min;
                    }

                    // 3. Valeur actuelle du curseur
                    // Si l'utilisateur a filtré (URL contient ?prix_max=...), on prend cette valeur.
                    // Sinon, on met le curseur tout à droite (au max).
                    $current_price_filter = isset($_GET['prix_max']) ? (int) $_GET['prix_max'] : $global_max_price;

                    // 4. Promo
                    $promo_checked = isset($_GET['promo']) ? 'checked' : '';
                    ?>

                    <div class="filter-group">
                        <h3><?php the_field('titre_filtre_prix'); ?></h3>

                        <div class="range-container">
                            <input
                                type="range"
                                name="prix_max"
                                id="price-range"
                                min="<?php echo esc_attr($global_min_price); ?>"
                                max="<?php echo esc_attr($global_max_price); ?>"
                                value="<?php echo esc_attr($current_price_filter); ?>"
                                step="1"
                                oninput="document.getElementById('price-display').innerText = this.value + ' €'">

                            <div class="range-values">
                                <span class="min"><?php echo esc_html($global_min_price); ?></span>

                                <span class="current u-fw-bold">
                                    <span id="price-display"><?php echo esc_html($current_price_filter); ?></span>
                                </span>
                            </div>
                        </div>
                    </div>


                    <div class="filters-right">

                        <div class="filter-group">
                            <div class="promo-switch">
                                <span><?php the_field('label_filtre_promo'); ?></span>

                                <label class="switch">
                                    <input type="checkbox" name="promo" id="filter-promo" value="1" <?php echo $promo_checked; ?>>
                                    <span class="slider round"></span>
                                </label>
                            </div>
                        </div>

                        <div class="filter-actions">
                            <button type="submit" class="button-add-cart">
                                <?php echo esc_html(get_field('btn_filtrer') ?: 'Afficher les résultats'); ?>
                            </button>

                            <a href="<?php echo get_permalink(); ?>" class="button-reinit">
                                <?php echo esc_html(get_field('btn_reset') ?: 'Réinitialiser'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </form>
        <div class="products-main">
            <div class="products-archive-grid">
                <?php
                // --- CONSTRUCTION DE LA REQUÊTE DYNAMIQUE ---

                // 1. Arguments de base
                $args = array(
                    'post_type'      => 'product',
                    'posts_per_page' => -1,
                    'orderby'        => 'date',
                    'order'          => 'DESC',
                    'tax_query'      => array('relation' => 'AND'), // On veut que TOUS les critères matchent
                    'meta_query'     => array('relation' => 'AND'),
                );

                // 2. Gestion de la Recherche textuelle (si présente dans l'URL)
                if (isset($_GET['s']) && !empty($_GET['s'])) {
                    $args['s'] = $_GET['s'];
                }

                // 3. Injection des filtres Taxonomies
                // On fait une liste des taxonomies à vérifier vs le nom du champ dans l'URL
                $taxonomies_map = [
                    'cat'     => 'product_cat',
                    'action'  => 'product_action',
                    'type'    => 'product_filter_type',
                    'surface' => 'product_surface',
                    'dispo'   => 'product_availability'
                ];

                foreach ($taxonomies_map as $url_param => $wp_tax) {
                    if (isset($_GET[$url_param]) && !empty($_GET[$url_param])) {
                        $args['tax_query'][] = array(
                            'taxonomy' => $wp_tax,
                            'field'    => 'slug',
                            'terms'    => $_GET[$url_param], // Tableau des slugs cochés
                        );
                    }
                }

                // 4. Injection du filtre PRIX
                if (isset($_GET['prix_max']) && !empty($_GET['prix_max'])) {
                    $args['meta_query'][] = array(
                        'key'     => 'prix_produit',
                        'value'   => $_GET['prix_max'],
                        'type'    => 'NUMERIC',
                        'compare' => '<=' // Inférieur ou égal
                    );
                }

                // 5. Injection du filtre PROMO (si tu as un champ ACF "en_promo" par exemple, ou une logique spécifique)
                // Ici je suppose que "promo" veut dire qu'il y a un champ 'en_promo' qui vaut '1' ou 'oui'
                if (isset($_GET['promo']) && $_GET['promo'] == '1') {
                    $args['meta_query'][] = array(
                        'key'     => 'en_promo', // <--- ATTENTION : Vérifie le nom de ton champ ACF pour la promo
                        'value'   => '1',
                        'compare' => '='
                    );
                }

                // --- EXECUTION DE LA REQUÊTE ---
                $products_query = new WP_Query($args);

                if ($products_query->have_posts()) :
                    while ($products_query->have_posts()) : $products_query->the_post();

                        $prix = get_field('prix_produit');
                        $image_url_final = '';
                        if (has_post_thumbnail()) {
                            $image_url_final = get_the_post_thumbnail_url(get_the_ID(), 'medium');
                        } else {
                            $image_url_final = get_template_directory_uri() . '/assets/images/produits/img8.webp';
                        }
                ?>

                        <div class="archive-product-card">
                            <a class="archive-product-card__link" href="<?php the_permalink(); ?>">
                                <div class="product-img-box">
                                    <?php if (has_post_thumbnail()) : ?>
                                        <?php the_post_thumbnail('medium'); ?>
                                    <?php else : ?>
                                        <img src="<?php echo get_template_directory_uri(); ?>/assets/images/produits/img8.webp" alt="Produit ISpark">
                                    <?php endif; ?>
                                </div>

                                <h2 class="product-title"><?php the_title(); ?></h2>

                                <p class="product-price">
                                    <?php
                                    if ($prix) {
                                        echo number_format($prix, 2, ',', ' ') . ' €';
                                    } else {
                                        echo 'Sur devis';
                                    }
                                    ?>
                                </p>
                            </a>

                            <button
                                class="archive-product-card__cart js-add-to-cart"
                                type="button"
                                aria-label="Ajouter au panier"
                                data-id="<?php the_ID(); ?>"
                                data-title="<?php the_title(); ?>"
                                data-price="<?php echo esc_attr($prix ? (float) $prix : 0); ?>"
                                data-image="<?php echo esc_url($image_url_final); ?>"
                                data-variant="">
                                <img src="<?php echo get_template_directory_uri(); ?>/assets/icons/panier-add.svg" alt="" class="icon-add-product">
                            </button>
                        </div>

                    <?php endwhile;
                    wp_reset_postdata();
                else : ?>

                    <div class="products-empty-results">
                        <p class="products-empty-results__text">
                            <?php echo esc_html(get_field('msg_aucun_resultat') ?: 'Aucun produit ne correspond à vos critères.'); ?>
                        </p>

                        <a href="<?php echo get_permalink(); ?>" class="button-add-cart products-empty-results__link">
                            <?php echo esc_html(get_field('btn_voir_tout') ?: 'Voir tous les produits'); ?>
                        </a>
                    </div>

                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php get_footer(); ?>