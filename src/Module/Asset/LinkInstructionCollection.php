<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use Ds\Set;
use Slothsoft\Farah\FarahUrl\FarahUrl;

/**
 * Collection of link instructions emitted while building executable results.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class LinkInstructionCollection {
    /** @var list<FarahUrl> */
    public array $stylesheetUrls;
    
    /** @var list<FarahUrl> */
    public array $scriptUrls;
    
    /** @var list<FarahUrl> */
    public array $moduleUrls;
    
    /** @var list<FarahUrl> */
    public array $contentUrls;
    
    /** @var list<FarahUrl> */
    public array $dictionaryUrls;
    
    /**
     * @param iterable<FarahUrl> $stylesheetUrls
     * @param iterable<FarahUrl> $scriptUrls
     * @param iterable<FarahUrl> $moduleUrls
     * @param iterable<FarahUrl> $contentUrls
     * @param iterable<FarahUrl> $dictionaryUrls
     */
    public function __construct(iterable $stylesheetUrls = [], iterable $scriptUrls = [], iterable $moduleUrls = [], iterable $contentUrls = [], iterable $dictionaryUrls = []) {
        $this->stylesheetUrls = (new Set($stylesheetUrls))->toArray();
        $this->scriptUrls = (new Set($scriptUrls))->toArray();
        $this->moduleUrls = (new Set($moduleUrls))->toArray();
        $this->contentUrls = (new Set($contentUrls))->toArray();
        $this->dictionaryUrls = (new Set($dictionaryUrls))->toArray();
    }
    
    public function hasDocumentLinks(): bool {
        return $this->stylesheetUrls !== [] || $this->scriptUrls !== [] || $this->moduleUrls !== [] || $this->contentUrls !== [];
    }
    
    public function mergeWith(self $other): self {
        return new self(
            [...$this->stylesheetUrls, ...$other->stylesheetUrls],
            [...$this->scriptUrls, ...$other->scriptUrls],
            [...$this->moduleUrls, ...$other->moduleUrls],
            [...$this->contentUrls, ...$other->contentUrls],
            [...$this->dictionaryUrls, ...$other->dictionaryUrls]
        );
    }
    
    public function withStylesheets(FarahUrl ...$urls): self {
        return $this->mergeWith(new self(stylesheetUrls: $urls));
    }
}
