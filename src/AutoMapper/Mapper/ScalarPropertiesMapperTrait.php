<?php

declare(strict_types=1);

namespace MonsieurBiz\SyliusSearchPlugin\AutoMapper\Mapper;

use AutoMapper\AutoMapperInterface;
use AutoMapper\MapperContext;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\TypeInfo\Type\BuiltinType;
use Symfony\Component\TypeInfo\Type\NullableType;
use Symfony\Component\TypeInfo\TypeIdentifier;

/**
 * The DTOs (Eater) store their data through magic __set, which AutoMapper ^10 writes by reference
 * for arrays (not allowed on overloaded properties). The entity is mapped to an array instead,
 * restricted to its scalar properties (as AutoMapper ^9.5 did): relations are mapped explicitly,
 * and reading them here would load the whole Doctrine graph.
 */
trait ScalarPropertiesMapperTrait
{
    /** @var array<class-string, list<string>> */
    private array $scalarProperties = [];

    private function mapScalarProperties(AutoMapperInterface $autoMapper, object $entity): array
    {
        /** @var array<string, mixed> */
        return $autoMapper->map(
            source: $entity,
            target: 'array',
            context: [MapperContext::ALLOWED_ATTRIBUTES => $this->getScalarProperties(class: $entity::class)],
        );
    }

    /**
     * @param class-string $class
     *
     * @return list<string>
     */
    private function getScalarProperties(string $class): array
    {
        if (isset($this->scalarProperties[$class])) {
            return $this->scalarProperties[$class];
        }

        $extractor = new ReflectionExtractor();
        // Sylius resources have an untyped id
        $properties = ['id'];

        foreach ($extractor->getProperties(class: $class) ?? [] as $property) {
            $type = $extractor->getType(class: $class, property: $property);

            if (
                ($type instanceof BuiltinType || $type instanceof NullableType) &&
                $type->isIdentifiedBy(TypeIdentifier::STRING, TypeIdentifier::INT, TypeIdentifier::FLOAT, TypeIdentifier::BOOL)
            ) {
                $properties[] = $property;
            }
        }

        return $this->scalarProperties[$class] = array_values(array_unique($properties));
    }
}
