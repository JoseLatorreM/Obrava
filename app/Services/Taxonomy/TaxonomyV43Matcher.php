<?php

namespace App\Services\Taxonomy;

use App\Support\SearchText;
use App\Support\TaxonomyV43;

/**
 * Clasifica un texto de producto en una familia V4.3 usando la "Guía IA"
 * del maestro oficial. Devuelve null si no hay coincidencia suficiente.
 */
final class TaxonomyV43Matcher
{
    /** @var array<string, array{parent: string, keywords: list<array{variants: list<string>, length: int}>, exclusions: list<string>}>|null */
    private ?array $families = null;

    /** @var list<array{description: string, code: string}>|null */
    private ?array $cases = null;

    /**
     * Términos frecuentes que la Guía IA no lista con esa palabra.
     * Se evalúan del más largo al más corto para que las frases específicas
     * ganen sobre palabras contenidas en ellas.
     *
     * @var array<string, string>
     */
    private const TERM_OVERRIDES = [
        'amortiguador' => 'D11-F02',
        'absorbedor' => 'D11-F02',

        // Herramientas eléctricas portátiles.
        'atornillador de impacto' => 'D02-F08',
        'cortadora multifuncional' => 'D02-F07',
        'taladro percutor' => 'D02-F01',
        'esmeril angular' => 'D02-F02',
        'pulidora angular' => 'D02-F05',
        'pulidora' => 'D02-F05',
        'sierra circular' => 'D02-F03',
        'rotomartillo' => 'D02-F04',
        'motosierra' => 'D02-F03',
        'sierra sable' => 'D02-F03',

        // Hojas y accesorios de corte (van antes que "sierra sable").
        'hoja de sierra sable' => 'D04-F05',
        'hoja sierra sable' => 'D04-F05',
        'jgo sierra sable' => 'D04-F05',
        'kit sierra sable' => 'D04-F05',
        'un sierra sable' => 'D04-F05',
        'hoja de sierra' => 'D04-F05',
        'sierra copa' => 'D04-F04',
        'sierras copa' => 'D04-F04',

        // Instrumentación de medición.
        'medidor de distancia' => 'D31-F06',
        'multiplicador de torque' => 'D31-F07',
        'verificador torque' => 'D31-F07',
        'verificador diametro' => 'D31-F13',
        'reloj comparador' => 'D31-F10',
        'reloj palpador' => 'D31-F10',
        'base magnetica' => 'D31-F10',
        'calibre espesor' => 'D31-F14',
        'medidor de capas' => 'D31-F14',
        'rugosimetro' => 'D31-F14',
        'escala lineal' => 'D31-F11',
        'telemetro' => 'D31-F06',
        'termometro' => 'D31-F04',
        'multitester' => 'D31-F02',
        'amperimetro' => 'D31-F02',
        'busca polo' => 'D31-F02',

        // Maquinaria y equipos.
        'hidrolavadora' => 'D15-F06',
        'aspiradora' => 'D15-F06',
        'motobomba' => 'D15-F01',
        'motor bencinero' => 'D15-F04',
        'motor diesel' => 'D15-F04',
        'cilindro hidraulico' => 'D19-F03',
        'cilindro neumatico' => 'D20-F03',
        'curvadora' => 'D54-F03',
        'engrasadora' => 'D21-F04',
        'compactadora' => 'D14-F03',
        'alisadora' => 'D14-F05',
        'carretilla manual' => 'D35-F06',

        // Abrasivos, limpieza y pintura. Ojo: "sin escobillas" es motor
        // brushless, no una escobilla abrasiva.
        'cepillo de alambre' => 'D05-F05',
        'escobilla alambre' => 'D05-F05',
        'escobilla laton' => 'D05-F05',
        'escobilla de bronce' => 'D05-F05',
        'escobilla de acero' => 'D05-F05',
        'escobilla c mango' => 'D05-F05',
        'escobilla bronce' => 'D05-F05',
        'grata' => 'D05-F05',
        'diamantada' => 'D05-F08',
        'pasta de pulir' => 'D05-F07',
        'liquido pulidor' => 'D05-F07',
        'disco de fieltro' => 'D05-F07',
        'cera protectora' => 'D05-F07',
        'toalla de papel' => 'D34-F02',
        'toallita humeda' => 'D34-F11',
        'huaipe' => 'D34-F04',

        // Herramientas y almacenamiento.
        'cepillo electrico' => 'D02-F10',
        'caja de herramienta' => 'D35-F08',
        'maleta para herramienta' => 'D35-F08',
        'mochila porta herramienta' => 'D35-F08',
        'carro de herramienta' => 'D35-F09',
        'mueble para herramienta' => 'D35-F09',
        'knock out' => 'D01-F15',
        'sacabocado' => 'D01-F15',
        'cuchillo cartonero' => 'D01-F06',
        'filtro regulador' => 'D20-F05',
        'lubricador de aire' => 'D20-F05',

        // Seguridad y electricidad.
        'cerradura electrica' => 'D42-F04',
        'detector de gases' => 'D12-F07',
    ];

