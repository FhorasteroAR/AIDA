<?php
/**
 * Endpoint seguro para FIA Chat
 *
 * Qué agrega esta versión:
 * - endpoint de sesión previa
 * - validación de origen (Origin / Referer)
 * - cookie de sesión efímera
 * - token CSRF efímero
 * - rate limit por IP y por sesión
 * - honeypot anti-bot
 * - caché de respuestas repetidas
 * - limpieza de citas internas del File Search
 * - logs simples de seguridad en options
 */

if (!defined('ABSPATH')) exit;

/**
 * ==========================================
 * REGISTRO DE ENDPOINTS REST
 * ==========================================
 *
 * /session -> crea una sesión efímera del chat
 * /ask     -> procesa la consulta al assistant
 */
add_action('rest_api_init', function () {
    register_rest_route('fia-chat/v1', '/session', [
        'methods'  => 'GET',
        'callback' => 'fia_chat_session',
        'permission_callback' => '__return_true',
    ]);

    register_rest_route('fia-chat/v1', '/ask', [
        'methods'  => 'POST',
        'callback' => 'fia_chat_ask',
        'permission_callback' => '__return_true',
    ]);
});

/**
 * ==========================================
 * CONFIGURACIÓN
 * ==========================================
 */

/**
 * Dominio permitido para usar el chat.
 */
function fia_chat_allowed_origins() {
    return [
        'https://fialp.gob.ar',
        'https://www.fialp.gob.ar',
    ];
}

/**
 * API key de OpenAI. 
 */
function fia_chat_api_key() {
    return '';
}

/**
 * Assistant ID 
 */
function fia_chat_assistant_id() {
    return '';
}

/**
 * Secret de Cloudflare Turnstile. 
 */
function fia_chat_turnstile_secret() {
    return '';
}

/**
 * ==========================================
 * HELPERS DE TEXTO
 * ==========================================
 *
 * Soporte multibyte para tildes, ñ, etc.
 */
function fia_strlen($str) {
    return function_exists('mb_strlen') ? mb_strlen($str) : strlen($str);
}

function fia_substr($str, $start, $length = null) {
    if (function_exists('mb_substr')) {
        return ($length === null)
            ? mb_substr($str, $start)
            : mb_substr($str, $start, $length);
    }

    return ($length === null)
        ? substr($str, $start)
        : substr($str, $start, $length);
}

/**
 * ==========================================
 * CAPA DE TRADUCCIÓN
 * ==========================================
 *
 * Traduce la consulta del usuario al inglés antes de enviarla al assistant,
 * y traduce la respuesta del assistant al español antes de devolverla.
 * Esto optimiza el uso de tokens ya que el inglés es más compacto.
 */

/**
 * Llama a la API de OpenAI Chat Completions para traducir texto.
 *
 * @param string $text     Texto a traducir.
 * @param string $source   Idioma de origen ('Spanish' o 'English').
 * @param string $target   Idioma destino ('English' o 'Spanish').
 * @param string $api_key  Clave de API de OpenAI.
 * @return string          Texto traducido, o el original si la traducción falla.
 */
function fia_translate($text, $source, $target, $api_key) {
    if (empty(trim($text))) {
        return $text;
    }

    $body = wp_json_encode([
        'model' => 'gpt-4o-mini',
        'messages' => [
            [
                'role'    => 'system',
                'content' => "You are a professional translator. Translate the following text from {$source} to {$target}. Return only the translated text, with no explanations or additional content.",
            ],
            [
                'role'    => 'user',
                'content' => $text,
            ],
        ],
        'max_tokens'  => 1024,
        'temperature' => 0,
    ]);

    $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
        'headers' => [
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type'  => 'application/json',
        ],
        'body'    => $body,
        'timeout' => 15,
    ]);

    if (is_wp_error($response)) {
        fia_chat_log_event('translation_error', $response->get_error_message());
        return $text;
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);
    $translated = $data['choices'][0]['message']['content'] ?? '';

    return (trim($translated) !== '') ? trim($translated) : $text;
}

function fia_translate_to_english($text, $api_key) {
    return fia_translate($text, 'Spanish', 'English', $api_key);
}

function fia_translate_to_spanish($text, $api_key) {
    return fia_translate($text, 'English', 'Spanish', $api_key);
}

/**
 * ==========================================
 * HELPERS DE REQUEST
 * ==========================================
 */

