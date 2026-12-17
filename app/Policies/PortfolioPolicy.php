<?php

namespace App\Policies;

use App\Models\Portfolio;
use App\Models\User;

class PortfolioPolicy
{
    public function manage(
        User $user,
        Portfolio $portfolio
    ): bool {
        return (int) $user->id === (int) $portfolio->owner_id;
    }
}