    /**
     * @return array{code: string, score: int}|null
     */
    public function match(string $text, ?string $preferredParent = null): ?array
    {
        $text = ' '.SearchText::normalize($text).' ';

        $caseCode = $this->matchCase($text);

        if ($caseCode !== null) {
            return ['code' => $caseCode, 'score' => 100];
        }

        foreach ($this->termOverrides() as $term => $code) {
            if (str_contains($text, $term)) {
                return ['code' => $code, 'score' => 90];
            }
        }

        $best = null;
        $bestScore = 0;

        foreach ($this->families() as $code => $family) {
            if ($this->hitsAny($text, $family['exclusions'])) {
                continue;
            }

            $score = 0;

            foreach ($family['keywords'] as $keyword) {
                foreach ($keyword['variants'] as $variant) {
                    if (str_contains($text, ' '.$variant.' ') || str_contains($text, $variant)) {
                        $score += $keyword['length'];

                        break;
                    }
                }
            }

            if ($preferredParent !== null && $family['parent'] === $preferredParent) {
                $score += 5;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = ['code' => $code, 'score' => $score];
            }
        }

        return $bestScore >= 8 ? $best : null;
    }

    /**
     * @return array<string, string>
     */
    private function termOverrides(): array
    {
        $terms = self::TERM_OVERRIDES;
        uksort($terms, static fn (string $left, string $right): int => mb_strlen($right) <=> mb_strlen($left));

        return $terms;
    }

    /**
     * @return array<string, array{parent: string, keywords: list<array{variants: list<string>, length: int}>, exclusions: list<string>}>
     */
    private function families(): array
    {
        if ($this->families !== null) {
            return $this->families;
        }

        $families = [];

        foreach ((array) (TaxonomyV43::data()['guide'] ?? []) as $row) {
            $code = (string) ($row['family'] ?? '');

            if ($code === '') {
                continue;
            }

            $keywords = [];

            foreach (array_filter(array_map(
                static fn (string $item): string => trim(SearchText::normalize($item)),
                explode(';', (string) ($row['keywords'] ?? '')),
            )) as $item) {
                $variants = array_values(array_unique(array_filter(
                    SearchText::variants($item),
                    static fn (string $variant): bool => mb_strlen($variant) >= 4,
                )));

                if ($variants !== []) {
                    $keywords[] = ['variants' => $variants, 'length' => mb_strlen($item)];
                }
            }

            $exclusions = array_filter(array_map(
                static fn (string $item): string => trim(SearchText::normalize($item)),
                explode(';', (string) ($row['exclusions'] ?? '')),
            ));

            $families[$code] = [
                'parent' => str_contains($code, '-F') ? strstr($code, '-F', true) : $code,
                'keywords' => array_values($keywords),
                'exclusions' => array_values($exclusions),
            ];
        }

        return $this->families = $families;
    }

    /**
     * @param  list<string>  $phrases
     */
    private function hitsAny(string $text, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if ($phrase !== '' && mb_strlen($phrase) >= 4 && str_contains($text, $phrase)) {
                return true;
            }
        }

        return false;
    }

    private function matchCase(string $text): ?string
    {
        if ($this->cases === null) {
            $cases = [];

            foreach ((array) (TaxonomyV43::data()['cases'] ?? []) as $row) {
                $description = trim(SearchText::normalize((string) ($row['description'] ?? '')));
                $code = trim((string) ($row['target_code'] ?? ''));

                if ($description !== '' && mb_strlen($description) >= 8 && $code !== '') {
                    $cases[] = ['description' => $description, 'code' => $code];
                }
            }

            usort($cases, static fn (array $left, array $right): int => mb_strlen($right['description']) <=> mb_strlen($left['description']));

            $this->cases = $cases;
        }

        foreach ($this->cases as $case) {
            if (str_contains($text, $case['description'])) {
                return $case['code'];
            }
        }

        return null;
    }
}