/**
 * Obtiene la IP real del cliente.
 * Si hay Cloudflare, usa HTTP_CF_CONNECTING_IP.
 * Si hay proxy, usa X_FORWARDED_FOR.
 * Si no, REMOTE_ADDR.
 */
function fia_chat_get_ip() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        return sanitize_text_field($_SERVER['HTTP_CF_CONNECTING_IP']);
    }

    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return sanitize_text_field(trim($parts[0]));
    }

    return sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? 'unknown');
}

/**
 * Obtiene el Origin del request si existe.
 */
function fia_chat_get_origin() {
    return trim($_SERVER['HTTP_ORIGIN'] ?? '');
}

/**
 * Obtiene el Referer del request si existe.
 */
function fia_chat_get_referer() {
    return trim($_SERVER['HTTP_REFERER'] ?? '');
}

/**
 * Valida que Origin y/o Referer pertenezcan al dominio permitido.
 * 
 */

function fia_chat_same_origin_valid() {
    $allowed_origins = fia_chat_allowed_origins();
    $origin  = fia_chat_get_origin();
    $referer = fia_chat_get_referer();

    if ($origin !== '') {
        $origin_ok = false;
        foreach ($allowed_origins as $allowed) {
            if (stripos($origin, $allowed) === 0) {
                $origin_ok = true;
                break;
            }
        }
        if (!$origin_ok) {
            return false;
        }
    }

    if ($referer !== '') {
        $referer_ok = false;
        foreach ($allowed_origins as $allowed) {
            if (stripos($referer, $allowed) === 0) {
                $referer_ok = true;
                break;
            }
        }
        if (!$referer_ok) {
            return false;
        }
    }

    return true;
}

/**
 * ==========================================
 * LOG DE EVENTOS DE SEGURIDAD
 * ==========================================
 * Guarda últimos eventos simples en options.
 */

function fia_chat_log_event($type, $detail = '') {
    $logs = get_option('fia_chat_security_log', []);

    if (!is_array($logs)) {
        $logs = [];
    }

    $logs[] = [
        'time'   => current_time('mysql'),
        'type'   => $type,
        'ip'     => fia_chat_get_ip(),
        'detail' => $detail,
    ];

    /**
     * Conservamos solo los últimos 200 eventos
     * para no hacer crecer la option indefinidamente.
     */
    if (count($logs) > 200) {
        $logs = array_slice($logs, -200);
    }

    update_option('fia_chat_security_log', $logs, false);
}

/**
 * ==========================================
 * RATE LIMIT
 * ==========================================
 *
 * Rate limit genérico usando transients.
 * Devuelve true si se permite el request.
 * Devuelve false si superó el límite.
 */
function fia_chat_rate_limit($scope, $max, $window_seconds) {
    $key = 'fia_rl_' . md5($scope);
    $count = (int) get_transient($key);

    if ($count >= $max) {
        return false;
    }

    set_transient($key, $count + 1, $window_seconds);
    return true;
}

/**
 * ==========================================
 * SESIONES EFÍMERAS DEL CHAT
 * ==========================================
 *
 * Crea una cookie de sesión propia del chat y asocia un token CSRF.
 */

/**
 * Envía la cookie de sesión. 
 * httponly = false porque el frontend no necesita leerla,
 * pero el navegador sí debe enviarla automáticamente.
 * samesite = Lax para permitir navegación normal del sitio.
 */

function fia_chat_send_cookie($sid) {
    $secure = is_ssl();

    setcookie(
        'fia_chat_sid',
        $sid,
        [
            'expires'  => time() + 1800, // 30 minutos
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => false,
            'samesite' => 'Lax',
        ]
    );
}

/**
 * Crea una sesión efímera para el chat.
 * * Genera:
 * - sid  -> id de sesión
 * - csrf -> token anti-CSRF
 *
 * Además guarda:
 * - IP
 * - hash del user agent
 * para atar la sesión al navegador que la creó.
 */

function fia_chat_create_session() {
    $sid  = wp_generate_password(32, false, false);
    $csrf = wp_generate_password(48, false, false);

    $data = [
        'csrf'    => $csrf,
        'created' => time(),
        'ip'      => fia_chat_get_ip(),
        'ua_hash' => md5($_SERVER['HTTP_USER_AGENT'] ?? ''),
    ];

    set_transient('fia_chat_session_' . $sid, $data, 30 * MINUTE_IN_SECONDS);
    fia_chat_send_cookie($sid);

    return [
        'sid'  => $sid,
        'csrf' => $csrf,
    ];
}

