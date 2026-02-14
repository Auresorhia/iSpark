var SCENARIO = {};

if (typeof adcConfig !== 'undefined' && adcConfig.scenarioData) {
  SCENARIO = adcConfig.scenarioData;
} else {
  SCENARIO = {
    "start": {
      question: "L'assistant n'est pas configuré.",
      options: []
    }
  };
}

var PLUGIN_URL = (typeof adcConfig !== 'undefined' && adcConfig.pluginUrl) ? adcConfig.pluginUrl : '';

var statusWidget = {
  visible: false,
  step: 'start',
  history: [],
  typingTimerId: null
};

function clearTypingTimer() {
  if (statusWidget.typingTimerId) {
    window.clearTimeout(statusWidget.typingTimerId);
    statusWidget.typingTimerId = null;
  }
}

function createEl(tag, className, text) {
  var el = document.createElement(tag);
  if (className) el.className = className;
  if (typeof text !== 'undefined' && text !== null) el.textContent = text;
  return el;
}

function updateStatus(nouveauStep, nouvelleVisibilite) {
  var stepAvant = statusWidget.step;

  if (nouveauStep !== null) {
    if (nouveauStep !== stepAvant) {
      statusWidget.history.push(stepAvant);
    }
    statusWidget.step = nouveauStep;
  }

  if (nouvelleVisibilite !== null) {
    statusWidget.visible = nouvelleVisibilite;
  }

  if (statusWidget.visible !== true) {
    clearTypingTimer();
  }

  drawWidget();
}

function goBackOneStep() {
  if (statusWidget.history.length > 0) {
    var prev = statusWidget.history.pop();
    statusWidget.step = prev;
    drawWidget();
  } else {
    statusWidget.step = 'start';
    drawWidget();
  }
}

function onOptionClick(option) {
  if (!option.next || option.next === 'end') {
    if (option.url && option.url !== "") {
      window.location.href = option.url;
    } else {
      alert("Oups, aucun lien configuré !");
    }
  } else {
    if (SCENARIO[option.next]) {
      updateStatus(option.next, null);
    } else {
      console.error("Erreur : Etape introuvable dans le scénario.");
    }
  }
}

function renderWelcome(messagesEl) {
  var robotAvatarUrl = PLUGIN_URL + 'src/icon-test.webp';

  var row1 = createEl('div', 'adc-msg-row adc-msg-row-bot');
  var avatarWrap = createEl('div', 'adc-avatar');
  var avatarImg = document.createElement('img');
  avatarImg.className = 'adc-avatar-img';
  avatarImg.src = robotAvatarUrl;
  avatarImg.alt = 'Bot';
  avatarWrap.appendChild(avatarImg);

  var bubble1 = createEl('div', 'adc-bubble adc-bubble-bot', "Salut! Besoin d'aide ?");
  row1.appendChild(avatarWrap);
  row1.appendChild(bubble1);
  messagesEl.appendChild(row1);

  var row2 = createEl('div', 'adc-msg-row adc-msg-row-bot');
  var avatarSpacer = createEl('div', 'adc-avatar adc-avatar-spacer');
  var bubble2 = createEl('div', 'adc-bubble adc-bubble-bot', "Je suis là pour te guider 24h/24, 7j/7 ! Alors n'hésite pas.");
  row2.appendChild(avatarSpacer);
  row2.appendChild(bubble2);
  messagesEl.appendChild(row2);
}

function renderTypingBubble(messagesEl) {
  var robotAvatarUrl = PLUGIN_URL + 'src/icon-test.webp';

  var row = createEl('div', 'adc-msg-row adc-msg-row-bot');
  var avatarWrap = createEl('div', 'adc-avatar');
  var avatarImg = document.createElement('img');
  avatarImg.className = 'adc-avatar-img';
  avatarImg.src = robotAvatarUrl;
  avatarWrap.appendChild(avatarImg);

  var bubble = createEl('div', 'adc-bubble adc-bubble-typing');
  bubble.innerHTML = '<span>.</span><span>.</span><span>.</span>';

  row.appendChild(avatarWrap);
  row.appendChild(bubble);
  messagesEl.appendChild(row);
}

function renderQuestion(messagesEl, questionText) {
  var robotAvatarUrl = PLUGIN_URL + 'src/icon-test.webp';

  var row = createEl('div', 'adc-msg-row adc-msg-row-bot');
  var avatarWrap = createEl('div', 'adc-avatar');
  var avatarImg = document.createElement('img');
  avatarImg.className = 'adc-avatar-img';
  avatarImg.src = robotAvatarUrl;
  avatarImg.alt = 'Bot';
  avatarWrap.appendChild(avatarImg);

  var bubble = createEl('div', 'adc-bubble adc-bubble-question', questionText);
  row.appendChild(avatarWrap);
  row.appendChild(bubble);
  messagesEl.appendChild(row);
}

function renderOptions(optionsEl, options) {
  optionsEl.innerHTML = '';
  for (var i = 0; i < options.length; i++) {
    var opt = options[i];
    var label = opt.label || "Choix";
    var btn = createEl('button', 'adc-option-btn', label);
    btn.type = 'button';
    btn.setAttribute('data-index', String(i));
    optionsEl.appendChild(btn);
  }
}

