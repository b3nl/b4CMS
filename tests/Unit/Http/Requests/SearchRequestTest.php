<?php

declare(strict_types=1);

namespace b4CMS\Tests\Unit\Http\Requests;

use b4CMS\Http\Requests\SearchRequest;
use b4CMS\Tests\TestCase;
use Illuminate\Foundation\Http\FormRequest;

final class SearchRequestTest extends TestCase
{
    public function testGetSearchTermIsTheTrimmedTerm(): void
    {
        self::assertSame('laravel', SearchRequest::create('/search', 'GET', ['q' => '  laravel '])->getSearchTerm());
        self::assertSame('', SearchRequest::create('/search')->getSearchTerm());
    }

    public function testMaxTermLengthValue(): void
    {
        self::assertSame(200, SearchRequest::MAX_TERM_LENGTH);
    }

    public function testRulesMatchTheExpectedContract(): void
    {
        $request = app(SearchRequest::class);

        self::assertInstanceOf(FormRequest::class, $request);
        self::assertSame(['q' => ['nullable', 'string', 'max:200']], $request->rules());
    }
}
