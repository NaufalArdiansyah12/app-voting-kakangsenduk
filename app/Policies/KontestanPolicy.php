<?php

namespace App\Policies;

use App\Models\Kontestan;
use App\Models\User;

class KontestanPolicy
{
    public function manage(User $user): bool
    {
        return $user->role === 'admin' && $user->status === 'Aktif';
    }

    public function update(User $user, Kontestan $contestant): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Kontestan $contestant): bool
    {
        return $this->manage($user);
    }
}
