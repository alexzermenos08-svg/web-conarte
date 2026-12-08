<?php

/** Panel: preguntas frecuentes del chatbot y preguntas que no supo responder. */
class AdminChatbotController extends PanelController
{
    public function __construct()
    {
        Auth::requireLogin();
    }

    // /admin/chatbot            → preguntas frecuentes
    // /admin/chatbot?vista=sin-respuesta → lo que los visitantes preguntaron y el bot no entendió
    public function index(): void
    {
        $vista     = ($_GET['vista'] ?? '') === 'sin-respuesta' ? 'sin-respuesta' : 'faq';
        $consultas = new ChatbotConsulta();

        $this->renderPanel('admin/chatbot/index', [
            'titulo'        => 'Chatbot',
            'seccion'       => 'chatbot',
            'vista'         => $vista,
            'faqs'          => $vista === 'faq' ? (new ChatbotFaq())->todas() : [],
            'sinRespuesta'  => $vista === 'sin-respuesta' ? $consultas->agrupadas() : [],
            'totalSinResp'  => $consultas->contar(),
        ]);
    }

    public function crear(): void
    {
        // Permite crear una FAQ a partir de una pregunta sin respuesta: /admin/chatbot/crear?pregunta=...
        $pregunta = mb_substr($this->texto($_GET['pregunta'] ?? ''), 0, 255);
        $this->formulario('Nueva pregunta frecuente',
            ['pregunta' => $pregunta, 'respuesta' => '', 'palabras_clave' => '', 'activo' => 1],
            [], '/admin/chatbot/guardar');
    }

    public function guardar(): void
    {
        $this->requerirPost('/admin/chatbot/crear');

        [$datos, $errores] = $this->validar($_POST);
        if ($errores) {
            $this->formulario('Nueva pregunta frecuente', $datos, $errores, '/admin/chatbot/guardar');
            return;
        }

        (new ChatbotFaq())->crear($datos);
        $this->redirigirConMensaje('/admin/chatbot', 'exito', 'Pregunta creada. El chatbot ya puede responderla.');
    }

    public function editar($id): void
    {
        $faq = $this->buscar((int) $id);
        $this->formulario('Editar pregunta frecuente', $faq, [], '/admin/chatbot/actualizar/' . $faq['id_faq']);
    }

    public function actualizar($id): void
    {
        $id = (int) $id;
        $this->requerirPost('/admin/chatbot/editar/' . $id);
        $this->buscar($id);

        [$datos, $errores] = $this->validar($_POST);
        if ($errores) {
            $this->formulario('Editar pregunta frecuente', $datos, $errores, '/admin/chatbot/actualizar/' . $id);
            return;
        }

        (new ChatbotFaq())->actualizar($id, $datos);
        $this->redirigirConMensaje('/admin/chatbot', 'exito', 'Pregunta actualizada.');
    }

    // Activa o desactiva una pregunta sin borrarla.
    public function alternar($id): void
    {
        $id = (int) $id;
        $this->requerirPost('/admin/chatbot');
        $faq = $this->buscar($id);

        (new ChatbotFaq())->cambiarActivo($id);
        $estado = (int) $faq['activo'] === 1 ? 'desactivada' : 'activada';
        $this->redirigirConMensaje('/admin/chatbot', 'exito', "Pregunta {$estado}.");
    }

    public function eliminar($id): void
    {
        Auth::requireRol('admin');
        $id = (int) $id;
        $this->requerirPost('/admin/chatbot');
        $this->buscar($id);

        (new ChatbotFaq())->eliminar($id);
        $this->redirigirConMensaje('/admin/chatbot', 'exito', 'Pregunta eliminada.');
    }

    // Quita de la lista una pregunta sin respuesta (ya atendida o irrelevante).
    public function descartar(): void
    {
        $this->requerirPost('/admin/chatbot?vista=sin-respuesta');
        $pregunta = $this->texto($_POST['pregunta'] ?? '');
        if ($pregunta !== '') {
            (new ChatbotConsulta())->eliminarPregunta($pregunta);
        }
        $this->redirigirConMensaje('/admin/chatbot?vista=sin-respuesta', 'exito', 'Pregunta descartada.');
    }

    public function vaciar(): void
    {
        Auth::requireRol('admin');
        $this->requerirPost('/admin/chatbot?vista=sin-respuesta');
        (new ChatbotConsulta())->vaciar();
        $this->redirigirConMensaje('/admin/chatbot?vista=sin-respuesta', 'exito', 'Lista vaciada.');
    }

    private function buscar(int $id): array
    {
        $faq = (new ChatbotFaq())->obtener($id);
        if (!$faq) {
            $this->redirigirConMensaje('/admin/chatbot', 'error', 'La pregunta no existe.');
        }
        return $faq;
    }

    private function formulario(string $titulo, array $faq, array $errores, string $accion): void
    {
        $this->renderPanel('admin/chatbot/form', [
            'titulo'  => $titulo,
            'seccion' => 'chatbot',
            'faq'     => $faq,
            'errores' => $errores,
            'accion'  => $accion,
        ]);
    }

    private function validar(array $post): array
    {
        // Palabras clave: se limpian espacios y se quitan vacías o repetidas.
        $claves = array_filter(array_map('trim', explode(',', $this->texto($post['palabras_clave'] ?? ''))), 'strlen');
        $claves = array_values(array_unique($claves));

        $datos = [
            'pregunta'       => $this->texto($post['pregunta'] ?? ''),
            'respuesta'      => $this->texto($post['respuesta'] ?? ''),
            'palabras_clave' => implode(',', $claves),
            'activo'         => isset($post['activo']) ? 1 : 0,
        ];

        $errores = [];
        if ($datos['pregunta'] === '') {
            $errores[] = 'La pregunta es obligatoria.';
        } elseif (mb_strlen($datos['pregunta']) > 255) {
            $errores[] = 'La pregunta admite máximo 255 caracteres.';
        }
        if ($datos['respuesta'] === '') {
            $errores[] = 'La respuesta es obligatoria.';
        } elseif (mb_strlen($datos['respuesta']) > 1500) {
            $errores[] = 'La respuesta admite máximo 1500 caracteres.';
        }
        if (mb_strlen($datos['palabras_clave']) > 255) {
            $errores[] = 'Las palabras clave admiten máximo 255 caracteres en total.';
        }
        if ($datos['palabras_clave'] === '') {
            $errores[] = 'Agrega al menos una palabra clave; sin ellas el bot casi no encontrará la pregunta.';
        }

        return [$datos, $errores];
    }
}
