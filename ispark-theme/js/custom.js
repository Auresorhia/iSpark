document.addEventListener('DOMContentLoaded', function () {

    const cardStack = document.querySelector('[data-card-stack]');
    if (cardStack) {
        cardStack.addEventListener('click', function (e) {
            const card = e.target.closest('[data-card]');
            if (!card || !cardStack.contains(card)) return;

            cardStack.querySelectorAll('[data-card].is-active').forEach(el => el.classList.remove('is-active'));
            card.classList.add('is-active');
        });

        cardStack.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter' && e.key !== ' ') return;
            const card = e.target.closest('[data-card]');
            if (!card || !cardStack.contains(card)) return;
            e.preventDefault();

            cardStack.querySelectorAll('[data-card].is-active').forEach(el => el.classList.remove('is-active'));
            card.classList.add('is-active');
        });
    }

    /* =============================================================
       1. (EXISTANT) LOGIQUE VISUELLE : SÉLECTEUR QUANTITÉ PRODUIT
       ============================================================= */
    const qtyContainer = document.querySelector('.product-detail-qty');

    if (qtyContainer) {
        const btnMinus = qtyContainer.querySelector('.decrease');
        const btnPlus = qtyContainer.querySelector('.increase');
        const valueSpan = qtyContainer.querySelector('.product-detail-qty-value');

        // On récupère le stock max
        const maxStock = parseInt(qtyContainer.getAttribute('data-max'));

        btnMinus.addEventListener('click', function () {
            let currentQty = parseInt(valueSpan.innerText);
            if (currentQty > 1) {
                valueSpan.innerText = currentQty - 1;
            }
        });

        btnPlus.addEventListener('click', function () {
            let currentQty = parseInt(valueSpan.innerText);
            if (currentQty < maxStock) {
                valueSpan.innerText = currentQty + 1;
            } else {
                valueSpan.style.color = 'red';
                setTimeout(() => { valueSpan.style.color = ''; }, 300);
            }
        });
    }


    /* =============================================================
       2. LOGIQUE PANIER : VARIANTES & AJOUT (VERSION DEBUG)
       ============================================================= */

    // A. Gestion du clic sur les Variantes
    const variantButtons = document.querySelectorAll('.variant-option');
    const hiddenInputVariant = document.getElementById('selected-variant');

    if (variantButtons.length > 0) {
        variantButtons.forEach(btn => {
            btn.addEventListener('click', function () {
                variantButtons.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                if (hiddenInputVariant) hiddenInputVariant.value = this.dataset.value;
                console.log("Variante sélectionnée :", this.dataset.value);
            });
        });
        if (!document.querySelector('.variant-option.active')) {
            variantButtons[0].click();
        }
    }

    // B. Gestion du clic "Ajouter au panier"
    const addToCartBtns = document.querySelectorAll('.js-add-to-cart');

    // DEBUG : On vérifie si le script trouve les boutons
    console.log("SCRIPT CHARGÉ : Nombre de boutons 'Ajouter' trouvés :", addToCartBtns.length);

    addToCartBtns.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            console.log("--- CLIC DÉTECTÉ SUR AJOUTER AU PANIER ---");

            // 1. Récupération des données brutes
            console.log("Données du bouton :", this.dataset);

            const isMainProduct = this.classList.contains('product-detail-add');

            // 2. Variante
            let selectedVariant = '';
            if (isMainProduct && hiddenInputVariant) {
                selectedVariant = hiddenInputVariant.value;
            } else {
                selectedVariant = this.dataset.variant || '';
            }
            console.log("Variante retenue :", selectedVariant);

            // 3. Vérif Variante
            if (isMainProduct && variantButtons.length > 0 && !selectedVariant) {
                alert("Veuillez sélectionner une option.");
                return;
            }

            // 4. Quantité
            let quantityToAdd = 1;
            if (isMainProduct) {
                // On cherche le SPAN qui contient le chiffre
                const qtyDisplay = document.querySelector('.product-detail-qty-value');
                if (qtyDisplay) {
                    quantityToAdd = parseInt(qtyDisplay.innerText);
                    console.log("Quantité lue dans le SPAN :", quantityToAdd);
                } else {
                    console.error("ERREUR : Impossible de trouver .product-detail-qty-value");
                }
            }

            // 5. Création objet
            const product = {
                id: this.dataset.id,
                title: this.dataset.title,
                price: parseFloat(this.dataset.price),
                image: this.dataset.image,
                variant: selectedVariant,
                qty: quantityToAdd
            };
            console.log("Objet produit à ajouter :", product);

            // 6. Sauvegarde
            addToLocalStorage(product);
        });
    });

    const addComboBtn = document.querySelector('.product-detail-combo-add');
    if (addComboBtn) {
        addComboBtn.addEventListener('click', function (e) {
            e.preventDefault();

            const comboButtons = document.querySelectorAll('.product-detail-combo-cart-btn.js-add-to-cart');
            if (!comboButtons.length) {
                return;
            }

            comboButtons.forEach((btn) => {
                const product = {
                    id: btn.dataset.id,
                    title: btn.dataset.title,
                    price: parseFloat(btn.dataset.price),
                    image: btn.dataset.image,
                    variant: btn.dataset.variant || '',
                    qty: 1
                };

                addToLocalStorageSilent(product);
            });

            alert("Produits ajoutés au panier !");

            if (document.getElementById('cart-items-container')) {
                renderCartPage();
            }
        });
    }


    /* =============================================================
       3. (NOUVEAU) LOGIQUE PAGE PANIER : AFFICHAGE
       ============================================================= */
    const cartContainer = document.getElementById('cart-items-container');
    if (cartContainer) {
        renderCartPage();
    }


    /* =============================================================
       4. (EXISTANT) FORMULAIRE D'INSCRIPTION
       ============================================================= */
    const registerForm = document.querySelector('[data-ispark-register-form]');
    if (registerForm) {
        const messageEl = registerForm.querySelector('[data-ispark-register-message]');
        const submitBtn = registerForm.querySelector('button[type="submit"]');
        // --- DÉBUT DU BLOC DE DÉBOGAGE ---
        let ajaxUrl = '/wp-admin/admin-ajax.php'; // Valeur de secours par défaut

        // On vérifie si la variable PHP "isparkData" (définie dans functions.php) existe
        if (typeof isparkData !== 'undefined' && isparkData && isparkData.ajax_url) {
            console.log("✅ SUCCÈS : Variable PHP isparkData trouvée !", isparkData.ajax_url);
            ajaxUrl = isparkData.ajax_url;
        }
        // On vérifie si l'ancienne variable "isparkAjax" traîne encore
        else if (typeof isparkAjax !== 'undefined' && isparkAjax.ajaxUrl) {
            console.log("⚠️ ATTENTION : C'est l'ancienne variable isparkAjax qui est utilisée.");
            ajaxUrl = isparkAjax.ajaxUrl;
        }
        // Si aucune des deux n'existe, c'est grave
        else {
            console.error("❌ ERREUR FATALE : Aucune variable PHP trouvée. Le fichier functions.php n'a pas envoyé l'URL.");
        }
        // --- FIN DU BLOC ---

        const setMessage = (text, type) => {
            if (!messageEl) return;
            messageEl.textContent = text || '';
            messageEl.classList.remove('is-error', 'is-success');
            if (type === 'error') messageEl.classList.add('is-error');
            if (type === 'success') messageEl.classList.add('is-success');
            messageEl.hidden = !text;
        };

        registerForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            setMessage('', null);
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.setAttribute('aria-busy', 'true');
            }

            try {
                const formData = new FormData(this);
                if (typeof formData.set === 'function') {
                    formData.set('action', formData.get('action') || 'ispark_register');
                } else {
                    formData.append('action', formData.get('action') || 'ispark_register');
                }

                const res = await fetch(ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                const responseText = await res.text();
                let payload = null;
                try {
                    payload = responseText ? JSON.parse(responseText) : null;
                } catch (jsonErr) {
                    setMessage("Réponse invalide du serveur.", 'error');
                    return;
                }

                if (!payload) {
                    setMessage("Réponse invalide du serveur.", 'error');
                    return;
                }

                if (payload.success) {
                    setMessage((payload.data && payload.data.message) ? payload.data.message : 'Compte créé avec succès.', 'success');
                    if (payload.data && payload.data.redirectUrl) {
                        window.location.href = payload.data.redirectUrl;
                    }
                    return;
                }

                setMessage((payload.data && payload.data.message) ? payload.data.message : "Impossible de créer le compte.", 'error');
            } catch (err) {
                setMessage("Une erreur est survenue.", 'error');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.removeAttribute('aria-busy');
                }
            }
        });
    }

}); // FIN DU DOMContentLoaded


