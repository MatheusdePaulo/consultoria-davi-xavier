<?php

namespace App\Domain\Results\Support;

use GdImage;

/**
 * Acha a área útil de cada foto dentro do arquivo enviado, sem mexer nos pixels:
 *   - imagem com as fotos juntas (2 lado a lado ou 4 em grade): acha as divisões (faixa lisa entre as fotos
 *     ou a "costura" onde uma termina e a outra começa);
 *   - bordas e margens lisas (brancas ou pretas) nas pontas: ficam de fora da área.
 *
 * A análise roda numa cópia pequena (até 600 px) e o resultado volta para o tamanho real.
 */
class PhotoRegionDetector
{
    private const WORK_SIDE = 600;

    /** Desvio de brilho abaixo do qual uma linha/coluna é "lisa" (borda digital, não foto). */
    private const FLAT_SPREAD = 6.0;

    /** Bordas só podem levar até 25% de cada lado. */
    private const MAX_TRIM = 0.25;

    /**
     * @param  int  $photos  quantas fotos a imagem traz: 1, 2 (lado a lado) ou 4 (grade 2×2)
     * @return list<array{x: int, y: int, w: int, h: int}> uma área por foto: esquerda→direita, cima→baixo
     */
    public function detect(GdImage $image, int $photos = 1): array
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::WORK_SIDE / max($width, $height));
        $luma = $this->luminance($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        $workWidth = count($luma[0]);
        $workHeight = count($luma);

        $columns = $photos > 1 ? $this->cut($luma) : [$workWidth, 0];
        $rows = $photos === 4 ? $this->cut($this->transpose($luma)) : [$workHeight, 0];

        $areas = [];
        foreach ($photos === 4 ? [[0, $rows[0]], [$rows[1], $workHeight]] : [[0, $workHeight]] as [$top, $bottom]) {
            foreach ($photos > 1 ? [[0, $columns[0]], [$columns[1], $workWidth]] : [[0, $workWidth]] as [$left, $right]) {
                $areas[] = [$left, $top, $right - $left, $bottom - $top];
            }
        }

        return array_map(function (array $area) use ($luma, $scale, $width, $height): array {
            [$x, $y, $w, $h] = $this->trim($luma, ...$area);

            $left = (int) floor($x / $scale);
            $top = (int) floor($y / $scale);
            $right = min($width, (int) ceil(($x + $w) / $scale));
            $bottom = min($height, (int) ceil(($y + $h) / $scale));

            return ['x' => $left, 'y' => $top, 'w' => max(1, $right - $left), 'h' => max(1, $bottom - $top)];
        }, $areas);
    }

    /**
     * Onde dividir na horizontal: primeiro procura uma faixa lisa perto do meio; sem faixa, a costura mais forte
     * (onde uma foto termina e a outra começa); sem nenhuma das duas, o meio.
     *
     * @param  list<list<float>>  $luma
     * @return array{int, int} [fim da 1ª foto, início da 2ª]
     */
    private function cut(array $luma): array
    {
        $width = count($luma[0]);
        $height = count($luma);
        $from = (int) floor($width * 0.3);
        $to = (int) ceil($width * 0.7);
        $center = $width / 2;

        $gutter = null;
        $runStart = null;

        for ($x = $from; $x <= $to; $x++) {
            $flat = $x < $to && $this->spread($this->column($luma, $x, 0, $height)) < self::FLAT_SPREAD;

            if ($flat && $runStart === null) {
                $runStart = $x;
            } elseif (! $flat && $runStart !== null) {
                $run = [$runStart, $x];
                if ($gutter === null || abs(array_sum($run) / 2 - $center) < abs(array_sum($gutter) / 2 - $center)) {
                    $gutter = $run;
                }
                $runStart = null;
            }
        }

        if ($gutter !== null) {
            // Um pixel de folga de cada lado: a coluna vizinha da faixa costuma ser meio foto, meio faixa.
            return [max(1, $gutter[0] - 1), min($width - 1, $gutter[1] + 1)];
        }

        // Costura: quanto a coluna muda em relação à vizinha, em quantas linhas da imagem (uma borda de móvel
        // dentro da foto muda só num trecho; a emenda entre duas fotos atravessa a altura toda).
        $scores = [];
        for ($x = max(1, $from); $x < $to; $x++) {
            $rows = 0;
            for ($y = 0; $y < $height; $y++) {
                $rows += abs($luma[$y][$x] - $luma[$y][$x - 1]) > 10 ? 1 : 0;
            }
            $scores[$x] = $rows / $height;
        }

        // Montagens costumam dividir no meio: uma costura ali ganha de uma borda mais forte longe do meio.
        $nearCenter = array_filter($scores, fn (int $x): bool => abs($x - $center) <= $width * 0.03, ARRAY_FILTER_USE_KEY);
        $centerSeam = $nearCenter === [] ? null : (int) array_search(max($nearCenter), $nearCenter, true);
        $seam = (int) array_search(max($scores), $scores, true);

        $splitAt = match (true) {
            $centerSeam !== null && $scores[$centerSeam] >= 0.35 => $centerSeam,
            $scores[$seam] >= 0.75 => $seam,   // borda de objeto dentro de uma foto chega a ~0,6
            default => (int) round($center),
        };

        return [$splitAt, $splitAt];
    }

    /**
     * Linhas viram colunas (para achar a divisão entre a linha de cima e a de baixo com a mesma regra).
     *
     * @param  list<list<float>>  $luma
     * @return list<list<float>>
     */
    private function transpose(array $luma): array
    {
        return count($luma) === 1 ? array_map(fn (float $value): array => [$value], $luma[0]) : array_map(null, ...$luma);
    }

    /**
     * Tira das pontas as linhas e colunas lisas e muito claras/escuras (moldura, margem branca, faixa preta).
     *
     * @param  list<list<float>>  $luma
     * @return array{int, int, int, int}
     */
    private function trim(array $luma, int $x, int $y, int $w, int $h): array
    {
        $maxColumns = (int) floor($w * self::MAX_TRIM);
        $maxRows = (int) floor($h * self::MAX_TRIM);

        $left = 0;
        while ($left < $maxColumns && $this->isBorder($this->column($luma, $x + $left, $y, $h))) {
            $left++;
        }

        $right = 0;
        while ($right < $maxColumns && $this->isBorder($this->column($luma, $x + $w - 1 - $right, $y, $h))) {
            $right++;
        }

        $top = 0;
        while ($top < $maxRows && $this->isBorder(array_slice($luma[$y + $top], $x, $w))) {
            $top++;
        }

        $bottom = 0;
        while ($bottom < $maxRows && $this->isBorder(array_slice($luma[$y + $h - 1 - $bottom], $x, $w))) {
            $bottom++;
        }

        // Um pixel a mais (na cópia pequena) para não sobrar fiapo da borda na foto real.
        $left += $left > 0 ? 1 : 0;
        $right += $right > 0 ? 1 : 0;
        $top += $top > 0 ? 1 : 0;
        $bottom += $bottom > 0 ? 1 : 0;

        return [$x + $left, $y + $top, max(1, $w - $left - $right), max(1, $h - $top - $bottom)];
    }

    /**
     * @param  list<float>  $values
     */
    private function isBorder(array $values): bool
    {
        if ($values === [] || $this->spread($values) >= self::FLAT_SPREAD) {
            return false;
        }

        $mean = array_sum($values) / count($values);

        return $mean > 225 || $mean < 30;
    }

    /**
     * Desvio-padrão do brilho.
     *
     * @param  list<float>  $values
     */
    private function spread(array $values): float
    {
        $count = count($values);
        if ($count === 0) {
            return 0.0;
        }

        $mean = array_sum($values) / $count;
        $variance = 0.0;
        foreach ($values as $value) {
            $variance += ($value - $mean) ** 2;
        }

        return sqrt($variance / $count);
    }

    /**
     * @param  list<list<float>>  $luma
     * @return list<float>
     */
    private function column(array $luma, int $x, int $y, int $h): array
    {
        $values = [];
        for ($row = $y; $row < $y + $h; $row++) {
            $values[] = $luma[$row][$x];
        }

        return $values;
    }

    /**
     * Brilho (0–255) de cada pixel de uma cópia reduzida.
     *
     * @return list<list<float>>
     */
    private function luminance(GdImage $image, int $width, int $height): array
    {
        $small = imagecreatetruecolor($width, $height);
        imagecopyresampled($small, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        $luma = [];
        for ($y = 0; $y < $height; $y++) {
            $row = [];
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($small, $x, $y);
                $row[] = 0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF);
            }
            $luma[] = $row;
        }

        return $luma;
    }
}
