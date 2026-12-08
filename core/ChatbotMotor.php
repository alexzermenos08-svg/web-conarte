<?php

/**
 * Motor de respuestas del chatbot (sin base de datos, fácil de probar).
 *
 * Compara el mensaje del visitante con las palabras clave y la pregunta de cada FAQ:
 *  - Se normaliza el texto (minúsculas, sin acentos ni signos) y se reduce cada palabra
 *    a una raíz corta para que «cotizar», «cotización» y «cotizaciones» coincidan.
 *  - Una palabra clave (o frase) coincide cuando todas sus raíces aparecen en el mensaje.
 *  - Puntaje: cada palabra clave que coincide suma 2 + 2 por cada palabra que la forma;
 *    cada raíz de la pregunta presente en el mensaje suma 1.
 */
class ChatbotMotor
{
    public const UMBRAL_RESPUESTA   = 4;   // puntaje mínimo para responder directamente
    public const UMBRAL_SUGERENCIA  = 2;   // puntaje mínimo para sugerir preguntas

    private const VACIAS = [
        'a', 'al', 'algo', 'ante', 'con', 'cual', 'cuales', 'de', 'del', 'el', 'ella', 'ellos', 'en', 'era',
        'es', 'esa', 'ese', 'eso', 'esta', 'este', 'esto', 'estoy', 'la', 'las', 'le', 'les', 'lo', 'los',
        'me', 'mi', 'mis', 'muy', 'nos', 'o', 'para', 'pero', 'por', 'que', 'quien', 'quiero', 'saber',
        'se', 'si', 'sin', 'son', 'su', 'sus', 'te', 'tu', 'tus', 'un', 'una', 'uno', 'unos', 'unas', 'y',
        'ya', 'yo', 'hay', 'favor', 'podria', 'podrian', 'puedo', 'pueden', 'gustaria', 'informacion',
    ];

    private const SALUDOS    = ['hola', 'holi', 'hey', 'buenas', 'buenos', 'saludos', 'buen', 'dia', 'dias', 'tardes', 'noches', 'que tal'];
    private const GRACIAS    = ['gracias', 'muchas gracias', 'te agradezco', 'perfecto', 'excelente', 'genial', 'ok gracias', 'muy amable'];
    private const DESPEDIDAS = ['adios', 'hasta luego', 'nos vemos', 'bye', 'chao', 'hasta pronto'];

    // "¿Dónde están ubicadas?" → "donde estan ubicadas"
    public static function normalizar(string $texto): string
    {
        $texto = mb_strtolower($texto, 'UTF-8');
        $texto = strtr($texto, [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n',
        ]);
        $texto = preg_replace('/[^a-z0-9 ]+/', ' ', $texto) ?? '';
        return trim(preg_replace('/\s+/', ' ', $texto) ?? '');
    }

    // Raíz corta: quita la "s" final y se queda con 5 letras como máximo.
    public static function raiz(string $palabra): string
    {
        if (strlen($palabra) > 3 && str_ends_with($palabra, 's')) {
            $palabra = substr($palabra, 0, -1);
        }
        return strlen($palabra) > 5 ? substr($palabra, 0, 5) : $palabra;
    }

    // Raíces del texto, sin palabras vacías. Si todo eran palabras vacías, las conserva.
    public static function raices(string $texto): array
    {
        $palabras = $texto === '' ? [] : explode(' ', self::normalizar($texto));
        $utiles   = array_values(array_filter($palabras, fn ($p) => $p !== '' && !in_array($p, self::VACIAS, true)));
        $base     = $utiles ?: array_values(array_filter($palabras, fn ($p) => $p !== ''));
        return array_values(array_unique(array_map([self::class, 'raiz'], $base)));
    }

    /**
     * @param array $faqs filas de chatbot_faq (pregunta, respuesta, palabras_clave, ...)
     * @return array{faq: ?array, puntaje: int, sugerencias: array}
     */
    public static function buscar(string $mensaje, array $faqs): array
    {
        $mensajeRaices = self::raices($mensaje);
        $puntajes = [];

        foreach ($faqs as $i => $faq) {
            $puntaje = 0;

            $vistas = [];   // «casa» y «casas» tienen la misma raíz: cuentan una sola vez
            foreach (explode(',', (string) ($faq['palabras_clave'] ?? '')) as $clave) {
                $raicesClave = self::raices($clave);
                sort($raicesClave);
                $firma = implode(' ', $raicesClave);
                if ($raicesClave && !isset($vistas[$firma]) && !array_diff($raicesClave, $mensajeRaices)) {
                    $vistas[$firma] = true;
                    $puntaje += 2 + 2 * count($raicesClave);
                }
            }

            $puntaje += count(array_intersect(self::raices((string) $faq['pregunta']), $mensajeRaices));
            $puntajes[$i] = $puntaje;
        }

        arsort($puntajes);
        $mejorIndice = array_key_first($puntajes);
        $mejor       = $mejorIndice === null ? 0 : $puntajes[$mejorIndice];

        if ($mejor >= self::UMBRAL_RESPUESTA) {
            return ['faq' => $faqs[$mejorIndice], 'puntaje' => $mejor, 'sugerencias' => []];
        }

        $sugerencias = [];
        foreach ($puntajes as $i => $p) {
            if ($p >= self::UMBRAL_SUGERENCIA && count($sugerencias) < 3) {
                $sugerencias[] = $faqs[$i];
            }
        }
        return ['faq' => null, 'puntaje' => $mejor, 'sugerencias' => $sugerencias];
    }

    // 'saludo', 'gracias', 'despedida' o null. Solo para mensajes cortos.
    public static function intencion(string $mensaje): ?string
    {
        $n = self::normalizar($mensaje);
        if ($n === '' || str_word_count($n) > 5) {
            return null;
        }
        $palabras = explode(' ', $n);

        foreach (self::GRACIAS as $g) {
            if (str_contains(' ' . $n . ' ', ' ' . $g . ' ')) {
                return 'gracias';
            }
        }
        foreach (self::DESPEDIDAS as $d) {
            if (str_contains(' ' . $n . ' ', ' ' . $d . ' ')) {
                return 'despedida';
            }
        }
        $soloSaludo = true;
        foreach ($palabras as $p) {
            if (!in_array($p, self::SALUDOS, true)) {
                $soloSaludo = false;
                break;
            }
        }
        return $soloSaludo ? 'saludo' : null;
    }
}
