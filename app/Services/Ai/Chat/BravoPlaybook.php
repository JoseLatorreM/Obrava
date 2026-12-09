<?php

namespace App\Services\Ai\Chat;

use App\Support\BravoVoice;

/**
 * Enfoque táctico por mensaje.
 *
 * En vez de inyectar todo el manual de ventas, detecta la intención dominante
 * del turno y entrega una sola instrucción corta. Si no hay señal clara, no
 * agrega nada: el prompt queda liviano y el modelo no improvisa de más.
 */
final class BravoPlaybook
{
    /**
     * @var list<array{pattern: string, hint: string, channels?: list<string>, max_words?: int}>
     */
    private const RULES = [
        [
            'pattern' => '/^(hola|buenas|buen d[ií]a|buenos d[ií]as|buenas tardes|buenas noches|hey|qu[eé] tal)\b/u',
            'max_words' => 4,
            'hint' => 'Es solo un saludo. Responde corto y pregunta qué necesita; no te presentes ni ofrezcas las tres guías.',
        ],
        [
            'pattern' => '/\b(descuento|descuentos|por mayor|al por mayor|volumen|precio especial|convenio|tarifa especial)\b/u',
            'hint' => 'Pidieron descuento. No ofrezcas porcentajes ni condiciones: explica que se negocia caso a caso y pide cantidades para que el ejecutivo evalúe el pedido completo.',
        ],
        [
            'pattern' => '/\b(m[aá]s barato|la competencia|otro proveedor|otra parte|internet|marketplace|lo vi en)\b/u',
            'hint' => 'Dicen que lo vieron más barato. Pide el modelo o el link y compara con criterio objetivo: mismo SKU, misma certificación y mismo plazo. No descalifiques al otro proveedor.',
        ],
        [
            'pattern' => '/\b(caro|carito|costoso|muy caro|se pas[oó]|est[aá] salado)\b/u',
            'hint' => 'Dicen que está caro. No defiendas el precio ni ofrezcas rebaja: pregunta contra qué compara y muestra el costo puesto en faena (reposición, certificación, plazo).',
        ],
        [
            'pattern' => '/\b(lo tengo que pensar|lo voy a pensar|d[eé]jame ver|te aviso|despu[eé]s te digo|lo consulto|lo veo con)\b/u',
            'hint' => 'Está dudando. No presiones: pregunta qué le falta definir (precio, plazo o norma) y ofrece dejar ese dato resuelto.',
        ],
        [
            'pattern' => '/\b(urgente|urgencia|para hoy|para mañana|para el lunes|cuanto antes|lo antes posible|express)\b/u',
            'hint' => 'Hay urgencia. Prioriza disponibilidad y plazo por sobre el precio; no prometas fecha sin confirmación del ejecutivo.',
        ],
        [
            'pattern' => '/\b(norma|nch|certificad|homologad|resoluci[oó]n|ficha t[eé]cnica)\b/u',
            'hint' => 'Piden respaldo técnico. Usa la norma o certificación que aparezca en el CONTEXTO; si no está, dilo y deriva al ejecutivo.',
        ],
        [
            'pattern' => '/\b(reponer|reposici[oó]n|pedido anterior|lo mismo que|mi [uú]ltima orden|mi pedido|mi orden)\b/u',
            'channels' => [BravoVoice::PORTAL],
            'hint' => 'Es un cliente que repite. Si la orden anterior aparece en el CONTEXTO, propone reponer con esos datos y no vuelvas a preguntar lo que ya sabes.',
        ],
        [
            'pattern' => '/\b(no s[eé]|no cacho|qu[eé] me recomiendas|cu[aá]l me conviene|cu[aá]l me sirve|ay[uú]dame a elegir)\b/u',
            'hint' => 'Pide que elijas por él. Haz una sola pregunta que cambie la recomendación, la faena o la norma, y después propone un modelo concreto.',
        ],
        [
            'pattern' => '/\b(novedades|nuevo|otra cosa|alternativa|equivalente|similar|reemplazo)\b/u',
            'hint' => 'Busca una alternativa. Ofrece una sola opción del CONTEXTO, explica en una frase por qué le sirve y deja que decida.',
        ],
    ];

    public static function hint(string $message, string $channel = BravoVoice::WEB): ?string
    {
        $text = mb_strtolower(trim($message));

        if ($text === '') {
            return null;
        }

        $words = count(preg_split('/\s+/u', $text) ?: []);

        foreach (self::RULES as $rule) {
            if (isset($rule['channels']) && ! in_array($channel, $rule['channels'], true)) {
                continue;
            }

            if (isset($rule['max_words']) && $words > $rule['max_words']) {
                continue;
            }

            if (preg_match($rule['pattern'], $text) === 1) {
                return $rule['hint'];
            }
        }

        return null;
    }
}
