<?php

use App\Domain\Talent\Enums\TalentStatus;
use App\Domain\Talent\Models\Talent;
use App\Domain\User\Enums\Role;
use Inertia\Testing\AssertableInertia as Assert;

it('menampilkan ringkasan talent per status', function () {
    Talent::factory()->count(3)->create(['status' => TalentStatus::Active]);
    Talent::factory()->count(2)->create(['status' => TalentStatus::Prospect]);
    Talent::factory()->create(['status' => TalentStatus::Inactive]);

    // userWithRole(Role::Talent) membuat satu talent aktif yang terhubung ke portal.
    userWithRole(Role::Talent);

    $this->actingAs(userWithRole(Role::Admin))
        ->get('/app')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('internal/dashboard')
            ->where('talentStats.total', 7)
            ->where('talentStats.prospect', 2)
            ->where('talentStats.portal', 1)
        );
});
