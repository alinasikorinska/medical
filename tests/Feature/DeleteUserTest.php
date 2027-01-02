<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Deleting an admin keeps their replies in support chats, shown as from a deleted user,
 * and puts their tickets back in the unassigned list.
 */
class DeleteUserTest extends TestCase
{
    use RefreshDatabase;

    private string $disk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->disk = (string) config('filesystems.avatar_disk', 'public');
        Storage::fake($this->disk);
        $this->actingAs(User::factory()->create(['role' => 'super-admin']));
        $this->withoutExceptionHandling();
    }

    private function staffWithPicture(string $role): User
    {
        Storage::disk($this->disk)->put('avatars/staff.jpg', 'picture');

        return User::factory()->create(['role' => $role, 'name' => 'Maya', 'surname' => 'Stone', 'profile_picture' => 'avatars/staff.jpg']);
    }

    private function ticketWithReply(User $owner, User $admin): Ticket
    {
        $ticket = Ticket::create(['user_id' => $owner->id, 'admin_id' => $admin->id, 'subject' => 'Help', 'status' => 'ongoing']);
        Message::create(['ticket_id' => $ticket->id, 'sender_id' => $owner->id, 'body' => 'Question']);
        Message::create(['ticket_id' => $ticket->id, 'sender_id' => $admin->id, 'receiver_id' => $owner->id, 'body' => 'Answer']);

        return $ticket;
    }

    public function test_deleting_an_admin_keeps_their_replies_and_unassigns_their_tickets(): void
    {
        $patient = User::factory()->create(['name' => 'Olena']);
        $admin = $this->staffWithPicture('admin');
        $ticket = $this->ticketWithReply($patient, $admin);

        $this->post(route('superadmin.admins.delete', $admin))
            ->assertRedirect(route('superadmin.admins'))
            ->assertSessionHas('success');

        $this->assertModelMissing($admin);
        $this->assertNull($ticket->fresh()->admin_id);
        $this->assertSame('ongoing', $ticket->fresh()->status);
        $this->assertSame(['Question', 'Answer'], $ticket->messages()->orderBy('id')->pluck('body')->all());
        Storage::disk($this->disk)->assertMissing('avatars/staff.jpg');

        // The patient's chat and the admin's live chat both read this.
        $thread = $this->actingAs($patient)->getJson(route('tickets.thread', $ticket))->assertOk()
            ->assertJsonPath('ticket.admin', null);
        $reply = collect($thread->json('messages'))->firstWhere('body', 'Answer');
        $this->assertNull($reply['sender_id']);
        $this->assertSame('Deleted user', $reply['sender']['name']);
        $question = collect($thread->json('messages'))->firstWhere('body', 'Question');
        $this->assertSame('Olena', $question['sender']['name']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.messages', ['ticket' => $ticket->id]))
            ->assertOk()
            ->assertSee('Answer')
            ->assertSee('Deleted user')
            ->assertDontSee('Maya');
    }

    public static function staff(): array
    {
        return ['admin' => ['admin', 'superadmin.admins.delete'], 'doctor' => ['doctor', 'superadmin.doctors.delete']];
    }

    #[DataProvider('staff')]
    public function test_the_picture_stays_when_the_delete_fails(string $role, string $route): void
    {
        $user = $this->staffWithPicture($role);
        User::deleting(function () {
            throw new RuntimeException('Delete failed');
        });

        try {
            $this->post(route($route, $user));
            $this->fail('The delete should have failed.');
        } catch (RuntimeException $e) {
            $this->assertSame('Delete failed', $e->getMessage());
        }

        $this->assertModelExists($user);
        Storage::disk($this->disk)->assertExists('avatars/staff.jpg');
    }

    public function test_a_failed_delete_keeps_the_users_chat_messages(): void
    {
        $owner = User::factory()->doctor()->create();
        $this->ticketWithReply($owner, User::factory()->create(['role' => 'admin']));
        // Runs after the messages have been deleted, like an error from the database would.
        User::deleting(function () {
            throw new RuntimeException('Delete failed');
        });

        try {
            $this->post(route('superadmin.doctors.delete', $owner));
            $this->fail('The delete should have failed.');
        } catch (RuntimeException $e) {
            $this->assertSame('Delete failed', $e->getMessage());
        }

        $this->assertModelExists($owner);
        $this->assertSame(['Question', 'Answer'], Message::orderBy('id')->pluck('body')->all());
    }

    public function test_deleting_a_ticket_owner_leaves_no_messages_behind(): void
    {
        $owner = User::factory()->doctor()->create();
        $patient = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->ticketWithReply($owner, $admin);
        $kept = $this->ticketWithReply($patient, $admin);

        $this->post(route('superadmin.doctors.delete', $owner))->assertSessionHas('success');

        $this->assertSame([$kept->id], Ticket::pluck('id')->all());
        $this->assertSame([$kept->id], Message::distinct()->pluck('ticket_id')->all());
        $this->assertDatabaseCount('messages', 2);
    }
}
