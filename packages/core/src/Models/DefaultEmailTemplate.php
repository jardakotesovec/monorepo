<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

/** The text of an email in one language as it was installed. Contexts override it with an EmailTemplate. */
final class DefaultEmailTemplate extends Model
{
    use HasFactory;

    protected $table = 'email_templates_default_data';

    protected $primaryKey = 'email_templates_default_data_id';
}
