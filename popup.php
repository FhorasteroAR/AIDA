<?php
if (!defined('ABSPATH')) exit;

$fia_chat_endpoint = rest_url('fia-chat/v1/message');
$fia_aida_logo = plugin_dir_url(__FILE__) . 'Aida.png';
?>

<div id="fia-chat-widget">
    <button id="fia-chat-toggle" type="button" aria-label="Abrir chat A.I.D.A">
        <img src="<?php echo esc_url($fia_aida_logo); ?>" alt="Abrir chat A.I.D.A">
    </button>

    <div id="fia-chat-popup" class="fia-chat-hidden">
        <div class="fia-chat-header">
            <div class="fia-chat-brand">
                <img src="<?php echo esc_url($fia_aida_logo); ?>" alt="A.I.D.A" class="fia-aida-logo">

                <div class="fia-chat-header-title">
                    <strong>A.I.D.A</strong>
                    <span>Asistente Inteligente Digital Administrativo</span>
                </div>
            </div>

            <button id="fia-chat-close" type="button" aria-label="Cerrar chat">×</button>
        </div>

        <div id="chat-messages">
            <div class="fia-welcome-card">
                Hola, soy <strong>A.I.D.A</strong>, el Asistente de la Fiscalía de Investigaciones Administrativas de La Pampa.
                <br><br>
                Puedo ayudarte con información sobre <strong>denuncias</strong>, <strong>declaraciones juradas</strong>,
                <strong>transparencia activa</strong>, <strong>acceso a la información pública</strong> y las
                <strong>competencias de la FIA</strong>.
                <br><br>
                También podés elegir una consulta frecuente:
            </div>

            <div class="fia-preset-questions">
                <button type="button" class="fia-preset-btn" data-preset="denuncia">
                    📋 Hacer una denuncia
                </button>

                <button type="button" class="fia-preset-btn" data-preset="fia">
                    🏛️ ¿Qué hace la FIA?
                </button>

                <button type="button" class="fia-preset-btn" data-preset="ddjj">
                    📄 Declaración jurada
                </button>

                <button type="button" class="fia-preset-btn" data-preset="organo">
                    🔍 Órgano Garante
                </button>

                <button type="button" class="fia-preset-btn" data-preset="sextorsion">
                    ⚠️ Sextorsión
                </button>
            </div>

            <div class="fia-message-time">
                <?php echo esc_html(date('H:i')); ?>
            </div>
        </div>

        <div class="fia-chat-input-area">
            <textarea id="userInput" placeholder="Escribí tu consulta..." rows="1"></textarea>
            <button id="sendBtn" type="button">Enviar</button>
        </div>
    </div>
</div>

<style>
@import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap');

:root {
    --fia-primary: #434463;
    --fia-secondary: #5e507e;
    --fia-accent: #8c7bc1;
    --fia-bg: #ffffff;
    --fia-soft-bg: #f6f4fb;
    --fia-border: #d8d2e8;
    --fia-text: #2f2f3d;
    --fia-muted: #77758a;
    --fia-error: #8a1f1f;
}

#fia-chat-widget,
#fia-chat-widget * {
    box-sizing: border-box;
    font-family: "Roboto", Arial, sans-serif !important;
}

#fia-chat-widget {
    position: fixed;
    right: 24px;
    bottom: 24px;
    z-index: 99999;
}

#fia-chat-toggle {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    border: none;
    background: #ffffff;
    color: #ffffff;
    font-size: 26px;
    cursor: pointer;
    box-shadow: 0 8px 24px rgba(0, 0, 0, .22);
    transition: transform .15s ease, box-shadow .2s ease;
    padding: 0;
    overflow: hidden;
}

#fia-chat-toggle:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(0, 0, 0, .28);
}

#fia-chat-toggle img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
    display: block;
}

#fia-chat-popup {
    position: absolute;
    right: 0;
    bottom: 78px;
    width: 390px;
    max-width: calc(100vw - 32px);
    height: 570px;
    max-height: calc(100vh - 120px);
    background: var(--fia-bg);
    border: 1px solid var(--fia-border);
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 16px 40px rgba(0, 0, 0, .22);
    display: flex;
    flex-direction: column;
}

