<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest;

/**
 * Names and values used to read and build Farah module manifests.
 */
final class ManifestVocabulary {
    
    private function __construct() {
    }
    
    // asset tags
    public const TAG_FRAGMENT = 'fragment';
    
    public const TAG_CONTAINER = 'container';
    
    public const TAG_EXTERNAL_RESOURCE = 'external-resource';
    
    public const TAG_CUSTOM_ASSET = 'custom-asset';
    
    public const TAG_DAEMON = 'daemon';
    
    // physical asset tags
    public const TAG_ASSET_ROOT = 'assets';
    
    public const TAG_RESOURCE = 'resource';
    
    public const TAG_DIRECTORY = 'directory';
    
    public const TAG_RESOURCE_DIRECTORY = 'resource-directory';
    
    public const TAG_MANIFEST_DIRECTORY = 'manifest-directory';
    
    public const TAG_TEMPLATE_RESOURCE = 'template-resource';
    
    // meta tags
    public const TAG_SOURCE = 'source';
    
    public const TAG_OPTIONS = 'options';
    
    public const TAG_PARAM = 'param';
    
    // instruction tags
    public const TAG_IMPORT = 'import';
    
    public const TAG_USE_DOCUMENT = 'use-document';
    
    public const TAG_USE_TEMPLATE = 'use-template';
    
    public const TAG_USE_MANIFEST = 'use-manifest';
    
    public const TAG_LINK_STYLESHEET = 'link-stylesheet';
    
    public const TAG_LINK_SCRIPT = 'link-script';
    
    public const TAG_LINK_MODULE = 'link-module';
    
    public const TAG_LINK_CONTENT = 'link-content';
    
    public const TAG_LINK_DICTIONARY = 'link-dictionary';
    
    // attributes
    public const ATTR_SCHEMAVERSION = 'version';
    
    public const ATTR_NAME = 'name';
    
    public const ATTR_ID = 'url';
    
    public const ATTR_HREF = 'href';
    
    public const ATTR_SRC = 'src';
    
    public const ATTR_ALIAS = 'as';
    
    public const ATTR_PATH = 'path';
    
    public const ATTR_TYPE = 'type';
    
    public const ATTR_REALPATH = 'realpath';
    
    public const ATTR_ASSETPATH = 'assetpath';
    
    public const ATTR_REFERENCE = 'ref';
    
    public const ATTR_IMPORT = 'import';
    
    public const ATTR_IMPORT_SELF = 'self';
    
    public const ATTR_IMPORT_CHILDREN = 'children';
    
    public const ATTR_USE = 'use';
    
    public const ATTR_URL = 'url';
    
    public const ATTR_USE_MANIFEST = 'manifest';
    
    public const ATTR_USE_DOCUMENT = 'document';
    
    public const ATTR_USE_TEMPLATE = 'template';
    
    public const ATTR_USE_STYLESHEET = 'stylesheet';
    
    public const ATTR_USE_SCRIPT = 'script';
    
    public const ATTR_USE_MODULE = 'module';
    
    public const ATTR_USE_CONTENT = 'content';
    
    public const ATTR_USE_DICTIONARY = 'dictionary';
    
    public const ATTR_EXECUTABLE_BUILDER = 'executable-builder';
    
    public const ATTR_REFERENCE_RESOLVER = 'reference-resolver';
    
    public const ATTR_PATH_RESOLVER = 'path-resolver';
    
    public const ATTR_PARAMETER_FILTER = 'parameter-filter';
    
    public const ATTR_PARAMETER_SUPPLIER = 'parameter-supplier';
    
    public const ATTR_INSTRUCTION = 'instruction';
    
    public const ATTR_PARAM_KEY = 'name';
    
    public const ATTR_PARAM_VAL = 'value';
    
    // params
    public const PARAM_LOAD = 'load';
    
    public const PARAM_LOAD_TREE = 'tree';
    
    public const PARAM_LOAD_CHILDREN = 'children';
    
    public const PARAM_INCLUDES = 'includes';
    
    public const PARAM_INCLUDES_EMBED = 'embed';
}
