<?php

namespace App\Http\Resources;

use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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
