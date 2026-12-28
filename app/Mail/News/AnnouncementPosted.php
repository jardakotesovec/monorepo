<?php

namespace App\Mail\News;

use App\Enums\Role;
use App\Mail\Concerns\Unsubscribable;
use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variable;
use App\Models\Announcement;
use App\Support\Html;
use Illuminate\Support\HtmlString;

#[MailType(
    key: 'ANNOUNCEMENT',
    name: 'mailable.announcementNotify.name',
    description: 'mailable.announcementNotify.description',
    from: [Role::SectionEditor],
    to: [Role::Reader],
)]
final class AnnouncementPosted extends TemplateMail
{
    use Unsubscribable;

    public function __construct(private readonly Announcement $announcement)
    {
        parent::__construct($announcement->loadMissing('journal')->journal);
    }

    #[Variable('emailTemplate.variable.announcementTitle')]
    public function announcementTitle(): string
    {
        return (string) $this->announcement->title;
    }

    #[Variable('emailTemplate.variable.announcementSummary')]
    public function announcementSummary(): HtmlString
    {
        return new HtmlString(Html::clean($this->announcement->description_short->best()));
    }

    #[Variable('emailTemplate.variable.announcementUrl')]
    public function announcementUrl(): string
    {
        return $this->page("announcement/view/{$this->announcement->id}");
    }
}
