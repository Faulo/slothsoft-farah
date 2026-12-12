<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use Slothsoft\Core\IO\Writable\Delegates\ChunkWriterFromChunksDelegate;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ChunkWriterResultBuilder;
use UnexpectedValueException;

final class ArgumentsExecutableBuilder implements ExecutableBuilderStrategyInterface {
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies {
        if ($typedArgs instanceof SearchAssetArguments) {
            $query = $typedArgs->query;
            if (isset($query['search']['modes'])) {
                $query['search']['modes'] = array_map(static fn(ESearchMode $mode): string => $mode->name, $query['search']['modes']);
            }
            
            $values = [
                'mode' => $typedArgs->mode->value,
                'weight' => $typedArgs->weight,
                'label' => $typedArgs->label,
                'query' => $query
            ];
        } else {
            assert($typedArgs instanceof AssetArguments);
            if ($typedArgs->has('source')) {
                $source = $typedArgs->get('source');
                if (! $source instanceof FarahUrl) {
                    throw new UnexpectedValueException('The reference builder requires a FarahUrl.');
                }
                $values = ['source' => (string) $source];
            } else {
                $values = [
                    'dynamic' => $typedArgs->get('dynamic'),
                    'has-dynamic' => $typedArgs->has('dynamic'),
                    'unknown' => $typedArgs->get('unknown', 'fallback')
                ];
            }
        }
        $writer = new ChunkWriterFromChunksDelegate(static function () use ($values): iterable {
            yield json_encode($values, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
        });
        return new ExecutableStrategies(new ChunkWriterResultBuilder($writer, 'arguments.json'));
    }
}