/* =============================================================
   FONCTIONS UTILITAIRES (HORS DU WRAPPER)
   Ces fonctions gèrent le LocalStorage et l'affichage Panier
   ============================================================= */

// 1. AJOUTER AU STORAGE
function addToLocalStorage(productToAdd) {
    let cart = JSON.parse(localStorage.getItem('ispark_cart')) || [];

    // Vérifie si le produit (ID + Variante) existe déjà
    const existingProductIndex = cart.findIndex(p => p.id === productToAdd.id && p.variant === productToAdd.variant);

    if (existingProductIndex > -1) {
        cart[existingProductIndex].qty += productToAdd.qty;
    } else {
        cart.push(productToAdd);
    }

    localStorage.setItem('ispark_cart', JSON.stringify(cart));

    // Feedback simple (On pourra faire mieux plus tard)
    alert("Produit ajouté au panier !");

    // Si on est sur la page panier, on rafraichit
    if (document.getElementById('cart-items-container')) {
        renderCartPage();
    }
}

function addToLocalStorageSilent(productToAdd) {
    let cart = JSON.parse(localStorage.getItem('ispark_cart')) || [];

    const existingProductIndex = cart.findIndex(p => p.id === productToAdd.id && p.variant === productToAdd.variant);

    if (existingProductIndex > -1) {
        cart[existingProductIndex].qty += productToAdd.qty;
    } else {
        cart.push(productToAdd);
    }

    localStorage.setItem('ispark_cart', JSON.stringify(cart));
}

