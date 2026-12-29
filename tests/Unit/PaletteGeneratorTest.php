<?php

namespace Tests\Unit;

use ArtisanPack\Accessibility\Core\WcagValidator;
use ArtisanPack\Accessibility\PaletteGeneration\ExportFormats\CssExporter;
use ArtisanPack\Accessibility\PaletteGeneration\ExportFormats\JsonExporter;
use ArtisanPack\Accessibility\PaletteGeneration\ExportFormats\ScssExporter;
use ArtisanPack\Accessibility\PaletteGeneration\ExportFormats\TailwindExporter;
use ArtisanPack\Accessibility\PaletteGeneration\PaletteGenerator;
use PHPUnit\Framework\TestCase;

class PaletteGeneratorTest extends TestCase
{
    private $paletteGenerator;

    protected function setUp(): void
    {
        parent::setUp();
        $wcagValidatorMock = $this->createMock(WcagValidator::class);
        $this->paletteGenerator = new PaletteGenerator($wcagValidatorMock);
    }

    public function test_generate_palette()
    {
        $palette = $this->paletteGenerator->generatePalette('#0000ff');

        $this->assertArrayHasKey('primary', $palette);
        $this->assertArrayHasKey('secondary', $palette);
        $this->assertCount(9, $palette['primary']);
        $this->assertCount(9, $palette['secondary']);
    }

    public function test_generate_semantic_palettes()
    {
        $semanticPalettes = $this->paletteGenerator->generateSemanticPalettes('#0000ff');

        $this->assertArrayHasKey('success', $semanticPalettes);
        $this->assertArrayHasKey('warning', $semanticPalettes);
        $this->assertArrayHasKey('error', $semanticPalettes);
        $this->assertArrayHasKey('info', $semanticPalettes);
        $this->assertCount(9, $semanticPalettes['success']);
    }

    public function test_generate_color_scale()
    {
        $scale = $this->paletteGenerator->generateColorScale('#0000ff', 5);
        $this->assertCount(5, $scale);
    }

    public function test_export()
    {
        $palette = $this->paletteGenerator->generatePalette('#0000ff');
        $exporter = new JsonExporter;
        $json = $this->paletteGenerator->export($exporter, $palette);

        $this->assertJson($json);
    }

    public function test_tailwind_export_is_a_config_with_every_color()
    {
        $palette = ['primary' => [100 => '#ccccff', 500 => '#0000ff'], 'ink' => '#111111'];

        $output = $this->paletteGenerator->export(new TailwindExporter, $palette);

        $this->assertStringStartsWith('module.exports = ', $output);
        $config = json_decode(substr($output, strlen('module.exports = '), -1), true);
        $this->assertSame(['theme' => ['extend' => ['colors' => $palette]]], $config);
    }

    public function test_css_and_scss_exports_contain_the_colors()
    {
        $palette = ['primary' => [500 => '#0000ff']];

        $this->assertStringContainsString('#0000ff', $this->paletteGenerator->export(new CssExporter, $palette));
        $this->assertStringContainsString('#0000ff', $this->paletteGenerator->export(new ScssExporter, $palette));
    }
}
