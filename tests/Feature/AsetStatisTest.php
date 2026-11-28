<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Pengaman regresi aset statis yang tidak melalui pipeline test biasa.
 */
class AsetStatisTest extends TestCase
{
    public function test_font_remixicon_tersedia_untuk_bundel_vite(): void
    {
        $folder = resource_path('css/vendor/fonts');

        $this->assertFileExists($folder.'/remixicon.woff2');
        $this->assertFileExists($folder.'/remixicon.woff');

        // Vite me-resolve url() relatif terhadap berkas CSS sumber.
        $this->assertFileExists(resource_path('css/vendor/remixicon.css'));
    }

    public function test_font_remixicon_tersedia_untuk_mockup(): void
    {
        $folder = base_path('docs/mockup/assets/fonts');

        $this->assertFileExists($folder.'/remixicon.woff2');
        $this->assertFileExists($folder.'/remixicon.woff');
    }

    public function test_css_vendor_merujuk_folder_font_relatif(): void
    {
        $css = (string) file_get_contents(resource_path('css/vendor/remixicon.css'));

        $this->assertStringContainsString('url("./fonts/remixicon.woff2")', $css);
        $this->assertStringContainsString('url("./fonts/remixicon.woff")', $css);
    }
}