/**
 * Recupera la sesión a partir de la cookie.
 */

function fia_chat_get_session() {
    $sid = sanitize_text_field($_COOKIE['fia_chat_sid'] ?? '');

    if (!$sid) {
        return null;
    }

    $data = get_transient('fia_chat_session_' . $sid);

    if (!$data || !is_array($data)) {
        return null;
    }

    return [
        'sid'  => $sid,
        'data' => $data,
    ];
}

/**
 * Valida la sesión:
 * - debe existir cookie válida
 * - debe existir token CSRF válido
 * - debe coincidir IP
 * - debe coincidir user agent
 */
function fia_chat_validate_session() {
    $session = fia_chat_get_session();

    if (!$session) {
        return new WP_Error('fia_no_session', 'Sesión inválida.', ['status' => 403]);
    }

    $csrf_header = sanitize_text_field($_SERVER['HTTP_X_FIA_CSRF'] ?? '');

    if (!$csrf_header) {
        return new WP_Error('fia_no_csrf', 'Token inválido.', ['status' => 403]);
    }

    if (!hash_equals($session['data']['csrf'], $csrf_header)) {
        return new WP_Error('fia_bad_csrf', 'Token inválido.', ['status' => 403]);
    }

    $current_ip = fia_chat_get_ip();
    if (!empty($session['data']['ip']) && $session['data']['ip'] !== $current_ip) {
        return new WP_Error('fia_ip_changed', 'Sesión inválida.', ['status' => 403]);
    }

    $ua_hash = md5($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (!empty($session['data']['ua_hash']) && $session['data']['ua_hash'] !== $ua_hash) {
        return new WP_Error('fia_ua_changed', 'Sesión inválida.', ['status' => 403]);
    }

    return $session;
}

/**
 * ==========================================
 * TURNSTILE (OPCIONAL)
 * ==========================================
 *
 * Esta función queda preparada.
 */

function fia_chat_verify_turnstile($token) {
    if (!$token) return false;

    $secret = fia_chat_turnstile_secret();
    if (!$secret) return false;

    $response = wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
        'timeout' => 15,
        'body' => [
            'secret'   => $secret,
            'response' => $token,
            'remoteip' => fia_chat_get_ip(),
        ]
    ]);

    if (is_wp_error($response)) {
        return false;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    return !empty($body['success']);
}

/**
 * ==========================================
 * ENDPOINT /session
 * ==========================================
 *
 * Crea una sesión efímera y devuelve el token CSRF.
 * El frontend debe pedir esto antes de usar /ask.
 */

function fia_chat_session($request) {
    /**
     * Validamos origen permitido.
     */
    if (!fia_chat_same_origin_valid()) {
        fia_chat_log_event('blocked_origin_session', 'Origin/Referer inválido');
        return new WP_Error('fia_forbidden_origin', 'Origen no permitido.', ['status' => 403]);
    }

    /**
     * Rate limit para creación de sesiones.
     */
    $ip = fia_chat_get_ip();
    if (!fia_chat_rate_limit('session_ip_' . $ip, 20, 10 * MINUTE_IN_SECONDS)) {
        fia_chat_log_event('rate_limit_session', 'Demasiadas sesiones creadas');
        return new WP_Error('fia_rate_limit_session', 'Demasiadas solicitudes.', ['status' => 429]);
    }

    $session = fia_chat_create_session();

    return rest_ensure_response([
        'csrf' => $session['csrf']
    ]);
}

/**
 * ==========================================
 * ENDPOINT /ask
 * ==========================================
 *
 * Acá ocurre:
 * - validación de origen
 * - validación de sesión
 * - rate limit
 * - honeypot
 * - cache
 * - llamada a OpenAI
 */

