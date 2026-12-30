<?php

namespace Pkp\Core\Enums;

/** Kind of question in a review form, stored in review_form_elements.element_type. */
enum ReviewFormElementType: int
{
    case SmallText = 1;
    case Text = 2;
    case Textarea = 3;
    case Checkboxes = 4;
    case RadioButtons = 5;
    case Dropdown = 6;

    /** The reviewer chooses from the possible responses of the question. */
    public function hasOptions(): bool
    {
        return in_array($this, [self::Checkboxes, self::RadioButtons, self::Dropdown], true);
    }
}
