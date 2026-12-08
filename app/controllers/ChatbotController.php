<?php

/**
 * Endpoints públicos del chatbot (responden JSON).
 *   GET  /chatbot/inicio     → saludo y preguntas sugeridas
 *   POST /chatbot/preguntar  → {"mensaje": "..."} → respuesta
 */
class ChatbotController extends Controller
{
    private const MAX_LARGO     = 300;
    private const MAX_MENSAJES  = 20;    // por ventana
    private const VENTANA_SEG   = 300;   // 5 minutos
    private const WHATSAPP      = '523133290462';

    public function inicio(): void
    {
        $sugerencias = array_slice(array_column((new ChatbotFaq())->activas(), 'pregunta'), 0, 4);

        $this->json([
            'respuesta'   => '¡Hola! Soy el asistente virtual de ConArte Construcciones. ¿En qué te puedo ayudar?',
            'sugerencias' => $sugerencias,
        ]);
    }

    public function preguntar(): void
    {
        // Solo peticiones hechas por el widget (fetch con cabecera propia) y por POST.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'conarte-chat') {
            $this->json(['respuesta' => 'Solicitud no válida.'], 400);
        }

        $entrada = json_decode((string) file_get_contents('php://input'), true);
        $mensaje = is_array($entrada) && is_string($entrada['mensaje'] ?? null) ? trim($entrada['mensaje']) : '';
        $mensaje = preg_replace('/\s+/u', ' ', $mensaje) ?? '';

        if ($mensaje === '') {
            $this->json(['respuesta' => 'Escribe tu pregunta y con gusto te ayudo.', 'sugerencias' => []]);
        }
        if (mb_strlen($mensaje) > self::MAX_LARGO) {
            $this->json(['respuesta' => 'Tu mensaje es muy largo. ¿Puedes resumirlo en pocas palabras?', 'sugerencias' => []]);
        }
        if ($this->excedeLimite()) {
            $this->json([
                'respuesta'   => 'Has enviado muchos mensajes seguidos. Espera unos minutos o escríbenos directamente por WhatsApp.',
                'sugerencias' => [],
                'contacto'    => $this->contacto($mensaje),
            ], 429);
        }

        $faqModelo = new ChatbotFaq();
        $resultado = ChatbotMotor::buscar($mensaje, $faqModelo->activas());

        if ($resultado['faq'] !== null) {
            $this->json(['respuesta' => $resultado['faq']['respuesta'], 'sugerencias' => []]);
        }

        // Saludos, agradecimientos y despedidas.
        $intencion = ChatbotMotor::intencion($mensaje);
        if ($intencion !== null) {
            $textos = [
                'saludo'    => '¡Hola! ¿En qué te puedo ayudar? Puedes preguntarme por nuestros proyectos, cotizaciones o datos de contacto.',
                'gracias'   => '¡Con gusto! Si necesitas algo más, aquí estoy.',
                'despedida' => '¡Hasta luego! Gracias por visitar ConArte Construcciones.',
            ];
            $this->json(['respuesta' => $textos[$intencion], 'sugerencias' => []]);
        }

        // No hubo coincidencia: se guarda la pregunta y se ofrece contacto humano.
        try {
            (new ChatbotConsulta())->registrar($mensaje);
        } catch (Throwable $e) {
            // El registro es opcional; si falla, el visitante igual recibe respuesta.
        }

        $this->json([
            'respuesta'   => empty($resultado['sugerencias'])
                ? 'No tengo una respuesta para eso por ahora. Un asesor de ConArte puede ayudarte directamente:'
                : '¿Quisiste preguntar alguna de estas? Si no, un asesor de ConArte puede ayudarte directamente:',
            'sugerencias' => array_column($resultado['sugerencias'], 'pregunta'),
            'contacto'    => $this->contacto($mensaje),
        ]);
    }

    private function contacto(string $mensaje): array
    {
        $texto = 'Hola, me gustaría recibir información. Mi pregunta: ' . mb_substr($mensaje, 0, 150);
        return [
            'whatsapp' => 'https://wa.me/' . self::WHATSAPP . '?text=' . rawurlencode($texto),
            'formulario' => BASE_URL . '/contacto',
        ];
    }

    // Límite sencillo por sesión: máximo N mensajes cada pocos minutos.
    private function excedeLimite(): bool
    {
        Auth::iniciarSesion();
        $ahora = time();
        $marcas = array_filter(
            $_SESSION['chat_marcas'] ?? [],
            fn ($t) => $ahora - $t < self::VENTANA_SEG
        );
        if (count($marcas) >= self::MAX_MENSAJES) {
            $_SESSION['chat_marcas'] = $marcas;
            return true;
        }
        $marcas[] = $ahora;
        $_SESSION['chat_marcas'] = array_values($marcas);
        return false;
    }
}
