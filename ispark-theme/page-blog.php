<?php /* Template Name: Page Blog */ ?>
<?php get_header(); ?>

<?php
// 1. RÉCUPÉRATION DU TITRE DE LA PAGE (ACF)
$blog_title = get_field('blog_title') ?: 'Articles';
?>

<main id="primary" class="site-main">
	<section class="ispark-blog">
		<h1 class="ispark-blog__title"><?php echo esc_html($blog_title); ?></h1>

		<div class="ispark-blog__grid">
			<?php
			$query = new WP_Query(
				array(
					'post_type'      => 'post',
					'posts_per_page' => 6, // Tu peux changer ce chiffre si tu veux plus d'articles
					'orderby'        => 'date',
					'order'          => 'DESC',
				)
			);

			if ($query->have_posts()) :
				while ($query->have_posts()) :
					$query->the_post();

					// 2. RÉCUPÉRATION DU TEMPS DE LECTURE (ACF sur l'article)
					$read_time = get_field('reading_time') ?: '5 min.';
			?>
					<article class="ispark-blog-card">
						<a class="ispark-blog-card__link" href="<?php the_permalink(); ?>">
							<div class="ispark-blog-card__media">
								<?php if (has_post_thumbnail()) : ?>
									<?php the_post_thumbnail('medium'); ?>
								<?php else : ?>
									<img src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/images/produits/img8.webp" alt="">
								<?php endif; ?>
							</div>

							<h2 class="ispark-blog-card__title"><?php the_title(); ?></h2>

							<div class="ispark-blog-card__meta">
								<span class="ispark-blog-card__time"><?php echo esc_html($read_time); ?></span>
								<span class="ispark-blog-card__date"><?php echo esc_html(get_the_date('d/m/y')); ?></span>
							</div>
						</a>
					</article>
				<?php
				endwhile;
				wp_reset_postdata();
			else :
				?>
				<p class="ispark-blog__empty">Aucun article pour le moment.</p>
			<?php endif; ?>
		</div>
	</section>
</main>

<?php get_footer(); ?>