.fia-chat-hidden {
    display: none !important;
}

.fia-chat-header {
    background: var(--fia-primary);
    color: #ffffff;
    padding: 14px 16px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.fia-chat-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.fia-aida-logo {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    object-fit: cover;
    background: #ffffff;
    border: 2px solid rgba(255, 255, 255, .65);
    flex-shrink: 0;
}

.fia-chat-header-title {
    min-width: 0;
}

.fia-chat-header-title strong {
    display: block;
    font-size: 18px;
    line-height: 1.2;
}

.fia-chat-header-title span {
    display: block;
    font-size: 12px;
    opacity: .9;
    margin-top: 3px;
}

#fia-chat-close {
    border: none;
    background: transparent;
    color: #ffffff;
    font-size: 30px;
    line-height: 1;
    cursor: pointer;
    padding: 0 4px;
    margin-left: 10px;
}

#chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 16px;
    background: #fafafa;
}

.fia-welcome-card {
    background: var(--fia-soft-bg);
    color: var(--fia-text);
    border: 1px solid var(--fia-border);
    border-radius: 14px;
    padding: 14px;
    font-size: 14px;
    line-height: 1.45;
    margin-bottom: 12px;
}

.fia-preset-questions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 10px 0 14px;
}

.fia-preset-btn {
    border: 1px solid var(--fia-border);
    background: #f2effa;
    color: var(--fia-text);
    border-radius: 999px;
    padding: 8px 13px;
    font-size: 13px;
    line-height: 1.2;
    cursor: pointer;
    transition: background-color .2s ease, transform .15s ease, border-color .2s ease;
}

.fia-preset-btn:hover {
    background: #e7e2f3;
    border-color: var(--fia-accent);
    transform: translateY(-1px);
}

.fia-preset-btn:disabled {
    opacity: .55;
    cursor: not-allowed;
    transform: none;
}

.fia-message-time {
    font-size: 11px;
    color: var(--fia-muted);
    text-align: center;
    margin: 8px 0;
}

.fia-message {
    max-width: 86%;
    padding: 10px 12px;
    margin: 8px 0;
    border-radius: 14px;
    font-size: 14px;
    line-height: 1.45;
    white-space: pre-wrap;
    word-wrap: break-word;
}

.fia-message.user {
    margin-left: auto;
    background: var(--fia-secondary);
    color: #ffffff;
    border-bottom-right-radius: 4px;
}

.fia-message.bot {
    margin-right: auto;
    background: #ffffff;
    color: var(--fia-text);
    border: 1px solid var(--fia-border);
    border-bottom-left-radius: 4px;
}

.fia-message.loading {
    color: var(--fia-muted);
    font-style: italic;
}

.fia-message.error {
    color: var(--fia-error);
}

.fia-chat-input-area {
    display: flex;
    gap: 8px;
    padding: 12px;
    border-top: 1px solid var(--fia-border);
    background: #ffffff;
}

#userInput {
    flex: 1;
    resize: none;
    min-height: 42px;
    max-height: 120px;
    border: 1px solid var(--fia-border);
    border-radius: 12px;
    padding: 10px 12px;
    font-size: 14px;
    outline: none;
    line-height: 1.4;
}

#userInput:focus {
    border-color: var(--fia-accent);
}

#sendBtn {
    border: none;
    border-radius: 12px;
    background: var(--fia-secondary);
    color: #ffffff;
    padding: 0 16px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: background-color .2s ease;
}

#sendBtn:hover {
    background: var(--fia-primary);
}

#sendBtn:disabled {
    opacity: .6;
    cursor: not-allowed;
}

@media (max-width: 480px) {
    #fia-chat-widget {
        right: 12px;
        bottom: 12px;
    }

    #fia-chat-popup {
        width: calc(100vw - 24px);
        height: calc(100vh - 100px);
        right: 0;
        bottom: 74px;
    }

    .fia-chat-header-title strong {
        font-size: 16px;
    }

    .fia-chat-header-title span {
        font-size: 11px;
    }

    .fia-preset-btn {
        font-size: 12px;
        padding: 7px 10px;
    }

    .fia-message {
        max-width: 92%;
    }
}
</style>

