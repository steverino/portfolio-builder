<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function createPortfolioOwner(): User
    {
        $user = User::factory()->create();

        $user->portfolio()->create([
            'slug' => 'test-portfolio-'.$user->id,
            'display_name' => 'Test Portfolio',
        ]);

        return $user;
    }
}
