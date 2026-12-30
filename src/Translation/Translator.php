<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Translation;

use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Farah\Dictionary;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Asset\LinkInstructionCollection;
use Slothsoft\Farah\Module\DOMWriter\TranslationDOMWriter;

/** Captures the language and enabled dictionary passes for a lazy transformation. */
final readonly class Translator {
    public function __construct(private ETranslationMode $mode, private ?string $language) {
    }
    
    public function translate(DOMWriterInterface $source, FarahUrl $context, LinkInstructionCollection $links): DOMWriterInterface {
        $path = strtolower((string) $context->getAssetPath());
        $isDictionary = $path === '/dictionary' || str_starts_with($path, '/dictionary/');
        $legacy = ! $isDictionary && $this->language !== null && $this->mode !== ETranslationMode::Linked
            && file_exists((string) FarahUrl::createFromReference('/dictionary', $context));
        $urls = $isDictionary || $this->mode === ETranslationMode::Legacy
            ? []
            : $links->dictionaryUrls;
        $dictionary = new Dictionary($this->language, $urls);
        return new TranslationDOMWriter($source, $dictionary, $legacy
            ? $context
            : null);
    }
}
