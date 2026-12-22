<?php

declare(strict_types=1);

namespace Bioz\Controllers\Api;

use Bioz\Controllers\Controller;
use Bioz\Core\HttpException;
use Bioz\Core\Request;
use Bioz\Core\Response;
use Bioz\Core\ValidationException;

/** JSON responses and strict body parsing for /api/v1. */
abstract class ApiController extends Controller
{
    const MAX_PER_PAGE = 100;

    protected function data($data, int $status = 200): Response
    {
        return Response::json(['data' => $data], $status);
    }

    /** @return array{0: int, 1: int} page, per_page */
    protected function paging(Request $request): array
    {
        $page = max(1, min(100000, (int) $request->query('page', '1')));
        $perPage = (int) $request->query('per_page', '20');
        return [$page, max(1, min(self::MAX_PER_PAGE, $perPage ?: 20))];
    }

    protected function paginated(array $items, int $total, int $page, int $perPage): Response
    {
        return Response::json(['data' => $items, 'meta' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => (int) ceil($total / $perPage),
        ]]);
    }

    /**
     * The JSON body checked against field types: s = text or number,
     * b = boolean, i = integer, p = price, a = array. Unknown fields are
     * rejected so typos do not pass silently.
     */
    protected function body(Request $request, array $fields): array
    {
        if (!$request->isJson()) {
            throw new HttpException(415, 'Kirim body JSON dengan header Content-Type: application/json.', 'unsupported_media_type');
        }
        $input = [];
        $errors = [];
        foreach ($request->json() as $key => $value) {
            $type = $fields[$key] ?? null;
            if ($type === null) {
                $errors[$key] = ['Field tidak dikenal.'];
                continue;
            }
            $valid = true;
            switch ($type) {
                case 's':
                    $valid = $value === null || is_string($value) || is_int($value) || is_float($value);
                    $value = $valid ? (string) $value : '';
                    break;
                case 'b':
                    $valid = in_array($value, [true, false, 0, 1], true);
                    $value = (bool) $value;
                    break;
                case 'i':
                    $valid = $value === null || is_int($value);
                    $value = (int) $value;
                    break;
                case 'p':
                    $valid = $value === null || is_string($value) || is_int($value) || is_float($value);
                    // Numbers are formatted so "12.345" is never read as Indonesian thousands.
                    if (is_int($value) || is_float($value)) {
                        $value = number_format((float) $value, 2, '.', '');
                    }
                    $value = $valid ? (string) $value : '';
                    break;
                case 'a':
                    $valid = $value === null || is_array($value);
                    $value = (array) $value;
                    break;
            }
            if (!$valid) {
                $errors[$key] = ['Tipe data tidak valid.'];
                continue;
            }
            $input[$key] = $value;
        }
        if ($errors !== []) {
            throw new ValidationException($errors);
        }
        return $input;
    }

    /** Every element must be an object whose values are text. */
    protected function requireTextObjects(array $list, string $field): void
    {
        foreach ($list as $item) {
            if (!is_array($item) || array_filter($item, static function ($value) {
                return !is_string($value);
            }) !== []) {
                throw ValidationException::single($field, 'Harus berupa daftar objek berisi teks.');
            }
        }
    }
}