function startConversationSequence(panelEl, stepKey) {
  var currentStepData = SCENARIO[stepKey];
  if (!currentStepData) return;

  clearTypingTimer();

  var messagesEl = panelEl.querySelector('.adc-messages');
  var optionsEl = panelEl.querySelector('.adc-options');
  if (!messagesEl || !optionsEl) return;

  messagesEl.innerHTML = '';
  optionsEl.innerHTML = '';

  if (stepKey === 'start') {
    renderWelcome(messagesEl);
  }

  renderTypingBubble(messagesEl);

  var bodyEl = panelEl.querySelector('.adc-panel-body');
  if (bodyEl) bodyEl.scrollTop = bodyEl.scrollHeight;

  statusWidget.typingTimerId = window.setTimeout(function () {
    if (messagesEl.lastChild) {
      messagesEl.removeChild(messagesEl.lastChild);
    }
    renderQuestion(messagesEl, currentStepData.question);
    renderOptions(optionsEl, currentStepData.options);
    if (bodyEl) bodyEl.scrollTop = bodyEl.scrollHeight;
  }, 800);
}

function drawWidget() {
  var containerId = 'assistant-de-choix-widget-root';

  if (typeof adcConfig !== 'undefined' && adcConfig.containerId) {
    containerId = adcConfig.containerId;
  }
  var container = document.getElementById(containerId);
  if (!container) return;

  container.innerHTML = '';

  var wrapper = createEl('div', 'adc-wrapper');

  var labelBouton = "Une question ?";
  var toggleBtnClass = 'adc-widget-button';

  if (statusWidget.visible === true) {
    labelBouton = "Fermer ✕";
    toggleBtnClass += ' adc-widget-button-open';
  }

  var toggleBtn = createEl('button', toggleBtnClass, null);
  toggleBtn.type = 'button';
  toggleBtn.id = 'adc-toggle-btn';

  if (!statusWidget.visible) {
    var arrowImg = document.createElement('img');
    arrowImg.className = 'adc-btn-arrow';
    arrowImg.src = PLUGIN_URL + 'src/fleche.webp';
    arrowImg.alt = '';
    toggleBtn.appendChild(arrowImg);
  }

  if (!statusWidget.visible) {
    var robotImg = document.createElement('img');
    robotImg.className = 'adc-btn-robot';
    robotImg.src = PLUGIN_URL + 'src/icon-test.webp';
    robotImg.alt = '';
    toggleBtn.appendChild(robotImg);
  }

  var btnText = createEl('span', 'adc-btn-text', labelBouton);
  toggleBtn.appendChild(btnText);
  wrapper.appendChild(toggleBtn);

  if (statusWidget.visible === true) {
    var panelEl = createEl('div', 'adc-widget-panel');

    var headerEl = createEl('div', 'adc-panel-header');

    var headerBrand = createEl('div', 'adc-header-brand');

    var logo = document.createElement('img');
    logo.className = 'adc-header-logo';
    logo.src = PLUGIN_URL + 'src/icon-test.webp';
    logo.alt = 'ISparky';

    var brandText = createEl('div', 'adc-header-title', 'ISparky');
    headerBrand.appendChild(logo);
    headerBrand.appendChild(brandText);
    headerEl.appendChild(headerBrand);

    var bodyEl = createEl('div', 'adc-panel-body');

    var decoEl = createEl('div', 'adc-deco');

    var bigRobot = document.createElement('img');
    bigRobot.className = 'adc-deco-robot';
    bigRobot.src = PLUGIN_URL + 'src/icon-test.webp';
    bigRobot.alt = '';

    var decoBadgeWrap = createEl('div', 'adc-deco-badges');
    var badge = createEl('div', 'adc-badge', 'Réponse instantanée 24/7');
    decoBadgeWrap.appendChild(badge);
    var today = createEl('div', 'adc-today', "Aujourd'hui");

    decoEl.appendChild(bigRobot);
    decoEl.appendChild(decoBadgeWrap);
    decoEl.appendChild(today);

    var contentTop = createEl('div', 'adc-content-top');

    if (statusWidget.step !== 'start') {
      var backBtn = createEl('button', 'adc-back-btn', '← Retour');
      backBtn.type = 'button';
      backBtn.id = 'adc-back-btn';
      contentTop.appendChild(backBtn);
    }

    var messagesEl = createEl('div', 'adc-messages');
    var optionsEl = createEl('div', 'adc-options');

    bodyEl.appendChild(decoEl);
    bodyEl.appendChild(contentTop);
    bodyEl.appendChild(messagesEl);
    bodyEl.appendChild(optionsEl);

    panelEl.appendChild(headerEl);
    panelEl.appendChild(bodyEl);
    wrapper.appendChild(panelEl);

    panelEl.addEventListener('click', function (e) {
      if (e.target && e.target.classList.contains('adc-option-btn')) {
        var idx = e.target.getAttribute('data-index');
        var currentData = SCENARIO[statusWidget.step];
        if (currentData && currentData.options[idx]) {
          onOptionClick(currentData.options[idx]);
        }
      }
      if (e.target && e.target.id === 'adc-back-btn') {
        goBackOneStep();
      }
    });

    setTimeout(function () {
      startConversationSequence(panelEl, statusWidget.step);
    }, 50);
  }

  container.appendChild(wrapper);

  var btnToggleDom = document.getElementById('adc-toggle-btn');
  if (btnToggleDom) {
    btnToggleDom.addEventListener('click', function () {
      if (statusWidget.visible === true) {
        var panel = document.querySelector('.adc-widget-panel');
        if (panel) {
          panel.classList.add('adc-panel-closing');
          setTimeout(function () {
            updateStatus(null, false);
          }, 350);
        } else {
          updateStatus(null, false);
        }
      } else {
        statusWidget.history = [];
        statusWidget.step = 'start';
        updateStatus(null, true);
      }
    });
  }
}

document.addEventListener("DOMContentLoaded", function () {
  drawWidget();
});