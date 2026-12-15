<?php

namespace App\GraphQL;

use GraphQL\Language\AST\DirectiveDefinitionNode;
use Nuwave\Lighthouse\Schema\DirectiveLocator;

/**
 * `lighthouse:validate-schema` adds every directive class's definition to the schema, and graphql-php already defines
 * `@oneOf`: Lighthouse skips `@deprecated` for the same reason (Schema\Validator), this skips `@oneOf` too.
 */
class OneOfDirectiveLocator extends DirectiveLocator
{
    /** @return list<DirectiveDefinitionNode> */
    public function definitions(): array
    {
        return array_values(array_filter(
            parent::definitions(),
            fn (DirectiveDefinitionNode $definition): bool => $definition->name->value !== 'oneOf',
        ));
    }
}
