<?php

namespace Pkp\Core\Mail\News;

use Illuminate\Support\HtmlString;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Support\Html;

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
        parent::__construct($announcement->loadMissing('context')->context);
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
