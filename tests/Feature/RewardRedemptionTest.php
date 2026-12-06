<?php

use App\Models\Reward;
use App\Models\RewardRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function rewardProgramAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin;
}

function rewardProgramStudent(int $points = 100): User
{
    $student = User::factory()->create();
    $student->forceFill(['total_points' => $points])->save();

    return $student;
}

function rewardProgramReward(array $attributes = []): Reward
{
    return Reward::create(array_merge([
        'name' => 'School notebook',
        'description' => 'A reusable notebook.',
        'points_cost' => 25,
        'is_active' => true,
    ], $attributes));
}

it('restricts reward management to admins and student rewards to students', function () {
    $student = rewardProgramStudent();
    $admin = rewardProgramAdmin();

    $this->get(route('admin.rewards.index'))
        ->assertRedirect(route('login'));

    $this->actingAs($student)
        ->get(route('admin.rewards.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('student.rewards.index'))
        ->assertForbidden();

    $this->actingAs($student)
        ->get(route('student.rewards.index'))
        ->assertOk()
        ->assertSee('Reward store')
        ->assertSee('My reward requests');
});

it('shows only active rewards and deducts the snapshotted cost when requested', function () {
    $student = rewardProgramStudent(80);
    $reward = rewardProgramReward();
    rewardProgramReward([
        'name' => 'Hidden reward',
        'is_active' => false,
    ]);

    $this->actingAs($student)
        ->get(route('student.rewards.index'))
        ->assertOk()
        ->assertSee('School notebook')
        ->assertDontSee('Hidden reward');

    $this->post(route('student.rewards.requests.store', $reward))
        ->assertRedirect(route('student.rewards.index'))
        ->assertSessionHas('status');

    $request = RewardRequest::query()->sole();

    expect($student->fresh()->total_points)->toBe(55)
        ->and($request->user_id)->toBe($student->id)
        ->and($request->reward_name)->toBe('School notebook')
        ->and($request->points_cost)->toBe(25)
        ->and($request->status)->toBe('requested');

    $reward->update([
        'name' => 'Updated notebook',
        'points_cost' => 40,
    ]);

    expect($request->fresh()->reward_name)->toBe('School notebook')
        ->and($request->fresh()->points_cost)->toBe(25);
});

it('does not create a request or change points when the student balance is too low', function () {
    $student = rewardProgramStudent(10);
    $reward = rewardProgramReward();

    $this->actingAs($student)
        ->post(route('student.rewards.requests.store', $reward))
        ->assertSessionHasErrors('reward');

    expect($student->fresh()->total_points)->toBe(10)
        ->and(RewardRequest::query()->count())->toBe(0);
});

it('rejects direct requests for rewards that an admin has hidden', function () {
    $student = rewardProgramStudent(100);
    $reward = rewardProgramReward(['is_active' => false]);

    $this->actingAs($student)
        ->post(route('student.rewards.requests.store', $reward))
        ->assertSessionHasErrors('reward');

    expect($student->fresh()->total_points)->toBe(100)
        ->and(RewardRequest::query()->count())->toBe(0);
});

it('allows admins to create and update catalog rewards', function () {
    $admin = rewardProgramAdmin();

    $this->actingAs($admin)
        ->post(route('admin.rewards.store'), [
            'name' => 'Prize voucher',
            'description' => 'Redeem for a voucher.',
            'points_cost' => 60,
            'is_active' => 1,
        ])
        ->assertRedirect(route('admin.rewards.index'));

    $reward = Reward::query()->sole();

    expect($reward->is_active)->toBeTrue();

    $this->put(route('admin.rewards.update', $reward), [
        'name' => 'Updated voucher',
        'description' => null,
        'points_cost' => 75,
        'is_active' => 0,
    ])->assertRedirect(route('admin.rewards.index'));

    expect($reward->fresh()->name)->toBe('Updated voucher')
        ->and($reward->fresh()->points_cost)->toBe(75)
        ->and($reward->fresh()->is_active)->toBeFalse();
});

it('keeps reward request history scoped to the signed-in student', function () {
    $owner = rewardProgramStudent();
    $otherStudent = rewardProgramStudent();
    $reward = rewardProgramReward();

    $this->actingAs($owner)->post(route('student.rewards.requests.store', $reward));
    $reward->update(['is_active' => false]);

    $this->actingAs($otherStudent)
        ->get(route('student.rewards.index'))
        ->assertOk()
        ->assertDontSee('School notebook');

    $this->actingAs($owner)
        ->get(route('student.rewards.index'))
        ->assertOk()
        ->assertSee('School notebook')
        ->assertSee('Requested');
});

it('refunds rejected requests exactly once and keeps accepted points spent', function () {
    $student = rewardProgramStudent(100);
    $admin = rewardProgramAdmin();
    $reward = rewardProgramReward();

    $this->actingAs($student)->post(route('student.rewards.requests.store', $reward));
    $rejectedRequest = RewardRequest::query()->sole();

    $this->actingAs($admin)
        ->put(route('admin.reward-requests.update', $rejectedRequest), ['status' => 'rejected'])
        ->assertRedirect(route('admin.rewards.index').'#pending-requests');

    expect($student->fresh()->total_points)->toBe(100)
        ->and($rejectedRequest->fresh()->status)->toBe('rejected')
        ->and($rejectedRequest->fresh()->reviewed_by)->toBe($admin->id)
        ->and($rejectedRequest->fresh()->reviewed_at)->not->toBeNull();

    $this->put(route('admin.reward-requests.update', $rejectedRequest), ['status' => 'rejected'])
        ->assertSessionHasErrors('status');

    expect($student->fresh()->total_points)->toBe(100);

    $this->actingAs($student)->post(route('student.rewards.requests.store', $reward));
    $acceptedRequest = RewardRequest::query()->where('status', 'requested')->sole();

    $this->actingAs($admin)
        ->put(route('admin.reward-requests.update', $acceptedRequest), ['status' => 'accepted'])
        ->assertRedirect(route('admin.rewards.index').'#pending-requests');

    expect($student->fresh()->total_points)->toBe(75)
        ->and($acceptedRequest->fresh()->status)->toBe('accepted');
});

it('prevents deleting rewards that have request history and lists pending requests separately', function () {
    $student = rewardProgramStudent();
    $admin = rewardProgramAdmin();
    $reward = rewardProgramReward();

    $this->actingAs($student)->post(route('student.rewards.requests.store', $reward));

    $this->actingAs($admin)
        ->get(route('admin.rewards.index'))
        ->assertOk()
        ->assertSee('Manage rewards')
        ->assertSee('Pending reward requests')
        ->assertSee('School notebook')
        ->assertSee($student->name);

    $this->delete(route('admin.rewards.destroy', $reward))
        ->assertSessionHasErrors('reward');

    expect($reward->fresh())->not->toBeNull();
});
