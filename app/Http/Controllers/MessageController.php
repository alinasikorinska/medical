<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Ticket;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'body' => 'required|string|max:4000',
            'ticket_id' => 'nullable|integer|exists:tickets,id',
        ]);

        $user = auth()->user();
        $userId = $user->id;
        $forceNew = $request->boolean('force_new', false);
        $requestedTicketId = $request->input('ticket_id');

        $subject = $this->subjectFromBody((string) $request->input('body', ''));

        if (!$forceNew && $requestedTicketId) {
            $ticket = Ticket::findOrFail($requestedTicketId);

            $isPatientOwner = $user->role === 'patient' && $ticket->user_id === $userId;
            $isAdmin = in_array($user->role, ['admin', 'super-admin']);
            if (!$isPatientOwner && !$isAdmin) {
                abort(403);
            }

            $updates = [];
            if ($ticket->status === 'resolved') {
                $updates['status'] = 'ongoing';
            }
            if ($isAdmin && $ticket->admin_id !== $userId) {
                $updates['admin_id'] = $userId;
            }
            if (!empty($updates)) {
                $ticket->update($updates);
            }
        } elseif ($forceNew) {
            $ticket = Ticket::create([
                'user_id' => $userId,
                'subject' => $subject,
                'status' => 'open',
            ]);
        } else {
            $ticket = Ticket::where('user_id', $userId)
                ->whereIn('status', ['open', 'ongoing'])
                ->latest()
                ->first();

            if (!$ticket) {
                $ticket = Ticket::create([
                    'user_id' => $userId,
                    'subject' => $subject,
                    'status' => 'open',
                ]);
            }
        }

        $message = Message::create([
            'sender_id' => $userId,
            'ticket_id' => $ticket->id,
            'body' => $request->body,
        ]);

        return response()->json([
            'status' => 'success',
            'ticket_id' => $ticket->id,
            'ticket' => $ticket->fresh(),
            'message' => $message,
        ]);
    }

    public function fetch(Request $request, ?int $ticketId = null)
    {
        if (!$ticketId) {
            return response()->json([
                'status' => 'error',
                'message' => 'ticket_id is required.',
            ], 422);
        }

        $ticket = Ticket::findOrFail($ticketId);
        $user = auth()->user();

        $isPatientOwner = $user->role === 'patient' && $ticket->user_id === $user->id;
        $isAdmin = in_array($user->role, ['admin', 'super-admin']);
        if (!$isPatientOwner && !$isAdmin) {
            abort(403);
        }

        $messages = Message::where('ticket_id', $ticketId)
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($messages);
    }

    public function thread(Ticket $ticket)
    {
        $user = auth()->user();

        $isPatientOwner = $user->role === 'patient' && $ticket->user_id === $user->id;
        $isAdmin = in_array($user->role, ['admin', 'super-admin']);
        if (!$isPatientOwner && !$isAdmin) {
            abort(403);
        }

        $ticket->load([
            'admin:id,name,surname,profile_picture',
            'messages.sender:id,name,surname,profile_picture',
        ]);

        return response()->json([
            'ticket' => [
                'id' => $ticket->id,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'admin_id' => $ticket->admin_id,
                'admin' => $ticket->admin,
            ],
            'messages' => $ticket->messages->sortBy('created_at')->values(),
        ]);
    }

    public function closeTicket(Ticket $ticket, Request $request)
    {
        if ($ticket->user_id !== auth()->id()) {
            abort(403);
        }

        $ticket->update(['status' => 'resolved']);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Chat has been closed. You can open a new chat for a new question.',
                'ticket' => $ticket->fresh(),
            ]);
        }

        return back()->with('success', 'Ticket closed. You can now start a new one.');
    }

    private function subjectFromBody(string $body): string
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $body));
        if ($normalized === '') {
            return 'Support Request';
        }

        if (mb_strlen($normalized) <= 80) {
            return $normalized;
        }

        return mb_substr($normalized, 0, 77) . '...';
    }
}
