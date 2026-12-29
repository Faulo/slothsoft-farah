<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy;

use InvalidArgumentException;
use Slothsoft\Core\MimeTypeDictionary;
use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\Farah\FarahUrl\FarahUrlPath;
use Slothsoft\Farah\Module\Asset\AssetStrategies;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\DaemonExecutableBuilder;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\FromFilesystemExecutableBuilder;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\FromManifestExecutableBuilder;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\NullExecutableBuilder;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\FromManifestInstruction;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\ImportChildrenInstruction;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\InstructionStrategyInterface;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\LinkContentInstruction;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\LinkDictionaryInstruction;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\LinkModuleInstruction;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\LinkScriptInstruction;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\LinkStylesheetInstruction;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\NullInstruction;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\ParameterSupplierInstruction;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\UseDocumentInstruction;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\UseManifestInstruction;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\UseTemplateInstruction;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\AllowAllParameterFilter;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\DenyAllParameterFilter;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\FromFilesystemParameterFilter;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\FromManifestParameterFilter;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\ParameterFilterStrategyInterface;
use Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy\FromManifestParameterSupplier;
use Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy\NullParameterSupplier;
use Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy\ParameterSupplierStrategyInterface;
use Slothsoft\Farah\Module\Asset\PathResolverStrategy\FromFilesystemPathResolver;
use Slothsoft\Farah\Module\Asset\PathResolverStrategy\FromManifestPathResolver;
use Slothsoft\Farah\Module\Asset\PathResolverStrategy\FromSubManifestPathResolver;
use Slothsoft\Farah\Module\Asset\PathResolverStrategy\NullPathResolver;
use Slothsoft\Farah\Module\Asset\PathResolverStrategy\PathResolverStrategyInterface;
use Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy\FromManifestReferenceResolver;
use Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy\NullReferenceResolver;
use Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy\ReferenceResolverStrategyInterface;
use Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy\TransformationReferenceResolver;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;
use TypeError;
use UnexpectedValueException;

