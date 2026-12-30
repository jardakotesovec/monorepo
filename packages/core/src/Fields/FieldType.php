<?php

namespace Pkp\Core\Fields;

enum FieldType: string
{
    case String = 'string';
    case Html = 'html';
    case InlineHtml = 'inlineHtml';
    case Integer = 'integer';
    case Number = 'number';
    case Boolean = 'boolean';
    case Date = 'date';
    case DateTime = 'dateTime';
    case List = 'list';
    case Object = 'object';
    case Enum = 'enum';
}
