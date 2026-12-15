<?php

declare(strict_types=1);

namespace b4CMS\Http\Requests;

use b4CMS\Contracts\PageRenderer;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Routing\Router;

/**
 * The search form: an optional term `q`.
 */
class SearchRequest extends FormRequest
{
    /**
     * The longest accepted search term.
     */
    public const int MAX_TERM_LENGTH = 200;

    /**
     * Answers the search page with status 422 and the error instead of redirecting back: a host may keep no session.
     *
     * @param Validator $validator
     *
     * @throws HttpResponseException Always, carrying the 422 search page.
     *
     * @return never
     */
    protected function failedValidation(Validator $validator): never
    {
        $page = app(PageRenderer::class)->render('search', [
            'error' => $validator->errors()->first('q'),
            'posts' => app(Collection::class),
            'term' => '',
        ]);

        throw new HttpResponseException(Router::toResponse($this, $page)->setStatusCode(422));
    }

    /**
     * Returns the search term, empty if none was given.
     *
     * @return string
     */
    public function getSearchTerm(): string
    {
        return trim($this->string('q')->toString());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, string[]>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:' . self::MAX_TERM_LENGTH],
        ];
    }
}
