<!DOCTYPE html>
<html lang="{{ Pkp\Core\Localization\Languages::toBcp47(app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<style>
{{-- Classes that the default texts use. --}}
.email-container { font-family: Arial, sans-serif; line-height: 1.5; color: #333; }
.email-header { background-color: #f8f9fa; padding: 20px; text-align: center; }
.email-content { padding: 20px; }
.btn-wrap { margin: 10px 5px; }
.btn-cell { padding: 10px 20px; border-radius: 5px; text-align: center; }
.btn { color: #fff; text-decoration: none; font-size: 16px; display: inline-block; }
.btn-accept { background-color: #28a745; }
.btn-decline { background-color: #dc3545; }
.section { margin-bottom: 20px; padding: 10px; border: 1px solid #ddd; border-radius: 5px; display: flex; align-items: flex-start; }
.section-number { margin: 0 5px; }
.section-content { flex-grow: 1; }
.section-content h2 { font-size: 1em; margin: 0 0 5px; }
.section-content p { margin: 0 0 5px; color: #555; }
</style>
</head>
<body dir="auto">
{!! $body !!}
</body>
</html>