function fia_chat_ask($request) {
    /**
     * 1) Validación de origen.
     */
    if (!fia_chat_same_origin_valid()) {
        fia_chat_log_event('blocked_origin_ask', 'Origin/Referer inválido');
        return new WP_Error('fia_forbidden_origin', 'Origen no permitido.', ['status' => 403]);
    }

    /**
     * 2) Validación de sesión + CSRF.
     */
    $session = fia_chat_validate_session();
    if (is_wp_error($session)) {
        fia_chat_log_event('blocked_session', $session->get_error_message());
        return $session;
    }

    $ip  = fia_chat_get_ip();
    $sid = $session['sid'];

    /**
     * 3) Rate limit por IP.
     */
    if (!fia_chat_rate_limit('ip_' . $ip, 10, 10 * MINUTE_IN_SECONDS)) {
        fia_chat_log_event('rate_limit_ip', 'IP bloqueada temporalmente');
        return new WP_Error('fia_rate_limit_ip', 'Demasiadas consultas. Probá más tarde.', ['status' => 429]);
    }

    /**
     * 4) Rate limit por sesión.
     */
    if (!fia_chat_rate_limit('sid_' . $sid, 6, 5 * MINUTE_IN_SECONDS)) {
        fia_chat_log_event('rate_limit_sid', 'Sesión bloqueada temporalmente');
        return new WP_Error('fia_rate_limit_sid', 'Demasiadas consultas en poco tiempo.', ['status' => 429]);
    }

    /**
     * 5) Honeypot anti-bot.
     *
     * El frontend manda "website" vacío. Si algún bot lo completa, bloqueamos.
     */
    $honeypot = sanitize_text_field($request->get_param('website') ?? '');
    if ($honeypot !== '') {
        fia_chat_log_event('honeypot_triggered', 'Bot detectado');
        return new WP_Error('fia_bot_detected', 'Solicitud inválida.', ['status' => 403]);
    }

    /**
     * 6) Mensaje del usuario.
     */
    $message = sanitize_text_field($request->get_param('message') ?? '');
    $message = trim($message);

    if ($message === '') {
        return rest_ensure_response(['reply' => 'Mensaje vacío.']);
    }

    /**
     * Limitamos el tamaño para bajar costo y abuso.
     */
    if (fia_strlen($message) > 400) {
        $message = fia_substr($message, 0, 400);
    }

    /**
     * 7) Verificación Turnstile opcional.
     *
     * Si se quiere activar más adelante, descomentár este bloque y mandá turnstile_token desde el frontend.
     */
    /*

    $turnstile = sanitize_text_field($request->get_param('turnstile_token') ?? '');
    if (!fia_chat_verify_turnstile($turnstile)) {
        fia_chat_log_event('turnstile_fail', 'Challenge fallido');
        return new WP_Error('fia_turnstile_fail', 'Verificación anti-bot fallida.', ['status' => 403]);
    }
    */

    /**
     * 8) Caché de preguntas repetidas.
     *
     * Esto reduce costo si repiten la misma consulta.
     */

    $normalized_message = function_exists('mb_strtolower')
        ? mb_strtolower($message)
        : strtolower($message);

    $cache_key = 'fia_cache_' . md5($normalized_message);
    $cached = get_transient($cache_key);

    if ($cached) {
        return rest_ensure_response(['reply' => $cached]);
    }

    /**
     * 9) Config OpenAI.
     */
    $api_key = fia_chat_api_key();
    $assistant_id = fia_chat_assistant_id();

    if (!$api_key || !$assistant_id) {
        fia_chat_log_event('missing_config', 'Falta API key o assistant ID');
        return rest_ensure_response(['reply' => 'Falta configuración del servicio.']);
    }

    /**
     * 9b) Traducción ES → EN para optimizar tokens en el assistant.
     */
    $message_en = fia_translate_to_english($message, $api_key);

    $headers = [
        'Authorization' => 'Bearer ' . $api_key,
        'Content-Type'  => 'application/json',
        'OpenAI-Beta'   => 'assistants=v2',
    ];

    /**
     * 10) Crea thread.
     */
    $thread = wp_remote_post('https://api.openai.com/v1/threads', [
        'headers' => $headers,
        'body'    => '{}',
        'timeout' => 20,
    ]);

    if (is_wp_error($thread)) {
        fia_chat_log_event('openai_thread_error', $thread->get_error_message());
        return rest_ensure_response(['reply' => 'No pude responder en este momento.']);
    }

    $thread_body = json_decode(wp_remote_retrieve_body($thread), true);
    $thread_id = $thread_body['id'] ?? '';

    if (!$thread_id) {
        fia_chat_log_event('openai_thread_invalid', 'Sin thread_id');
        return rest_ensure_response(['reply' => 'No pude responder en este momento.']);
    }

    /**
     * 11) Agrega mensaje al thread.
     */
    $message_res = wp_remote_post("https://api.openai.com/v1/threads/{$thread_id}/messages", [
        'headers' => $headers,
        'body'    => wp_json_encode([
            'role'    => 'user',
            'content' => $message_en,
        ]),
        'timeout' => 20,
    ]);

    if (is_wp_error($message_res)) {
        fia_chat_log_event('openai_message_error', $message_res->get_error_message());
        return rest_ensure_response(['reply' => 'No pude responder en este momento.']);
    }

    /**
     * 12) Ejecuta assistant.
     */
    $run = wp_remote_post("https://api.openai.com/v1/threads/{$thread_id}/runs", [
        'headers' => $headers,
        'body'    => wp_json_encode([
            'assistant_id' => $assistant_id,
        ]),
        'timeout' => 20,
    ]);

    if (is_wp_error($run)) {
        fia_chat_log_event('openai_run_error', $run->get_error_message());
        return rest_ensure_response(['reply' => 'No pude responder en este momento.']);
    }

    $run_body = json_decode(wp_remote_retrieve_body($run), true);
    $run_id = $run_body['id'] ?? '';

    if (!$run_id) {
        fia_chat_log_event('openai_run_invalid', 'Sin run_id');
        return rest_ensure_response(['reply' => 'No pude responder en este momento.']);
    }

    /**
     * 13) Polling del run.
     * Espera hasta 8 intentos.
     * 8 * 2s = ~16 segundos.
     */
    $status = 'queued';
    $attempts = 0;
    $max_attempts = 8;

    while ($status !== 'completed' && $attempts < $max_attempts) {
        sleep(2);
        $attempts++;

        $run_status = wp_remote_get("https://api.openai.com/v1/threads/{$thread_id}/runs/{$run_id}", [
            'headers' => $headers,
            'timeout' => 20,
        ]);

        if (is_wp_error($run_status)) {
            fia_chat_log_event('openai_run_status_error', $run_status->get_error_message());
            break;
        }

        $status_body = json_decode(wp_remote_retrieve_body($run_status), true);
        $status = $status_body['status'] ?? 'error';

        if (in_array($status, ['failed', 'cancelled', 'expired'], true)) {
            fia_chat_log_event('openai_run_failed', $status);
            break;
        }
    }

    if ($status !== 'completed') {
        return rest_ensure_response(['reply' => 'La respuesta está tardando demasiado.']);
    }

    /**
     * 14) Traer mensajes del thread.
     */
    $messages = wp_remote_get("https://api.openai.com/v1/threads/{$thread_id}/messages", [
        'headers' => $headers,
        'timeout' => 20,
    ]);

    if (is_wp_error($messages)) {
        fia_chat_log_event('openai_messages_error', $messages->get_error_message());
        return rest_ensure_response(['reply' => 'No pude responder en este momento.']);
    }

    $messages_body = json_decode(wp_remote_retrieve_body($messages), true);
    $reply = '';

    if (!empty($messages_body['data'])) {
        foreach ($messages_body['data'] as $msg) {
            if (($msg['role'] ?? '') === 'assistant' && !empty($msg['content'])) {
                foreach ($msg['content'] as $content) {
                    if (($content['type'] ?? '') === 'text' && isset($content['text']['value'])) {
                        $reply = $content['text']['value'];
                        break 2;
                    }
                }
            }
        }
    }

    /**
     * 15) Fallback si no hubo texto.
     */
    if ($reply === '') {
        $reply = 'No dispongo de información en el documento para responder esa consulta.';
    }

    /**
     * 16) Limpiamos citas internas del File Search.
     */
    $reply = preg_replace('/【.*?†source】/u', '', $reply);
    $reply = trim($reply);

    /**
     * 17) Traducción EN → ES de la respuesta del assistant.
     */
    $reply = fia_translate_to_spanish($reply, $api_key);

    /**
     * 18) Límite duro de longitud de respuesta.
     */
    if (fia_strlen($reply) > 600) {
        $reply = fia_substr($reply, 0, 600) . '…';
    }

    /**
     * 19) Guardamos caché por 15 minutos.
     */
    set_transient($cache_key, $reply, 15 * MINUTE_IN_SECONDS);

    return rest_ensure_response(['reply' => $reply]);
}