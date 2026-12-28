<?php

namespace App\Invitations;

use App\Models\Invitation;
use App\Routing\Page;
use Illuminate\Queue\SerializesModels;
use SensitiveParameter;

/** The addresses that go into the email. Only here is the key of an invitation known. */
final readonly class InvitationLink
{
    use SerializesModels;

    public function __construct(public Invitation $invitation, #[SensitiveParameter] private string $key) {}

    public function accept(): string
    {
        return $this->page('invitation.accept', $this->key);
    }

    public function decline(): string
    {
        return $this->page('invitation.decline', $this->invitation->declineKey());
    }

    private function page(string $name, #[SensitiveParameter] string $key): string
    {
        return Page::of($this->invitation->journal, $name, ['id' => $this->invitation->id, 'key' => $key]);
    }
}
