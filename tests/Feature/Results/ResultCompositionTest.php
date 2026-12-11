<?php

namespace Tests\Feature\Results;

use App\Domain\Core\Services\Settings;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Domain\Results\Support\PhotoRegionDetector;
use App\Domain\Results\Support\ResultComposer;
use App\Models\User;
use GdImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResultCompositionTest extends TestCase
{
    use RefreshDatabase;

    private const RED = [200, 40, 40];

    private const GREEN = [40, 180, 60];

    private const BLUE = [40, 70, 200];

    private const YELLOW = [220, 200, 40];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Result::DISK);
        mt_srand(7);
    }

    public function test_two_separate_photos_become_one_image_of_exactly_1095_by_795(): void
    {
        $result = $this->createResult([
            'before_photo' => $this->upload($this->photo(900, 1200, self::RED)),
            'after_photo' => $this->upload($this->photo(1500, 1000, self::GREEN)),
        ]);

        $this->assertSame(['reviewed' => false], array_intersect_key($result->composition, ['reviewed' => true]));
        $this->assertCount(2, $result->composition['cells']);
        $this->assertStringStartsWith('results/composite/', $result->composite_path);

        $composite = $this->composite($result);
        $this->assertSame([1095, 795], [imagesx($composite), imagesy($composite)]);
        $this->assertColorNear(self::RED, $composite, 270, 400);     // antes à esquerda
        $this->assertColorNear(self::GREEN, $composite, 820, 400);   // depois à direita
    }

    public function test_an_image_with_both_photos_is_split_and_its_white_borders_left_out(): void
    {
        // Antes | faixa branca | depois, com margem branca em volta de tudo (como print de rede social).
        $canvas = $this->fill(imagecreatetruecolor(1640, 1100), [255, 255, 255]);
        imagecopy($canvas, $this->photo(760, 1000, self::RED), 40, 50, 0, 0, 760, 1000);
        imagecopy($canvas, $this->photo(760, 1000, self::GREEN), 840, 50, 0, 0, 760, 1000);

        $result = $this->createResult(['before_photo' => $this->upload($canvas)]);

        $this->assertSame($result->before_path, $result->after_path);
        [$left, $right] = array_column($result->composition['cells'], 'region');
        $this->assertRegionWithin($left, 40, 50, 800, 1050);
        $this->assertRegionWithin($right, 840, 50, 1600, 1050);

        $composite = $this->composite($result);
        foreach ([[5, 5], [540, 5], [5, 790], [550, 5], [1090, 790], [547, 400]] as [$x, $y]) {
            $this->assertNotWhite($composite, $x, $y);   // nenhuma borda branca na montagem
        }
        $this->assertColorNear(self::RED, $composite, 270, 400);
        $this->assertColorNear(self::GREEN, $composite, 820, 400);
    }

    public function test_photos_glued_without_a_gap_are_split_at_the_seam(): void
    {
        $canvas = imagecreatetruecolor(1400, 1000);
        imagecopy($canvas, $this->photo(800, 1000, self::BLUE), 0, 0, 0, 0, 800, 1000);
        imagecopy($canvas, $this->photo(600, 1000, self::YELLOW), 800, 0, 0, 0, 600, 1000);

        [$left, $right] = app(PhotoRegionDetector::class)->detect($canvas, photos: 2);

        $this->assertEqualsWithDelta(800, $left['x'] + $left['w'], 6);
        $this->assertEqualsWithDelta(800, $right['x'], 6);
    }

    public function test_a_normal_photo_keeps_its_whole_area(): void
    {
        [$region] = app(PhotoRegionDetector::class)->detect($this->photo(1200, 1600, self::RED));

        $this->assertSame(['x' => 0, 'y' => 0, 'w' => 1200, 'h' => 1600], $region);
    }

    public function test_four_photos_make_a_two_by_two_grid_with_before_on_the_left(): void
    {
        $result = $this->createResult([
            'before_photo' => $this->upload($this->photo(900, 1200, self::RED)),
            'after_photo' => $this->upload($this->photo(900, 1200, self::GREEN)),
            'second_before_photo' => $this->upload($this->photo(1000, 1000, self::BLUE)),
            'second_after_photo' => $this->upload($this->photo(700, 1300, self::YELLOW)),
        ]);

        $this->assertTrue($result->hasSecondRow());
        $this->assertSame(['before', 'after', 'second_before', 'second_after'], array_column($result->composition['cells'], 'slot'));

        $composite = $this->composite($result);
        $this->assertSame([1095, 795], [imagesx($composite), imagesy($composite)]);
        $this->assertColorNear(self::RED, $composite, 270, 200);
        $this->assertColorNear(self::GREEN, $composite, 820, 200);
        $this->assertColorNear(self::BLUE, $composite, 270, 600);
        $this->assertColorNear(self::YELLOW, $composite, 820, 600);
    }

    public function test_one_image_with_four_photos_becomes_the_grid(): void
    {
        $canvas = imagecreatetruecolor(1600, 1200);
        foreach ([[0, 0, self::RED], [800, 0, self::GREEN], [0, 600, self::BLUE], [800, 600, self::YELLOW]] as [$x, $y, $color]) {
            imagecopy($canvas, $this->photo(800, 600, $color), $x, $y, 0, 0, 800, 600);
        }

        $result = $this->createResult(['before_photo' => $this->upload($canvas), 'combined_layout' => 'grid']);

        $this->assertTrue($result->hasSecondRow());
        $this->assertCount(1, array_unique($result->photoPaths()));
        $regions = array_column($result->composition['cells'], 'region');
        $this->assertRegionWithin($regions[0], 0, 0, 800, 600);
        $this->assertRegionWithin($regions[3], 800, 600, 1600, 1200);

        $composite = $this->composite($result);
        $this->assertColorNear(self::RED, $composite, 270, 200);
        $this->assertColorNear(self::GREEN, $composite, 820, 200);
        $this->assertColorNear(self::BLUE, $composite, 270, 600);
        $this->assertColorNear(self::YELLOW, $composite, 820, 600);

        // Voltar para "2 fotos" desfaz a grade sem pedir a imagem de novo.
        $this->put(route('admin.results.update', $result), ['display_name' => $result->display_name, 'combined_layout' => 'pair'])
            ->assertRedirect(route('admin.results.framing.edit', $result));
        $this->assertFalse($result->fresh()->hasSecondRow());
        $this->assertCount(2, $result->fresh()->composition['cells']);
    }

    public function test_the_second_angle_needs_its_before_photo(): void
    {
        $this->actingAs(User::factory()->create())->post(route('admin.results.store'), [
            'display_name' => 'Ana, 34',
            'before_photo' => $this->upload($this->photo(600, 800, self::RED)),
            'after_photo' => $this->upload($this->photo(600, 800, self::GREEN)),
            'second_after_photo' => $this->upload($this->photo(600, 800, self::BLUE)),
        ])->assertSessionHasErrors('second_before_photo');

        $this->assertSame(0, Result::query()->count());
    }

    public function test_the_framing_page_opens_with_the_photos_and_the_cells(): void
    {
        $result = $this->createResult([
            'before_photo' => $this->upload($this->photo(900, 1200, self::RED)),
            'after_photo' => $this->upload($this->photo(900, 1200, self::GREEN)),
        ]);

        $this->get(route('admin.results.framing.edit', $result))
            ->assertOk()
            ->assertSee('data-framing-config', false)
            ->assertSee('resources/js/admin/result-framing.js', false)
            ->assertViewHas('framing', fn (array $framing): bool => $framing['width'] === 1095
                && $framing['height'] === 795
                && count($framing['cells']) === 2
                && $framing['images']['after'] === route('admin.results.file', [$result, 'depois']));
    }

    public function test_an_old_result_without_composition_is_assembled_when_framing_opens(): void
    {
        $result = Result::factory()->create();
        Storage::disk(Result::DISK)->put($result->before_path, $this->jpeg($this->photo(800, 1000, self::RED)));
        Storage::disk(Result::DISK)->put($result->after_path, $this->jpeg($this->photo(800, 1000, self::GREEN)));

        $this->actingAs(User::factory()->create())->get(route('admin.results.framing.edit', $result))->assertOk();

        $this->assertNotNull($result->fresh()->composite_path);
    }

    public function test_saved_framing_is_kept_inside_the_photo_and_never_stretched(): void
    {
        $result = $this->createResult([
            'before_photo' => $this->upload($this->photo(900, 1200, self::RED)),
            'after_photo' => $this->upload($this->photo(900, 1200, self::GREEN)),
        ]);
        $oldComposite = $result->composite_path;
        $cells = $result->composition['cells'];
        $cells[0]['crop'] = ['x' => 800, 'y' => 1150, 'w' => 5000];   // fora da foto e maior que ela
        $cells[1]['crop'] = ['x' => 200, 'y' => 200, 'w' => 600];

        $this->put(route('admin.results.framing.update', $result), ['composition' => json_encode($cells)])
            ->assertRedirect(route('admin.results.show', $result))
            ->assertSessionHas('framing_warnings', []);

        $result->refresh();
        $this->assertTrue($result->composition['reviewed']);
        $geometry = ResultComposer::cells(false);

        foreach ($result->composition['cells'] as $index => $cell) {
            $crop = $cell['crop'];
            $height = $crop['w'] * $geometry[$index]['h'] / $geometry[$index]['w'];   // a altura sai da proporção do quadro
            $this->assertGreaterThanOrEqual(0, $crop['x']);
            $this->assertGreaterThanOrEqual(0, $crop['y']);
            $this->assertLessThanOrEqual(900.01, $crop['x'] + $crop['w']);
            $this->assertLessThanOrEqual(1200.01, $crop['y'] + $height);
        }
        $this->assertSame(['x' => 200.0, 'y' => 200.0, 'w' => 600.0], array_map('floatval', $result->composition['cells'][1]['crop']));

        $composite = $this->composite($result);
        $this->assertSame([1095, 795], [imagesx($composite), imagesy($composite)]);
        $this->assertColorNear(self::RED, $composite, 3, 3);   // sem faixa preta nos cantos
        $this->assertColorNear(self::RED, $composite, 543, 791);
        Storage::disk(Result::DISK)->assertMissing($oldComposite);   // a montagem antiga sai, as fotos originais ficam
        Storage::disk(Result::DISK)->assertExists([$result->before_path, $result->after_path]);
    }

    public function test_a_photo_zoomed_too_much_is_limited_and_the_panel_warns(): void
    {
        $result = $this->createResult([
            'before_photo' => $this->upload($this->photo(900, 1200, self::RED)),
            'after_photo' => $this->upload($this->photo(900, 1200, self::GREEN)),
        ]);
        $cells = $result->composition['cells'];
        $cells[1]['crop'] = ['x' => 100, 'y' => 100, 'w' => 10];

        $this->put(route('admin.results.framing.update', $result), ['composition' => json_encode($cells)])
            ->assertSessionHas('framing_warnings', fn (array $warnings): bool => count($warnings) === 1 && str_contains($warnings[0], 'ampliada 4,0×'));

        $this->assertEqualsWithDelta(548 / ResultComposer::MAX_UPSCALE, $result->fresh()->composition['cells'][1]['crop']['w'], 0.01);
    }

    public function test_framing_only_accepts_photos_of_the_result(): void
    {
        $result = $this->createResult([
            'before_photo' => $this->upload($this->photo(900, 1200, self::RED)),
            'after_photo' => $this->upload($this->photo(900, 1200, self::GREEN)),
        ]);
        $cells = $result->composition['cells'];
        $cells[1]['slot'] = 'second_before';

        $this->put(route('admin.results.framing.update', $result), ['composition' => json_encode($cells)])->assertSessionHasErrors('cells.1.slot');
        $this->put(route('admin.results.framing.update', $result), ['composition' => json_encode([$cells[0]])])->assertSessionHasErrors('cells');
        $this->put(route('admin.results.framing.update', $result), ['composition' => 'nada'])->assertSessionHasErrors('cells');
    }

    public function test_replacing_a_photo_rebuilds_the_image_and_removing_the_second_angle_cleans_up(): void
    {
        $result = $this->createResult([
            'before_photo' => $this->upload($this->photo(900, 1200, self::RED)),
            'after_photo' => $this->upload($this->photo(900, 1200, self::GREEN)),
            'second_before_photo' => $this->upload($this->photo(900, 1200, self::BLUE)),
            'second_after_photo' => $this->upload($this->photo(900, 1200, self::YELLOW)),
        ]);
        [$oldComposite, $secondBefore, $secondAfter] = [$result->composite_path, $result->second_before_path, $result->second_after_path];

        $this->put(route('admin.results.update', $result), [
            'display_name' => $result->display_name,
            'after_photo' => $this->upload($this->photo(900, 1200, self::BLUE)),
            'remove_second_row' => '1',
        ])->assertRedirect(route('admin.results.framing.edit', $result));

        $result->refresh();
        $this->assertFalse($result->hasSecondRow());
        $this->assertCount(2, $result->composition['cells']);
        Storage::disk(Result::DISK)->assertMissing([$oldComposite, $secondBefore, $secondAfter]);
        $this->assertColorNear(self::BLUE, $this->composite($result), 820, 400);
    }

    public function test_replacing_a_combined_image_keeps_it_combined(): void
    {
        $result = $this->createResult(['before_photo' => $this->upload($this->photo(1600, 1000, self::RED))]);

        $this->put(route('admin.results.update', $result), [
            'display_name' => $result->display_name,
            'before_photo' => $this->upload($this->photo(1600, 1000, self::BLUE)),
        ]);

        $result->refresh();
        $this->assertSame($result->before_path, $result->after_path);
        $this->assertCount(1, Storage::disk(Result::DISK)->files('results'));
    }

    public function test_the_site_shows_the_standardized_image_only_when_approved_and_authorized(): void
    {
        app(Settings::class)->update(['site.show_results' => true]);
        $result = $this->createResult([
            'before_photo' => $this->upload($this->photo(900, 1200, self::RED)),
            'after_photo' => $this->upload($this->photo(900, 1200, self::GREEN)),
        ]);

        $this->get(route('site.results.photo', [$result, 'montagem']))->assertNotFound();

        $result->forceFill(['status' => ResultStatus::Approved, 'authorization' => 'granted', 'authorized_at' => now()])->save();

        $this->get(route('site.results.photo', [$result, 'montagem']))->assertOk()->assertHeader('Cache-Control', 'max-age=300, public');
        $this->get(route('landing'))->assertSee(route('site.results.photo', [$result, 'montagem']), false)
            ->assertDontSee(route('site.results.photo', [$result, 'depois']), false);
    }

    public function test_deleting_the_result_removes_the_standardized_image_too(): void
    {
        $result = $this->createResult([
            'before_photo' => $this->upload($this->photo(900, 1200, self::RED)),
            'after_photo' => $this->upload($this->photo(900, 1200, self::GREEN)),
        ]);

        $this->actingAs(User::factory()->owner()->create())->delete(route('admin.results.destroy', $result));

        $this->assertSame([], Storage::disk(Result::DISK)->allFiles());
    }

    /**
     * @param  array<string, UploadedFile>  $photos
     */
    private function createResult(array $photos): Result
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.results.store'), ['display_name' => 'Ana, 34', ...$photos])
            ->assertSessionHasNoErrors();

        return Result::query()->latest('id')->firstOrFail();
    }

    /**
     * Foto "de verdade" para os testes: cor com degradê de luz suave e um pouco de ruído (como câmera), nunca lisa.
     *
     * @param  array{int, int, int}  $color
     */
    private function photo(int $width, int $height, array $color): GdImage
    {
        $image = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y += 4) {
            for ($x = 0; $x < $width; $x += 4) {
                $light = (int) round(30 * $y / $height - 15 + 20 * $x / $width - 10) + mt_rand(-3, 3);
                $pixel = imagecolorallocate($image, ...array_map(fn (int $channel): int => max(0, min(255, $channel + $light)), $color));
                imagefilledrectangle($image, $x, $y, $x + 3, $y + 3, $pixel);
            }
        }

        return $image;
    }

    /**
     * @param  array{int, int, int}  $color
     */
    private function fill(GdImage $image, array $color): GdImage
    {
        imagefill($image, 0, 0, imagecolorallocate($image, ...$color));

        return $image;
    }

    private function jpeg(GdImage $image): string
    {
        ob_start();
        imagejpeg($image, null, 92);

        return (string) ob_get_clean();
    }

    private function upload(GdImage $image): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'foto').'.jpg';
        file_put_contents($path, $this->jpeg($image));

        return new UploadedFile($path, 'foto.jpg', 'image/jpeg', test: true);
    }

    private function composite(Result $result): GdImage
    {
        $image = imagecreatefromstring((string) Storage::disk(Result::DISK)->get($result->composite_path));
        $this->assertInstanceOf(GdImage::class, $image);

        return $image;
    }

    /**
     * Média de uma área de 9×9 px (o ruído e a compressão mexem em pixels isolados).
     *
     * @param  array{int, int, int}  $expected
     */
    private function assertColorNear(array $expected, GdImage $image, int $x, int $y): void
    {
        $sum = [0, 0, 0];
        $count = 0;
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $rgb = imagecolorat($image, max(0, min(imagesx($image) - 1, $x + $dx)), max(0, min(imagesy($image) - 1, $y + $dy)));
                $sum[0] += ($rgb >> 16) & 0xFF;
                $sum[1] += ($rgb >> 8) & 0xFF;
                $sum[2] += $rgb & 0xFF;
                $count++;
            }
        }

        foreach ($expected as $channel => $value) {
            $this->assertEqualsWithDelta($value, $sum[$channel] / $count, 45, "Cor diferente em ({$x}, {$y}).");
        }
    }

    private function assertNotWhite(GdImage $image, int $x, int $y): void
    {
        $rgb = imagecolorat($image, $x, $y);
        $this->assertLessThan(600, (($rgb >> 16) & 0xFF) + (($rgb >> 8) & 0xFF) + ($rgb & 0xFF), "Branco em ({$x}, {$y}).");
    }

    /**
     * @param  array{x: int, y: int, w: int, h: int}  $region
     */
    private function assertRegionWithin(array $region, int $left, int $top, int $right, int $bottom): void
    {
        $this->assertGreaterThanOrEqual($left, $region['x']);
        $this->assertGreaterThanOrEqual($top, $region['y']);
        $this->assertLessThanOrEqual($right, $region['x'] + $region['w']);
        $this->assertLessThanOrEqual($bottom, $region['y'] + $region['h']);
        $this->assertGreaterThan(($right - $left) * 0.9, $region['w']);   // e não comeu a foto
    }
}
