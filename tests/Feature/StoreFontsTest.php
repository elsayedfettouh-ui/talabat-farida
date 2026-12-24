<?php

namespace Tests\Feature;

use Tests\TestCase;

/** The store fonts ask for the Arabic letters, not only the Latin ones (docs/15-pre-launch.md, part 44, D-515). */
class StoreFontsTest extends TestCase
{
    public function test_every_font_in_the_build_config_asks_for_the_arabic_subset(): void
    {
        $config = (string) file_get_contents(base_path('vite.config.js'));

        $this->assertSame(2, preg_match_all('~fontsource\(\'[^\']+\', \{(.*?)\n                \}\)~s', $config, $fonts));
        foreach ($fonts[1] as $options) {
            $this->assertStringContainsString("subsets: ['arabic', 'latin']", $options);
        }
    }
}
