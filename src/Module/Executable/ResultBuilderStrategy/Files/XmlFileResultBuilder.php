<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files;

use DOMDocument;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\DOMWriter\EmbedIncludesDOMWriter;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;
use Slothsoft\Farah\Module\Result\ResultStrategies;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\DOMWriterStreamBuilder;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\FileInfoStreamBuilder;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\HTML5DOMWriterStreamBuilder;
use SplFileInfo;

/**
 * Result builder for XML file results.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
final readonly class XmlFileResultBuilder extends AbstractFileResultBuilder {
    use DOMWriterElementFromDocumentTrait;
    
    private const MIME_XHTML = 'application/xhtml+xml';
    
    private string $mimeType;
    
    public function __construct(FarahUrl $url, SplFileInfo $file, string $mimeType = 'application/xml') {
        parent::__construct($url, $file);
        $this->mimeType = $mimeType;
    }
    
    public function toDocument(): DOMDocument {
        $document = DOMHelper::loadDocument((string) $this->file);
        $document->documentURI = (string) $this->url;
        return $document;
    }
    
    public function normalizeStreamIdentifier(ExecutableInterface $context, FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier {
        return $this->mimeType === self::MIME_XHTML && $requested === FarahUrlStreamIdentifier::createHtml()
            ? $requested
            : FarahUrlStreamIdentifier::createEmpty();
    }
    
    public function buildResultStrategies(ExecutableInterface $context, FarahUrlStreamIdentifier $type): ResultStrategies {
        $embedIncludes = $this->url->getQueryArguments()->get(ManifestVocabulary::PARAM_INCLUDES) === ManifestVocabulary::PARAM_INCLUDES_EMBED;
        $writer = $embedIncludes
            ? new EmbedIncludesDOMWriter($this, $this->url)
            : $this;
        
        if ($this->mimeType === self::MIME_XHTML and $type === FarahUrlStreamIdentifier::createHtml()) {
            $streamBuilder = new HTML5DOMWriterStreamBuilder($writer, $this->file->getBasename());
        } elseif ($embedIncludes) {
            $streamBuilder = new DOMWriterStreamBuilder($writer, $this->file->getBasename());
        } else {
            $streamBuilder = new FileInfoStreamBuilder($this->file, $this->file->getBasename());
        }
        
        return new ResultStrategies($streamBuilder);
    }
}
