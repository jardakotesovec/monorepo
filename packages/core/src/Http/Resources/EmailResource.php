<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variable;

/** @property class-string<TemplateMail> $resource */
final class EmailResource extends Resource
{
    public function toArray(Request $request): array
    {
        $type = MailType::of($this->resource);

        return [
            'key' => $type->key,
            'name' => __($type->name),
            'description' => __($type->description),
            'groups' => array_map(fn (MailGroup $group) => Str::camel($group->name), $type->groups),
            /** @var list<string> Nobody: the system sends it. */
            'sentBy' => array_map($this->enum(...), $type->from),
            /** @var list<string> */
            'sentTo' => array_map($this->enum(...), $type->to),
            'allowsAdditionalTemplates' => $type->alternates,
            'variables' => Variable::describe($this->resource::variables()),
        ];
    }
}
