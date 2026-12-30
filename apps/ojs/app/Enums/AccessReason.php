<?php

namespace App\Enums;

/** Why a reader can open the full text of an article or issue, or why not. */
enum AccessReason: string
{
    // Granted

    /** The reader works for the journal or wrote the article. */
    case Preview = 'preview';
    case OpenAccess = 'openAccess';

    /** Only PDF files are for subscribers. */
    case NotRestrictedFormat = 'notRestrictedFormat';
    case Subscription = 'subscription';

    /** The reader is in the network of an institution that has a subscription. */
    case Institution = 'institution';
    case Purchase = 'purchase';
    case Membership = 'membership';

    // Refused
    case NotPublished = 'notPublished';

    /** The journal does not publish its content here. */
    case JournalNotOnline = 'journalNotOnline';

    /** Everybody may read it, but only when signed in. */
    case SignInRequired = 'signInRequired';
    case SubscriptionRequired = 'subscriptionRequired';
}
