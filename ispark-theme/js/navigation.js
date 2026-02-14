/**
 * File navigation.js.
 * Optimisé pour ISpark : Menu principal + Filtres produits
 */
( function() {
    const siteNavigation = document.getElementById( 'site-navigation' );

    // --- LOGIQUE DU MENU PRINCIPAL (EXISTANTE) ---
    if ( siteNavigation ) {
        const button = siteNavigation.getElementsByTagName( 'button' )[ 0 ];
        const menu   = siteNavigation.getElementsByTagName( 'ul' )[ 0 ];

        if ( 'undefined' !== typeof button && 'undefined' !== typeof menu ) {
            if ( ! menu.classList.contains( 'nav-menu' ) ) {
                menu.classList.add( 'nav-menu' );
            }

            button.addEventListener( 'click', function() {
                siteNavigation.classList.toggle( 'toggled' );
                button.setAttribute( 'aria-expanded', siteNavigation.classList.contains( 'toggled' ) );
            } );

            // Fermer si on clique ailleurs
            document.addEventListener( 'click', function( event ) {
                if ( ! siteNavigation.contains( event.target ) ) {
                    siteNavigation.classList.remove( 'toggled' );
                    button.setAttribute( 'aria-expanded', 'false' );
                }
            } );
        }
    }

    // --- NOUVELLE LOGIQUE : FILTRES PRODUITS ---
    const filterToggle = document.getElementById( 'toggle-filters' );
    const filterContent = document.getElementById( 'filters-content' );

    if ( filterToggle && filterContent ) {
        filterToggle.addEventListener( 'click', function() {
            filterContent.classList.toggle( 'active' );
            filterToggle.classList.toggle( 'is-open' );
            
            // On change l'accessibilité du bouton filtres
            const expanded = filterToggle.classList.contains( 'is-open' );
            filterToggle.setAttribute( 'aria-expanded', expanded );
        } );
    }

    // Gestion du focus (TAB) - Gardée pour l'accessibilité
    // ... (le reste de tes fonctions focus/blur peut rester tel quel en bas du fichier)
}() );
