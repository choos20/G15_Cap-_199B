<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ManagedContactNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_celp_staff_can_add_a_missing_contact_number(): void
    {
        $participant = $this->createUser([
            'role' => 'participant',
            'id_number' => 'STU-001',
            'first_name' => 'Participant',
            'name' => 'Participant User',
        ]);
        $coordinator = $this->createUser(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->get(route('users.edit', $participant))
            ->assertOk()
            ->assertSee('Contact number')
            ->assertSee('name="mobile_number"', false);

        $this->actingAs($coordinator)
            ->post(route('users.update', $participant), [
                'id_number' => 'STU-001',
                'mobile_number' => '09171234567',
            ])
            ->assertRedirect(route('users.edit', $participant))
            ->assertSessionHasNoErrors();

        $saved = $participant->fresh();
        $this->assertSame('+639171234567', $saved->mobile_number);
        $this->assertNull($saved->mobile_number_verified_at);
    }

    public function test_csa_director_can_add_a_contact_number_to_an_organization_it_created(): void
    {
        $director = $this->createUser(['role' => 'csa_director']);
        $organization = $this->createUser([
            'role' => 'student_org',
            'created_by' => $director->id,
            'organization_name' => 'Test Organization',
            'org_acronym' => 'TESTORG',
            'first_name' => 'Test',
            'last_name' => 'President',
        ]);

        $this->actingAs($director)
            ->post(route('users.update', $organization), [
                'mobile_number' => '+639181234567',
                'org_acronym' => 'TESTORG',
                'first_name' => 'Test',
                'last_name' => 'President',
                'email' => $organization->email,
                'email_confirmation' => $organization->email,
            ])
            ->assertRedirect(route('users.edit', $organization))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $organization->id,
            'mobile_number' => '+639181234567',
            'mobile_number_verified_at' => null,
        ]);
    }

    public function test_a_self_edit_cannot_submit_the_admin_contact_number_field(): void
    {
        $participant = $this->createUser([
            'role' => 'participant',
            'id_number' => 'STU-002',
        ]);

        $this->actingAs($participant)
            ->post(route('users.update', $participant), [
                'id_number' => 'STU-002',
                'mobile_number' => '09171234567',
            ])
            ->assertSessionHasErrors('mobile_number');

        $this->assertNull($participant->fresh()->mobile_number);
    }

    public function test_a_contact_number_cannot_be_assigned_to_two_accounts(): void
    {
        $owner = $this->createUser(['mobile_number' => '+639171234567']);
        $target = $this->createUser(['role' => 'participant', 'id_number' => 'STU-003']);
        $coordinator = $this->createUser(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->post(route('users.update', $target), [
                'id_number' => 'STU-003',
                'mobile_number' => '9171234567',
            ])
            ->assertSessionHasErrors('mobile_number');

        $this->assertSame('+639171234567', $owner->fresh()->mobile_number);
        $this->assertNull($target->fresh()->mobile_number);
    }

    public function test_changing_an_existing_contact_number_clears_its_verification(): void
    {
        $participant = $this->createUser([
            'role' => 'participant',
            'id_number' => 'STU-004',
            'mobile_number' => '+639171234567',
            'mobile_number_verified_at' => now()->subDay(),
        ]);
        $coordinator = $this->createUser(['role' => 'coordinator']);

        $this->actingAs($coordinator)
            ->post(route('users.update', $participant), [
                'id_number' => 'STU-004',
                'mobile_number' => '09181234567',
            ])
            ->assertRedirect(route('users.edit', $participant))
            ->assertSessionHasNoErrors();

        $saved = $participant->fresh();
        $this->assertSame('+639181234567', $saved->mobile_number);
        $this->assertNull($saved->mobile_number_verified_at);
    }

    private function createUser(array $attributes = []): User
    {
        return User::factory()->create([
            'username' => 'contact-'.Str::lower(Str::random(12)),
            ...$attributes,
        ]);
    }
}
