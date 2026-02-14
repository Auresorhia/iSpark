<?php
/* Template Name: Page Mot de passe oublié */

// 1. RÉCUPÉRATION DES CHAMPS ACF
$titre          = get_field('lostpass_title') ?: 'Mot de passe oublié ?';
$desc_visiteur  = get_field('lostpass_desc') ?: 'Entrez votre email pour recevoir le lien de réinitialisation.';
$desc_logged    = get_field('lostpass_desc_logged') ?: 'Saisissez votre email.';

$lbl_email      = get_field('label_email') ?: 'Email';
$ph_email       = get_field('placeholder_email') ?: 'Votre adresse email';
$btn_submit     = get_field('btn_submit') ?: 'Envoyer le lien';
$txt_cancel     = get_field('link_cancel') ?: 'Annuler et se connecter';

// Messages
$msg_success_txt = get_field('msg_success') ?: 'Si un compte existe à cette adresse, vous recevrez un lien dans quelques instants.';
$err_security    = get_field('msg_err_security') ?: 'Erreur de sécurité.';
$err_empty       = get_field('msg_err_empty') ?: 'Veuillez entrer une adresse email.';
$err_not_found   = get_field('msg_err_not_found') ?: 'Aucun compte ne correspond à cet email.';


$message_success = '';
$message_error   = '';

// Pré-remplissage si connecté
$default_login = '';
if (is_user_logged_in()) {
    $current_user = wp_get_current_user();
    $default_login = $current_user->user_email;
}

// 2. TRAITEMENT DU FORMULAIRE
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ispark_lostpass_nonce'])) {

    if (! wp_verify_nonce($_POST['ispark_lostpass_nonce'], 'ispark_lostpass_action')) {
        $message_error = $err_security;
    } else {

        $user_login = sanitize_text_field($_POST['user_login']);

        if (empty($user_login)) {
            $message_error = $err_empty;
        } else {

            // Fonction WordPress native pour gérer la récupération
            $errors = retrieve_password();

            if (is_wp_error($errors)) {
                $error_message_wp = $errors->get_error_message();

                // On mappe les erreurs WP vers tes messages ACF
                if (strpos($error_message_wp, 'empty') !== false) {
                    $message_error = $err_empty;
                } elseif (strpos($error_message_wp, 'Invalid') !== false) {
                    $message_error = $err_not_found;
                } else {
                    // Fallback sur le message WP si c'est une erreur inconnue
                    $message_error = $error_message_wp;
                }
            } else {
                // Succès : L'email est parti (ou simulé en local)
                $message_success = $msg_success_txt;
            }
        }
    }
}

get_header();
?>

<main id="primary" class="site-main">
    <section class="ispark-account ispark-auth">
        <div class="ispark-account__container is-small">

            <h1 class="ispark-account__title"><?php echo esc_html($titre); ?></h1>

            <?php if (is_user_logged_in()) : ?>
                <p class="ispark-account__desc"><?php echo esc_html($desc_logged); ?></p>
            <?php else : ?>
                <p class="ispark-account__desc"><?php echo esc_html($desc_visiteur); ?></p>
            <?php endif; ?>

            <?php if ($message_success) : ?>
                <div class="ispark-message-success-box">
                    <?php echo esc_html($message_success); ?>
                </div>
            <?php else : ?>

                <?php if ($message_error) : ?>
                    <div class="ispark-message-error-plain">
                        <?php echo esc_html($message_error); ?>
                    </div>
                <?php endif; ?>

                <form class="ispark-account__form" method="post" action="">
                    <?php wp_nonce_field('ispark_lostpass_action', 'ispark_lostpass_nonce'); ?>

                    <div class="ispark-account__field">
                        <label class="screen-reader-text" for="user_login"><?php echo esc_html($lbl_email); ?></label>
                        <input id="user_login" name="user_login" type="text"
                            placeholder="<?php echo esc_attr($ph_email); ?>"
                            value="<?php echo esc_attr($default_login); ?>" required>
                    </div>

                    <button class="ispark-account__btn is-primary" type="submit"><?php echo esc_html($btn_submit); ?></button>

                    <?php
                    // Récupération dynamique de l'URL de la page de connexion
                    $ispark_login_page = get_pages([
                        'meta_key'   => '_wp_page_template',
                        'meta_value' => 'page-login.php',
                        'number'     => 1,
                    ]);
                    $ispark_login_url = wp_login_url(); // Fallback
                    if (! empty($ispark_login_page)) {
                        $ispark_login_url = get_permalink($ispark_login_page[0]->ID);
                    }
                    ?>

                    <div class="ispark-auth__links ispark-auth-links">
                        <a href="<?php echo esc_url($ispark_login_url); ?>"><?php echo esc_html($txt_cancel); ?></a>
                    </div>
                </form>

            <?php endif; ?>
        </div>
    </section>
</main>

<?php get_footer(); ?>