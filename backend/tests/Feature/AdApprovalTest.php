<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_newly_registered_user_posts_ad_as_pending_and_admin_approves_it(): void
    {
        // 1. Setup a test category
        $category = Category::create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'icon' => 'Laptop'
        ]);

        // 2. Register a new user
        $registrationData = [
            'name' => 'Test User',
            'phone' => '0912345678',
            'password' => 'password',
            'password_confirmation' => 'password'
        ];

        $registerResponse = $this->postJson('/api/register', $registrationData);

        $registerResponse->assertStatus(201)
            ->assertJsonStructure([
                'access_token',
                'token_type',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'phone',
                    'role',
                    'status'
                ]
            ]);

        $user = User::find($registerResponse->json('user.id'));
        $token = $registerResponse->json('access_token');

        // 3. Post a new product listing as the registered user
        $adData = [
            'title' => 'Test Product pending approval',
            'category_id' => $category->id,
            'description' => 'This is a test product to verify the admin approval flow.',
            'price' => 500,
            'location' => 'Addis Ababa',
            'phone' => '0912345678',
            'email' => 'testuser@example.com'
        ];

        $postAdResponse = $this->actingAs($user, 'sanctum')->postJson('/api/ads', $adData);

        $postAdResponse->assertStatus(201)
            ->assertJson([
                'message' => 'Listing submitted successfully and is pending administrator approval.'
            ]);

        $adId = $postAdResponse->json('ad.id');
        $ad = Ad::find($adId);

        // Assert the listing is set to pending in the database
        $this->assertNotNull($ad);
        $this->assertEquals('pending', $ad->status);

        // 4. Verify that the pending ad does NOT show up in the public listings page
        $publicListResponse = $this->getJson('/api/ads');
        $publicListResponse->assertStatus(200);
        
        // Assert the pending ad is not part of the active listings collection
        $adsArray = $publicListResponse->json('data') ?? $publicListResponse->json();
        $hasAd = collect($adsArray)->contains('id', $adId);
        $this->assertFalse($hasAd, 'Pending ad should not show up in the public active listings.');

        // 5. Create an Administrator account and log in
        $admin = User::create([
            'name' => 'System Administrator',
            'email' => 'admin@example.com',
            'phone' => '0900000000',
            'role' => 'admin',
            'status' => 'active',
            'password' => bcrypt('password')
        ]);

        // 6. Admin approves the pending ad listing
        $approveAdResponse = $this->actingAs($admin, 'sanctum')->postJson("/api/admin/ads/{$adId}/approve");

        $approveAdResponse->assertStatus(200)
            ->assertJson([
                'message' => 'Ad approved successfully.'
            ]);

        // Assert the listing status has updated to active in the database
        $ad->refresh();
        $this->assertEquals('active', $ad->status);

        // 7. Verify that the approved ad now successfully shows up in public listings
        $publicListAfterResponse = $this->getJson('/api/ads');
        $publicListAfterResponse->assertStatus(200);

        $adsArrayAfter = $publicListAfterResponse->json('data') ?? $publicListAfterResponse->json();
        $hasAdAfter = collect($adsArrayAfter)->contains('id', $adId);
        $this->assertTrue($hasAdAfter, 'Approved ad should now show up in the public active listings.');
    }
}
