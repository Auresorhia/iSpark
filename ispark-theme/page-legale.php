<?php
/*
Template Name: Page Légale
*/
get_header(); ?>

<main id="primary" class="site-main legal-page">
    <div class="legal-container">

        <?php
        // 1. On récupère nos champs ACF
        $titre   = get_field('legal_title') ?: get_the_title(); // Si le champ ACF est vide, on prend le titre WordPress par défaut
        $date    = get_field('legal_date');
        $contenu = get_field('legal_content');
        ?>

        <header class="legal-header">
            <h1 class="legal-title"><?php echo esc_html($titre); ?></h1>

            <?php if ($date) : ?>
                <p class="legal-date">Dernière mise à jour : <?php echo esc_html($date); ?></p>
            <?php endif; ?>
        </header>

        <div class="legal-content">
            <?php
            // 2. On affiche le contenu
            if ($contenu) {
                echo $contenu; // Pas de esc_html ici, sinon tes paragraphes et textes en gras ne s'afficheront pas correctement !
            } else {
                echo '<p>Le contenu de cette page est en cours de rédaction.</p>';
            }
            ?>
        </div>

    </div>
</main>

<?php get_footer(); ?>