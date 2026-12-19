<?php

namespace Tests\Feature;

use App\Enums\EquipmentBookingStatus;
use App\Models\EquipmentBooking;
use App\Models\EquipmentListing;
use App\Models\Role;
use Tests\Support\FoundationTestCase;

class EquipmentBookingTest extends FoundationTestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function bookingPayload(string $startDate, string $endDate, array $overrides = []): array
    {
        return array_merge([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'note' => 'Need the equipment for field preparation.',
        ], $overrides);
    }

    private function date(int $offset): string
    {
        return now()->addDays($offset)->toDateString();
    }

    public function test_farmer_can_request_a_rental_for_public_equipment(): void
    {
        $owner = $this->createEquipmentOwner(['name' => 'Mahesh Shinde']);
        $renter = $this->createFarmer(['name' => 'Ramesh Patil']);
        $listing = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Mahindra 575 DI Tractor',
        ]);

        $response = $this->withHeaders($this->authHeaders($renter))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(10), $this->date(12), [
                'equipment_listing_id' => $listing->id,
                'note' => '  Need the tractor for deep ploughing.  ',
            ]))
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Rental request sent to the equipment owner.')
            ->assertJsonPath('data.equipment_listing_id', $listing->id)
            ->assertJsonPath('data.start_date', $this->date(10))
            ->assertJsonPath('data.end_date', $this->date(12))
            ->assertJsonPath('data.days', 3)
            ->assertJsonPath('data.note', 'Need the tractor for deep ploughing.')
            ->assertJsonPath('data.status', 'requested')
            ->assertJsonPath('data.status_label', 'Awaiting response')
            ->assertJsonPath('data.response_note', null)
            ->assertJsonPath('data.responded_at', null)
            ->assertJsonPath('data.completed_at', null)
            ->assertJsonPath('data.cancelled_at', null)
            ->assertJsonPath('data.listing.id', $listing->id)
            ->assertJsonPath('data.listing.title', 'Mahindra 575 DI Tractor')
            ->assertJsonPath('data.listing.equipment_owner_profile.business_name', 'Test Farm Equipment')
            ->assertJsonPath('data.renter.name', 'Ramesh Patil');

        $booking = EquipmentBooking::query()->findOrFail($response->json('data.id'));
        $this->assertSame($renter->id, $booking->renter_id);
        $this->assertSame(3, $booking->days);
        $this->assertSame(EquipmentBookingStatus::Requested, $booking->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $renter->id,
            'action' => 'rental.requested',
            'subject_id' => $booking->id,
        ]);

        // The renter sees only their own requests.
        $this->withHeaders($this->authHeaders($renter))
            ->getJson('/api/farmer/rentals')
            ->assertOk()
            ->assertJsonPath('message', 'Your rental requests loaded.')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $booking->id);

        $otherFarmer = $this->createFarmer();
        $this->withHeaders($this->authHeaders($otherFarmer))
            ->getJson('/api/farmer/rentals')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // The owner sees the incoming request and can filter by status.
        $this->withHeaders($this->authHeaders($owner))
            ->getJson('/api/equipment-owner/bookings')
            ->assertOk()
            ->assertJsonPath('message', 'Equipment booking requests loaded.')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $booking->id)
            ->assertJsonPath('data.0.renter.name', 'Ramesh Patil');

        $this->withHeaders($this->authHeaders($owner))
            ->getJson('/api/equipment-owner/bookings?status=requested')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withHeaders($this->authHeaders($owner))
            ->getJson('/api/equipment-owner/bookings?status=approved')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // A single-day rental counts as one day.
        $this->withHeaders($this->authHeaders($renter))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(20), $this->date(20), [
                'equipment_listing_id' => $listing->id,
            ]))
            ->assertCreated()
            ->assertJsonPath('data.days', 1);
    }

    public function test_booking_request_validation_rules(): void
    {
        $owner = $this->createEquipmentOwner();
        $farmer = $this->createFarmer();
        $listing = $this->createEquipmentListing($owner->equipmentOwnerProfile);
        $headers = $this->authHeaders($farmer);

        $this->withHeaders($headers)->postJson('/api/farmer/rentals', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['equipment_listing_id', 'start_date', 'end_date']);

        $this->withHeaders($headers)->postJson('/api/farmer/rentals', $this->bookingPayload(
            now()->subDay()->toDateString(),
            $this->date(5),
            ['equipment_listing_id' => $listing->id]
        ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_date');

        $this->withHeaders($headers)->postJson('/api/farmer/rentals', $this->bookingPayload(
            $this->date(12),
            $this->date(10),
            ['equipment_listing_id' => $listing->id]
        ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');

        $this->withHeaders($headers)->postJson('/api/farmer/rentals', $this->bookingPayload(
            $this->date(12),
            '12-10-2026',
            ['equipment_listing_id' => $listing->id]
        ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('end_date');

        $this->withHeaders($headers)->postJson('/api/farmer/rentals', $this->bookingPayload(
            '12/10/2026',
            $this->date(12),
            ['equipment_listing_id' => $listing->id]
        ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_date');

        $this->withHeaders($headers)->postJson('/api/farmer/rentals', $this->bookingPayload(
            $this->date(10),
            $this->date(11),
            ['equipment_listing_id' => $listing->id, 'note' => str_repeat('a', 501)]
        ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('note');

        $this->withHeaders($headers)->postJson('/api/farmer/rentals', $this->bookingPayload(
            $this->date(10),
            $this->date(11),
            ['equipment_listing_id' => 999999]
        ))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('equipment_listing_id');

        $this->assertSame(0, EquipmentBooking::query()->count());
    }

    public function test_only_publicly_visible_equipment_can_be_booked_and_own_equipment_is_blocked(): void
    {
        $owner = $this->createEquipmentOwner();
        $farmer = $this->createFarmer();
        $headers = $this->authHeaders($farmer);

        $pending = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'status' => 'pending',
            'approved_at' => null,
        ]);
        $unavailable = $this->createEquipmentListing($owner->equipmentOwnerProfile, [
            'title' => 'Unavailable Tractor',
            'is_available' => false,
        ]);

        $inactiveOwner = $this->createEquipmentOwner();
        $inactiveOwner->update(['is_active' => false, 'deactivated_at' => now()]);
        $inactiveOwnerListing = $this->createEquipmentListing($inactiveOwner->equipmentOwnerProfile, [
            'title' => 'Inactive Owner Tractor',
        ]);

        foreach ([$pending, $unavailable, $inactiveOwnerListing] as $listing) {
            $this->withHeaders($headers)
                ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(10), $this->date(11), [
                    'equipment_listing_id' => $listing->id,
                ]))
                ->assertUnprocessable()
                ->assertJsonPath('errors.equipment_listing_id.0', 'This equipment is not currently available for booking.');
        }

        // A user holding both farmer and equipment_owner roles cannot rent their own listing.
        $dual = $this->createFarmer();
        $dual->roles()->attach(Role::query()->where('name', 'equipment_owner')->firstOrFail());
        $dualProfile = $dual->equipmentOwnerProfile()->create([
            'business_name' => 'Dual Role Equipment',
            'contact_number' => '9812345679',
            'state_id' => $this->pune['state_id'],
            'district_id' => $this->pune['district_id'],
            'taluka_id' => $this->pune['taluka_id'],
            'village_id' => $this->pune['village_id'],
        ]);
        $ownListing = $this->createEquipmentListing($dualProfile, ['title' => 'Own Tractor']);

        $this->withHeaders($this->authHeaders($dual))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(10), $this->date(11), [
                'equipment_listing_id' => $ownListing->id,
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.equipment_listing_id.0', 'You cannot request a rental for your own equipment.');

        $this->assertSame(0, EquipmentBooking::query()->count());
    }

    public function test_overlapping_dates_are_blocked_for_requested_and_approved_bookings_but_not_rejected_or_cancelled(): void
    {
        $owner = $this->createEquipmentOwner();
        $farmerA = $this->createFarmer(['name' => 'Farmer A']);
        $farmerB = $this->createFarmer(['name' => 'Farmer B']);
        $farmerC = $this->createFarmer(['name' => 'Farmer C']);
        $listing = $this->createEquipmentListing($owner->equipmentOwnerProfile);

        $bookingA = $this->withHeaders($this->authHeaders($farmerA))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(10), $this->date(12), [
                'equipment_listing_id' => $listing->id,
            ]))
            ->assertCreated()
            ->json('data.id');

        // Overlapping an existing requested booking is rejected.
        $this->withHeaders($this->authHeaders($farmerB))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(12), $this->date(14), [
                'equipment_listing_id' => $listing->id,
            ]))
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.start_date.0',
                'These dates overlap with another booking for this equipment. Please choose different dates.'
            );

        // Adjacent dates are allowed.
        $bookingB = $this->withHeaders($this->authHeaders($farmerB))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(13), $this->date(14), [
                'equipment_listing_id' => $listing->id,
            ]))
            ->assertCreated()
            ->json('data.id');

        // Requested bookings already block dates in the public availability filter.
        $this->getJson('/api/equipment?available_from='.$this->date(10).'&available_to='.$this->date(10))
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
        $this->getJson('/api/equipment?available_from='.$this->date(13).'&available_to='.$this->date(14))
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        // Owner approves farmer A's request.
        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingA}/approve", [
                'response_note' => '  Please collect the tractor at 8 AM.  ',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Booking request approved.')
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.status_label', 'Approved')
            ->assertJsonPath('data.response_note', 'Please collect the tractor at 8 AM.')
            ->assertJsonPath('data.renter.name', 'Farmer A');

        $approved = EquipmentBooking::query()->findOrFail($bookingA);
        $this->assertNotNull($approved->responded_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'rental.approved',
            'subject_id' => $bookingA,
        ]);

        // Approved bookings block overlapping requests.
        $this->withHeaders($this->authHeaders($farmerC))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(11), $this->date(11), [
                'equipment_listing_id' => $listing->id,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_date');

        // Rejecting requires a meaningful response note.
        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingB}/reject", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('response_note');

        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingB}/reject", ['response_note' => 'No'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('response_note');

        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingB}/reject", [
                'response_note' => str_repeat('a', 501),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('response_note');

        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingB}/reject", [
                'response_note' => 'The tractor is already committed for those dates.',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Booking request rejected.')
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.status_label', 'Rejected')
            ->assertJsonPath('data.response_note', 'The tractor is already committed for those dates.');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'rental.rejected',
            'subject_id' => $bookingB,
        ]);

        // Rejected requests release their dates immediately.
        $this->getJson('/api/equipment?available_from='.$this->date(13).'&available_to='.$this->date(14))
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $bookingC = $this->withHeaders($this->authHeaders($farmerC))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(13), $this->date(14), [
                'equipment_listing_id' => $listing->id,
            ]))
            ->assertCreated()
            ->json('data.id');

        // Farmer A cancels the approved booking, which frees those dates.
        $this->withHeaders($this->authHeaders($farmerA))
            ->putJson("/api/farmer/rentals/{$bookingA}/cancel")
            ->assertOk()
            ->assertJsonPath('message', 'Rental request cancelled.')
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.status_label', 'Cancelled');

        $cancelled = EquipmentBooking::query()->findOrFail($bookingA);
        $this->assertNotNull($cancelled->cancelled_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $farmerA->id,
            'action' => 'rental.cancelled',
            'subject_id' => $bookingA,
        ]);

        $this->getJson('/api/equipment?available_from='.$this->date(10).'&available_to='.$this->date(12))
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->withHeaders($this->authHeaders($farmerB))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(10), $this->date(12), [
                'equipment_listing_id' => $listing->id,
            ]))
            ->assertCreated();

        // Cancelled and rejected bookings do not block (farmer C still holds the 13-14 dates).
        $this->assertSame(4, EquipmentBooking::query()->where('equipment_listing_id', $listing->id)->count());
        $this->assertNotNull($bookingC);
    }

    public function test_owner_booking_decisions_and_state_transitions_are_enforced(): void
    {
        $owner = $this->createEquipmentOwner();
        $farmerA = $this->createFarmer(['name' => 'Farmer A']);
        $farmerB = $this->createFarmer(['name' => 'Farmer B']);
        $listing = $this->createEquipmentListing($owner->equipmentOwnerProfile);

        $bookingA = $this->withHeaders($this->authHeaders($farmerA))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(10), $this->date(11), [
                'equipment_listing_id' => $listing->id,
            ]))
            ->assertCreated()
            ->json('data.id');

        $bookingB = $this->withHeaders($this->authHeaders($farmerB))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(12), $this->date(13), [
                'equipment_listing_id' => $listing->id,
            ]))
            ->assertCreated()
            ->json('data.id');

        // Approve once, then approving again is rejected.
        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingA}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.response_note', null);

        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingA}/approve")
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'This booking request has already been approved.');

        // Approved bookings can be completed.
        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingA}/complete")
            ->assertOk()
            ->assertJsonPath('message', 'Booking marked as completed.')
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.status_label', 'Completed');

        $completed = EquipmentBooking::query()->findOrFail($bookingA);
        $this->assertNotNull($completed->completed_at);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'rental.completed',
            'subject_id' => $bookingA,
        ]);

        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingA}/complete")
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'This booking has already been completed.');

        $this->withHeaders($this->authHeaders($farmerA))
            ->putJson("/api/farmer/rentals/{$bookingA}/cancel")
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Completed bookings cannot be cancelled.');

        // Reject once, then every other transition is rejected.
        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingB}/reject", [
                'response_note' => 'Equipment is under repair on those dates.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingB}/reject", [
                'response_note' => 'Equipment is under repair on those dates.',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'This booking request was already rejected.');

        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingB}/approve")
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'This booking request was already rejected.');

        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingB}/complete")
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'A rejected booking request cannot be completed.');

        $this->withHeaders($this->authHeaders($farmerB))
            ->putJson("/api/farmer/rentals/{$bookingB}/cancel")
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Rejected booking requests cannot be cancelled.');

        // A requested booking can be cancelled by its renter; afterwards only cancel is blocked.
        $bookingC = $this->withHeaders($this->authHeaders($farmerA))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(20), $this->date(21), [
                'equipment_listing_id' => $listing->id,
            ]))
            ->assertCreated()
            ->json('data.id');

        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingC}/complete")
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'Only approved bookings can be marked as completed.');

        $this->withHeaders($this->authHeaders($farmerA))
            ->putJson("/api/farmer/rentals/{$bookingC}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->withHeaders($this->authHeaders($farmerA))
            ->putJson("/api/farmer/rentals/{$bookingC}/cancel")
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'This booking request is already cancelled.');

        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingC}/approve")
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'This booking request was cancelled by the farmer.');

        $this->withHeaders($this->authHeaders($owner))
            ->putJson("/api/equipment-owner/bookings/{$bookingC}/complete")
            ->assertUnprocessable()
            ->assertJsonPath('errors.status.0', 'A cancelled booking request cannot be completed.');

        $this->assertDatabaseHas('equipment_bookings', ['id' => $bookingA, 'status' => 'completed']);
        $this->assertDatabaseHas('equipment_bookings', ['id' => $bookingB, 'status' => 'rejected']);
        $this->assertDatabaseHas('equipment_bookings', ['id' => $bookingC, 'status' => 'cancelled']);
    }

    public function test_owner_cannot_manage_other_owners_bookings_and_access_is_role_guarded(): void
    {
        $ownerA = $this->createEquipmentOwner();
        $ownerB = $this->createEquipmentOwner();
        $farmerA = $this->createFarmer();
        $farmerB = $this->createFarmer();
        $listing = $this->createEquipmentListing($ownerA->equipmentOwnerProfile);

        $booking = $this->withHeaders($this->authHeaders($farmerA))
            ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(10), $this->date(11), [
                'equipment_listing_id' => $listing->id,
            ]))
            ->assertCreated()
            ->json('data.id');

        // Another owner cannot see or act on the booking.
        $ownerBHeaders = $this->authHeaders($ownerB);
        $this->withHeaders($ownerBHeaders)
            ->getJson('/api/equipment-owner/bookings')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->withHeaders($ownerBHeaders)
            ->putJson("/api/equipment-owner/bookings/{$booking}/approve")
            ->assertNotFound();
        $this->withHeaders($ownerBHeaders)
            ->putJson("/api/equipment-owner/bookings/{$booking}/reject", ['response_note' => 'Not my booking.'])
            ->assertNotFound();
        $this->withHeaders($ownerBHeaders)
            ->putJson("/api/equipment-owner/bookings/{$booking}/complete")
            ->assertNotFound();

        // Another farmer cannot cancel the booking.
        $this->withHeaders($this->authHeaders($farmerB))
            ->putJson("/api/farmer/rentals/{$booking}/cancel")
            ->assertNotFound();

        // Guests are unauthenticated.
        $this->flushHeaders();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/farmer/rentals')->assertUnauthorized();
        $this->postJson('/api/farmer/rentals', [])->assertUnauthorized();
        $this->getJson('/api/equipment-owner/bookings')->assertUnauthorized();
        $this->putJson("/api/equipment-owner/bookings/{$booking}/approve")->assertUnauthorized();

        // Role guards reject users from other areas.
        $buyer = $this->createBuyer();
        foreach ([$buyer, $ownerA] as $user) {
            $headers = $this->authHeaders($user);
            $this->withHeaders($headers)->getJson('/api/farmer/rentals')->assertForbidden();
            $this->withHeaders($headers)
                ->postJson('/api/farmer/rentals', $this->bookingPayload($this->date(20), $this->date(21), [
                    'equipment_listing_id' => $listing->id,
                ]))
                ->assertForbidden();
            $this->withHeaders($headers)
                ->putJson("/api/farmer/rentals/{$booking}/cancel")
                ->assertForbidden();
        }

        foreach ([$buyer, $farmerA] as $user) {
            $headers = $this->authHeaders($user);
            $this->withHeaders($headers)->getJson('/api/equipment-owner/bookings')->assertForbidden();
            $this->withHeaders($headers)
                ->putJson("/api/equipment-owner/bookings/{$booking}/approve")
                ->assertForbidden();
        }

        // Deleting the listing cascades its bookings.
        $this->withHeaders($this->authHeaders($ownerA))
            ->deleteJson("/api/equipment-owner/equipment/{$listing->id}")
            ->assertOk();

        $this->assertDatabaseMissing('equipment_bookings', ['id' => $booking]);
        $this->assertSame(0, EquipmentListing::query()->count());
    }
}
