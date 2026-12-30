<?php

namespace Pkp\Core\Decisions;

use Pkp\Core\Files\FileName;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;

/** An email as an editor wrote it. The text can contain placeholders. */
final readonly class Letter
{
    /**
     * @param  list<int>|null  $recipientIds  null: everybody who can get it
     * @param  list<string>  $cc
     * @param  list<string>  $bcc
     * @param  list<TemporaryFile|SubmissionFile|LibraryFile>  $files
     */
    public function __construct(
        public string $subject,
        public string $body,
        public ?string $locale = null,
        public ?array $recipientIds = null,
        public array $cc = [],
        public array $bcc = [],
        public array $files = [],
    ) {}

    /** @param list<TemporaryFile|SubmissionFile|LibraryFile> $files */
    public function with(array $files): self
    {
        return new self($this->subject, $this->body, $this->locale, $this->recipientIds, $this->cc, $this->bcc, $files);
    }

    public function isFor(User $user): bool
    {
        return $this->recipientIds === null || in_array($user->id, $this->recipientIds, true);
    }

    /**
     * Puts the text and the files into the email.
     *
     * @param  iterable<User>  $recipients
     */
    public function writeTo(TemplateMail $mail, User $sender, Submission $submission, iterable $recipients): TemplateMail
    {
        $mail->sentBy($sender)->written($this->subject, $this->body, $this->locale)->cc($this->cc)->bcc($this->bcc);

        foreach ($this->files as $file) {
            [$path, $type] = $file instanceof SubmissionFile ? [$file->file->path, $file->file->mimetype] : [$file->path(), $file->file_type];
            $mail->attachStored($path, FileName::forDownload($this->nameOf($file, $submission, $recipients), $path), $type);
        }

        return $mail;
    }

    /**
     * Its name must not tell the recipients who reviewed or who wrote.
     *
     * @param  iterable<User>  $recipients
     */
    private function nameOf(TemporaryFile|SubmissionFile|LibraryFile $file, Submission $submission, iterable $recipients): string
    {
        if (! $file instanceof SubmissionFile) {
            return $file instanceof LibraryFile ? $file->downloadName() : $file->original_file_name;
        }

        foreach ($recipients as $recipient) {
            $rules = $recipient->fileRulesFor($submission);

            if ($rules->isAnonymous($file)) {
                return $rules->nameFor($file);
            }
        }

        return (string) $file->name;
    }
}
