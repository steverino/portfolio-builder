<?php

namespace Tests\Feature;

use App\Models\Credential;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CredentialManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_credential(): void
    {
        $user = $this->createStandaloneOwner();

        $this->actingAs($user)
            ->post('/admin/credentials', [
                'title' => 'Example Linux Certification',
                'issuer' => 'Example Training Provider',
                'date_label' => 'December 2026',
                'url' => 'https://example.com/verify',
                'sort_order' => 10,
            ])
            ->assertRedirect('/admin/credentials');

        $this->assertDatabaseHas('credentials', [
            'title' => 'Example Linux Certification',
            'issuer' => 'Example Training Provider',
            'date_label' => 'December 2026',
            'url' => 'https://example.com/verify',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Example Linux Certification')
            ->assertSee('Example Training Provider')
            ->assertSee('December 2026')
            ->assertSee('href="https://example.com/verify"', false);
    }

    public function test_user_can_update_credential(): void
    {
        $user = $this->createStandaloneOwner();

        $credential = $user->portfolio->credentials()->create([
            'title' => 'Original Credential',
            'issuer' => 'Example Provider',
        ]);

        $this->actingAs($user)
            ->put("/admin/credentials/{$credential->id}", [
                'title' => 'Updated Credential',
                'issuer' => 'Example Provider',
                'date_label' => 'December 2026',
            ])
            ->assertRedirect('/admin/credentials');

        $this->assertDatabaseHas('credentials', [
            'id' => $credential->id,
            'title' => 'Updated Credential',
        ]);

        $this->get('/')
            ->assertSee('Updated Credential')
            ->assertDontSee('Original Credential');
    }

    public function test_user_can_delete_credential(): void
    {
        $user = $this->createStandaloneOwner();

        $credential = $user->portfolio->credentials()->create([
            'title' => 'Temporary Credential',
        ]);

        $this->actingAs($user)
            ->delete("/admin/credentials/{$credential->id}")
            ->assertRedirect('/admin/credentials');

        $this->assertDatabaseMissing('credentials', [
            'id' => $credential->id,
        ]);

        $this->get('/')
            ->assertDontSee('Temporary Credential');
    }

    public function test_credentials_are_sorted_correctly(): void
    {
        $user = $this->createStandaloneOwner();

        $user->portfolio->credentials()->create([
            'title' => 'Second Credential',
            'sort_order' => 20,
        ]);

        $user->portfolio->credentials()->create([
            'title' => 'First Credential',
            'sort_order' => 10,
        ]);

        $user->portfolio->credentials()->create([
            'title' => 'Third Credential',
            'sort_order' => 30,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder([
                'First Credential',
                'Second Credential',
                'Third Credential',
            ]);
    }

    public function test_credential_requires_title(): void
    {
        $user = $this->createPortfolioOwner();

        $this->actingAs($user)
            ->from('/admin/credentials/create')
            ->post('/admin/credentials', [])
            ->assertRedirect('/admin/credentials/create')
            ->assertSessionHasErrors('title');

        $this->assertDatabaseCount('credentials', 0);
    }

    public function test_credential_rejects_invalid_verification_url(): void
    {
        $user = $this->createPortfolioOwner();

        $this->actingAs($user)
            ->from('/admin/credentials/create')
            ->post('/admin/credentials', [
                'title' => 'Example Credential',
                'url' => 'not-a-valid-url',
            ])
            ->assertRedirect('/admin/credentials/create')
            ->assertSessionHasErrors('url');

        $this->assertDatabaseCount('credentials', 0);
    }

    public function test_guest_cannot_create_credential(): void
    {
        $this->post('/admin/credentials', [
            'title' => 'Unauthorized Credential',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('credentials', 0);
    }
}
