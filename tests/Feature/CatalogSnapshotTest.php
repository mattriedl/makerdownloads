<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_catalog_review_answers_404_to_a_wrong_token(): void
    {
        $token = str_repeat('a', 48);
        $this->get("/_catalog/{$token}/categories")->assertNotFound();
        $this->get("/_catalog/{$token}/items")->assertNotFound();
        $this->get("/_catalog/{$token}/folder/1")->assertNotFound();
        $this->get("/_catalog/{$token}/sheet/1")->assertNotFound();
        $this->get('/_catalog/short/items')->assertNotFound();
    }

    public function test_the_review_endpoints_work_with_the_real_token(): void
    {
        $token = (string) getenv('CATALOG_TOKEN');
        if ($token === '') {
            $this->markTestSkipped('CATALOG_TOKEN not set');
        }
        $this->seed([\Database\Seeders\DefaultsSeeder::class, \Database\Seeders\DemoSeeder::class]);
        $this->get("/_catalog/{$token}/features?from=0&limit=50")->assertOk()->assertSee('done');
        foreach (['summary', 'lines', 'dupes', 'quality', 'overlap', 'names'] as $section) {
            $r = $this->get("/_catalog/{$token}/report?section={$section}&hits=1");
            $r->assertOk();
            fwrite(STDERR, "--- {$section}\n".substr($r->getContent(), 0, 600)."\n");
        }
        $this->get("/_catalog/{$token}/categories")->assertOk()->assertJsonStructure(['categories']);
        $this->get("/_catalog/{$token}/items?per=5")->assertOk()->assertJsonStructure(['items']);
        $this->get("/_catalog/{$token}/folder/1")->assertOk();
        $this->get("/_catalog/{$token}/sheet/1")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }
}
