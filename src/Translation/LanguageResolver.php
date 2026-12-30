<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Translation;

use Psr\Http\Message\ServerRequestInterface;
use Slothsoft\Farah\Dictionary;
use UnexpectedValueException;

/** @internal */
final class LanguageResolver {
    /** @param array<array-key, mixed> $languages */
    public static function resolve(array $languages, ?ServerRequestInterface $request): ?string {
        if (! array_is_list($languages)) {
            throw new UnexpectedValueException('Expected a list in slothsoft.farah.translation.supportedLanguages.');
        }
        $supported = [];
        foreach ($languages as $language) {
            if (! is_string($language) || $language === '') {
                throw new UnexpectedValueException('Expected language strings in slothsoft.farah.translation.supportedLanguages.');
            }
            $supported[] = $language;
        }
        $body = $request?->getParsedBody();
        $params = $request === null
            ? $_REQUEST
            : (is_array($body)
                ? $body
                : []) + $request->getQueryParams();
        $cookies = $request?->getCookieParams() ?? $_COOKIE;
        $header = $request?->getHeaderLine('Accept-Language') ?? $_SERVER[Dictionary::KEY_REQUEST_LANG] ?? '';
        $selected = $params[Dictionary::KEY_SET_LANG] ?? null;
        foreach ([$selected, $params[Dictionary::KEY_REQUEST_LANG] ?? null, $cookies[Dictionary::KEY_REQUEST_LANG] ?? null, $header] as $source => $preference) {
            if (! is_string($preference)) {
                continue;
            }
            foreach (explode(',', $preference) as $entry) {
                $requested = strtolower(trim(explode(';', $entry)[0]));
                foreach ($supported as $language) {
                    if (substr($requested, 0, 2) === substr($language, 0, 2)) {
                        if ($source === 0 && ! headers_sent()) {
                            setcookie(Dictionary::KEY_REQUEST_LANG, $language, time() + 60 * 60 * 24 * 30, '/');
                        }
                        return $language;
                    }
                }
            }
        }
        return $supported[0] ?? null;
    }
}
