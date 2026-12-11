<?php

namespace App\Domain\Results\Support;

use App\Domain\Results\Models\Result;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Monta o antes/depois padronizado: uma imagem de exatamente 1095×795, sem bordas nem divisórias,
 * com as fotos lado a lado (antes | depois) ou em grade 2×2 (2º ângulo embaixo).
 *
 * Só recorta, aproxima/afasta por igual nos dois eixos e desloca cada foto. Nunca altera os pixels da pessoa.
 * O enquadramento de cada quadro ("crop") é escolhido no navegador pela detecção de pose (ver result-framing.js)
 * ou ajustado à mão; aqui ele é conferido de novo para não sobrar área vazia nem distorcer.
 *
 * Formato salvo em results.composition:
 *   reviewed: false enquanto o enquadramento for o automático do servidor (centro), true depois de aprovado no painel;
 *   cells: um por quadro, na ordem esquerda→direita, cima→baixo:
 *     slot   — de qual foto original vem (before, after, second_before, second_after);
 *     region — área útil dessa foto no arquivo (sem bordas; metade da imagem quando vieram as duas juntas);
 *     crop   — janela da foto que aparece no quadro (x, y, largura; a altura sai da proporção do quadro).
 */
class ResultComposer
{
    public const WIDTH = 1095;

    public const HEIGHT = 795;

    /** Uma foto pode ser ampliada no máximo 4× (mais que isso só mostra pixel). */
    public const MAX_UPSCALE = 4.0;

    /** A partir daqui a foto já perde nitidez visível: o painel avisa. */
    public const SOFT_UPSCALE = 1.35;

    private const QUALITY = 90;

    public function __construct(private PhotoRegionDetector $detector) {}

    /**
     * Quadros da montagem, em pixels da imagem final.
     *
     * @return list<array{x: int, y: int, w: int, h: int}>
     */
    public static function cells(bool $grid): array
    {
        $leftWidth = intdiv(self::WIDTH, 2);
        $rows = $grid ? [[0, intdiv(self::HEIGHT, 2)], [intdiv(self::HEIGHT, 2), self::HEIGHT - intdiv(self::HEIGHT, 2)]] : [[0, self::HEIGHT]];
        $cells = [];

        foreach ($rows as [$top, $height]) {
            $cells[] = ['x' => 0, 'y' => $top, 'w' => $leftWidth, 'h' => $height];
            $cells[] = ['x' => $leftWidth, 'y' => $top, 'w' => self::WIDTH - $leftWidth, 'h' => $height];
        }

        return $cells;
    }

    /**
     * Fotos novas (ou trocadas): acha as áreas úteis, enquadra pelo centro e monta.
     * O enquadramento pelo corpo é feito depois, na tela "Enquadramento".
     */
    public function initialize(Result $result): void
    {
        $cells = [];
        $images = [];
        $paths = $result->photoPaths();

        // As 4 fotos numa imagem só (grade 2×2 já montada): divide em 4.
        if (count($paths) === 4 && count(array_unique($paths)) === 1) {
            $regions = $this->detector->detect($images[$result->before_path] = $this->load($result->before_path), photos: 4);
            $cells = array_map(fn (string $slot, array $region): array => ['slot' => $slot, 'region' => $region], Result::SLOTS, $regions);
        }

        foreach ($cells === [] ? $this->rowsOf($result) : [] as [$beforeSlot, $afterSlot]) {
            $beforePath = $result->{$beforeSlot.'_path'};
            $afterPath = $result->{$afterSlot.'_path'};

            if ($beforePath === $afterPath) {
                [$left, $right] = $this->detector->detect($images[$beforePath] ??= $this->load($beforePath), photos: 2);
                $cells[] = ['slot' => $beforeSlot, 'region' => $left];
                $cells[] = ['slot' => $afterSlot, 'region' => $right];

                continue;
            }

            $cells[] = ['slot' => $beforeSlot, 'region' => $this->detector->detect($images[$beforePath] ??= $this->load($beforePath))[0]];
            $cells[] = ['slot' => $afterSlot, 'region' => $this->detector->detect($images[$afterPath] ??= $this->load($afterPath))[0]];
        }

        $geometry = self::cells($result->hasSecondRow());
        foreach ($cells as $index => $cell) {
            $cells[$index]['crop'] = self::coverCrop($cell['region'], $geometry[$index]);
        }

        $result->composition = ['reviewed' => false, 'cells' => $cells];
        $this->render($result, $images);
    }

    /**
     * Enquadramento vindo do painel: confere cada quadro, salva e monta de novo.
     *
     * @param  list<array{slot: string, region: array<string, int|float>, crop: array<string, int|float>}>  $cells
     * @return list<string> avisos para o painel (ex.: foto muito ampliada)
     */
    public function apply(Result $result, array $cells): array
    {
        $paths = $result->photoPaths();
        $geometry = self::cells($result->hasSecondRow());

        if (count($cells) !== count($geometry)) {
            throw new RuntimeException('A montagem não tem o número de fotos esperado.');
        }

        $images = [];
        $clean = [];
        $warnings = [];

        foreach ($cells as $index => $cell) {
            $path = $paths[$cell['slot']] ?? throw new RuntimeException('Foto inexistente na montagem.');
            $image = $images[$path] ??= $this->load($path);

            $region = self::clampRegion($cell['region'], imagesx($image), imagesy($image));
            $crop = self::clampCrop($region, $cell['crop'], $geometry[$index]);
            $clean[] = ['slot' => $cell['slot'], 'region' => $region, 'crop' => $crop];

            $upscale = $geometry[$index]['w'] / $crop['w'];
            if ($upscale > self::SOFT_UPSCALE) {
                $warnings[] = sprintf('A foto %d foi ampliada %s× e pode ficar sem nitidez. Se possível, use uma foto com mais resolução.', $index + 1, number_format($upscale, 1, ',', ''));
            }
        }

        $result->composition = ['reviewed' => true, 'cells' => $clean];
        $this->render($result, $images);

        return $warnings;
    }

