<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files;

use DOMDocument;
use Masterminds\HTML5;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;

/**
 * Result builder for HTML file results.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
final readonly class HtmlFileResultBuilder extends AbstractFileResultBuilder {
    use DOMWriterElementFromDocumentTrait;
    
    public function toDocument(): DOMDocument {
        $document = (new HTML5())->loadHTMLFile((string) $this->file);
        $document->documentURI = (string) $this->url;
        return $document;
    }
}