// 2. AFFICHER LA PAGE PANIER
function renderCartPage() {
    const cart = JSON.parse(localStorage.getItem('ispark_cart')) || [];
    const container = document.getElementById('cart-items-container');
    const emptyState = document.getElementById('cart-empty-state');
    const fullState = document.getElementById('cart-full-state');
    const template = document.getElementById('cart-item-template');

    container.innerHTML = ''; // Reset

    // Affichage Vide ou Plein
    if (cart.length === 0) {
        if (emptyState) emptyState.style.display = 'block';
        if (fullState) fullState.style.display = 'none';
        updateTotals(0);
        return;
    }

    if (emptyState) emptyState.style.display = 'none';
    if (fullState) fullState.style.display = 'block';

    let subtotal = 0;

    cart.forEach((product, index) => {
        // Cloner le template HTML
        const clone = template.content.cloneNode(true);

        clone.querySelector('.cart-item-title').textContent = product.title;
        clone.querySelector('.cart-item-variant').textContent = product.variant;
        clone.querySelector('.img-product').src = product.image;

        // Formattage Prix
        const priceFormatted = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(product.price);
        clone.querySelector('.cart-item-price').textContent = priceFormatted;

        // Input Quantité
        const inputQty = clone.querySelector('.qty-input');
        inputQty.value = product.qty;

        // Événements boutons Panier
        clone.querySelector('.cart-remove-btn').addEventListener('click', () => {
            removeItemFromCart(index);
        });

        clone.querySelector('.qty-minus').addEventListener('click', () => {
            updateItemQty(index, product.qty - 1);
        });

        clone.querySelector('.qty-plus').addEventListener('click', () => {
            updateItemQty(index, product.qty + 1);
        });

        subtotal += product.price * product.qty;
        container.appendChild(clone);
    });

    updateTotals(subtotal);
}

// 3. METTRE À JOUR LES TOTAUX
function updateTotals(subtotal) {
    const shipping = 1.49;
    const total = subtotal > 0 ? subtotal + shipping : 0; // Si sous-total est 0, total est 0

    const elSub = document.getElementById('cart-subtotal');
    const elTotal = document.getElementById('cart-total-ttc');

    if (elSub && elTotal) {
        const format = (n) => new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(n);
        elSub.textContent = format(subtotal);
        elTotal.textContent = format(total);
    }
}

// 4. SUPPRIMER UN ARTICLE
function removeItemFromCart(index) {
    let cart = JSON.parse(localStorage.getItem('ispark_cart')) || [];
    cart.splice(index, 1);
    localStorage.setItem('ispark_cart', JSON.stringify(cart));
    renderCartPage();
}

