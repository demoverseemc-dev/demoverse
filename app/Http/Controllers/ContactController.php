<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ContactController extends Controller
{
    /**
     * Show the contact form. A valid ?topic= preselects the topic (e.g. links to report content).
     */
    public function create(Request $request): View
    {
        $topic = $request->query('topic');

        return view('pages.contact', [
            'topics' => ContactMessage::TOPICS,
            'selectedTopic' => is_string($topic) && array_key_exists($topic, ContactMessage::TOPICS) ? $topic : 'general',
            'contactEmail' => config('demoverse.contact_email'),
        ]);
    }

    /**
     * Store a contact message (and forward it by email when a contact address is configured).
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'topic' => ['required', 'string', Rule::in(array_keys(ContactMessage::TOPICS))],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ], [
            'topic.required' => 'Please choose what your message is about.',
            'message.min' => 'Please tell us a little more (at least 10 characters).',
        ]);

        $contactMessage = ContactMessage::create($validated + ['user_id' => $request->user()?->id]);

        $this->forward($contactMessage);

        return Respond::success($request, 'Thanks! Your message has been sent.');
    }

    /**
     * Email the message to the configured team address. The message is already stored,
     * so a mail failure is reported but never lost or shown to the sender as an error.
     */
    private function forward(ContactMessage $contactMessage): void
    {
        $to = config('demoverse.contact_email');

        if (blank($to)) {
            return;
        }

        $topic = ContactMessage::TOPICS[$contactMessage->topic] ?? $contactMessage->topic;
        $brand = config('demoverse.brand');

        try {
            Mail::raw(
                "From: {$contactMessage->name} <{$contactMessage->email}>\n"
                ."Topic: {$topic}\n"
                .'Account: '.($contactMessage->user?->username ?? 'guest')."\n\n"
                .$contactMessage->message,
                fn (Message $mail) => $mail
                    ->to($to)
                    ->replyTo($contactMessage->email, $contactMessage->name)
                    ->subject("[{$brand}] {$topic} — {$contactMessage->name}"),
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
