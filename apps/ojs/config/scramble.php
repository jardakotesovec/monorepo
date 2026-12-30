<?php

use Dedoc\Scramble\OpenApiVersion;
use Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy;

return [
    'api_path' => 'api/v2',
    'openapi_version' => OpenApiVersion::V3_1,
    'info' => [
        'version' => '2',
        'description' => <<<'MD'
        The API of Open Journal Systems. The editorial interface uses the same one.

        **Who is asking.** Send a token of your profile as `Authorization: Bearer …`. Some addresses answer without one.

        **What is returned.** One thing is in `data`. Lists have `meta` with the number of items and the page as well. `can` says
        what you may do with it.

        **Names.** A moment ends in `At` (`createdAt`), a day without a time in `Date` (`dueDate`), and what is true or not begins
        with `is`, `has` or `can`. `…Id` is the id of something, `…Ids` are several.

        **Changing.** `PATCH` is a JSON merge patch: what you do not send stays, `null` empties a property, and in a text with
        several languages only those you send change. A property that does not exist is an error.

        **Errors.** `detail` says for people what is wrong and `code` names it for programs, e.g. a conflict with the present
        state (409). `errors` has the reasons by property (422).
        MD,
    ],
    'servers' => null,
    'security_strategy' => [MiddlewareAuthSecurityStrategy::class, ['middleware' => ['auth:*']]],
    'extensions' => [],
    'enum_cases_description_strategy' => false,
    'enum_cases_names_strategy' => false,
    'flatten_deep_query_parameters' => true,
    'dev_tools' => ['enabled' => false],
    'cache' => ['key' => null, 'store' => null],
];