// 5. MODIFIER QUANTITÉ (DANS LE PANIER)
function updateItemQty(index, newQty) {
    if (newQty < 1) return;
    let cart = JSON.parse(localStorage.getItem('ispark_cart')) || [];
    cart[index].qty = newQty;
    localStorage.setItem('ispark_cart', JSON.stringify(cart));
    renderCartPage();
}


document.addEventListener('DOMContentLoaded', function () {

    /* =============================================================
       A. FONCTIONS GLOBALES (UTILITAIRES)
       ============================================================= */

    // Fonction globale pour changer d'étape
    window.goToStep = function (stepNumber) {
        // Masquer toutes les sections (via classes uniquement)
        document.querySelectorAll('.checkout-section').forEach(el => {
            el.classList.add('is-hidden');
            el.classList.remove('active');
            if (el.style && el.style.display) el.style.display = '';
        });
        document.querySelectorAll('.checkout-steps .step').forEach(el => el.classList.remove('active'));

        // Afficher la bonne section
        if (stepNumber === 1) {
            const step1 = document.getElementById('step-1-address');
            if (step1) {
                step1.classList.remove('is-hidden');
                step1.classList.add('active');
            }
        }
        if (stepNumber === 2) {
            const step2 = document.getElementById('step-2-payment');
            if (step2) {
                step2.classList.remove('is-hidden');
                step2.classList.add('active');
            }
            loadCheckoutCart(); // Charger le panier
        }
        if (stepNumber === 3) {
            const step3 = document.getElementById('step-3-success');
            if (step3) {
                step3.classList.remove('is-hidden');
                step3.classList.add('active');
            }
        }

        // Mettre à jour la barre de progression
        for (let i = 1; i <= stepNumber; i++) {
            const stepEl = document.getElementById('step-indic-' + i);
            if (stepEl) stepEl.classList.add('active');
        }
    };

    // Vérification Regex Téléphone (France)
    function validatePhone(phone) {
        const regex = /^(?:(?:\+|00)33|0)\s*[1-9](?:[\s.-]*\d{2}){4}$/;
        return regex.test(phone);
    }

    function togglePhoneError(show) {
        const input = document.getElementById('input-phone');
        const msg = document.getElementById('phone-error');
        if (!input || !msg) return;

        if (show) {
            input.classList.add('input-error');
            msg.classList.remove('is-hidden');
        } else {
            input.classList.remove('input-error');
            msg.classList.add('is-hidden');
        }
    }

    // Charger le panier depuis LocalStorage
    function loadCheckoutCart() {
        const container = document.getElementById('checkout-cart-list');
        if (!container) return;

        const subtotalEl = document.getElementById('checkout-subtotal-amount');
        const totalBottomEl = document.getElementById('checkout-total-amount-bottom');

        const cart = JSON.parse(localStorage.getItem('ispark_cart')) || [];
        container.innerHTML = '';

        let subtotal = 0;
        cart.forEach(item => {
            const itemRow = document.createElement('div');
            itemRow.className = 'checkout-item-row';
            const price = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(item.price);

            itemRow.innerHTML = `
                <button type="button" class="checkout-item-remove" aria-label="Supprimer">×</button>
                <img src="${item.image}" class="checkout-item-img" alt="">
                <div>
                    <strong>${item.title}</strong><br>
                    <small>${item.variant} x ${item.qty}</small>
                </div>
                <div class="checkout-item-price">${price}</div>
            `;

            const removeBtn = itemRow.querySelector('.checkout-item-remove');
            if (removeBtn) {
                removeBtn.addEventListener('click', function () {
                    let nextCart = JSON.parse(localStorage.getItem('ispark_cart')) || [];

                    const idx = nextCart.findIndex(p => p.id === item.id && p.variant === item.variant);
                    if (idx > -1) {
                        nextCart.splice(idx, 1);
                        localStorage.setItem('ispark_cart', JSON.stringify(nextCart));
                    }

                    loadCheckoutCart();
                });
            }

            container.appendChild(itemRow);
            subtotal += item.price * item.qty;
        });

        const shipping = 1.49;
        const total = subtotal + shipping;

        const formatEur = (n) => new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(n);

        console.log('[ispark] loadCheckoutCart totals', { subtotal, total, subtotalElFound: !!subtotalEl, totalElFound: !!totalBottomEl });

        if (subtotalEl) {
            subtotalEl.textContent = formatEur(subtotal);
        }

        if (totalBottomEl) {
            totalBottomEl.textContent = formatEur(total);
        }

        if (!subtotalEl || !totalBottomEl) {
            const totalsBox = document.querySelector('.checkout-bottom-totals');
            if (totalsBox) {
                const rows = totalsBox.querySelectorAll('.checkout-bottom-row');
                const subtotalRow = rows && rows.length >= 2 ? rows[1] : null;
                const totalRow = totalsBox.querySelector('.checkout-bottom-row.checkout-bottom-total');

                if (subtotalRow) {
                    const spans = subtotalRow.querySelectorAll('span');
                    const valueSpan = spans && spans.length >= 2 ? spans[1] : null;
                    if (valueSpan && !subtotalEl) valueSpan.textContent = formatEur(subtotal);
                }

                if (totalRow) {
                    const spans = totalRow.querySelectorAll('span');
                    const valueSpan = spans && spans.length >= 2 ? spans[1] : null;
                    if (valueSpan && !totalBottomEl) valueSpan.textContent = formatEur(total);
                }
            }
        }
    }


    /* =============================================================
       B. GESTION ADRESSE DE LIVRAISON (MODIFIER / ENREGISTRER)
       ============================================================= */
    const btnEditAddr = document.getElementById('btn-edit-address');
    const btnSaveLocal = document.getElementById('btn-save-local');
    const viewStatic = document.getElementById('address-static-view');
    const viewEdit = document.getElementById('address-edit-view');
    const inputPhone = document.getElementById('input-phone');

    if (btnEditAddr && viewStatic && viewEdit) {
        // Initialisation : si vide, ouvrir le mode édition
        const addressText = viewStatic.innerText.trim();
        if (addressText.includes('Aucune adresse') || addressText === '') {
            viewStatic.classList.add('is-hidden');
            viewEdit.classList.remove('is-hidden');
            btnEditAddr.classList.add('is-hidden');
            if (inputPhone) inputPhone.disabled = false;
        }

        // Clic MODIFIER
        btnEditAddr.addEventListener('click', function () {
            viewStatic.classList.add('is-hidden');
            viewEdit.classList.remove('is-hidden');
            this.classList.add('is-hidden');
            if (inputPhone) {
                inputPhone.disabled = false;
                inputPhone.style.backgroundColor = '#fff';
            }
        });

        // Clic ENREGISTRER
        if (btnSaveLocal) {
            btnSaveLocal.addEventListener('click', function () {
                // Vérif Tel
                const phoneVal = inputPhone ? inputPhone.value.trim() : '';
                if (inputPhone && !validatePhone(phoneVal)) {
                    togglePhoneError(true);
                    return;
                } else {
                    togglePhoneError(false);
                }

                // Mise à jour visuelle
                const newName = document.getElementById('input-fullname').value;
                const newAddr = document.getElementById('input-address').value;
                const addrHtml = `<strong>${newName}</strong><br>${newAddr.replace(/\n/g, '<br>')}`;

                const staticDisplays = document.querySelectorAll('#card-delivery .address-display, #checkout-delivery-summary .address-display');
                if (staticDisplays && staticDisplays.length) {
                    staticDisplays.forEach((el) => {
                        el.innerHTML = addrHtml;
                    });
                }

                const phoneStep2 = document.getElementById('input-phone-step2');
                if (phoneStep2 && inputPhone) {
                    phoneStep2.value = inputPhone.value;
                }

                // Fermer
                viewEdit.classList.add('is-hidden');
                viewStatic.classList.remove('is-hidden');
                btnEditAddr.classList.remove('is-hidden');
                btnEditAddr.textContent = 'Modifier';

                if (inputPhone) {
                    inputPhone.disabled = true;
                    inputPhone.style.backgroundColor = '#f4f6f8';
                }
            });
        }
    }

    // Retirer l'erreur tel quand on écrit
    if (inputPhone) {
        inputPhone.addEventListener('input', function () {
            if (this.classList.contains('input-error')) togglePhoneError(false);
        });
    }


    /* =============================================================
       C. GESTION ADRESSE DE FACTURATION
       ============================================================= */
    const btnEditBill = document.getElementById('btn-edit-billing');
    const btnSaveBill = document.getElementById('btn-save-billing');
    const viewStaticBill = document.getElementById('billing-static-view');
    const viewEditBill = document.getElementById('billing-edit-view');
    const cbSameAddr = document.getElementById('cb-same-address');
    const manualFields = document.getElementById('billing-manual-fields');

    if (btnEditBill && viewStaticBill && viewEditBill) {
        // Clic MODIFIER
        btnEditBill.addEventListener('click', function () {
            viewStaticBill.classList.add('is-hidden');

            viewEditBill.classList.remove('is-hidden');
            this.classList.add('is-hidden');
        });

        // Toggle CHECKBOX
        if (cbSameAddr) {
            cbSameAddr.addEventListener('change', function () {
                if (this.checked) {
                    manualFields.classList.add('is-hidden');
                } else {
                    manualFields.classList.remove('is-hidden');
                }
            });
        }

        // Clic ENREGISTRER
        if (btnSaveBill) {
            btnSaveBill.addEventListener('click', function () {
                const displayEl = document.getElementById('billing-text-display');
                const displayElStep2 = document.querySelector('#checkout-billing-summary .same-address-text');

                if (!displayEl) {
                    return;
                }

                const sameChecked = cbSameAddr ? cbSameAddr.checked : true;

                if (sameChecked) {
                    displayEl.innerHTML = "Identique à l’adresse de livraison";
                    displayEl.style.fontWeight = 'normal';
                    if (displayElStep2) {
                        displayElStep2.textContent = "Identique à l’adresse de livraison";
                    }
                } else {
                    const bName = document.getElementById('input-billing-name').value;
                    const bAddr = document.getElementById('input-billing-address').value;
                    if (bName.trim() === '' || bAddr.trim() === '') {
                        alert("Merci de remplir l'adresse de facturation ou de cocher 'Identique'.");
                        return;
                    }
                    const billHtml = `<strong>${bName}</strong><br>${bAddr.replace(/\n/g, '<br>')}`;
                    displayEl.innerHTML = billHtml;
                    if (displayElStep2) {
                        displayElStep2.innerHTML = billHtml;
                    }
                }
                viewEditBill.classList.add('is-hidden');
                viewStaticBill.classList.remove('is-hidden');
                btnEditBill.classList.remove('is-hidden');
                btnEditBill.textContent = 'Modifier';
            });
        }
    }


    /* =============================================================
           D. NAVIGATION & PAIEMENT (CORRIGÉ)
           ============================================================= */

    // 1. Bouton "CONTINUER" (Vers étape 2)
    const btnNextStep = document.getElementById('btn-next-step');
    if (btnNextStep) {
        btnNextStep.addEventListener('click', function () {
            // Petite vérif du téléphone avant de passer à la suite
            const phoneInput = document.getElementById('input-phone');
            if (phoneInput) {
                const phoneVal = phoneInput.value.trim();
                if (typeof validatePhone === 'function' && !validatePhone(phoneVal)) {
                    if (typeof togglePhoneError === 'function') togglePhoneError(true);
                    phoneInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                if (typeof togglePhoneError === 'function') togglePhoneError(false);
            }
            goToStep(2);
        });
    }

    // 2. Bouton "RETOUR" (Vers étape 1)
    const btnBack = document.getElementById('btn-back-to-address');
    if (btnBack) {
        btnBack.addEventListener('click', function () {
            goToStep(1);
        });
    }

    // 2b. Boutons "MODIFIER" en étape 2 (VERSION DEBUG)

    // --- TEST BOUTON ADRESSE ---
    const btnEditAddrStep2 = document.getElementById('btn-edit-address-step2');
    console.log("🔍 Recherche du bouton 'btn-edit-address-step2' :", btnEditAddrStep2); // Doit afficher l'élément HTML, pas "null"

    if (btnEditAddrStep2) {
        btnEditAddrStep2.addEventListener('click', function (e) {
            console.log('🔥 CLICK DETECTÉ');
            if (e && typeof e.preventDefault === 'function') e.preventDefault();

            if (typeof window.goToStep === 'function') {
                window.goToStep(1);
            }

            setTimeout(() => {
                const btnEditAddrStep1 = document.getElementById('btn-edit-address');
                if (btnEditAddrStep1) {
                    btnEditAddrStep1.click();
                    btnEditAddrStep1.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, 100);
        });
    }

    const btnEditBillStep2 = document.getElementById('btn-edit-billing-step2');
    if (btnEditBillStep2) {
        btnEditBillStep2.addEventListener('click', function (e) {
            console.log('🔥 CLICK DETECTÉ');
            if (e && typeof e.preventDefault === 'function') e.preventDefault();

            if (typeof window.goToStep === 'function') {
                window.goToStep(1);
            }

            setTimeout(() => {
                const btnEditBillStep1 = document.getElementById('btn-edit-billing');
                if (btnEditBillStep1) {
                    btnEditBillStep1.click();
                    btnEditBillStep1.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }, 100);
        });
    }

    // 3. SOUMISSION "PAYER"
    // On écoute l'envoi du formulaire pour injecter le JSON du panier juste avant que ça parte
    const checkoutForm = document.getElementById('checkout-form');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function (e) {
            // ATTENTION : On ne met PAS e.preventDefault() ici, car on veut que le formulaire parte !

            const phoneInput = document.getElementById('input-phone');
            if (phoneInput && phoneInput.disabled) {
                phoneInput.disabled = false;
            }

            const cart = localStorage.getItem('ispark_cart');
            const hiddenInput = document.getElementById('hidden-cart-data');
            if (hiddenInput) {
                hiddenInput.value = cart;
            } else {
                console.error("Erreur : Champ caché 'hidden-cart-data' introuvable !");
                e.preventDefault();
                alert("Erreur technique : Impossible de valider le panier.");
            }
        });
    }


    /* =============================================================
       E. ACTIVATION DU BOUTON "COMMANDER" (Redirection)
       ============================================================= */
    const btnCheckout = document.getElementById('btn-checkout');
    if (btnCheckout) {
        btnCheckout.addEventListener('click', function (e) {
            e.preventDefault();

            const cart = JSON.parse(localStorage.getItem('ispark_cart')) || [];
            if (cart.length === 0) {
                alert("Votre panier est vide ! Ajoutez des produits avant de commander.");
                return;
            }

            window.location.href = '/validation/';
        });
    }
});


/* =============================================================
   GESTION DES NOTES (RATING)
   ============================================================= */
document.addEventListener('DOMContentLoaded', function () {

    const btnRate = document.getElementById('btn-submit-rating');

    if (btnRate) {
        btnRate.addEventListener('click', function (e) {
            e.preventDefault();

            // 1. Trouver l'étoile cochée
            const selectedStar = document.querySelector('.star-rating-input input:checked');

            if (!selectedStar) {
                alert("Veuillez sélectionner une étoile !");
                return;
            }

            const ratingValue = selectedStar.value;
            const productId = this.dataset.id;

            // On désactive le bouton pour éviter le double clic
            this.disabled = true;
            this.textContent = "Envoi...";

            // 2. Préparer l'envoi AJAX
            // On vérifie qu'on a bien l'URL (via ta variable isparkData)
            const ajaxUrl = (typeof isparkData !== 'undefined' && isparkData.ajax_url) ? isparkData.ajax_url : '/wp-admin/admin-ajax.php';

            const formData = new FormData();
            formData.append('action', 'ispark_submit_rating'); // Le nom de la fonction PHP
            formData.append('product_id', productId);
            formData.append('rating', ratingValue);

            // 3. Envoyer
            fetch(ajaxUrl, {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Masquer le formulaire et afficher le message
                        document.getElementById('rating-form-wrapper').style.display = 'none';
                        const msg = document.getElementById('rating-success-message');
                        msg.style.display = 'block';
                        msg.textContent = data.data.message;

                        // Mettre à jour le texte de la moyenne (optionnel mais cool)
                        const textDisplay = document.getElementById('rating-text-display');
                        if (textDisplay && data.data.new_text) {
                            textDisplay.textContent = data.data.new_text;
                        }
                    } else {
                        alert("Erreur : " + data.data.message);
                        btnRate.disabled = false;
                        btnRate.textContent = "Noter";
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert("Une erreur technique est survenue.");
                });
        });
    }
});