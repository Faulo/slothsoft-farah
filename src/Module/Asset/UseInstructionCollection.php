<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use Ds\Set;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\DOMWriter\AssetManifestDOMWriter;

/**
 * Collection of use instructions emitted while building executable results.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class UseInstructionCollection {
    /** @var list<DOMWriterInterface> */
    public array $dataWriters;
    
    /** @param iterable<DOMWriterInterface> $dataWriters */
    public function __construct(public FarahUrl $rootUrl, iterable $dataWriters = [], public ?FarahUrl $templateUrl = null) {
        $this->dataWriters = (new Set($dataWriters))->toArray();
    }
    
    public static function createManifestWriter(FarahUrl $url, string $name): DOMWriterInterface {
        return new AssetManifestDOMWriter($url, $name);
    }
}
