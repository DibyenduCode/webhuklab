<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function json(array $data, int $statusCode = 200): Response
    {
        return (new Response())->json($data, $statusCode);
    }

    protected function success(mixed $data = null, string $message = 'Completed', int $statusCode = 200): Response
    {
        return (new Response())->success($data, $message, $statusCode);
    }

    protected function error(string $message, string $code = 'ERROR', int $statusCode = 400, ?array $details = null): Response
    {
        return (new Response())->error($message, $code, $statusCode, $details);
    }

    protected function view(string $template, array $data = [], ?string $layout = 'layouts/app'): Response
    {
        $html = View::render($template, $data, $layout);
        return (new Response())->html($html);
    }

    protected function redirect(string $url, int $statusCode = 302): Response
    {
        return (new Response())->redirect($url, $statusCode);
    }

    protected function validate(Request $request, array $rules): array
    {
        $data = $request->all();
        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator->errors());
        }

        // Return validated data subset
        return array_intersect_key($data, $rules);
    }
}
