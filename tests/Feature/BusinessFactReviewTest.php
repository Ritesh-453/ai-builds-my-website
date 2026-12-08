<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessFact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessFactReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_confirm_a_fact_value(): void
    {
        $business = Business::create([
            'business_name' => 'Example Metals',
            'city' => 'Mumbai',
            'status' => 'draft',
        ]);

        $fact = $business->facts()->create([
            'fact_key' => 'phone',
            'label' => 'Phone number',
            'value' => '+91 11111 11111',
            'normalized_value' => '911111111111',
            'source_kind' => 'document',
            'source_reference' => 'DOCUMENT:1',
            'source_label' => 'contact.pdf',
            'review_status' => 'needs_review',
        ]);

        $response = $this->post(route('businesses.facts.review', [$business, $fact]), [
            'decision' => 'confirm',
            'confirmed_value' => '+91 22222 22222',
        ]);

        $response->assertRedirect(route('businesses.show', $business));
        $this->assertDatabaseHas('business_facts', [
            'id' => $fact->id,
            'review_status' => 'confirmed',
            'confirmed_value' => '+91 22222 22222',
        ]);
    }

    public function test_fact_review_rejects_a_fact_from_another_business(): void
    {
        $business = Business::create(['business_name' => 'Example Metals', 'city' => 'Mumbai']);
        $other = Business::create(['business_name' => 'Other Metals', 'city' => 'Pune']);
        $fact = $other->facts()->create([
            'fact_key' => 'address',
            'label' => 'Address',
            'value' => 'Some address',
            'source_kind' => 'web_search',
            'source_reference' => 'SOURCE:1',
            'review_status' => 'needs_review',
        ]);

        $this->post(route('businesses.facts.review', [$business, $fact]), [
            'decision' => 'confirm',
            'confirmed_value' => 'Some address',
        ])->assertNotFound();
    }
}
