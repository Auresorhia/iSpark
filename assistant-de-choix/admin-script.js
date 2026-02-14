document.addEventListener("DOMContentLoaded", function () {  //Attends que toute la page HTML soit chargée

    if (typeof adcAdminConfig === 'undefined') return;// vérifié si le colis php est bien arrivé

    var container = document.getElementById('adc-builder-container');
    var hiddenTextarea = document.getElementById('adc_scenario_json_hidden');
    var addBtn = document.getElementById('adc-add-step-btn');

    var taxData = adcAdminConfig.taxData;// toutes les catégories
    var baseUrl = adcAdminConfig.baseUrl;//url de la page de recherche

    var scenarioData = {};
    try {
        scenarioData = JSON.parse(adcAdminConfig.savedJson);
    } catch (e) {
        scenarioData = {};
    }
    saveToHidden();

    function renderInterface() {
        container.innerHTML = '';

        Object.keys(scenarioData).forEach(function (stepKey) {
            var step = scenarioData[stepKey];

            var stepListHTML = '<option value="end"> Terminer et Filtrer les produits</option>';
            Object.keys(scenarioData).forEach(function (sKey) {
                if (sKey !== stepKey) stepListHTML += '<option value="' + sKey + '"> Question suivante : ' + sKey + '</option>';
            });

            var card = document.createElement('div');
            card.className = 'adc-step-card';

            var deleteBtnHTML = (stepKey !== 'start') ? '<button type="button" class="delete-step-btn">Supprimer</button>' : '';

            card.innerHTML = `
                <div class="adc-step-header">
                    <span>${stepKey}</span>
                    ${deleteBtnHTML}
                </div>
                <div class="adc-card-body">
                    <div class="adc-input-group">
                        <label>La question posée :</label>
                        <input type="text" class="widefat step-question-input" value="${step.question.replace(/"/g, '&quot;')}" placeholder="Ex: Quelle surface ?">
                    </div>
                    
                    <div class="adc-input-group">
                        <label>Les réponses possibles :</label>
                        <div class="adc-options-list"></div>
                        <button type="button" class="button-small add-opt-btn" style="margin-top:10px; width:100%">+ Ajouter une réponse</button>
                    </div>
                </div>
            `;

            if (stepKey !== 'start') {
                card.querySelector('.delete-step-btn').addEventListener('click', function () {
                    if (confirm('Supprimer l\'étape ' + stepKey + ' ?')) { delete scenarioData[stepKey]; saveToHidden(); renderInterface(); }
                });
            }
            card.querySelector('.step-question-input').addEventListener('change', function (e) {
                scenarioData[stepKey].question = e.target.value;
                saveToHidden();
            });
            card.querySelector('.add-opt-btn').addEventListener('click', function () {
                scenarioData[stepKey].options.push({ label: "", next: "end", url: "" });
                saveToHidden();
                renderInterface();
            });

            var optsContainer = card.querySelector('.adc-options-list');
            step.options.forEach(function (opt, index) {
                drawOptionRow(optsContainer, stepKey, index, opt, stepListHTML);
            });
            container.appendChild(card);
        });
    }


    function drawOptionRow(container, stepKey, index, opt, stepListHTML) {
        var row = document.createElement('div');
        row.className = 'adc-option-row';

        var isEnd = (!opt.next || opt.next === 'end');
        var configBtnStyle = isEnd ? 'inline-block' : 'none';
        var activeClass = (opt.url && opt.url.length > 5) ? 'active' : '';

        row.innerHTML = `
            <input type="text" class="widefat adc-label-input" placeholder="Texte bouton" value="${opt.label.replace(/"/g, '&quot;')}">
            <select class="adc-action-select widefat">${stepListHTML}</select>
            <span class="dashicons dashicons-trash delete-opt-btn" style="cursor:pointer; color:#b32d2e;"></span>

            <button type="button" class="adc-toggle-filters ${activeClass}" style="display:${configBtnStyle}">⚙️ Configurer les filtres</button>
            
            <div class="adc-filters-panel">
                <div class="adc-filters-grid"></div>
                <div style="display:none;">
                    <span class="adc-debug-url">${opt.url || 'Aucun'}</span>
                </div>
            </div>
        `;

        var select = row.querySelector('.adc-action-select');
        var toggleBtn = row.querySelector('.adc-toggle-filters');
        var panel = row.querySelector('.adc-filters-panel');
        var debugSpan = row.querySelector('.adc-debug-url');

        select.value = opt.next || 'end';

        var gridContainer = row.querySelector('.adc-filters-grid');

        Object.keys(taxData).forEach(function (taxSlug) {
            var group = taxData[taxSlug];
            var col = document.createElement('div');
            col.className = 'adc-filter-col';

            var htmlContent = `<h4>${group.label}</h4>`;

            group.terms.forEach(function (term) {
                var paramCheck = group.url_param + '[]=' + term.slug;
                var isChecked = (opt.url && opt.url.indexOf(paramCheck) !== -1) ? 'checked' : '';

                htmlContent += `
                    <label class="adc-checkbox-label">
                        <input type="checkbox" class="adc-term-checkbox" 
                            data-param="${group.url_param}" 
                            data-slug="${term.slug}" 
                            ${isChecked}>
                        ${term.name}
                    </label>
                `;
            });

            col.innerHTML = htmlContent;
            gridContainer.appendChild(col);
        });

        toggleBtn.addEventListener('click', function () { panel.classList.toggle('active'); });

        select.addEventListener('change', function (e) {
            var val = e.target.value;
            scenarioData[stepKey].options[index].next = val;
            if (val === 'end') {
                toggleBtn.style.display = 'inline-block';
            } else {
                toggleBtn.style.display = 'none';
                panel.classList.remove('active');
            }
            saveToHidden();
        });

        row.querySelector('.adc-label-input').addEventListener('change', function (e) {
            scenarioData[stepKey].options[index].label = e.target.value;
            saveToHidden();
        });

        var checkboxes = row.querySelectorAll('.adc-term-checkbox');
        checkboxes.forEach(function (cb) {
            cb.addEventListener('change', function () {
                var newParams = [];
                checkboxes.forEach(function (c) {
                    if (c.checked) newParams.push(c.dataset.param + '[]=' + c.dataset.slug);
                });

                if (newParams.length > 0) {
                    var finalUrl = baseUrl + '?' + newParams.join('&');
                    scenarioData[stepKey].options[index].url = finalUrl;
                    debugSpan.innerText = finalUrl;
                    toggleBtn.classList.add('active');
                    toggleBtn.innerText = "Filtres (" + newParams.length + ")";
                } else {
                    scenarioData[stepKey].options[index].url = "";
                    debugSpan.innerText = "Aucun";
                    toggleBtn.classList.remove('active');
                    toggleBtn.innerText = "Configurer les filtres";
                }
                saveToHidden();
            });
        });

        row.querySelector('.delete-opt-btn').addEventListener('click', function () {
            if (confirm('Supprimer ?')) { scenarioData[stepKey].options.splice(index, 1); saveToHidden(); renderInterface(); }
        });

        container.appendChild(row);
    }

    if (addBtn) {
        addBtn.addEventListener('click', function () {
            var name = prompt("Donnez un ID unique pour cette étape (ex: etape_cuir) :");
            if (name) {
                var clean = name.toLowerCase().replace(/[^a-z0-9_]/g, '_');
                if (!scenarioData[clean]) { scenarioData[clean] = { question: "", options: [] }; saveToHidden(); renderInterface(); }
            }
        });
    }

    function saveToHidden() {
        hiddenTextarea.value = JSON.stringify(scenarioData);
    }
    renderInterface();
});