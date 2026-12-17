<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_published_post(): void
    {
        $user = $this->createStandaloneOwner();

        $this->actingAs($user)
            ->post('/admin/posts', [
                'title' => 'Building a Linux Lab',
                'slug' => 'building-a-linux-lab',
                'excerpt' => 'A Linux training environment.',
                'body' => "## Lab Setup\n\n- RHEL\n- Proxmox",
                'is_published' => true,
            ])
            ->assertRedirect('/admin/posts');

        $this->assertDatabaseHas('posts', [
            'title' => 'Building a Linux Lab',
            'slug' => 'building-a-linux-lab',
            'is_published' => true,
        ]);

        $post = Post::where('slug', 'building-a-linux-lab')
            ->firstOrFail();

        $this->assertNotNull($post->published_at);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Building a Linux Lab');

        $this->get('/blog/building-a-linux-lab')
            ->assertOk()
            ->assertSee('Lab Setup')
            ->assertSee('<h2>Lab Setup</h2>', false)
            ->assertSee('<li>RHEL</li>', false)
            ->assertSee('<li>Proxmox</li>', false);
    }

    public function test_unpublished_post_is_inaccessible(): void
    {
        $user = $this->createStandaloneOwner();

        $user->portfolio->posts()->create([
            'title' => 'Private Draft',
            'slug' => 'private-draft',
            'body' => 'Unpublished content.',
            'is_published' => false,
        ]);

        $this->get('/blog')
            ->assertOk()
            ->assertDontSee('Private Draft');

        $this->get('/blog/private-draft')
            ->assertNotFound();
    }

    public function test_user_can_publish_and_unpublish_post(): void
    {
        $user = $this->createStandaloneOwner();

        $post = $user->portfolio->posts()->create([
            'title' => 'Draft Article',
            'slug' => 'draft-article',
            'body' => 'Article content.',
            'is_published' => false,
        ]);

        $data = [
            'title' => 'Updated Article',
            'slug' => 'draft-article',
            'body' => 'Updated article content.',
        ];

        $this->actingAs($user)
            ->put("/admin/posts/{$post->id}", $data + [
                'is_published' => true,
            ])
            ->assertRedirect('/admin/posts');

        $this->get('/blog/draft-article')
            ->assertOk()
            ->assertSee('Updated Article')
            ->assertSee('Updated article content.');

        $this->put("/admin/posts/{$post->id}", $data)
            ->assertRedirect('/admin/posts');

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'is_published' => false,
        ]);

        $this->get('/blog/draft-article')
            ->assertNotFound();
    }

    public function test_user_can_delete_post(): void
    {
        $user = $this->createStandaloneOwner();

        $post = $user->portfolio->posts()->create([
            'title' => 'Temporary Article',
            'slug' => 'temporary-article',
            'body' => 'Temporary content.',
            'is_published' => true,
        ]);

        $this->actingAs($user)
            ->delete("/admin/posts/{$post->id}")
            ->assertRedirect('/admin/posts');

        $this->assertDatabaseMissing('posts', [
            'id' => $post->id,
        ]);

        $this->get('/blog/temporary-article')
            ->assertNotFound();
    }

    public function test_post_generates_unique_slug_automatically(): void
    {
        $user = $this->createPortfolioOwner();

        $data = [
            'title' => 'Linux Training',
            'body' => 'Training article.',
        ];

        $this->actingAs($user)
            ->post('/admin/posts', $data)
            ->assertRedirect('/admin/posts');

        $this->post('/admin/posts', $data)
            ->assertRedirect('/admin/posts');

        $this->assertDatabaseHas('posts', [
            'slug' => 'linux-training',
        ]);

        $this->assertDatabaseHas('posts', [
            'slug' => 'linux-training-2',
        ]);

        $this->assertDatabaseCount('posts', 2);
    }

    public function test_duplicate_manual_slug_is_rejected(): void
    {
        $user = $this->createPortfolioOwner();

        $user->portfolio->posts()->create([
            'title' => 'Existing Article',
            'slug' => 'existing-article',
            'body' => 'Existing content.',
        ]);

        $this->actingAs($user)
            ->from('/admin/posts/create')
            ->post('/admin/posts', [
                'title' => 'Another Article',
                'slug' => 'existing-article',
                'body' => 'New content.',
            ])
            ->assertRedirect('/admin/posts/create')
            ->assertSessionHasErrors('slug');

        $this->assertDatabaseCount('posts', 1);
    }

    public function test_future_dated_post_is_not_public(): void
    {
        $user = $this->createStandaloneOwner();

        $user->portfolio->posts()->create([
            'title' => 'Future Article',
            'slug' => 'future-article',
            'body' => 'Future content.',
            'is_published' => true,
            'published_at' => now()->addDay(),
        ]);

        $this->get('/blog')
            ->assertOk()
            ->assertDontSee('Future Article');

        $this->get('/blog/future-article')
            ->assertNotFound();
    }

    public function test_post_requires_title_and_body(): void
    {
        $user = $this->createPortfolioOwner();

        $this->actingAs($user)
            ->from('/admin/posts/create')
            ->post('/admin/posts', [])
            ->assertRedirect('/admin/posts/create')
            ->assertSessionHasErrors(['title', 'body']);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_guest_cannot_create_post(): void
    {
        $this->post('/admin/posts', [
            'title' => 'Unauthorized Article',
            'body' => 'Unauthorized content.',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('posts', 0);
    }
}
