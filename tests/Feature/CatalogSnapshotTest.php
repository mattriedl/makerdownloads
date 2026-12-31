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
        $this->get("/_catalog/{$token}/sheet/1")->assertNotFound();
        $this->get('/_catalog/short/items')->assertNotFound();
    }
}