<script>
(function () {
    const FIA_CHAT_ENDPOINT = "<?php echo esc_url_raw($fia_chat_endpoint); ?>";

    const chatToggle = document.getElementById('fia-chat-toggle');
    const chatPopup = document.getElementById('fia-chat-popup');
    const chatClose = document.getElementById('fia-chat-close');
    const chatMessages = document.getElementById('chat-messages');
    const userInput = document.getElementById('userInput');
    const sendBtn = document.getElementById('sendBtn');
    const presetButtons = document.querySelectorAll('.fia-preset-btn');

    let isSending = false;

    const presetResponses = {
        denuncia: {
            title: '📋 Hacer una denuncia',
            answer:
`Podés realizar una denuncia por los canales oficiales de la FIA:

Formulario online:
https://fialp.gob.ar/denuncia/

También podés comunicarte por:

Dirección:
Rivadavia 330, Santa Rosa, La Pampa.

Teléfono:
(02954) 419800 / 801 / 802.

Correo:
denunciasfia@lapampa.gob.ar.

La denuncia puede ser identificada o anónima.

En la denuncia identificada se requieren datos personales y copia del documento. Esto permite obtener una copia de la presentación y recibir notificaciones sobre el avance del expediente.

La denuncia anónima es aceptada, aunque puede dificultar la investigación si luego se necesita ampliar información.`
        },

        fia: {
            title: '🏛️ ¿Qué hace la FIA?',
            answer:
`La Fiscalía de Investigaciones Administrativas de La Pampa investiga la conducta administrativa de agentes y funcionarios públicos provinciales.

Puede intervenir ante posibles irregularidades en la Administración Pública Provincial, por ejemplo:

• Abuso de autoridad.
• Incumplimiento de deberes de funcionario público.
• Irregularidades en el ejercicio del cargo.
• Uso indebido de bienes o recursos del Estado.
• Conflictos de intereses.
• Incompatibilidades en el ejercicio de funciones públicas.
• Hechos vinculados con corrupción administrativa.

La FIA investiga y puede recomendar medidas, pero no aplica sanciones directamente. Las sanciones disciplinarias corresponden al organismo empleador mediante el procedimiento administrativo correspondiente.`
        },

        ddjj: {
            title: '📄 Declaración jurada',
            answer:
`A partir del año 2026 entrará en vigencia el nuevo sistema digital para la presentación de Declaraciones Juradas.

El sistema estará vigente desde el 01/06/2026 y alcanzará:

• Período anual 2025.
• Inicios y ceses 2026.
• Períodos posteriores.

Para completar la DDJJ digital será obligatorio contar con usuario en el Sistema de Usuario Único, conocido como SUU.

Para períodos anteriores al año 2025, la presentación continúa por las vías tradicionales:

Presencial:
Rivadavia 330, Santa Rosa, con DNI y dos copias impresas.

Correo electrónico:
ddjjfia@lapampa.gob.ar.

Correo postal o comisionista:
Dos copias con firma certificada en todas las hojas, dirigidas a Rivadavia 330, Santa Rosa, CP 6300.

Más información:
https://fialp.gob.ar/ddjj/`
        },

        organo: {
            title: '🔍 Órgano Garante',
            answer:
`El Órgano Garante de la FIA vela por el cumplimiento del derecho de acceso a la información pública en la Provincia de La Pampa.

Interviene cuando una solicitud de información pública:

• Fue denegada.
• No fue respondida.
• Tuvo una respuesta insatisfactoria.

El reclamo puede presentarse dentro de los 30 días hábiles desde la respuesta insatisfactoria o desde el vencimiento del plazo para responder.

No es necesario contar con abogado.

Más información:
https://fialp.gob.ar/organo-garante/

Por consultas relacionadas con solicitudes de información pública:
accesoinformacionpublica@fialp.gob.ar`
        },

        sextorsion: {
            title: '⚠️ Sextorsión',
            answer:
`La sextorsión o corrupción sexual ocurre cuando un agente público, abusando de su poder, exige o requiere un acto de carácter sexual a cambio de un beneficio, trámite, servicio o recurso del Estado.

Puede ocurrir, por ejemplo, cuando se solicita algo de carácter sexual para:

• Otorgar planes sociales o subsidios.
• Agilizar o gestionar trámites.
• Conceder contratos o mejoras laborales.
• Acceder a una vivienda social.
• Obtener un turno médico o medicamentos.
• Conseguir una vacante escolar o un bolsón de alimentos.

Si conocés o viviste un hecho de sextorsión, podés comunicarte con la FIA:

Formulario:
https://fialp.gob.ar/denuncia/

Teléfono:
(02954) 419800 / 801 / 802.

Correo:
denunciasfia@lapampa.gob.ar.

También podés consultar la línea de trabajo:
https://fialp.gob.ar/genero-y-corrupcion/`
        }
    };

    function openChat() {
        chatPopup.classList.remove('fia-chat-hidden');
        userInput.focus();
    }

    function closeChat() {
        chatPopup.classList.add('fia-chat-hidden');
    }

    function scrollToBottom() {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function addMessage(text, type, extraClass = '') {
        const message = document.createElement('div');
        message.className = 'fia-message ' + type + (extraClass ? ' ' + extraClass : '');
        message.textContent = text;
        chatMessages.appendChild(message);
        scrollToBottom();
        return message;
    }

    function setSendingState(state) {
        isSending = state;
        sendBtn.disabled = state;

        presetButtons.forEach(function (button) {
            button.disabled = state;
        });
    }

    function showPresetResponse(presetKey) {
        const preset = presetResponses[presetKey];

        if (!preset || isSending) {
            return;
        }

        addMessage(preset.title, 'user');

        setTimeout(function () {
            addMessage(preset.answer, 'bot');
        }, 250);
    }

    async function sendMessage() {
        const message = userInput.value.trim();

        if (!message || isSending) {
            return;
        }

        addMessage(message, 'user');

        userInput.value = '';
        userInput.style.height = 'auto';

        const loadingMessage = addMessage('A.I.D.A está escribiendo...', 'bot', 'loading');

        setSendingState(true);

        try {
            const response = await fetch(FIA_CHAT_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    message: message
                })
            });

            let data = null;

            try {
                data = await response.json();
            } catch (jsonError) {
                data = null;
            }

            loadingMessage.remove();

            if (!response.ok) {
                const errorMessage = data && data.message
                    ? data.message
                    : 'Ocurrió un error al procesar la consulta.';

                addMessage(errorMessage, 'bot', 'error');
                return;
            }

            const reply = data && (data.reply || data.message)
                ? (data.reply || data.message)
                : 'No pude obtener una respuesta en este momento.';

            addMessage(reply, 'bot');

        } catch (error) {
            loadingMessage.remove();
            addMessage('No se pudo conectar con el asistente. Intentá nuevamente en unos instantes.', 'bot', 'error');
        } finally {
            setSendingState(false);
            userInput.focus();
        }
    }

    chatToggle.addEventListener('click', function () {
        if (chatPopup.classList.contains('fia-chat-hidden')) {
            openChat();
        } else {
            closeChat();
        }
    });

    chatClose.addEventListener('click', closeChat);

    sendBtn.addEventListener('click', sendMessage);

    userInput.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            sendMessage();
        }
    });

    userInput.addEventListener('input', function () {
        userInput.style.height = 'auto';
        userInput.style.height = userInput.scrollHeight + 'px';
    });

    presetButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const presetKey = button.dataset.preset;

            if (!presetKey || isSending) {
                return;
            }

            /*
             * Esto NO consulta OpenAI.
             * Solo muestra una respuesta fija cargada en presetResponses.
             */
            showPresetResponse(presetKey);
        });
    });

    window.sendMessage = sendMessage;
})();
</script>