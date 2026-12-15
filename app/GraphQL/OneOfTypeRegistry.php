<?php

namespace App\GraphQL;

use GraphQL\Language\AST\InputObjectTypeDefinitionNode;
use GraphQL\Type\Definition\InputObjectType;
use Nuwave\Lighthouse\Schema\AST\ASTHelper;
use Nuwave\Lighthouse\Schema\TypeRegistry;

/**
 * Lighthouse builds input types without `isOneOf`, so `input X @oneOf` would be an ordinary input: graphql-php
 * enforces "exactly one non-null field" (and introspection shows `isOneOf`) only when the type carries the flag.
 */
class OneOfTypeRegistry extends TypeRegistry
{
    protected function resolveInputObjectType(InputObjectTypeDefinitionNode $inputDefinition): InputObjectType
    {
        $type = parent::resolveInputObjectType($inputDefinition);
        $type->isOneOf = ASTHelper::hasDirective($inputDefinition, 'oneOf');

        return $type;
    }
}