/**
 * Asset builder strategy for default manifest assets.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final class DefaultAssetBuilder implements AssetBuilderStrategyInterface {
    
    private FarahUrlAuthority $module;
    
    public function __construct(FarahUrlAuthority $module) {
        $this->module = $module;
    }
    
    public function normalizeElement(LeanElement $element, ?LeanElement $parent = null): void {
        if ($element->hasAttribute(ManifestVocabulary::ATTR_REFERENCE)) {
            if (! $parent) {
                throw new InvalidArgumentException("References on root are not allowed.");
            }
            
            $url = FarahUrl::createFromComponents($this->module, $parent->getAttribute(ManifestVocabulary::ATTR_ASSETPATH) . FarahUrlPath::SEPARATOR . '_');
            $url = FarahUrl::createFromReference($element->getAttribute(ManifestVocabulary::ATTR_REFERENCE), $url);
            $element->setAttribute(ManifestVocabulary::ATTR_REFERENCE, (string) $url);
        }
        
        $tag = $element->getTag();
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_NAME)) {
            if ($element->hasAttribute(ManifestVocabulary::ATTR_REFERENCE)) {
                $url = FarahUrl::createFromReference($element->getAttribute(ManifestVocabulary::ATTR_REFERENCE));
                $name = basename($url->getPath());
                if ($name === '') {
                    $name = $url->getHost();
                }
                $name = uniqid("$tag-$name-");
            } else {
                $name = uniqid("$tag-");
            }
            
            $element->setAttribute(ManifestVocabulary::ATTR_NAME, $name);
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_PATH)) {
            $path = $element->getAttribute(ManifestVocabulary::ATTR_NAME);
            if ($tag === ManifestVocabulary::TAG_RESOURCE and $element->hasAttribute(ManifestVocabulary::ATTR_TYPE)) {
                $extension = MimeTypeDictionary::guessExtension($element->getAttribute(ManifestVocabulary::ATTR_TYPE));
                if ($extension !== '') {
                    $path .= ".$extension";
                }
            }
            $element->setAttribute(ManifestVocabulary::ATTR_PATH, $path);
        }
        
        if ($parent) {
            if (! $element->hasAttribute(ManifestVocabulary::ATTR_ASSETPATH)) {
                $element->setAttribute(ManifestVocabulary::ATTR_ASSETPATH, $parent->getAttribute(ManifestVocabulary::ATTR_ASSETPATH) . FarahUrlPath::SEPARATOR . $element->getAttribute(ManifestVocabulary::ATTR_NAME));
            }
            if (! $element->hasAttribute(ManifestVocabulary::ATTR_REALPATH)) {
                $element->setAttribute(ManifestVocabulary::ATTR_REALPATH, $parent->getAttribute(ManifestVocabulary::ATTR_REALPATH) . DIRECTORY_SEPARATOR . $element->getAttribute(ManifestVocabulary::ATTR_PATH));
            }
        }
        
        switch ($tag) {
            // "meta" assets
            case ManifestVocabulary::TAG_IMPORT:
                $executableBuilder = NullExecutableBuilder::class;
                $pathResolver = NullPathResolver::class;
                $parameterFilter = DenyAllParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = ImportChildrenInstruction::class;
                $referenceResolver = FromManifestReferenceResolver::class;
                break;
            case ManifestVocabulary::TAG_PARAM:
                $executableBuilder = NullExecutableBuilder::class;
                $pathResolver = NullPathResolver::class;
                $parameterFilter = DenyAllParameterFilter::class;
                $parameterSupplier = FromManifestParameterSupplier::class;
                $instruction = ParameterSupplierInstruction::class;
                $referenceResolver = NullReferenceResolver::class;
                break;
            case ManifestVocabulary::TAG_USE_DOCUMENT:
                $executableBuilder = NullExecutableBuilder::class;
                $pathResolver = NullPathResolver::class;
                $parameterFilter = AllowAllParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = UseDocumentInstruction::class;
                $referenceResolver = FromManifestReferenceResolver::class;
                break;
            case ManifestVocabulary::TAG_USE_MANIFEST:
                $executableBuilder = NullExecutableBuilder::class;
                $pathResolver = NullPathResolver::class;
                $parameterFilter = AllowAllParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = UseManifestInstruction::class;
                $referenceResolver = FromManifestReferenceResolver::class;
                break;
            case ManifestVocabulary::TAG_USE_TEMPLATE:
                $executableBuilder = NullExecutableBuilder::class;
                $pathResolver = NullPathResolver::class;
                $parameterFilter = AllowAllParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = UseTemplateInstruction::class;
                $referenceResolver = FromManifestReferenceResolver::class;
                break;
            case ManifestVocabulary::TAG_LINK_STYLESHEET:
                $executableBuilder = NullExecutableBuilder::class;
                $pathResolver = NullPathResolver::class;
                $parameterFilter = AllowAllParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = LinkStylesheetInstruction::class;
                $referenceResolver = FromManifestReferenceResolver::class;
                break;
            case ManifestVocabulary::TAG_LINK_SCRIPT:
                $executableBuilder = NullExecutableBuilder::class;
                $pathResolver = NullPathResolver::class;
                $parameterFilter = AllowAllParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = LinkScriptInstruction::class;
                $referenceResolver = FromManifestReferenceResolver::class;
                break;
            case ManifestVocabulary::TAG_LINK_MODULE:
                $executableBuilder = NullExecutableBuilder::class;
                $pathResolver = NullPathResolver::class;
                $parameterFilter = AllowAllParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = LinkModuleInstruction::class;
                $referenceResolver = FromManifestReferenceResolver::class;
                break;
            case ManifestVocabulary::TAG_LINK_CONTENT:
                $executableBuilder = NullExecutableBuilder::class;
                $pathResolver = NullPathResolver::class;
                $parameterFilter = AllowAllParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = LinkContentInstruction::class;
                $referenceResolver = FromManifestReferenceResolver::class;
                break;
            case ManifestVocabulary::TAG_LINK_DICTIONARY:
                $executableBuilder = NullExecutableBuilder::class;
                $pathResolver = NullPathResolver::class;
                $parameterFilter = AllowAllParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = LinkDictionaryInstruction::class;
                $referenceResolver = FromManifestReferenceResolver::class;
                break;
            // "physical" assets
            case ManifestVocabulary::TAG_RESOURCE:
                $executableBuilder = FromFilesystemExecutableBuilder::class;
                $pathResolver = FromManifestPathResolver::class;
                $parameterFilter = FromFilesystemParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = FromManifestInstruction::class;
                $referenceResolver = NullReferenceResolver::class;
                break;
            case ManifestVocabulary::TAG_RESOURCE_DIRECTORY:
                $executableBuilder = FromManifestExecutableBuilder::class;
                $pathResolver = FromFilesystemPathResolver::class;
                $parameterFilter = FromManifestParameterFilter::class;
                $parameterSupplier = FromManifestParameterSupplier::class;
                $instruction = FromManifestInstruction::class;
                $referenceResolver = TransformationReferenceResolver::class;
                break;
            case ManifestVocabulary::TAG_MANIFEST_DIRECTORY:
                $executableBuilder = FromManifestExecutableBuilder::class;
                $pathResolver = FromSubManifestPathResolver::class;
                $parameterFilter = FromManifestParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = FromManifestInstruction::class;
                $referenceResolver = TransformationReferenceResolver::class;
                break;
            // "virtual" assets
            case ManifestVocabulary::TAG_DAEMON:
                $executableBuilder = DaemonExecutableBuilder::class;
                $pathResolver = FromManifestPathResolver::class;
                $parameterFilter = DenyAllParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = NullInstruction::class;
                $referenceResolver = NullReferenceResolver::class;
                break;
            case ManifestVocabulary::TAG_CUSTOM_ASSET:
            case ManifestVocabulary::TAG_ASSET_ROOT:
            case ManifestVocabulary::TAG_FRAGMENT:
                $executableBuilder = FromManifestExecutableBuilder::class;
                $pathResolver = FromManifestPathResolver::class;
                $parameterFilter = AllowAllParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = FromManifestInstruction::class;
                $referenceResolver = TransformationReferenceResolver::class;
                break;
            // Legacy resource declarations use the standard manifest strategies.
            // Neither src nor nested metadata triggers a download or conversion.
            case ManifestVocabulary::TAG_EXTERNAL_RESOURCE:
            case ManifestVocabulary::TAG_SOURCE:
            case ManifestVocabulary::TAG_OPTIONS:
            case ManifestVocabulary::TAG_DIRECTORY:
            default:
                $executableBuilder = FromManifestExecutableBuilder::class;
                $pathResolver = FromManifestPathResolver::class;
                $parameterFilter = FromManifestParameterFilter::class;
                $parameterSupplier = NullParameterSupplier::class;
                $instruction = FromManifestInstruction::class;
                $referenceResolver = TransformationReferenceResolver::class;
                break;
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_USE)) {
            $element->setAttribute(ManifestVocabulary::ATTR_USE, ManifestVocabulary::ATTR_USE_MANIFEST);
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_EXECUTABLE_BUILDER)) {
            $element->setAttribute(ManifestVocabulary::ATTR_EXECUTABLE_BUILDER, $executableBuilder);
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_PATH_RESOLVER)) {
            $element->setAttribute(ManifestVocabulary::ATTR_PATH_RESOLVER, $pathResolver);
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_PARAMETER_FILTER)) {
            $element->setAttribute(ManifestVocabulary::ATTR_PARAMETER_FILTER, $parameterFilter);
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_PARAMETER_SUPPLIER)) {
            $element->setAttribute(ManifestVocabulary::ATTR_PARAMETER_SUPPLIER, $parameterSupplier);
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_INSTRUCTION)) {
            $element->setAttribute(ManifestVocabulary::ATTR_INSTRUCTION, $instruction);
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_REFERENCE_RESOLVER)) {
            $element->setAttribute(ManifestVocabulary::ATTR_REFERENCE_RESOLVER, $referenceResolver);
        }
        
        foreach ($element->getChildren() as $child) {
            $this->normalizeElement($child, $element);
        }
    }
    
    /** @var array<string, object> */
    private static array $services = [];
    
    public function buildAssetStrategies(ManifestInterface $ownerManifest, LeanElement $element): AssetStrategies {
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_EXECUTABLE_BUILDER)) {
            throw new UnexpectedValueException(sprintf('Missing "%s" attribute on element: %s', ManifestVocabulary::ATTR_EXECUTABLE_BUILDER, serialize($element)));
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_PATH_RESOLVER)) {
            throw new UnexpectedValueException(sprintf('Missing "%s" attribute on element: %s', ManifestVocabulary::ATTR_PATH_RESOLVER, serialize($element)));
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_PARAMETER_FILTER)) {
            throw new UnexpectedValueException(sprintf('Missing "%s" attribute on element: %s', ManifestVocabulary::ATTR_PARAMETER_FILTER, serialize($element)));
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_PARAMETER_SUPPLIER)) {
            throw new UnexpectedValueException(sprintf('Missing "%s" attribute on element: %s', ManifestVocabulary::ATTR_PARAMETER_SUPPLIER, serialize($element)));
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_INSTRUCTION)) {
            throw new UnexpectedValueException(sprintf('Missing "%s" attribute on element: %s', ManifestVocabulary::ATTR_INSTRUCTION, serialize($element)));
        }
        
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_REFERENCE_RESOLVER)) {
            throw new UnexpectedValueException(sprintf('Missing "%s" attribute on element: %s', ManifestVocabulary::ATTR_REFERENCE_RESOLVER, serialize($element)));
        }
        
        return new AssetStrategies(
            $this->getService($element->getAttribute(ManifestVocabulary::ATTR_EXECUTABLE_BUILDER), ExecutableBuilderStrategyInterface::class),
            $this->getService($element->getAttribute(ManifestVocabulary::ATTR_PATH_RESOLVER), PathResolverStrategyInterface::class),
            $this->getService($element->getAttribute(ManifestVocabulary::ATTR_PARAMETER_FILTER), ParameterFilterStrategyInterface::class),
            $this->getService($element->getAttribute(ManifestVocabulary::ATTR_PARAMETER_SUPPLIER), ParameterSupplierStrategyInterface::class),
            $this->getService($element->getAttribute(ManifestVocabulary::ATTR_INSTRUCTION), InstructionStrategyInterface::class),
            $this->getService($element->getAttribute(ManifestVocabulary::ATTR_REFERENCE_RESOLVER), ReferenceResolverStrategyInterface::class)
        );
    }
    
    /**
     * @template T of object
     * @param class-string<T> $expectedType
     * @return T
     */
    private function getService(string $className, string $expectedType): object {
        $service = self::$services[$className] ??= new $className();
        if (! $service instanceof $expectedType) {
            throw new TypeError(sprintf('Asset strategy "%s" must implement %s.', $className, $expectedType));
        }
        return $service;
    }
}
