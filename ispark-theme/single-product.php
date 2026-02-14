<?php
/*
Template Name: Detail
*/
get_header(); ?>

<main id="primary" class="site-main">

    <?php
    /* --- DÉBUT BOUCLE WORDPRESS --- */
    while (have_posts()) :
        the_post();

        // 1. SETUP DES VARIABLES PRINCIPALES
        $prix = get_field('prix_produit');
        $stock = get_field('stock_quantite');
        $note = get_field('note_moyenne');
        $nb_avis = get_field('nombre_avis');
        $variantes_brutes = get_field('variantes_texte');

        // 2. TEXTES DYNAMIQUES (INTERFACE & BOUTONS)
        $txt_avis = get_field('txt_suffixe_avis') ?: 'avis';
        $txt_no_avis = get_field('txt_aucun_avis') ?: 'Aucun avis pour le moment';
        $txt_devis = get_field('txt_sur_devis') ?: 'Sur devis';
        $txt_rupture = get_field('txt_rupture') ?: 'Rupture de stock';
        $txt_btn_panier = get_field('txt_btn_panier') ?: 'Ajouter au panier';

        // 3. TEXTES DYNAMIQUES (SYSTÈME DE VOTE) - NOUVEAU
        $txt_base_sur = get_field('txt_base_sur') ?: 'basé sur';
        $txt_first_rating = get_field('txt_aucun_avis') ?: 'Soyez le premier à donner votre avis !';
        $txt_rating_success = get_field('txt_rating_success') ?: 'Merci pour votre évaluation !';
        $txt_already_voted = get_field('txt_already_voted') ?: '✓ Vous avez déjà donné votre avis sur ce produit.';

        // Gestion de l'image
        if (has_post_thumbnail()) {
            $image_url_panier = get_the_post_thumbnail_url(get_the_ID(), 'thumbnail');
        } else {
            $image_url_panier = get_template_directory_uri() . '/assets/images/produits/img1.webp';
        }
    ?>

        <div class="product-detail">

            <div class="product-detail-hero">

                <div class="product-detail-media">
                    <div class="product-detail-media-card">
                        <?php if (has_post_thumbnail()) : ?>
                            <?php the_post_thumbnail('large'); ?>
                        <?php else : ?>
                            <img src="<?php echo get_template_directory_uri(); ?>/assets/images/produits/img1.webp" alt="Image par défaut">
                        <?php endif; ?>
                    </div>
                </div>

                <div class="product-detail-panel">
                    <h1 class="product-detail-title"><?php the_title(); ?></h1>

                    <p class="product-detail-rating">
                        <?php
                        // 1. On cherche d'abord les vraies notes du nouveau système interactif
                        $rating_count_reel = get_post_meta(get_the_ID(), 'ispark_rating_count', true) ?: 0;
                        $rating_sum_reel   = get_post_meta(get_the_ID(), 'ispark_rating_sum', true) ?: 0;

                        // 2. S'il y a de vrais votes, on affiche les vrais chiffres
                        if ($rating_count_reel > 0) {
                            $moyenne_reelle = round($rating_sum_reel / $rating_count_reel, 1);
                            echo esc_html($moyenne_reelle) . '/5 (' . esc_html($rating_count_reel) . ' ' . esc_html($txt_avis) . ')';
                        }
                        // 3. PLAN B : S'il n'y a pas de vrais votes, on affiche les valeurs de tes champs ACF
                        elseif ($note) {
                            echo esc_html($note) . '/5 (' . esc_html($nb_avis) . ' ' . esc_html($txt_avis) . ')';
                        }
                        // 4. S'il n'y a vraiment rien du tout
                        else {
                            echo esc_html($txt_no_avis);
                        }
                        ?>
                    </p>

                    <div class="product-detail-short">
                        <?php the_excerpt(); ?>
                    </div>

                    <div class="product-detail-variants">
                        <?php
                        if (!empty($variantes_brutes)):
                            $liste_variantes = explode(',', $variantes_brutes);
                            foreach ($liste_variantes as $variante):
                                $variante_propre = trim($variante);
                                if (!empty($variante_propre)):
                        ?>
                                    <button
                                        class="product-detail-pill variant-option"
                                        type="button"
                                        data-value="<?php echo esc_attr($variante_propre); ?>">
                                        <?php echo esc_html($variante_propre); ?>
                                    </button>
                        <?php
                                endif;
                            endforeach;
                        endif;
                        ?>
                    </div>

                    <div class="price-quantity">
                        <p class="product-detail-price">
                            <?php echo $prix ? number_format((float)$prix, 2, ',', ' ') . '€' : esc_html($txt_devis); ?>
                        </p>

                        <?php if ($stock === '0' || $stock === 0) : ?>
                            <p class="product-detail-stock-out"><?php echo esc_html($txt_rupture); ?></p>
                        <?php else :
                            $max_qty = $stock ? $stock : 99;
                        ?>
                            <div class="product-detail-qty" data-max="<?php echo esc_attr($max_qty); ?>">
                                <button class="product-detail-qty-btn decrease" type="button" aria-label="Diminuer">-</button>
                                <span class="product-detail-qty-value">1</span>
                                <button class="product-detail-qty-btn increase" type="button" aria-label="Augmenter">+</button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <input type="hidden" id="selected-variant" value="">

                    <button
                        class="product-detail-add js-add-to-cart"
                        type="button"
                        data-id="<?php the_ID(); ?>"
                        data-title="<?php the_title(); ?>"
                        data-price="<?php echo esc_attr($prix); ?>"
                        data-image="<?php echo esc_url($image_url_panier); ?>">
                        <?php echo esc_html($txt_btn_panier); ?>
                    </button>
                </div>
            </div>

            <div class="product-detail-body">

                <section class="product-detail-section">
                    <h2 class="product-detail-section-title">
                        <?php echo esc_html(get_field('titre_description') ?: 'Description'); ?>
                    </h2>
                    <div class="product-detail-section-text">
                        <?php the_content(); ?>
                    </div>
                </section>

                <section class="product-detail-section">
                    <?php
                    // Textes ACF pour la section Note
                    $titre_notes = get_field('titre_notes') ?: 'Notes';
                    $texte_notes = get_field('texte_notes');
                    $btn_noter   = get_field('txt_btn_noter') ?: 'Noter';

                    // Récupération des données du système de vote interactif
                    $rating_count = get_post_meta(get_the_ID(), 'ispark_rating_count', true) ?: 0;
                    $rating_sum   = get_post_meta(get_the_ID(), 'ispark_rating_sum', true) ?: 0;
                    $average      = ($rating_count > 0) ? round($rating_sum / $rating_count, 1) : 0;

                    // Vérification anti-spam basique (Cookie)
                    $already_voted = isset($_COOKIE['voted_' . get_the_ID()]);
                    ?>

                    <h2 class="product-detail-section-title"><?php echo esc_html($titre_notes); ?></h2>

                    <?php if ($texte_notes): ?>
                        <p class="product-detail-section-text"><?php echo nl2br(esc_html($texte_notes)); ?></p>
                    <?php endif; ?>

                    <div class="product-rating-interactive">

                        <?php if (! $already_voted) : ?>
                            <div id="rating-form-wrapper" class="rating-form-box">
                                <p class="rating-text" id="rating-text-display">
                                    <?php
                                    if ($rating_count > 0) {
                                        echo "<strong>{$average}/5</strong> (" . esc_html($txt_base_sur) . " {$rating_count} " . esc_html($txt_avis) . ")";
                                    } else {
                                        echo esc_html($txt_first_rating);
                                    }
                                    ?>
                                </p>

                                <div class="star-rating-input">
                                    <input type="radio" name="rating" id="star5" value="5"><label for="star5" title="5 étoiles">★</label>
                                    <input type="radio" name="rating" id="star4" value="4"><label for="star4" title="4 étoiles">★</label>
                                    <input type="radio" name="rating" id="star3" value="3"><label for="star3" title="3 étoiles">★</label>
                                    <input type="radio" name="rating" id="star2" value="2"><label for="star2" title="2 étoiles">★</label>
                                    <input type="radio" name="rating" id="star1" value="1"><label for="star1" title="1 étoile">★</label>
                                </div>

                                <button type="button" class="product-detail-rate" id="btn-submit-rating" data-id="<?php the_ID(); ?>">
                                    <?php echo esc_html($btn_noter); ?>
                                </button>
                            </div>

                            <div id="rating-success-message" style="display:none; color: #2e7d32; font-weight: bold; margin-top: 15px;">
                                <?php echo esc_html($txt_rating_success); ?>
                            </div>

                        <?php else : ?>
                            <p class="rating-already-voted" style="margin-top: 15px; font-style: italic; color: #666;">
                                <?php echo esc_html($txt_already_voted); ?>
                            </p>
                        <?php endif; ?>

                    </div>
                </section>

                <?php
                $featured_posts = get_field('produits_combo');

                // On affiche la section SEULEMENT s'il y a des produits sélectionnés
                if ($featured_posts):

                    // Récupération des textes dynamiques (avec valeurs par défaut)
                    $titre_combo = get_field('titre_combo') ?: 'Le combo gagnant';
                    $sous_titre_combo = get_field('sous_titre_combo') ?: 'Optimisez vos résultats';
                    $label_total = get_field('txt_label_total') ?: 'Total';
                    $btn_tout_ajouter = get_field('txt_btn_tout_ajouter') ?: 'Tout ajouter au panier';

                    $total_combo = 0; // On initialise le total à 0
                ?>

                    <div class="product-detail-combo">

                        <div class="product-detail-combo-header">
                            <h2 class="product-detail-combo-title"><?php echo esc_html($titre_combo); ?></h2>
                            <p class="product-detail-combo-sub"><?php echo esc_html($sous_titre_combo); ?></p>
                        </div>

                        <div class="product-detail-combo-grid">
                            <?php foreach ($featured_posts as $post):
                                setup_postdata($post); // INDISPENSABLE pour utiliser the_title(), the_permalink()...

                                // On récupère le prix du produit lié
                                $combo_price = get_field('prix_produit', $post->ID);

                                // On l'ajoute au total (si le prix existe)
                                if ($combo_price) {
                                    $total_combo += (float) $combo_price;
                                }

                                // Image du produit lié
                                if (has_post_thumbnail($post->ID)) {
                                    $combo_img = get_the_post_thumbnail_url($post->ID, 'thumbnail');
                                } else {
                                    $combo_img = get_template_directory_uri() . '/assets/images/produits/img1.webp';
                                }
                            ?>
                                <div class="product-detail-combo-item">
                                    <a href="<?php the_permalink(); ?>" class="product-detail-combo-img-link">
                                        <?php if (has_post_thumbnail()) : ?>
                                            <?php the_post_thumbnail('medium'); ?>
                                        <?php else : ?>
                                            <img src="<?php echo get_template_directory_uri(); ?>/assets/images/produits/img1.webp" alt="<?php the_title(); ?>">
                                        <?php endif; ?>
                                    </a>

                                    <div class="product-detail-combo-info">
                                        <h3 class="product-detail-combo-name"><?php the_title(); ?></h3>

                                        <div class="product-detail-combo-meta">
                                            <span class="product-detail-combo-price">
                                                <?php echo $combo_price ? number_format((float)$combo_price, 2, ',', ' ') . '€' : '-'; ?>
                                            </span>

                                            <button
                                                class="product-detail-combo-cart-btn js-add-to-cart"
                                                type="button"
                                                aria-label="Ajouter <?php the_title(); ?>"
                                                data-id="<?php echo $post->ID; ?>"
                                                data-title="<?php echo get_the_title($post->ID); ?>"
                                                data-price="<?php echo esc_attr($combo_price); ?>"
                                                data-image="<?php echo esc_url($combo_img); ?>"
                                                data-variant=""
                                                data-qty="1"> <img src="<?php echo get_template_directory_uri(); ?>/assets/icons/panier-add.svg" alt="Ajouter">
                                            </button>
                                        </div>
                                    </div>
                                </div>

                            <?php endforeach;
                            wp_reset_postdata(); ?>

                            <div class="product-detail-combo-summary">
                                <div class="product-detail-combo-total-row">
                                    <span class="label"><?php echo esc_html($label_total); ?></span>
                                    <span class="value"><?php echo number_format($total_combo, 2, ',', ' '); ?>€</span>
                                </div>

                                <button class="product-detail-combo-add" type="button"><?php echo esc_html($btn_tout_ajouter); ?></button>
                            </div>
                        </div>

                    </div>
                <?php endif; ?>


            </div>
        </div> <?php
            endwhile; // Fin de la boucle principale
                ?>

</main>

<?php get_footer(); ?>