    /**
     * A janela que cobre o quadro inteiro, o maior possível, centralizada na área útil.
     *
     * @param  array{x: int, y: int, w: int, h: int}  $region
     * @param  array{x: int, y: int, w: int, h: int}  $cell
     * @return array{x: float, y: float, w: float}
     */
    public static function coverCrop(array $region, array $cell): array
    {
        $width = min($region['w'], $region['h'] * $cell['w'] / $cell['h']);
        $height = $width * $cell['h'] / $cell['w'];

        return [
            'x' => round($region['x'] + ($region['w'] - $width) / 2, 2),
            'y' => round($region['y'] + ($region['h'] - $height) / 2, 2),
            'w' => round($width, 2),
        ];
    }

    /**
     * Mantém a janela dentro da área útil (sem área vazia) e com zoom entre "cobrir o quadro" e 4×.
     * A altura vem sempre da proporção do quadro: a foto nunca estica.
     *
     * @param  array{x: int, y: int, w: int, h: int}  $region
     * @param  array<string, int|float>  $crop
     * @param  array{x: int, y: int, w: int, h: int}  $cell
     * @return array{x: float, y: float, w: float}
     */
    public static function clampCrop(array $region, array $crop, array $cell): array
    {
        $ratio = $cell['h'] / $cell['w'];
        $maxWidth = min($region['w'], $region['h'] / $ratio);
        $minWidth = min($maxWidth, $cell['w'] / self::MAX_UPSCALE);
        $width = max($minWidth, min($maxWidth, (float) ($crop['w'] ?? $maxWidth)));
        $height = $width * $ratio;

        return [
            'x' => round(max($region['x'], min($region['x'] + $region['w'] - $width, (float) ($crop['x'] ?? 0))), 2),
            'y' => round(max($region['y'], min($region['y'] + $region['h'] - $height, (float) ($crop['y'] ?? 0))), 2),
            'w' => round($width, 2),
        ];
    }

    /**
     * @param  array<string, int|float>  $region
     * @return array{x: int, y: int, w: int, h: int}
     */
    public static function clampRegion(array $region, int $imageWidth, int $imageHeight): array
    {
        $x = max(0, min($imageWidth - 16, (int) round((float) ($region['x'] ?? 0))));
        $y = max(0, min($imageHeight - 16, (int) round((float) ($region['y'] ?? 0))));

        return [
            'x' => $x,
            'y' => $y,
            'w' => max(16, min($imageWidth - $x, (int) round((float) ($region['w'] ?? $imageWidth)))),
            'h' => max(16, min($imageHeight - $y, (int) round((float) ($region['h'] ?? $imageHeight)))),
        ];
    }

    /**
     * Desenha os quadros e grava a montagem como arquivo novo (WebP; JPEG se o servidor não tiver WebP).
     *
     * @param  array<string, GdImage>  $images  fotos já abertas, por caminho
     */
    private function render(Result $result, array $images = []): void
    {
        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        $geometry = self::cells($result->hasSecondRow());
        $paths = $result->photoPaths();

        foreach ($result->composition['cells'] as $index => $cell) {
            $box = $geometry[$index];
            $crop = $cell['crop'];
            $source = $images[$paths[$cell['slot']]] ??= $this->load($paths[$cell['slot']]);
            $sourceX = (int) round($crop['x']);
            $sourceY = (int) round($crop['y']);

            // O arredondamento nunca pode passar da borda da foto (viraria faixa preta).
            imagecopyresampled(
                $canvas, $source,
                $box['x'], $box['y'], $sourceX, $sourceY, $box['w'], $box['h'],
                min((int) round($crop['w']), imagesx($source) - $sourceX),
                min((int) round($crop['w'] * $box['h'] / $box['w']), imagesy($source) - $sourceY),
            );
        }

        $webp = function_exists('imagewebp');
        ob_start();
        $webp ? imagewebp($canvas, null, self::QUALITY) : imagejpeg($canvas, null, self::QUALITY);
        $path = 'results/composite/'.Str::random(40).($webp ? '.webp' : '.jpg');
        Storage::disk(Result::DISK)->put($path, (string) ob_get_clean());

        $previous = $result->composite_path;
        $result->composite_path = $path;
        $result->save();

        if ($previous !== null && $previous !== $path) {
            Storage::disk(Result::DISK)->delete($previous);
        }
    }

    /**
     * Linhas da montagem: [antes, depois] e, se houver, o 2º ângulo.
     *
     * @return list<array{string, string}>
     */
    private function rowsOf(Result $result): array
    {
        return $result->hasSecondRow()
            ? [['before', 'after'], ['second_before', 'second_after']]
            : [['before', 'after']];
    }

    private function load(string $path): GdImage
    {
        $image = @imagecreatefromstring((string) Storage::disk(Result::DISK)->get($path));

        if (! $image instanceof GdImage) {
            throw new RuntimeException('Não foi possível ler uma das fotos.');
        }

        return $image;
    }
}
